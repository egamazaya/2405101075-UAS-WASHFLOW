<?php
/**
 * WashFlow - API Get Layanan Detail
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'ID layanan tidak valid.']);
    exit;
}

try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT * FROM layanan WHERE id_layanan = ? AND status = 'aktif' LIMIT 1");
    $stmt->execute([$id]);
    $layanan = $stmt->fetch();

    if ($layanan) {
        echo json_encode([
            'status' => 'success',
            'data' => [
                'id_layanan' => $layanan['id_layanan'],
                'nama_layanan' => $layanan['nama_layanan'],
                'jenis_kendaraan' => $layanan['jenis_kendaraan'],
                'harga' => (float)$layanan['harga'],
                'estimasi_durasi' => (int)$layanan['estimasi_durasi'],
                'deskripsi' => $layanan['deskripsi']
            ]
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Layanan tidak ditemukan atau nonaktif.']);
    }
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
