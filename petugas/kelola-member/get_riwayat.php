<?php
require_once '../../config.php';
session_start();

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['member_id'])) {
    $member_id = intval($_POST['member_id']);
    
    // Ambil riwayat pembayaran
    $stmt = $pdo->prepare("
        SELECT * FROM tagihan_member 
        WHERE id_member = ? 
        ORDER BY periode_tagihan DESC
    ");
    $stmt->execute([$member_id]);
    $riwayat = $stmt->fetchAll();
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'riwayat' => $riwayat
    ]);
} else {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
} 