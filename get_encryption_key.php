<?php
session_start();
header('Content-Type: application/json');

if (empty($_SESSION['encryption_key'])) {
    $_SESSION['encryption_key'] = bin2hex(random_bytes(32));
}

echo json_encode(['key' => $_SESSION['encryption_key']);
exit;