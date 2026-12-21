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
$label = trim($_POST['label'] ?? '');

if ($id === false) {
    header('Location: ' . list_page());
    exit;
}

$query = $pdo->prepare('SELECT id, user_id FROM tracked_posts WHERE id = ?');
$query->execute([$id]);
$post = $query->fetch();

if (!$post) {
    http_response_code(404);
    exit('Įrašas nerastas.');
}

// Pervadinti gali įrašą pridėjęs naudotojas arba adminas (tikrinama serveryje)
if ($post['user_id'] != $_SESSION['user_id'] && !is_admin()) {
    http_response_code(403);
    exit('Šio įrašo pervadinti negalite.');
}

if (mb_strlen($label, 'UTF-8') > 100) {
    $_SESSION['flash_error'] = 'Pavadinimas per ilgas (daugiausia 100 simbolių).';
} else {
    // Tuščias pavadinimas -> NULL, tada vėl rodomas automatinis „@kūrėjas“
    $query = $pdo->prepare('UPDATE tracked_posts SET label = ? WHERE id = ?');
    $query->execute([$label === '' ? null : $label, $id]);
    $_SESSION['flash'] = $label === '' ? 'Grąžintas automatinis pavadinimas.' : 'Įrašas pervadintas.';
}

header('Location: post.php?id=' . $id);
exit;