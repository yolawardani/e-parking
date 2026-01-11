<?php
session_start();
require_once '../../config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit;
}

// Get user data
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM pengguna WHERE id = ?");
$stmt->execute([$user_id]);
$user_data = $stmt->fetch();

if (!$user_data) {
    header('Location: ../../login.php');
    exit;
}

// Get token from URL
$token = $_GET['token'] ?? '';

if (empty($token)) {
    header('Location: kelola-nm.php');
    exit;
}

// Get transaction data
$stmt = $pdo->prepare("
    SELECT * FROM transaksi_parkir 
    WHERE token_parkir = ? 
    ORDER BY id DESC 
    LIMIT 1
");
$stmt->execute([$token]);
$transaction = $stmt->fetch();

if (!$transaction) {
    header('Location: kelola-nm.php');
    exit;
}

// Calculate parking fee with new pricing structure
$total_biaya = 0;
$durasi_jam = 0;
$durasi_menit = 0;

if ($transaction['waktu_masuk'] && $transaction['waktu_keluar']) {
    $waktu_masuk = new DateTime($transaction['waktu_masuk']);
    $waktu_keluar = new DateTime($transaction['waktu_keluar']);
    $diff = $waktu_keluar->diff($waktu_masuk);
    
    // Calculate total minutes
    $total_menit = $diff->h * 60 + $diff->i + ($diff->days * 24 * 60);
    
    // Calculate hours (rounded up)
    $durasi_jam = ceil($total_menit / 60);
    $durasi_menit = $total_menit % 60;
    
    // New pricing: 3000 for first hour, 2000 for each additional hour
    if ($durasi_jam <= 1) {
        $total_biaya = 3000;
    } else {
        $total_biaya = 3000 + (($durasi_jam - 1) * 2000);
    }
}

// Handle payment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'process_payment') {
    $tunai_dibayar = floatval($_POST['tunai_dibayar']);
    $kembalian = $tunai_dibayar - $total_biaya;
    
    // Get plat nomor from form
    $plat_nomor = $_POST['plat_nomor'] ?? '';
    
    if ($tunai_dibayar < $total_biaya) {
        $error = 'Jumlah pembayaran kurang';
    } else if (empty($plat_nomor)) {
        $error = 'Plat nomor harus diisi untuk non-member';
    } else {
        try {
            // Update transaction with payment info and plat nomor
            $stmt = $pdo->prepare("
                UPDATE transaksi_parkir 
                SET total_biaya = ?, tunai_dibayar = ?, kembalian = ?, diproses_oleh_id_petugas = ?, plat_nomor = ?
                WHERE token_parkir = ?
            ");
            $stmt->execute([$total_biaya, $tunai_dibayar, $kembalian, $user_id, $plat_nomor, $token]);
            
            // Redirect to invoice page after successful payment
            header('Location: invoice.php?token=' . $token);
            exit;
            
        } catch (Exception $e) {
            $error = 'Error processing payment: ' . $e->getMessage();
        }
    }
}

// Build correct image path for profile
$profile_image = '';
if (!empty($user_data['gambar'])) {
    $clean_path = ltrim($user_data['gambar'], '/\\');
    $profile_image = '../../' . $clean_path;
    if (!file_exists($profile_image)) {
        $profile_image = '';
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran Parkir - ParkOne</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body {
            font-family: 'Poppins', sans-serif;
        }
        .gradient-bg {
            background: linear-gradient(135deg, #8B5FBF 0%, #6D28D9 50%, #4C1D95 100%);
        }
        .gradient-bg-light {
            background: linear-gradient(135deg, #C4B5FD 0%, #8B5FBF 100%);
        }
        .gradient-bg-reverse {
            background: linear-gradient(135deg, #4C1D95 0%, #6D28D9 50%, #8B5FBF 100%);
        }
        .gradient-text {
            background: linear-gradient(135deg, #8B5FBF 0%, #6D28D9 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .card-shadow {
            box-shadow: 0 10px 25px -5px rgba(139, 95, 191, 0.2), 0 10px 10px -5px rgba(139, 95, 191, 0.1);
        }
        .transition-all {
            transition: all 0.3s ease;
        }
        .hover-lift:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(139, 95, 191, 0.3), 0 10px 10px -5px rgba(139, 95, 191, 0.2);
        }
        .glow-effect {
            box-shadow: 0 0 15px rgba(139, 95, 191, 0.4);
        }
        .plat-input {
            text-transform: uppercase;
        }
    </style>
</head>
<body class="bg-gradient-to-br from-purple-50 to-violet-100">
    <!-- Header -->
    <header class="gradient-bg text-white shadow-lg">
        <div class="container mx-auto px-4 py-4">
            <div class="flex justify-between items-center">
                <div class="flex items-center">
                    <div class="w-10 h-10 rounded-full bg-white/20 flex items-center justify-center text-white font-bold mr-3">
                        <i class="fas fa-parking"></i>
                    </div>
                    <h1 class="text-xl font-bold">ParkOne - Pembayaran Non-Member</h1>
                </div>
                <div class="flex items-center space-x-4">
                    <div class="text-right">
                        <p class="font-medium"><?php echo htmlspecialchars($user_data['username']); ?></p>
                        <p class="text-sm opacity-80"><?php echo htmlspecialchars(ucfirst($user_data['role'])); ?></p>
                    </div>
                    <div class="w-10 h-10 rounded-full bg-white/20 flex items-center justify-center overflow-hidden">
                        <?php if (!empty($profile_image)): ?>
                            <img src="<?php echo htmlspecialchars($profile_image); ?>" alt="Profile" class="w-10 h-10 rounded-full object-cover">
                        <?php else: ?>
                            <i class="fas fa-user text-white"></i>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <div class="container mx-auto px-4 py-8">
        <div class="max-w-2xl mx-auto">
            <!-- Back Button -->
            <div class="mb-6">
                <a href="kelola-nm.php" class="inline-flex items-center text-purple-700 hover:text-purple-900 transition-all font-medium">
                    <i class="fas fa-arrow-left mr-2"></i> Kembali ke Scanner
                </a>
            </div>

            <!-- Payment Card -->
            <div class="bg-white rounded-2xl card-shadow overflow-hidden transition-all hover-lift">
                <!-- Header -->
                <div class="gradient-bg text-white p-6 text-center relative overflow-hidden">
                    <div class="absolute top-0 left-0 w-full h-full opacity-10">
                        <div class="absolute top-4 left-10 text-6xl"><i class="fas fa-car"></i></div>
                        <div class="absolute bottom-4 right-10 text-6xl"><i class="fas fa-receipt"></i></div>
                    </div>
                    <div class="w-16 h-16 bg-white/20 rounded-full flex items-center justify-center mx-auto mb-4 relative z-10">
                        <i class="fas fa-credit-card text-2xl"></i>
                    </div>
                    <h2 class="text-2xl font-bold mb-2 relative z-10">Pembayaran Parkir Non-Member</h2>
                    <p class="opacity-90 relative z-10">Token: <strong class="bg-white/20 px-2 py-1 rounded"><?php echo htmlspecialchars($token); ?></strong></p>
                </div>

                <!-- Transaction Details -->
                <div class="p-6 border-b border-purple-100">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                        <div class="w-8 h-8 rounded-full bg-purple-100 flex items-center justify-center mr-2">
                            <i class="fas fa-receipt text-purple-600"></i>
                        </div>
                        Detail Transaksi
                    </h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div class="bg-purple-50 p-4 rounded-lg border border-purple-100">
                            <p class="text-sm text-purple-700 mb-1 flex items-center">
                                <i class="fas fa-sign-in-alt mr-2"></i> Waktu Masuk
                            </p>
                            <p class="font-medium text-gray-800"><?php echo $transaction['waktu_masuk'] ? date('H:i, d M Y', strtotime($transaction['waktu_masuk'])) : 'Belum Tap In'; ?></p>
                        </div>
                        <div class="bg-purple-50 p-4 rounded-lg border border-purple-100">
                            <p class="text-sm text-purple-700 mb-1 flex items-center">
                                <i class="fas fa-sign-out-alt mr-2"></i> Waktu Keluar
                            </p>
                            <p class="font-medium text-gray-800"><?php echo $transaction['waktu_keluar'] ? date('H:i, d M Y', strtotime($transaction['waktu_keluar'])) : 'Belum Tap Out'; ?></p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="bg-purple-50 p-4 rounded-lg border border-purple-100">
                            <p class="text-sm text-purple-700 mb-1 flex items-center">
                                <i class="fas fa-car mr-2"></i> Jenis Kendaraan
                            </p>
                            <p class="font-medium text-gray-800"><?php echo htmlspecialchars(ucfirst($transaction['kategori_kendaraan'])); ?></p>
                        </div>
                        <div class="bg-purple-50 p-4 rounded-lg border border-purple-100">
                            <p class="text-sm text-purple-700 mb-1 flex items-center">
                                <i class="fas fa-tag mr-2"></i> Sistem Tarif
                            </p>
                            <p class="font-medium text-gray-800">Rp 3.000 (1 jam pertama)<br>+ Rp 2.000/jam (berikutnya)</p>
                        </div>
                    </div>
                </div>

                <!-- Payment Calculation -->
                <div class="p-6 border-b border-purple-100">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                        <div class="w-8 h-8 rounded-full bg-purple-100 flex items-center justify-center mr-2">
                            <i class="fas fa-calculator text-purple-600"></i>
                        </div>
                        Perhitungan Biaya
                    </h3>
                    
                    <?php if ($transaction['waktu_masuk'] && $transaction['waktu_keluar']): ?>
                        <div class="space-y-3">
                            <div class="flex justify-between items-center bg-gradient-to-r from-purple-50 to-violet-50 p-4 rounded-lg border border-purple-200">
                                <span class="text-purple-700 font-medium flex items-center">
                                    <i class="fas fa-clock mr-2"></i> Durasi Parkir:
                                </span>
                                <span class="font-bold text-purple-800 text-lg"><?php echo $durasi_jam; ?> jam <?php echo $durasi_menit > 0 ? $durasi_menit . ' menit' : ''; ?></span>
                            </div>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <div class="bg-gradient-to-r from-violet-50 to-purple-50 p-4 rounded-lg border border-violet-200">
                                    <div class="flex justify-between items-center">
                                        <span class="text-violet-700">1 jam pertama:</span>
                                        <span class="font-bold text-violet-800">Rp 3.000</span>
                                    </div>
                                </div>
                                
                                <?php if ($durasi_jam > 1): ?>
                                <div class="bg-gradient-to-r from-purple-50 to-violet-50 p-4 rounded-lg border border-purple-200">
                                    <div class="flex justify-between items-center">
                                        <span class="text-purple-700"><?php echo $durasi_jam - 1; ?> jam berikutnya:</span>
                                        <span class="font-bold text-purple-800">Rp <?php echo number_format(($durasi_jam - 1) * 2000, 0, ',', '.'); ?></span>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="border-t border-purple-200 pt-3 mt-2">
                                <div class="flex justify-between text-lg font-bold bg-gradient-to-r from-purple-100 to-violet-100 p-4 rounded-lg border border-purple-300 glow-effect">
                                    <span class="text-purple-900 flex items-center">
                                        <i class="fas fa-file-invoice-dollar mr-2"></i> Total Biaya:
                                    </span>
                                    <span class="text-purple-700 text-xl">Rp <?php echo number_format($total_biaya, 0, ',', '.'); ?></span>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded flex items-center">
                            <i class="fas fa-exclamation-circle mr-2"></i> Data waktu tidak lengkap untuk perhitungan biaya.
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Payment Form -->
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                        <div class="w-8 h-8 rounded-full bg-purple-100 flex items-center justify-center mr-2">
                            <i class="fas fa-money-bill-wave text-purple-600"></i>
                        </div>
                        Form Pembayaran Non-Member
                    </h3>
                    
                    <?php if (isset($error)): ?>
                        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4 flex items-center">
                            <i class="fas fa-exclamation-triangle mr-2"></i>
                            <?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!isset($success)): ?>
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="process_payment">
                            
                            <!-- Plat Nomor Input -->
                            <div class="mb-6">
                                <label for="plat_nomor" class="block text-sm font-medium text-purple-700 mb-2 flex items-center">
                                    <i class="fas fa-car-side mr-2"></i> Plat Nomor Kendaraan
                                </label>
                                <div class="relative">
                                    <input type="text" 
                                           id="plat_nomor" 
                                           name="plat_nomor" 
                                           required 
                                           maxlength="15"
                                           class="w-full px-4 py-3 border border-purple-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent text-lg font-medium transition-all plat-input"
                                           placeholder="Contoh: B 1234 ABC"
                                           value="<?php echo isset($_POST['plat_nomor']) ? htmlspecialchars($_POST['plat_nomor']) : ''; ?>">
                                    <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                                        <i class="fas fa-keyboard text-purple-400"></i>
                                    </div>
                                </div>
                                <p class="text-sm text-purple-600 mt-1">Masukkan plat nomor kendaraan non-member</p>
                            </div>
                            
                            <!-- Total Biaya -->
                            <div class="mb-6 p-4 bg-gradient-to-r from-purple-50 to-violet-50 rounded-lg border border-purple-200 glow-effect">
                                <label class="block text-sm font-medium text-purple-700 mb-2 flex items-center">
                                    <i class="fas fa-tag mr-2"></i> Total yang harus dibayar:
                                </label>
                                <div class="text-3xl font-bold text-purple-700 flex items-center justify-center">
                                    <i class="fas fa-tag mr-2"></i> Rp <?php echo number_format($total_biaya, 0, ',', '.'); ?>
                                </div>
                            </div>

                            <!-- Jumlah Tunai Dibayar -->
                            <div class="mb-4">
                                <label for="tunai_dibayar" class="block text-sm font-medium text-purple-700 mb-2 flex items-center">
                                    <i class="fas fa-money-bill mr-2"></i> Jumlah Tunai Dibayar
                                </label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <span class="text-purple-500 font-medium">Rp</span>
                                    </div>
                                    <input type="number" 
                                           id="tunai_dibayar" 
                                           name="tunai_dibayar" 
                                           required 
                                           min="<?php echo $total_biaya; ?>"
                                           class="w-full pl-12 px-4 py-3 border border-purple-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent text-lg font-medium transition-all"
                                           placeholder="Masukkan jumlah pembayaran"
                                           value="<?php echo isset($_POST['tunai_dibayar']) ? htmlspecialchars($_POST['tunai_dibayar']) : ''; ?>">
                                </div>
                                <p class="text-sm text-purple-600 mt-1">Minimum: Rp <?php echo number_format($total_biaya, 0, ',', '.'); ?></p>
                            </div>

                            <!-- Kembalian Display - More Prominent -->
                            <div id="kembalian-display" class="mb-6 p-5 bg-gradient-to-r from-violet-100 to-purple-100 rounded-lg border-2 border-violet-300 transition-all transform scale-95 opacity-0 glow-effect">
                                <div class="flex justify-between items-center">
                                    <div>
                                        <p class="text-sm text-violet-700 mb-1 flex items-center">
                                            <i class="fas fa-coins mr-2"></i> Kembalian:
                                        </p>
                                        <p class="text-2xl font-bold text-violet-800 flex items-center" id="kembalian-amount">
                                            <i class="fas fa-coins mr-2"></i> Rp 0
                                        </p>
                                    </div>
                                    <div class="text-4xl text-violet-500">
                                        <i class="fas fa-hand-holding-usd"></i>
                                    </div>
                                </div>
                            </div>

                            <button type="submit" 
                                    class="w-full bg-gradient-to-r from-purple-600 to-violet-700 text-white py-4 rounded-lg font-semibold text-lg hover:from-purple-700 hover:to-violet-800 transition-all shadow-lg glow-effect flex items-center justify-center">
                                <i class="fas fa-credit-card mr-2"></i> Proses Pembayaran Non-Member
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Info Box -->
            <div class="mt-6 bg-gradient-to-r from-purple-50 to-violet-50 border border-purple-200 rounded-xl p-4 transition-all hover-lift">
                <div class="flex items-start">
                    <div class="bg-purple-500 text-white p-2 rounded-lg mr-3">
                        <i class="fas fa-info-circle text-lg"></i>
                    </div>
                    <div>
                        <h4 class="font-semibold text-purple-800 mb-1">Informasi Pembayaran Non-Member</h4>
                        <p class="text-sm text-purple-700">
                            Untuk kendaraan non-member, pastikan plat nomor diisi dengan benar. 
                            Sistem akan menghitung kembalian secara otomatis. Setelah pembayaran berhasil, 
                            Anda akan diarahkan ke halaman invoice.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Calculate change in real-time
        document.getElementById('tunai_dibayar').addEventListener('input', function() {
            const totalBiaya = <?php echo $total_biaya; ?>;
            const tunaiDibayar = parseFloat(this.value) || 0;
            const kembalian = tunaiDibayar - totalBiaya;
            
            const kembalianDisplay = document.getElementById('kembalian-display');
            const kembalianAmount = document.getElementById('kembalian-amount');
            
            if (tunaiDibayar >= totalBiaya) {
                kembalianAmount.innerHTML = '<i class="fas fa-coins mr-2"></i> Rp ' + kembalian.toLocaleString('id-ID');
                kembalianDisplay.classList.remove('opacity-0', 'scale-95');
                kembalianDisplay.classList.add('opacity-100', 'scale-100');
            } else {
                kembalianDisplay.classList.remove('opacity-100', 'scale-100');
                kembalianDisplay.classList.add('opacity-0', 'scale-95');
            }
        });

        // Auto focus on plat nomor input
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('plat_nomor').focus();
            
            // Auto uppercase for plat nomor
            const platInput = document.getElementById('plat_nomor');
            platInput.addEventListener('input', function() {
                this.value = this.value.toUpperCase();
            });
        });
    </script>
</body>
</html>