<?php
// =========================
// Antrojo lygio vertinimo nustatymai: tinkamumas PŽ komunikacijai
// =========================
// Kriterijų lygių aprašymai ir rekomendacijos taisyklės (autorės sprendimai 2026-11-24).
// Ribas ir tekstus keisti tik šiame faile.

// Kriterijai: raktas => [pavadinimas, [low, medium, high aprašymai]]
// Reputacinei rizikai „high“ reiškia blogai (didelė rizika)
$CRITERIA = [
    'brand_fit' => ['Atitikimas PŽ', [
        'low'    => 'Tendencijos tema prieštarauja PŽ krypčiai arba su ja nesusijusi.',
        'medium' => 'Tendencijos tema bendrinė, ją galima pritaikyti PŽ.',
        'high'   => 'Tendencijos tema yra toje pačioje srityje kaip PŽ.',
    ]],
    'audience_fit' => ['Auditorijos atitikimas', [
        'low'    => 'Tendencijos auditorija neatitinka PŽ tikslinės auditorijos (pvz., kito amžiaus ar kitų interesų).',
        'medium' => 'Tendencijos auditorija iš dalies sutampa su PŽ tiksline auditorija.',
        'high'   => 'Tendencijos auditorija visiškai arba beveik visiškai atitinka PŽ tikslinę auditoriją.',
    ]],
    'values_fit' => ['Vertybių atitikimas', [
        'low'    => 'Tendencijos tema ar žinutė prieštarauja PŽ vertybėms arba su jomis nesusijusi.',
        'medium' => 'Tendencija iš dalies dera su PŽ vertybėmis.',
        'high'   => 'Tendencijos tema ir žinutė visiškai dera su PŽ vertybėmis.',
    ]],
    'tone_fit' => ['Komunikacijos tono atitikimas', [
        'low'    => 'Tendencijos stilius visiškai nesutampa su PŽ tonu (pvz., absurdiškas humoras ir formalus PŽ).',
        'medium' => 'Tendencijos stilius iš dalies sutampa su PŽ tonu, jį reikėtų pritaikyti.',
        'high'   => 'Tendencijos stilius (humoras, formalumas, kalbos stilius) labai sutampa su PŽ tonu.',
    ]],
    'authenticity' => ['Autentiškumas', [
        'low'    => 'Tendencija neturi ryšio su PŽ produktu, paslauga ar komunikacija, todėl jos panaudojimas atrodytų pritemptas.',
        'medium' => 'Tendencija turi dalinį ryšį su PŽ produktu ar paslauga, todėl ją galima pritaikyti su papildomomis pastangomis.',
        'high'   => 'Tendencija tiesiogiai susijusi su PŽ produktu ar paslauga, todėl ją galima pritaikyti natūraliai.',
    ]],
    'sentiment' => ['Sentimentas', [
        'low'    => 'Komentarų tonas daugiausia neigiamas.',
        'medium' => 'Komentarų tonas mišrus arba neutralus.',
        'high'   => 'Komentarų tonas daugiausia teigiamas.',
    ]],
    'risk' => ['Reputacinė rizika', [
        'low'    => 'Tendencija nesusijusi su jautriomis, politinėmis ar socialinėmis temomis; rizikos nėra arba ji maža.',
        'medium' => 'Tendencija gali sukelti neigiamų reakcijų, priklausomai nuo to, kaip PŽ ją pritaikys.',
        'high'   => 'Tendencija susijusi su jautriomis temomis arba gali neigiamai paveikti PŽ reputaciją.',
    ]],
];

// Iš šių 5 kriterijų skaičiuojamas PŽ tinkamumas
$FIT_CRITERIA = ['brand_fit', 'audience_fit', 'values_fit', 'tone_fit', 'authenticity'];

// Lygių užrašai (reputacinei rizikai – moteriška giminė)
$LEVEL_WORDS = ['low' => 'Žemas', 'medium' => 'Vidutinis', 'high' => 'Aukštas'];
$RISK_WORDS  = ['low' => 'Žema', 'medium' => 'Vidutinė', 'high' => 'Aukšta'];

// Sentimento pasiūlymas iš komentarų tono: teigiamas +1, neutralus ir mišrus 0, neigiamas -1
$TONE_VALUES = ['positive' => 1, 'neutral' => 0, 'mixed' => 0, 'negative' => -1];
$SENTIMENT_LIMIT = 0.33;  // >= 0,33 aukštas, <= -0,33 žemas

