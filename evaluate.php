<?php
require 'auth.php';
require_login();
require 'db.php';
require 'helpers.php';
require 'stage_calc.php';

function e($text) {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

// Skaičius lietuviškai: 4.25 -> „4,3“; null -> „nėra duomenų“
function fmt($value, $decimals = 1) {
    if ($value === null) {
        return 'nėra duomenų';
    }
    return number_format($value, $decimals, ',', "\u{00A0}");
}

// Pokytis su ženklu: +2,5 arba −1,0 (0 rodomas be ženklo)
function fmt_change($value, $decimals = 1) {
    if ($value === null) {
        return '';
    }
    $value = round($value, $decimals);
    $sign = $value > 0 ? '+' : ($value < 0 ? '−' : '');
    return $sign . fmt(abs($value), $decimals);
}

// Taškai be nereikalingo nulio: 4.5 -> „4,5“, 2.0 -> „2“
function fmt_points($value) {
    return str_replace('.', ',', (string)(float)$value);
}

// Google Trends vidurkis žodžiu
function google_word($value) {
    global $GOOGLE_LIMIT;
    if ($value === null) {
        return 'nėra duomenų';
    }
    if ($value >= $GOOGLE_LIMIT) {
        return 'kyla';
    }
    if ($value <= -$GOOGLE_LIMIT) {
        return 'krenta';
    }
    return 'stabilus';
}

// Aktualumo kaitos lygis žodžiu
$CHANGE_WORDS = ['high' => 'auga', 'medium' => 'stabilus', 'low' => 'mažėja'];

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false) {
    http_response_code(404);
    exit('Tendencija nerasta.');
}

$query = $pdo->prepare('SELECT id, name FROM trends WHERE id = ?');
$query->execute([$id]);
$trend = $query->fetch();
if (!$trend) {
    http_response_code(404);
    exit('Tendencija nerasta.');
}

$result = evaluate_trend($pdo, $id);

// Seni duomenys: pirmiausia pasiūlome įvesti šiandienos, nebent naudotojas pasirinko „vis tiek“
$force = isset($_GET['force']) || isset($_POST['force']);
// „Plačiau“ iš tendencijos puslapio: tik peržiūra, naujų duomenų neprašome
$view = isset($_GET['view']);
// „Įvertinti iš naujo“: naudotojas renkasi – vertinti pagal esamus duomenis ar pirmiausia pridėti naujų
$choose = isset($_GET['choose']);
$show_old_prompt = $result['old_data'] && !$force && !$view && !$choose;

// Išsaugo vertinimą istorijoje (tendencijos puslapyje rodomas naujausias).
// Tą pačią dieną įvertinus dar kartą, šios dienos eilutė atnaujinama
function save_stage($pdo, $id, $result) {
    $query = $pdo->prepare(
        'INSERT INTO stage_evaluations
            (trend_id, evaluated_on, stage_key, score, max_score, close_key, period_start, period_end, user_id)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE
            stage_key = VALUES(stage_key), score = VALUES(score), max_score = VALUES(max_score),
            close_key = VALUES(close_key), period_start = VALUES(period_start),
            period_end = VALUES(period_end), user_id = VALUES(user_id)'
    );
    $query->execute([
        $id,
        date('Y-m-d'),
        $result['stage']['key'],
        $result['stage']['score'],
        $result['stage']['max'],
        $result['close']['key'] ?? null,
        $result['period'][0],
        $result['period'][1],
        $_SESSION['user_id'],
    ]);
}

// Paskutinis išsaugotas vertinimas
function last_saved($pdo, $id) {
    $query = $pdo->prepare(
        'SELECT evaluated_on, stage_key, period_end FROM stage_evaluations
         WHERE trend_id = ? ORDER BY evaluated_on DESC LIMIT 1'
    );
    $query->execute([$id]);
    return $query->fetch();
}

$saved = last_saved($pdo, $id);
$can_save = $result['ok'] && !$show_old_prompt;

