<?php
// =========================
// Pirmojo lygio vertinimo skaičiavimas
// =========================
// Pagrindinė funkcija: evaluate_trend($pdo, $trend_id)
// Ribos ir stadijos imamos iš stage_rules.php

require_once 'stage_rules.php';

// Dienų skaičius tarp dviejų datų, pvz., 2026-11-20 ir 2026-11-23 -> 3
function days_between($from, $to) {
    return (new DateTime($from))->diff(new DateTime($to))->days;
}

// Vidurkis; jei reikšmių nėra – null
function average($values) {
    return count($values) > 0 ? array_sum($values) / count($values) : null;
}

// Vidutinis pokytis per dieną tarp gretimų datų.
// $by_date: [data => reikšmė]; datos be reikšmės praleidžiamos
function change_per_day($by_date) {
    $changes = [];
    $prev_date = null;

    foreach ($by_date as $date => $value) {
        if ($value === null) {
            continue;
        }
        if ($prev_date !== null) {
            $changes[] = ($value - $by_date[$prev_date]) / days_between($prev_date, $date);
        }
        $prev_date = $date;
    }
    return average($changes);
}

// Viso laikotarpio vidurkis; datos be duomenų praleidžiamos (ne 0)
function period_average($by_date) {
    return average(array_values(array_filter($by_date, fn($v) => $v !== null)));
}

// Pokyčiai % per dieną tarp gretimų datų, pvz., 63 -> 16 per 22 d. = −3,4 % per d.
// Datos be reikšmės praleidžiamos; nuo 0 procentų skaičiuoti negalima
function percent_changes($by_date) {
    $list = [];
    $prev_date = null;
    foreach ($by_date as $date => $value) {
        if ($value === null) {
            continue;
        }
        if ($prev_date !== null && $by_date[$prev_date] > 0) {
            $old = $by_date[$prev_date];
            $list[] = ($value - $old) / $old / days_between($prev_date, $date) * 100;
        }
        $prev_date = $date;
    }
    return $list;
}

// Paskutinė žinoma reikšmė (naujausia data, kurioje yra duomenų)
function last_value($by_date) {
    $last = null;
    foreach ($by_date as $value) {
        if ($value !== null) {
            $last = $value;
        }
    }
    return $last;
}

// Pokytį paverčia lygiu: auga = high, stabilus = medium, mažėja = low
function change_level($change, $stable_limit) {
    if ($change === null) {
        return null;
    }
    if ($change > $stable_limit) {
        return 'high';
    }
    if ($change < -$stable_limit) {
        return 'low';
    }
    return 'medium';
}

// Vieno įrašo įsitraukimas %: (patiktukai + komentarai + pasidalijimai + išsaugojimai) / peržiūros
// Trūkstami skaičiai nepridedami; be peržiūrų neskaičiuojama
function engagement_rate($row) {
    if ($row['views'] === null || $row['views'] <= 0) {
        return null;
    }
    $parts = [$row['likes'], $row['comments'], $row['shares'], $row['saves']];
    $known = array_filter($parts, fn($v) => $v !== null);

    if (count($known) === 0) {
        return null;
    }
    return array_sum($known) / $row['views'] * 100;
}

