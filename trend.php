<?php
require 'auth.php';
require_login();
require 'db.php';
require 'helpers.php';
require 'stage_rules.php';
require 'suitability_rules.php';

function e($text) {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

$google_labels = [
    'up' => 'Kyla',
    'stable' => 'Stabilus',
    'down' => 'Krenta',
    'none' => 'Beveik nėra paieškų',
];

// Tikriname, ar id yra teigiamas sveikasis skaičius
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if ($id === false) {
    http_response_code(404);
    exit('Tendencija nerasta.');
}

$query = $pdo->prepare(
    'SELECT t.id, t.name, t.created_by,
            (SELECT GROUP_CONCAT(ty.name ORDER BY ty.sort_order SEPARATOR \'|\')
             FROM trend_type_links tl JOIN trend_types ty ON ty.id = tl.type_id
             WHERE tl.trend_id = t.id) AS types,
            (SELECT GROUP_CONCAT(ar.name ORDER BY ar.sort_order SEPARATOR \'|\')
             FROM trend_area_links al JOIN trend_areas ar ON ar.id = al.area_id
             WHERE al.trend_id = t.id) AS areas
     FROM trends t
     WHERE t.id = ?'
);
$query->execute([$id]);
$trend = $query->fetch();

if (!$trend) {
    http_response_code(404);
    exit('Tendencija nerasta.');
}

// Tipus ir sritis redaguoti gali tendenciją sukūręs naudotojas arba adminas
$can_edit = $trend['created_by'] == $_SESSION['user_id'] || is_admin();

// Tendencijos rodikliai pagal datas
$query = $pdo->prepare(
    'SELECT id, user_id, observed_on, popularity, saturation, google_trend
     FROM trend_observations
     WHERE trend_id = ?
     ORDER BY observed_on, created_at'
);
$query->execute([$id]);
$observations = $query->fetchAll();

// Naujausias stadijos vertinimas (iš vertinimų istorijos)
$query = $pdo->prepare(
    'SELECT evaluated_on, stage_key, score, max_score, close_key, period_start, period_end
     FROM stage_evaluations
     WHERE trend_id = ?
     ORDER BY evaluated_on DESC
     LIMIT 1'
);
$query->execute([$id]);
$last_eval = $query->fetch();

// Ar įvesta naujesnių duomenų, nei buvo naudota vertinime
$newest_date = count($observations) > 0 ? $observations[count($observations) - 1]['observed_on'] : null;
$has_newer = $last_eval && $newest_date > $last_eval['period_end'];

// Naujausia šio naudotojo rekomendacija (II lygis)
$query = $pdo->prepare(
    'SELECT recommendation, fit_level, stage_key, stage_evaluated_on, created_at FROM suitability_evaluations
     WHERE trend_id = ? AND user_id = ? ORDER BY created_at DESC, id DESC LIMIT 1'
);
$query->execute([$id, $_SESSION['user_id']]);
$last_rec = $query->fetch();

// Stebimi įrašai su naujausiais jų rodikliais.
// can_delete: įrašą pridėjo pats vartotojas ir kiti jo rodiklių neįvedė
$uid = $_SESSION['user_id'];

$query = $pdo->prepare(
    'SELECT p.id, p.url, p.label,
            (
                p.user_id = ?
                AND NOT EXISTS (
                    SELECT 1 FROM post_observations po
                    WHERE po.post_id = p.id AND po.user_id <> ?
                )
            ) AS can_delete,
            (SELECT po.observed_on FROM post_observations po
             WHERE po.post_id = p.id
             ORDER BY po.observed_on DESC, po.created_at DESC LIMIT 1) AS last_date,
            (SELECT po.views FROM post_observations po
             WHERE po.post_id = p.id
             ORDER BY po.observed_on DESC, po.created_at DESC LIMIT 1) AS last_views,
            (SELECT po.likes FROM post_observations po
             WHERE po.post_id = p.id
             ORDER BY po.observed_on DESC, po.created_at DESC LIMIT 1) AS last_likes
     FROM tracked_posts p
     WHERE p.trend_id = ?
     ORDER BY p.created_at'
);
$query->execute([$uid, $uid, $id]);
$posts = $query->fetchAll();

// NULL rodome kaip „nėra duomenų“, ne kaip 0; skaičius su tarpais
function show_value($value) {
    return $value === null ? 'nėra duomenų' : format_number($value);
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
    <title><?php echo e($trend['name']); ?></title>
</head>
<body>
    <?php
    // Grįžtama į tą sąrašą, iš kurio tendencija buvo atidaryta
    $back_url = $_SESSION['last_list'] ?? list_page();
    require 'nav.php';
    ?>

    <h1><?php echo e($trend['name']); ?></h1>

    <!-- Tipai ir sritys po pavadinimu -->
    <div class="trend-meta">
        <?php if ($trend['types'] || $trend['areas']): ?>
            <?php echo tag_pills($trend['types'], 'type'); ?>
            <?php echo tag_pills($trend['areas'], 'area'); ?>
        <?php else: ?>
            <span>Tipai ir sritys nepriskirti</span>
        <?php endif; ?>

        <?php if ($can_edit): ?>
            <a href="edit_trend.php?id=<?php echo $trend['id']; ?>" class="tag-edit">✎ Redaguoti</a>
        <?php endif; ?>
    </div>


    <!-- Du vertinimai greta: I lygis (stadija) ir II lygis (rekomendacija jūsų PŽ) -->
    <div class="eval-cards">

        <!-- I lygis -->
        <div class="form-card result-card">
            <p class="level-title">
                <span class="level-badge">I lygis</span>
                Gyvavimo ciklo stadija
            </p>

            <?php if ($last_eval): ?>
                <p class="step-label">Labiausiai tikėtina stadija</p>
                <p class="stage-name"><?php echo e($STAGES[$last_eval['stage_key']]['name'] ?? $last_eval['stage_key']); ?></p>

                <?php if ($last_eval['close_key'] && isset($STAGES[$last_eval['close_key']])): ?>
                    <p>Artima stadija: <strong><?php echo e($STAGES[$last_eval['close_key']]['name']); ?></strong></p>
                <?php endif; ?>

                <p class="hint">
                    Įvertinta <?php echo e($last_eval['evaluated_on']); ?> pagal
                    <?php echo e($last_eval['period_start']); ?> – <?php echo e($last_eval['period_end']); ?> duomenis.
                </p>

                <?php
                // Trumpas duomenų laikotarpis – vertinimas preliminarus
                $short_days = $SHORT_PERIOD_DAYS ?? 3;
                $period_days = (int)round((strtotime($last_eval['period_end']) - strtotime($last_eval['period_start'])) / 86400);
                ?>
                <?php if ($period_days < $short_days): ?>
                    <p class="hint">⚠ Preliminarus vertinimas: duomenų laikotarpis – tik <?php echo $period_days; ?> d.</p>
                <?php endif; ?>

                <?php if ($has_newer): ?>
                    <p class="hint"><strong>Įvesta naujesnių duomenų – įvertinkite iš naujo.</strong></p>
                <?php endif; ?>

            <?php else: ?>
                <p class="stage-name stage-empty">Dar neįvertinta</p>
                <p class="hint">
                    <?php echo count(array_unique(array_column($observations, 'observed_on'))) < $MIN_DATES
                        ? 'Reikia bent ' . $MIN_DATES . ' dienų duomenų.'
                        : 'Stadiją jau galima įvertinti.'; ?>
                </p>
            <?php endif; ?>

            <?php if ($last_eval): ?>
                <!-- „Plačiau“ – tik peržiūra (naujų duomenų neprašoma), šalia – įvertinti iš naujo -->
                <div class="card-btns">
                    <a href="evaluate.php?id=<?php echo $trend['id']; ?>&amp;view=1"
                       class="btn-49 btn-49-colors link-btn card-btn">Plačiau</a>
                    <!-- Pirmiausia pasirenkama: vertinti pagal esamus duomenis ar pridėti naujų -->
                    <a href="evaluate.php?id=<?php echo $trend['id']; ?>&amp;choose=1"
                       class="btn-49 btn-49-colors link-btn card-btn">↻ Įvertinti iš naujo</a>
                </div>
            <?php else: ?>
                <a href="evaluate.php?id=<?php echo $trend['id']; ?>"
                   class="btn-49 btn-49-colors link-btn card-btn">Įvertinti stadiją</a>
            <?php endif; ?>
        </div>

        <!-- II lygis (adminas PŽ profilio neturi) -->
        <?php if (!is_admin()): ?>
            <div class="form-card result-card">
                <p class="level-title">
                    <span class="level-badge level-badge-2">II lygis</span>
                    Tinkamumas jūsų PŽ
                </p>

                <?php if ($last_rec): ?>
                    <p class="step-label">Rekomendacija</p>
                    <p class="stage-name rec-<?php echo e($last_rec['recommendation']); ?>">
                        <?php echo e($RECOMMENDATIONS[$last_rec['recommendation']]); ?>
                    </p>
                    <p class="hint">Įvertinta <?php echo e(substr($last_rec['created_at'], 0, 10)); ?>.</p>

                    <?php if ($last_eval && $last_rec['stage_key'] !== $last_eval['stage_key']): ?>
                        <!-- Rodoma tik pasikeitus pačiai stadijai (ne vien vertinimo datai) -->
                        <div class="warning-banner">⚠ Stadija pasikeitė – rekomendacija gali būti kita.</div>
                    <?php endif; ?>

                <?php else: ?>
                    <p class="stage-name stage-empty">Dar neįvertinta</p>
                    <p class="hint">
                        <?php echo $last_eval
                            ? 'Įvertinkite, ar tendencija tinka jūsų PŽ.'
                            : 'Pirmiausia reikia įvertinti stadiją.'; ?>
                    </p>
                <?php endif; ?>

                <?php if ($last_eval): ?>
                    <a href="suitability.php?id=<?php echo $trend['id']; ?>" class="btn-49 btn-49-colors link-btn card-btn">
                        <?php echo $last_rec ? 'Plačiau' : 'Įvertinti tinkamumą'; ?>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>


    <!-- Dvi lentelės greta (siaurame ekrane viena po kitos) -->
    <div class="tables-row">
    <div>

    <!-- 1. Visos tendencijos rodikliai -->
    <h2>Tendencijos rodikliai</h2>
    <p class="section-btn">
        <a href="add_trend.php?trend_id=<?php echo $trend['id']; ?>"
           class="btn-49 btn-49-colors link-btn">Pridėti rodiklių duomenis</a>
    </p>

    <?php if (count($observations) === 0): ?>
        <p class="empty">Duomenų dar nėra.</p>
    <?php else: ?>
        <table class="trend-table">
            <tr>
                <th>Data</th>
                <th>Populiarumas</th>
                <th>Prisotinimas</th>
                <th>Google Trends</th>
                <th></th>
            </tr>
            <?php foreach ($observations as $row): ?>
                <tr>
                    <td><?php echo e($row['observed_on']); ?></td>
                    <td><?php echo show_value($row['popularity']); ?></td>
                    <td><?php echo show_value($row['saturation']); ?></td>
                    <td>
                        <?php echo $row['google_trend'] === null
                            ? 'nėra duomenų'
                            : $google_labels[$row['google_trend']]; ?>
                    </td>
                    <td>
                        <?php if ($row['user_id'] == $_SESSION['user_id'] || is_admin()): ?>
                            <form action="delete_observation.php" method="post"
                                  onsubmit="return confirm('Ar tikrai ištrinti šį įrašą?');">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                <button type="submit" class="delete-btn">
                                    <span class="label">Trinti</span>
                                    <span class="icon">✕</span>
                                </button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    </div>
    <div>

    <!-- 2. Stebimi įrašai: paspaudus pavadinimą atsidaro įrašo istorija -->
    <h2>Stebimi TikTok įrašai</h2>
    <!-- Įrašą galima pridėti atskirai, be tendencijos rodiklių -->
    <p class="section-btn">
        <a href="add_post.php?trend_id=<?php echo $trend['id']; ?>"
           class="btn-49 btn-49-colors link-btn">Pridėti įrašą</a>
    </p>


    <?php if (count($posts) === 0): ?>
        <p class="empty">Stebimų įrašų dar nėra.</p>
    <?php else: ?>
        <table class="trend-table">
            <tr>
                <th>Įrašas</th>
                <th>Paskutinis fiksavimas</th>
                <th>Peržiūros</th>
                <th>Patiktukai</th>
                <th></th>
            </tr>
            <?php foreach ($posts as $post): ?>
                <tr>
                    <td>
                        <a href="post.php?id=<?php echo $post['id']; ?>">
                            <?php echo e(post_label($post['url'], $post['label'])); ?>
                        </a>
                    </td>
                    <td><?php echo $post['last_date'] ? e($post['last_date']) : '–'; ?></td>
                    <td><?php echo show_value($post['last_views']); ?></td>
                    <td><?php echo show_value($post['last_likes']); ?></td>
                    <td>
                        <?php if ($post['can_delete'] || is_admin()): ?>
                            <form action="delete_post.php" method="post"
                                  onsubmit="return confirm('Ištrinti šį įrašą ir visus jo rodiklius? To atšaukti negalima.');">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="id" value="<?php echo $post['id']; ?>">
                                <button type="submit" class="delete-btn">
                                    <span class="label">Trinti</span>
                                    <span class="icon">✕</span>
                                </button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    </div>
    </div>
    <?php require 'footer.php'; ?>
</body>
</html>