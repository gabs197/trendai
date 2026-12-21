<?php

// Įrašo pavadinimas: naudotojo įrašytas, o jei jo nėra – iš nuorodos, pvz., „@vartotojas“
function post_label($url, $label = null) {
    if ($label !== null && trim($label) !== '') {
        return $label;
    }
    if (preg_match('#/@([^/?]+)/video/#', $url, $match)) {
        return '@' . $match[1];
    }
    return 'TikTok įrašas';
}

// Pašalina tarpus iš skaičiaus, pvz., „104 600“ -> „104600“
function clean_number($text) {
    return str_replace([' ', "\u{00A0}"], '', trim($text));
}

// Skaičius su tarpais tarp tūkstančių, pvz., 104600 -> „104 600“
// (\u{00A0} yra nelaužiamas tarpas, kad skaičius nepersikeltų į kitą eilutę)
function format_number($value) {
    return number_format((int)$value, 0, ',', "\u{00A0}");
}

// Vartotojo vardas: 3–50 simbolių, lotyniškos raidės, skaičiai ir apatinis brūkšnys
function is_valid_username($username) {
    return preg_match('/^[A-Za-z0-9_]{3,50}$/', $username) === 1;
}

// Slaptažodis: bent 8 simboliai, ne daugiau 72 baitų, didžioji ir mažoji raidė,
// skaičius ir specialusis simbolis, be tarpų (tos pačios taisyklės kaip registracijoje)
function is_valid_password($password) {
    return mb_strlen($password, 'UTF-8') >= 8
        && strlen($password) <= 72
        && preg_match('/[A-Z]/', $password)
        && preg_match('/[a-z]/', $password)
        && preg_match('/[0-9]/', $password)
        && preg_match('/[\p{P}\p{S}]/u', $password)
        && !preg_match('/\s/u', $password);
}

// =========================
// Tendencijų tipai ir sritys (filtrams)
// =========================

// Pasirinkimų sąrašas iš lentelės: [id => pavadinimas]
// $table gali būti tik 'trend_types' arba 'trend_areas'
function load_options($pdo, $table) {
    if (!in_array($table, ['trend_types', 'trend_areas'], true)) {
        return [];
    }
    $rows = $pdo->query("SELECT id, name FROM $table ORDER BY sort_order, name")->fetchAll();
    return array_column($rows, 'name', 'id');
}

// Iš formos atsiųstų reikšmių paliekame tik tas, kurios tikrai yra sąraše
function picked_ids($input, $options) {
    if (!is_array($input)) {
        return [];
    }
    $ids = array_map('intval', $input);
    return array_values(array_unique(array_filter($ids, fn($id) => isset($options[$id]))));
}

// Išsaugo tendencijos tipus ir sritis (seni pakeičiami naujais)
function save_trend_tags($pdo, $trend_id, $type_ids, $area_ids) {
    $pdo->prepare('DELETE FROM trend_type_links WHERE trend_id = ?')->execute([$trend_id]);
    $pdo->prepare('DELETE FROM trend_area_links WHERE trend_id = ?')->execute([$trend_id]);

    $query = $pdo->prepare('INSERT INTO trend_type_links (trend_id, type_id) VALUES (?, ?)');
    foreach ($type_ids as $id) {
        $query->execute([$trend_id, $id]);
    }

    $query = $pdo->prepare('INSERT INTO trend_area_links (trend_id, area_id) VALUES (?, ?)');
    foreach ($area_ids as $id) {
        $query->execute([$trend_id, $id]);
    }
}

// Tipų ar sričių sąrašą („Garsas|Tema“) paverčia ženkliukais
// $kind: 'type' arba 'area' (skirtingi stiliai)
function tag_pills($list, $kind) {
    if ($list === null || $list === '') {
        return '';
    }
    $html = '';
    foreach (explode('|', $list) as $name) {
        $html .= '<span class="tag-pill tag-' . $kind . '">'
            . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '</span>';
    }
    return $html;
}

