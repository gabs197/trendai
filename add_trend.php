<?php
require 'auth.php';
require_login();
require 'db.php';
require 'helpers.php';

date_default_timezone_set('Europe/Vilnius');

function e($text) {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

$google_options = [
    'up' => 'Kyla',
    'stable' => 'Stabilus',
    'down' => 'Krenta',
    'none' => 'Beveik nėra paieškų',
];

// Tipų ir sričių sąrašai iš duomenų bazės
$type_options = load_options($pdo, 'trend_types');
$area_options = load_options($pdo, 'trend_areas');

// Ar tendencija jau pasirinkta (iš adreso arba iš formos)?
$selected_trend = null;
$trend_id_input = $_GET['trend_id'] ?? $_POST['trend_id'] ?? '';

if ($trend_id_input !== '') {
    $selected_id = filter_var($trend_id_input, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    if ($selected_id !== false) {
        $query = $pdo->prepare('SELECT id, name FROM trends WHERE id = ?');
        $query->execute([$selected_id]);
        $selected_trend = $query->fetch();
    }

    if (!$selected_trend) {
        http_response_code(404);
        exit('Tendencija nerasta.');
    }
}

// Atėjus iš „Įvertinti iš naujo“: išsaugojus duomenis stadija įvertinama automatiškai
$then_evaluate = ($_GET['then'] ?? $_POST['then'] ?? '') === 'evaluate';

$message = '';

$name = $selected_trend ? $selected_trend['name'] : '';
$observed_on = date('Y-m-d');
$popularity = '';
$saturation = '';
$google_trend = '';
$type_ids = [];
$area_ids = [];

// Grįžus iš 2 žingsnio, užpildome formą anksčiau įvestais duomenimis
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $pending = $_SESSION['pending'] ?? null;
    $same_trend = $pending && $pending['trend_id'] == ($selected_trend['id'] ?? null);

    if (isset($_GET['resume']) && $same_trend) {
        $name = $pending['name'];
        $observed_on = $pending['observed_on'];
        $popularity = $pending['popularity'];
        $saturation = $pending['saturation'];
        $google_trend = $pending['google_trend'];
        $type_ids = $pending['types'] ?? [];
        $area_ids = $pending['areas'] ?? [];
        $then_evaluate = !empty($pending['then_evaluate']);
    } else {
        // Nauja forma: seni nebaigti duomenys nebereikalingi
        unset($_SESSION['pending']);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $name = $selected_trend ? $selected_trend['name'] : trim($_POST['name'] ?? '');
    $observed_on = $_POST['observed_on'] ?? '';
    $popularity = trim($_POST['popularity'] ?? '');
    $saturation = trim($_POST['saturation'] ?? '');
    $google_trend = $_POST['google_trend'] ?? '';

    // Tipai ir sritys renkami tik kuriant naują tendenciją
    if (!$selected_trend) {
        $type_ids = picked_ids($_POST['types'] ?? [], $type_options);
        $area_ids = picked_ids($_POST['areas'] ?? [], $area_options);
    }

    $score_rule = ['options' => ['min_range' => 0, 'max_range' => 100]];
    $date = DateTime::createFromFormat('Y-m-d', $observed_on);

    // Ar tokia tendencija jau yra? (tik kuriant naują)
    $name_taken = false;

    if (!$selected_trend && $name !== '') {
        $query = $pdo->prepare('SELECT id FROM trends WHERE name = ?');
        $query->execute([$name]);
        $name_taken = (bool)$query->fetch();
    }

    if ($name === '' || mb_strlen($name, 'UTF-8') > 100) {
        $message = 'Įveskite tendencijos pavadinimą (iki 100 simbolių).';

    } elseif ($name_taken) {
        $message = 'Tokia tendencija jau yra. Ją galite pradėti stebėti skiltyje „Visos tendencijos“.';

    } elseif (!$selected_trend && count($type_ids) === 0) {
        $message = 'Pažymėkite bent vieną tendencijos tipą.';

    } elseif (!$selected_trend && count($area_ids) === 0) {
        $message = 'Pažymėkite bent vieną tendencijos sritį.';

    } elseif (!$date || $date->format('Y-m-d') !== $observed_on) {
        $message = 'Įveskite teisingą fiksavimo datą.';

    } elseif ($observed_on > date('Y-m-d')) {
        $message = 'Fiksavimo data negali būti ateityje.';

    } elseif ($popularity === '') {
        // Populiarumas privalomas: be jo negalima įvertinti paplitimo
        $message = 'Įveskite TikTok Studio populiarumą.';

    } elseif (filter_var($popularity, FILTER_VALIDATE_INT, $score_rule) === false) {
        $message = 'Populiarumas turi būti sveikasis skaičius nuo 0 iki 100.';

    } elseif ($saturation === '') {
        // Prisotinimas privalomas: be jo negalima įvertinti pakartotinio kūrimo
        $message = 'Įveskite TikTok Studio turinio prisotinimą.';

    } elseif (filter_var($saturation, FILTER_VALIDATE_INT, $score_rule) === false) {
        $message = 'Turinio prisotinimas turi būti sveikasis skaičius nuo 0 iki 100.';

    } elseif ($google_trend !== '' && !isset($google_options[$google_trend])) {
        $message = 'Pasirinkite Google Trends kryptį iš sąrašo.';

    } else {
        // Kol kas nieko nesaugome: duomenis laikome sesijoje iki 2 žingsnio
        $_SESSION['pending'] = [
            'trend_id' => $selected_trend ? $selected_trend['id'] : null,
            'name' => $name,
            'observed_on' => $observed_on,
            'popularity' => $popularity,
            'saturation' => $saturation,
            'google_trend' => $google_trend,
            'types' => $type_ids,
            'areas' => $area_ids,
            'then_evaluate' => $then_evaluate,
        ];

        header('Location: add_post.php?pending=1');
        exit;
    }
}

// Grįžimas: esama tendencija -> jos puslapis;
// nauja tendencija -> adminui dashboard, vartotojui „Mano tendencijos“
if ($selected_trend) {
    $back_url = 'trend.php?id=' . $selected_trend['id'];
} elseif (is_admin()) {
    $back_url = 'dashboard.php';
} else {
    $back_url = $_SESSION['last_list'] ?? 'my_trends.php';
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
    <title>Tendencijos rodikliai</title>
</head>
<body>
    <?php require 'nav.php'; ?>

    <div class="form-card">
        <div class="progress">
            <span class="dot active"></span>
            <span class="dot"></span>
        </div>
        <p class="step-label">1 žingsnis iš 2</p>

        <h1>Tendencijos rodikliai</h1>
        <p class="subtitle">
            <?php if ($selected_trend): ?>
                Nauji duomenys tendencijai „<?php echo e($selected_trend['name']); ?>“.
            <?php else: ?>
                Įveskite naujos tendencijos pavadinimą ir šios dienos rodiklius.
            <?php endif; ?>
        </p>

        <form action="add_trend.php" method="post">
            <?php echo csrf_field(); ?>

            <?php if ($then_evaluate): ?>
                <input type="hidden" name="then" value="evaluate">
            <?php endif; ?>

            <?php if ($selected_trend): ?>
                <input type="hidden" name="trend_id" value="<?php echo $selected_trend['id']; ?>">
            <?php else: ?>
                <div class="warning-banner">
                    ⚠ Prieš pridėdami naują tendenciją, patikrinkite, ar jos dar nėra skiltyje
                    <a href="all_trends.php">„Visos tendencijos“</a>.
                </div>

                <label for="name">Tendencijos pavadinimas *</label>
                <input type="text" id="name" name="name"
                       maxlength="100" autocomplete="off"
                       value="<?php echo e($name); ?>" required>

                <fieldset class="check-group">
                    <legend>Tendencijos tipas * <span class="legend-hint">(galima pažymėti kelis)</span></legend>
                    <?php foreach ($type_options as $id => $label): ?>
                        <label class="check-pill">
                            <input type="checkbox" name="types[]" value="<?php echo $id; ?>"
                                <?php if (in_array($id, $type_ids)) echo 'checked'; ?>>
                            <span><?php echo e($label); ?></span>
                        </label>
                    <?php endforeach; ?>
                </fieldset>

                <fieldset class="check-group">
                    <legend>Sritis * <span class="legend-hint">(galima pažymėti kelias)</span></legend>
                    <?php foreach ($area_options as $id => $label): ?>
                        <label class="check-pill">
                            <input type="checkbox" name="areas[]" value="<?php echo $id; ?>"
                                <?php if (in_array($id, $area_ids)) echo 'checked'; ?>>
                            <span><?php echo e($label); ?></span>
                        </label>
                    <?php endforeach; ?>
                </fieldset>
            <?php endif; ?>

            <label for="observed_on">Fiksavimo data *</label>
            <input type="date" id="observed_on" name="observed_on"
                   max="<?php echo date('Y-m-d'); ?>"
                   value="<?php echo e($observed_on); ?>" required>

            <label for="popularity">TikTok Studio populiarumas (0–100) *</label>
            <input type="number" id="popularity" name="popularity" class="score"
                   min="0" max="100" step="1" value="<?php echo e($popularity); ?>" required>

            <label for="saturation">TikTok Studio turinio prisotinimas (0–100) *</label>
            <input type="number" id="saturation" name="saturation" class="score"
                   min="0" max="100" step="1" value="<?php echo e($saturation); ?>" required>

            <div class="label-row">
                <label for="google_trend">Google Trends kryptis</label>
                <a href="<?php echo e(google_trends_url($name)); ?>" id="google-link"
                   target="_blank" rel="noopener noreferrer" class="label-link">Atidaryti Google Trends ↗</a>
            </div>
            <select id="google_trend" name="google_trend">
                <option value="">Duomenų nėra</option>
                <?php foreach ($google_options as $value => $label): ?>
                    <option value="<?php echo $value; ?>"
                        <?php if ($google_trend === $value) echo 'selected'; ?>>
                        <?php echo $label; ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <p class="hint">Tuščias laukas reiškia, kad duomenų nėra.</p>

            <?php if ($message !== ''): ?>
                <p class="message"><?php echo e($message); ?></p>
            <?php endif; ?>

            <div class="form-actions">
                <button type="submit" class="btn-49 btn-49-colors">Toliau →</button>
            </div>
        </form>
    </div>

    <script src="unsaved.js"></script>
    <script>
    // Google Trends nuoroda keičiasi rašant naujos tendencijos pavadinimą
    let nameInput = document.getElementById('name');
    let googleLink = document.getElementById('google-link');

    if (nameInput && googleLink) {
        nameInput.addEventListener('input', function () {
            let url = 'https://trends.google.com/explore?geo=Worldwide&date=today%201-m';
            let name = nameInput.value.trim();

            if (name !== '') {
                // Du kartus, kaip Google Trends: tarpas -> %2520
                url += '&q=' + encodeURIComponent(encodeURIComponent(name));
            }
            googleLink.href = url;
        });
    }

    // Balai 0–100: rašant paliekami tik skaitmenys, o daugiau nei 100 pakeičiama į 100
    document.querySelectorAll('input.score').forEach(function (input) {
        input.addEventListener('input', function () {
            let digits = input.value.replace(/\D/g, '');

            if (digits !== '' && Number(digits) > 100) {
                digits = '100';
            }
            input.value = digits;
        });
    });
    </script>
    <?php require 'footer.php'; ?>
</body>
</html>