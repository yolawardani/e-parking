<?php
session_start();
require_once 'config.php';

$error = '';

// login.php
// ... existing code ...

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if (!empty($email) && !empty($password)) {
        // Cek pengguna di database
        $stmt = $koneksi->prepare("SELECT * FROM pengguna WHERE email = ?"); // Changed $pdo to $conn
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        // ... rest of the code ...
        
        if ($user) {
            // Verifikasi password
            if ($password === $user['password']) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['gambar'] = $user['gambar'];
                
                // Set flash message untuk notifikasi selamat datang
                $_SESSION['flash_message'] = [
                    'type' => 'success',
                    'message' => 'Selamat datang, ' . $user['username'] . '!'
                ];
                
                // Redirect berdasarkan role
                if ($user['role'] === 'superadmin') {
                    header('Location: superadmin/dashboard.php');
                } else {
                    header('Location: petugas/dashboard.php');
                }
                exit();
            } else {
                $error = 'Password salah!';
            }
        } else {
            $error = 'Email tidak ditemukan!';
        }
    } else {
        $error = 'Email dan password harus diisi!';
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - ParkOne</title>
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
        .input-focus:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.2);
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen flex flex-col">
    <!-- Header -->
    <header class="bg-white shadow-sm">
        <div class="container mx-auto px-4 py-3 flex justify-between items-center">
            <div class="flex items-center">
                <a href="landing.php" class="flex items-center">
                    <div class="w-10 h-10 rounded-full gradient-bg flex items-center justify-center text-white font-bold mr-3">
                        P
                    </div>
                    <h1 class="text-2xl font-bold gradient-text">ParkOne</h1>
                </a>
            </div>
        
            <div class="flex items-center space-x-4">
                <a href="landing.php" class="text-gray-700 hover:text-purple-600 font-medium transition-colors hidden md:block">
                    Kembali ke Beranda
                </a>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-grow flex items-center justify-center py-12 px-4">
        <div class="w-full max-w-md">
            <!-- Error Message -->
            <?php if (!empty($error)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
            </div>
            <?php endif; ?>

            <!-- Login Card -->
            <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
                <div class="gradient-bg py-6 px-8 text-center">
                    <h2 class="text-2xl font-bold text-white">Login Petugas</h2>
                    <p class="text-white opacity-90 mt-2">Masuk ke dashboard petugas ParkOne</p>
                </div>
                
                <div class="p-8">
                    <form id="loginForm" method="POST" action="">
                        <div class="mb-6">
                            <label for="email" class="block text-gray-700 mb-2 font-medium">Email</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-envelope text-gray-400"></i>
                                </div>
                                <input 
                                    type="email" 
                                    id="email" 
                                    name="email"
                                    class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-lg input-focus focus:outline-none transition-colors" 
                                    placeholder="nama@example.com"
                                    value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                                    required
                                >
                            </div>
                        </div>
                        
                        <div class="mb-6">
                            <label for="password" class="block text-gray-700 mb-2 font-medium">Password</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-lock text-gray-400"></i>
                                </div>
                                <input 
                                    type="password" 
                                    id="password" 
                                    name="password"
                                    class="w-full pl-10 pr-10 py-3 border border-gray-300 rounded-lg input-focus focus:outline-none transition-colors" 
                                    placeholder="Masukkan password"
                                    required
                                >
                                <button type="button" id="togglePassword" class="absolute inset-y-0 right-0 pr-3 flex items-center">
                                    <i class="fas fa-eye text-gray-400 hover:text-gray-600"></i>
                                </button>
                            </div>
                        </div>
                        
                        <div class="flex justify-between items-center mb-6">
                            <div class="flex items-center">
                                <input 
                                    type="checkbox" 
                                    id="remember" 
                                    name="remember"
                                    class="h-4 w-4 text-purple-600 border-gray-300 rounded focus:ring-purple-500"
                                    <?php echo isset($_POST['remember']) ? 'checked' : ''; ?>
                                >
                                <label for="remember" class="ml-2 block text-sm text-gray-700">
                                    Ingat saya
                                </label>
                            </div>
                            
                            <a href="forgot.php" id="forgotPassword" class="text-sm text-purple-600 hover:text-purple-800 transition-colors">
                                Lupa password?
                            </a>
                        </div>
                        
                        <button 
                            type="submit" 
                            class="btn-primary text-white w-full py-3 rounded-lg font-bold transition-all hover:shadow-lg mb-4"
                        >
                            <i class="fas fa-sign-in-alt mr-2"></i> Masuk
                        </button>
                        
                        <div class="text-center">
                            <span class="text-gray-600 text-sm">Belum punya akun?</span>
                            <a href="#" class="text-sm text-purple-600 hover:text-purple-800 font-medium ml-1 transition-colors">
                                Hubungi Administrator
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-8">
        <div class="container mx-auto px-4 text-center">
            <div class="flex justify-center mb-4">
                <div class="w-10 h-10 rounded-full gradient-bg flex items-center justify-center text-white font-bold mr-3">
                    P
                </div>
                <h2 class="text-xl font-bold">ParkOne</h2>
            </div>
            <p class="text-gray-400">&copy; 2023 ParkOne. All rights reserved.</p>
        </div>
    </footer>

    <script>
        // Toggle password visibility
        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            const icon = this.querySelector('i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });
    </script>
</body>
</html>