// Ką tik pridėti duomenys per „Įvertinti iš naujo“ → „Pridėti naujų duomenų“:
// stadija įvertinama ir išsaugoma automatiškai (vieną kartą)
if (($_SESSION['evaluate_after_add'] ?? null) == $id) {
    unset($_SESSION['evaluate_after_add']);

    if ($result['ok']) {
        save_stage($pdo, $id, $result);
        $_SESSION['flash'] = 'Duomenys pridėti, stadija įvertinta iš naujo.';
        header('Location: evaluate.php?id=' . $id);
        exit;
    }
}

// „Įvertinti iš naujo“ (POST): išsaugome pagal naujausius duomenis
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $can_save) {
    check_csrf();
    save_stage($pdo, $id, $result);
    $_SESSION['flash'] = 'Stadija įvertinta iš naujo.';
    header('Location: evaluate.php?id=' . $id . ($force ? '&force=1' : ''));
    exit;
}

// Pirmą kartą atidarius vertinimą, jis išsaugomas automatiškai
if (!$saved && $can_save) {
    save_stage($pdo, $id, $result);
    $saved = last_saved($pdo, $id);
}

// Ar rezultatas pagal dabartinius duomenis skiriasi nuo išsaugoto
$differs = $saved && $can_save
    && ($saved['stage_key'] !== $result['stage']['key'] || $saved['period_end'] !== $result['period'][1]);

// Vertinimų istorija: visi šios tendencijos I lygio vertinimai, naujausi viršuje
$query = $pdo->prepare(
    'SELECT evaluated_on, stage_key, score, max_score, period_end
     FROM stage_evaluations WHERE trend_id = ? ORDER BY evaluated_on DESC'
);
$query->execute([$id]);
$history = $query->fetchAll();

// Dienos pokyčių lentelei: pokytis per dieną lyginant su ankstesne data
function add_changes($days, $field) {
    $prev = null;
    foreach ($days as $i => $day) {
        $days[$i][$field . '_change'] = null;
        if ($day[$field] === null) {
            continue;
        }
        if ($prev !== null) {
            $diff = days_between($days[$prev]['date'], $day['date']);
            $days[$i][$field . '_change'] = ($day[$field] - $days[$prev][$field]) / $diff;
        }
        $prev = $i;
    }
    return $days;
}

$days = $result['days'];
foreach (['popularity', 'saturation', 'engagement'] as $field) {
    $days = add_changes($days, $field);
}

// Grafiko duomenys: datos ir rodiklių reikšmės (null – tą dieną duomenų nėra)
$chart_dates = array_column($days, 'date');
$chart_popularity = array_column($days, 'popularity');
$chart_saturation = array_column($days, 'saturation');
$chart_engagement = array_map(fn($v) => $v === null ? null : round($v, 2), array_column($days, 'engagement'));

// Stadijų žymės grafike: pažymima tik ta data, kai stadija pasikeitė.
// Žymė dedama ties paskutine duomenų data, pagal kurią buvo vertinta (period_end)
$chart_marks = [];
$prev_stage = null;
foreach (array_reverse($history) as $row) {
    if ($row['stage_key'] === $prev_stage) {
        continue;
    }
    $prev_stage = $row['stage_key'];
    $index = array_search($row['period_end'], $chart_dates);
    if ($index !== false) {
        $chart_marks[] = ['index' => $index, 'text' => $STAGES[$row['stage_key']]['name'] ?? $row['stage_key']];
    }
}
?>

<!DOCTYPE html>
<html lang="lt">
<head>
    <meta charset="UTF-8">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <title>Vertinimas – <?php echo e($trend['name']); ?></title>
