<?php
session_start();
// Prisijungęs naudotojas registracijos / prisijungimo puslapio nemato – nukreipiamas į pagrindinį
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

require 'db.php';
require 'helpers.php';
require 'info_blocks.php';

function e($text) {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

// Viešai rodoma tik tendencijos pavadinimas, tipai ir sritys.
// Rodikliai, įrašai ir vertinimai lieka matomi tik prisijungusiems (SR-01).
$trends = $pdo->query(
    'SELECT t.name,
            (SELECT GROUP_CONCAT(ty.name ORDER BY ty.sort_order SEPARATOR \'|\')
             FROM trend_type_links tl JOIN trend_types ty ON ty.id = tl.type_id
             WHERE tl.trend_id = t.id) AS types,
            (SELECT GROUP_CONCAT(ar.name ORDER BY ar.sort_order SEPARATOR \'|\')
             FROM trend_area_links al JOIN trend_areas ar ON ar.id = al.area_id
             WHERE al.trend_id = t.id) AS areas
     FROM trends t
     ORDER BY t.name'
)->fetchAll();
?>

<!DOCTYPE html>
<html lang="lt">
<head>
    <meta charset="UTF-8">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <title>Trendai</title>
</head>
<body>
    <header>
        <div class="header-links">
            <a href="login.php" class="btn-49 btn-49-colors header-btn">Prisijungti</a>
            <a href="register.php" class="btn-49 btn-49-colors header-btn">Registruotis</a>
        </div>
    </header>

    <h1>Trendai</h1>

    <!-- Trumpas įvadas apie sistemą -->
    <div class="info-intro">
        <p>
            <strong>Trendai</strong> – sprendimų palaikymo sistema, kuri padeda įvertinti,
            kurioje gyvavimo ciklo stadijoje yra TikTok tendencija ir ar ji tinka
            prekės ženklo (PŽ) komunikacijai.
        </p>
        <p class="info-intro-soft">
            Skirta PŽ atstovams, rinkodaros specialistams, turinio kūrėjams ir visiems, kurie nori geriau suprasti TikTok tendencijas.
        </p>
    </div>

    <?php info_steps(); ?>
    <?php info_apps(); ?>
    <?php info_stages(); ?>
    <?php info_recommendations(); ?>

    <!-- Viešas tendencijų sąrašas -->
    <h2>Sistemoje stebimos tendencijos</h2>

    <?php if (count($trends) === 0): ?>
        <p class="empty">Tendencijų dar nėra.</p>
    <?php else: ?>
        <p class="empty public-count">
            Tendencijų sistemoje: <strong><?php echo count($trends); ?></strong>
        </p>

        <table class="trend-table public-table">
            <tr>
                <th>Pavadinimas</th>
                <th></th>
            </tr>
            <?php foreach ($trends as $trend): ?>
                <tr>
                    <td>
                        <a href="register.php"
                           title="Užsiregistruokite, kad matytumėte šios tendencijos rodiklius">
                            <?php echo e($trend['name']); ?>
                        </a>
                        <?php if ($trend['types'] || $trend['areas']): ?>
                            <div class="trend-tags">
                                <?php echo tag_pills($trend['types'], 'type'); ?>
                                <?php echo tag_pills($trend['areas'], 'area'); ?>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td class="public-lock">🔒 Rodikliai matomi prisijungus</td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <!-- Kvietimas užsiregistruoti -->
    <div class="public-cta">
        <h2>Norite matyti daugiau?</h2>
        <p>
            Užsiregistravę matysite tendencijų rodiklių kaitą laike, stebimus TikTok įrašus
            ir galėsite pridėti savo tendencijas.
        </p>
        <div class="header-links cta-buttons">
            <a href="register.php" class="btn-49 btn-49-colors header-btn">Registruotis</a>
            <a href="login.php" class="cta-login">Jau turiu paskyrą</a>
        </div>
    </div>
    <?php require 'footer.php'; ?>
</body>
</html>