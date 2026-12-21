<?php
session_start();

// Automatinis atjungimas po neveiklumo
$SESSION_TIMEOUT = 15 * 60; // sekundės: 15 min. neveiklumo

if (isset($_SESSION['user_id'])) {
    // Jei nuo paskutinio veiksmo praėjo daugiau nei leidžiama – sesija sunaikinama
    if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > $SESSION_TIMEOUT) {
        session_unset();
        session_destroy();
        header('Location: login.php?timeout=1');
        exit;
    }

    // Kiekvienas atidarytas puslapis laikomas veiksmu
    $_SESSION['last_activity'] = time();
}

function require_login() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

function require_admin() {
    require_login();

    if (($_SESSION['role'] ?? '') !== 'admin') {
        http_response_code(403);
        exit('Neturite teisės matyti šio puslapio.');
    }
}

function is_admin() {
    return ($_SESSION['role'] ?? '') === 'admin';
}

// Į kurį sąrašą grįžti: adminui visos, vartotojui jo
function list_page() {
    return is_admin() ? 'all_trends.php' : 'my_trends.php';
}

require 'csrf.php';