// Rekomendacijos
$RECOMMENDATIONS = [
    'use'      => 'Naudoti',
    'use_fast' => 'Naudoti greitai',
    'monitor'  => 'Stebėti',
    'avoid'    => 'Vengti',
];

// Rekomendacija pagal stadiją ir PŽ tinkamumą: stadija => [low, medium, high]
$RECOMMENDATION_TABLE = [
    'emergence' => ['low' => 'avoid', 'medium' => 'monitor',  'high' => 'use'],
    'growth'    => ['low' => 'avoid', 'medium' => 'monitor',  'high' => 'use'],
    'peak'      => ['low' => 'avoid', 'medium' => 'use_fast', 'high' => 'use_fast'],
    'decline'   => ['low' => 'avoid', 'medium' => 'avoid',    'high' => 'use_fast'],
    'fade'      => ['low' => 'avoid', 'medium' => 'avoid',    'high' => 'avoid'],
];

// PŽ tinkamumas iš 5 kriterijų (variantas B):
// aukštas – nėra „žemų“ ir bent 3 „aukšti“; žemas – 2 ar daugiau „žemų“; kitaip vidutinis
function fit_level($levels) {
    global $FIT_CRITERIA;

    $low = 0;
    $high = 0;
    foreach ($FIT_CRITERIA as $key) {
        if ($levels[$key] === 'low') {
            $low++;
        } elseif ($levels[$key] === 'high') {
            $high++;
        }
    }

    if ($low >= 2) {
        return 'low';
    }
    if ($low === 0 && $high >= 3) {
        return 'high';
    }
    return 'medium';
}

// Rekomendacija ir jos paaiškinimai.
// Grąžina ['key' => 'avoid', 'fit' => 'medium', 'reasons' => [...], 'warnings' => [...], 'note' => ...]
function recommend($stage_key, $levels) {
    global $CRITERIA, $FIT_CRITERIA, $RECOMMENDATION_TABLE;

    $fit = fit_level($levels);
    $result = ['key' => null, 'fit' => $fit, 'reasons' => [], 'warnings' => [], 'note' => null];

    // Įspėjimai prie kiekvieno žemo PŽ tinkamumo kriterijaus
    foreach ($FIT_CRITERIA as $key) {
        if ($levels[$key] === 'low') {
            $result['warnings'][] = $CRITERIA[$key][0] . ' žemas: ' . $CRITERIA[$key][1]['low'];
        }
    }

    // 1. Stabdžiai
    if ($levels['sentiment'] === 'low') {
        $result['reasons'][] = 'Sentimentas žemas – komentarų tonas daugiausia neigiamas.';
    }
    if ($levels['risk'] === 'high') {
        $result['reasons'][] = 'Reputacinė rizika aukšta.';
    }
    if (count($result['reasons']) > 0) {
        $result['key'] = 'avoid';
        return $result;
    }

    // 2. Stadija ir PŽ tinkamumas
    $result['key'] = $RECOMMENDATION_TABLE[$stage_key][$fit] ?? 'avoid';

    if ($stage_key === 'decline' && $result['key'] === 'use_fast') {
        $result['note'] = 'Naudokite tik turėdami originalią, išskirtinę idėją.';
    }
    return $result;
}

// Sentimento pasiūlymas iš įrašų komentarų tono per laikotarpį.
// Grąžina ['level' => 'high', 'average' => 0.5, 'count' => 4] arba null, jei tono duomenų nėra
function suggest_sentiment($pdo, $trend_id, $from, $to) {
    global $TONE_VALUES, $SENTIMENT_LIMIT;

    $query = $pdo->prepare(
        'SELECT po.comment_tone
         FROM post_observations po
         JOIN tracked_posts p ON p.id = po.post_id
         WHERE p.trend_id = ? AND po.observed_on BETWEEN ? AND ?
           AND po.comment_tone IS NOT NULL'
    );
    $query->execute([$trend_id, $from, $to]);

    $values = [];
    foreach ($query->fetchAll(PDO::FETCH_COLUMN) as $tone) {
        if (isset($TONE_VALUES[$tone])) {
            $values[] = $TONE_VALUES[$tone];
        }
    }
    if (count($values) === 0) {
        return null;
    }

    $average = array_sum($values) / count($values);
    $level = $average >= $SENTIMENT_LIMIT ? 'high' : ($average <= -$SENTIMENT_LIMIT ? 'low' : 'medium');

    return ['level' => $level, 'average' => $average, 'count' => count($values)];
}