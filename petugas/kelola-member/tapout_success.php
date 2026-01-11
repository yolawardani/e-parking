<?php
require_once '../../config.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php");
    exit();
}

$member_id = isset($_GET['member_id']) ? intval($_GET['member_id']) : 0;
$transaksi_id = isset($_GET['transaksi_id']) ? intval($_GET['transaksi_id']) : 0;

if ($member_id <= 0) {
    header("Location: scan.php");
    exit();
}

// Ambil data member dan transaksi
$stmt = $pdo->prepare("SELECT * FROM members WHERE id = ?");
$stmt->execute([$member_id]);
$member = $stmt->fetch();

$stmt = $pdo->prepare("SELECT * FROM transaksi_parkir WHERE id = ?");
$stmt->execute([$transaksi_id]);
$transaksi = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tap Out Berhasil - ParkOne</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <div class="min-h-screen flex items-center justify-center p-4">
        <div class="max-w-md w-full text-center">
            <!-- Success Icon -->
            <div class="w-20 h-20 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-6">
                <i class="fas fa-check text-green-600 text-3xl"></i>
            </div>
            
            <!-- Success Message -->
            <h1 class="text-2xl font-bold text-gray-800 mb-2">Tap Out Berhasil!</h1>
            <p class="text-gray-600 mb-6">Member berhasil melakukan tap out</p>
            
            <!-- Member Info -->
            <div class="bg-white rounded-2xl shadow-lg p-6 mb-6 text-left">
                <div class="space-y-3">
                    <div class="flex justify-between">
                        <span class="text-gray-600">ID Member:</span>
                        <span class="font-medium"><?php echo htmlspecialchars($member['id_kartu_anggota']); ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Nama:</span>
                        <span class="font-medium"><?php echo htmlspecialchars($member['nama']); ?></span>
                    </div>
                    <!-- Di bagian Member Info -->
<div class="flex justify-between">
    <span class="text-gray-600">Plat Nomor:</span>
    <span class="font-medium"><?php echo htmlspecialchars($transaksi['plat_nomor']); ?></span>
</div>
<div class="flex justify-between">
    <span class="text-gray-600">Jenis Kendaraan:</span>
    <span class="font-medium"><?php echo ucfirst($transaksi['kategori_kendaraan']); ?></span>
</div>
                    <!-- Di bagian Member Info, perbaiki waktu keluar -->
<div class="flex justify-between">
    <span class="text-gray-600">Waktu Keluar:</span>
    <span class="font-medium"><?php echo date('d/m/Y H:i', strtotime($transaksi['waktu_keluar'])); ?></span>
</div>
                    <div class="flex justify-between border-t pt-3">
                        <span class="text-gray-600">Biaya:</span>
                        <span class="font-bold text-green-600">GRATIS</span>
                    </div>
                </div>
            </div>
            
            <!-- Actions -->
            <div class="space-y-3">
                <a href="scan.php" class="block w-full bg-blue-600 hover:bg-blue-700 text-white py-3 px-4 rounded-lg transition-colors font-medium">
                    <i class="fas fa-qrcode mr-2"></i>Scan Member Lain
                </a>
                <a href="../kelola-member/kelola-member.php" class="block w-full bg-gray-500 hover:bg-gray-600 text-white py-3 px-4 rounded-lg transition-colors font-medium">
                    <i class="fas fa-users mr-2"></i>Kelola Member
                </a>
            </div>
            
            <!-- Auto Redirect -->
            <p class="text-sm text-gray-500 mt-6">
                Akan redirect otomatis dalam <span id="countdown">10</span> detik
            </p>
        </div>
    </div>

    <script>
        // Auto redirect countdown
        let countdown = 10;
        const countdownElement = document.getElementById('countdown');
        
        const timer = setInterval(function() {
            countdown--;
            countdownElement.textContent = countdown;
            
            if (countdown <= 0) {
                clearInterval(timer);
                window.location.href = 'scan.php';
            }
        }, 1000);
    </script>
</body>
</html>