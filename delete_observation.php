<?php
require 'auth.php';
require_login();
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit;
}

$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if ($id === false) {
    header('Location: dashboard.php');
    exit;
}

check_csrf();

// Randame įrašą, bet tik jei jis priklauso prisijungusiam naudotojui
if (is_admin()) {
    $query = $pdo->prepare('SELECT trend_id FROM trend_observations WHERE id = ?');
    $query->execute([$id]);
} else {
    $query = $pdo->prepare('SELECT trend_id FROM trend_observations WHERE id = ? AND user_id = ?');
    $query->execute([$id, $_SESSION['user_id']]);
}

$observation = $query->fetch();

if (!$observation) {
    http_response_code(403);
    exit('Šio įrašo ištrinti negalite.');
}

$query = $pdo->prepare('DELETE FROM trend_observations WHERE id = ?');
$query->execute([$id]);

$_SESSION['flash'] = 'Įrašas ištrintas.';
header('Location: trend.php?id=' . $observation['trend_id']);
exit;