<?php
require 'auth.php';
require_login();

// Įsimename, iš kurio sąrašo naudotojas atidaro tendencijas (grįžimo rodyklei)
$_SESSION['last_list'] = 'my_trends.php';
require 'db.php';
require 'helpers.php';

function e($text) {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

$uid = $_SESSION['user_id'];

$type_options = load_options($pdo, 'trend_types');
$area_options = load_options($pdo, 'trend_areas');

// Paieška ir filtrai iš adreso (GET), kaip „Visos tendencijos“ puslapyje
$search = trim($_GET['q'] ?? '');
$type_filter = (int)($_GET['type'] ?? 0);
$area_filter = (int)($_GET['area'] ?? 0);

if (!isset($type_options[$type_filter])) {
    $type_filter = 0;
}
if (!isset($area_options[$area_filter])) {
    $area_filter = 0;
}

$filters_active = $search !== '' || $type_filter || $area_filter;

// Rikiavimas: neegzistuojantis variantas pakeičiamas numatytuoju
$sort_options = sort_options();
$sort = $_GET['sort'] ?? 'created_desc';
if (!isset($sort_options[$sort])) {
    $sort = 'created_desc';
}
$order_sql = $sort_options[$sort][1];

$like = '%' . addcslashes($search, '%_\\') . '%';

// Pirmi keturi ? skirti can_delete ir naudotojui, toliau pridedami filtrai
$where = ['ut.user_id = ?', 't.name LIKE ?'];
$params = [$uid, $uid, $uid, $uid, $like];

if ($type_filter) {
    $where[] = 'EXISTS (SELECT 1 FROM trend_type_links tl WHERE tl.trend_id = t.id AND tl.type_id = ?)';
    $params[] = $type_filter;
}
if ($area_filter) {
    $where[] = 'EXISTS (SELECT 1 FROM trend_area_links al WHERE al.trend_id = t.id AND al.area_id = ?)';
    $params[] = $area_filter;
}

$query = $pdo->prepare(
    'SELECT t.id, t.name,
            COUNT(o.id) AS obs_count,
            MAX(o.observed_on) AS last_observed,
            (
                t.created_by = ?
                AND NOT EXISTS (
                    SELECT 1 FROM trend_observations o2
                    WHERE o2.trend_id = t.id AND o2.user_id <> ?
                )
                AND NOT EXISTS (
                    SELECT 1 FROM user_trends ut2
                    WHERE ut2.trend_id = t.id AND ut2.user_id <> ?
                )
            ) AS can_delete,
            (SELECT GROUP_CONCAT(ty.name ORDER BY ty.sort_order SEPARATOR \'|\')
             FROM trend_type_links tl JOIN trend_types ty ON ty.id = tl.type_id
             WHERE tl.trend_id = t.id) AS types,
            (SELECT GROUP_CONCAT(ar.name ORDER BY ar.sort_order SEPARATOR \'|\')
             FROM trend_area_links al JOIN trend_areas ar ON ar.id = al.area_id
             WHERE al.trend_id = t.id) AS areas
     FROM user_trends ut
     JOIN trends t ON t.id = ut.trend_id
     LEFT JOIN trend_observations o ON o.trend_id = t.id
     WHERE ' . implode(' AND ', $where) . '
     GROUP BY t.id, t.name, t.created_at
     ORDER BY ' . $order_sql
);
$query->execute($params);
$trends = $query->fetchAll();
?>

<!DOCTYPE html>
<html lang="lt">
<head>
    <meta charset="UTF-8">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <title>Mano tendencijos</title>
</head>
<body>
    <?php require 'nav.php'; ?>

    <h1>Mano tendencijos</h1>


    <div class="menu">
        <a href="add_trend.php" class="btn-49 btn-49-colors link-btn">Pridėti tendenciją</a>
        <a href="all_trends.php" class="btn-49 btn-49-colors link-btn">Stebėti esamą</a>
    </div>

    <form action="my_trends.php" method="get" class="search-form">
        <input type="text" name="q" placeholder="Ieškoti tendencijos"
               value="<?php echo e($search); ?>" autocomplete="off">

        <select name="type" aria-label="Tipas">
            <option value="0">Visi tipai</option>
            <?php foreach ($type_options as $id => $label): ?>
                <option value="<?php echo $id; ?>" <?php if ($type_filter === $id) echo 'selected'; ?>>
                    <?php echo e($label); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="area" aria-label="Sritis">
            <option value="0">Visos sritys</option>
            <?php foreach ($area_options as $id => $label): ?>
                <option value="<?php echo $id; ?>" <?php if ($area_filter === $id) echo 'selected'; ?>>
                    <?php echo e($label); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="sort" aria-label="Rikiuoti">
            <?php foreach ($sort_options as $key => $option): ?>
                <option value="<?php echo $key; ?>" <?php if ($sort === $key) echo 'selected'; ?>>
                    <?php echo e($option[0]); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="btn-49 btn-49-colors small-btn">Ieškoti</button>
        <a href="my_trends.php" class="clear-filters" <?php if (!$filters_active) echo 'hidden'; ?>>Išvalyti</a>
    </form>

    <!-- Rezultatai: šią dalį paieška atnaujina be puslapio perkrovimo -->
    <div id="results">
    <?php if (count($trends) === 0): ?>
        <p class="empty">
            <?php echo $filters_active
                ? 'Pagal pasirinktus filtrus tendencijų nerasta.'
                : 'Dar nestebite jokių tendencijų. Pridėkite pirmąją.'; ?>
        </p>
    <?php else: ?>
        <table class="trend-table">
            <tr>
                <th>Pavadinimas</th>
                <th>Įrašų skaičius</th>
                <th>Paskutinis fiksavimas</th>
                <th></th>
            </tr>
            <?php foreach ($trends as $trend): ?>
                <tr>
                    <td>
                        <a href="trend.php?id=<?php echo $trend['id']; ?>">
                            <?php echo e($trend['name']); ?>
                        </a>
                        <?php if ($trend['types'] || $trend['areas']): ?>
                            <div class="trend-tags">
                                <?php echo tag_pills($trend['types'], 'type'); ?>
                                <?php echo tag_pills($trend['areas'], 'area'); ?>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td><?php echo $trend['obs_count']; ?></td>
                    <td><?php echo $trend['last_observed'] ? e($trend['last_observed']) : '–'; ?></td>
                    <td>
                        <!-- Mygtukas nieko nesiunčia, tik atidaro klausimo langą -->
                        <button type="button" class="delete-btn"
                                onclick="openRemove(<?php echo $trend['id']; ?>, <?php echo $trend['can_delete'] ? 'true' : 'false'; ?>)">
                            <span class="label">Šalinti</span>
                            <span class="icon">✕</span>
                        </button>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
    </div>

    <!-- Klausimo langas: tik iš sąrašo ar iš visos sistemos -->
    <dialog id="remove-dialog" class="remove-dialog">
        <p>Ką norite padaryti su šia tendencija?</p>

        <form action="unfollow_trend.php" method="post">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="id" id="unfollow-id">
            <button type="submit" class="btn-49 btn-49-colors small-btn">Pašalinti iš mano sąrašo</button>
        </form>

        <form action="delete_trend.php" method="post" id="delete-form"
              onsubmit="return confirm('Tendencija ir jos įrašai bus ištrinti iš sistemos. To atšaukti negalima. Tęsti?');">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="id" id="delete-id">
            <button type="submit" class="danger-btn">Ištrinti iš visos sistemos</button>
        </form>

        <button type="button" class="cancel-btn"
                onclick="document.getElementById('remove-dialog').close()">Atšaukti</button>
    </dialog>

    <script>
    function openRemove(id, canDelete) {
        // Į abi formas įrašome pasirinktos tendencijos id
        document.getElementById('unfollow-id').value = id;
        document.getElementById('delete-id').value = id;

        // Trynimą iš sistemos rodome tik tada, kai jis leidžiamas
        document.getElementById('delete-form').style.display = canDelete ? 'block' : 'none';

        document.getElementById('remove-dialog').showModal();
    }
    </script>
    <script src="live_search.js"></script>
</body>
<?php require 'footer.php'; ?>
</html>