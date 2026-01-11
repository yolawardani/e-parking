<?php
session_start();
require_once '../../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'process_token') {
        $token = trim($_POST['token']);
        $petugas_id = intval($_POST['petugas_id']);
        $mode = $_POST['mode']; // hanya 'tap-out' yang diterima
        
        if (empty($token)) {
            echo json_encode(['success' => false, 'message' => 'Token tidak valid']);
            exit;
        }
        
        try {
            // PERBAIKAN: Bersihkan token dari kemungkinan tambahan teks
            if (preg_match('/[A][A-Z0-9]{7}/', $token, $matches)) {
                $token = $matches[0];
            }
            
            // Cek transaksi berdasarkan token
            $stmt = $pdo->prepare("
                SELECT * FROM transaksi_parkir 
                WHERE token_parkir = ? 
                ORDER BY id DESC 
                LIMIT 1
            ");
            $stmt->execute([$token]);
            $transaction = $stmt->fetch();
            
            if (!$transaction) {
                echo json_encode([
                    'success' => false, 
                    'message' => 'Token tidak ditemukan: ' . $token,
                    'action' => 'not_found'
                ]);
                exit;
            }
            
            // HANYA TAP OUT - karena tap in sudah dilakukan saat cetak tiket
            if ($mode === 'tap-out') {
                // Logika Tap Out
                if ($transaction['waktu_keluar'] !== null) {
                    echo json_encode([
                        'success' => false,
                        'message' => 'Token sudah tap out sebelumnya',
                        'action' => 'already_out'
                    ]);
                    exit;
                }
                
                // PERBAIKAN: Cek jika belum tap in (waktu_masuk masih NULL)
                if ($transaction['waktu_masuk'] === null) {
                    echo json_encode([
                        'success' => false,
                        'message' => 'Kendaraan belum tap in',
                        'action' => 'not_in'
                    ]);
                    exit;
                }
                
                // PERBAIKAN: Update waktu keluar untuk tap out
                $updateStmt = $pdo->prepare("
                    UPDATE transaksi_parkir 
                    SET waktu_keluar = NOW(), status = 'keluar'
                    WHERE token_parkir = ? AND waktu_keluar IS NULL
                ");
                $updateStmt->execute([$token]);
                
                if ($updateStmt->rowCount() > 0) {
                    // PERBAIKAN: Redirect ke halaman payment dengan token
                    echo json_encode([
                        'success' => true,
                        'message' => 'Tap out berhasil untuk token: ' . $token,
                        'action' => 'tap_out',
                        'redirect_url' => 'payment.php?token=' . $token
                    ]);
                } else {
                    echo json_encode([
                        'success' => false,
                        'message' => 'Gagal melakukan tap out',
                        'action' => 'tap_out_failed'
                    ]);
                }
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Mode tidak dikenali. Hanya tap out yang diperbolehkan untuk non-member.'
                ]);
            }
            
        } catch (Exception $e) {
            error_log("Error processing token: " . $e->getMessage());
            echo json_encode([
                'success' => false,
                'message' => 'Error sistem: ' . $e->getMessage()
            ]);
        }
    }
}
?>