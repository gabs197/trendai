<?php
require 'auth.php';
require_login();
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: all_trends.php');
    exit;
}

check_csrf();

$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if ($id !== false) {
    // Tikriname, ar tendencija egzistuoja
    $query = $pdo->prepare('SELECT id FROM trends WHERE id = ?');
    $query->execute([$id]);

    if ($query->fetch()) {
        $query = $pdo->prepare(
            'INSERT IGNORE INTO user_trends (user_id, trend_id) VALUES (?, ?)'
        );
        $query->execute([$_SESSION['user_id'], $id]);
    }
}

header('Location: all_trends.php');
exit;