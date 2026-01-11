<?php
    // Include config dan mulai session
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

    // Jika user tidak ditemukan, redirect ke login
    if (!$user) {
        header("Location: ../../login.php");
        exit();
    }

    // FUNGSI SAMA SEPERTI DI DASHBOARD.PHP UNTUK MENDAPATKAN PATH GAMBAR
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
        return '../../' . $gambar;
    }

    // PERBAIKAN: Konfigurasi pagination
    $limit = 5; // Jumlah record per halaman
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $offset = ($page - 1) * $limit;

    // PERBAIKAN: Fungsi untuk mendapatkan data members dengan pagination
    function getMembers($pdo, $limit = 5, $offset = 0) {
        $current_month = date('Y-m-01'); // Awal bulan berjalan
        
        // Hitung total records
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM members");
        $total_records = $stmt->fetch()['total'];
        
        // Query data dengan limit dan offset
        $stmt = $pdo->prepare("
            SELECT m.*, 
                COALESCE(SUM(CASE WHEN tm.status = 'lunas' THEN 1 ELSE 0 END), 0) as lunas_count,
                COALESCE(SUM(CASE WHEN tm.status = 'belum_lunas' THEN 1 ELSE 0 END), 0) as belum_lunas_count,
                (SELECT status FROM tagihan_member WHERE id_member = m.id AND periode_tagihan = '$current_month') as status_pembayaran_bulan_ini,
                (SELECT periode_tagihan FROM tagihan_member WHERE id_member = m.id AND periode_tagihan = '$current_month') as periode_bulan_ini
            FROM members m
            LEFT JOIN tagihan_member tm ON m.id = tm.id_member
            GROUP BY m.id
            ORDER BY m.dibuat_pada DESC
            LIMIT :limit OFFSET :offset
        ");
        
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        $members = $stmt->fetchAll();
        
        return [
            'members' => $members,
            'total_records' => $total_records
        ];
    }

    // Fungsi untuk mendapatkan statistik
    function getStats($pdo) {
        $stats = [];
        
        // Total Member
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM members");
        $stats['total_member'] = $stmt->fetch()['total'];
        
        // Member Aktif
        $stmt = $pdo->query("SELECT COUNT(*) as aktif FROM members WHERE status = 'active'");
        $stats['member_aktif'] = $stmt->fetch()['aktif'];
        
        // Tunggakan (anggapan: member dengan status active tapi ada tagihan belum lunas)
        $stmt = $pdo->query("
            SELECT COUNT(DISTINCT m.id) as tunggakan 
            FROM members m 
            JOIN tagihan_member tm ON m.id = tm.id_member 
            WHERE tm.status = 'belum_lunas' AND m.status = 'active'
        ");
        $stats['tunggakan'] = $stmt->fetch()['tunggakan'];
        
        // Member Baru Bulan Ini
        $stmt = $pdo->query("
            SELECT COUNT(*) as baru 
            FROM members 
            WHERE MONTH(tanggal_bergabung) = MONTH(CURRENT_DATE()) 
            AND YEAR(tanggal_bergabung) = YEAR(CURRENT_DATE())
        ");
        $stats['member_baru'] = $stmt->fetch()['baru'];
        
        return $stats;
    }

    // Fungsi untuk mendapatkan riwayat pembayaran member
    function getRiwayatPembayaran($pdo, $member_id) {
        $stmt = $pdo->prepare("
            SELECT * FROM tagihan_member 
            WHERE id_member = ? 
            ORDER BY periode_tagihan DESC
        ");
        $stmt->execute([$member_id]);
        return $stmt->fetchAll();
    }

    // Fungsi untuk update status member berdasarkan pembayaran TERAKHIR
    function updateMemberStatusBasedOnLastPayment($pdo, $member_id) {
        // Cek status pembayaran TERAKHIR
        $stmt = $pdo->prepare("
            SELECT status 
            FROM tagihan_member 
            WHERE id_member = ? 
            ORDER BY periode_tagihan DESC 
            LIMIT 1
        ");
        $stmt->execute([$member_id]);
        $latest_payment = $stmt->fetch();
        
        $new_status = 'non-active'; // default
        
        if ($latest_payment && $latest_payment['status'] === 'lunas') {
            $new_status = 'active';
        }
        
        // Update status member
        $stmt = $pdo->prepare("UPDATE members SET status = ? WHERE id = ?");
        $stmt->execute([$new_status, $member_id]);
        
        return $new_status;
    }

    // PERBAIKAN: Ambil data dengan pagination
    $members_data = getMembers($pdo, $limit, $offset);
    $members = $members_data['members'];
    $total_records = $members_data['total_records'];
    
    // Hitung total halaman
    $total_pages = ceil($total_records / $limit);
    
    // Pastikan page tidak melebihi total halaman
    if ($page > $total_pages && $total_pages > 0) {
        $page = $total_pages;
        $offset = ($page - 1) * $limit;
        $members_data = getMembers($pdo, $limit, $offset);
        $members = $members_data['members'];
    }
    
    $stats = getStats($pdo);

    // DAPATKAN PATH GAMBAR USER YANG BENAR
    $user_image_path = getImagePath($user['gambar']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Member - ParkOne</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- TAMBAHKAN LIBRARY QR CODE -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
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
        .btn-scan {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }
        .btn-scan:hover {
            background: linear-gradient(135deg, #3a9bf7 0%, #00d9e0 100%);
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
        .input-focus:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.2);
        }
        .modal {
            transition: opacity 0.3s ease, transform 0.3s ease;
        }
        .modal.hidden {
            opacity: 0;
            transform: scale(0.9);
            pointer-events: none;
        }
        .modal:not(.hidden) {
            opacity: 1;
            transform: scale(1);
        }
        .tooltip {
            position: relative;
        }
        .tooltip .tooltip-text {
            visibility: hidden;
            width: 200px;
            background-color: #555;
            color: #fff;
            text-align: center;
            border-radius: 6px;
            padding: 5px;
            position: absolute;
            z-index: 1;
            bottom: 125%;
            left: 50%;
            margin-left: -100px;
            opacity: 0;
            transition: opacity 0.3s;
        }
        .tooltip:hover .tooltip-text {
            visibility: visible;
            opacity: 1;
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
                <!-- GUNAKAN PATH YANG SUDAH DIKOREKSI DENGAN FUNGSI getImagePath -->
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
                    <a href="#" class="flex items-center px-6 py-3 text-gray-700 hover:bg-purple-50 hover:text-purple-600 transition-colors active-section">
                        <i class="fas fa-users mr-3 text-purple-600"></i>
                        <span>Kelola Member</span>
                    </a>
                </li>
                <li>
                    <a href="../kelola-nm/kelola-nm.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-purple-50 hover:text-purple-600 transition-colors">
                        <i class="fas fa-user-clock mr-3"></i>
                        <span>Kelola Non-Member</span>
                    </a>
                </li>
                <li>
                    <a href="../laporan/laporan.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-purple-50 hover:text-purple-600 transition-colors">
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
                <div>
                    <h2 class="text-xl font-bold text-gray-800">Kelola Member</h2>
                </div>
            </div>
            
            <div class="flex items-center space-x-4">
                 <!-- User Menu -->
                <div class="relative">
                    <button id="userMenuButton" class="flex items-center text-gray-700 hover:text-gray-900">
                        <?php if (!empty($user_image_path)): ?>
                            <!-- GUNAKAN PATH YANG SUDAH DIKOREKSI DENGAN FUNGSI getImagePath -->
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
                        <a href="../../logout.php" class="block px-4 py-2 text-gray-700 hover:bg-red-50 hover:text-red-600 transition-colors">
                            <i class="fas fa-sign-out-alt mr-2"></i> Keluar
                        </a>
                    </div>
                </div>
            </div>
        </header>

        <!-- Dashboard Content -->
        <div class="flex-1 p-6 overflow-y-auto">
            <!-- Notifikasi -->
            <?php if (isset($_GET['success'])): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-4">
                    <?php 
                    $messages = [
                        'added' => 'Member berhasil ditambahkan!',
                        'updated' => 'Member berhasil diperbarui!',
                        'deleted' => 'Member berhasil dihapus!'
                    ];
                    echo $messages[$_GET['success']] ?? 'Operasi berhasil!';
                    ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['error'])): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4">
                    <?php 
                    $messages = [
                        'add_failed' => 'Gagal menambahkan member. Silakan coba lagi.',
                        'update_failed' => 'Gagal memperbarui member. Silakan coba lagi.',
                        'delete_failed' => 'Gagal menghapus member. Silakan coba lagi.',
                        'edit_not_allowed' => 'Tidak dapat mengedit member dengan status aktif dan pembayaran lunas.'
                    ];
                    echo $messages[$_GET['error']] ?? 'Terjadi kesalahan!';
                    ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['message'])): ?>
                <div class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded-lg mb-4">
                    <?php echo htmlspecialchars($_GET['message']); ?>
                </div>
            <?php endif; ?>

            <!-- Stats Overview -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                <div class="bg-white rounded-xl shadow-sm p-4">
                    <div class="flex justify-between items-center">
                        <div>
                            <p class="text-gray-500 text-sm">Total Member</p>
                            <h3 class="text-2xl font-bold text-gray-800 mt-1"><?php echo $stats['total_member']; ?></h3>
                        </div>
                        <div class="w-10 h-10 rounded-full bg-purple-100 flex items-center justify-center">
                            <i class="fas fa-users text-purple-600"></i>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-xl shadow-sm p-4">
                    <div class="flex justify-between items-center">
                        <div>
                            <p class="text-gray-500 text-sm">Member Aktif</p>
                            <h3 class="text-2xl font-bold text-gray-800 mt-1"><?php echo $stats['member_aktif']; ?></h3>
                        </div>
                        <div class="w-10 h-10 rounded-full bg-green-100 flex items-center justify-center">
                            <i class="fas fa-user-check text-green-600"></i>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-xl shadow-sm p-4">
                    <div class="flex justify-between items-center">
                        <div>
                            <p class="text-gray-500 text-sm">Tunggakan</p>
                            <h3 class="text-2xl font-bold text-gray-800 mt-1"><?php echo $stats['tunggakan']; ?></h3>
                        </div>
                        <div class="w-10 h-10 rounded-full bg-red-100 flex items-center justify-center">
                            <i class="fas fa-exclamation-triangle text-red-600"></i>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-xl shadow-sm p-4">
                    <div class="flex justify-between items-center">
                        <div>
                            <p class="text-gray-500 text-sm">Member Baru (Bln)</p>
                            <h3 class="text-2xl font-bold text-gray-800 mt-1"><?php echo $stats['member_baru']; ?></h3>
                        </div>
                        <div class="w-10 h-10 rounded-full bg-blue-100 flex items-center justify-center">
                            <i class="fas fa-user-plus text-blue-600"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Action Bar -->
            <div class="bg-white rounded-2xl shadow-lg p-6 mb-6">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center space-y-4 md:space-y-0">
                    <div class="flex-1 w-full md:w-auto">
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <i class="fas fa-search text-gray-400"></i>
                            </div>
                            <input type="text" id="searchMember" class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg input-focus focus:outline-none" placeholder="Cari member...">
                        </div>
                    </div>
                    
                    <div class="flex space-x-3">
                        <button class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg font-medium hover:bg-gray-50 transition-colors">
                            <i class="fas fa-filter mr-2"></i> Filter
                        </button>
                        <a href="scan.php" class="btn-scan text-white px-4 py-2 rounded-lg font-medium transition-all hover:shadow-lg inline-flex items-center">
                            <i class="fas fa-id-card mr-2"></i> Scan Kartu
                        </a>
                        <a href="add-member.php" class="btn-primary text-white px-4 py-2 rounded-lg font-medium transition-all hover:shadow-lg inline-flex items-center">
                            <i class="fas fa-user-plus mr-2"></i> Tambah Member
                        </a>
                    </div>
                </div>
            </div>

            <!-- Members Table -->
            <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="bg-gray-50">
                                <th class="py-4 px-6 text-left text-gray-600 font-medium">ID Member</th>
                                <th class="py-4 px-6 text-left text-gray-600 font-medium">Nama</th>
                                <th class="py-4 px-6 text-left text-gray-600 font-medium">No. Telepon</th>
                                <th class="py-4 px-6 text-left text-gray-600 font-medium">Status Member</th>
                                <th class="py-4 px-6 text-left text-gray-600 font-medium">Status Pembayaran Terakhir</th>
                                <th class="py-4 px-6 text-left text-gray-600 font-medium">Riwayat Pembayaran</th>
                                <th class="py-4 px-6 text-left text-gray-600 font-medium">Aksi</th>
                            </tr>
                        </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php foreach ($members as $member): 
                        $riwayat = getRiwayatPembayaran($pdo, $member['id']);
                        
                        // GUNAKAN VARIABEL BARU UNTUK STATUS BULAN INI
                        $status_pembayaran_bulan_ini = $member['status_pembayaran_bulan_ini'] ?? 'belum_lunas';
                        $periode_bulan_ini = $member['periode_bulan_ini'] ?? date('Y-m-01');
                        
                        // Tentukan apakah bisa edit/hapus - BISA EDIT JIKA BELUM LUNAS BULAN INI
                        $can_edit = ($status_pembayaran_bulan_ini !== 'lunas');
                        $can_delete = ($status_pembayaran_bulan_ini !== 'lunas');
                    ?>
                    <tr>
                        <td class="py-4 px-6">
                            <div class="font-medium text-gray-800"><?php echo htmlspecialchars($member['id_kartu_anggota']); ?></div>
                        </td>
                        <td class="py-4 px-6">
                            <div class="font-medium text-gray-800"><?php echo htmlspecialchars($member['nama']); ?></div>
                        </td>
                        <td class="py-4 px-6">
                            <div class="text-gray-600"><?php echo htmlspecialchars($member['no_telp'] ?? '-'); ?></div>
                        </td>
                        <td class="py-4 px-6">
                            <?php if ($member['status'] == 'active'): ?>
                                <span class="px-3 py-1 bg-green-100 text-green-800 text-sm rounded-full font-medium">
                                    <i class="fas fa-check-circle mr-1"></i> Aktif
                                </span>
                            <?php else: ?>
                                <span class="px-3 py-1 bg-red-100 text-red-800 text-sm rounded-full font-medium">
                                    <i class="fas fa-times-circle mr-1"></i> Non-Aktif
                                </span>
                            <?php endif; ?>
                            <div class="text-sm text-gray-500 mt-1">
                                Bergabung: <?php echo date('d M Y', strtotime($member['tanggal_bergabung'])); ?>
                            </div>
                        </td>
                        <td class="py-4 px-6">
                            <?php if ($status_pembayaran_bulan_ini == 'lunas'): ?>
                                <span class="px-3 py-1 bg-green-100 text-green-800 text-sm rounded-full font-medium">
                                    <i class="fas fa-check-circle mr-1"></i> Lunas
                                </span>
                            <?php else: ?>
                                <span class="px-3 py-1 bg-red-100 text-red-800 text-sm rounded-full font-medium">
                                    <i class="fas fa-times-circle mr-1"></i> Belum Lunas
                                </span>
                            <?php endif; ?>
                            <div class="text-sm text-gray-500 mt-1">
                                Periode: <?php echo date('F Y', strtotime($periode_bulan_ini)); ?>
                            </div>
                        </td>
                        <td class="py-4 px-6">
                            <button class="text-blue-600 hover:text-blue-800 transition-colors riwayat-btn" 
                                    data-member-id="<?php echo $member['id']; ?>"
                                    data-member-nama="<?php echo htmlspecialchars($member['nama']); ?>"
                                    data-member-qr="<?php echo htmlspecialchars($member['qr_code'] ?? ''); ?>">
                                <i class="fas fa-history mr-1"></i> Lihat Riwayat
                            </button>
                            <div class="text-sm text-gray-500 mt-1">
                                <?php 
                                $lunas_count = $member['lunas_count'] ?? 0;
                                $belum_lunas_count = $member['belum_lunas_count'] ?? 0;
                                echo "Lunas: $lunas_count, Belum: $belum_lunas_count";
                                ?>
                            </div>
                        </td>
                        <td class="py-4 px-6">
                            <div class="flex space-x-2">
                                <!-- Tombol Edit -->
                                <?php if ($can_edit): ?>
                                    <a href="edit-member.php?id=<?php echo $member['id']; ?>" class="text-blue-600 hover:text-blue-800 transition-colors" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                <?php else: ?>
                                    <span class="text-gray-400 cursor-not-allowed tooltip">
                                        <i class="fas fa-edit"></i>
                                        <span class="tooltip-text">Tidak dapat diedit - Member sudah melunasi pembayaran bulan ini</span>
                                    </span>
                                <?php endif; ?>
                                
                                <!-- Tombol Hapus -->
                                <?php if ($can_delete): ?>
                                    <a href="delete-member.php?id=<?php echo $member['id']; ?>" class="text-red-600 hover:text-red-800 transition-colors" title="Hapus" onclick="return confirmDelete(<?php echo $member['id']; ?>, '<?php echo htmlspecialchars($member['nama']); ?>', '<?php echo $member['status']; ?>', '<?php echo $status_pembayaran_bulan_ini; ?>')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                <?php else: ?>
                                    <span class="text-gray-400 cursor-not-allowed tooltip">
                                        <i class="fas fa-trash"></i>
                                        <span class="tooltip-text">Tidak dapat dihapus - Member sudah melunasi pembayaran bulan ini</span>
                                    </span>
                                <?php endif; ?>
                                
                                <!-- Tombol Download Kartu -->
                                <button onclick="cetakKartuMember(<?php echo $member['id']; ?>)" class="text-green-600 hover:text-green-800 transition-colors" title="Download Kartu PDF">
                                    <i class="fas fa-download"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                    </table>
                </div>
                
                <!-- PERBAIKAN: Pagination yang berfungsi -->
                <div class="bg-gray-50 px-6 py-4 border-t border-gray-200">
                    <div class="flex flex-col md:flex-row justify-between items-center space-y-4 md:space-y-0">
                        <div class="text-sm text-gray-600">
                            Menampilkan <?php echo count($members); ?> dari <?php echo $total_records; ?> member
                            (Halaman <?php echo $page; ?> dari <?php echo $total_pages; ?>)
                        </div>
                        <div class="flex space-x-1">
                            <!-- Tombol Previous -->
                            <a href="?page=<?php echo max(1, $page - 1); ?>" 
                               class="pagination-btn px-3 py-1 border border-gray-300 rounded-lg text-gray-600 hover:bg-gray-100 transition-colors <?php echo $page <= 1 ? 'disabled' : ''; ?>"
                               <?php echo $page <= 1 ? 'onclick="return false;"' : ''; ?>>
                                <i class="fas fa-chevron-left"></i>
                            </a>
                            
                            <!-- Tombol Halaman -->
                            <?php 
                            // Tampilkan maksimal 5 halaman di sekitar halaman aktif
                            $start_page = max(1, $page - 2);
                            $end_page = min($total_pages, $page + 2);
                            
                            // Jika di awal, pastikan tampil 5 halaman
                            if ($start_page == 1) {
                                $end_page = min($total_pages, 5);
                            }
                            
                            // Jika di akhir, pastikan tampil 5 halaman
                            if ($end_page == $total_pages) {
                                $start_page = max(1, $total_pages - 4);
                            }
                            
                            for ($i = $start_page; $i <= $end_page; $i++): 
                            ?>
                                <a href="?page=<?php echo $i; ?>" 
                                   class="pagination-btn px-3 py-1 border border-gray-300 rounded-lg text-gray-600 hover:bg-gray-100 transition-colors <?php echo $i == $page ? 'bg-purple-600 text-white border-purple-600' : ''; ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php endfor; ?>
                            
                            <!-- Tombol Next -->
                            <a href="?page=<?php echo min($total_pages, $page + 1); ?>" 
                               class="pagination-btn px-3 py-1 border border-gray-300 rounded-lg text-gray-600 hover:bg-gray-100 transition-colors <?php echo $page >= $total_pages ? 'disabled' : ''; ?>"
                               <?php echo $page >= $total_pages ? 'onclick="return false;"' : ''; ?>>
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Riwayat Pembayaran -->
    <div id="riwayatModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50 modal">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-4xl mx-4 max-h-[90vh] overflow-y-auto">
            <div class="p-6 border-b border-gray-200 flex justify-between items-center">
                <h3 class="text-xl font-bold text-gray-800">Detail Riwayat Pembayaran</h3>
                <button id="closeModal" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <h4 class="font-semibold text-gray-700 mb-4">Informasi Member</h4>
                        <div class="space-y-3">
                            <div>
                                <p class="text-sm text-gray-500">Nama Member</p>
                                <p id="modalNama" class="font-medium text-gray-900"></p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500">ID Kartu Anggota</p>
                                <p id="modalIdKartu" class="font-medium text-gray-900"></p>
                            </div>
                        </div>

                        <h4 class="font-semibold text-gray-700 mt-6 mb-4">Riwayat Pembayaran</h4>
                        <div id="modalRiwayat" class="space-y-3 max-h-60 overflow-y-auto">
                            <!-- Riwayat akan diisi oleh JavaScript -->
                        </div>
                    </div>
                    <div class="flex flex-col items-center">
                        <h4 class="font-semibold text-gray-700 mb-4">QR Code Member</h4>
                        <div id="modalQrCode" class="mb-4 p-4 bg-white border border-gray-200 rounded-lg">
                            <!-- QR Code akan ditampilkan di sini -->
                        </div>
                        <button id="printCardBtn" class="btn-primary text-white px-6 py-2 rounded-lg font-medium transition-all hover:shadow-lg inline-flex items-center">
                            <i class="fas fa-download mr-2"></i> Download Kartu PDF
                        </button>
                    </div>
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

        // Search functionality
        document.getElementById('searchMember').addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            const rows = document.querySelectorAll('tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                if (text.includes(searchTerm)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });

        // FUNGSI BARU: Untuk mencetak kartu member
        function cetakKartuMember(memberId) {
            if (memberId && memberId > 0) {
                // Buka halaman cetak dalam tab baru
                window.open('print-card.php?member_id=' + memberId, '_blank');
            } else {
                alert('ID member tidak valid');
            }
        }

        // Fungsi konfirmasi hapus yang lebih informatif
        function confirmDelete(memberId, memberName, memberStatus, paymentStatus) {
            if (paymentStatus === 'lunas') {
                alert('Member ' + memberName + ' tidak dapat dihapus karena sudah melunasi pembayaran bulan ini.');
                return false;
            }
            
            return confirm('Apakah Anda yakin ingin menghapus member ' + memberName + '?');
        }

        // Modal functionality
        const riwayatModal = document.getElementById('riwayatModal');
        const closeModal = document.getElementById('closeModal');
        const riwayatBtns = document.querySelectorAll('.riwayat-btn');
        const printCardBtn = document.getElementById('printCardBtn');

        // Open modal when riwayat button is clicked
        riwayatBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                const memberId = this.getAttribute('data-member-id');
                const memberNama = this.getAttribute('data-member-nama');
                const memberQr = this.getAttribute('data-member-qr'); // QR code dari database
                
                // Set basic member info
                document.getElementById('modalNama').textContent = memberNama;
                
                // Find the ID Kartu from the table row
                const row = this.closest('tr');
                const idKartu = row.querySelector('td:first-child .font-medium').textContent;
                document.getElementById('modalIdKartu').textContent = idKartu;
                
                // Set QR Code - Gunakan dari database jika ada
                const qrCodeDiv = document.getElementById('modalQrCode');
                
                if (memberQr && memberQr !== '') {
                    // Jika ada QR code di database, tampilkan gambar
                    qrCodeDiv.innerHTML = `<img src="${memberQr}" alt="QR Code" class="w-48 h-48 object-contain">`;
                } else {
                    // Jika tidak ada, generate QR code baru (fallback)
                    qrCodeDiv.innerHTML = '<div id="qrCodeContainer" class="w-48 h-48 flex items-center justify-center"></div>';
                    generateQRCode(memberId, idKartu, memberNama);
                }
                
                // Set print button dengan data member ID
                printCardBtn.setAttribute('data-member-id', memberId);
                
                // Load riwayat pembayaran via AJAX
                loadRiwayatPembayaran(memberId);
                
                // Show modal
                riwayatModal.classList.remove('hidden');
            });
        });

        // FUNGSI BARU: Generate QR Code (fallback)
        function generateQRCode(memberId, idKartu, nama) {
            const qrData = `PARKONE-MEMBER\nID: ${idKartu}\nNama: ${nama}\nMember ID: ${memberId}`;
            
            // Hapus QR code sebelumnya jika ada
            const container = document.getElementById('qrCodeContainer');
            container.innerHTML = '';
            
            // Generate QR code baru
            const qrcode = new QRCode(container, {
                text: qrData,
                width: 160,
                height: 160,
                colorDark: "#000000",
                colorLight: "#ffffff",
                correctLevel: QRCode.CorrectLevel.H
            });
        }

        // Close modal
        closeModal.addEventListener('click', function() {
            riwayatModal.classList.add('hidden');
        });

        // Close modal when clicking outside
        riwayatModal.addEventListener('click', function(e) {
            if (e.target === riwayatModal) {
                riwayatModal.classList.add('hidden');
            }
        });

        // Update fungsi print pada modal
        printCardBtn.addEventListener('click', function() {
            const memberId = this.getAttribute('data-member-id');
            if (memberId && memberId > 0) {
                window.open(`print-card.php?member_id=${memberId}`, '_blank');
            } else {
                alert('ID member tidak valid');
            }
        });

        // Function to load riwayat pembayaran via AJAX
        function loadRiwayatPembayaran(memberId) {
            const riwayatContainer = document.getElementById('modalRiwayat');
            riwayatContainer.innerHTML = '<p class="text-gray-500">Memuat riwayat...</p>';
            
            // Create form data for AJAX request
            const formData = new FormData();
            formData.append('member_id', memberId);
            
            // Send AJAX request
            fetch('get_riwayat.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayRiwayat(data.riwayat);
                } else {
                    riwayatContainer.innerHTML = '<p class="text-red-500">Gagal memuat riwayat pembayaran</p>';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                riwayatContainer.innerHTML = '<p class="text-red-500">Terjadi kesalahan saat memuat data</p>';
            });
        }

        // Function to display riwayat in modal
        function displayRiwayat(riwayat) {
            const riwayatContainer = document.getElementById('modalRiwayat');
            
            if (riwayat.length === 0) {
                riwayatContainer.innerHTML = '<p class="text-gray-500">Tidak ada riwayat pembayaran</p>';
                return;
            }
            
            let html = '';
            riwayat.forEach(item => {
                const tanggal = new Date(item.tanggal_pembayaran).toLocaleDateString('id-ID', {
                    day: '2-digit',
                    month: 'long',
                    year: 'numeric'
                });
                
                const statusClass = item.status === 'lunas' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800';
                const statusText = item.status === 'lunas' ? 'Lunas' : 'Belum Lunas';
                
                html += `
                    <div class="bg-gray-50 p-3 rounded-lg border border-gray-200">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="font-medium text-gray-800">${tanggal}</p>
                                <p class="text-sm text-gray-600">Periode: ${item.periode_tagihan}</p>
                            </div>
                            <span class="px-3 py-1 ${statusClass} text-sm rounded-full font-medium">
                                ${statusText}
                            </span>
                        </div>
                        <div class="mt-2 text-sm text-gray-600">
                            <p>Jumlah: Rp ${parseInt(item.jumlah).toLocaleString('id-ID')}</p>
                            ${item.tunai_dibayar ? `<p>Dibayar: Rp ${parseInt(item.tunai_dibayar).toLocaleString('id-ID')}</p>` : ''}
                        </div>
                    </div>
                `;
            });
            
            riwayatContainer.innerHTML = html;
        }
    </script>
</body>
</html>