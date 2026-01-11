<?php
session_start();
require_once '../../config.php';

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

// Ambil data petugas yang akan diedit
if (!isset($_GET['id'])) {
    header('Location: kelola-petugas.php');
    exit();
}

$petugas_id = $_GET['id'];
$stmt = $pdo->prepare("SELECT * FROM pengguna WHERE id = ? AND role = 'petugas'");
$stmt->execute([$petugas_id]);
$petugas = $stmt->fetch();

if (!$petugas) {
    header('Location: kelola-petugas.php');
    exit();
}

// Handle form submission
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    
    try {
        // Cek apakah email sudah ada (kecuali untuk petugas yang sedang diedit)
        $check_stmt = $pdo->prepare("SELECT id FROM pengguna WHERE email = ? AND id != ? AND role = 'petugas'");
        $check_stmt->execute([$email, $petugas_id]);
        
        if ($check_stmt->fetch()) {
            $message = 'Email sudah terdaftar untuk petugas lain!';
            $message_type = 'error';
        } else {
            // Handle file upload - PERBAIKAN PATH
            $gambar = $petugas['gambar'];
            if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) {
                $uploadDir = '../../uploads/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                
                // Validasi tipe file
                $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
                $fileType = $_FILES['gambar']['type'];
                
                if (!in_array($fileType, $allowedTypes)) {
                    $message = 'Format file tidak didukung. Gunakan JPG, PNG, atau GIF.';
                    $message_type = 'error';
                } else {
                    $fileExtension = pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION);
                    $fileName = uniqid() . '.' . $fileExtension;
                    $filePath = $uploadDir . $fileName;
                    
                    if (move_uploaded_file($_FILES['gambar']['tmp_name'], $filePath)) {
                        // Hapus gambar lama jika ada
                        if ($gambar && file_exists('../../' . $gambar)) {
                            unlink('../../' . $gambar);
                        }
                        $gambar = 'uploads/' . $fileName; // PERBAIKAN: Simpan path relatif
                    } else {
                        $message = 'Gagal mengupload gambar.';
                        $message_type = 'error';
                    }
                }
            }
            
            if (!$message) { // Hanya lanjut jika tidak ada error
                if (!empty($password)) {
                    // Hash password jika diisi
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $update_stmt = $pdo->prepare("UPDATE pengguna SET username = ?, email = ?, password = ?, gambar = ? WHERE id = ?");
                    $update_stmt->execute([$username, $email, $hashed_password, $gambar, $petugas_id]);
                } else {
                    $update_stmt = $pdo->prepare("UPDATE pengguna SET username = ?, email = ?, gambar = ? WHERE id = ?");
                    $update_stmt->execute([$username, $email, $gambar, $petugas_id]);
                }
                
                // Redirect ke kelola-petugas.php setelah berhasil
                $_SESSION['success_message'] = 'Petugas berhasil diperbarui!';
                header('Location: kelola-petugas.php');
                exit();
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
    <title>Edit Petugas - ParkOne</title>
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
            <?php if (!empty($user['gambar'])): ?>
                <img src="<?php echo htmlspecialchars($user['gambar']); ?>" alt="Profile" class="w-12 h-12 rounded-full object-cover mr-3">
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
                    <a href="kelola-petugas.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-purple-50 hover:text-purple-600 transition-colors active-section">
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
                <h2 class="text-xl font-bold text-gray-800">Edit Petugas</h2>
            </div>
            
            <div class="flex items-center space-x-4">
                <div class="hidden md:flex items-center bg-purple-50 px-3 py-1 rounded-full">
                    <div class="w-2 h-2 rounded-full bg-purple-500 mr-2"></div>
                    <span class="text-purple-700 text-sm font-medium">Superadmin</span>
                </div>
                
                <!-- User Menu -->
                <div class="relative">
                    <button id="userMenuButton" class="flex items-center text-gray-700 hover:text-gray-900 focus:outline-none">
                        <?php if (!empty($user['gambar'])): ?>
                            <img src="<?php echo htmlspecialchars($user['gambar']); ?>" alt="Profile" class="w-8 h-8 rounded-full object-cover mr-2">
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
                        <a href="#" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                            <i class="fas fa-user mr-3 text-gray-500"></i>
                            <span>Profil Saya</span>
                        </a>
                       
                        <div class="border-t border-gray-200 my-1"></div>
                        <a href="../logout.php" class="flex items-center px-4 py-2 text-sm text-red-600 hover:bg-red-50">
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
        <h1 class="text-2xl font-bold text-gray-800 mb-2">Edit Data Petugas</h1>
        <p class="text-gray-600">Perbarui informasi akun petugas parkir</p>
    </div>

    <!-- Form Section -->
    <div class="bg-white rounded-xl shadow-md p-6 card-hover">
        <form method="POST" enctype="multipart/form-data" class="space-y-6">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Kolom Kiri - Foto Profil -->
                <div class="lg:col-span-1">
                    <div class="bg-purple-50 rounded-xl p-6 border-2 border-dashed border-purple-200">
                        <label for="gambar" class="block text-gray-700 font-medium mb-4 text-center">Foto Profil</label>
                        <div class="flex flex-col items-center space-y-4">
                            <div class="shrink-0">
                                <!-- Di bagian preview image -->
<img id="previewImage" class="h-32 w-32 object-cover rounded-full border-4 border-white shadow-lg" 
     src="<?php echo !empty($petugas['gambar']) ? '../../' . htmlspecialchars($petugas['gambar']) : 'https://via.placeholder.com/150'; ?>" 
     alt="Preview">
                            </div>
                            <label class="block w-full">
                                <span class="sr-only">Pilih gambar</span>
                                <input type="file" id="gambar" name="gambar" accept="image/*" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-purple-50 file:text-purple-700 hover:file:bg-purple-100">
                            </label>
                            <p class="text-xs text-gray-500 text-center">Kosongkan jika tidak ingin mengubah foto</p>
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
                                <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($petugas['username']); ?>" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-colors" required>
                            </div>

                            <!-- Email -->
                            <div>
                                <label for="email" class="block text-gray-700 font-medium mb-2">
                                    <i class="fas fa-envelope mr-2 text-purple-500"></i>Email
                                </label>
                                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($petugas['email']); ?>" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-colors" required>
                            </div>
                        </div>

                        <!-- Password -->
                        <div>
                            <label for="password" class="block text-gray-700 font-medium mb-2">
                                <i class="fas fa-lock mr-2 text-purple-500"></i>Password
                            </label>
                            <input type="password" id="password" name="password" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-colors" placeholder="Masukkan password baru">
                            <div class="flex items-center mt-2 text-sm text-gray-500">
                                <i class="fas fa-info-circle mr-2 text-blue-500"></i>
                                <span>Kosongkan jika tidak ingin mengubah password</span>
                            </div>
                        </div>

                        <!-- Informasi Role -->
                        <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                            <div class="flex items-center">
                                <i class="fas fa-shield-alt text-blue-500 mr-3"></i>
                                <div>
                                    <p class="font-medium text-blue-800">Role: Petugas</p>
                                    <p class="text-sm text-blue-600">Akun dengan akses level petugas</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex justify-end space-x-3 pt-6 border-t border-gray-200">
                <a href="kelola-petugas.php" class="px-6 py-3 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors font-medium flex items-center">
                    <i class="fas fa-arrow-left mr-2"></i> Kembali
                </a>
                <button type="submit" class="btn-primary text-white px-6 py-3 rounded-lg font-medium transition-all hover:shadow-lg flex items-center">
                    <i class="fas fa-save mr-2"></i> Simpan Perubahan
                </button>
            </div>
        </form>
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

        // Image preview
        document.getElementById('gambar').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('previewImage').src = e.target.result;
                };
                reader.readAsDataURL(file);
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