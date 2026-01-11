<?php
session_start();
require_once '../config.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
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

// Fungsi untuk mendapatkan path gambar yang benar
function getImagePath($gambar) {
    if (empty($gambar)) {
        return 'https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?ixlib=rb-1.2.1&auto=format&fit=facearea&facepad=2&w=256&h=256&q=80';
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
    
    return '../' . $gambar;
}

// Handle form submission
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    
    // Validasi input
    if (empty($username) || empty($email)) {
        $error = 'Username dan email tidak boleh kosong';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid';
    } else {
        // Cek apakah email sudah digunakan oleh user lain
        $stmt = $pdo->prepare("SELECT id FROM pengguna WHERE email = ? AND id != ?");
        $stmt->execute([$email, $user_id]);
        $existing_user = $stmt->fetch();
        
        if ($existing_user) {
            $error = 'Email sudah digunakan oleh user lain';
        } else {
            try {
                // Handle file upload
                $gambar = $user['gambar'];
                if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === 0) {
                    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                    $file_type = $_FILES['gambar']['type'];
                    
                    if (in_array($file_type, $allowed_types)) {
                        $upload_dir = '../uploads/';
                        if (!is_dir($upload_dir)) {
                            mkdir($upload_dir, 0777, true);
                        }
                        
                        $file_extension = pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION);
                        $new_filename = uniqid() . '.' . $file_extension;
                        $upload_path = $upload_dir . $new_filename;
                        
                        if (move_uploaded_file($_FILES['gambar']['tmp_name'], $upload_path)) {
                            // Hapus gambar lama jika bukan default
                            if (!empty($user['gambar']) && strpos($user['gambar'], 'http') === false) {
                                $old_image_path = '../' . $user['gambar'];
                                if (file_exists($old_image_path)) {
                                    unlink($old_image_path);
                                }
                            }
                            $gambar = 'uploads/' . $new_filename;
                        }
                    }
                }
                
                // Update data user
                $stmt = $pdo->prepare("UPDATE pengguna SET username = ?, email = ?, gambar = ? WHERE id = ?");
                $stmt->execute([$username, $email, $gambar, $user_id]);
                
                $success = 'Profil berhasil diperbarui!';
                
                // Update session data
                $_SESSION['user_username'] = $username;
                $_SESSION['user_email'] = $email;
                
                // Refresh user data
                $stmt = $pdo->prepare("SELECT * FROM pengguna WHERE id = ?");
                $stmt->execute([$user_id]);
                $user = $stmt->fetch();
                
            } catch (PDOException $e) {
                $error = 'Terjadi kesalahan saat memperbarui profil: ' . $e->getMessage();
            }
        }
    }
}

