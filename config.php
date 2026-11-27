<?php
session_start();
$host = 'localhost';
$db   = 'mini_crm_wjl';
$user = 'root';
$pass = '1234';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$db;charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    exit('Koneksi database gagal. Periksa konfigurasi di config.php: ' . htmlspecialchars($e->getMessage()));
}

function e($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function login_required() {
    if (empty($_SESSION['user'])) {
        header('Location: login.php');
        exit;
    }
}

function is_admin() {
    return !empty($_SESSION['user']['role']) && $_SESSION['user']['role'] === 'Admin';
}

function admin_required() {
    login_required();
    if (!is_admin()) {
        header('Location: index.php');
        exit;
    }
}

function generate_code(PDO $pdo, string $table, string $col, string $prefix): string {
    $max = (int)$pdo->query("SELECT COALESCE(MAX(CAST(SUBSTRING($col, " . (strlen($prefix) + 2) . ") AS UNSIGNED)), 0) FROM $table")->fetchColumn();
    return $prefix . '-' . str_pad((string)($max + 1), 4, '0', STR_PAD_LEFT);
}