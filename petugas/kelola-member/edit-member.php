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

// Inisialisasi variabel
$error = '';
$success = '';
$payment_error = '';
$payment_success = '';

// Cek apakah parameter ID ada
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: kelola-member.php?error=invalid_id");
    exit();
}

$member_id = $_GET['id'];

// Ambil data member yang akan diedit
$stmt = $pdo->prepare("
    SELECT m.*, 
           (SELECT status FROM tagihan_member WHERE id_member = m.id AND periode_tagihan = DATE_FORMAT(CURDATE(), '%Y-%m-01')) as status_pembayaran_bulan_ini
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

// LOGIKA EDIT BERDASARKAN TAGIHAN BULAN INI: 
// - Jika status pembayaran BULAN INI LUNAS → tidak bisa edit
$status_pembayaran_bulan_ini = $member['status_pembayaran_bulan_ini'] ?? 'belum_lunas';

if ($status_pembayaran_bulan_ini === 'lunas') {
    // Redirect dengan pesan error
    header("Location: kelola-member.php?error=edit_not_allowed&message=Member dengan pembayaran bulan ini lunas tidak dapat diedit");
    exit();
}

// Proses form edit data member dan pembayaran saat disubmit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Jika form edit member disubmit
    if (isset($_POST['edit_member'])) {
        $nama = trim($_POST['nama'] ?? '');
        $no_telp = trim($_POST['no_telp'] ?? '');
        $tanggal_bergabung = $_POST['tanggal_bergabung'] ?? '';
        
        // Validasi input
        if (empty($nama) || empty($no_telp) || empty($tanggal_bergabung)) {
            $error = "Semua field harus diisi!";
        } else {
            // Validasi no telp tidak duplikat (kecuali untuk member ini)
            $stmt = $pdo->prepare("SELECT id FROM members WHERE no_telp = ? AND id != ?");
            $stmt->execute([$no_telp, $member_id]);
            if ($stmt->fetch()) {
                $error = "Nomor telepon sudah terdaftar untuk member lain!";
            } else {
                // Update data member ke database
                try {
                    $pdo->beginTransaction();
                    
                    // Update data member
                    $stmt = $pdo->prepare("
                        UPDATE members 
                        SET nama = ?, no_telp = ?, tanggal_bergabung = ?, diperbarui_pada = NOW()
                        WHERE id = ?
                    ");
                    $stmt->execute([
                        $nama, 
                        $no_telp, 
                        $tanggal_bergabung,
                        $member_id
                    ]);
                    
                    $pdo->commit();
                    
                    // Set success message
                    $success = "Data member berhasil diperbarui!";
                    
                    // Refresh data member
                    $stmt = $pdo->prepare("SELECT * FROM members WHERE id = ?");
                    $stmt->execute([$member_id]);
                    $member = $stmt->fetch();
                    
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $error = "Terjadi kesalahan: " . $e->getMessage();
                }
            }
        }
    }
    
    // Jika form pembayaran disubmit
    if (isset($_POST['bayar_tagihan'])) {
        $tunai_dibayar = floatval($_POST['tunai_dibayar'] ?? 0);
        $periode_bulan_ini = date('Y-m-01'); // Awal bulan berjalan
        
        // Validasi input pembayaran
        if ($tunai_dibayar <= 0) {
            $payment_error = "Jumlah pembayaran tidak valid!";
        } else {
            // Cek apakah tagihan untuk bulan ini sudah ada
            $stmt = $pdo->prepare("SELECT * FROM tagihan_member WHERE id_member = ? AND periode_tagihan = ?");
            $stmt->execute([$member_id, $periode_bulan_ini]);
            $tagihan = $stmt->fetch();
            
            if ($tagihan && $tagihan['status'] === 'lunas') {
                $payment_error = "Tagihan bulan ini sudah lunas!";
            } else {
                // Hitung kembalian
                $biaya = 150000;
                $kembalian = max(0, $tunai_dibayar - $biaya);
                
                // Variabel untuk menyimpan ID tagihan
                $id_tagihan = null;
                
                // Proses pembayaran
                try {
                    $pdo->beginTransaction();
                    
                    if ($tagihan) {
                        // Update tagihan yang sudah ada
                        $stmt = $pdo->prepare("
                            UPDATE tagihan_member 
                            SET status = 'lunas', 
                                tanggal_pembayaran = NOW(),
                                tunai_dibayar = ?,
                                kembalian = ?,
                                fid_pengguna = ?,
                                diperbarui_pada = NOW()
                            WHERE id = ?
                        ");
                        $stmt->execute([
                            $tunai_dibayar,
                            $kembalian,
                            $_SESSION['user_id'],
                            $tagihan['id']
                        ]);
                        $id_tagihan = $tagihan['id']; // Gunakan ID tagihan yang sudah ada
                    } else {
                        // Buat tagihan baru
                        $stmt = $pdo->prepare("
                            INSERT INTO tagihan_member 
                            (id_member, periode_tagihan, jumlah, status, tanggal_pembayaran, tunai_dibayar, kembalian, fid_pengguna)
                            VALUES (?, ?, ?, 'lunas', NOW(), ?, ?, ?)
                        ");
                        $stmt->execute([
                            $member_id,
                            $periode_bulan_ini,
                            $biaya,
                            $tunai_dibayar,
                            $kembalian,
                            $_SESSION['user_id']
                        ]);
                        $id_tagihan = $pdo->lastInsertId(); // Ambil ID tagihan baru
                    }
                    
                    // Update status member menjadi active dan tanggal terakhir bayar
                    $stmt = $pdo->prepare("
                        UPDATE members 
                        SET status = 'active', 
                            terakhir_bayar = CURDATE(),
                            bulan_berjalan = 'lunas',
                            diperbarui_pada = NOW()
                        WHERE id = ?
                    ");
                    $stmt->execute([$member_id]);
                    
                    $pdo->commit();
                    
                    // PERBAIKAN: Redirect ke halaman invoice dengan ID tagihan yang benar
                    if ($id_tagihan) {
                        header('Location: invoice-member.php?id_tagihan=' . $id_tagihan);
                        exit;
                    } else {
                        // Fallback: redirect ke kelola member dengan parameter member ID
                        header('Location: invoice-member.php?id_member=' . $member_id);
                        exit;
                    }
                    
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $payment_error = "Terjadi kesalahan: " . $e->getMessage();
                }
            }
        }
    }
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

// FUNGSI untuk mendapatkan path gambar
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

// DAPATKAN PATH GAMBAR USER YANG BENAR
$user_image_path = getImagePath($user['gambar']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Member - ParkOne</title>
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
        .btn-success {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }
        .btn-success:hover {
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
                    <h2 class="text-xl font-bold text-gray-800">Edit Member</h2>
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
            <!-- Notifikasi -->
            <?php if (!empty($error)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4 flex items-center">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-4 flex items-center">
                    <i class="fas fa-check-circle mr-2"></i>
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($payment_error)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4 flex items-center">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    <?php echo htmlspecialchars($payment_error); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($payment_success)): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-4 flex items-center">
                    <i class="fas fa-check-circle mr-2"></i>
                    <?php echo htmlspecialchars($payment_success); ?>
                </div>
            <?php endif; ?>

            <!-- Informasi Status Member -->
            <div class="bg-white rounded-2xl shadow-lg p-6 mb-6">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center">
                    <div>
                        <h3 class="text-lg font-bold text-gray-800 mb-2">Informasi Status Member</h3>
                        <div class="flex flex-wrap gap-4">
                            <div class="flex items-center">
                                <span class="text-sm text-gray-600 mr-2">ID Member:</span>
                                <span class="font-medium text-gray-800"><?php echo htmlspecialchars($member['id_kartu_anggota']); ?></span>
                            </div>
                            <div class="flex items-center">
                                <span class="text-sm text-gray-600 mr-2">Status:</span>
                                <?php if ($member['status'] == 'active'): ?>
                                    <span class="px-3 py-1 bg-green-100 text-green-800 text-sm rounded-full font-medium">
                                        <i class="fas fa-check-circle mr-1"></i> Aktif
                                    </span>
                                <?php else: ?>
                                    <span class="px-3 py-1 bg-red-100 text-red-800 text-sm rounded-full font-medium">
                                        <i class="fas fa-times-circle mr-1"></i> Non-Aktif
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="flex items-center">
                                <span class="text-sm text-gray-600 mr-2">Pembayaran Bulan <?php echo date('F Y'); ?>:</span>
                                <?php if ($status_pembayaran_bulan_ini == 'lunas'): ?>
                                    <span class="px-3 py-1 bg-green-100 text-green-800 text-sm rounded-full font-medium">
                                        <i class="fas fa-check-circle mr-1"></i> Lunas
                                    </span>
                                <?php else: ?>
                                    <span class="px-3 py-1 bg-red-100 text-red-800 text-sm rounded-full font-medium">
                                        <i class="fas fa-times-circle mr-1"></i> Belum Lunas
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="mt-4 md:mt-0">
                        <?php if ($status_pembayaran_bulan_ini === 'lunas'): ?>
                            <div class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded-lg">
                                <i class="fas fa-exclamation-triangle mr-2"></i>
                                Member dengan pembayaran bulan ini lunas tidak dapat diedit
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Form Edit Member & Pembayaran -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Form Edit Member -->
                <div class="bg-white rounded-2xl shadow-lg p-6">
                    <div class="mb-6 pb-4 border-b border-gray-200">
                        <h3 class="text-lg font-bold text-gray-800 flex items-center">
                            <i class="fas fa-edit mr-2 text-purple-600"></i>
                            Edit Informasi Member
                        </h3>
                    </div>

                    <form method="POST" action="">
                        <input type="hidden" name="edit_member" value="1">
                        <div class="space-y-4 mb-6">
                            <!-- Nama Lengkap -->
                            <div class="form-group">
                                <label for="nama" class="block text-sm font-medium text-gray-700 mb-2">
                                    <i class="fas fa-user mr-1 text-gray-500"></i> Nama Lengkap
                                </label>
                                <input type="text" id="nama" name="nama" value="<?php echo htmlspecialchars($member['nama']); ?>" 
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg input-focus focus:outline-none" 
                                    required placeholder="Masukkan nama lengkap" 
                                    <?php echo ($status_pembayaran_bulan_ini === 'lunas') ? 'disabled' : ''; ?>>
                            </div>

                            <!-- Nomor Telepon -->
                            <div class="form-group">
                                <label for="no_telp" class="block text-sm font-medium text-gray-700 mb-2">
                                    <i class="fas fa-phone mr-1 text-gray-500"></i> Nomor Telepon
                                </label>
                                <input type="text" id="no_telp" name="no_telp" value="<?php echo htmlspecialchars($member['no_telp']); ?>" 
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg input-focus focus:outline-none" 
                                    required placeholder="Contoh: 081234567890"
                                    <?php echo ($status_pembayaran_bulan_ini === 'lunas') ? 'disabled' : ''; ?>>
                            </div>

                            <!-- Tanggal Bergabung -->
                            <div class="form-group">
                                <label for="tanggal_bergabung" class="block text-sm font-medium text-gray-700 mb-2">
                                    <i class="fas fa-calendar-alt mr-1 text-gray-500"></i> Tanggal Bergabung
                                </label>
                                <input type="date" id="tanggal_bergabung" name="tanggal_bergabung" 
                                    value="<?php echo htmlspecialchars($member['tanggal_bergabung']); ?>" 
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg input-focus focus:outline-none" 
                                    required
                                    <?php echo ($status_pembayaran_bulan_ini === 'lunas') ? 'disabled' : ''; ?>>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="flex flex-col md:flex-row justify-between items-center pt-6 border-t border-gray-200">
                            <a href="kelola-member.php" class="btn-secondary text-white px-6 py-2 rounded-lg font-medium transition-all hover:shadow-lg inline-flex items-center mb-4 md:mb-0">
                                <i class="fas fa-arrow-left mr-2"></i> Kembali ke Daftar Member
                            </a>
                            <div class="flex space-x-3">
                                <button type="button" onclick="resetForm()" class="px-6 py-2 border border-gray-300 text-gray-700 rounded-lg font-medium hover:bg-gray-50 transition-colors inline-flex items-center"
                                    <?php echo ($status_pembayaran_bulan_ini === 'lunas') ? 'disabled' : ''; ?>>
                                    <i class="fas fa-undo mr-2"></i> Reset
                                </button>
                                <button type="submit" class="btn-primary text-white px-6 py-2 rounded-lg font-medium transition-all hover:shadow-lg inline-flex items-center" 
                                    <?php echo ($status_pembayaran_bulan_ini === 'lunas') ? 'disabled' : ''; ?>>
                                    <i class="fas fa-save mr-2"></i> Perbarui Data Member
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Form Pembayaran -->
                <?php if ($status_pembayaran_bulan_ini !== 'lunas'): ?>
                <div class="bg-white rounded-2xl shadow-lg p-6">
                    <div class="mb-6 pb-4 border-b border-gray-200">
                        <h3 class="text-lg font-bold text-gray-800 flex items-center">
                            <i class="fas fa-money-bill-wave mr-2 text-purple-600"></i>
                            Pembayaran Tagihan Bulan <?php echo date('F Y'); ?>
                        </h3>
                        <p class="text-sm text-gray-600 mt-2">Biaya tagihan: Rp 150.000 per bulan</p>
                    </div>

                    <form method="POST" action="">
                        <input type="hidden" name="bayar_tagihan" value="1">
                        
                        <div class="space-y-4">
                            <div>
                                <label for="tunai_dibayar" class="block text-sm font-medium text-gray-700 mb-2">
                                    Jumlah Pembayaran (Rp)
                                </label>
                                <input type="number" 
                                       id="tunai_dibayar" 
                                       name="tunai_dibayar" 
                                       min="150000" 
                                       step="5000" 
                                       value="150000"
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg input-focus focus:outline-none"
                                       required>
                            </div>
                            
                            <div class="p-4 bg-blue-50 rounded-lg border border-blue-200">
                                <h4 class="font-semibold text-blue-800 mb-2">Informasi Pembayaran</h4>
                                <div class="space-y-2">
                                    <div class="flex justify-between">
                                        <span class="text-blue-700">Biaya Tagihan:</span>
                                        <span class="font-medium text-blue-800">Rp 150.000</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-blue-700">Dibayar:</span>
                                        <span id="display_dibayar" class="font-medium text-blue-800">Rp 150.000</span>
                                    </div>
                                    <div class="flex justify-between border-t border-blue-200 pt-2">
                                        <span class="text-blue-700 font-semibold">Kembalian:</span>
                                        <span id="display_kembalian" class="font-bold text-blue-800">Rp 0</span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="p-3 bg-green-50 rounded-lg border border-green-200">
                                <p id="status_text" class="text-sm text-green-700 flex items-center">
                                    <i class="fas fa-check-circle mr-2"></i>
                                    <span class="font-medium">Status: Akan menjadi Lunas untuk bulan <?php echo date('F Y'); ?></span>
                                </p>
                            </div>
                            
                            <button type="submit" class="btn-success text-white px-6 py-3 rounded-lg font-medium transition-all hover:shadow-lg inline-flex items-center w-full justify-center text-lg">
                                <i class="fas fa-credit-card mr-2"></i> Bayar Tagihan Bulan Ini
                            </button>
                        </div>
                    </form>
                </div>
                <?php else: ?>
                <div class="bg-white rounded-2xl shadow-lg p-6">
                    <div class="text-center py-8">
                        <i class="fas fa-check-circle text-4xl text-green-300 mb-4"></i>
                        <h3 class="text-lg font-bold text-gray-800 mb-2">Pembayaran Sudah Lunas</h3>
                        <p class="text-gray-500">Member ini sudah melunasi pembayaran untuk bulan <?php echo date('F Y'); ?></p>
                        <p class="text-sm text-gray-400 mt-2">Tagihan berikutnya: <?php echo date('F Y', strtotime('+1 month')); ?></p>
                    </div>
                </div>
                <?php endif; ?>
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

        // Fungsi untuk reset form ke nilai awal
        function resetForm() {
            document.getElementById('nama').value = '<?php echo htmlspecialchars($member['nama']); ?>';
            document.getElementById('no_telp').value = '<?php echo htmlspecialchars($member['no_telp']); ?>';
            document.getElementById('tanggal_bergabung').value = '<?php echo htmlspecialchars($member['tanggal_bergabung']); ?>';
        }

        // Fungsi untuk menghitung kembalian dan status pembayaran secara real-time
        const tunaiInput = document.getElementById('tunai_dibayar');
        const displayDibayar = document.getElementById('display_dibayar');
        const displayKembalian = document.getElementById('display_kembalian');
        const statusText = document.getElementById('status_text');

        if (tunaiInput) {
            tunaiInput.addEventListener('input', function() {
                const biaya = 150000;
                const tunaiDibayar = parseFloat(this.value) || 0;
                const kembalian = Math.max(0, tunaiDibayar - biaya);
                
                // Update display
                displayDibayar.textContent = 'Rp ' + tunaiDibayar.toLocaleString('id-ID');
                displayKembalian.textContent = 'Rp ' + kembalian.toLocaleString('id-ID');
                
                // Update status
                if (tunaiDibayar >= biaya) {
                    statusText.innerHTML = '<i class="fas fa-check-circle mr-2"></i><span class="font-medium">Status: Akan menjadi Lunas untuk bulan <?php echo date('F Y'); ?></span>';
                    statusText.className = 'text-sm text-green-700 flex items-center';
                } else {
                    statusText.innerHTML = '<i class="fas fa-exclamation-circle mr-2"></i><span class="font-medium">Status: Pembayaran belum cukup</span>';
                    statusText.className = 'text-sm text-red-700 flex items-center';
                }
            });

            // Trigger perhitungan saat halaman dimuat
            tunaiInput.dispatchEvent(new Event('input'));
        }
    </script>
</body>
</html>