$user_image_path = getImagePath($user['gambar']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil - ParkOne</title>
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
        .active-section {
            background-color: rgba(102, 126, 234, 0.1);
            border-left: 4px solid #667eea;
        }
        .input-focus:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.2);
        }
        .profile-pic {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #e5e7eb;
        }
        .file-upload {
            position: relative;
            display: inline-block;
        }
        .file-upload-input {
            position: absolute;
            left: 0;
            top: 0;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }
        .grid-form {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
        }
        @media (max-width: 768px) {
            .grid-form {
                grid-template-columns: 1fr;
            }
        }
        .form-card {
            background: white;
            border-radius: 1rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            padding: 2rem;
            transition: all 0.3s ease;
        }
        .form-card:hover {
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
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
        <a href="profil.php" class="p-4 border-b border-gray-200 flex items-center hover:bg-purple-50 transition-colors active-section">
            <?php if (!empty($user_image_path)): ?>
                <img src="<?php echo htmlspecialchars($user_image_path); ?>" alt="Profile" class="w-12 h-12 rounded-full object-cover mr-3">
            <?php else: ?>
                <div class="w-12 h-12 rounded-full bg-gray-200 flex items-center justify-center mr-3">
                    <i class="fas fa-user text-gray-500"></i>
                </div>
            <?php endif; ?>
            <div>
                <h3 class="font-medium text-gray-800"><?php echo htmlspecialchars($user['username']); ?></h3>
                <p class="text-xs text-gray-500"><?php echo ucfirst($user['role']); ?></p>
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
                    <a href="kelola-member/kelola-member.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-purple-50 hover:text-purple-600 transition-colors">
                        <i class="fas fa-users mr-3"></i>
                        <span>Kelola Member</span>
                    </a>
                </li>
                <li>
                    <a href="kelola-nm/kelola-nm.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-purple-50 hover:text-purple-600 transition-colors">
                        <i class="fas fa-user-clock mr-3"></i>
                        <span>Kelola Non-Member</span>
                    </a>
                </li>
                <li>
                    <a href="laporan/laporan.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-purple-50 hover:text-purple-600 transition-colors">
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
                <h2 class="text-xl font-bold text-gray-800">Profil Saya</h2>
            </div>
            
            <div class="flex items-center space-x-4">
                <!-- User Menu -->
                <div class="relative">
                    <button id="userMenuButton" class="flex items-center text-gray-700 hover:text-gray-900">
                        <?php if (!empty($user_image_path)): ?>
                            <img src="<?php echo htmlspecialchars($user_image_path); ?>" alt="Profile" class="w-8 h-8 rounded-full object-cover mr-2">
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
                        <a href="profil.php" class="block px-4 py-2 text-gray-700 hover:bg-gray-100 transition-colors">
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

        <!-- Notifications -->
        <?php if ($error): ?>
        <div class="mx-6 mt-6 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg relative">
            <div class="flex items-center">
                <i class="fas fa-exclamation-circle mr-2"></i>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($success): ?>
        <div class="mx-6 mt-6 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg relative">
            <div class="flex items-center">
                <i class="fas fa-check-circle mr-2"></i>
                <span><?php echo htmlspecialchars($success); ?></span>
            </div>
        </div>
        <?php endif; ?>

        <!-- Profile Content -->
        <div class="flex-1 p-6 overflow-y-auto">
            <div class="max-w-4xl mx-auto">
                <!-- Profile Overview -->
                <div class="form-card mb-6">
                    <div class="flex flex-col md:flex-row items-center md:items-start space-y-6 md:space-y-0 md:space-x-6">
                        <!-- Profile Picture -->
                        <div class="text-center">
                            <img src="<?php echo htmlspecialchars($user_image_path); ?>" 
                                 alt="Profile Picture" class="profile-pic mx-auto mb-4">
                            <h1 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($user['username']); ?></h1>
                            <p class="text-gray-500 mt-2"><?php echo htmlspecialchars($user['email']); ?></p>
                            
                            <!-- Status -->
                            <div class="mt-3">
                                <span class="px-3 py-1 bg-green-100 text-green-800 text-sm rounded-full font-medium">
                                    <i class="fas fa-check-circle mr-1"></i> <?php echo ucfirst($user['role']); ?>
                                </span>
                            </div>
                            
                            <!-- Join Date -->
                            <p class="text-gray-500 text-sm mt-3">
                                Bergabung sejak: <?php echo date('d F Y', strtotime($user['created_at'])); ?>
                            </p>
                        </div>
                        
                        <!-- Quick Stats -->
                        <div class="flex-1 grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="bg-purple-50 p-4 rounded-lg">
                                <div class="flex items-center">
                                    <div class="w-10 h-10 rounded-full bg-purple-100 flex items-center justify-center mr-3">
                                        <i class="fas fa-user text-purple-600"></i>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-600">Role</p>
                                        <p class="font-semibold text-gray-800"><?php echo ucfirst($user['role']); ?></p>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="bg-blue-50 p-4 rounded-lg">
                                <div class="flex items-center">
                                    <div class="w-10 h-10 rounded-full bg-blue-100 flex items-center justify-center mr-3">
                                        <i class="fas fa-envelope text-blue-600"></i>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-600">Email</p>
                                        <p class="font-semibold text-gray-800 text-sm"><?php echo htmlspecialchars($user['email']); ?></p>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="bg-green-50 p-4 rounded-lg">
                                <div class="flex items-center">
                                    <div class="w-10 h-10 rounded-full bg-green-100 flex items-center justify-center mr-3">
                                        <i class="fas fa-calendar text-green-600"></i>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-600">Terakhir Diperbarui</p>
                                        <p class="font-semibold text-gray-800 text-sm">
                                            <?php echo date('d M Y H:i', strtotime($user['diperbarui_pada'])); ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="bg-orange-50 p-4 rounded-lg">
                                <div class="flex items-center">
                                    <div class="w-10 h-10 rounded-full bg-orange-100 flex items-center justify-center mr-3">
                                        <i class="fas fa-id-card text-orange-600"></i>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-600">User ID</p>
                                        <p class="font-semibold text-gray-800">#<?php echo $user['id']; ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Edit Profile Form -->
                <div class="form-card">
                    <div class="flex justify-between items-center mb-6">
                        <h3 class="text-xl font-bold text-gray-800">Edit Profil</h3>
                        <button id="editProfileBtn" class="btn-primary text-white px-6 py-2 rounded-lg font-medium transition-all hover:shadow-lg">
                            <i class="fas fa-sync-alt mr-2"></i> Perbarui Profil
                        </button>
                    </div>

                    <form id="editProfileForm" method="POST" enctype="multipart/form-data">
                        <div class="grid-form">
                            <!-- Profile Picture Upload -->
                            <div class="md:col-span-2">
                                <label class="block text-gray-700 text-sm font-medium mb-2">Foto Profil</label>
                                <div class="flex flex-col items-center space-y-4">
                                    <div class="relative">
                                        <img src="<?php echo htmlspecialchars($user_image_path); ?>" 
                                             alt="Profile Picture" 
                                             id="profilePreview"
                                             class="profile-pic">
                                        <div class="file-upload absolute bottom-2 right-2">
                                            <button type="button" class="bg-white rounded-full p-3 shadow-lg hover:bg-gray-100 transition-colors">
                                                <i class="fas fa-camera text-purple-600 text-lg"></i>
                                            </button>
                                            <input type="file" 
                                                   name="gambar" 
                                                   id="gambarInput"
                                                   accept="image/*"
                                                   class="file-upload-input">
                                        </div>
                                    </div>
                                    <p class="text-sm text-gray-500 text-center">
                                        Klik ikon kamera untuk mengubah foto profil<br>
                                        Format: JPG, PNG, GIF (Maks. 2MB)
                                    </p>
                                </div>
                            </div>

                            <!-- Username -->
                            <div>
                                <label class="block text-gray-700 text-sm font-medium mb-2">Username</label>
                                <input type="text" 
                                       name="username"
                                       value="<?php echo htmlspecialchars($user['username']); ?>" 
                                       class="w-full px-4 py-3 border border-gray-300 rounded-lg input-focus focus:outline-none transition-colors"
                                       placeholder="Masukkan username"
                                       required>
                            </div>

                            <!-- Email -->
                            <div>
                                <label class="block text-gray-700 text-sm font-medium mb-2">Email</label>
                                <input type="email" 
                                       name="email"
                                       value="<?php echo htmlspecialchars($user['email']); ?>" 
                                       class="w-full px-4 py-3 border border-gray-300 rounded-lg input-focus focus:outline-none transition-colors"
                                       placeholder="nama@email.com"
                                       required>
                            </div>

                            <!-- Role (Readonly) -->
                            <div>
                                <label class="block text-gray-700 text-sm font-medium mb-2">Role</label>
                                <input type="text" 
                                       value="<?php echo ucfirst($user['role']); ?>" 
                                       class="w-full px-4 py-3 border border-gray-300 rounded-lg bg-gray-100 text-gray-600"
                                       readonly
                                       disabled>
                            </div>

                            <!-- Join Date (Readonly) -->
                            <div>
                                <label class="block text-gray-700 text-sm font-medium mb-2">Bergabung Sejak</label>
                                <input type="text" 
                                       value="<?php echo date('d F Y', strtotime($user['created_at'])); ?>" 
                                       class="w-full px-4 py-3 border border-gray-300 rounded-lg bg-gray-100 text-gray-600"
                                       readonly
                                       disabled>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="flex justify-end space-x-3 mt-8 pt-6 border-t border-gray-200">
                            <button type="button" onclick="resetForm()" class="px-6 py-3 border border-gray-300 text-gray-700 rounded-lg font-medium hover:bg-gray-50 transition-colors">
                                <i class="fas fa-undo mr-2"></i> Reset
                            </button>
                            <button type="submit" class="btn-primary text-white px-6 py-3 rounded-lg font-medium transition-all hover:shadow-lg">
                                <i class="fas fa-save mr-2"></i> Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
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

        // Image preview functionality
        const gambarInput = document.getElementById('gambarInput');
        const profilePreview = document.getElementById('profilePreview');

        gambarInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    profilePreview.src = e.target.result;
                }
                reader.readAsDataURL(file);
            }
        });

        // Form reset functionality
        function resetForm() {
            document.getElementById('editProfileForm').reset();
            profilePreview.src = '<?php echo htmlspecialchars($user_image_path); ?>';
            
            // Show confirmation toast
            showToast('Form telah direset ke nilai semula', 'info');
        }

        // Form submission handling
        document.getElementById('editProfileForm').addEventListener('submit', function(e) {
            const username = document.querySelector('input[name="username"]').value.trim();
            const email = document.querySelector('input[name="email"]').value.trim();
            
            if (!username || !email) {
                e.preventDefault();
                showToast('Username dan email tidak boleh kosong', 'error');
                return;
            }
            
            if (!isValidEmail(email)) {
                e.preventDefault();
                showToast('Format email tidak valid', 'error');
                return;
            }
            
            // Show loading state
            const submitBtn = document.querySelector('button[type="submit"]');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Menyimpan...';
            submitBtn.disabled = true;
        });

        // Email validation
        function isValidEmail(email) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return emailRegex.test(email);
        }

        // Toast notification
        function showToast(message, type = 'info') {
            const toast = document.createElement('div');
            toast.className = `fixed top-4 right-4 px-6 py-4 rounded-lg shadow-lg z-50 flex items-center ${
                type === 'error' ? 'bg-red-500 text-white' : 
                type === 'success' ? 'bg-green-500 text-white' : 
                'bg-blue-500 text-white'
            }`;
            
            toast.innerHTML = `
                <i class="fas ${
                    type === 'error' ? 'fa-exclamation-circle' : 
                    type === 'success' ? 'fa-check-circle' : 
                    'fa-info-circle'
                } mr-3 text-xl"></i>
                <span class="font-medium">${message}</span>
                <button onclick="this.parentElement.remove()" class="ml-4 text-white hover:text-gray-200">
                    <i class="fas fa-times"></i>
                </button>
            `;
            
            document.body.appendChild(toast);
            
            // Auto remove after 5 seconds
            setTimeout(() => {
                if (toast.parentElement) {
                    toast.remove();
                }
            }, 5000);
        }

        // Auto-hide notifications after 5 seconds
        setTimeout(() => {
            const notifications = document.querySelectorAll('.bg-red-100, .bg-green-100');
            notifications.forEach(notification => {
                notification.style.opacity = '0';
                notification.style.transition = 'opacity 0.5s ease';
                setTimeout(() => {
                    if (notification.parentElement) {
                        notification.remove();
                    }
                }, 500);
            });
        }, 5000);
    </script>
</body>
</html>