// =========================
// Rikiavimas (Visos ir Mano tendencijos)
// =========================

// Rikiavimo variantai: raktas => [užrašas sąraše, SQL rikiavimas]
// SQL dalis paimama tik iš šio sąrašo, todėl naudotojas negali įterpti savo SQL
function sort_options() {
    return [
        'name_asc'    => ['Pavadinimas A–Ž', 't.name ASC'],
        'name_desc'   => ['Pavadinimas Ž–A', 't.name DESC'],
        'last_desc'   => ['Naujausias fiksavimas', 'MAX(o.observed_on) IS NULL, MAX(o.observed_on) DESC, t.name'],
        'last_asc'    => ['Seniausias fiksavimas', 'MAX(o.observed_on) IS NULL, MAX(o.observed_on) ASC, t.name'],
        'created_desc'=> ['Naujausiai pridėtos', 't.created_at DESC'],
        'created_asc' => ['Seniausiai pridėtos', 't.created_at ASC'],
    ];
}

// Google Trends nuoroda su tendencijos pavadinimu paieškoje (paskutinis mėnuo, visas pasaulis).
// Pavadinimas užkoduojamas du kartus, kaip tai daro pats Google Trends (tarpas -> %2520)
function google_trends_url($name) {
    $url = 'https://trends.google.com/explore?geo=Worldwide&date=today%201-m';
    if (trim($name) !== '') {
        $url .= '&q=' . rawurlencode(rawurlencode(trim($name)));
    }
    return $url;
}

// TikTok paieškos nuoroda su tendencijos pavadinimu, pvz., „you're a villain but“
// -> https://www.tiktok.com/search?q=you%27re%20a%20villain%20but
function tiktok_search_url($name) {
    return 'https://www.tiktok.com/search?q=' . rawurlencode(trim($name));
}

// Trumpą TikTok nuorodą (pvz., https://vm.tiktok.com/ZN8uFV7sP/) paverčia pilna:
// https://www.tiktok.com/@kurejas/video/123...
// Pilnoje nuorodoje matyti kūrėjas, o tas pats įrašas neišsisaugo du kartus.
// Jei nepavyksta (nėra interneto, TikTok neatsako), grąžinama pradinė nuoroda.
function resolve_tiktok_url($url) {
    $host = strtolower((string)parse_url($url, PHP_URL_HOST));
    $path = (string)parse_url($url, PHP_URL_PATH);

    // Sekame tik TikTok trumpąsias nuorodas, ne bet kokius adresus
    $is_short = in_array($host, ['vm.tiktok.com', 'vt.tiktok.com'], true)
        || (in_array($host, ['tiktok.com', 'www.tiktok.com'], true) && str_starts_with($path, '/t/'));

    if (!$is_short || !function_exists('curl_init')) {
        return $url;
    }

    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_FOLLOWLOCATION => true,   // sekame peradresavimus iki galutinio adreso
        CURLOPT_MAXREDIRS      => 5,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 8,
        CURLOPT_USERAGENT      => 'Mozilla/5.0',
    ]);
    curl_exec($curl);
    $final = (string)curl_getinfo($curl, CURLINFO_EFFECTIVE_URL);
    curl_close($curl);

    // Paliekame tik aiškią įrašo nuorodą be papildomų parametrų (?is_from_webapp=...)
    if (preg_match('#^https://(www\.)?tiktok\.com/@[^/?]+/video/\d+#', $final, $match)) {
        return $match[0];
    }
    return $url;
}

// Nuoroda turi būti https ir TikTok adresas
function is_valid_tiktok_url($url) {
    if ($url === '' || strlen($url) > 500 || filter_var($url, FILTER_VALIDATE_URL) === false) {
        return false;
    }

    $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
    $host = strtolower((string)parse_url($url, PHP_URL_HOST));

    return $scheme === 'https'
        && ($host === 'tiktok.com' || str_ends_with($host, '.tiktok.com'));
}