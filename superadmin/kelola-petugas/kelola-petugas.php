<?php
session_start();
require_once '../../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'superadmin') {
    header('Location: ../../login.php');
    exit();
}

// Ambil data user dari database
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM pengguna WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    session_destroy();
    header('Location: ../../login.php');
    exit();
}

// PERBAIKAN: Handle success message dari session
$message = '';
$message_type = '';

if (isset($_SESSION['success_message'])) {
    $message = $_SESSION['success_message'];
    $message_type = 'success';
    unset($_SESSION['success_message']); // Hapus pesan setelah ditampilkan
}

// Hapus petugas
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id = $_GET['id'];
    
    try {
        // Cek apakah petugas memiliki transaksi
        $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM transaksi_parkir WHERE diproses_oleh_id_petugas = ?");
        $check_stmt->execute([$id]);
        $transaction_count = $check_stmt->fetchColumn();
        
        if ($transaction_count > 0) {
            $message = 'Tidak dapat menghapus petugas karena memiliki riwayat transaksi!';
            $message_type = 'error';
        } else {
            $delete_stmt = $pdo->prepare("DELETE FROM pengguna WHERE id = ? AND role = 'petugas'");
            $delete_stmt->execute([$id]);
            
            if ($delete_stmt->rowCount() > 0) {
                $message = 'Petugas berhasil dihapus!';
                $message_type = 'success';
            } else {
                $message = 'Petugas tidak ditemukan!';
                $message_type = 'error';
            }
        }
    } catch (PDOException $e) {
        $message = 'Terjadi kesalahan: ' . $e->getMessage();
        $message_type = 'error';
    }
}

// PERBAIKAN: Pagination system
$limit = 5; // Jumlah record per halaman
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Hitung total petugas
$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM pengguna WHERE role = 'petugas'");
$count_stmt->execute();
$total_petugas = $count_stmt->fetchColumn();
$total_pages = ceil($total_petugas / $limit);

// Pastikan halaman tidak melebihi batas
if ($page < 1) $page = 1;
if ($page > $total_pages && $total_pages > 0) $page = $total_pages;

// Ambil data petugas dari database dengan pagination
$stmt = $pdo->prepare("SELECT * FROM pengguna WHERE role = 'petugas' ORDER BY created_at DESC LIMIT :limit OFFSET :offset");
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$petugas = $stmt->fetchAll();

// Format tanggal
function formatTanggal($datetime) {
    $bulan = [
        'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'
    ];
    $timestamp = strtotime($datetime);
    return date('d', $timestamp) . ' ' . $bulan[date('n', $timestamp) - 1] . ' ' . date('Y', $timestamp);
}

