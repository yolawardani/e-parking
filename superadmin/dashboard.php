<?php
session_start();
require_once '../config.php'; // Pastikan file config.php sudah ada

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'superadmin') {
    header('Location: ../login.php');
    exit();
}

// Ambil data user dari database untuk memastikan data terbaru
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM pengguna WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    session_destroy();
    header('Location: ../login.php');
    exit();
}

// Update session dengan data terbaru dari database
$_SESSION['username'] = $user['username'];
$_SESSION['email'] = $user['email'];
$_SESSION['gambar'] = $user['gambar'];

// Ambil dan hapus flash message jika ada
$flash_message = null;
if (isset($_SESSION['flash_message'])) {
    $flash_message = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
}

// Hitung statistik dari database
// Total petugas
$stmt = $pdo->query("SELECT COUNT(*) as total FROM pengguna WHERE role = 'petugas'");
$total_petugas = $stmt->fetch()['total'];

// Petugas aktif (asumsi semua petugas aktif)
$petugas_aktif = $total_petugas;

// Hitung pendapatan (contoh - sesuaikan dengan query yang sesuai)
$stmt = $pdo->query("SELECT COALESCE(SUM(total_biaya), 0) as total_pendapatan FROM transaksi_parkir WHERE waktu_keluar IS NOT NULL");
$total_pendapatan = $stmt->fetch()['total_pendapatan'];

// Format angka
function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

