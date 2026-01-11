<?php
session_start();
require_once '../../config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authorized']);
    exit;
}

try {
    // Get today's tap in count
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM transaksi_parkir 
        WHERE DATE(waktu_masuk) = CURDATE() 
        AND token_parkir LIKE 'A%'
    ");
    $stmt->execute();
    $tap_in = $stmt->fetch()['count'];
    
    // Get today's tap out count
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM transaksi_parkir 
        WHERE DATE(waktu_keluar) = CURDATE() 
        AND token_parkir LIKE 'A%'
    ");
    $stmt->execute();
    $tap_out = $stmt->fetch()['count'];
    
    echo json_encode(['success' => true, 'tap_in' => $tap_in, 'tap_out' => $tap_out]);
    
} catch (Exception $e) {
    error_log("Error getting today stats: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>