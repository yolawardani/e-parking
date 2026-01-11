<?php
session_start();

// Cek apakah pengguna sudah login, jika tidak redirect ke halaman login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php");
    exit();
}

// Include file config untuk koneksi database
require_once '../../config.php';

// Include library QR Code
require_once '../../vendor/autoload.php'; // Pastikan path ke autoload.php benar

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

// Gunakan koneksi dari config.php
$pdo = $conn;

// Inisialisasi variabel
$error = '';
$success = '';

// Generate ID Kartu Anggota
function generateMemberId($pdo) {
    $stmt = $pdo->query("SELECT id FROM members ORDER BY id DESC LIMIT 1");
    $lastMember = $stmt->fetch();
    
    $nextId = 1;
    if ($lastMember) {
        $nextId = $lastMember['id'] + 1;
    }
    
    return 'MB' . str_pad($nextId, 5, '0', STR_PAD_LEFT);
}

// Generate dan simpan QR Code menggunakan library chillerlan/php-qrcode
function generateQRCode($id_kartu_anggota) {
    // Pastikan folder uploads/qrcodes ada
    $qrCodeDir = 'uploads/qrcodes/';
    if (!is_dir($qrCodeDir)) {
        mkdir($qrCodeDir, 0777, true);
    }
    
    $qrCodePath = $qrCodeDir . $id_kartu_anggota . '.png';
    
    try {
        // Konfigurasi QR Code
        $options = new QROptions([
            'version'          => 5,
            'outputType'       => QRCode::OUTPUT_IMAGE_PNG,
            'eccLevel'         => QRCode::ECC_L,
            'scale'            => 5,
            'imageBase64'      => false,
            'imageTransparent' => false,
        ]);
        
        // Generate QR Code
        $qrcode = new QRCode($options);
        $qrcode->render($id_kartu_anggota, $qrCodePath);
        
        return $qrCodePath;
        
    } catch (Exception $e) {
        // Fallback: buat gambar sederhana jika library tidak berfungsi
        error_log("QR Code generation failed: " . $e->getMessage());
        
        $width = 300;
        $height = 300;
        
        // Buat gambar placeholder
        $image = imagecreate($width, $height);
        
        // Warna background putih
        $white = imagecolorallocate($image, 255, 255, 255);
        // Warna teks hitam
        $black = imagecolorallocate($image, 0, 0, 0);
        
        // Isi background
        imagefill($image, 0, 0, $white);
        
        // Tambahkan teks ID Member
        $text = $id_kartu_anggota;
        $font = 5; // Font built-in GD
        $text_width = imagefontwidth($font) * strlen($text);
        $text_height = imagefontheight($font);
        
        $x = ($width - $text_width) / 2;
        $y = ($height - $text_height) / 2;
        
        imagestring($image, $font, $x, $y, $text, $black);
        
        // Simpan gambar
        imagepng($image, $qrCodePath);
        imagedestroy($image);
        
        return $qrCodePath;
    }
}