function formatAngka($angka) {
    return number_format($angka, 0, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Superadmin - ParkOne</title>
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
        .notification {
            transition: all 0.3s ease-in-out;
        }
    </style>
</head>
<body class="bg-gray-50 flex">
    <!-- Notification -->
    <?php if ($flash_message): ?>
    <div id="welcomeNotification" class="notification fixed top-4 right-4 bg-green-500 text-white px-6 py-4 rounded-lg shadow-lg z-50 flex items-center">
        <i class="fas fa-check-circle mr-3 text-xl"></i>
        <span class="font-medium"><?php echo htmlspecialchars($flash_message['message']); ?></span>
        <button onclick="hideNotification()" class="ml-4 text-white hover:text-gray-200">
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
            <p class="text-xs text-gray-500 mt-1">Superadmin Dashboard</p>
        </div>
        
        <!-- User Info -->
        <a href="profile.php" class="block p-4 border-b border-gray-200 flex items-center hover:bg-gray-50 transition-colors">
            <div class="w-12 h-12 rounded-full bg-purple-100 flex items-center justify-center mr-3">
                <i class="fas fa-user-shield text-purple-600"></i>
            </div>
            <div>
                <h3 class="font-medium text-gray-800"><?php echo htmlspecialchars($user['username']); ?></h3>
                <p class="text-xs text-gray-500">Superadmin</p>
                <p class="text-xs text-gray-400"><?php echo htmlspecialchars($user['email']); ?></p>
            </div>
        </a>
        
        <!-- Navigation -->
        <div class="flex-1 py-4">
            <ul class="space-y-1">
                <li>
                    <a href="#" class="flex items-center px-6 py-3 text-gray-700 hover:bg-purple-50 hover:text-purple-600 transition-colors active-section">
                        <i class="fas fa-tachometer-alt mr-3 text-purple-600"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="kelola-petugas/kelola-petugas.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-purple-50 hover:text-purple-600 transition-colors">
                        <i class="fas fa-users-cog mr-3"></i>
                        <span>Kelola Petugas</span>
                    </a>
                </li>
                <li>
                    <a href="laporan/laporan-all.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-purple-50 hover:text-purple-600 transition-colors">
                        <i class="fas fa-chart-bar mr-3"></i>
                        <span>Laporan</span>
                    </a>
                </li>
            </ul>
        </div>
        
        <!-- Logout -->
        <div class="p-4 border-t border-gray-200">
            <a href="../../logout.php" class="flex items-center px-4 py-2 text-gray-700 hover:bg-red-50 hover:text-red-600 rounded-lg transition-colors">
                <i class="fas fa-sign-out-alt mr-3"></i>
                <span>Keluar</span>
            </a>
        </div>
    </div>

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
                    <span class="text-purple-700 text-sm font-medium">Superadmin</span>
                </div>
                
                <!-- User Menu -->
                <div class="relative">
                    <button id="userMenuButton" class="flex items-center text-gray-700 hover:text-gray-900 focus:outline-none">
                        <div class="w-8 h-8 rounded-full bg-purple-100 flex items-center justify-center mr-2">
                            <i class="fas fa-user-shield text-purple-600"></i>
                        </div>
                        <span class="hidden md:inline"><?php echo htmlspecialchars($user['username']); ?></span>
                        <i class="fas fa-chevron-down ml-1 text-xs"></i>
                    </button>
                    
                    <!-- Dropdown Menu -->
                    <div id="userDropdown" class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg py-2 z-10 hidden">
                        <a href="profile.php" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                            <i class="fas fa-user mr-3 text-gray-500"></i>
                            <span>Profil Saya</span>
                        </a>
                       
                        <div class="border-t border-gray-200 my-1"></div>
                        <a href="../../logout.php" class="flex items-center px-4 py-2 text-sm text-red-600 hover:bg-red-50">
                            <i class="fas fa-sign-out-alt mr-3"></i>
                            <span>Keluar</span>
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
                        <p class="opacity-90">Anda login sebagai Superadmin ParkOne dengan akses penuh ke manajemen petugas dan laporan.</p>
                    </div>
                    <div class="mt-4 md:mt-0 bg-white bg-opacity-20 px-4 py-2 rounded-lg">
                        <p class="text-sm">Terakhir login: <span class="font-bold"><?php echo date('d M Y, H:i'); ?></span></p>
                        <p class="text-sm">Akses: <span class="font-bold">Superadmin</span></p>
                    </div>
                </div>
            </div>

            <!-- Stats Overview -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
                <div class="bg-white rounded-xl shadow-md p-6 card-hover">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-gray-500 text-sm">Total Petugas</p>
                            <h3 class="text-2xl font-bold text-gray-800 mt-1"><?php echo formatAngka($total_petugas); ?></h3>
                            <p class="text-green-500 text-sm mt-1">
                                <i class="fas fa-users mr-1"></i> Total akun petugas
                            </p>
                        </div>
                        <div class="w-12 h-12 rounded-full bg-blue-100 flex items-center justify-center">
                            <i class="fas fa-users-cog text-blue-600"></i>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-xl shadow-md p-6 card-hover">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-gray-500 text-sm">Petugas Aktif</p>
                            <h3 class="text-2xl font-bold text-gray-800 mt-1"><?php echo formatAngka($petugas_aktif); ?></h3>
                            <p class="text-green-500 text-sm mt-1">
                                <i class="fas fa-check-circle mr-1"></i> <?php echo $total_petugas > 0 ? round(($petugas_aktif / $total_petugas) * 100) : 0; ?>% aktif
                            </p>
                        </div>
                        <div class="w-12 h-12 rounded-full bg-green-100 flex items-center justify-center">
                            <i class="fas fa-user-check text-green-600"></i>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-xl shadow-md p-6 card-hover">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-gray-500 text-sm">Total Pendapatan</p>
                            <h3 class="text-2xl font-bold text-gray-800 mt-1"><?php echo formatRupiah($total_pendapatan); ?></h3>
                            <p class="text-green-500 text-sm mt-1">
                                <i class="fas fa-money-bill-wave mr-1"></i> Total pendapatan
                            </p>
                        </div>
                        <div class="w-12 h-12 rounded-full bg-purple-100 flex items-center justify-center">
                            <i class="fas fa-money-bill-wave text-purple-600"></i>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-xl shadow-md p-6 card-hover">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-gray-500 text-sm">Transaksi Bulan Ini</p>
                            <h3 class="text-2xl font-bold text-gray-800 mt-1">
                                <?php 
                                $stmt = $pdo->query("SELECT COUNT(*) as total FROM transaksi_parkir WHERE MONTH(waktu_masuk) = MONTH(CURRENT_DATE()) AND YEAR(waktu_masuk) = YEAR(CURRENT_DATE())");
                                echo formatAngka($stmt->fetch()['total']);
                                ?>
                            </h3>
                            <p class="text-blue-500 text-sm mt-1">
                                <i class="fas fa-car mr-1"></i> Total transaksi
                            </p>
                        </div>
                        <div class="w-12 h-12 rounded-full bg-orange-100 flex items-center justify-center">
                            <i class="fas fa-chart-bar text-orange-600"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Actions -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-8">
                <!-- Kelola Petugas Card -->
                <div class="bg-white rounded-2xl shadow-lg overflow-hidden card-hover">
                    <div class="gradient-bg p-6 text-white">
                        <div class="flex justify-between items-start">
                            <div>
                                <h3 class="text-2xl font-bold mb-2">Kelola Petugas</h3>
                                <p class="opacity-90">Manajemen akun petugas parkir</p>
                            </div>
                            <div class="w-16 h-16 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                                <i class="fas fa-users-cog text-2xl"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="p-6">
                        <div class="mb-6">
                            <h4 class="font-bold text-gray-800 mb-3">Fitur yang Tersedia:</h4>
                            <ul class="space-y-2">
                                <li class="flex items-center">
                                    <i class="fas fa-check text-green-500 mr-3"></i>
                                    <span class="text-gray-700">Tambah akun petugas baru</span>
                                </li>
                                <li class="flex items-center">
                                    <i class="fas fa-check text-green-500 mr-3"></i>
                                    <span class="text-gray-700">Edit data petugas</span>
                                </li>
                                <li class="flex items-center">
                                    <i class="fas fa-check text-green-500 mr-3"></i>
                                    <span class="text-gray-700">Nonaktifkan/aktifkan akun</span>
                                </li>
                                <li class="flex items-center">
                                    <i class="fas fa-check text-green-500 mr-3"></i>
                                    <span class="text-gray-700">Reset password petugas</span>
                                </li>
                            </ul>
                        </div>
                        
                        <a href="kelola-petugas/kelola-petugas.php" class="btn-primary text-white w-full py-4 rounded-lg font-bold text-lg transition-all hover:shadow-lg block text-center">
                            <i class="fas fa-cog mr-2"></i> Kelola Petugas
                        </a>
                    </div>
                </div>
                
                <!-- Laporan Card -->
                <div class="bg-white rounded-2xl shadow-lg overflow-hidden card-hover">
                    <div class="bg-gradient-to-r from-cyan-500 to-blue-500 p-6 text-white">
                        <div class="flex justify-between items-start">
                            <div>
                                <h3 class="text-2xl font-bold mb-2">Laporan</h3>
                                <p class="opacity-90">Akses dan analisis laporan sistem</p>
                            </div>
                            <div class="w-16 h-16 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                                <i class="fas fa-chart-bar text-2xl"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="p-6">
                        <div class="mb-6">
                            <h4 class="font-bold text-gray-800 mb-3">Fitur yang Tersedia:</h4>
                            <ul class="space-y-2">
                                <li class="flex items-center">
                                    <i class="fas fa-check text-green-500 mr-3"></i>
                                    <span class="text-gray-700">Laporan keuangan harian/bulanan</span>
                                </li>
                                <li class="flex items-center">
                                    <i class="fas fa-check text-green-500 mr-3"></i>
                                    <span class="text-gray-700">Aktivitas petugas</span>
                                </li>
                                <li class="flex items-center">
                                    <i class="fas fa-check text-green-500 mr-3"></i>
                                    <span class="text-gray-700">Statistik parkir</span>
                                </li>
                                <li class="flex items-center">
                                    <i class="fas fa-check text-green-500 mr-3"></i>
                                    <span class="text-gray-700">Ekspor data laporan</span>
                                </li>
                            </ul>
                        </div>
                        
                        <a href="../laporan/laporan-all.php" class="btn-secondary text-white w-full py-4 rounded-lg font-bold text-lg transition-all hover:shadow-lg block text-center">
                            <i class="fas fa-chart-line mr-2"></i> Lihat Laporan
                        </a>
                    </div>
                </div>
            </div>

            <!-- Recent Activity & Petugas -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Recent Activity -->
                <div class="bg-white rounded-2xl shadow-lg p-6">
                    <div class="flex justify-between items-center mb-6">
                        <h3 class="text-xl font-bold text-gray-800">Aktivitas Terkini</h3>
                        <a href="#" class="text-purple-600 hover:text-purple-800 text-sm font-medium">Lihat Semua</a>
                    </div>
                    
                    <div class="space-y-4">
                        <div class="flex items-start p-4 border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors">
                            <div class="w-10 h-10 rounded-full bg-green-100 flex items-center justify-center mr-4 mt-1">
                                <i class="fas fa-user-plus text-green-600"></i>
                            </div>
                            <div class="flex-1">
                                <h4 class="font-medium text-gray-800">Login Berhasil</h4>
                                <p class="text-gray-600 text-sm">Anda berhasil login ke sistem</p>
                                <p class="text-gray-500 text-xs mt-1"><?php echo date('d M Y, H:i'); ?> • Oleh: <?php echo htmlspecialchars($user['username']); ?></p>
                            </div>
                        </div>
                        
                        <div class="flex items-start p-4 border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors">
                            <div class="w-10 h-10 rounded-full bg-blue-100 flex items-center justify-center mr-4 mt-1">
                                <i class="fas fa-tachometer-alt text-blue-600"></i>
                            </div>
                            <div class="flex-1">
                                <h4 class="font-medium text-gray-800">Akses Dashboard</h4>
                                <p class="text-gray-600 text-sm">Mengakses dashboard superadmin</p>
                                <p class="text-gray-500 text-xs mt-1"><?php echo date('d M Y, H:i'); ?> • Oleh: <?php echo htmlspecialchars($user['username']); ?></p>
                            </div>
                        </div>
                        
                        <div class="flex items-start p-4 border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors">
                            <div class="w-10 h-10 rounded-full bg-purple-100 flex items-center justify-center mr-4 mt-1">
                                <i class="fas fa-chart-bar text-purple-600"></i>
                            </div>
                            <div class="flex-1">
                                <h4 class="font-medium text-gray-800">Statistik Diperbarui</h4>
                                <p class="text-gray-600 text-sm">Data statistik telah diperbarui</p>
                                <p class="text-gray-500 text-xs mt-1"><?php echo date('d M Y, H:i'); ?> • Sistem</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Petugas Terbaru -->
                <div class="bg-white rounded-2xl shadow-lg p-6">
                    <div class="flex justify-between items-center mb-6">
                        <h3 class="text-xl font-bold text-gray-800">Petugas Terbaru</h3>
                        <a href="kelola-petugas/kelola-petugas.php" class="text-purple-600 hover:text-purple-800 text-sm font-medium">Lihat Semua</a>
                    </div>
                    
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr class="bg-gray-50">
                                    <th class="py-3 px-4 text-left text-gray-600 font-medium text-sm">Nama</th>
                                    <th class="py-3 px-4 text-left text-gray-600 font-medium text-sm">Email</th>
                                    <th class="py-3 px-4 text-left text-gray-600 font-medium text-sm">Status</th>
                                    <th class="py-3 px-4 text-left text-gray-600 font-medium text-sm">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php
                                $stmt = $pdo->query("SELECT * FROM pengguna WHERE role = 'petugas' ORDER BY created_at DESC LIMIT 3");
                                $petugas_terbaru = $stmt->fetchAll();
                                
                                if (empty($petugas_terbaru)): ?>
                                    <tr>
                                        <td colspan="4" class="py-4 px-4 text-center text-gray-500">
                                            Belum ada petugas terdaftar
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($petugas_terbaru as $petugas): ?>
                                    <tr>
                                        <td class="py-3 px-4">
                                            <div class="font-medium text-gray-800"><?php echo htmlspecialchars($petugas['username']); ?></div>
                                            <div class="text-sm text-gray-500">Terdaftar: <?php echo date('d M Y', strtotime($petugas['created_at'])); ?></div>
                                        </td>
                                        <td class="py-3 px-4 text-sm text-gray-600"><?php echo htmlspecialchars($petugas['email']); ?></td>
                                        <td class="py-3 px-4">
                                            <span class="px-2 py-1 bg-green-100 text-green-800 text-xs rounded-full">Aktif</span>
                                        </td>
                                        <td class="py-3 px-4">
                                            <div class="flex space-x-2">
                                                <a href="kelola-petugas/edit-petugas.php?id=<?php echo $petugas['id']; ?>" class="text-blue-600 hover:text-blue-800 transition-colors" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <button class="text-red-600 hover:text-red-800 transition-colors" title="Nonaktifkan" onclick="confirmDelete(<?php echo $petugas['id']; ?>)">
                                                    <i class="fas fa-ban"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Auto hide notification after 5 seconds
        setTimeout(function() {
            hideNotification();
        }, 5000);

        function hideNotification() {
            const notification = document.getElementById('welcomeNotification');
            if (notification) {
                notification.style.opacity = '0';
                notification.style.transform = 'translateX(100%)';
                setTimeout(() => {
                    notification.remove();
                }, 300);
            }
        }

        // Toggle sidebar on mobile
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            const sidebar = document.querySelector('.sidebar');
            sidebar.classList.toggle('hidden');
            sidebar.classList.toggle('md:flex');
        });

        // Toggle user dropdown
        document.getElementById('userMenuButton').addEventListener('click', function(e) {
            e.stopPropagation();
            document.getElementById('userDropdown').classList.toggle('hidden');
        });

        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            const userDropdown = document.getElementById('userDropdown');
            const userMenuButton = document.getElementById('userMenuButton');
            
            if (!userMenuButton.contains(e.target) && !userDropdown.contains(e.target)) {
                userDropdown.classList.add('hidden');
            }
        });

        // Confirm delete function
        function confirmDelete(petugasId) {
            if (confirm('Apakah Anda yakin ingin menonaktifkan petugas ini?')) {
                // Redirect to delete page or send AJAX request
                window.location.href = 'kelola-petugas/hapus-petugas.php?id=' + petugasId;
            }
        }
    </script>
</body>
</html>