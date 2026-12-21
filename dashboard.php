<?php
require 'auth.php';
require_login();
require 'db.php';
require 'info_blocks.php';

function e($text) {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

// Vienos skaičiaus užklausos pagalbinė funkcija
function count_query($pdo, $sql, $params = []) {
    $query = $pdo->prepare($sql);
    $query->execute($params);
    return (int)$query->fetchColumn();
}

$uid = $_SESSION['user_id'];

if (is_admin()) {
    // Administratorius mato visos sistemos skaičius
    $stats = [
        ['Tendencijų sistemoje', count_query($pdo, 'SELECT COUNT(*) FROM trends'), 'all_trends.php'],
        ['Naudotojų', count_query($pdo, 'SELECT COUNT(*) FROM users'), 'admin_users.php'],
        ['Įvertintų tendencijų (I lygis)', count_query($pdo, 'SELECT COUNT(DISTINCT trend_id) FROM stage_evaluations'), 'all_trends.php'],
    ];
    $has_profile = true; // administratorius PŽ profilio neturi, įspėjimo nerodome
} else {
    // Naudotojas mato savo skaičius
    $stats = [
        ['Sekamų tendencijų', count_query($pdo, 'SELECT COUNT(*) FROM user_trends WHERE user_id = ?', [$uid]), 'my_trends.php'],
        ['Įvertinta I lygiu', count_query($pdo,
            'SELECT COUNT(DISTINCT se.trend_id)
             FROM stage_evaluations se
             JOIN user_trends ut ON ut.trend_id = se.trend_id
             WHERE ut.user_id = ?', [$uid]), 'my_trends.php'],
        ['Įvertinta II lygiu', count_query($pdo,
            'SELECT COUNT(DISTINCT trend_id) FROM suitability_evaluations WHERE user_id = ?', [$uid]), 'my_trends.php'],
    ];
    $has_profile = count_query($pdo, 'SELECT COUNT(*) FROM brand_profiles WHERE user_id = ?', [$uid]) > 0;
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
    <title>Pagrindinis</title>
</head>
<body>
    <?php require 'nav.php'; ?>

    <h1>Sveiki, <?php echo e($_SESSION['username']); ?>!</h1>

    <!-- Asmeninė statistika -->
    <div class="info-stats">
        <?php foreach ($stats as $stat): ?>
            <a href="<?php echo $stat[2]; ?>" class="info-stat">
                <strong><?php echo $stat[1]; ?></strong>
                <span><?php echo $stat[0]; ?></span>
            </a>
        <?php endforeach; ?>
        <?php if (!is_admin()): ?>
            <a href="profile.php" class="info-stat <?php echo $has_profile ? '' : 'info-stat-warn'; ?>">
                <strong><?php echo $has_profile ? '✓' : '!'; ?></strong>
                <span><?php echo $has_profile ? 'PŽ profilis užpildytas' : 'Užpildykite PŽ profilį'; ?></span>
            </a>
        <?php endif; ?>
    </div>

    <?php info_steps(); ?>
    <?php info_apps(); ?>
    <?php info_stages(); ?>

    <?php require 'footer.php'; ?>
</body>
</html>