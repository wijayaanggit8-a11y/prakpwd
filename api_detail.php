<?php
session_start();
require_once 'config.php';
cekLogin();
header('Content-Type: application/json');
$id = (int)($_GET['id'] ?? 0);
if (!$id) { echo json_encode(['error' => 'Invalid ID']); exit; }

$pdo = getDB();
$stmt = $pdo->prepare("SELECT * FROM lansia WHERE id = ?");
$stmt->execute([$id]);
$lansia = $stmt->fetch();

if (!$lansia) { echo json_encode(['error' => 'Not found']); exit; }

$kstmt = $pdo->prepare("SELECT * FROM kontak_darurat WHERE lansia_id = ? ORDER BY prioritas ASC");
$kstmt->execute([$id]);
$kontak = $kstmt->fetchAll();

$lansia['kontak'] = $kontak;
echo json_encode($lansia);