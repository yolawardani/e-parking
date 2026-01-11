<?php
session_start();
require_once '../config.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

// Ambil data user dari database
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM pengguna WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    session_destroy();
    header('Location: ../login.php');
    exit();
}

// PERBAIKAN: Fungsi untuk mendapatkan path gambar yang benar
function getImagePath($gambar) {
    if (empty($gambar)) {
        return null;
    }
    
    // Jika gambar sudah berupa path lengkap (dimulai dengan http)
    if (strpos($gambar, 'http') === 0) {
        return $gambar;
    }
    
    // Jika gambar adalah path relatif
    // Cek apakah file exists di lokasi yang berbeda
    $possiblePaths = [
        '../' . $gambar,
        '../../' . $gambar,
        $gambar
    ];
    
    foreach ($possiblePaths as $path) {
        if (file_exists($path)) {
            return $path;
        }
    }
    
    // Jika tidak ditemukan, return path asli
    return '../' . $gambar;
}

// Tampilkan flash message jika ada
if (isset($_SESSION['flash_message'])) {
    $flash_message = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
}

// PERBAIKAN: Ambil data statistik dari database dengan query yang benar
try {
    // Jumlah member aktif
    $stmt_member = $pdo->prepare("SELECT COUNT(*) FROM members WHERE status = 'active'");
    $stmt_member->execute();
    $total_member_aktif = $stmt_member->fetchColumn();

    // Transaksi hari ini (baik member maupun non-member)
    $stmt_transaksi = $pdo->prepare("SELECT COUNT(*) FROM transaksi_parkir WHERE DATE(waktu_masuk) = CURDATE()");
    $stmt_transaksi->execute();
    $total_transaksi_hari_ini = $stmt_transaksi->fetchColumn();

    // PERBAIKAN: Pendapatan hari ini (hanya dari non-member yang sudah keluar)
    $stmt_pendapatan = $pdo->prepare("
        SELECT COALESCE(SUM(total_biaya), 0) 
        FROM transaksi_parkir 
        WHERE DATE(waktu_masuk) = CURDATE() 
        AND waktu_keluar IS NOT NULL 
        AND is_member = 0
    ");
    $stmt_pendapatan->execute();
    $pendapatan_hari_ini = $stmt_pendapatan->fetchColumn();

    // PERBAIKAN: Aktivitas terkini dengan JOIN yang benar
    $stmt_aktivitas = $pdo->prepare("
        SELECT 
            tp.token_parkir,
            tp.plat_nomor,
            tp.kategori_kendaraan,
            tp.waktu_masuk,
            tp.waktu_keluar,
            tp.total_biaya,
            tp.is_member,
            m.nama as nama_member,
            CASE 
                WHEN tp.waktu_keluar IS NULL THEN 'Masuk'
                ELSE 'Keluar'
            END as status_parkir
        FROM transaksi_parkir tp
        LEFT JOIN members m ON tp.fid_member = m.id
        ORDER BY tp.waktu_masuk DESC 
        LIMIT 5
    ");
    $stmt_aktivitas->execute();
    $aktivitas_terkini = $stmt_aktivitas->fetchAll();

} catch (PDOException $e) {
    // Handle error, set default values
    $total_member_aktif = 0;
    $total_transaksi_hari_ini = 0;
    $pendapatan_hari_ini = 0;
    $aktivitas_terkini = [];
    error_log("Error fetching dashboard stats: " . $e->getMessage());
}

// Format fungsi utilitas
function formatWaktu($datetime) {
    return date('H:i', strtotime($datetime));
}

function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

// PERBAIKAN: Dapatkan path gambar user yang benar
$user_image_path = getImagePath($user['gambar']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Petugas - ParkOne</title>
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
        .btn-secondary {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }
        .btn-secondary:hover {
            background: linear-gradient(135deg, #ee7ef7 0%, #f34158 100%);
        }
        .sidebar {
            transition: all 0.3s ease;
        }
        .main-content {
            transition: all 0.3s ease;
        }
        .card-hover {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        .active-section {
            background-color: rgba(102, 126, 234, 0.1);
            border-left: 4px solid #667eea;
        }
        .notification-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background-color: #f5576c;
            position: absolute;
            top: 12px;
            right: 12px;
        }
    </style>
</head>
<body class="bg-gray-50 flex">
    <!-- Flash Message -->
    <?php if (isset($flash_message)): ?>
    <div id="flashMessage" class="fixed top-4 right-4 <?php echo $flash_message['type'] == 'success' ? 'bg-green-500' : 'bg-red-500'; ?> text-white px-6 py-4 rounded-lg shadow-lg z-50 flex items-center">
        <i class="fas <?php echo $flash_message['type'] == 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?> mr-3 text-xl"></i>
        <span class="font-medium"><?php echo htmlspecialchars($flash_message['message']); ?></span>
        <button onclick="hideFlashMessage()" class="ml-4 text-white hover:text-gray-200">
            <i class="fas fa-times"></i>
        </button>
    </div>
    <?php endif; ?>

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
                <!-- PERBAIKAN: Gunakan path yang sudah dikoreksi -->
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
                <p class="text-xs text-gray-400"><?php echo htmlspecialchars($user['email']); ?></p>
            </div>
        </div>
        
        <!-- Navigation -->
        <div class="flex-1 py-4">
            <ul class="space-y-1">
                <li>
                    <a href="dashboard.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-purple-50 hover:text-purple-600 transition-colors active-section">
                        <i class="fas fa-tachometer-alt mr-3 text-purple-600"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="kelola-member/kelola-member.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-purple-50 hover:text-purple-600 transition-colors">
                        <i class="fas fa-users mr-3"></i>
                        <span>Kelola Member</span>
                    </a>
                </li>
                <li>
                    <a href="kelola-nm/kelola-nm.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-purple-50 hover:text-purple-600 transition-colors">
                        <i class="fas fa-user-clock mr-3"></i>
                        <span>Kelola Non-Member</span>
                    </a>
                </li>
                
                <li>
                    <a href="laporan/laporan.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-purple-50 hover:text-purple-600 transition-colors">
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
                <h2 class="text-xl font-bold text-gray-800">Dashboard</h2>
            </div>
            
            <div class="flex items-center space-x-4">
                <div class="hidden md:flex items-center bg-purple-50 px-3 py-1 rounded-full">
                    <div class="w-2 h-2 rounded-full bg-purple-500 mr-2"></div>
                    <span class="text-purple-700 text-sm font-medium"><?php echo ucfirst($user['role']); ?></span>
                </div>
                
                <!-- User Menu -->
                <div class="relative">
                    <button id="userMenuButton" class="flex items-center text-gray-700 hover:text-gray-900">
                        <?php if (!empty($user_image_path)): ?>
                            <!-- PERBAIKAN: Gunakan path yang sudah dikoreksi -->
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
                        <a href="profil.php" class="block px-4 py-2 text-gray-700 hover:bg-gray-100 transition-colors">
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

        <!-- Dashboard Content -->
        <div class="flex-1 p-6 overflow-y-auto">
            <!-- Welcome Card -->
            <div class="gradient-bg text-white rounded-2xl p-6 mb-6 shadow-lg">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center">
                    <div>
                        <h2 class="text-2xl font-bold mb-2">Selamat Datang, <?php echo htmlspecialchars($user['username']); ?>!</h2>
                        <p class="opacity-90">Anda login sebagai <?php echo ucfirst($user['role']); ?>. Silakan pilih akses yang ingin Anda kelola.</p>
                    </div>
                    <div class="mt-4 md:mt-0 text-right">
                        <p class="text-sm opacity-90"><?php echo date('l, d F Y'); ?></p>
                        <p class="text-lg font-semibold" id="currentTime"><?php echo date('H:i:s'); ?></p>
                    </div>
                </div>
            </div>

            <!-- Stats Overview -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <div class="bg-white rounded-xl shadow-md p-6 card-hover">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-gray-500 text-sm">Member Aktif</p>
                            <h3 class="text-2xl font-bold text-gray-800 mt-1"><?php echo $total_member_aktif; ?></h3>
                            <p class="text-green-500 text-sm mt-1">
                                <i class="fas fa-users mr-1"></i> Total member terdaftar
                            </p>
                        </div>
                        <div class="w-12 h-12 rounded-full bg-purple-100 flex items-center justify-center">
                            <i class="fas fa-users text-purple-600"></i>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-xl shadow-md p-6 card-hover">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-gray-500 text-sm">Transaksi Hari Ini</p>
                            <h3 class="text-2xl font-bold text-gray-800 mt-1"><?php echo $total_transaksi_hari_ini; ?></h3>
                            <p class="text-green-500 text-sm mt-1">
                                <i class="fas fa-car mr-1"></i> Kendaraan masuk hari ini
                            </p>
                        </div>
                        <div class="w-12 h-12 rounded-full bg-blue-100 flex items-center justify-center">
                            <i class="fas fa-receipt text-blue-600"></i>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-xl shadow-md p-6 card-hover">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-gray-500 text-sm">Pendapatan Hari Ini</p>
                            <h3 class="text-2xl font-bold text-gray-800 mt-1"><?php echo formatRupiah($pendapatan_hari_ini); ?></h3>
                            <p class="text-green-500 text-sm mt-1">
                                <i class="fas fa-money-bill-wave mr-1"></i> Total pendapatan
                            </p>
                        </div>
                        <div class="w-12 h-12 rounded-full bg-green-100 flex items-center justify-center">
                            <i class="fas fa-money-bill-wave text-green-600"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Access Selection -->
            <div class="mb-8">
                <h3 class="text-xl font-bold text-gray-800 mb-4">Pilih Akses Management</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Member Access Card -->
                    <div class="bg-white rounded-2xl shadow-lg overflow-hidden card-hover">
                        <div class="gradient-bg p-6 text-white">
                            <div class="flex justify-between items-start">
                                <div>
                                    <h4 class="text-xl font-bold mb-2">Kelola Member</h4>
                                    <p class="opacity-90">Akses untuk mengelola data member dan kartu parkir</p>
                                </div>
                                <div class="w-12 h-12 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                                    <i class="fas fa-users text-xl"></i>
                                </div>
                            </div>
                        </div>
                        <div class="p-6">
                            <ul class="space-y-3 mb-6">
                                <li class="flex items-center">
                                    <i class="fas fa-check text-green-500 mr-2"></i>
                                    <span class="text-gray-700">Verifikasi kartu member</span>
                                </li>
                                <li class="flex items-center">
                                    <i class="fas fa-check text-green-500 mr-2"></i>
                                    <span class="text-gray-700">Registrasi member baru</span>
                                </li>
                                <li class="flex items-center">
                                    <i class="fas fa-check text-green-500 mr-2"></i>
                                    <span class="text-gray-700">Perpanjang masa aktif</span>
                                </li>
                                <li class="flex items-center">
                                    <i class="fas fa-check text-green-500 mr-2"></i>
                                    <span class="text-gray-700">Lihat riwayat parkir</span>
                                </li>
                            </ul>
                            <!-- PERBAIKAN: Link yang benar -->
                            <a href="kelola-member/kelola-member.php" class="block w-full btn-primary text-white text-center py-3 rounded-lg font-medium transition-all hover:shadow-lg">
                                <i class="fas fa-arrow-right mr-2"></i> Akses Member
                            </a>
                        </div>
                    </div>
                    
                    <!-- Non-Member Access Card -->
                    <div class="bg-white rounded-2xl shadow-lg overflow-hidden card-hover">
                        <div class="bg-gradient-to-r from-cyan-500 to-blue-500 p-6 text-white">
                            <div class="flex justify-between items-start">
                                <div>
                                    <h4 class="text-xl font-bold mb-2">Kelola Non-Member</h4>
                                    <p class="opacity-90">Akses untuk transaksi parkir tamu dan pengunjung</p>
                                </div>
                                <div class="w-12 h-12 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                                    <i class="fas fa-user-clock text-xl"></i>
                                </div>
                            </div>
                        </div>
                        <div class="p-6">
                            <ul class="space-y-3 mb-6">
                                <li class="flex items-center">
                                    <i class="fas fa-check text-green-500 mr-2"></i>
                                    <span class="text-gray-700">Input kendaraan masuk</span>
                                </li>
                                <li class="flex items-center">
                                    <i class="fas fa-check text-green-500 mr-2"></i>
                                    <span class="text-gray-700">Hitung biaya parkir</span>
                                </li>
                                <li class="flex items-center">
                                    <i class="fas fa-check text-green-500 mr-2"></i>
                                    <span class="text-gray-700">Cetak struk pembayaran</span>
                                </li>
                                <li class="flex items-center">
                                    <i class="fas fa-check text-green-500 mr-2"></i>
                                    <span class="text-gray-700">Laporan transaksi harian</span>
                                </li>
                            </ul>
                            <!-- PERBAIKAN: Link yang benar -->
                            <a href="kelola-nm/kelola-nm.php" class="block w-full bg-cyan-600 text-white text-center py-3 rounded-lg font-medium transition-all hover:bg-cyan-700 hover:shadow-lg">
                                <i class="fas fa-arrow-right mr-2"></i> Akses Non-Member
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="bg-white rounded-2xl shadow-lg p-6">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-xl font-bold text-gray-800">Aktivitas Terkini</h3>
                    <!-- PERBAIKAN: Link yang benar -->
                    <a href="laporan/laporan.php" class="text-purple-600 hover:text-purple-800 text-sm font-medium">Lihat Semua</a>
                </div>
                
                <div class="space-y-4">
                    <?php if (empty($aktivitas_terkini)): ?>
                        <div class="text-center py-8 text-gray-500">
                            <i class="fas fa-car text-4xl mb-3 opacity-30"></i>
                            <p>Belum ada aktivitas parkir hari ini</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($aktivitas_terkini as $aktivitas): ?>
                            <div class="flex items-start p-4 border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors">
                                <div class="w-10 h-10 rounded-full <?php echo $aktivitas['waktu_keluar'] ? 'bg-blue-100' : 'bg-green-100'; ?> flex items-center justify-center mr-4 mt-1">
                                    <i class="fas <?php echo $aktivitas['waktu_keluar'] ? 'fa-receipt text-blue-600' : 'fa-car text-green-600'; ?>"></i>
                                </div>
                                <div class="flex-1">
                                    <h4 class="font-medium text-gray-800">
                                        <?php echo $aktivitas['waktu_keluar'] ? 'Kendaraan Keluar' : 'Kendaraan Masuk'; ?>
                                        <?php if ($aktivitas['is_member']): ?>
                                            <span class="bg-purple-100 text-purple-800 text-xs px-2 py-1 rounded-full ml-2">Member</span>
                                        <?php else: ?>
                                            <span class="bg-gray-100 text-gray-800 text-xs px-2 py-1 rounded-full ml-2">Non-Member</span>
                                        <?php endif; ?>
                                    </h4>
                                    <p class="text-gray-600 text-sm">
                                        <?php echo !empty($aktivitas['plat_nomor']) ? htmlspecialchars($aktivitas['plat_nomor']) : 'N/A'; ?> - 
                                        <?php echo htmlspecialchars($aktivitas['kategori_kendaraan']); ?>
                                        <?php if ($aktivitas['nama_member']): ?>
                                            (<?php echo htmlspecialchars($aktivitas['nama_member']); ?>)
                                        <?php endif; ?>
                                    </p>
                                    <p class="text-gray-500 text-xs mt-1">
                                        Masuk: <?php echo formatWaktu($aktivitas['waktu_masuk']); ?> • 
                                        <?php echo $aktivitas['waktu_keluar'] ? 'Keluar: ' . formatWaktu($aktivitas['waktu_keluar']) : 'Masih Parkir'; ?>
                                        <?php if ($aktivitas['waktu_keluar'] && $aktivitas['total_biaya']): ?>
                                            • <?php echo formatRupiah($aktivitas['total_biaya']); ?>
                                        <?php endif; ?>
                                    </p>
                                </div>
                                <span class="bg-<?php echo $aktivitas['waktu_keluar'] ? 'blue' : 'green'; ?>-100 text-<?php echo $aktivitas['waktu_keluar'] ? 'blue' : 'green'; ?>-800 text-xs px-2 py-1 rounded-full">
                                    <?php echo $aktivitas['waktu_keluar'] ? 'Selesai' : 'Aktif'; ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Toggle sidebar on mobile
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            const sidebar = document.querySelector('.sidebar');
            const mainContent = document.querySelector('.main-content');
            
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

        // Update current time
        function updateTime() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('id-ID', { 
                hour: '2-digit', 
                minute: '2-digit',
                second: '2-digit'
            });
            document.getElementById('currentTime').textContent = timeString;
        }
        
        setInterval(updateTime, 1000);

        // Hide flash message
        function hideFlashMessage() {
            const flashMessage = document.getElementById('flashMessage');
            if (flashMessage) {
                flashMessage.style.opacity = '0';
                flashMessage.style.transform = 'translateX(100%)';
                setTimeout(() => {
                    flashMessage.remove();
                }, 300);
            }
        }

        // Auto hide flash message after 5 seconds
        setTimeout(function() {
            hideFlashMessage();
        }, 5000);

        // Handle responsive behavior
        function handleResize() {
            const sidebar = document.querySelector('.sidebar');
            const mainContent = document.querySelector('.main-content');
            
            if (window.innerWidth < 768) {
                sidebar.classList.add('hidden');
            } else {
                sidebar.classList.remove('hidden');
            }
        }

        // Initial call and event listener for resize
        handleResize();
        window.addEventListener('resize', handleResize);
    </script>
</body>
</html>