// Proses form saat disubmit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $no_telp = trim($_POST['no_telp'] ?? '');
    $tanggal_bergabung = $_POST['tanggal_bergabung'] ?? '';
    $tunai_dibayar = floatval($_POST['tunai_dibayar'] ?? 0);
    
    // Validasi input
    if (empty($nama) || empty($no_telp) || empty($tanggal_bergabung)) {
        $error = "Semua field harus diisi!";
    } else {
        // Validasi no telp tidak duplikat
        $stmt = $pdo->prepare("SELECT id FROM members WHERE no_telp = ?");
        $stmt->execute([$no_telp]);
        if ($stmt->fetch()) {
            $error = "Nomor telepon sudah terdaftar!";
        } else {
            // Hitung kembalian
            $biaya = 150000;
            $kembalian = max(0, $tunai_dibayar - $biaya);
            
            // Tentukan status berdasarkan pembayaran
            $status = ($tunai_dibayar >= $biaya) ? 'active' : 'non-active';
            
            // Generate ID Kartu Anggota
            $id_kartu_anggota = generateMemberId($pdo);
            
            // Generate QR Code
            $qrCodePath = generateQRCode($id_kartu_anggota);
            
            // Simpan data member ke database
            try {
                $pdo->beginTransaction();
                
                // Cek apakah field qr_code ada di tabel
                $stmtCheck = $pdo->query("SHOW COLUMNS FROM members LIKE 'qr_code'");
                $qrCodeFieldExists = $stmtCheck->fetch();
                
                if ($qrCodeFieldExists) {
                    // Insert ke tabel members dengan field qr_code (tanpa plat_nomor dan jenis_kendaraan)
                    $stmt = $pdo->prepare("
                        INSERT INTO members 
                        (id_kartu_anggota, nama, no_telp, tanggal_bergabung, status, fid_pengguna, qr_code) 
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $id_kartu_anggota, 
                        $nama, 
                        $no_telp, 
                        $tanggal_bergabung, 
                        $status,
                        $_SESSION['user_id'], // ID pengguna yang sedang login
                        $qrCodePath // Path QR Code
                    ]);
                } else {
                    // Insert ke tabel members tanpa field qr_code (tanpa plat_nomor dan jenis_kendaraan)
                    $stmt = $pdo->prepare("
                        INSERT INTO members 
                        (id_kartu_anggota, nama, no_telp, tanggal_bergabung, status, fid_pengguna) 
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $id_kartu_anggota, 
                        $nama, 
                        $no_telp, 
                        $tanggal_bergabung, 
                        $status,
                        $_SESSION['user_id'] // ID pengguna yang sedang login
                    ]);
                }
                
                $id_member = $pdo->lastInsertId();
                
                // Jika pembayaran lunas, buat record di tagihan_member
                if ($status === 'active') {
                    $stmt = $pdo->prepare("
                        INSERT INTO tagihan_member 
                        (id_member, periode_tagihan, jumlah, status, tanggal_pembayaran, tunai_dibayar, kembalian, fid_pengguna) 
                        VALUES (?, ?, ?, 'lunas', NOW(), ?, ?, ?)
                    ");
                    $stmt->execute([
                        $id_member,
                        date('Y-m-01', strtotime($tanggal_bergabung)), // Periode tagihan: tanggal 1 bulan bergabung
                        150000,
                        $tunai_dibayar,
                        $kembalian,
                        $_SESSION['user_id'] // ID pengguna yang sedang login
                    ]);
                }
                
                // Di bagian setelah pembayaran berhasil di add-member.php:
// GANTI kode ini: // MENJADI:

            $pdo->commit();

            // Redirect ke halaman invoice
            header('Location: invoice-member.php?id_member=' . $id_member);
            exit;
                
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Terjadi kesalahan: " . $e->getMessage();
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

// DAPATKAN PATH GAMBAR USER YANG BENAR
$user_image_path = getImagePath($user['gambar']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Member - ParkOne</title>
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
                    <h2 class="text-xl font-bold text-gray-800">Tambah Member Baru</h2>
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

            <!-- Form Tambah Member -->
            <div class="bg-white rounded-2xl shadow-lg p-6 mb-6">
                <div class="mb-6 pb-4 border-b border-gray-200">
                    <h3 class="text-lg font-bold text-gray-800 flex items-center">
                        <i class="fas fa-id-card mr-2 text-purple-600"></i>
                        Informasi Member
                    </h3>
                </div>

                <form method="POST" action="">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                        <!-- Nama Lengkap -->
                        <div class="form-group">
                            <label for="nama" class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-user mr-1 text-gray-500"></i> Nama Lengkap
                            </label>
                            <input type="text" id="nama" name="nama" value="<?php echo htmlspecialchars($_POST['nama'] ?? ''); ?>" 
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg input-focus focus:outline-none" 
                                required placeholder="Masukkan nama lengkap">
                        </div>

                        <!-- Nomor Telepon -->
                        <div class="form-group">
                            <label for="no_telp" class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-phone mr-1 text-gray-500"></i> Nomor Telepon
                            </label>
                            <input type="text" id="no_telp" name="no_telp" value="<?php echo htmlspecialchars($_POST['no_telp'] ?? ''); ?>" 
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg input-focus focus:outline-none" 
                                required placeholder="Contoh: 081234567890">
                        </div>

                        <!-- Tanggal Bergabung -->
                        <div class="form-group">
                            <label for="tanggal_bergabung" class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-calendar-alt mr-1 text-gray-500"></i> Tanggal Bergabung
                            </label>
                            <input type="date" id="tanggal_bergabung" name="tanggal_bergabung" 
                                value="<?php echo htmlspecialchars($_POST['tanggal_bergabung'] ?? date('Y-m-d')); ?>" 
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg input-focus focus:outline-none" required>
                        </div>

                        <!-- Pembayaran -->
                        <div class="form-group">
                            <label for="tunai_dibayar" class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-money-bill-wave mr-1 text-gray-500"></i> Pembayaran (Rp)
                            </label>
                            <input type="number" id="tunai_dibayar" name="tunai_dibayar" min="0" step="5000" 
                                value="<?php echo htmlspecialchars($_POST['tunai_dibayar'] ?? '0'); ?>" 
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg input-focus focus:outline-none" 
                                placeholder="Masukkan jumlah pembayaran">
                            
                            <!-- Informasi Pembayaran -->
                            <div class="mt-4 p-4 bg-gray-50 rounded-lg border border-gray-200">
                                <p class="text-lg font-bold text-purple-600 mb-2">Biaya Member: Rp 150.000</p>
                                <p id="kembalian-text" class="text-gray-700 mb-2">Kembalian: Rp 0</p>
                                <p id="status-text" class="text-gray-700">Status: 
                                    <span class="px-3 py-1 bg-red-100 text-red-800 text-sm rounded-full font-medium">
                                        <i class="fas fa-times-circle mr-1"></i> Non-Aktif
                                    </span>
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex flex-col md:flex-row justify-between items-center pt-6 border-t border-gray-200">
                        <a href="kelola-member.php" class="btn-secondary text-white px-6 py-2 rounded-lg font-medium transition-all hover:shadow-lg inline-flex items-center mb-4 md:mb-0">
                            <i class="fas fa-arrow-left mr-2"></i> Kembali ke Daftar Member
                        </a>
                        <button type="submit" class="btn-primary text-white px-6 py-2 rounded-lg font-medium transition-all hover:shadow-lg inline-flex items-center">
                            <i class="fas fa-save mr-2"></i> Simpan Member
                        </button>
                    </div>
                </form>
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

        // Fungsi untuk menghitung kembalian dan status secara real-time
        document.getElementById('tunai_dibayar').addEventListener('input', function() {
            const biaya = 150000;
            const tunaiDibayar = parseFloat(this.value) || 0;
            const kembalian = Math.max(0, tunaiDibayar - biaya);
            const status = tunaiDibayar >= biaya ? 'Aktif' : 'Non-Aktif';
            const statusClass = tunaiDibayar >= biaya ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800';
            const statusIcon = tunaiDibayar >= biaya ? 'fa-check-circle' : 'fa-times-circle';
            
            document.getElementById('kembalian-text').textContent = 'Kembalian: Rp ' + kembalian.toLocaleString('id-ID');
            document.getElementById('status-text').innerHTML = 'Status: <span class="px-3 py-1 ' + statusClass + ' text-sm rounded-full font-medium"><i class="fas ' + statusIcon + ' mr-1"></i> ' + status + '</span>';
        });

        // Trigger perhitungan saat halaman dimuat
        document.getElementById('tunai_dibayar').dispatchEvent(new Event('input'));
    </script>
</body>
</html>