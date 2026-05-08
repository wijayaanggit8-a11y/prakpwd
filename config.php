<?php
// config.php — Koneksi Database & Helper Auth
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'lansia_db');

function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO("mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4", DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            die('<div style="font-family:sans-serif;padding:40px;background:#fff0f0;border-left:5px solid red;margin:40px">
                <h2>❌ Koneksi Database Gagal</h2><p>'.htmlspecialchars($e->getMessage()).'</p>
                <p><strong>Pastikan:</strong><br>1. XAMPP sudah berjalan (Apache + MySQL)<br>
                2. Database <code>lansia_db</code> sudah diimport<br>
                3. Kredensial di config.php sudah benar</p></div>');
        }
    }
    return $pdo;
}

function hitungUmur($tgl_lahir) {
    return (new DateTime($tgl_lahir))->diff(new DateTime())->y;
}

// Cek apakah user sudah login
function cekLogin() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php"); exit;
    }
}

// Cek apakah user adalah admin
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

// Paksa harus admin, redirect jika bukan
function adminOnly() {
    cekLogin();
    if (!isAdmin()) {
        header("Location: index.php?akses=ditolak"); exit;
    }
}