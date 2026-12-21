<?php
require 'auth.php';
require_login();
require 'db.php';
require 'helpers.php';

function e($text) {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

$type_options = load_options($pdo, 'trend_types');
$area_options = load_options($pdo, 'trend_areas');

// Tendencija iš adreso (GET) arba iš formos (POST)
$id = filter_var($_GET['id'] ?? $_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if ($id === false) {
    http_response_code(404);
    exit('Tendencija nerasta.');
}

$query = $pdo->prepare('SELECT id, name, created_by FROM trends WHERE id = ?');
$query->execute([$id]);
$trend = $query->fetch();

if (!$trend) {
    http_response_code(404);
    exit('Tendencija nerasta.');
}

// Redaguoti gali tendenciją sukūręs naudotojas arba adminas
if ($trend['created_by'] != $_SESSION['user_id'] && !is_admin()) {
    http_response_code(403);
    exit('Šios tendencijos redaguoti negalite.');
}

// Dabar priskirti tipai ir sritys
$query = $pdo->prepare('SELECT type_id FROM trend_type_links WHERE trend_id = ?');
$query->execute([$id]);
$type_ids = array_map('intval', $query->fetchAll(PDO::FETCH_COLUMN));

$query = $pdo->prepare('SELECT area_id FROM trend_area_links WHERE trend_id = ?');
$query->execute([$id]);
$area_ids = array_map('intval', $query->fetchAll(PDO::FETCH_COLUMN));

$name = $trend['name'];
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $name = trim($_POST['name'] ?? '');
    $type_ids = picked_ids($_POST['types'] ?? [], $type_options);
    $area_ids = picked_ids($_POST['areas'] ?? [], $area_options);

    // Ar toks pavadinimas jau užimtas kitos tendencijos?
    $query = $pdo->prepare('SELECT id FROM trends WHERE name = ? AND id <> ?');
    $query->execute([$name, $id]);
    $name_taken = (bool)$query->fetch();

    if ($name === '' || mb_strlen($name, 'UTF-8') > 100) {
        $message = 'Įveskite tendencijos pavadinimą (iki 100 simbolių).';

    } elseif ($name_taken) {
        $message = 'Tendencija tokiu pavadinimu jau yra.';

    } elseif (count($type_ids) === 0) {
        $message = 'Pažymėkite bent vieną tendencijos tipą.';

    } elseif (count($area_ids) === 0) {
        $message = 'Pažymėkite bent vieną tendencijos sritį.';

    } else {
        $pdo->beginTransaction();

        try {
            $query = $pdo->prepare('UPDATE trends SET name = ? WHERE id = ?');
            $query->execute([$name, $id]);

            save_trend_tags($pdo, $id, $type_ids, $area_ids);
            $pdo->commit();

            $_SESSION['flash'] = 'Tendencijos duomenys išsaugoti.';
            header('Location: trend.php?id=' . $id);
            exit;

        } catch (PDOException $e) {
            $pdo->rollBack();
            $message = 'Išsaugoti nepavyko. Bandykite dar kartą.';
        }
    }
}

$back_url = 'trend.php?id=' . $id;
?>

<!DOCTYPE html>
<html lang="lt">
<head>
    <meta charset="UTF-8">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <title>Redaguoti tendenciją</title>
</head>
<body>
    <?php require 'nav.php'; ?>

    <div class="form-card">
        <h1>Redaguoti tendenciją</h1>

        <form action="edit_trend.php" method="post">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="id" value="<?php echo $id; ?>">

            <label for="name">Tendencijos pavadinimas *</label>
            <input type="text" id="name" name="name" maxlength="100" autocomplete="off"
                   value="<?php echo e($name); ?>" required>

            <fieldset class="check-group">
                <legend>Tendencijos tipas * <span class="legend-hint">(galima pažymėti kelis)</span></legend>
                <?php foreach ($type_options as $option_id => $label): ?>
                    <label class="check-pill">
                        <input type="checkbox" name="types[]" value="<?php echo $option_id; ?>"
                            <?php if (in_array($option_id, $type_ids)) echo 'checked'; ?>>
                        <span><?php echo e($label); ?></span>
                    </label>
                <?php endforeach; ?>
            </fieldset>

            <fieldset class="check-group">
                <legend>Sritis * <span class="legend-hint">(galima pažymėti kelias)</span></legend>
                <?php foreach ($area_options as $option_id => $label): ?>
                    <label class="check-pill">
                        <input type="checkbox" name="areas[]" value="<?php echo $option_id; ?>"
                            <?php if (in_array($option_id, $area_ids)) echo 'checked'; ?>>
                        <span><?php echo e($label); ?></span>
                    </label>
                <?php endforeach; ?>
            </fieldset>

            <?php if ($message !== ''): ?>
                <p class="message"><?php echo e($message); ?></p>
            <?php endif; ?>

            <div class="form-actions">
                <button type="submit" class="btn-49 btn-49-colors">Išsaugoti</button>
            </div>
        </form>
    </div>

    <script src="unsaved.js"></script>
</body>
<?php require 'footer.php'; ?>
</html>