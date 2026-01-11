<?php
session_start();
require_once '../../config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authorized']);
    exit;
}

try {
    // Get recent parking activities (last 10)
    $stmt = $pdo->prepare("
        SELECT 
            token_parkir,
            waktu_masuk,
            waktu_keluar,
            CASE 
                WHEN waktu_keluar IS NULL THEN 'masuk'
                ELSE 'keluar'
            END as status
        FROM transaksi_parkir 
        WHERE token_parkir LIKE 'A%'
        ORDER BY id DESC 
        LIMIT 10
    ");
    $stmt->execute();
    $activities = $stmt->fetchAll();
    
    // Format dates
    foreach ($activities as &$activity) {
        if ($activity['waktu_masuk']) {
            $activity['waktu_masuk'] = date('H:i', strtotime($activity['waktu_masuk']));
        }
        if ($activity['waktu_keluar']) {
            $activity['waktu_keluar'] = date('H:i', strtotime($activity['waktu_keluar']));
        }
    }
    
    echo json_encode(['success' => true, 'data' => $activities]);
    
} catch (Exception $e) {
    error_log("Error getting recent activity: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>