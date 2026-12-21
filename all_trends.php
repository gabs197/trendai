<?php
require 'auth.php';
require_login();

// Įsimename, iš kurio sąrašo naudotojas atidaro tendencijas (grįžimo rodyklei)
$_SESSION['last_list'] = 'all_trends.php';
require 'db.php';
require 'helpers.php';

function e($text) {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

$type_options = load_options($pdo, 'trend_types');
$area_options = load_options($pdo, 'trend_areas');

// Paieška ir filtrai iš adreso (GET)
$search = trim($_GET['q'] ?? '');
$type_filter = (int)($_GET['type'] ?? 0);
$area_filter = (int)($_GET['area'] ?? 0);

// Neegzistuojantis pasirinkimas tiesiog ignoruojamas
if (!isset($type_options[$type_filter])) {
    $type_filter = 0;
}
if (!isset($area_options[$area_filter])) {
    $area_filter = 0;
}

$filters_active = $search !== '' || $type_filter || $area_filter;

// Rikiavimas: neegzistuojantis variantas pakeičiamas numatytuoju
$sort_options = sort_options();
$sort = $_GET['sort'] ?? 'name_asc';
if (!isset($sort_options[$sort])) {
    $sort = 'name_asc';
}
$order_sql = $sort_options[$sort][1];

// % ir _ LIKE užklausoje turi specialią reikšmę, todėl juos „išjungiame“
$like = '%' . addcslashes($search, '%_\\') . '%';

// Užklausa surenkama dalimis: filtrai pridedami tik jei pasirinkti
$where = ['t.name LIKE ?'];
$params = [$_SESSION['user_id'], $like];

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
            MAX(o.observed_on) AS last_observed,
            EXISTS(
                SELECT 1 FROM user_trends ut
                WHERE ut.trend_id = t.id AND ut.user_id = ?
            ) AS is_followed,
            (SELECT GROUP_CONCAT(ty.name ORDER BY ty.sort_order SEPARATOR \'|\')
             FROM trend_type_links tl JOIN trend_types ty ON ty.id = tl.type_id
             WHERE tl.trend_id = t.id) AS types,
            (SELECT GROUP_CONCAT(ar.name ORDER BY ar.sort_order SEPARATOR \'|\')
             FROM trend_area_links al JOIN trend_areas ar ON ar.id = al.area_id
             WHERE al.trend_id = t.id) AS areas
     FROM trends t
     LEFT JOIN trend_observations o ON o.trend_id = t.id
     WHERE ' . implode(' AND ', $where) . '
     GROUP BY t.id, t.name, t.created_at
     ORDER BY ' . $order_sql
);
$query->execute($params);
$trends = $query->fetchAll();

$is_admin = is_admin();
?>

<!DOCTYPE html>
<html lang="lt">
<head>
    <meta charset="UTF-8">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <title>Visos tendencijos</title>
</head>
<body>
    <?php require 'nav.php'; ?>

    <h1>Visos tendencijos</h1>

    <a href="add_trend.php" class="btn-49 btn-49-colors link-btn">Pridėti tendenciją</a>

    <form action="all_trends.php" method="get" class="search-form">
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
        <a href="all_trends.php" class="clear-filters" <?php if (!$filters_active) echo 'hidden'; ?>>Išvalyti</a>
    </form>


    <!-- Rezultatai: šią dalį paieška atnaujina be puslapio perkrovimo -->
    <div id="results">
    <?php if (count($trends) === 0): ?>
        <p class="empty">
            <?php echo $filters_active ? 'Pagal pasirinktus filtrus tendencijų nerasta.' : 'Sistemoje dar nėra tendencijų.'; ?>
        </p>
    <?php else: ?>
        <table class="trend-table">
            <tr>
                <th>Pavadinimas</th>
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
                    <td><?php echo $trend['last_observed'] ? e($trend['last_observed']) : '–'; ?></td>
                    <td>
                        <?php if ($is_admin): ?>
                            <!-- Adminui: tendencijos trynimas -->
                            <form action="delete_trend.php" method="post"
                                  onsubmit="return confirm('Ištrinti tendenciją ir VISUS jos įrašus? To atšaukti negalima.');">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="id" value="<?php echo $trend['id']; ?>">
                                <button type="submit" class="delete-btn">
                                    <span class="label">Trinti</span>
                                    <span class="icon">✕</span>
                                </button>
                            </form>
                        <?php elseif ($trend['is_followed']): ?>
                            <!-- Vartotojui: jau stebi, gali nebestebėti (tendencija lieka sistemoje) -->
                            <div class="follow-status">
                                <span class="followed">✓ Stebite</span>
                                <form action="unfollow_trend.php" method="post"
                                      onsubmit="return confirm('Nebestebėti šios tendencijos? Ji liks sistemoje.');">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="id" value="<?php echo $trend['id']; ?>">
                                    <input type="hidden" name="back" value="all">
                                    <button type="submit" class="delete-btn wide">
                                        <span class="label">Nebestebėti</span>
                                        <span class="icon">✕</span>
                                    </button>
                                </form>
                            </div>
                        <?php else: ?>
                            <!-- Vartotojui: pradėti stebėti -->
                            <form action="follow_trend.php" method="post">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="id" value="<?php echo $trend['id']; ?>">
                                <button type="submit" class="btn-49 btn-49-colors small-btn">Stebėti</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
    </div>
    <script src="live_search.js"></script>
</body>
<?php require 'footer.php'; ?>
</html>