</head>
<body>
    <?php
    $back_url = 'trend.php?id=' . $trend['id'];
    require 'nav.php';
    ?>

    <h1><?php echo e($trend['name']); ?></h1>
    <p class="level-title">
        <span class="level-badge">I lygis</span>
        Gyvavimo ciklo stadijos vertinimas
    </p>

    <?php if ($choose): ?>
        <!-- Pasirinkimas prieš vertinant iš naujo -->
        <div class="form-card result-card">
            <h2>Kaip įvertinti iš naujo?</h2>
            <?php if (count($result['days']) > 0): ?>
                <?php if ($result['old_data']): ?>
                    <!-- Seni duomenys – ryškus geltonas įspėjimas -->
                    <div class="warning-banner">
                        ⚠ Naujausi duomenys yra iš <?php echo e($result['period'][1]); ?>, t. y. senesni nei
                        <?php echo $OLD_DATA_DAYS; ?> dienos. Rekomenduojama įvesti naujų duomenų.
                    </div>
                <?php else: ?>
                    <p class="hint">
                        Naujausi įvesti duomenys yra iš <?php echo e($result['period'][1]); ?>.
                    </p>
                <?php endif; ?>
            <?php endif; ?>

            <?php if (!$result['ok']): ?>
                <?php foreach ($result['missing'] as $line): ?>
                    <p class="missing-text"><?php echo e($line); ?></p>
                <?php endforeach; ?>
            <?php endif; ?>

            <div class="choice-actions">
                <a href="add_trend.php?trend_id=<?php echo $trend['id']; ?>&amp;then=evaluate"
                   class="btn-49 btn-49-colors link-btn">Pridėti naujų duomenų</a>

                <?php if ($result['ok']): ?>
                    <form action="evaluate.php?id=<?php echo $trend['id']; ?>" method="post">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="force" value="1">
                        <button type="submit" class="btn-49 btn-49-colors">Įvertinti pagal esamus duomenis</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

    <?php elseif ($show_old_prompt): ?>
        <!-- Naujausi duomenys senesni nei $OLD_DATA_DAYS dienos -->
        <div class="form-card result-card">
            <div class="warning-banner">
                Naujausi duomenys yra iš <?php echo e($result['period'][1]); ?>, t. y. senesni nei
                <?php echo $OLD_DATA_DAYS; ?> dienos. Įvedus šiandienos duomenis, vertinimas atspindės dabartinę būklę.
            </div>
            <div class="eval-actions">
                <a href="add_trend.php?trend_id=<?php echo $trend['id']; ?>&amp;then=evaluate"
                   class="btn-49 btn-49-colors link-btn">Įvesti šiandienos duomenis</a>
                <a href="evaluate.php?id=<?php echo $trend['id']; ?>&amp;force=1"
                   class="cta-login">Vis tiek įvertinti pagal senus duomenis</a>
            </div>
        </div>

    <?php elseif (!$result['ok']): ?>
        <!-- Duomenų nepakanka (FR-19) -->
        <div class="form-card result-card">
            <h2>Stadijos nustatyti negalima</h2>
            <?php foreach ($result['missing'] as $line): ?>
                <p class="missing-text"><?php echo e($line); ?></p>
            <?php endforeach; ?>
            <div class="eval-actions">
                <a href="add_trend.php?trend_id=<?php echo $trend['id']; ?>"
                   class="btn-49 btn-49-colors link-btn">Pridėti duomenų</a>
            </div>
        </div>

    <?php else: ?>
        <?php $stage = $result['stage']; ?>

        <!-- 1. Rezultatas -->
        <div class="form-card result-card">
            <p class="step-label">Labiausiai tikėtina stadija</p>
            <p class="stage-name"><?php echo e($stage['name']); ?></p>
            <p>
                Atitikimas: <strong><?php echo fmt_points($stage['score']); ?> iš <?php echo $stage['max']; ?></strong>
            </p>

            <?php if ($result['full_tie']): ?>
                <!-- Visiškos lygiosios: atkreipiamas naudotojo dėmesys -->
                <p class="brand-warning">
                    ⚠ <?php echo e($stage['name']); ?> ir <?php echo e($result['close']['name']); ?>
                    surinko vienodai pagal visas taisykles. Pasirinkta vėlesnė stadija.
                    Įveskite daugiau duomenų, kad vertinimas būtų aiškesnis.
                </p>
            <?php elseif ($result['close']): ?>
                <p>Artima stadija: <strong><?php echo e($result['close']['name']); ?></strong>
                   (surinko tiek pat taškų, tendencija gali pereiti į šią stadiją).</p>
            <?php endif; ?>

            <!-- „Labiausiai tikėtina“ jau pasako, kad tai ne galutinis faktas -->
            <p class="hint">
                Įvertinta <?php echo e($saved && !$differs ? $saved['evaluated_on'] : date('Y-m-d')); ?>
                pagal <?php echo e($result['period'][0]); ?> – <?php echo e($result['period'][1]); ?> duomenis.
            </p>

            <?php
            // Trumpas duomenų laikotarpis: per kelias dienas pokytis dar gali būti nepastebimas
            $short_days = $SHORT_PERIOD_DAYS ?? 3;
            $period_days = (int)round((strtotime($result['period'][1]) - strtotime($result['period'][0])) / 86400);
            ?>
            <?php if ($period_days < $short_days): ?>
                <p class="brand-warning">
                    ⚠ Duomenų laikotarpis – tik <?php echo $period_days; ?> d. Vertinimas preliminarus:
                    patikimesniam rezultatui įveskite bent <?php echo $short_days; ?> d. laikotarpio duomenis.
                </p>
            <?php endif; ?>

            <?php if ($result['old_data']): ?>
                <p class="hint">Dėmesio: vertinta pagal senesnius nei <?php echo $OLD_DATA_DAYS; ?> dienų duomenis.</p>
            <?php endif; ?>

            <?php if (count($result['missing']) > 0): ?>
                <?php foreach ($result['missing'] as $line): ?>
                    <p class="missing-text"><?php echo e($line); ?> Šis rodiklis neįskaičiuotas.</p>
                <?php endforeach; ?>
            <?php endif; ?>

            <?php if ($differs): ?>
                <p class="brand-warning">
                    ⚠ Įvesta naujų duomenų. Čia rodomas rezultatas pagal juos, o tendencijos puslapyje dar
                    išsaugotas ankstesnis vertinimas (<?php echo e($STAGES[$saved['stage_key']]['name'] ?? $saved['stage_key']); ?>).
                </p>
            <?php endif; ?>

            <!-- Iš naujo įvertinama pagal naujausius duomenis ir išsaugoma -->
            <!-- Įvertinti iš naujo: pirmiausia pasirenkama, ar pridėti naujų duomenų -->
            <div class="eval-actions">
                <a href="evaluate.php?id=<?php echo $trend['id']; ?>&amp;choose=1"
                   class="btn-49 btn-49-colors link-btn">↻ Įvertinti iš naujo</a>
            </div>
        </div>

        <!-- 2–3. Rodikliai ir stadijų atitikimas greta -->
        <div class="two-cols">
        <div>
        <h2>Rodikliai</h2>
        <?php
        $v = $result['values'];
        $l = $result['levels'];
        $src = $result['relevance_sources'];

        $relevance_parts = [];
        if (isset($src['google'])) {
            $relevance_parts[] = 'Google Trends (naujausia): ' . google_word($v['google_latest']);
        }
        if (isset($src['engagement'])) {
            $relevance_parts[] = 'įsitraukimas ' . $CHANGE_WORDS[$src['engagement']]
                . ' (' . fmt_change($v['engagement_change'], 2) . ' p. p. per d.)';
        }
        if (isset($src['popularity'])) {
            $relevance_parts[] = 'populiarumas ' . $CHANGE_WORDS[$src['popularity']]
                . ' (' . fmt_change($v['popularity_change']) . ' per d.)';
        }
        if (isset($src['saturation'])) {
            $relevance_parts[] = 'prisotinimas ' . $CHANGE_WORDS[$src['saturation']]
                . ' (' . fmt_change($v['saturation_change']) . ' per d.)';
        }

        $rows = [
            'spread'     => [fmt($v['spread']), 'TikTok Studio populiarumo vidurkis'],
            'growth'     => [$v['growth'] === null ? 'nėra duomenų' : fmt_change($v['growth']) . ' % per d.',
                             $v['growth_source']],
            'engagement' => [$v['engagement'] === null ? 'nėra duomenų' : fmt($v['engagement']) . ' %',
                             'Įsitraukimo vidurkis (nuo peržiūrų)'],
            'recreation' => [fmt($v['recreation']), 'TikTok Studio prisotinimo vidurkis'],
            'relevance'  => [$l['relevance'] === null ? 'nėra duomenų' : $CHANGE_WORDS[$l['relevance']],
                             implode('; ', $relevance_parts)],
        ];
        ?>
        <table class="trend-table">
            <tr>
                <th>Rodiklis</th>
                <th>Reikšmė</th>
                <th>Lygis</th>
                <th>Kaip gauta</th>
            </tr>
            <?php foreach ($rows as $key => $row): ?>
                <tr>
                    <td><?php echo e($INDICATOR_LABELS[$key]); ?></td>
                    <td><?php echo e($row[0]); ?></td>
                    <td><?php echo $l[$key] === null ? '–' : e($LEVEL_LABELS[$l[$key]]); ?></td>
                    <td class="small-text"><?php echo e($row[1]); ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
        </div>

        <!-- 3. Visų stadijų taškai -->
        <div>
        <h2>Stadijų atitikimas</h2>
        <table class="trend-table">
            <tr>
                <th>Stadija</th>
                <th>Taškai</th>
                <th>Pagrindinių sutapimų</th>
            </tr>
            <?php foreach ($result['ranking'] as $i => $row): ?>
                <tr <?php if ($i === 0) echo 'class="best-row"'; ?>>
                    <td><?php echo e($row['name']); ?></td>
                    <td><?php echo fmt_points($row['score']); ?> iš <?php echo $row['max']; ?></td>
                    <td><?php echo $row['main']; ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
        <p class="hint center-hint">Pagrindinis lygis sutampa – <?php echo fmt_points($MAIN_POINTS); ?> taškas,
            alternatyva – <?php echo fmt_points($ALT_POINTS); ?> taško. Paplitimo taškai dauginami iš <?php echo $WEIGHTS['spread']; ?>.</p>
        </div>
        </div>
    <?php endif; ?>

    <?php if (!$show_old_prompt && !$choose && count($days) > 0): ?>
        <!-- Rodiklių grafikas (vizualinė informacija) -->
        <h2>Rodiklių kaita</h2>
        <div class="chart-card">
            <div class="chart-legend">
                <span><i style="background:#257de0"></i>Populiarumas (0–100)</span>
                <span><i style="background:#f47230"></i>Prisotinimas (0–100)</span>
                <?php if (count($chart_marks) > 0): ?>
                    <span><i class="mark-line"></i>Stadijos pasikeitimas</span>
                <?php endif; ?>
            </div>
            <div class="chart-box"><canvas id="mainChart"></canvas></div>

            <p class="chart-subtitle">Įsitraukimas, %</p>
            <div class="chart-box small"><canvas id="engagementChart"></canvas></div>
        </div>

        <!-- 4–5. Duomenys pagal datas ir vertinimų istorija greta -->
        <div class="two-cols">
        <div>
        <h2>Duomenys pagal datas</h2>
        <table class="trend-table">
            <tr>
                <th>Data</th>
                <th>Populiarumas</th>
                <th>Prisotinimas</th>
                <th>Įsitraukimas</th>
                <th>Google Trends</th>
            </tr>
            <?php foreach ($days as $day): ?>
                <tr>
                    <td><?php echo e($day['date']); ?></td>
                    <td>
                        <?php echo fmt($day['popularity']); ?>
                        <span class="change"><?php echo fmt_change($day['popularity_change']); ?></span>
                    </td>
                    <td>
                        <?php echo fmt($day['saturation']); ?>
                        <span class="change"><?php echo fmt_change($day['saturation_change']); ?></span>
                    </td>
                    <td>
                        <?php echo $day['engagement'] === null ? 'nėra duomenų' : fmt($day['engagement']) . ' %'; ?>
                        <span class="change"><?php echo fmt_change($day['engagement_change'], 2); ?></span>
                    </td>
                    <td><?php echo google_word($day['google']); ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
        <p class="hint center-hint">Mažesni skaičiai šalia – pokytis per dieną, palyginti su ankstesne data.
            Kelių naudotojų tos pačios dienos duomenys suvidurkinti.</p>
        </div>

        <?php if (count($history) > 0): ?>
            <!-- 5. Vertinimų istorija: kada kokia stadija buvo nustatyta -->
            <div>
            <h2>Vertinimų istorija</h2>
            <table class="trend-table">
                <tr>
                    <th>Įvertinta</th>
                    <th>Stadija</th>
                    <th>Atitikimas</th>
                </tr>
                <?php foreach ($history as $i => $row): ?>
                    <tr <?php if ($i === 0) echo 'class="best-row"'; ?>>
                        <td><?php echo e($row['evaluated_on']); ?></td>
                        <td><?php echo e($STAGES[$row['stage_key']]['name'] ?? $row['stage_key']); ?></td>
                        <td><?php echo fmt_points($row['score']); ?> iš <?php echo fmt_points($row['max_score']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
            <p class="hint center-hint">Naujausias vertinimas paryškintas. Vienai dienai saugomas vienas vertinimas.</p>
            </div>
        <?php endif; ?>
        </div>
    <?php endif; ?>
    <?php if (!$show_old_prompt && !$choose && count($days) > 0): ?>
        <!-- Chart.js biblioteka grafikams piešti -->
        <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.js"></script>
        <script>
            // Duomenys iš PHP
            const dates = <?php echo json_encode($chart_dates); ?>;
            const popularity = <?php echo json_encode($chart_popularity); ?>;
            const saturation = <?php echo json_encode($chart_saturation); ?>;
            const engagement = <?php echo json_encode($chart_engagement); ?>;
            const marks = <?php echo json_encode($chart_marks, JSON_UNESCAPED_UNICODE); ?>;

            // Punktyrinė linija ir užrašas ties data, kai pasikeitė stadija
            const stageMarks = {
                id: 'stageMarks',
                afterDatasetsDraw(chart) {
                    const ctx = chart.ctx;
                    const area = chart.chartArea;
                    ctx.save();
                    marks.forEach(function (mark) {
                        const x = chart.scales.x.getPixelForValue(mark.index);
                        ctx.strokeStyle = '#888';
                        ctx.lineWidth = 1.5;
                        ctx.setLineDash([6, 4]);
                        ctx.beginPath();
                        ctx.moveTo(x, area.top + 14);
                        ctx.lineTo(x, area.bottom);
                        ctx.stroke();
                        ctx.setLineDash([]);
                        ctx.fillStyle = '#555';
                        ctx.font = '12px "DM Sans", sans-serif';
                        ctx.textAlign = 'center';
                        ctx.fillText(mark.text, x, area.top + 8);
                    });
                    ctx.restore();
                }
            };

            // Bendri abiejų grafikų nustatymai
            const options = {
                responsive: true,
                maintainAspectRatio: false,
                spanGaps: true, // jei kurią dieną duomenų nėra, linija nenutrūksta
                interaction: { mode: 'index', intersect: false },
                plugins: { legend: { display: false } },
                scales: { x: { grid: { display: false } } }
            };

            new Chart(document.getElementById('mainChart'), {
                type: 'line',
                data: {
                    labels: dates,
                    datasets: [
                        { label: 'Populiarumas', data: popularity, borderColor: '#257de0',
                          backgroundColor: '#257de0', borderWidth: 2, tension: 0.25 },
                        { label: 'Prisotinimas', data: saturation, borderColor: '#f47230',
                          backgroundColor: '#f47230', borderWidth: 2, borderDash: [3, 3], tension: 0.25 }
                    ]
                },
                options: { ...options, layout: { padding: { top: 10 } },
                           scales: { ...options.scales, y: { min: 0, max: 100 } } },
                plugins: [stageMarks]
            });

            new Chart(document.getElementById('engagementChart'), {
                type: 'line',
                data: {
                    labels: dates,
                    datasets: [
                        { label: 'Įsitraukimas, %', data: engagement, borderColor: '#00b894',
                          backgroundColor: '#00b894', borderWidth: 2, tension: 0.25 }
                    ]
                },
                options: options
            });
        </script>
    <?php endif; ?>

    <?php require 'footer.php'; ?>
</body>
</html>