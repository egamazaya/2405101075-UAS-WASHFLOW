<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/helper.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$currentUser = $_SESSION['user'] ?? null;
$role = strtolower(trim($currentUser['role'] ?? ''));

if (empty($currentUser['id_user']) || !in_array($role, ['admin', 'kasir'], true)) {
    unset($_SESSION['user']);
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}