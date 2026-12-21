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

// Adminas gali trinti bet kurią eilutę, vartotojas tik savo
if (is_admin()) {
    $query = $pdo->prepare('SELECT post_id FROM post_observations WHERE id = ?');
    $query->execute([$id]);
} else {
    $query = $pdo->prepare('SELECT post_id FROM post_observations WHERE id = ? AND user_id = ?');
    $query->execute([$id, $_SESSION['user_id']]);
}

$row = $query->fetch();

if (!$row) {
    http_response_code(403);
    exit('Šių duomenų ištrinti negalite.');
}

$query = $pdo->prepare('DELETE FROM post_observations WHERE id = ?');
$query->execute([$id]);

$_SESSION['flash'] = 'Duomenys ištrinti.';
header('Location: post.php?id=' . $row['post_id']);
exit;