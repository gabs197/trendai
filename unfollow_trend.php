<?php
require 'auth.php';
require_login();
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: my_trends.php');
    exit;
}

check_csrf();

$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if ($id !== false) {
    $query = $pdo->prepare('DELETE FROM user_trends WHERE user_id = ? AND trend_id = ?');
    $query->execute([$_SESSION['user_id'], $id]);
}

// Grąžiname ten, iš kur paspaustas mygtukas:
// „Visos tendencijos“ forma siunčia back=all, kitais atvejais – „Mano tendencijos“
if (($_POST['back'] ?? '') === 'all') {
    header('Location: all_trends.php');
} else {
    header('Location: my_trends.php');
}
exit;