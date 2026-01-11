<?php
session_start();

// Cek apakah pengguna sudah login, jika tidak redirect ke halaman login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php");
    exit();
}

// Include file config untuk koneksi database
require_once '../../config.php';

// Gunakan koneksi dari config.php
$pdo = $conn;

// Cek apakah parameter ID ada
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: kelola-member.php?error=invalid_id");
    exit();
}

$member_id = $_GET['id'];

// Ambil data member yang akan dihapus beserta status pembayaran bulan ini
$stmt = $pdo->prepare("
    SELECT m.*, 
           (SELECT status FROM tagihan_member WHERE id_member = m.id AND periode_tagihan = DATE_FORMAT(CURDATE(), '%Y-%m-01')) as status_pembayaran_bulan_ini,
           (SELECT COUNT(*) FROM tagihan_member WHERE id_member = m.id) as total_tagihan
    FROM members m 
    WHERE m.id = ?
");
$stmt->execute([$member_id]);
$member = $stmt->fetch();

// Jika member tidak ditemukan
if (!$member) {
    header("Location: kelola-member.php?error=member_not_found");
    exit();
}

// LOGIKA HAPUS BERDASARKAN TAGIHAN BULAN INI: 
// - Jika status pembayaran BULAN INI LUNAS → tidak bisa hapus
$status_pembayaran_bulan_ini = $member['status_pembayaran_bulan_ini'] ?? 'belum_lunas';

if ($status_pembayaran_bulan_ini === 'lunas') {
    header("Location: kelola-member.php?error=delete_not_allowed&message=Member dengan pembayaran bulan ini lunas tidak dapat dihapus");
    exit();
}

// Ambil data user yang sedang login
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM pengguna WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// FUNGSI untuk mendapatkan path gambar
function getImagePath($gambar) {
    if (empty($gambar)) {
        return null;
    }
    
    if (strpos($gambar, 'http') === 0) {
        return $gambar;
    }
    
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
    
    return '../../' . $gambar;
}

$user_image_path = getImagePath($user['gambar']);

// Proses penghapusan jika form dikonfirmasi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_delete'])) {
    try {
        $pdo->beginTransaction();
        
        // Hapus data tagihan member terlebih dahulu
        $stmt = $pdo->prepare("DELETE FROM tagihan_member WHERE id_member = ?");
        $stmt->execute([$member_id]);
        
        // Hapus data member
        $stmt = $pdo->prepare("DELETE FROM members WHERE id = ?");
        $stmt->execute([$member_id]);
        
        $pdo->commit();
        
        // Hapus file QR code jika ada
        if (!empty($member['qr_code']) && file_exists($member['qr_code'])) {
            unlink($member['qr_code']);
        }
        
        // Redirect dengan pesan sukses
        header("Location: kelola-member.php?success=deleted");
        exit();
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Terjadi kesalahan saat menghapus: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hapus Member - ParkOne</title>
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
        .btn-danger {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }
        .btn-danger:hover {
            background: linear-gradient(135deg, #ee7ef7 0%, #f34158 100%);
        }
        .btn-secondary {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }
        .btn-secondary:hover {
            background: linear-gradient(135deg, #3a9bf7 0%, #00d9e0 100%);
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
                    <a href="kelola-member.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-purple-50 hover:text-purple-600 transition-colors active-section">
                        <i class="fas fa-users mr-3 text-purple-600"></i>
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
                    <h2 class="text-xl font-bold text-gray-800">Hapus Member</h2>
                </div>
            </div>
            
            <div class="flex items-center space-x-4">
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
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4 flex items-center">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <div class="max-w-2xl mx-auto">
                <div class="bg-white rounded-2xl shadow-lg p-6">
                    <div class="text-center mb-6">
                        <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-exclamation-triangle text-red-600 text-2xl"></i>
                        </div>
                        <h3 class="text-xl font-bold text-gray-800 mb-2">Konfirmasi Penghapusan Member</h3>
                        <p class="text-gray-600">Anda akan menghapus data member berikut:</p>
                    </div>

                    <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6">
                        <div class="text-center">
                            <h4 class="font-bold text-red-800 text-lg mb-2"><?php echo htmlspecialchars($member['nama']); ?></h4>
                            <div class="grid grid-cols-2 gap-4 text-sm text-red-700">
                                <div class="text-left">
                                    <p><strong>ID Member:</strong> <?php echo htmlspecialchars($member['id_kartu_anggota']); ?></p>
                                    <p><strong>No. Telepon:</strong> <?php echo htmlspecialchars($member['no_telp'] ?? '-'); ?></p>
                                </div>
                                <div class="text-left">
                                    <p><strong>Tanggal Bergabung:</strong> <?php echo date('d M Y', strtotime($member['tanggal_bergabung'])); ?></p>
                                    <p><strong>Status:</strong> 
                                        <?php if ($member['status'] == 'active'): ?>
                                            <span class="bg-green-100 text-green-800 px-2 py-1 rounded-full text-xs">Aktif</span>
                                        <?php else: ?>
                                            <span class="bg-red-100 text-red-800 px-2 py-1 rounded-full text-xs">Non-Aktif</span>
                                        <?php endif; ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-6">
                        <h4 class="font-bold text-yellow-800 mb-2 flex items-center">
                            <i class="fas fa-exclamation-circle mr-2"></i>
                            Informasi Penghapusan
                        </h4>
                        <ul class="text-yellow-700 text-sm space-y-1">
                            <li>• <?php echo $member['total_tagihan']; ?> data tagihan akan dihapus</li>
                            <li>• Data QR code akan dihapus dari sistem</li>
                            <li>• Tindakan ini tidak dapat dibatalkan</li>
                            <li>• Pastikan member belum melunasi pembayaran bulan <?php echo date('F Y'); ?></li>
                        </ul>
                    </div>

                    <form method="POST" action="">
                        <div class="flex flex-col md:flex-row justify-center space-y-3 md:space-y-0 md:space-x-4">
                            <a href="kelola-member.php" class="btn-secondary text-white px-6 py-3 rounded-lg font-medium transition-all hover:shadow-lg inline-flex items-center justify-center">
                                <i class="fas fa-arrow-left mr-2"></i> Batal & Kembali
                            </a>
                            <button type="submit" name="confirm_delete" value="1" class="btn-danger text-white px-6 py-3 rounded-lg font-medium transition-all hover:shadow-lg inline-flex items-center justify-center">
                                <i class="fas fa-trash mr-2"></i> Ya, Hapus Member
                            </button>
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
    </script>
</body>
</html>