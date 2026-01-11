<?php
// Start session and include composer autoload
session_start();
require_once __DIR__ . '/vendor/autoload.php';

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

// Include config
require_once 'config.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'non_member_entry') {
            // Generate token for non-member
            $token = 'A' . generateRandomString(7);
            $kategori_kendaraan = $_POST['kategori_kendaraan'] ?? 'mobil';
            
            try {
               // Di bagian non_member_entry, ubah query INSERT
            $stmt = $pdo->prepare("
                INSERT INTO transaksi_parkir 
                (fid_member, is_member, token_parkir, plat_nomor, kategori_kendaraan, waktu_masuk, diproses_oleh_id_petugas, status, biaya_per_jam)
                VALUES (NULL, 0, ?, 'NON-MEMBER', ?, NOW(), 1, 'masuk', 3000.00)
            ");
            $stmt->execute([$token, $kategori_kendaraan]);
                
                $transaction_id = $pdo->lastInsertId();
                
                // Generate QR Code hanya berisi token saja
                $qr_content = $token;
                $qr_path = "petugas/kelola-nm/uploads/qr_$token.png";
                
                // Create directory if not exists
                if (!file_exists('petugas/kelola-nm/uploads')) {
                    mkdir('petugas/kelola-nm/uploads', 0777, true);
                }
                
                // Configure QR Code options
                $options = new QROptions([
                    'version'    => 5,
                    'outputType' => QRCode::OUTPUT_IMAGE_PNG,
                    'eccLevel'   => QRCode::ECC_L,
                    'scale'      => 5,
                ]);
                
                // Generate and save QR code
                $qrcode = new QRCode($options);
                $qrcode->render($qr_content, $qr_path);
                
                // Update transaction with QR code path
                $stmt = $pdo->prepare("UPDATE transaksi_parkir SET qr_code_path = ? WHERE id = ?");
                $stmt->execute([$qr_path, $transaction_id]);
                
                // Return success response
                $_SESSION['ticket_data'] = [
                    'token' => $token,
                    'transaction_id' => $transaction_id,
                    'waktu_masuk' => 'Belum Tap In', // Tampilkan status belum tap in
                    'qr_path' => $qr_path,
                    'kategori' => $kategori_kendaraan
                ];
                
                echo json_encode(['success' => true, 'token' => $token, 'qr_path' => $qr_path]);
                exit;
                
            } catch (Exception $e) {
                error_log("Error creating non-member ticket: " . $e->getMessage());
                echo json_encode(['success' => false, 'message' => 'Error creating ticket: ' . $e->getMessage()]);
                exit;
            }
        }elseif ($_POST['action'] === 'check_member') {
            $member_identifier = trim($_POST['member_identifier'] ?? '');
            
            if (empty($member_identifier)) {
                echo json_encode(['success' => false, 'message' => 'ID Member tidak boleh kosong']);
                exit;
            }
            
            try {
                // Check member with current month payment status
                $stmt = $pdo->prepare("
                    SELECT 
                        m.*, 
                        tm.status as status_pembayaran_bulan_ini,
                        tm.periode_tagihan,
                        (SELECT COUNT(*) FROM transaksi_parkir tp 
                         WHERE tp.fid_member = m.id AND tp.waktu_keluar IS NULL) as transaksi_aktif
                    FROM members m 
                    LEFT JOIN tagihan_member tm ON m.id = tm.id_member 
                        AND tm.periode_tagihan = DATE_FORMAT(CURDATE(), '%Y-%m-01')
                    WHERE m.id_kartu_anggota = ? OR m.nama LIKE ?
                ");
                $stmt->execute([$member_identifier, "%$member_identifier%"]);
                $member_data = $stmt->fetch();
                
                if ($member_data) {
                    error_log("Member found: " . print_r($member_data, true));
                    
                    // Check if member is active
                    if ($member_data['status'] !== 'active') {
                        echo json_encode([
                            'success' => false, 
                            'message' => 'Member tidak aktif. Silakan hubungi administrator.'
                        ]);
                        exit;
                    }
                    
                    // Check if member has active transaction (already checked in)
                    if ($member_data['transaksi_aktif'] > 0) {
                        echo json_encode([
                            'success' => false, 
                            'message' => 'Member sudah melakukan tap in sebelumnya. Tidak bisa tap in lagi.'
                        ]);
                        exit;
                    }
                    
                    // Check payment status
                    $current_month = date('Y-m-01');
                    $member_join_date = date('Y-m-01', strtotime($member_data['tanggal_bergabung']));
                    
                    // Jika member bergabung di bulan ini, tidak perlu bayar
                    if ($member_join_date === $current_month) {
                        $payment_valid = true;
                        $payment_message = "Member baru - gratis bulan pertama";
                    }
                    // Jika ada tagihan bulan ini, harus lunas
                    elseif ($member_data['periode_tagihan'] === $current_month) {
                        if ($member_data['status_pembayaran_bulan_ini'] === 'lunas') {
                            $payment_valid = true;
                            $payment_message = "Pembayaran bulan ini lunas";
                        } else {
                            $payment_valid = false;
                            $payment_message = "Member belum melunasi pembayaran bulan ini";
                        }
                    }
                    // Jika tidak ada tagihan untuk bulan ini (belum dibuat)
                    else {
                        $payment_valid = true;
                        $payment_message = "Belum ada tagihan untuk bulan ini";
                    }
                    
                    if ($payment_valid) {
                        // PERBAIKAN: Create transaction for member dengan plat_nomor dan kategori_kendaraan tidak NULL
                        $token_member = 'M' . generateRandomString(7);
                        
                        $stmt = $pdo->prepare("
                            INSERT INTO transaksi_parkir 
                            (fid_member, is_member, token_parkir, plat_nomor, kategori_kendaraan, waktu_masuk, diproses_oleh_id_petugas, status, biaya_per_jam)
                            VALUES (?, 1, ?, 'AKAN DIISI OLEH PETUGAS', 'AKAN DIISI OLEH PETUGAS', NOW(), 1, 'masuk', 0.00)
                        ");
                        
                        $stmt->execute([$member_data['id'], $token_member]);
                        $transaction_id = $pdo->lastInsertId();
                        
                        echo json_encode([
                            'success' => true,
                            'member' => [
                                'id' => $member_data['id'],
                                'nama' => $member_data['nama'],
                                'id_kartu_anggota' => $member_data['id_kartu_anggota'],
                                'status' => $member_data['status'],
                                'payment_status' => $member_data['status_pembayaran_bulan_ini'],
                                'payment_message' => $payment_message
                            ],
                            'transaction_id' => $transaction_id,
                            'message' => 'Akses berhasil! Selamat datang ' . $member_data['nama']
                        ]);
                    } else {
                        echo json_encode([
                            'success' => false, 
                            'message' => $payment_message
                        ]);
                    }
                } else {
                    echo json_encode([
                        'success' => false, 
                        'message' => 'Member dengan ID "' . htmlspecialchars($member_identifier) . '" tidak ditemukan.'
                    ]);
                }
                
            } catch (Exception $e) {
                error_log("Error checking member: " . $e->getMessage());
                echo json_encode([
                    'success' => false, 
                    'message' => 'Error sistem: ' . $e->getMessage()
                ]);
            }
            exit;
        }
      }
}

