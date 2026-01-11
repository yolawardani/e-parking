<?php
require_once '../../config.php';
session_start();

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php");
    exit();
}

// Ambil data user yang sedang login
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM pengguna WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    header("Location: ../../login.php");
    exit();
}

// Ambil member_id dari URL
$member_id = isset($_GET['member_id']) ? intval($_GET['member_id']) : 0;

// Validasi member
if ($member_id <= 0) {
    header("Location: scan.php?error=Member+tidak+valid");
    exit();
}

// Ambil data member
$stmt = $pdo->prepare("
    SELECT m.*, 
           (SELECT COUNT(*) FROM transaksi_parkir tp 
            WHERE tp.fid_member = m.id AND tp.waktu_keluar IS NULL) as transaksi_aktif,
           (SELECT COUNT(*) FROM tagihan_member tm 
            WHERE tm.id_member = m.id AND tm.status = 'belum_lunas' 
            AND tm.periode_tagihan = DATE_FORMAT(NOW(), '%Y-%m-01')) as tagihan_bulan_ini
    FROM members m 
    WHERE m.id = ?
");
$stmt->execute([$member_id]);
$member = $stmt->fetch();

if (!$member) {
    header("Location: scan.php?error=Member+tidak+ditemukan");
    exit();
}

// Validasi untuk tapout
$errors = [];

if ($member['status'] != 'active') {
    $errors[] = "Member tidak aktif";
}

if ($member['transaksi_aktif'] == 0) {
    $errors[] = "Member belum tap in. Tidak bisa melakukan tap out.";
}

if ($member['tagihan_bulan_ini'] > 0) {
    $errors[] = "Member memiliki tagihan yang belum lunas";
}

// Jika ada error, redirect kembali ke scan
if (!empty($errors)) {
    $error_message = implode('+', $errors);
    header("Location: scan.php?error=" . urlencode($error_message));
    exit();
}

// Ambil transaksi aktif untuk member ini
$stmt = $pdo->prepare("
    SELECT * FROM transaksi_parkir 
    WHERE fid_member = ? AND waktu_keluar IS NULL 
    ORDER BY waktu_masuk DESC 
    LIMIT 1
");
$stmt->execute([$member_id]);
$transaksi_aktif = $stmt->fetch();

if (!$transaksi_aktif) {
    header("Location: scan.php?error=Tidak+ada+transaksi+aktif+untuk+member+ini");
    exit();
}

// Proses tapout
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $plat_nomor = trim($_POST['plat_nomor']);
    $jenis_kendaraan = $_POST['jenis_kendaraan'];
    
    // Validasi input manual
    if (empty($plat_nomor)) {
        $error = "Plat nomor harus diisi";
    } elseif (empty($jenis_kendaraan)) {
        $error = "Jenis kendaraan harus dipilih";
    } else {
        try {
            $pdo->beginTransaction();
            
            // Update transaksi parkir - tapout
            $waktu_keluar = date('Y-m-d H:i:s');
            $stmt = $pdo->prepare("
                UPDATE transaksi_parkir 
                SET waktu_keluar = ?, 
                    plat_nomor = ?,
                    kategori_kendaraan = ?,
                    total_biaya = NULL, 
                    tunai_dibayar = NULL, 
                    kembalian = NULL 
                WHERE id = ? AND fid_member = ?
            ");
            $stmt->execute([
                $waktu_keluar, 
                $plat_nomor, 
                $jenis_kendaraan,
                $transaksi_aktif['id'], 
                $member_id
            ]);
            
            $pdo->commit();
            
            // Redirect ke halaman sukses
            header("Location: tapout_success.php?member_id=" . $member_id . "&transaksi_id=" . $transaksi_aktif['id']);
            exit();
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Terjadi kesalahan: " . $e->getMessage();
        }
    }
}

// FUNGSI untuk path gambar
function getImagePath($gambar) {
    if (empty($gambar)) return null;
    if (strpos($gambar, 'http') === 0) return $gambar;
    
    $possiblePaths = ['../' . $gambar, '../../' . $gambar, $gambar];
    foreach ($possiblePaths as $path) {
        if (file_exists($path)) return $path;
    }
    return '../../' . $gambar;
}

$user_image_path = getImagePath($user['gambar']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Tap Out Member - ParkOne</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body {
            font-family: 'Poppins', sans-serif;
        }
        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .gradient-text {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #5a6fd8 0%, #6a4190 100%);
        }
        .input-scan {
            transition: all 0.3s ease;
            border: 2px solid #e2e8f0;
        }
        .input-scan:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
    </style>
</head>
<body class="bg-gray-50 flex">
    
    <!-- Sidebar -->
    <div class="sidebar bg-white w-64 min-h-screen shadow-lg flex flex-col">
        <!-- Logo -->
        <div class="p-6 border-b border-gray-200">
            <div class="flex items-center">
                <div class="w-10 h-10 rounded-full gradient-bg flex items-center justify-center text-white font-bold mr-3">
                    P
                </div>
                <h1 class="text-xl font-bold gradient-text">ParkOne</h1>
            </div>
        </div>
        
        <!-- User Info -->
        <div class="p-4 border-b border-gray-200 flex items-center">
            <?php if (!empty($user_image_path)): ?>
                <img src="<?php echo htmlspecialchars($user_image_path); ?>" alt="Profile" class="w-12 h-12 rounded-full object-cover mr-3" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                <div class="w-12 h-12 rounded-full bg-gray-200 flex items-center justify-center mr-3" style="display: none;">
                    <i class="fas fa-user text-gray-500"></i>
                </div>
            <?php else: ?>
                <div class="w-12 h-12 rounded-full bg-gray-200 flex items-center justify-center mr-3">
                    <i class="fas fa-user text-gray-500"></i>
                </div>
            <?php endif; ?>
            <div>
                <h3 class="font-medium text-gray-800"><?php echo htmlspecialchars($user['username']); ?></h3>
                <p class="text-xs text-gray-500"><?php echo ucfirst($user['role']); ?></p>
            </div>
        </div>
        
        <!-- Navigation -->
        <div class="flex-1 py-4">
            <ul class="space-y-1">
                <li>
                    <a href="../dashboard.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-purple-50 hover:text-purple-600 transition-colors">
                        <i class="fas fa-tachometer-alt mr-3"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="../kelola-member/kelola-member.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-purple-50 hover:text-purple-600 transition-colors">
                        <i class="fas fa-users mr-3"></i>
                        <span>Kelola Member</span>
                    </a>
                </li>
                <li>
                    <a href="../kelola-nm.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-purple-50 hover:text-purple-600 transition-colors">
                        <i class="fas fa-user-clock mr-3"></i>
                        <span>Kelola Non-Member</span>
                    </a>
                </li>
                <li>
                    <a href="../laporan.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-purple-50 hover:text-purple-600 transition-colors">
                        <i class="fas fa-chart-bar mr-3"></i>
                        <span>Laporan</span>
                    </a>
                </li>
            </ul>
        </div>
        
        <!-- Logout -->
        <div class="p-4 border-t border-gray-200">
            <a href="../logout.php" class="flex items-center px-4 py-2 text-gray-700 hover:bg-red-50 hover:text-red-600 rounded-lg transition-colors">
                <i class="fas fa-sign-out-alt mr-3"></i>
                <span>Keluar</span>
            </a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content flex-1 flex flex-col">
        <!-- Header -->
        <header class="bg-white shadow-sm py-4 px-6 flex justify-between items-center">
            <div class="flex items-center">
                <button id="sidebarToggle" class="text-gray-500 hover:text-gray-700 mr-4 md:hidden">
                    <i class="fas fa-bars text-xl"></i>
                </button>
                <div>
                    <h2 class="text-xl font-bold text-gray-800">Konfirmasi Tap Out Member</h2>
                    <p class="text-sm text-gray-600">Input data kendaraan untuk tap out</p>
                </div>
            </div>
            
            <div class="flex items-center space-x-4">
                <!-- User Menu -->
                <div class="relative">
                    <button id="userMenuButton" class="flex items-center text-gray-700 hover:text-gray-900">
                        <?php if (!empty($user_image_path)): ?>
                            <img src="<?php echo htmlspecialchars($user_image_path); ?>" alt="Profile" class="w-8 h-8 rounded-full object-cover mr-2" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                            <div class="w-8 h-8 rounded-full bg-gray-200 flex items-center justify-center mr-2" style="display: none;">
                                <i class="fas fa-user text-gray-500"></i>
                            </div>
                        <?php else: ?>
                            <div class="w-8 h-8 rounded-full bg-gray-200 flex items-center justify-center mr-2">
                                <i class="fas fa-user text-gray-500"></i>
                            </div>
                        <?php endif; ?>
                        <span class="hidden md:inline"><?php echo htmlspecialchars($user['username']); ?></span>
                        <i class="fas fa-chevron-down ml-1 text-xs"></i>
                    </button>
                    
                    <!-- Dropdown Menu -->
                    <div id="userMenu" class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg py-2 z-10 hidden">
                        <a href="../profile.php" class="block px-4 py-2 text-gray-700 hover:bg-gray-100 transition-colors">
                            <i class="fas fa-user mr-2"></i> Profil Saya
                        </a>
                        <div class="border-t border-gray-200 my-1"></div>
                        <a href="../logout.php" class="block px-4 py-2 text-gray-700 hover:bg-red-50 hover:text-red-600 transition-colors">
                            <i class="fas fa-sign-out-alt mr-2"></i> Keluar
                        </a>
                    </div>
                </div>
            </div>
        </header>

        <!-- Content -->
        <div class="flex-1 p-6 overflow-y-auto">
            <?php if (isset($error)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-6 flex items-center">
                    <i class="fas fa-exclamation-triangle mr-3"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <div class="max-w-2xl mx-auto">
                <div class="bg-white rounded-2xl shadow-lg p-6">
                    <div class="text-center mb-6">
                        <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-car text-blue-600 text-2xl"></i>
                        </div>
                        <h3 class="text-xl font-bold text-gray-800">Input Data Kendaraan</h3>
                        <p class="text-gray-600 mt-2">Masukkan data kendaraan member untuk tap out</p>
                    </div>

                    <!-- Info Member -->
                    <div class="bg-blue-50 rounded-lg p-4 mb-6">
                        <h4 class="font-medium text-blue-800 mb-2">Informasi Member:</h4>
                        <div class="grid grid-cols-2 gap-2 text-sm">
                            <div>
                                <span class="text-blue-600">ID Member:</span>
                                <span class="font-medium"><?php echo htmlspecialchars($member['id_kartu_anggota']); ?></span>
                            </div>
                            <div>
                                <span class="text-blue-600">Nama:</span>
                                <span class="font-medium"><?php echo htmlspecialchars($member['nama']); ?></span>
                            </div>
                            <div>
                                <span class="text-blue-600">Waktu Masuk:</span>
                                <span class="font-medium"><?php echo date('d/m/Y H:i', strtotime($transaksi_aktif['waktu_masuk'])); ?></span>
                            </div>
                            <div>
                                <span class="text-blue-600">Status:</span>
                                <span class="font-medium text-green-600">Active</span>
                            </div>
                        </div>
                    </div>

                    <form method="POST" action="tapout_member.php?member_id=<?php echo $member_id; ?>" class="space-y-6">
                        <!-- ID Kartu Anggota (readonly) -->
                        <div>
                            <label for="id_kartu_anggota" class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-id-card mr-2 text-blue-500"></i>ID Kartu Anggota
                            </label>
                            <input type="text" id="id_kartu_anggota" value="<?php echo htmlspecialchars($member['id_kartu_anggota']); ?>" 
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg bg-gray-100 text-gray-600" readonly>
                            <p class="text-xs text-gray-500 mt-1">ID member tidak dapat diubah</p>
                        </div>
                        
                        <!-- Plat Nomor (input manual) -->
                        <div>
                            <label for="plat_nomor" class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-car mr-2 text-green-500"></i>Plat Nomor Kendaraan *
                            </label>
                            <input type="text" name="plat_nomor" id="plat_nomor" 
                                   value="<?php echo isset($_POST['plat_nomor']) ? htmlspecialchars($_POST['plat_nomor']) : ''; ?>" 
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg input-scan focus:outline-none" 
                                   placeholder="Contoh: B 1234 ABC" 
                                   required
                                   autocomplete="off">
                            <p class="text-xs text-gray-500 mt-1">Masukkan plat nomor kendaraan yang akan keluar</p>
                        </div>
                        
                        <!-- Jenis Kendaraan (input manual) -->
                        <div>
                            <label for="jenis_kendaraan" class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-motorcycle mr-2 text-orange-500"></i>Jenis Kendaraan *
                            </label>
                            <select name="jenis_kendaraan" id="jenis_kendaraan" class="w-full px-4 py-3 border border-gray-300 rounded-lg input-scan focus:outline-none" required>
                                <option value="">Pilih Jenis Kendaraan</option>
                                <option value="motor" <?php echo (isset($_POST['jenis_kendaraan']) && $_POST['jenis_kendaraan'] == 'motor') ? 'selected' : ''; ?>>Motor</option>
                                <option value="mobil" <?php echo (isset($_POST['jenis_kendaraan']) && $_POST['jenis_kendaraan'] == 'mobil') ? 'selected' : ''; ?>>Mobil</option>
                            </select>
                            <p class="text-xs text-gray-500 mt-1">Pilih jenis kendaraan yang akan keluar</p>
                        </div>
                        
                        <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                            <div class="flex items-start">
                                <i class="fas fa-exclamation-triangle text-yellow-500 mt-1 mr-3"></i>
                                <div>
                                    <h4 class="font-medium text-yellow-800">Perhatian</h4>
                                    <p class="text-sm text-yellow-700 mt-1">
                                        Pastikan data plat nomor dan jenis kendaraan sudah sesuai sebelum konfirmasi tap out.
                                        Data akan disimpan ke transaksi parkir.
                                    </p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="flex space-x-4">
                            <button type="submit" class="flex-1 bg-green-600 hover:bg-green-700 text-white px-6 py-3 rounded-lg font-medium transition-all hover:shadow-lg flex items-center justify-center">
                                <i class="fas fa-check-circle mr-2"></i> Konfirmasi Tap Out
                            </button>
                            <a href="scan.php" class="flex-1 bg-gray-500 hover:bg-gray-600 text-white px-6 py-3 rounded-lg font-medium transition-all hover:shadow-lg flex items-center justify-center">
                                <i class="fas fa-arrow-left mr-2"></i> Kembali
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Toggle sidebar on mobile
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            const sidebar = document.querySelector('.sidebar');
            sidebar.classList.toggle('hidden');
            sidebar.classList.toggle('md:flex');
        });

        // Toggle user menu
        document.getElementById('userMenuButton').addEventListener('click', function() {
            const userMenu = document.getElementById('userMenu');
            userMenu.classList.toggle('hidden');
        });

        // Close user menu when clicking outside
        document.addEventListener('click', function(event) {
            const userMenuButton = document.getElementById('userMenuButton');
            const userMenu = document.getElementById('userMenu');
            
            if (!userMenuButton.contains(event.target) && !userMenu.contains(event.target)) {
                userMenu.classList.add('hidden');
            }
        });

        // Auto-focus on plat nomor field
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('plat_nomor').focus();
        });

        // Format plat nomor input (uppercase)
        document.getElementById('plat_nomor').addEventListener('input', function() {
            this.value = this.value.toUpperCase();
        });
    </script>
</body>
</html>