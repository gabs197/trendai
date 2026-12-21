<?php
// =========================
// Pirmojo lygio vertinimo nustatymai
// =========================
// Visos ribos ir stadijų aprašymai laikomi čia, vienoje vietoje.
// Po testavimo ribas galima keisti tik šiame faile.

// Lygiai: low = žemas, medium = vidutinis, high = aukštas
$LEVEL_LABELS = [
    'low'    => 'žemas',
    'medium' => 'vidutinis',
    'high'   => 'aukštas',
];

// Rodiklių pavadinimai, rodomi rezultate
$INDICATOR_LABELS = [
    'spread'     => 'Paplitimas',
    'growth'     => 'Augimo greitis',
    'engagement' => 'Vartotojų įsitraukimas',
    'recreation' => 'Pakartotinis turinio kūrimas',
    'relevance'  => 'Aktualumo kaita',
];

// Ribos: [nuo kiek vidutinis, nuo kiek aukštas]
// Pvz., [40, 70]: 0–39 žemas, 40–69 vidutinis, 70–100 aukštas
$LIMITS = [
    'popularity' => [40, 70],  // TikTok Studio populiarumas (paplitimas)
    'saturation' => [40, 70],  // TikTok Studio prisotinimas (pakartotinis kūrimas)
    'engagement' => [4, 8],    // įsitraukimas, % nuo peržiūrų
    'growth'     => [5, 20],   // peržiūrų prieaugis, % per dieną (pradinės ribos)
];

// Google Trends: kyla = +1, stabilus = 0, krenta / nėra paieškų = -1.
// Imama naujausios dienos reikšmė (kelių naudotojų – vidurkis)
$GOOGLE_LIMIT = 0.33;      // >= 0,33 kyla, <= -0,33 krenta, tarp jų stabilus

// Kada pokytis per dieną laikomas stabiliu (aktualumo kaitai)
$STABLE_ENGAGEMENT = 0.3;  // procentiniai punktai per dieną
$STABLE_SATURATION = 2;    // balai per dieną
$STABLE_POPULARITY = 2;    // balai per dieną (pridėta 2026-11-24)

// Vertinimo laikotarpis ir duomenų pakankamumas
$MAX_FIXINGS    = 7;  // imami ne daugiau kaip 7 paskutiniai fiksavimai
$MIN_DATES      = 2;  // reikia bent 2 skirtingų datų
$MIN_INDICATORS = 3;  // reikia bent 3 iš 5 rodiklių
$OLD_DATA_DAYS  = 2;  // senesni nei 2 d. duomenys -> siūloma įvesti naujus (pakeista 2026-12-10, buvo 7)
$SHORT_PERIOD_DAYS = 3;  // trumpesnis laikotarpis -> vertinimas preliminarus (pridėta 2026-12-16)

// Taškai už sutapimą
$MAIN_POINTS = 1;    // pagrindinis lygis
$ALT_POINTS  = 0.5;  // alternatyva (skliaustuose)

// Rodiklių svoriai (taškai dauginami). Autorės sprendimas 2026-12-03:
// paplitimas (TikTok Studio populiarumas) svarbiausias, todėl ×2
$WEIGHTS = [
    'spread'     => 2,
    'growth'     => 1,
    'engagement' => 1,
    'recreation' => 1,
    'relevance'  => 1,
];

// Stadijų aprašymai (autorės sprendimas).
// main – pagrindiniai lygiai, alt – alternatyvos skliaustuose
$STAGES = [
    'emergence' => [
        'name' => 'Atsiradimas',
        'rules' => [
            'spread'     => ['main' => ['low'],    'alt' => []],
            'growth'     => ['main' => ['medium'], 'alt' => ['high']],
            'engagement' => ['main' => ['low'],    'alt' => ['medium']],
            'recreation' => ['main' => ['medium'], 'alt' => ['low']],
            'relevance'  => ['main' => ['medium'], 'alt' => ['high']],
        ],
    ],
    'growth' => [
        'name' => 'Plitimas',
        'rules' => [
            'spread'     => ['main' => ['medium'], 'alt' => ['high']],
            'growth'     => ['main' => ['high'],   'alt' => []],
            'engagement' => ['main' => ['medium'], 'alt' => ['high']],
            'recreation' => ['main' => ['medium'], 'alt' => ['high']],
            'relevance'  => ['main' => ['high'],   'alt' => []],
        ],
    ],
    'peak' => [
        'name' => 'Pikas',
        'rules' => [
            'spread'     => ['main' => ['high'],           'alt' => []],
            'growth'     => ['main' => ['medium'],         'alt' => []],
            'engagement' => ['main' => ['high'],           'alt' => []],
            'recreation' => ['main' => ['high'],           'alt' => []],
            'relevance'  => ['main' => ['medium', 'high'], 'alt' => []],
        ],
    ],
    'decline' => [
        'name' => 'Nuosmukis',
        'rules' => [
            'spread'     => ['main' => ['high'],   'alt' => ['medium', 'low']],  // „žemas“ pridėtas 2026-12-03
            'growth'     => ['main' => ['low'],    'alt' => []],
            'engagement' => ['main' => ['medium'], 'alt' => []],
            'recreation' => ['main' => ['medium'], 'alt' => ['low', 'high']],  // „aukštas“ pridėtas 2026-12-03
            'relevance'  => ['main' => ['medium'], 'alt' => ['low']],
        ],
    ],
    'fade' => [
        'name' => 'Išnykimas / transformacija',
        'rules' => [
            'spread'     => ['main' => ['medium'], 'alt' => ['low']],
            'growth'     => ['main' => ['low'],    'alt' => []],
            'engagement' => ['main' => ['low'],    'alt' => []],
            'recreation' => ['main' => ['low'],    'alt' => ['high']],  // „aukštas“ pridėtas 2026-12-03
            'relevance'  => ['main' => ['low'],    'alt' => []],
        ],
    ],
];

// Lygiosioms išskirti: pirmiausia žiūrima šių rodiklių
$TIE_BREAK = ['growth', 'relevance'];

// Skaičių paverčia lygiu pagal ribas, pvz., level_by_limits(55, [40, 70]) -> 'medium'
function level_by_limits($value, $limits) {
    if ($value === null) {
        return null;  // nėra duomenų – ne žemas lygis
    }
    if ($value >= $limits[1]) {
        return 'high';
    }
    if ($value >= $limits[0]) {
        return 'medium';
    }
    return 'low';
}