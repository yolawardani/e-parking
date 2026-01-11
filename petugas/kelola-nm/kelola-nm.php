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

// Build correct image path
$profile_image = '';
if (!empty($user_data['gambar'])) {
    // Remove any leading slashes or problematic characters
    $clean_path = ltrim($user_data['gambar'], '/\\');
    $profile_image = '../../' . $clean_path;
    
    // Check if file exists, if not use default icon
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
    <title>Kelola Non-Member - ParkOne</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
        
        /* Improved Scanner Styles */
        .scanner-container {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 16px;
            padding: 20px;
            border: 2px dashed rgba(239, 68, 68, 0.3);
            transition: all 0.3s ease;
        }

        .scanner-container.tap-out-mode {
            border-color: rgba(239, 68, 68, 0.4);
            background: rgba(239, 68, 68, 0.05);
        }

        .scanner-frame {
            position: relative;
            width: 100%;
            height: 300px;
            background: #1f2937;
            border-radius: 12px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #374151;
            transition: all 0.3s ease;
        }

        .scanner-frame.tap-out-mode {
            border-color: rgba(239, 68, 68, 0.6);
            box-shadow: 0 0 20px rgba(239, 68, 68, 0.3);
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
        }

        .scanner-guide {
            width: 220px;
            height: 220px;
            border: 3px solid #EF4444;
            border-radius: 12px;
            position: relative;
            background: rgba(239, 68, 68, 0.1);
            box-shadow: 0 0 0 1000px rgba(0, 0, 0, 0.4);
            transition: all 0.3s ease;
        }

        .scanner-guide.tap-out-mode {
            border-color: #EF4444;
            background: rgba(239, 68, 68, 0.1);
        }

        .scanner-guide::before, .scanner-guide::after {
            content: '';
            position: absolute;
            width: 25px;
            height: 25px;
            border: 3px solid #EF4444;
            transition: all 0.3s ease;
        }

        .scanner-guide.tap-out-mode::before, 
        .scanner-guide.tap-out-mode::after {
            border-color: #EF4444;
        }

        .scanner-guide::before {
            top: -3px;
            left: -3px;
            border-right: none;
            border-bottom: none;
            border-top-left-radius: 8px;
        }

        .scanner-guide::after {
            bottom: -3px;
            right: -3px;
            border-left: none;
            border-top: none;
            border-bottom-right-radius: 8px;
        }

        .scanner-line {
            position: absolute;
            width: 200px;
            height: 4px;
            background: linear-gradient(90deg, transparent, #EF4444, transparent);
            box-shadow: 0 0 10px #EF4444;
            animation: scan 2s ease-in-out infinite;
            border-radius: 2px;
            transition: all 0.3s ease;
        }

        .scanner-line.tap-out-mode {
            background: linear-gradient(90deg, transparent, #EF4444, transparent);
            box-shadow: 0 0 10px #EF4444;
        }

        @keyframes scan {
            0% { top: 15px; }
            100% { top: 190px; }
        }

        .camera-placeholder {
            background: linear-gradient(135deg, #374151 0%, #4b5563 100%);
            color: #9ca3af;
        }

        /* PERBAIKAN: Status Indicator dengan animasi */
        .status-indicator {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 8px;
        }
        
        .status-ready { 
            background-color: #10B981; 
            box-shadow: 0 0 10px #10B981;
        }
        .status-scanning { 
            background-color: #F59E0B; 
            animation: pulse 1.5s infinite;
        }
        .status-processing { 
            background-color: #3B82F6; 
            animation: pulse 1s infinite;
        }
        .status-success { 
            background-color: #10B981; 
            box-shadow: 0 0 15px #10B981;
        }
        .status-error { 
            background-color: #EF4444; 
            box-shadow: 0 0 10px #EF4444;
        }
        .status-inactive { 
            background-color: #6B7280; 
        }

        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.5; }
            100% { opacity: 1; }
        }

        .activity-item {
            transition: all 0.3s ease;
        }
        
        .activity-item:hover {
            transform: translateX(4px);
        }

        .mode-indicator {
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.875rem;
            display: inline-flex;
            align-items: center;
            margin-left: 10px;
        }

        .mode-tap-out {
            background-color: #FEE2E2;
            color: #991B1B;
        }

        /* Tab Styles */
        .tab-btn {
            transition: all 0.3s ease;
        }

        .tab-btn.active {
            border-bottom-width: 2px;
            border-color: #805ad5;
            color: #805ad5;
        }

        .tab-btn:not(.active) {
            border-bottom-width: 2px;
            border-color: transparent;
            color: #6b7280;
        }

        .tab-btn:hover:not(.active) {
            color: #374151;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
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
            <div class="w-12 h-12 rounded-full bg-gray-200 flex items-center justify-center mr-3 overflow-hidden">
                <?php if (!empty($profile_image)): ?>
                    <img src="<?php echo htmlspecialchars($profile_image); ?>" alt="Profile" 
                         class="w-12 h-12 rounded-full object-cover" 
                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                    <i class="fas fa-user text-gray-500 absolute" style="display: none;"></i>
                <?php else: ?>
                    <i class="fas fa-user text-gray-500 text-xl"></i>
                <?php endif; ?>
            </div>
            <div>
                <h3 class="font-medium text-gray-800"><?php echo htmlspecialchars($user_data['username']); ?></h3>
                <p class="text-xs text-gray-500"><?php echo htmlspecialchars(ucfirst($user_data['role'])); ?></p>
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
                    <a href="#" class="flex items-center px-6 py-3 text-purple-600 bg-purple-50 border-l-4 border-purple-600 transition-colors">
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
                    <h2 class="text-xl font-bold text-gray-800">Kelola Non-Member</h2>
                    <p class="text-sm text-gray-600">Tap Out Non-Member</p>
                </div>
            </div>
            
            <div class="flex items-center space-x-4">        
                <!-- User Menu -->
                <div class="relative">
                    <button id="userMenuButton" class="flex items-center text-gray-700 hover:text-gray-900">
                        <div class="w-8 h-8 rounded-full bg-gray-200 flex items-center justify-center mr-2 overflow-hidden">
                            <?php if (!empty($profile_image)): ?>
                                <img src="<?php echo htmlspecialchars($profile_image); ?>" alt="Profile" 
                                     class="w-8 h-8 rounded-full object-cover"
                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                <i class="fas fa-user text-gray-500 text-sm absolute" style="display: none;"></i>
                            <?php else: ?>
                                <i class="fas fa-user text-gray-500 text-sm"></i>
                            <?php endif; ?>
                        </div>
                        <span class="hidden md:inline"><?php echo htmlspecialchars($user_data['username']); ?></span>
                        <i class="fas fa-chevron-down ml-1 text-xs"></i>
                    </button>
                    
                    <!-- Dropdown Menu -->
                    <div id="userMenu" class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg py-2 z-10 hidden border border-gray-200">
                        <a href="#" class="block px-4 py-2 text-gray-700 hover:bg-gray-100 transition-colors">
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
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Scanner Area -->
                <div class="lg:col-span-2 bg-white rounded-2xl shadow-lg overflow-hidden">
                    <div class="gradient-bg p-6 text-white text-center">
                        <h3 class="text-xl font-bold">Tap Out Non-Member</h3>
                        <p class="text-sm opacity-90 mt-1">Scan QR Code untuk tap out dan pembayaran</p>
                    </div>
                    
                    <div class="p-6">
                        <!-- Scanner Status -->
                        <div class="flex items-center justify-between mb-6 p-4 bg-red-50 rounded-lg border border-red-200">
                            <div class="flex items-center">
                                <span id="scanner-status-tapout" class="status-indicator status-ready"></span>
                                <span id="status-text-tapout" class="text-sm font-medium text-gray-700">Scanner Tap Out siap digunakan</span>
                            </div>
                            <div class="text-sm text-gray-500 flex items-center">
                                <i class="far fa-clock mr-2"></i>
                                <span class="current-time"><?php echo date('H:i'); ?></span>
                            </div>
                        </div>
                        
                        <!-- Camera Preview for Tap Out -->
                        <div class="scanner-container tap-out-mode">
                            <div id="scanner-frame-tapout" class="scanner-frame tap-out-mode">
                                <video id="video-tapout" autoplay playsinline class="hidden w-full h-full object-cover rounded-lg"></video>
                                <canvas id="canvas-tapout" class="hidden"></canvas>
                                
                                <div id="scanner-overlay-tapout" class="scanner-overlay hidden">
                                    <div id="scanner-guide-tapout" class="scanner-guide tap-out-mode">
                                        <div id="scanner-line-tapout" class="scanner-line tap-out-mode"></div>
                                    </div>
                                </div>
                                
                                <div id="camera-placeholder-tapout" class="camera-placeholder w-full h-full rounded-lg flex flex-col items-center justify-center">
                                    <i class="fas fa-camera text-5xl mb-4 opacity-60"></i>
                                    <p class="text-lg font-medium text-gray-300">Kamera Tap Out</p>
                                    <p class="text-sm text-gray-400 mt-2 text-center px-4">Aktifkan kamera untuk memindai QR code keluar</p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Scanner Controls for Tap Out -->
                        <div class="flex flex-col sm:flex-row gap-3 mb-6">
                            <button id="start-camera-tapout" class="btn-secondary text-white px-6 py-3 rounded-lg font-medium flex-1 transition-all hover:shadow-lg flex items-center justify-center">
                                <i class="fas fa-video mr-2"></i> Aktifkan Kamera Tap Out
                            </button>
                            <div class="flex gap-3 sm:flex-none">
                                <button id="stop-camera-tapout" class="bg-gray-500 text-white px-6 py-3 rounded-lg font-medium hover:bg-gray-600 transition-colors hidden flex items-center justify-center flex-1">
                                    <i class="fas fa-stop mr-2"></i> Stop
                                </button>
                            </div>
                        </div>
                        
                        <!-- Manual Entry for Tap Out -->
                        <div class="border-t border-gray-200 pt-6">
                            <p class="text-gray-600 text-sm mb-3 font-medium">Masukkan kode tiket secara manual untuk Tap Out:</p>
                            <div class="flex flex-col sm:flex-row gap-3">
                                <input type="text" id="manual-code-tapout" 
                                       class="flex-1 px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-transparent transition-all" 
                                       placeholder="Masukkan kode token (contoh: A05PYP2Y)">
                                <button id="manual-submit-tapout" class="bg-red-600 text-white px-6 py-3 rounded-lg font-medium hover:bg-red-700 transition-colors sm:w-auto w-full">
                                    <i class="fas fa-sign-out-alt mr-2"></i> Tap Out Manual
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Activity & Instructions -->
                <div class="space-y-6">
                    <!-- Instructions -->
                    <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
                        <div class="gradient-bg p-4 text-white">
                            <h3 class="text-lg font-bold flex items-center justify-center">
                                <i class="fas fa-info-circle mr-2"></i> Petunjuk Penggunaan
                            </h3>
                        </div>
                        <div class="p-4">
                            <ul class="space-y-3">
                                <li class="flex items-start p-3 bg-blue-50 rounded-lg">
                                    <i class="fas fa-qrcode text-blue-500 mt-1 mr-3"></i>
                                    <span class="text-sm text-gray-700"><strong>Non-member sudah tap in otomatis</strong> saat mencetak tiket di mesin</span>
                                </li>
                                <li class="flex items-start p-3 bg-red-50 rounded-lg">
                                    <i class="fas fa-sign-out-alt text-red-500 mt-1 mr-3"></i>
                                    <span class="text-sm text-gray-700"><strong>Tap Out</strong>: scan QR code untuk keluar dan akan diarahkan ke pembayaran</span>
                                </li>
                                <li class="flex items-start p-3 bg-orange-50 rounded-lg">
                                    <i class="fas fa-keyboard text-orange-500 mt-1 mr-3"></i>
                                    <span class="text-sm text-gray-700">Jika scanner tidak berfungsi, gunakan input manual</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                    
                    <!-- Recent Activity -->
                    <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
                        <div class="gradient-bg p-4 text-white">
                            <h3 class="text-lg font-bold flex items-center justify-center">
                                <i class="fas fa-history mr-2"></i> Aktivitas Terbaru
                            </h3>
                        </div>
                        <div class="p-4 max-h-80 overflow-y-auto">
                            <div id="recent-activity" class="space-y-3">
                                <!-- Activity will be loaded via AJAX -->
                                <div class="text-center text-gray-500 py-8">
                                    <i class="fas fa-sync fa-spin text-2xl mb-3"></i>
                                    <p class="text-sm">Memuat aktivitas...</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Stats -->
                    <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
                        <div class="gradient-bg p-4 text-white">
                            <h3 class="text-lg font-bold flex items-center justify-center">
                                <i class="fas fa-chart-bar mr-2"></i> Statistik Hari Ini
                            </h3>
                        </div>
                        <div class="p-4">
                            <div class="grid grid-cols-2 gap-4">
                                <div class="text-center p-3 bg-blue-50 rounded-lg">
                                    <p class="text-2xl font-bold text-blue-600" id="today-tap-in">0</p>
                                    <p class="text-xs text-blue-500">Tap In</p>
                                </div>
                                <div class="text-center p-3 bg-green-50 rounded-lg">
                                    <p class="text-2xl font-bold text-green-600" id="today-tap-out">0</p>
                                    <p class="text-xs text-green-500">Tap Out</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Notifications -->
    <div id="notification" class="fixed top-6 right-6 p-4 rounded-xl shadow-2xl z-50 hidden transition-all duration-300 transform translate-x-full">
        <div class="flex items-center">
            <i class="fas text-2xl mr-3" id="notification-icon"></i>
            <div>
                <p class="font-bold text-lg" id="notification-title"></p>
                <p class="text-sm" id="notification-message"></p>
            </div>
        </div>
    </div>

<script>
    // Variables for camera and scanning
    let stream = null;
    let scanning = false;
    let currentUser = {
        id: <?php echo $user_data['id']; ?>,
        name: '<?php echo $user_data['username']; ?>'
    };

    // Track recently scanned tokens to prevent duplicate processing
    let recentlyScannedTokens = new Set();
    const SCAN_COOLDOWN = 3000; // 3 seconds cooldown for same token

    // PERBAIKAN: Function to extract clean token from scanned data
    function extractCleanToken(scannedData) {
        // Jika data sudah berupa token yang valid (A + 7 karakter alfanumerik)
        if (/^[A][A-Z0-9]{7}$/.test(scannedData)) {
            return scannedData;
        }
        
        // Jika ada tambahan teks, coba ekstrak token menggunakan regex
        const tokenMatch = scannedData.match(/[A][A-Z0-9]{7}/);
        if (tokenMatch) {
            return tokenMatch[0];
        }
        
        // Jika tidak ditemukan token yang valid, return null
        console.warn('Tidak dapat mengekstrak token dari data:', scannedData);
        return null;
    }

    // Update current time
    function updateTime() {
        const now = new Date();
        document.querySelectorAll('.current-time').forEach(element => {
            element.textContent = 
                now.getHours().toString().padStart(2, '0') + ':' + 
                now.getMinutes().toString().padStart(2, '0');
        });
    }
    setInterval(updateTime, 60000);
    updateTime();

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

    // Update scanner status
    function updateScannerStatus(tab, status, text) {
        const statusElement = document.getElementById(`scanner-status-${tab}`);
        const textElement = document.getElementById(`status-text-${tab}`);
        
        statusElement.className = 'status-indicator ' + status;
        textElement.textContent = text;
    }

    // Load recent activity and stats
    function loadRecentActivity() {
        fetch('get_recent_activity.php')
            .then(response => response.json())
            .then(data => {
                const container = document.getElementById('recent-activity');
                if (data.success && data.data.length > 0) {
                    container.innerHTML = data.data.map(activity => `
                        <div class="activity-item flex items-center justify-between p-3 ${activity.status === 'masuk' ? 'bg-blue-50' : 'bg-green-50'} rounded-lg border border-${activity.status === 'masuk' ? 'blue' : 'green'}-100">
                            <div class="flex-1">
                                <p class="font-medium text-gray-800 text-sm">${activity.token_parkir}</p>
                                <p class="text-xs text-gray-500 mt-1">${activity.waktu_masuk}</p>
                                ${activity.waktu_keluar ? `<p class="text-xs text-gray-500">Keluar: ${activity.waktu_keluar}</p>` : ''}
                            </div>
                            <span class="px-2 py-1 ${activity.status === 'masuk' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800'} text-xs rounded-full font-medium">
                                ${activity.status === 'masuk' ? 'MASUK' : 'KELUAR'}
                            </span>
                        </div>
                    `).join('');
                } else {
                    container.innerHTML = '<div class="text-center text-gray-500 py-4"><i class="fas fa-inbox text-2xl mb-2"></i><p class="text-sm">Belum ada aktivitas</p></div>';
                }
            })
            .catch(error => {
                console.error('Error loading activity:', error);
            });

        // Load today's stats
        fetch('get_today_stats.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('today-tap-in').textContent = data.tap_in;
                    document.getElementById('today-tap-out').textContent = data.tap_out;
                }
            })
            .catch(error => {
                console.error('Error loading stats:', error);
            });
    }

    // Show notification
    function showNotification(type, title, message) {
        const notification = document.getElementById('notification');
        const icon = document.getElementById('notification-icon');
        const notificationTitle = document.getElementById('notification-title');
        const notificationMessage = document.getElementById('notification-message');

        // Set styles based on type
        if (type === 'success') {
            notification.className = 'fixed top-6 right-6 bg-green-500 text-white p-4 rounded-xl shadow-2xl z-50 transition-all duration-300 transform';
            icon.className = 'fas fa-check-circle';
        } else if (type === 'error') {
            notification.className = 'fixed top-6 right-6 bg-red-500 text-white p-4 rounded-xl shadow-2xl z-50 transition-all duration-300 transform';
            icon.className = 'fas fa-exclamation-triangle';
        } else {
            notification.className = 'fixed top-6 right-6 bg-blue-500 text-white p-4 rounded-xl shadow-2xl z-50 transition-all duration-300 transform';
            icon.className = 'fas fa-info-circle';
        }

        notificationTitle.textContent = title;
        notificationMessage.textContent = message;

        // Show notification with slide-in effect
        notification.classList.remove('hidden', 'translate-x-full');
        notification.classList.add('flex');

        // Auto hide after 5 seconds
        setTimeout(() => {
            notification.classList.add('translate-x-full');
            setTimeout(() => {
                notification.classList.add('hidden');
                notification.classList.remove('flex');
            }, 300);
        }, 5000);
    }

    // PERBAIKAN: Camera functionality hanya untuk tap out
    async function startCamera(tab) {
        try {
            stream = await navigator.mediaDevices.getUserMedia({ 
                video: { 
                    facingMode: 'environment',
                    width: { ideal: 1280 },
                    height: { ideal: 720 }
                } 
            });
            
            const video = document.getElementById(`video-${tab}`);
            const placeholder = document.getElementById(`camera-placeholder-${tab}`);
            const overlay = document.getElementById(`scanner-overlay-${tab}`);
            const stopBtn = document.getElementById(`stop-camera-${tab}`);
            const startBtn = document.getElementById(`start-camera-${tab}`);
            
            video.srcObject = stream;
            video.classList.remove('hidden');
            placeholder.classList.add('hidden');
            overlay.classList.remove('hidden');
            stopBtn.classList.remove('hidden');
            startBtn.classList.add('hidden');
            
            updateScannerStatus(tab, 'status-scanning', `Scanner ${tab === 'tapout' ? 'Tap Out' : ''} aktif`);
            
            startQRScanning(tab);
            
        } catch (error) {
            console.error('Error accessing camera:', error);
            showNotification('error', 'Kamera Error', 'Tidak dapat mengakses kamera. Pastikan izin kamera sudah diberikan.');
            updateScannerStatus(tab, 'status-error', 'Error akses kamera');
        }
    }

    function stopCamera(tab) {
        if (stream) {
            stream.getTracks().forEach(track => track.stop());
            stream = null;
            scanning = false;
            
            const video = document.getElementById(`video-${tab}`);
            const canvas = document.getElementById(`canvas-${tab}`);
            const placeholder = document.getElementById(`camera-placeholder-${tab}`);
            const overlay = document.getElementById(`scanner-overlay-${tab}`);
            const startBtn = document.getElementById(`start-camera-${tab}`);
            const stopBtn = document.getElementById(`stop-camera-${tab}`);
            
            video.classList.add('hidden');
            canvas.classList.add('hidden');
            overlay.classList.add('hidden');
            placeholder.classList.remove('hidden');
            stopBtn.classList.add('hidden');
            startBtn.classList.remove('hidden');
            
            updateScannerStatus(tab, 'status-inactive', `Scanner ${tab === 'tapout' ? 'Tap Out' : ''} tidak aktif`);
        }
    }

    // Event listeners for camera controls - hanya tap out
    document.getElementById('start-camera-tapout').addEventListener('click', () => startCamera('tapout'));
    document.getElementById('stop-camera-tapout').addEventListener('click', () => stopCamera('tapout'));

    // PERBAIKAN: QR Code Scanning Function hanya untuk tap out
    function startQRScanning(tab) {
        const video = document.getElementById(`video-${tab}`);
        const canvas = document.getElementById(`canvas-${tab}`);
        const context = canvas.getContext('2d');
        
        scanning = true;
        
        function scan() {
            if (!scanning) return;
            
            if (video.readyState === video.HAVE_ENOUGH_DATA) {
                canvas.height = video.videoHeight;
                canvas.width = video.videoWidth;
                context.drawImage(video, 0, 0, canvas.width, canvas.height);
                
                const imageData = context.getImageData(0, 0, canvas.width, canvas.height);
                const code = jsQR(imageData.data, imageData.width, imageData.height);
                
                if (code) {
                    // QR Code detected
                    handleScanResult(code.data, tab);
                }
            }
            
            if (scanning) {
                requestAnimationFrame(scan);
            }
        }
        
        scan();
    }
    
    // PERBAIKAN: Handle scan result dengan ekstraksi token yang bersih
    function handleScanResult(scannedData, tab) {
        // Extract clean token from scanned data
        const token = extractCleanToken(scannedData);
        
        if (!token) {
            showNotification('error', 'Format Token Salah', 'Token tidak valid. Pastikan QR code yang di-scan benar.');
            return;
        }
        
        // Check if this token was recently scanned to prevent duplicates
        if (recentlyScannedTokens.has(token)) {
            console.log('Token already scanned recently:', token);
            return;
        }
        
        // Add token to recently scanned set
        recentlyScannedTokens.add(token);
        
        // Remove token from set after cooldown period
        setTimeout(() => {
            recentlyScannedTokens.delete(token);
        }, SCAN_COOLDOWN);
        
        // Stop scanning temporarily
        scanning = false;
        
        // Show loading state
        updateScannerStatus(tab, 'status-processing', 'Memproses token...');
        
        // Hanya mode tap-out yang tersedia
        const mode = 'tap-out';
        processToken(token, mode);
    }

    // PERBAIKAN: Process token dengan redirect ke payment
    function processToken(token, mode) {
        // Validasi mode - hanya tap-out yang diterima
        if (mode !== 'tap-out') {
            showNotification('error', 'Mode Error', 'Mode scanner tidak valid');
            return;
        }
        
        // Validasi format token
        if (!/^[A][A-Z0-9]{7}$/.test(token)) {
            showNotification('error', 'Token Tidak Valid', 'Format token tidak sesuai: ' + token);
            return;
        }
        
        const formData = new FormData();
        formData.append('action', 'process_token');
        formData.append('token', token);
        formData.append('petugas_id', currentUser.id);
        formData.append('mode', mode);
        
        // Update status scanner
        updateScannerStatus('tapout', 'status-processing', 'Memproses token...');
        
        fetch('process_parking.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            console.log('Response:', data);
            
            if (data.success) {
                if (data.action === 'tap_out') {
                    showNotification('success', 'Tap Out Berhasil', data.message);
                    updateScannerStatus('tapout', 'status-success', 'Tap out berhasil');
                    
                    // PERBAIKAN: Redirect langsung ke halaman payment
                    if (data.redirect_url) {
                        // Tidak perlu delay, redirect langsung
                        window.location.href = data.redirect_url;
                    }
                }
            } else {
                let errorTitle = 'Error';
                if (data.action === 'already_out') errorTitle = 'Sudah Tap Out';
                else if (data.action === 'not_found') errorTitle = 'Token Tidak Ditemukan';
                else if (data.action === 'not_in') errorTitle = 'Belum Tap In';
                else if (data.action === 'tap_out_failed') errorTitle = 'Tap Out Gagal';
                
                showNotification('error', errorTitle, data.message);
                updateScannerStatus('tapout', 'status-error', data.message);
            }
            
            // Resume scanning setelah 3 detik (kecuali untuk tap out yang redirect)
            if (!(data.success && data.action === 'tap_out')) {
                setTimeout(() => {
                    scanning = true;
                    updateScannerStatus('tapout', 'status-scanning', 'Scanner Tap Out aktif');
                    if (stream) {
                        startQRScanning('tapout');
                    }
                }, 3000);
            }
            
            // Reload recent activity
            loadRecentActivity();
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('error', 'System Error', 'Terjadi kesalahan saat memproses token.');
            
            // Resume scanning setelah 3 detik
            setTimeout(() => {
                scanning = true;
                updateScannerStatus('tapout', 'status-scanning', 'Scanner Tap Out aktif');
                if (stream) {
                    startQRScanning('tapout');
                }
            }, 3000);
        });
    }
    
    // PERBAIKAN: Manual submission dengan validasi token - hanya tap out
    document.getElementById('manual-submit-tapout').addEventListener('click', function() {
        const inputToken = document.getElementById('manual-code-tapout').value.trim().toUpperCase();
        const token = extractCleanToken(inputToken);
        
        if (token) {
            document.getElementById('manual-code-tapout').value = '';
            processToken(token, 'tap-out');
        } else {
            showNotification('error', 'Token Tidak Valid', 'Format token tidak sesuai. Token harus berupa A diikuti 7 karakter (contoh: A05PYP2Y)');
        }
    });

    // Enter key for manual input - hanya tap out
    document.getElementById('manual-code-tapout').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            document.getElementById('manual-submit-tapout').click();
        }
    });

    // Initialize
    document.addEventListener('DOMContentLoaded', function() {
        loadRecentActivity();
        
        // Auto focus on manual input
        document.getElementById('manual-code-tapout').focus();
    });
</script>
</body>
</html>