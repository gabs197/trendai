<?php
require 'auth.php';
require_login();
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . list_page());
    exit;
}

check_csrf();

$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if ($id === false) {
    header('Location: ' . list_page());
    exit;
}

// Randame įrašą ir jo tendenciją
$query = $pdo->prepare('SELECT trend_id FROM tracked_posts WHERE id = ?');
$query->execute([$id]);
$post = $query->fetch();

if (!$post) {
    http_response_code(404);
    exit('Įrašas nerastas.');
}

// Ne adminas gali trinti tik savo pridėtą įrašą, kurio rodiklių kiti neįvedė
if (!is_admin()) {
    $uid = $_SESSION['user_id'];

    $query = $pdo->prepare(
        'SELECT 1 FROM tracked_posts p
         WHERE p.id = ? AND p.user_id = ?
           AND NOT EXISTS (
               SELECT 1 FROM post_observations po
               WHERE po.post_id = p.id AND po.user_id <> ?
           )'
    );
    $query->execute([$id, $uid, $uid]);

    if (!$query->fetch()) {
        http_response_code(403);
        exit('Šio įrašo ištrinti negalite.');
    }
}

$pdo->beginTransaction();

try {
    // 1. Įrašo rodikliai
    $query = $pdo->prepare('DELETE FROM post_observations WHERE post_id = ?');
    $query->execute([$id]);

    // 2. Pats įrašas
    $query = $pdo->prepare('DELETE FROM tracked_posts WHERE id = ?');
    $query->execute([$id]);

    $pdo->commit();
    $_SESSION['flash'] = 'Įrašas ištrintas.';

} catch (PDOException $e) {
    $pdo->rollBack();
    $_SESSION['flash_error'] = 'Įrašo ištrinti nepavyko.';
}

header('Location: trend.php?id=' . $post['trend_id']);
exit;