// PERBAIKAN: Fungsi getImagePath yang disederhanakan dan fokus pada folder yang sama
function getImagePath($gambar) {
    if (empty($gambar)) {
        return null;
    }
    
    // Cek jika gambar sudah memiliki path lengkap (http atau https)
    if (strpos($gambar, 'http') === 0) {
        return $gambar;
    }
    
    // PERBAIKAN: Fokus pada folder yang sama dengan file ini
    $current_directory = dirname(__FILE__);
    
    // Cek jika file ada di lokasi yang sama dengan script
    if (file_exists($gambar)) {
        return $gambar;
    }
    
    // Cek jika file ada di folder yang sama dengan nama file saja (tanpa path)
    $filename_only = basename($gambar);
    if (file_exists($filename_only)) {
        return $filename_only;
    }
    
    // PERBAIKAN: Cek path relatif dari folder superadmin/kelola-petugas/
    $possible_paths = [
        $gambar,
        './' . $gambar,
        '../' . $gambar,
        '../../' . $gambar,
        'uploads/' . basename($gambar),
        '../uploads/' . basename($gambar),
        '../../uploads/' . basename($gambar),
        'images/' . basename($gambar),
        '../images/' . basename($gambar),
        '../../images/' . basename($gambar)
    ];
    
    foreach ($possible_paths as $path) {
        if (file_exists($path)) {
            return $path;
        }
        
        // Cek dengan path absolut
        $full_path = $current_directory . '/' . $path;
        if (file_exists($full_path)) {
            return $path;
        }
    }
    
    // PERBAIKAN: Jika tidak ditemukan, return null untuk menggunakan placeholder
    return null;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Petugas - ParkOne</title>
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
        .table-row-hover:hover {
            background-color: #f9fafb;
        }
        .notification {
            transition: all 0.3s ease-in-out;
        }
        .pagination-btn {
            transition: all 0.3s ease;
        }
        .pagination-btn:hover:not(.disabled) {
            background-color: #667eea;
            color: white;
        }
        .pagination-btn.disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
    </style>
</head>
<body class="bg-gray-50 flex">
    <!-- Notification -->
    <?php if ($message): ?>
    <div id="notification" class="notification fixed top-4 right-4 <?php echo $message_type == 'success' ? 'bg-green-500' : 'bg-red-500'; ?> text-white px-6 py-4 rounded-lg shadow-lg z-50 flex items-center">
        <i class="fas <?php echo $message_type == 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?> mr-3 text-xl"></i>
        <span class="font-medium"><?php echo htmlspecialchars($message); ?></span>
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
        <div class="p-4 border-b border-gray-200 flex items-center">
            <?php 
            // PERBAIKAN: Gunakan fungsi getImagePath yang sudah diperbaiki
            $userImagePath = getImagePath($user['gambar']);
            // Debug: Tampilkan path untuk memastikan
            // echo "<!-- Debug: " . htmlspecialchars($userImagePath) . " -->";
            if ($userImagePath && file_exists($userImagePath)): ?>
                <img src="<?php echo htmlspecialchars($userImagePath); ?>" alt="Profile" class="w-12 h-12 rounded-full object-cover mr-3">
            <?php else: ?>
                <div class="w-12 h-12 rounded-full bg-gray-200 flex items-center justify-center mr-3">
                    <i class="fas fa-user-shield text-gray-500"></i>
                </div>
            <?php endif; ?>
            <div>
                <h3 class="font-medium text-gray-800"><?php echo htmlspecialchars($user['username']); ?></h3>
                <p class="text-xs text-gray-500">Superadmin</p>
                <p class="text-xs text-gray-400"><?php echo htmlspecialchars($user['email']); ?></p>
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
                    <a href="#" class="flex items-center px-6 py-3 text-gray-700 hover:bg-purple-50 hover:text-purple-600 transition-colors active-section">
                        <i class="fas fa-users-cog mr-3 text-purple-600"></i>
                        <span>Kelola Petugas</span>
                    </a>
                </li>
                <li>
                    <a href="../laporan/laporan-all.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-purple-50 hover:text-purple-600 transition-colors">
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

    <!-- Main Content -->
    <div class="main-content flex-1 flex flex-col">
        <!-- Header -->
        <header class="bg-white shadow-sm py-4 px-6 flex justify-between items-center">
            <div class="flex items-center">
                <button id="sidebarToggle" class="text-gray-500 hover:text-gray-700 mr-4 md:hidden">
                    <i class="fas fa-bars text-xl"></i>
                </button>
                <h2 class="text-xl font-bold text-gray-800">Kelola Petugas</h2>
            </div>
            
            <div class="flex items-center space-x-4">
                <div class="hidden md:flex items-center bg-purple-50 px-3 py-1 rounded-full">
                    <div class="w-2 h-2 rounded-full bg-purple-500 mr-2"></div>
                    <span class="text-purple-700 text-sm font-medium">Superadmin</span>
                </div>
                
                 <!-- User Menu -->
                <div class="relative">
                    <button id="userMenuButton" class="flex items-center text-gray-700 hover:text-gray-900 focus:outline-none">
                        <?php 
                        // PERBAIKAN: Gunakan fungsi getImagePath yang sudah diperbaiki
                        $userImagePath = getImagePath($user['gambar']);
                        if ($userImagePath && file_exists($userImagePath)): ?>
                            <img src="<?php echo htmlspecialchars($userImagePath); ?>" alt="Profile" class="w-8 h-8 rounded-full object-cover mr-2">
                        <?php else: ?>
                            <div class="w-8 h-8 rounded-full bg-gray-200 flex items-center justify-center mr-2">
                                <i class="fas fa-user-shield text-gray-500"></i>
                            </div>
                        <?php endif; ?>
                        <span class="hidden md:inline"><?php echo htmlspecialchars($user['username']); ?></span>
                        <i class="fas fa-chevron-down ml-1 text-xs"></i>
                    </button>

                    <!-- Dropdown Menu -->
                    <div id="userDropdown" class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg py-2 z-10 hidden">
                        <a href="../profile.php" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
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

        <!-- Content -->
        <div class="flex-1 p-6 overflow-y-auto">
            <!-- Header Section -->
            <div class="mb-6">
                <h1 class="text-2xl font-bold text-gray-800 mb-2">Kelola Petugas Parkir</h1>
                <p class="text-gray-600">Kelola akun petugas parkir yang terdaftar di sistem ParkOne</p>
            </div>

            <!-- Ganti bagian Search and Add Section -->
            <div class="bg-white rounded-xl shadow-md p-6 mb-6 card-hover">
                <div class="flex flex-col md:flex-row gap-4 items-start md:items-center justify-between">
                    <div class="flex-1 w-full md:w-auto">
                        <div class="relative">
                            <input type="text" id="searchInput" placeholder="Cari petugas berdasarkan nama, email, atau username..." class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500">
                            <div class="absolute left-3 top-3 text-gray-400">
                                <i class="fas fa-search"></i>
                            </div>
                        </div>
                    </div>
                    <!-- PERBAIKAN: Button diarahkan ke tambah-petugas.php -->
                    <a href="tambah-petugas.php" class="btn-primary text-white px-6 py-3 rounded-lg font-medium transition-all hover:shadow-lg flex items-center whitespace-nowrap">
                        <i class="fas fa-plus mr-2"></i> Tambah Petugas
                    </a>
                </div>
            </div>

            <!-- Officers Table -->
            <div class="bg-white rounded-xl shadow-lg overflow-hidden mb-6">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gradient-to-r from-purple-500 to-indigo-600">
                            <tr>
                                <th class="py-4 px-6 text-left text-white font-medium text-sm uppercase tracking-wider">No</th>
                                <th class="py-4 px-6 text-left text-white font-medium text-sm uppercase tracking-wider">Email</th>
                                <th class="py-4 px-6 text-left text-white font-medium text-sm uppercase tracking-wider">Username</th>
                                <th class="py-4 px-6 text-left text-white font-medium text-sm uppercase tracking-wider">Tanggal Bergabung</th>
                                <th class="py-4 px-6 text-left text-white font-medium text-sm uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200" id="officersTableBody">
                            <?php if (empty($petugas)): ?>
                                <tr>
                                    <td colspan="5" class="py-8 text-center text-gray-500">
                                        <div class="flex flex-col items-center">
                                            <i class="fas fa-users text-4xl text-gray-300 mb-2"></i>
                                            <p class="text-lg">Belum ada petugas</p>
                                            <p class="text-sm">Mulai dengan menambahkan petugas baru</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($petugas as $index => $officer): ?>
                                <tr class="table-row-hover">
                                    <td class="py-4 px-6 text-gray-700 font-medium"><?php echo $offset + $index + 1; ?></td>
                                    <td class="py-4 px-6">
                                        <div class="font-medium text-gray-800"><?php echo htmlspecialchars($officer['email']); ?></div>
                                    </td>
                                    <td class="py-4 px-6">
                                        <div class="text-gray-700 bg-gray-100 px-3 py-1 rounded-full text-sm inline-block"><?php echo htmlspecialchars($officer['username']); ?></div>
                                    </td>
                                    <td class="py-4 px-6">
                                        <div class="flex items-center">
                                            <i class="fas fa-calendar-alt text-gray-400 mr-2"></i>
                                            <span class="text-gray-700"><?php echo formatTanggal($officer['created_at']); ?></span>
                                        </div>
                                    </td>
                                    <td class="py-4 px-6">
                                        <div class="flex space-x-2">
                                            <a href="edit-petugas.php?id=<?php echo $officer['id']; ?>" class="text-white bg-blue-500 hover:bg-blue-600 px-3 py-1 rounded-lg transition-colors flex items-center">
                                                <i class="fas fa-edit mr-1"></i>
                                                <span>Edit</span>
                                            </a>
                                            <button class="delete-btn text-white bg-red-500 hover:bg-red-600 px-3 py-1 rounded-lg transition-colors flex items-center" data-id="<?php echo $officer['id']; ?>" data-username="<?php echo htmlspecialchars($officer['username']); ?>">
                                                <i class="fas fa-trash mr-1"></i>
                                                <span>Hapus</span>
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

            <!-- PERBAIKAN: Pagination Controls -->
            <?php if ($total_pages > 1): ?>
            <div class="flex flex-col md:flex-row items-center justify-between bg-white rounded-xl shadow-lg p-4">
                <div class="text-gray-600 mb-4 md:mb-0">
                    Menampilkan <?php echo ($offset + 1); ?> - <?php echo min($offset + $limit, $total_petugas); ?> dari <?php echo $total_petugas; ?> petugas
                </div>
                <div class="flex items-center space-x-2">
                    <!-- Previous Button -->
                    <a href="?page=<?php echo $page - 1; ?>" class="pagination-btn flex items-center px-4 py-2 border border-gray-300 rounded-lg <?php echo $page <= 1 ? 'disabled pointer-events-none bg-gray-100 text-gray-400' : 'text-gray-700 hover:bg-gray-50'; ?>">
                        <i class="fas fa-chevron-left mr-2"></i>
                        <span>Sebelumnya</span>
                    </a>
                    
                    <!-- Page Numbers -->
                    <div class="flex space-x-1">
                        <?php
                        // Tampilkan maksimal 5 nomor halaman
                        $start_page = max(1, $page - 2);
                        $end_page = min($total_pages, $start_page + 4);
                        
                        // Sesuaikan jika di akhir
                        if ($end_page - $start_page < 4) {
                            $start_page = max(1, $end_page - 4);
                        }
                        
                        for ($i = $start_page; $i <= $end_page; $i++):
                        ?>
                            <a href="?page=<?php echo $i; ?>" class="pagination-btn flex items-center justify-center w-10 h-10 border border-gray-300 rounded-lg <?php echo $i == $page ? 'bg-purple-500 text-white' : 'text-gray-700 hover:bg-gray-50'; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>
                    </div>
                    
                    <!-- Next Button -->
                    <a href="?page=<?php echo $page + 1; ?>" class="pagination-btn flex items-center px-4 py-2 border border-gray-300 rounded-lg <?php echo $page >= $total_pages ? 'disabled pointer-events-none bg-gray-100 text-gray-400' : 'text-gray-700 hover:bg-gray-50'; ?>">
                        <span>Berikutnya</span>
                        <i class="fas fa-chevron-right ml-2"></i>
                    </a>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 hidden">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-xl font-bold text-gray-800">Konfirmasi Hapus</h3>
            </div>
            
            <div class="p-6">
                <div class="flex items-center mb-4">
                    <div class="w-12 h-12 rounded-full bg-red-100 flex items-center justify-center mr-4">
                        <i class="fas fa-exclamation-triangle text-red-600"></i>
                    </div>
                    <p class="text-gray-700">Apakah Anda yakin ingin menghapus petugas <span id="deleteOfficerName" class="font-semibold"></span>?</p>
                </div>
                
                <div class="bg-red-50 p-4 rounded-lg mb-6">
                    <p class="text-sm text-red-700">Tindakan ini tidak dapat dibatalkan. Semua data petugas akan dihapus secara permanen.</p>
                </div>
                
                <div class="flex justify-end space-x-3">
                    <button id="cancelDeleteBtn" class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors">
                        Batal
                    </button>
                    <a href="#" id="confirmDeleteBtn" class="bg-red-600 text-white px-4 py-2 rounded-lg font-medium transition-all hover:bg-red-700 inline-flex items-center">
                        <i class="fas fa-trash mr-2"></i> Hapus
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        // DOM Elements
        const officersTableBody = document.getElementById('officersTableBody');
        const searchInput = document.getElementById('searchInput');
        const officerModal = document.getElementById('officerModal');
        const deleteModal = document.getElementById('deleteModal');
        const officerForm = document.getElementById('officerForm');
        const modalTitle = document.getElementById('modalTitle');
        const actionInput = document.getElementById('action');
        const passwordNote = document.getElementById('passwordNote');
        const cancelBtn = document.getElementById('cancelBtn');
        const cancelDeleteBtn = document.getElementById('cancelDeleteBtn');
        const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');
        const deleteOfficerName = document.getElementById('deleteOfficerName');
        const userMenuButton = document.getElementById('userMenuButton');
        const userDropdown = document.getElementById('userDropdown');

        // Toggle sidebar on mobile
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            const sidebar = document.querySelector('.sidebar');
            sidebar.classList.toggle('hidden');
            sidebar.classList.toggle('md:flex');
        });

        // Toggle user dropdown
        userMenuButton.addEventListener('click', function(e) {
            e.stopPropagation();
            userDropdown.classList.toggle('hidden');
        });

        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (!userMenuButton.contains(e.target) && !userDropdown.contains(e.target)) {
                userDropdown.classList.add('hidden');
            }
        });

        // Search functionality
        searchInput.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const rows = officersTableBody.getElementsByTagName('tr');
            
            for (let row of rows) {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            }
        });

        // Edit officer buttons
        document.addEventListener('click', function(e) {
            if (e.target.closest('.delete-btn')) {
                const btn = e.target.closest('.delete-btn');
                const id = btn.getAttribute('data-id');
                const username = btn.getAttribute('data-username');
                
                deleteOfficerName.textContent = username;
                confirmDeleteBtn.href = `?action=delete&id=${id}`;
                deleteModal.classList.remove('hidden');
            }
        });

        // Hide modal
        cancelBtn.addEventListener('click', hideModal);
        cancelDeleteBtn.addEventListener('click', hideDeleteModal);

        // Hide modals
        function hideModal() {
            officerModal.classList.add('hidden');
        }

        function hideDeleteModal() {
            deleteModal.classList.add('hidden');
        }

        // Auto hide notification after 5 seconds
        setTimeout(function() {
            hideNotification();
        }, 5000);

        function hideNotification() {
            const notification = document.getElementById('notification');
            if (notification) {
                notification.style.opacity = '0';
                notification.style.transform = 'translateX(100%)';
                setTimeout(() => {
                    notification.remove();
                }, 300);
            }
        }

        // Form validation
        officerForm.addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const isEdit = actionInput.value === 'edit';
            
            if (!isEdit && password.length < 6) {
                e.preventDefault();
                alert('Password harus minimal 6 karakter');
                return;
            }
            
            if (isEdit && password && password.length < 6) {
                e.preventDefault();
                alert('Password harus minimal 6 karakter');
                return;
            }
        });
    </script>
</body>
</html>