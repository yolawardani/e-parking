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

// FUNGSI SAMA SEPERTI DI KELOLA-MEMBER.PHP UNTUK MENDAPATKAN PATH GAMBAR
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

// Proses data scan jika ada
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['kode_member'])) {
        $kode_member = $_POST['kode_member'];
        
        // Validasi member untuk tapout
        $stmt = $pdo->prepare("
            SELECT m.*, 
                   (SELECT COUNT(*) FROM transaksi_parkir tp 
                    WHERE tp.fid_member = m.id AND tp.waktu_keluar IS NULL) as transaksi_aktif,
                   (SELECT COUNT(*) FROM tagihan_member tm 
                    WHERE tm.id_member = m.id AND tm.status = 'belum_lunas' 
                    AND tm.periode_tagihan = DATE_FORMAT(NOW(), '%Y-%m-01')) as tagihan_bulan_ini
            FROM members m 
            WHERE m.id_kartu_anggota = ?
        ");
        $stmt->execute([$kode_member]);
        $member = $stmt->fetch();
        
        if ($member) {
            // Cek status member
            if ($member['status'] != 'active') {
                $error = "Member dengan kode '$kode_member' tidak aktif.";
            }
            // Cek apakah sudah tap in (ada transaksi aktif)
            elseif ($member['transaksi_aktif'] == 0) {
                $error = "Member dengan kode '$kode_member' belum tap in. Tidak bisa tap out.";
            }
            // Cek tagihan bulan ini
            elseif ($member['tagihan_bulan_ini'] > 0) {
                $error = "Member dengan kode '$kode_member' memiliki tagihan yang belum lunas. Tidak bisa tap out.";
            }
            else {
                // Jika semua valid, redirect ke halaman konfirmasi tapout
                header("Location: tapout_member.php?member_id=" . $member['id']);
                exit();
            }
        } else {
            $error = "Member dengan kode '$kode_member' tidak ditemukan.";
        }
    }
    
    // Handle scan dari kamera (data QR code yang dikirim dari JavaScript)
    if (isset($_POST['qr_data'])) {
        $kode_member = $_POST['qr_data'];
        
        // Validasi member untuk tapout (sama seperti di atas)
        $stmt = $pdo->prepare("
            SELECT m.*, 
                   (SELECT COUNT(*) FROM transaksi_parkir tp 
                    WHERE tp.fid_member = m.id AND tp.waktu_keluar IS NULL) as transaksi_aktif,
                   (SELECT COUNT(*) FROM tagihan_member tm 
                    WHERE tm.id_member = m.id AND tm.status = 'belum_lunas' 
                    AND tm.periode_tagihan = DATE_FORMAT(NOW(), '%Y-%m-01')) as tagihan_bulan_ini
            FROM members m 
            WHERE m.id_kartu_anggota = ?
        ");
        $stmt->execute([$kode_member]);
        $member = $stmt->fetch();
        
        if ($member) {
            // Cek status member
            if ($member['status'] != 'active') {
                $error = "Member dengan kode '$kode_member' tidak aktif.";
            }
            // Cek apakah sudah tap in (ada transaksi aktif)
            elseif ($member['transaksi_aktif'] == 0) {
                $error = "Member dengan kode '$kode_member' belum tap in. Tidak bisa tap out.";
            }
            // Cek tagihan bulan ini
            elseif ($member['tagihan_bulan_ini'] > 0) {
                $error = "Member dengan kode '$kode_member' memiliki tagihan yang belum lunas. Tidak bisa tap out.";
            }
            else {
                // Jika semua valid, redirect ke halaman konfirmasi tapout
                header("Location: tapout_member.php?member_id=" . $member['id']);
                exit();
            }
        } else {
            $error = "Member dengan kode '$kode_member' tidak ditemukan.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scan Kartu Member - ParkOne</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Tambahkan library jsQR untuk membaca QR code -->
    <script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js"></script>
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
        .btn-scan {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }
        .btn-scan:hover {
            background: linear-gradient(135deg, #3a9bf7 0%, #00d9e0 100%);
        }
        
        .input-scan {
            transition: all 0.3s ease;
            border: 2px solid #e2e8f0;
        }
        
        .input-scan:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .status-indicator {
            display: inline-block;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            margin-right: 8px;
        }
        
        .status-active {
            background-color: #10b981;
        }
        
        .status-inactive {
            background-color: #ef4444;
        }

        .scanner-placeholder {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 15px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: white;
            min-height: 300px;
        }

        .scanner-container {
            position: relative;
            width: 100%;
            max-width: 500px;
            margin: 0 auto;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .scanner-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            pointer-events: none;
            z-index: 10;
        }

        .scanner-frame {
            width: 70%;
            height: 70%;
            border: 3px solid #00f2fe;
            border-radius: 10px;
            background: rgba(0, 242, 254, 0.1);
            position: relative;
            overflow: hidden;
        }

        .scanner-frame::before, .scanner-frame::after {
            content: '';
            position: absolute;
            width: 30px;
            height: 30px;
            border: 3px solid #00f2fe;
        }

        .scanner-frame::before {
            top: -3px;
            left: -3px;
            border-right: none;
            border-bottom: none;
            border-top-left-radius: 10px;
        }

        .scanner-frame::after {
            bottom: -3px;
            right: -3px;
            border-left: none;
            border-top: none;
            border-bottom-right-radius: 10px;
        }

        .scanner-line {
            position: absolute;
            width: 90%;
            height: 3px;
            background: #00f2fe;
            box-shadow: 0 0 10px #00f2fe;
            animation: scanLine 2s linear infinite;
            border-radius: 3px;
            left: 5%;
        }

        @keyframes scanLine {
            0% { top: 0%; }
            100% { top: 100%; }
        }

        .flash {
            animation: flashEffect 0.5s;
        }

        @keyframes flashEffect {
            0% { background-color: rgba(255, 255, 255, 0.7); }
            100% { background-color: transparent; }
        }

        .scan-success {
            background-color: rgba(16, 185, 129, 0.2);
            border: 2px solid #10b981;
        }

        .video-container {
            border-radius: 15px;
            overflow: hidden;
            width: 100%;
            height: 300px;
            background: #f8fafc;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }

        #video {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transform: scaleX(1); /* Untuk memastikan tidak ada mirror effect */
        }

        /* Perbaikan untuk tampilan mobile */
        @media (max-width: 768px) {
            .scanner-container {
                max-width: 100%;
            }
            
            .scanner-frame {
                width: 80%;
                height: 60%;
            }
        }

        /* Loading state untuk kamera */
        .camera-loading {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: white;
        }

        .loading-spinner {
            border: 3px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top: 3px solid #fff;
            width: 30px;
            height: 30px;
            animation: spin 1s linear infinite;
            margin-bottom: 10px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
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
                    <h2 class="text-xl font-bold text-gray-800">Scan Kartu Member - Tap Out</h2>
                    <p class="text-sm text-gray-600">Scan QR Code untuk proses tap out member</p>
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

        <!-- Scan Content -->
        <div class="flex-1 p-6 overflow-y-auto">
            <!-- Notifikasi -->
            <?php if (isset($error)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-6 flex items-center">
                    <i class="fas fa-exclamation-triangle mr-3"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <!-- Scanner Section -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Scanner Options -->
                <div class="bg-white rounded-2xl shadow-lg p-6">
                    <div class="text-center mb-6">
                        <h3 class="text-xl font-bold text-gray-800">Scan QR Code Kartu Member</h3>
                        <p class="text-gray-600 mt-2">Gunakan kamera untuk scan QR code member</p>
                    </div>

                    <!-- Scanner Container -->
                    <div class="scanner-container mb-4">
                        <div class="scanner-placeholder" id="cameraPlaceholder">
                            <i class="fas fa-camera text-4xl mb-3"></i>
                            <p class="text-lg font-medium">Scanner Kamera</p>
                            <p class="text-sm opacity-80 mt-2">Klik tombol di bawah untuk membuka kamera</p>
                        </div>

                        <div id="cameraPreview" class="hidden">
                            <div class="video-container">
                                <video id="video" autoplay playsinline></video>
                                <div class="scanner-overlay">
                                    <div class="scanner-frame">
                                        <div class="scanner-line"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <canvas id="canvas" class="hidden"></canvas>
                    </div>

                    <div class="text-center space-y-3">
                        <button id="startCamera" class="w-full btn-scan text-white px-6 py-3 rounded-lg font-medium transition-all hover:shadow-lg">
                            <i class="fas fa-play mr-2"></i> Buka Kamera
                        </button>
                        <button id="stopCamera" class="w-full bg-gray-500 text-white px-6 py-3 rounded-lg font-medium transition-all hover:bg-gray-600 hover:shadow-lg hidden">
                            <i class="fas fa-stop mr-2"></i> Matikan Kamera
                        </button>
                    </div>

                    <!-- Scanner Status -->
                    <div id="cameraStatus" class="mt-4 text-center text-sm"></div>
                    
                    <!-- Form untuk submit hasil scan -->
                    <form method="POST" action="scan.php" id="qrForm" class="hidden">
                        <input type="hidden" name="qr_data" id="qrData">
                    </form>
                </div>
                
                <!-- Manual Input Section -->
                <div class="bg-white rounded-2xl shadow-lg p-6">
                    <div class="text-center mb-6">
                        <h3 class="text-xl font-bold text-gray-800">Input Manual Kode Member</h3>
                        <p class="text-gray-600 mt-2">Gunakan scanner USB atau input kode manual</p>
                    </div>
                    
                    <form method="POST" action="scan.php" class="space-y-4">
                        <div>
                            <label for="kode_member" class="block text-sm font-medium text-gray-700 mb-2">
                                Kode Member
                            </label>
                            <input type="text" name="kode_member" id="kode_member" 
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg input-scan focus:outline-none" 
                                   placeholder="Scan dengan USB scanner atau ketik manual" 
                                   required
                                   autocomplete="off">
                            <p class="text-xs text-gray-500 mt-1">Tekan Enter setelah scan atau input kode</p>
                        </div>
                        
                        <button type="submit" class="w-full btn-primary text-white px-6 py-3 rounded-lg font-medium transition-all hover:shadow-lg">
                            <i class="fas fa-search mr-2"></i> Proses Tap Out
                        </button>
                    </form>
                    
                    <!-- Quick Info -->
                    <div class="mt-6 p-4 bg-blue-50 rounded-lg">
                        <h4 class="font-medium text-blue-800 mb-2">Informasi Tap Out Member:</h4>
                        <ul class="text-sm text-blue-700 space-y-1">
                            <li><span class="status-indicator status-active"></span> Member aktif & tagihan lunas</li>
                            <li><span class="status-indicator status-inactive"></span> Sudah melakukan tap in sebelumnya</li>
                            <li>✅ Gratis parkir untuk member</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mt-8">
                <a href="../kelola-member/kelola-member.php" class="bg-white rounded-2xl shadow-lg p-6 card-hover flex items-center text-center transition-all hover:shadow-xl">
                    <div class="flex items-center w-full">
                        <div class="w-12 h-12 rounded-full bg-purple-100 flex items-center justify-center mr-4">
                            <i class="fas fa-users text-purple-600 text-xl"></i>
                        </div>
                        <div class="text-left">
                            <h3 class="text-lg font-bold text-gray-800">Kelola Member</h3>
                            <p class="text-gray-600 text-sm">Lihat dan kelola data member</p>
                        </div>
                    </div>
                </a>
                
                <a href="../kelola-member/add-member.php" class="bg-white rounded-2xl shadow-lg p-6 card-hover flex items-center text-center transition-all hover:shadow-xl">
                    <div class="flex items-center w-full">
                        <div class="w-12 h-12 rounded-full bg-green-100 flex items-center justify-center mr-4">
                            <i class="fas fa-user-plus text-green-600 text-xl"></i>
                        </div>
                        <div class="text-left">
                            <h3 class="text-lg font-bold text-gray-800">Tambah Member</h3>
                            <p class="text-gray-600 text-sm">Tambah member baru</p>
                        </div>
                    </div>
                </a>
                
                <a href="../laporan.php" class="bg-white rounded-2xl shadow-lg p-6 card-hover flex items-center text-center transition-all hover:shadow-xl">
                    <div class="flex items-center w-full">
                        <div class="w-12 h-12 rounded-full bg-orange-100 flex items-center justify-center mr-4">
                            <i class="fas fa-chart-bar text-orange-600 text-xl"></i>
                        </div>
                        <div class="text-left">
                            <h3 class="text-lg font-bold text-gray-800">Laporan</h3>
                            <p class="text-gray-600 text-sm">Lihat laporan transaksi</p>
                        </div>
                    </div>
                </a>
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

        // Scanner functionality
        const startCameraBtn = document.getElementById('startCamera');
        const stopCameraBtn = document.getElementById('stopCamera');
        const cameraPreview = document.getElementById('cameraPreview');
        const cameraPlaceholder = document.getElementById('cameraPlaceholder');
        const video = document.getElementById('video');
        const canvas = document.getElementById('canvas');
        const cameraStatus = document.getElementById('cameraStatus');
        const qrForm = document.getElementById('qrForm');
        const qrData = document.getElementById('qrData');

        let stream = null;
        let scanning = false;

        startCameraBtn.addEventListener('click', async function() {
            try {
                // Tampilkan loading state
                cameraPlaceholder.innerHTML = `
                    <div class="camera-loading">
                        <div class="loading-spinner"></div>
                        <p>Mengakses kamera...</p>
                    </div>
                `;
                
                stream = await navigator.mediaDevices.getUserMedia({ 
                    video: { 
                        facingMode: 'environment', // Prefer rear camera
                        width: { ideal: 1280 },
                        height: { ideal: 720 }
                    } 
                });
                
                video.srcObject = stream;
                cameraPlaceholder.classList.add('hidden');
                cameraPreview.classList.remove('hidden');
                startCameraBtn.classList.add('hidden');
                stopCameraBtn.classList.remove('hidden');
                cameraStatus.textContent = 'Kamera aktif - Arahkan QR code ke area scanner';
                cameraStatus.className = 'mt-4 text-center text-sm text-green-600';
                
                // Tunggu video siap sebelum mulai scanning
                video.addEventListener('loadedmetadata', function() {
                    // Start QR code scanning
                    startQRScanning();
                });
                
            } catch (err) {
                console.error('Error accessing camera:', err);
                cameraPlaceholder.innerHTML = `
                    <i class="fas fa-camera-slash text-4xl mb-3"></i>
                    <p class="text-lg font-medium">Gagal Mengakses Kamera</p>
                    <p class="text-sm opacity-80 mt-2">${getErrorMessage(err)}</p>
                `;
                cameraPlaceholder.classList.remove('hidden');
                cameraStatus.textContent = 'Error: ' + getErrorMessage(err);
                cameraStatus.className = 'mt-4 text-center text-sm text-red-600';
            }
        });

        stopCameraBtn.addEventListener('click', stopCamera);

        function stopCamera() {
            if (stream) {
                stream.getTracks().forEach(track => track.stop());
                stream = null;
            }
            cameraPreview.classList.add('hidden');
            cameraPlaceholder.innerHTML = `
                <i class="fas fa-camera text-4xl mb-3"></i>
                <p class="text-lg font-medium">Scanner Kamera</p>
                <p class="text-sm opacity-80 mt-2">Klik tombol di bawah untuk membuka kamera</p>
            `;
            cameraPlaceholder.classList.remove('hidden');
            startCameraBtn.classList.remove('hidden');
            stopCameraBtn.classList.add('hidden');
            scanning = false;
            cameraStatus.textContent = '';
        }

        function startQRScanning() {
            scanning = true;
            
            function tick() {
                if (!scanning) return;
                
                if (video.readyState === video.HAVE_ENOUGH_DATA) {
                    canvas.width = video.videoWidth;
                    canvas.height = video.videoHeight;
                    const context = canvas.getContext('2d');
                    context.drawImage(video, 0, 0, canvas.width, canvas.height);
                    
                    const imageData = context.getImageData(0, 0, canvas.width, canvas.height);
                    const code = jsQR(imageData.data, imageData.width, imageData.height);
                    
                    if (code) {
                        // QR Code detected
                        cameraStatus.textContent = 'QR Code terdeteksi: ' + code.data;
                        cameraStatus.className = 'mt-4 text-center text-sm text-green-600';
                        
                        // Visual feedback - flash effect
                        cameraPreview.classList.add('flash');
                        setTimeout(() => {
                            cameraPreview.classList.remove('flash');
                        }, 500);
                        
                        // Stop scanning
                        scanning = false;
                        
                        // Submit the QR code data
                        qrData.value = code.data;
                        setTimeout(() => {
                            qrForm.submit();
                        }, 1000); // Delay 1 detik untuk memberi feedback visual
                    }
                }
                
                requestAnimationFrame(tick);
            }
            
            tick();
        }

        // Helper function untuk error messages
        function getErrorMessage(err) {
            if (err.name === 'NotFoundError' || err.name === 'DevicesNotFoundError') {
                return 'Tidak ada kamera yang terdeteksi.';
            } else if (err.name === 'NotAllowedError' || err.name === 'PermissionDeniedError') {
                return 'Izin akses kamera ditolak.';
            } else if (err.name === 'NotSupportedError') {
                return 'Browser tidak mendukung akses kamera.';
            } else if (err.name === 'NotReadableError' || err.name === 'TrackStartError') {
                return 'Kamera sedang digunakan oleh aplikasi lain.';
            } else {
                return 'Tidak dapat mengakses kamera. Pastikan kamera tersedia dan tidak sedang digunakan.';
            }
        }

        // Handle page visibility change
        document.addEventListener('visibilitychange', function() {
            if (document.hidden && stream) {
                stopCamera();
            }
        });

        // Auto-focus on input field
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('kode_member').focus();
        });

        // Handle USB scanner input (auto submit on Enter)
        document.getElementById('kode_member').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                this.form.submit();
            }
        });

        // Clean up when leaving page
        window.addEventListener('beforeunload', function() {
            stopCamera();
        });
    </script>
</body>
</html>
