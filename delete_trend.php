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

// Ne adminas gali trinti tik savo sukurtą ir niekieno kito nenaudojamą tendenciją
if (!is_admin()) {
    $uid = $_SESSION['user_id'];

    $query = $pdo->prepare(
        'SELECT 1 FROM trends t
         WHERE t.id = ? AND t.created_by = ?
           AND NOT EXISTS (
               SELECT 1 FROM trend_observations o
               WHERE o.trend_id = t.id AND o.user_id <> ?
           )
           AND NOT EXISTS (
               SELECT 1 FROM user_trends ut
               WHERE ut.trend_id = t.id AND ut.user_id <> ?
           )'
    );
    $query->execute([$id, $uid, $uid, $uid]);

    if (!$query->fetch()) {
        http_response_code(403);
        exit('Šios tendencijos ištrinti negalite.');
    }
}

// Viskas trinama vienoje transakcijoje: jei kuri dalis nepavyksta, neištrinama nieko
$pdo->beginTransaction();

try {
    // 1. Tendencijos rodikliai
    $query = $pdo->prepare('DELETE FROM trend_observations WHERE trend_id = ?');
    $query->execute([$id]);

    // 2. Kas stebi šią tendenciją
    $query = $pdo->prepare('DELETE FROM user_trends WHERE trend_id = ?');
    $query->execute([$id]);

    // 3. Įrašų rodikliai ir patys stebimi įrašai
    $query = $pdo->prepare(
        'DELETE po FROM post_observations po
         JOIN tracked_posts p ON p.id = po.post_id
         WHERE p.trend_id = ?'
    );
    $query->execute([$id]);

    $query = $pdo->prepare('DELETE FROM tracked_posts WHERE trend_id = ?');
    $query->execute([$id]);

    // 4. Tipų ir sričių sąsajos
    $query = $pdo->prepare('DELETE FROM trend_type_links WHERE trend_id = ?');
    $query->execute([$id]);

    $query = $pdo->prepare('DELETE FROM trend_area_links WHERE trend_id = ?');
    $query->execute([$id]);

    // 5. I ir II lygio vertinimai
    $query = $pdo->prepare('DELETE FROM stage_evaluations WHERE trend_id = ?');
    $query->execute([$id]);

    $query = $pdo->prepare('DELETE FROM suitability_evaluations WHERE trend_id = ?');
    $query->execute([$id]);

    // 6. Pati tendencija – visada paskutinė
    $query = $pdo->prepare('DELETE FROM trends WHERE id = ?');
    $query->execute([$id]);

    $pdo->commit();
    $_SESSION['flash'] = 'Tendencija ištrinta.';

} catch (PDOException $e) {
    $pdo->rollBack();
    $_SESSION['flash_error'] = 'Tendencijos ištrinti nepavyko.';
}

header('Location: ' . list_page());
exit;