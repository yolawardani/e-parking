<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'superadmin') {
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

// Handle form submission untuk update profil
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    
    try {
        // Cek apakah email sudah ada (kecuali untuk user yang sama)
        $check_stmt = $pdo->prepare("SELECT id FROM pengguna WHERE email = ? AND id != ?");
        $check_stmt->execute([$email, $user_id]);
        
        if ($check_stmt->fetch()) {
            $message = 'Email sudah terdaftar!';
            $message_type = 'error';
        } else {
            if (!$message) { // Hanya lanjut jika tidak ada error
                if (!empty($password)) {
                    $update_stmt = $pdo->prepare("UPDATE pengguna SET username = ?, email = ?, password = ? WHERE id = ?");
                    $update_stmt->execute([$username, $email, $password, $user_id]);
                } else {
                    $update_stmt = $pdo->prepare("UPDATE pengguna SET username = ?, email = ? WHERE id = ?");
                    $update_stmt->execute([$username, $email, $user_id]);
                }
                
                // Update session dengan data terbaru
                $_SESSION['username'] = $username;
                $_SESSION['email'] = $email;
                
                $message = 'Profil berhasil diperbarui!';
                $message_type = 'success';
                
                // Refresh data user
                $stmt = $pdo->prepare("SELECT * FROM pengguna WHERE id = ?");
                $stmt->execute([$user_id]);
                $user = $stmt->fetch();
            }
        }
    } catch (PDOException $e) {
        $message = 'Terjadi kesalahan: ' . $e->getMessage();
        $message_type = 'error';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - ParkOne</title>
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
                    <a href="dashboard.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-purple-50 hover:text-purple-600 transition-colors">
                        <i class="fas fa-tachometer-alt mr-3"></i>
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

    <!-- Main Content -->
    <div class="main-content flex-1 flex flex-col">
        <!-- Header -->
        <header class="bg-white shadow-sm py-4 px-6 flex justify-between items-center">
            <div class="flex items-center">
                <button id="sidebarToggle" class="text-gray-500 hover:text-gray-700 mr-4 md:hidden">
                    <i class="fas fa-bars text-xl"></i>
                </button>
                <h2 class="text-xl font-bold text-gray-800">Profil Saya</h2>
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

        <!-- Content -->
        <div class="flex-1 p-6 overflow-y-auto">
            <!-- Header Section -->
            <div class="mb-6">
                <h1 class="text-2xl font-bold text-gray-800 mb-2">Profil Superadmin</h1>
                <p class="text-gray-600">Kelola informasi akun dan profil Anda</p>
            </div>

            <!-- Profile Form -->
            <div class="max-w-4xl mx-auto">
                <div class="bg-white rounded-xl shadow-md p-6 card-hover">
                    <form method="POST" class="space-y-6">
                        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                            <!-- Kolom Kiri - Informasi Profil -->
                            <div class="lg:col-span-1">
                                <div class="bg-purple-50 rounded-xl p-6 border-2 border-purple-200 text-center">
                                    <div class="w-24 h-24 rounded-full bg-purple-100 flex items-center justify-center mx-auto mb-4">
                                        <i class="fas fa-user-shield text-purple-600 text-3xl"></i>
                                    </div>
                                    <h3 class="font-bold text-gray-800 text-lg"><?php echo htmlspecialchars($user['username']); ?></h3>
                                    <p class="text-purple-600 font-medium">Superadmin</p>
                                    <p class="text-gray-600 text-sm mt-2"><?php echo htmlspecialchars($user['email']); ?></p>
                                </div>

                                <!-- Informasi Akun -->
                                <div class="mt-6 bg-blue-50 border border-blue-200 rounded-lg p-4">
                                    <div class="flex items-center mb-3">
                                        <i class="fas fa-info-circle text-blue-500 mr-2"></i>
                                        <h4 class="font-medium text-blue-800">Informasi Akun</h4>
                                    </div>
                                    <div class="space-y-2 text-sm">
                                        <div class="flex justify-between">
                                            <span class="text-blue-600">Role:</span>
                                            <span class="font-medium text-blue-800">Superadmin</span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="text-blue-600">Bergabung:</span>
                                            <span class="font-medium text-blue-800"><?php echo date('d M Y', strtotime($user['created_at'])); ?></span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="text-blue-600">Terakhir Update:</span>
                                            <span class="font-medium text-blue-800"><?php echo date('d M Y H:i', strtotime($user['diperbarui_pada'])); ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Kolom Kanan - Form Input -->
                            <div class="lg:col-span-2">
                                <div class="space-y-6">
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                        <!-- Username -->
                                        <div>
                                            <label for="username" class="block text-gray-700 font-medium mb-2">
                                                <i class="fas fa-user mr-2 text-purple-500"></i>Username
                                            </label>
                                            <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-colors" required>
                                        </div>

                                        <!-- Email -->
                                        <div>
                                            <label for="email" class="block text-gray-700 font-medium mb-2">
                                                <i class="fas fa-envelope mr-2 text-purple-500"></i>Email
                                            </label>
                                            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-colors" required>
                                        </div>
                                    </div>

                                    <!-- Password -->
                                    <div>
                                        <label for="password" class="block text-gray-700 font-medium mb-2">
                                            <i class="fas fa-lock mr-2 text-purple-500"></i>Password Baru
                                        </label>
                                        <input type="password" id="password" name="password" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-colors" placeholder="Masukkan password baru">
                                        <div class="flex items-center mt-2 text-sm text-gray-500">
                                            <i class="fas fa-info-circle mr-2 text-blue-500"></i>
                                            <span>Kosongkan jika tidak ingin mengubah password</span>
                                        </div>
                                    </div>

                                    <!-- Konfirmasi Password -->
                                    <div>
                                        <label for="confirm_password" class="block text-gray-700 font-medium mb-2">
                                            <i class="fas fa-lock mr-2 text-purple-500"></i>Konfirmasi Password Baru
                                        </label>
                                        <input type="password" id="confirm_password" name="confirm_password" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-colors" placeholder="Konfirmasi password baru">
                                    </div>

                                    <!-- Informasi Keamanan -->
                                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                                        <div class="flex items-center">
                                            <i class="fas fa-shield-alt text-yellow-500 mr-3"></i>
                                            <div>
                                                <p class="font-medium text-yellow-800">Tips Keamanan</p>
                                                <p class="text-sm text-yellow-600">Gunakan password yang kuat dengan kombinasi huruf, angka, dan simbol</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="flex justify-end space-x-3 pt-6 border-t border-gray-200">
                            <a href="dashboard.php" class="px-6 py-3 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors font-medium flex items-center">
                                <i class="fas fa-arrow-left mr-2"></i> Kembali ke Dashboard
                            </a>
                            <button type="submit" class="btn-primary text-white px-6 py-3 rounded-lg font-medium transition-all hover:shadow-lg flex items-center">
                                <i class="fas fa-save mr-2"></i> Simpan Perubahan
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

        // Password confirmation validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Password dan konfirmasi password tidak sama!');
            }
        });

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
    </script>
</body>
</html>