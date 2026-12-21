<?php
session_start();
require 'csrf.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION = [];
    session_destroy();
}

header('Location: index.php');
exit;