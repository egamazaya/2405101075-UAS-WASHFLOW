<?php
/**
 * WashFlow - API Cari Pelanggan & Kendaraan (Autocomplete)
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helper.php';

$term = trim($_GET['term'] ?? '');

if (strlen($term) < 2) {
    echo json_encode([]);
    exit;
}

try {
    $pdo = getDBConnection();
    $kw = "%{$term}%";
    $stmt = $pdo->prepare("
        SELECT 
            p.id_pelanggan,
            p.nama_pelanggan,
            p.no_telepon,
            p.poin_member,
            k.plat_nomor,
            k.jenis_kendaraan,
            k.merek,
            k.model
        FROM pelanggan p
        LEFT JOIN kendaraan k ON p.id_pelanggan = k.id_pelanggan
        WHERE p.no_telepon LIKE ? OR p.nama_pelanggan LIKE ? OR k.plat_nomor LIKE ?
        ORDER BY p.id_pelanggan DESC
        LIMIT 10
    ");
    $stmt->execute([$kw, $kw, $kw]);
    $results = $stmt->fetchAll();

    echo json_encode($results);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