function generateRandomString($length = 7) {
    $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, strlen($characters) - 1)];
    }
    return $randomString;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mesin Parkir - ParkOne</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        
        .glass-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .text-gradient {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #5a6fd8 0%, #6a4190 100%);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .btn-secondary {
            background: linear-gradient(135deg, #f5576c 0%, #f093fb 100%);
            transition: all 0.3s ease;
        }
        .btn-secondary:hover {
            background: linear-gradient(135deg, #e34c60 0%, #e684f7 100%);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(245, 87, 108, 0.4);
        }

        /* PERBAIKAN: Scanner Layout Modern dan Fungsional */
        .scanner-container {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 16px;
            padding: 20px;
            border: 2px dashed rgba(102, 126, 234, 0.3);
            margin-bottom: 1.5rem;
        }

        .scanner-frame {
            position: relative;
            width: 100%;
            height: 280px;
            background: #1a202c;
            border-radius: 12px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
        }

        .scanner-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            pointer-events: none;
            z-index: 10;
        }

        .scanner-guide {
            width: 220px;
            height: 220px;
            border: 3px solid #667eea;
            border-radius: 12px;
            position: relative;
            background: rgba(102, 126, 234, 0.1);
            box-shadow: 0 0 0 9999px rgba(0, 0, 0, 0.5);
        }

        .scanner-guide::before, .scanner-guide::after {
            content: '';
            position: absolute;
            width: 25px;
            height: 25px;
            border: 3px solid #667eea;
        }

        .scanner-guide::before {
            top: -3px;
            left: -3px;
            border-right: none;
            border-bottom: none;
            border-top-left-radius: 8px;
        }

        .scanner-guide::after {
            bottom: -3px;
            right: -3px;
            border-left: none;
            border-top: none;
            border-bottom-right-radius: 8px;
        }

        .scanner-line {
            position: absolute;
            width: 200px;
            height: 4px;
            background: #667eea;
            box-shadow: 0 0 10px #667eea;
            animation: scan 2s ease-in-out infinite;
            border-radius: 3px;
            z-index: 11;
        }

        @keyframes scan {
            0% { top: 10px; }
            100% { top: 190px; }
        }

        #video {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .input-scan {
            font-family: 'Courier New', monospace;
            font-size: 18px;
            letter-spacing: 1px;
            background: rgba(255, 255, 255, 0.9);
            border: 2px solid #e2e8f0;
            transition: all 0.3s ease;
        }

        .input-scan:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
            background: white;
        }

        /* PERBAIKAN: Ticket Design Modern */
        .ticket-receipt {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
            max-width: 380px;
            margin: 0 auto;
            position: relative;
        }

        .receipt-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 24px;
            text-align: center;
            position: relative;
        }

        .receipt-body {
            padding: 24px;
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
        }

        .receipt-divider {
            border-top: 2px dashed #e2e8f0;
            margin: 20px 0;
            position: relative;
        }

        .receipt-divider::before {
            content: '';
            position: absolute;
            top: -6px;
            left: 50%;
            transform: translateX(-50%);
            width: 12px;
            height: 12px;
            background: #f8fafc;
            border: 2px dashed #e2e8f0;
            border-radius: 50%;
        }

        .qr-display {
            width: 180px;
            height: 180px;
            margin: 0 auto 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: white;
            border: 2px dashed #e2e8f0;
            border-radius: 12px;
            padding: 12px;
            box-shadow: inset 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .pulse-animation {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        .fade-in {
            animation: fadeIn 0.5s ease-in;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .camera-controls {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-top: 15px;
        }

        .camera-btn {
            flex: 1;
            max-width: 200px;
        }

        .scanner-status {
            text-align: center;
            padding: 10px;
            border-radius: 8px;
            margin-top: 10px;
            font-weight: 500;
        }

        .status-loading {
            background: #fef3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }

        .status-success {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }

        .status-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        /* PERBAIKAN: Modern Ticket Styles */
        .ticket-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-bottom: 20px;
        }

        .ticket-info-card {
            background: white;
            border-radius: 10px;
            padding: 16px;
            text-align: center;
            border: 1px solid #f1f5f9;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        }

        .ticket-status {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            border-radius: 20px;
            padding: 8px 16px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .warning-card {
            background: linear-gradient(135deg, #fed7aa 0%, #fdba74 100%);
            border: 1px solid #fdba74;
            border-radius: 12px;
            padding: 16px;
        }

        .receipt-footer {
            background: #1f2937;
            color: white;
            padding: 16px;
            text-align: center;
        }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen p-4">
    <div class="max-w-6xl w-full">
        <!-- Header -->
        <div class="text-center mb-12">
            <div class="flex items-center justify-center mb-4">
                <div class="w-16 h-16 rounded-full bg-white/20 flex items-center justify-center text-white font-bold text-2xl mr-4 backdrop-blur-sm">
                    <i class="fas fa-parking"></i>
                </div>
                <div class="text-left">
                    <h1 class="text-5xl font-bold text-white mb-2">ParkOne</h1>
                    <p class="text-white/80 text-lg">Sistem Parkir Digital Modern</p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Member Access Section -->
            <div class="glass-card p-8 fade-in">
                <div class="text-center mb-8">
                    <div class="w-20 h-20 rounded-full bg-gradient-to-br from-blue-500 to-purple-600 flex items-center justify-center text-white text-3xl mb-4 mx-auto shadow-lg">
                        <i class="fas fa-id-card"></i>
                    </div>
                    <h3 class="text-3xl font-bold text-gray-800 mb-2">Akses Member</h3>
                    <p class="text-gray-600">Scan QR Code atau input ID Member</p>
                </div>
                
                <!-- PERBAIKAN: Scanner Section yang lebih modern dan fungsional -->
                <div class="scanner-container">
                    <div class="scanner-frame">
                        <video id="video" autoplay playsinline class="hidden"></video>
                        <canvas id="canvas" class="hidden"></canvas>
                        
                        <div id="scanner-overlay" class="scanner-overlay hidden">
                            <div class="scanner-guide">
                                <div class="scanner-line"></div>
                            </div>
                        </div>
                        
                        <div id="camera-placeholder" class="text-center text-gray-300">
                            <i class="fas fa-camera text-5xl mb-4"></i>
                            <p class="font-medium text-lg">Scanner QR Code Member</p>
                            <p class="text-sm mt-2">Aktifkan kamera untuk scan QR Code</p>
                        </div>
                    </div>
                    
                    <!-- PERBAIKAN: Status Scanner -->
                    <div id="scanner-status" class="scanner-status hidden"></div>
                    
                    <div class="camera-controls">
                        <button id="start-camera" class="btn-primary text-white px-6 py-3 rounded-xl font-semibold camera-btn transition-all">
                            <i class="fas fa-video mr-2"></i> Aktifkan Kamera
                        </button>
                        <button id="stop-camera" class="bg-gray-500 text-white px-6 py-3 rounded-xl font-semibold camera-btn hidden transition-all hover:bg-gray-600">
                            <i class="fas fa-stop mr-2"></i> Matikan Kamera
                        </button>
                    </div>
                </div>

                <!-- Input Section -->
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-barcode mr-2 text-blue-500"></i>
                            Scan atau Input ID Member
                        </label>
                        <div class="flex gap-2">
                            <input type="text" id="member-input" 
                                   class="input-scan flex-1 px-4 py-4 rounded-xl focus:outline-none"
                                   placeholder="Scan QR Code atau ketik ID Member (contoh: MB00001)"
                                   autocomplete="off">
                            <button id="clear-input" class="bg-gray-500 text-white px-4 py-4 rounded-xl font-semibold hover:bg-gray-600 transition-all">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                        <p class="text-xs text-gray-500 mt-2">
                            Gunakan scanner kamera atau ketik manual ID Member, lalu tekan Enter
                        </p>
                    </div>

                    <button id="check-member" class="w-full bg-gradient-to-r from-green-500 to-green-600 text-white py-4 rounded-xl font-semibold text-lg shadow-lg hover:shadow-xl transition-all pulse-animation">
                        <i class="fas fa-check-circle mr-2"></i> Verifikasi & Tap In Member
                    </button>
                </div>

                <!-- Status Info -->
                <div class="bg-blue-50 border border-blue-200 rounded-xl p-4 mt-6">
                    <div class="flex items-start">
                        <i class="fas fa-info-circle text-blue-500 text-lg mt-1 mr-3"></i>
                        <div>
                            <h4 class="font-semibold text-blue-800 mb-1">Informasi Member</h4>
                            <p class="text-sm text-blue-700">
                                Pastikan member aktif dan sudah melunasi pembayaran bulanan. 
                                Member baru gratis bulan pertama. 
                                <strong>Plat nomor dan jenis kendaraan akan diinput oleh petugas saat tap out.</strong>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Non-Member Access Section -->
            <div class="glass-card p-8 fade-in">
                <div class="text-center mb-8">
                    <div class="w-20 h-20 rounded-full bg-gradient-to-br from-red-500 to-pink-600 flex items-center justify-center text-white text-3xl mb-4 mx-auto shadow-lg">
                        <i class="fas fa-ticket-alt"></i>
                    </div>
                    <h3 class="text-3xl font-bold text-gray-800 mb-2">Tiket Harian</h3>
                    <p class="text-gray-600">Untuk pengunjung non-member</p>
                </div>
                
                <div class="space-y-6">
                    <!-- Vehicle Type Selection -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-3 text-center">
                            Pilih Jenis Kendaraan
                        </label>
                        <div class="grid grid-cols-2 gap-4">
                            <label class="relative">
                                <input type="radio" name="kategori_kendaraan" value="mobil" class="hidden peer" checked>
                                <div class="bg-white border-2 border-gray-300 rounded-xl p-4 text-center cursor-pointer transition-all peer-checked:border-blue-500 peer-checked:bg-blue-50 peer-checked:shadow-md">
                                    <i class="fas fa-car text-3xl text-gray-600 mb-2 peer-checked:text-blue-500"></i>
                                    <p class="font-semibold text-gray-700 peer-checked:text-blue-600">Mobil</p>
                                </div>
                            </label>
                            <label class="relative">
                                <input type="radio" name="kategori_kendaraan" value="motor" class="hidden peer">
                                <div class="bg-white border-2 border-gray-300 rounded-xl p-4 text-center cursor-pointer transition-all peer-checked:border-blue-500 peer-checked:bg-blue-50 peer-checked:shadow-md">
                                    <i class="fas fa-motorcycle text-3xl text-gray-600 mb-2 peer-checked:text-blue-500"></i>
                                    <p class="font-semibold text-gray-700 peer-checked:text-blue-600">Motor</p>
                                </div>
                            </label>
                        </div>
                    </div>
                    
                    <!-- Info Box -->
                    <div class="bg-orange-50 border border-orange-200 rounded-xl p-4">
                        <div class="flex items-start">
                            <i class="fas fa-exclamation-triangle text-orange-500 text-lg mt-1 mr-3"></i>
                            <div>
                                <h4 class="font-semibold text-orange-800 mb-1">Perhatian</h4>
                                <p class="text-sm text-orange-700">
                                    Simpan tiket dengan baik! Tiket diperlukan saat keluar parkir. Kehilangan tiket dikenakan denda.
                                    <strong>Plat nomor akan diinput oleh petugas saat keluar.</strong>
                                </p>
                            </div>
                        </div>
                    </div>
                    
                    <button id="print-ticket" class="w-full btn-secondary text-white py-4 rounded-xl font-semibold text-lg shadow-lg hover:shadow-xl transition-all">
                        <i class="fas fa-print mr-2"></i> CETAK TIKET
                    </button>
                </div>
                
                <!-- Pricing Info -->
                <div class="mt-6 bg-gray-50 rounded-xl p-4">
                    <h4 class="font-semibold text-gray-800 mb-2 text-center">Informasi Tarif</h4>
                    <div class="grid grid-cols-2 gap-2 text-sm">
                        <div class="text-center p-2 bg-white rounded-lg">
                            <p class="font-semibold text-gray-700">Non-Member</p>
                            <p class="text-blue-600 font-bold">Rp 3.000</p>
                            <p class="text-xs text-gray-500">1 jam pertama</p>
                        </div>
                        <div class="text-center p-2 bg-white rounded-lg">
                            <p class="font-semibold text-gray-700">Per Jam</p>
                            <p class="text-blue-600 font-bold">+Rp 2.000</p>
                            <p class="text-xs text-gray-500">Jam berikutnya</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Notifications -->
        <div id="member-success" class="fixed top-6 right-6 bg-green-500 text-white p-4 rounded-xl shadow-2xl z-50 hidden transition-all duration-300 transform">
            <div class="flex items-center">
                <i class="fas fa-check-circle text-2xl mr-3"></i>
                <div>
                    <p class="font-bold text-lg" id="success-title">Tap In Berhasil!</p>
                    <p class="text-sm" id="success-message">Selamat datang di ParkOne!</p>
                </div>
            </div>
        </div>

        <div id="member-error" class="fixed top-6 right-6 bg-red-500 text-white p-4 rounded-xl shadow-2xl z-50 hidden transition-all duration-300 transform">
            <div class="flex items-center">
                <i class="fas fa-exclamation-triangle text-2xl mr-3"></i>
                <div>
                    <p class="font-bold text-lg" id="error-title">Tap In Gagal!</p>
                    <p class="text-sm" id="error-message">Terjadi kesalahan</p>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="text-center mt-12 text-white/80 text-sm">
            <p>&copy; 2025 ParkOne - Sistem Parkir Digital Modern</p>
            <p class="mt-2">Untuk bantuan, hubungi petugas di pos informasi</p>
        </div>
    </div>

    <!-- PERBAIKAN: Ticket Modal Modern -->
    <div id="ticket-modal" class="fixed inset-0 bg-black/70 flex items-center justify-center z-50 hidden p-4 backdrop-blur-sm">
        <div class="animate-fade-in max-w-sm w-full">
            <div class="ticket-receipt">
                <!-- Header dengan gradient -->
                <div class="receipt-header relative">
                    <div class="absolute top-4 right-4 bg-white/20 rounded-full p-2">
                        <i class="fas fa-car text-white text-sm"></i>
                    </div>
                    <h3 class="text-2xl font-bold mb-1">PARKONE</h3>
                    <p class="text-sm font-light opacity-90">TIKET PARKIR NON-MEMBER</p>
                    <div class="w-16 h-1 bg-white/50 rounded-full mx-auto mt-3"></div>
                </div>
                
                <!-- Body -->
                <div class="receipt-body">
                    <!-- Token -->
                    <div class="text-center mb-4">
                        <p class="text-xs text-gray-500 font-medium uppercase tracking-wider">TOKEN PARKIR</p>
                        <p class="text-3xl font-black text-gray-800 mt-2 font-mono tracking-wider" id="ticket-token">A7B9C3X2</p>
                    </div>
                    
                    <!-- QR Code -->
                    <div class="flex justify-center mb-4">
                        <div class="qr-display">
                            <i class="fas fa-qrcode text-4xl text-gray-300" id="qr-placeholder"></i>
                            <img id="qr-image" src="" alt="QR Code" class="hidden w-full h-full object-contain">
                        </div>
                    </div>

                    <!-- Info Grid -->
                    <div class="ticket-grid">
                        <div class="ticket-info-card">
                            <p class="text-xs text-gray-500 mb-1">Waktu Masuk</p>
                            <p class="text-sm font-semibold text-gray-800" id="time-in">09:30, 22 Nov</p>
                        </div>
                        <div class="ticket-info-card">
                            <p class="text-xs text-gray-500 mb-1">Jenis Kendaraan</p>
                            <p class="text-sm font-semibold text-gray-800" id="vehicle-type">Mobil</p>
                        </div>
                    </div>

                    <!-- Status -->
                    <div class="flex justify-center mb-4">
                        <div class="ticket-status">
                            <i class="fas fa-check mr-1"></i> STATUS: AKTIF
                        </div>
                    </div>

                    <!-- Warning -->
                    <div class="warning-card">
                        <div class="flex items-start">
                            <i class="fas fa-exclamation-triangle text-amber-600 mt-0.5 mr-2"></i>
                            <div class="text-left">
                                <p class="text-xs font-medium mb-1 text-amber-800">SIMPAN TIKET INI!</p>
                                <p class="text-xs text-amber-700">Tiket wajib ditunjukkan saat keluar. Kehilangan tiket dikenakan denda Rp 50.000</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Footer -->
                <div class="receipt-footer">
                    <p class="text-xs opacity-75">www.parkone-system.com • 0800-1234-5678</p>
                </div>
            </div>
            
            <!-- Action Buttons -->
            <div class="flex gap-3 mt-4 justify-center">
                <button id="close-ticket" class="px-6 py-3 bg-gray-500 text-white rounded-xl font-semibold hover:bg-gray-600 transition-all shadow-lg">
                    <i class="fas fa-times mr-2"></i> Tutup
                </button>
                <button id="print-ticket-btn" class="px-6 py-3 bg-gradient-to-r from-green-500 to-green-600 text-white rounded-xl font-semibold hover:from-green-600 hover:to-green-700 transition-all shadow-lg">
                    <i class="fas fa-print mr-2"></i> Print Tiket
                </button>
            </div>
        </div>
    </div>

    <script>
        // Variables for camera and scanning
        let stream = null;
        let scanning = false;
        let scanAnimation = null;
        
        // PERBAIKAN: Function to start camera dengan error handling yang lebih baik
        document.getElementById('start-camera').addEventListener('click', async function() {
            try {
                // Tampilkan status loading
                showScannerStatus('Mengaktifkan kamera...', 'loading');
                
                stream = await navigator.mediaDevices.getUserMedia({ 
                    video: { 
                        facingMode: 'environment',
                        width: { ideal: 1280 },
                        height: { ideal: 720 }
                    } 
                });
                
                const video = document.getElementById('video');
                const placeholder = document.getElementById('camera-placeholder');
                const overlay = document.getElementById('scanner-overlay');
                const stopBtn = document.getElementById('stop-camera');
                
                video.srcObject = stream;
                video.classList.remove('hidden');
                placeholder.classList.add('hidden');
                overlay.classList.remove('hidden');
                stopBtn.classList.remove('hidden');
                this.classList.add('hidden');
                
                // Sembunyikan status
                hideScannerStatus();
                
                // Start QR code scanning
                startQRScanning();
                
            } catch (error) {
                console.error('Error accessing camera:', error);
                showScannerStatus('Tidak dapat mengakses kamera. Pastikan izin kamera sudah diberikan.', 'error');
                showMemberError('Kamera Error', 'Tidak dapat mengakses kamera. Pastikan izin kamera sudah diberikan.');
            }
        });
        
        // Function to stop camera
        document.getElementById('stop-camera').addEventListener('click', function() {
            stopCamera();
        });
        
        function stopCamera() {
            if (stream) {
                stream.getTracks().forEach(track => track.stop());
                stream = null;
                scanning = false;
                
                if (scanAnimation) {
                    cancelAnimationFrame(scanAnimation);
                }
                
                const video = document.getElementById('video');
                const canvas = document.getElementById('canvas');
                const placeholder = document.getElementById('camera-placeholder');
                const overlay = document.getElementById('scanner-overlay');
                const startBtn = document.getElementById('start-camera');
                const stopBtn = document.getElementById('stop-camera');
                
                video.classList.add('hidden');
                canvas.classList.add('hidden');
                overlay.classList.add('hidden');
                placeholder.classList.remove('hidden');
                stopBtn.classList.add('hidden');
                startBtn.classList.remove('hidden');
                
                hideScannerStatus();
            }
        }
        
        // PERBAIKAN: QR Code Scanning Function dengan error handling
        function startQRScanning() {
            const video = document.getElementById('video');
            const canvas = document.getElementById('canvas');
            const context = canvas.getContext('2d');
            
            scanning = true;
            
            function scan() {
                if (!scanning) return;
                
                try {
                    if (video.readyState === video.HAVE_ENOUGH_DATA) {
                        canvas.height = video.videoHeight;
                        canvas.width = video.videoWidth;
                        context.drawImage(video, 0, 0, canvas.width, canvas.height);
                        
                        const imageData = context.getImageData(0, 0, canvas.width, canvas.height);
                        const code = jsQR(imageData.data, imageData.width, imageData.height);
                        
                        if (code) {
                            // QR Code detected
                            handleMemberScan(code.data);
                        }
                    }
                } catch (error) {
                    console.error('Error in QR scanning:', error);
                }
                
                if (scanning) {
                    scanAnimation = requestAnimationFrame(scan);
                }
            }
            
            scanAnimation = requestAnimationFrame(scan);
        }
        
        // PERBAIKAN: Handle member scan/input dengan status yang lebih baik
        function handleMemberScan(scanData) {
            // Stop scanning temporarily if using camera
            if (stream) {
                scanning = false;
            }
            
            // Show loading state
            showScannerStatus('Memproses QR Code...', 'loading');
            
            // Set input value
            document.getElementById('member-input').value = scanData;
            
            // Send AJAX request to check member
            verifyMember(scanData);
        }
        
        // PERBAIKAN: Verify member function dengan status scanner
        function verifyMember(memberIdentifier) {
            const formData = new FormData();
            formData.append('action', 'check_member');
            formData.append('member_identifier', memberIdentifier);
            
            // Show loading state on button
            const checkBtn = document.getElementById('check-member');
            const originalText = checkBtn.innerHTML;
            checkBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Memproses...';
            checkBtn.disabled = true;
            
            fetch('<?php echo $_SERVER["PHP_SELF"]; ?>', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                console.log('Response:', data);
                
                if (data.success) {
                    showScannerStatus('Member berhasil diverifikasi!', 'success');
                    showMemberSuccess('Tap In Berhasil!', data.message || `Selamat datang, ${data.member.nama}!`);
                    
                    // Reset scanner view after 3 seconds
                    setTimeout(() => {
                        stopCamera();
                        resetScannerView();
                        checkBtn.innerHTML = originalText;
                        checkBtn.disabled = false;
                        hideScannerStatus();
                    }, 3000);
                    
                } else {
                    showScannerStatus('Verifikasi gagal: ' + data.message, 'error');
                    showMemberError('Tap In Gagal!', data.message || 'Terjadi kesalahan tidak diketahui');
                    
                    // Reset scanner view after 3 seconds
                    setTimeout(() => {
                        if (stream) {
                            scanning = true;
                            startQRScanning();
                        }
                        checkBtn.innerHTML = originalText;
                        checkBtn.disabled = false;
                        hideScannerStatus();
                    }, 3000);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showScannerStatus('Error sistem: ' + error.message, 'error');
                showMemberError('Error System!', 'Terjadi kesalahan saat memverifikasi member: ' + error.message);
                
                setTimeout(() => {
                    if (stream) {
                        scanning = true;
                        startQRScanning();
                    }
                    checkBtn.innerHTML = originalText;
                    checkBtn.disabled = false;
                    hideScannerStatus();
                }, 3000);
            });
        }
        
        // PERBAIKAN: Manual input handling
        document.getElementById('member-input').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                const memberId = this.value.trim();
                if (memberId) {
                    verifyMember(memberId);
                }
            }
        });
        
        // Check member button
        document.getElementById('check-member').addEventListener('click', function() {
            const memberId = document.getElementById('member-input').value.trim();
            if (!memberId) {
                showMemberError('Input Kosong', 'Masukkan ID Member terlebih dahulu!');
                return;
            }
            verifyMember(memberId);
        });
        
        // Clear input
        document.getElementById('clear-input').addEventListener('click', function() {
            document.getElementById('member-input').value = '';
            document.getElementById('member-input').focus();
        });
        
        // PERBAIKAN: Show scanner status
        function showScannerStatus(message, type) {
            const statusDiv = document.getElementById('scanner-status');
            statusDiv.textContent = message;
            statusDiv.className = 'scanner-status status-' + type;
            statusDiv.classList.remove('hidden');
        }
        
        function hideScannerStatus() {
            const statusDiv = document.getElementById('scanner-status');
            statusDiv.classList.add('hidden');
        }
        
        // Show success notification for member
        function showMemberSuccess(title, message) {
            const successDiv = document.getElementById('member-success');
            document.getElementById('success-title').textContent = title;
            document.getElementById('success-message').textContent = message;
            
            successDiv.classList.remove('hidden');
            successDiv.classList.add('flex');
            
            // Auto hide after 5 seconds
            setTimeout(() => {
                successDiv.classList.add('hidden');
                successDiv.classList.remove('flex');
            }, 5000);
        }
        
        // Show error notification for member
        function showMemberError(title, message) {
            const errorDiv = document.getElementById('member-error');
            document.getElementById('error-title').textContent = title;
            document.getElementById('error-message').textContent = message;
            
            errorDiv.classList.remove('hidden');
            errorDiv.classList.add('flex');
            
            // Auto hide after 5 seconds
            setTimeout(() => {
                errorDiv.classList.add('hidden');
                errorDiv.classList.remove('flex');
            }, 5000);
        }
        
        // Reset scanner view to initial state
        function resetScannerView() {
            const scannerFrame = document.querySelector('.scanner-frame');
            scannerFrame.innerHTML = `
                <video id="video" autoplay playsinline class="hidden"></video>
                <canvas id="canvas" class="hidden"></canvas>
                <div id="scanner-overlay" class="scanner-overlay hidden">
                    <div class="scanner-guide">
                        <div class="scanner-line"></div>
                    </div>
                </div>
                <div id="camera-placeholder" class="text-center text-gray-300">
                    <i class="fas fa-camera text-5xl mb-4"></i>
                    <p class="font-medium text-lg">Scanner QR Code Member</p>
                    <p class="text-sm mt-2">Aktifkan kamera untuk scan QR Code</p>
                </div>
            `;
            
            // Clear input
            document.getElementById('member-input').value = '';
            
            // Reinitialize camera functionality
            initializeCamera();
        }
        
        // Initialize camera functionality
        function initializeCamera() {
            const startBtn = document.getElementById('start-camera');
            if (startBtn) {
                startBtn.addEventListener('click', async function() {
                    try {
                        showScannerStatus('Mengaktifkan kamera...', 'loading');
                        
                        stream = await navigator.mediaDevices.getUserMedia({ 
                            video: { 
                                facingMode: 'environment',
                                width: { ideal: 1280 },
                                height: { ideal: 720 }
                            } 
                        });
                        
                        const video = document.getElementById('video');
                        const placeholder = document.getElementById('camera-placeholder');
                        const overlay = document.getElementById('scanner-overlay');
                        const stopBtn = document.getElementById('stop-camera');
                        
                        video.srcObject = stream;
                        video.classList.remove('hidden');
                        placeholder.classList.add('hidden');
                        overlay.classList.remove('hidden');
                        stopBtn.classList.remove('hidden');
                        this.classList.add('hidden');
                        
                        hideScannerStatus();
                        
                        startQRScanning();
                        
                    } catch (error) {
                        console.error('Error accessing camera:', error);
                        showScannerStatus('Tidak dapat mengakses kamera.', 'error');
                        showMemberError('Kamera Error', 'Tidak dapat mengakses kamera.');
                    }
                });
            }
        }
        
        // PERBAIKAN: Non-member ticket printing dengan design modern
        document.getElementById('print-ticket').addEventListener('click', function() {
            const vehicleType = document.querySelector('input[name="kategori_kendaraan"]:checked').value;
            
            // Show loading
            const originalText = this.innerHTML;
            this.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Mencetak...';
            this.disabled = true;
            
            // Send AJAX request to generate ticket
            const formData = new FormData();
            formData.append('action', 'non_member_entry');
            formData.append('kategori_kendaraan', vehicleType);
            
            fetch('<?php echo $_SERVER["PHP_SELF"]; ?>', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showTicketModal(data.token, vehicleType, data.qr_path);
                } else {
                    showMemberError('Cetak Gagal', 'Gagal mencetak tiket: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showMemberError('Error System', 'Terjadi kesalahan saat mencetak tiket.');
            })
            .finally(() => {
                this.innerHTML = originalText;
                this.disabled = false;
            });
        });
        
        // PERBAIKAN: Show ticket modal dengan design modern
        function showTicketModal(token, vehicleType, qrPath) {
            const formattedToken = token;
            
            // Set modal content
            document.getElementById('ticket-token').textContent = formattedToken;
            document.getElementById('time-in').textContent = new Date().toLocaleTimeString('id-ID', { 
                hour: '2-digit', minute: '2-digit' 
            }) + ', ' + new Date().toLocaleDateString('id-ID', { 
                day: '2-digit', month: 'short', year: 'numeric' 
            });
            
            document.getElementById('vehicle-type').textContent = 
                vehicleType === 'mobil' ? 'Mobil' : 'Motor';
            
            // Display QR code
            const qrPlaceholder = document.getElementById('qr-placeholder');
            const qrImage = document.getElementById('qr-image');
            
            if (qrPath) {
                qrPlaceholder.classList.add('hidden');
                qrImage.src = qrPath;
                qrImage.classList.remove('hidden');
            } else {
                qrPlaceholder.classList.remove('hidden');
                qrImage.classList.add('hidden');
            }
            
            // Show modal
            document.getElementById('ticket-modal').classList.remove('hidden');
        }
        
        // Close ticket modal
        document.getElementById('close-ticket').addEventListener('click', function() {
            document.getElementById('ticket-modal').classList.add('hidden');
        });
        
        // PERBAIKAN: Print ticket dengan design modern
        document.getElementById('print-ticket-btn').addEventListener('click', function() {
            const ticketElement = document.querySelector('.ticket-receipt');
            const printWindow = window.open('', '_blank', 'width=400,height=600');
            
            printWindow.document.write(`
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Print Tiket - ParkOne</title>
                    <style>
                        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');
                        
                        * {
                            margin: 0;
                            padding: 0;
                            box-sizing: border-box;
                        }
                        
                        body {
                            font-family: 'Inter', sans-serif;
                            background: white;
                            padding: 0;
                            margin: 0;
                            display: flex;
                            justify-content: center;
                            align-items: center;
                            min-height: 100vh;
                        }
                        
                        .ticket-receipt {
                            width: 350px;
                            background: white;
                            border-radius: 16px;
                            overflow: hidden;
                            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
                        }
                        
                        .receipt-header {
                            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                            color: white;
                            padding: 24px;
                            text-align: center;
                            position: relative;
                        }
                        
                        .receipt-body {
                            padding: 24px;
                            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
                        }
                        
                        .qr-display {
                            width: 150px;
                            height: 150px;
                            margin: 0 auto 20px;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            background: white;
                            border: 2px dashed #e2e8f0;
                            border-radius: 12px;
                            padding: 10px;
                        }
                        
                        .ticket-grid {
                            display: grid;
                            grid-template-columns: 1fr 1fr;
                            gap: 12px;
                            margin-bottom: 20px;
                        }
                        
                        .ticket-info-card {
                            background: white;
                            border-radius: 10px;
                            padding: 16px;
                            text-align: center;
                            border: 1px solid #f1f5f9;
                            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
                        }
                        
                        .ticket-status {
                            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
                            color: white;
                            border-radius: 20px;
                            padding: 8px 16px;
                            font-size: 12px;
                            font-weight: 700;
                            letter-spacing: 0.5px;
                            text-transform: uppercase;
                            display: inline-block;
                            margin-bottom: 20px;
                        }
                        
                        .warning-card {
                            background: linear-gradient(135deg, #fed7aa 0%, #fdba74 100%);
                            border: 1px solid #fdba74;
                            border-radius: 12px;
                            padding: 16px;
                        }
                        
                        .receipt-footer {
                            background: #1f2937;
                            color: white;
                            padding: 16px;
                            text-align: center;
                        }
                        
                        @media print {
                            body {
                                margin: 0;
                                padding: 0;
                            }
                            .ticket-receipt {
                                box-shadow: none;
                                border: 1px solid #e5e7eb;
                            }
                        }
                    </style>
                </head>
                <body>
                    ${ticketElement.outerHTML}
                    <script>
                        window.onload = function() {
                            window.print();
                            setTimeout(function() {
                                window.close();
                            }, 1000);
                        }
                    <\/script>
                </body>
                </html>
            `);
            
            printWindow.document.close();
        });

        // Close modal when clicking outside
        document.getElementById('ticket-modal').addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.add('hidden');
            }
        });
        
        // Auto focus on input
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('member-input').focus();
            initializeCamera();
        });
    </script>
</body>
</html>