function evaluate_trend($pdo, $trend_id) {
    global $LIMITS, $GOOGLE_LIMIT, $STABLE_ENGAGEMENT, $STABLE_SATURATION, $STABLE_POPULARITY,
           $MAX_FIXINGS, $MIN_DATES, $MIN_INDICATORS, $OLD_DATA_DAYS,
           $MAIN_POINTS, $ALT_POINTS, $STAGES, $TIE_BREAK, $INDICATOR_LABELS, $WEIGHTS;

    $result = [
        'ok'       => false,  // ar pavyko nustatyti stadiją
        'missing'  => [],     // ko trūksta (FR-19)
        'period'   => null,   // [nuo, iki]
        'old_data' => false,  // ar naujausi duomenys senesni nei 7 dienos
        'days'     => [],     // dienos pokyčių lentelei
        'values'   => [],     // apskaičiuotos rodiklių reikšmės
        'levels'   => [],     // rodiklių lygiai
        'ranking'  => [],     // stadijos su taškais
        'stage'    => null,
        'close'    => null,   // artima stadija (jei lygiosios)
        'full_tie' => false,  // ar lygios pagal visas taisykles
    ];

    // ---------- 1. Paskutiniai fiksavimai (visų naudotojų, tos pačios dienos vidurkis) ----------
    $query = $pdo->prepare(
        "SELECT observed_on,
                AVG(popularity) AS popularity,
                AVG(saturation) AS saturation,
                AVG(CASE google_trend
                        WHEN 'up' THEN 1
                        WHEN 'stable' THEN 0
                        WHEN 'down' THEN -1
                        WHEN 'none' THEN -1  -- nėra paieškų = žemas lygis, kaip „krenta“
                    END) AS google
         FROM trend_observations
         WHERE trend_id = ?
         GROUP BY observed_on
         ORDER BY observed_on DESC
         LIMIT " . (int)$MAX_FIXINGS
    );
    $query->execute([$trend_id]);
    $rows = array_reverse($query->fetchAll());  // nuo seniausios iki naujausios

    if (count($rows) < $MIN_DATES) {
        $result['missing'][] = 'Reikia bent ' . $MIN_DATES . ' dienų duomenų (dabar: ' . count($rows) . ').';
        return $result;
    }

    $first = $rows[0]['observed_on'];
    $last = $rows[count($rows) - 1]['observed_on'];
    $result['period'] = [$first, $last];
    $result['old_data'] = days_between($last, date('Y-m-d')) > $OLD_DATA_DAYS;

    $popularity = [];
    $saturation = [];
    $google = [];
    foreach ($rows as $row) {
        $date = $row['observed_on'];
        $popularity[$date] = $row['popularity'] === null ? null : (float)$row['popularity'];
        $saturation[$date] = $row['saturation'] === null ? null : (float)$row['saturation'];
        $google[$date]     = $row['google'] === null ? null : (float)$row['google'];
    }

    // ---------- 2. Įrašų rodikliai tame pačiame laikotarpyje ----------
    $query = $pdo->prepare(
        'SELECT po.post_id, po.observed_on,
                AVG(po.views) AS views, AVG(po.likes) AS likes, AVG(po.comments) AS comments,
                AVG(po.shares) AS shares, AVG(po.saves) AS saves
         FROM post_observations po
         JOIN tracked_posts p ON p.id = po.post_id
         WHERE p.trend_id = ? AND po.observed_on BETWEEN ? AND ?
         GROUP BY po.post_id, po.observed_on
         ORDER BY po.post_id, po.observed_on'
    );
    $query->execute([$trend_id, $first, $last]);

    $views_by_post = [];       // [įrašas => [data => peržiūros]]
    $engagement_lists = [];    // [data => [įrašų įsitraukimai]]
    foreach ($query->fetchAll() as $row) {
        foreach (['views', 'likes', 'comments', 'shares', 'saves'] as $field) {
            $row[$field] = $row[$field] === null ? null : (float)$row[$field];
        }
        $views_by_post[$row['post_id']][$row['observed_on']] = $row['views'];

        $rate = engagement_rate($row);
        if ($rate !== null) {
            $engagement_lists[$row['observed_on']][] = $rate;
        }
    }

    // Įsitraukimas pagal datas: tos dienos įrašų vidurkis
    $engagement = [];
    foreach (array_keys($popularity) as $date) {
        $engagement[$date] = isset($engagement_lists[$date]) ? average($engagement_lists[$date]) : null;
    }

    // ---------- 3. Augimo greitis ----------
    // Pakeitimas 2026-11-24 (po testavimo su senomis tendencijomis):
    // pirmiausia populiarumo pokytis % per dieną, nes jis apima visą tendenciją;
    // seni įrašai renka peržiūras net tendencijai mirus
    $growth = average(percent_changes($popularity));
    $growth_source = 'TikTok Studio populiarumo pokytis';

    // Atsarginis variantas: to paties įrašo peržiūrų prieaugis % per dieną
    if ($growth === null) {
        $growth_list = [];
        foreach ($views_by_post as $by_date) {
            $growth_list = array_merge($growth_list, percent_changes($by_date));
        }
        $growth = average($growth_list);
        $growth_source = 'Stebimų įrašų peržiūros (populiarumo pokyčio nėra)';
    }

    // ---------- 4. Aktualumo kaita: keturių šaltinių dauguma ----------
    // Google Trends: naujausia kryptis (ne vidurkis), nes „kyla“ + „krenta“ suvidurkėdavo į „stabilus“
    $google_latest = last_value($google);
    $google_level = null;
    if ($google_latest !== null) {
        $google_level = $google_latest >= $GOOGLE_LIMIT ? 'high'
            : ($google_latest <= -$GOOGLE_LIMIT ? 'low' : 'medium');
    }
    $engagement_change = change_per_day($engagement);
    $saturation_change = change_per_day($saturation);
    $popularity_change = change_per_day($popularity);

    $sources = array_filter([
        'google'     => $google_level,
        'engagement' => change_level($engagement_change, $STABLE_ENGAGEMENT),
        'saturation' => change_level($saturation_change, $STABLE_SATURATION),
        'popularity' => change_level($popularity_change, $STABLE_POPULARITY),
    ], fn($v) => $v !== null);

    $relevance = null;
    if (count($sources) > 0) {
        $counts = array_count_values($sources);
        arsort($counts);
        $values = array_values($counts);
        $top = array_key_first($counts);

        // Dauguma: dažniausias lygis, jei jis vienas ir pasitaiko bent 2 kartus
        // (arba yra tik vienas šaltinis). Lygiosios (pvz., 2 auga ir 2 mažėja) -> stabilus
        $tie = count($values) > 1 && $values[0] === $values[1];
        if (count($sources) === 1 || ($values[0] >= 2 && !$tie)) {
            $relevance = $top;
        } else {
            $relevance = 'medium';
        }
    }

    // ---------- 5. Rodiklių lygiai (paplitimas, įsitraukimas, prisotinimas – laikotarpio vidurkis) ----------
    $result['values'] = [
        'spread'      => period_average($popularity),
        'growth'      => $growth,
        'engagement'  => period_average($engagement),
        'recreation'  => period_average($saturation),
        'google_latest' => $google_latest,
        'engagement_change' => $engagement_change,
        'popularity_change' => $popularity_change,
        'saturation_change' => $saturation_change,
        'growth_source'     => $growth_source,
    ];
    $result['relevance_sources'] = $sources;

    $levels = [
        'spread'     => level_by_limits($result['values']['spread'], $LIMITS['popularity']),
        'growth'     => level_by_limits($growth, $LIMITS['growth']),
        'engagement' => level_by_limits($result['values']['engagement'], $LIMITS['engagement']),
        'recreation' => level_by_limits($result['values']['recreation'], $LIMITS['saturation']),
        'relevance'  => $relevance,
    ];
    $result['levels'] = $levels;

    // Dienos pokyčių lentelė (NFR-07)
    foreach (array_keys($popularity) as $date) {
        $result['days'][] = [
            'date'       => $date,
            'popularity' => $popularity[$date],
            'saturation' => $saturation[$date],
            'google'     => $google[$date],
            'engagement' => $engagement[$date],
        ];
    }

    // ---------- 6. Ar pakanka rodiklių ----------
    $known = array_filter($levels, fn($v) => $v !== null);
    foreach ($levels as $key => $level) {
        if ($level === null) {
            $result['missing'][] = $INDICATOR_LABELS[$key] . ': nėra duomenų.';
        }
    }
    if (count($known) < $MIN_INDICATORS) {
        array_unshift($result['missing'], 'Reikia bent ' . $MIN_INDICATORS
            . ' iš 5 rodiklių (dabar: ' . count($known) . ').');
        return $result;
    }

    // ---------- 7. Stadijų taškai ----------
    // Didžiausias galimas taškų skaičius (tik žinomi rodikliai, su svoriais)
    $max_points = 0;
    foreach (array_keys($known) as $indicator) {
        $max_points += $WEIGHTS[$indicator] ?? 1;
    }

    $ranking = [];
    $order = 0;
    foreach ($STAGES as $key => $stage) {
        $score = 0;
        $main_count = 0;
        $tie = [];

        foreach ($stage['rules'] as $indicator => $rule) {
            $level = $levels[$indicator];
            $points = 0;
            $weight = $WEIGHTS[$indicator] ?? 1;
            if ($level !== null && in_array($level, $rule['main'], true)) {
                $points = $MAIN_POINTS * $weight;
                $main_count++;
            } elseif ($level !== null && in_array($level, $rule['alt'], true)) {
                $points = $ALT_POINTS * $weight;
            }
            $score += $points;
            if (in_array($indicator, $TIE_BREAK, true)) {
                $tie[$indicator] = $points;
            }
        }

        $ranking[] = [
            'key'   => $key,
            'name'  => $stage['name'],
            'score' => $score,
            'max'   => $max_points,
            'main'  => $main_count,
            'tie'   => $tie,
            'order' => $order++,
        ];
    }

    // Rikiuojame: taškai, pagrindiniai sutapimai, augimo greitis, aktualumo kaita
    usort($ranking, function ($a, $b) use ($TIE_BREAK) {
        if ($a['score'] != $b['score']) {
            return $b['score'] <=> $a['score'];
        }
        if ($a['main'] != $b['main']) {
            return $b['main'] <=> $a['main'];
        }
        foreach ($TIE_BREAK as $indicator) {
            if ($a['tie'][$indicator] != $b['tie'][$indicator]) {
                return $b['tie'][$indicator] <=> $a['tie'][$indicator];
            }
        }
        // Visiškos lygiosios (autorės sprendimas 2026-12-03): vėlesnė ciklo stadija,
        // pvz., pikas ir nuosmukis -> nuosmukis (atsargesnis pasirinkimas)
        return $b['order'] <=> $a['order'];
    });

    $result['ranking'] = $ranking;
    $result['stage'] = $ranking[0];
    if ($ranking[1]['score'] == $ranking[0]['score']) {
        $result['close'] = $ranking[1];

        // Ar stadijos lygios pagal visas taisykles (taškai, pagrindiniai sutapimai, augimas, aktualumas)
        $result['full_tie'] = $ranking[1]['main'] == $ranking[0]['main']
            && $ranking[1]['tie'] == $ranking[0]['tie'];
    }
    $result['ok'] = true;

    return $result;
}