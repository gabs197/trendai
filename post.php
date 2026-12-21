<?php
require 'auth.php';
require_login();
require 'db.php';
require 'helpers.php';

function e($text) {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

$tone_labels = [
    'positive' => 'Teigiamas',
    'neutral' => 'Neutralus',
    'mixed' => 'Mišrus',
    'negative' => 'Neigiamas',
];

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if ($id === false) {
    http_response_code(404);
    exit('Įrašas nerastas.');
}

// Įrašas ir jo tendencija
$query = $pdo->prepare(
    'SELECT p.id, p.url, p.label, p.user_id, p.trend_id, t.name AS trend_name
     FROM tracked_posts p
     JOIN trends t ON t.id = p.trend_id
     WHERE p.id = ?'
);
$query->execute([$id]);
$post = $query->fetch();

if (!$post) {
    http_response_code(404);
    exit('Įrašas nerastas.');
}

// Pervadinti gali įrašą pridėjęs naudotojas arba adminas
$can_rename = $post['user_id'] == $_SESSION['user_id'] || is_admin();

// Įrašo rodiklių istorija
$query = $pdo->prepare(
    'SELECT o.id, o.user_id, o.observed_on, o.views, o.likes, o.comments,
            o.shares, o.saves, o.comment_tone, u.username
     FROM post_observations o
     JOIN users u ON u.id = o.user_id
     WHERE o.post_id = ?
     ORDER BY o.observed_on, o.created_at'
);
$query->execute([$post['id']]);
$history = $query->fetchAll();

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
    <title><?php echo e(post_label($post['url'], $post['label'])); ?></title>
</head>
<body>
    <?php
    $back_url = 'trend.php?id=' . $post['trend_id'];
    require 'nav.php';
    ?>

    <h1><?php echo e(post_label($post['url'], $post['label'])); ?></h1>

    <?php if ($can_rename): ?>
        <!-- Pervadinimas: paspaudus „Pervadinti“ atsiranda laukas -->
        <div class="trend-meta">
            <!-- Paspaudus laukas atsiranda, paspaudus dar kartą – vėl paslepiamas -->
            <button type="button" class="tag-edit"
                    onclick="let form = document.getElementById('rename-form');
                             form.hidden = !form.hidden;
                             if (!form.hidden) form.label.focus();">✎ Pervadinti</button>
        </div>

        <form action="rename_post.php" method="post" id="rename-form" class="rename-form" hidden>
            <?php echo csrf_field(); ?>
            <input type="hidden" name="id" value="<?php echo $post['id']; ?>">
            <input type="text" name="label" maxlength="100" autocomplete="off"
                   placeholder="Pvz., @kurejo_vardas"
                   value="<?php echo e($post['label'] ?? ''); ?>">
            <button type="submit" class="btn-49 btn-49-colors small-btn">Išsaugoti</button>
            <p class="hint">Palikus tuščią, rodomas automatinis pavadinimas iš nuorodos.</p>
        </form>
    <?php endif; ?>

    <p class="empty">
        Tendencija „<?php echo e($post['trend_name']); ?>“ ·
        <a href="<?php echo e($post['url']); ?>" target="_blank" rel="noopener noreferrer">Atidaryti TikTok ↗</a>
    </p>


    <a href="add_post.php?post_id=<?php echo $post['id']; ?>"
       class="btn-49 btn-49-colors link-btn">Pridėti šio įrašo duomenis</a>

    <h2>Įrašo rodikliai</h2>

    <?php if (count($history) === 0): ?>
        <p class="empty">Šiam įrašui duomenų dar nėra.</p>
    <?php else: ?>
        <table class="trend-table">
            <tr>
                <th>Data</th>
                <th>Peržiūros</th>
                <th>Patiktukai</th>
                <th>Komentarai</th>
                <th>Pasidalijimai</th>
                <th>Išsaugojimai</th>
                <th>Tonas</th>
                <?php if (is_admin()): ?>
                    <th>Įvedė</th>
                <?php endif; ?>
                <th></th>
            </tr>
            <?php foreach ($history as $row): ?>
                <tr>
                    <td><?php echo e($row['observed_on']); ?></td>
                    <td><?php echo show_value($row['views']); ?></td>
                    <td><?php echo show_value($row['likes']); ?></td>
                    <td><?php echo show_value($row['comments']); ?></td>
                    <td><?php echo show_value($row['shares']); ?></td>
                    <td><?php echo show_value($row['saves']); ?></td>
                    <td>
                        <?php echo $row['comment_tone'] === null
                            ? 'nėra duomenų'
                            : $tone_labels[$row['comment_tone']]; ?>
                    </td>
                    <?php if (is_admin()): ?>
                        <td><?php echo e($row['username']); ?></td>
                    <?php endif; ?>
                    <td>
                        <?php if ($row['user_id'] == $_SESSION['user_id'] || is_admin()): ?>
                            <form action="delete_post_observation.php" method="post"
                                  onsubmit="return confirm('Ar tikrai ištrinti šios dienos duomenis?');">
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
</body>
<?php require 'footer.php'; ?>
</html>