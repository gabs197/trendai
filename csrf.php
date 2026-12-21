<?php

function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

function check_csrf() {
    $sent = $_POST['csrf_token'] ?? '';
    $saved = $_SESSION['csrf_token'] ?? '';

    if ($saved === '' || !hash_equals($saved, $sent)) {
        http_response_code(403);
        exit('Netinkama užklausa. Atnaujinkite puslapį ir bandykite dar kartą.');
    }
}