<?php
session_start();
// Konfigurasi Database
$host = 'localhost';
$dbname = 'e-parkir';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

// Cek apakah OTP sudah terverifikasi
if (!isset($_SESSION['otp_verified']) || $_SESSION['otp_verified'] !== true) {
    $_SESSION['error'] = 'OTP belum terverifikasi';
    header('Location: forgot.php');
    exit;
}

// Cek apakah email ada di session
if (!isset($_SESSION['reset_email'])) {
    $_SESSION['error'] = 'Sesi tidak valid';
    header('Location: forgot.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newPassword = $_POST['newPassword'] ?? '';
    $confirmPassword = $_POST['confirmPassword'] ?? '';

    if (empty($newPassword) || empty($confirmPassword)) {
        $error = 'Password dan konfirmasi password harus diisi';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'Password dan konfirmasi password tidak cocok';
    } elseif (strlen($newPassword) < 8 || !preg_match('/[A-Z]/', $newPassword) || !preg_match('/[0-9]/', $newPassword)) {
        $error = 'Password harus minimal 8 karakter, mengandung huruf besar dan angka';
    } else {
        // REVISI: Tidak melakukan hashing password
        // $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT); <-- Baris ini dihapus
        
        $email = $_SESSION['reset_email'];

        // Update password di database menggunakan password mentah (plain text)
        $stmt = $pdo->prepare("UPDATE pengguna SET password = ? WHERE email = ?");
        
        // Menggunakan $newPassword langsung, bukan $hashedPassword
        $result = $stmt->execute([$newPassword, $email]);

        if ($result) {
            // Hapus semua session reset
            unset($_SESSION['reset_otp'], $_SESSION['reset_email'], $_SESSION['reset_expiry'], $_SESSION['otp_verified']);
            $_SESSION['success'] = 'Password berhasil direset. Silakan login dengan password baru.';
            header('Location: login.php');
            exit;
        } else {
            $error = 'Gagal reset password. Silakan coba lagi.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - ParkOne</title>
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
                <a href="login.php" class="text-gray-700 hover:text-purple-600 font-medium transition-colors">
                    <i class="fas fa-arrow-left mr-1"></i> Kembali ke Login
                </a>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-grow flex items-center justify-center py-12 px-4">
        <div class="w-full max-w-md">
            <!-- Reset Password Card -->
            <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
                <div class="gradient-bg py-6 px-8 text-center">
                    <h2 class="text-2xl font-bold text-white">Password Baru</h2>
                    <p class="text-white opacity-90 mt-2">Buat password baru untuk akun Anda</p>
                </div>
                
                <div class="p-8">
                    <?php if ($error): ?>
                        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                            <?php echo $error; ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <div class="mb-6">
                            <label for="newPassword" class="block text-gray-700 mb-2 font-medium">Password Baru</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-lock text-gray-400"></i>
                                </div>
                                <input 
                                    type="password" 
                                    id="newPassword" 
                                    name="newPassword"
                                    class="w-full pl-10 pr-10 py-3 border border-gray-300 rounded-lg input-focus focus:outline-none transition-colors" 
                                    placeholder="Masukkan password baru"
                                    required
                                    minlength="8"
                                >
                                <button type="button" class="toggle-password absolute inset-y-0 right-0 pr-3 flex items-center">
                                    <i class="fas fa-eye text-gray-400 hover:text-gray-600"></i>
                                </button>
                            </div>
                            <div id="passwordRequirements" class="text-xs text-gray-500 mt-2 space-y-1">
                                <div id="length" class="flex items-center"><i class="fas fa-circle mr-1 text-gray-300"></i> Minimal 8 karakter</div>
                                <div id="uppercase" class="flex items-center"><i class="fas fa-circle mr-1 text-gray-300"></i> Mengandung huruf besar</div>
                                <div id="number" class="flex items-center"><i class="fas fa-circle mr-1 text-gray-300"></i> Mengandung angka</div>
                            </div>
                        </div>
                        
                        <div class="mb-6">
                            <label for="confirmPassword" class="block text-gray-700 mb-2 font-medium">Konfirmasi Password</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-lock text-gray-400"></i>
                                </div>
                                <input 
                                    type="password" 
                                    id="confirmPassword" 
                                    name="confirmPassword"
                                    class="w-full pl-10 pr-10 py-3 border border-gray-300 rounded-lg input-focus focus:outline-none transition-colors" 
                                    placeholder="Konfirmasi password baru"
                                    required
                                >
                                <button type="button" class="toggle-password absolute inset-y-0 right-0 pr-3 flex items-center">
                                    <i class="fas fa-eye text-gray-400 hover:text-gray-600"></i>
                                </button>
                            </div>
                            <div id="passwordMatch" class="text-xs text-gray-500 mt-2 hidden">
                                <i class="fas fa-check-circle mr-1 text-green-500"></i> Password cocok
                            </div>
                        </div>
                        
                        <div class="flex space-x-3">
                            <a href="verify_otp.php" class="flex-1 px-4 py-3 border border-gray-300 text-gray-700 rounded-lg font-medium hover:bg-gray-50 transition-colors text-center">
                                Kembali
                            </a>
                            <button type="submit" id="resetPasswordBtn" class="flex-1 btn-primary text-white py-3 rounded-lg font-bold transition-all hover:shadow-lg">
                                Reset Password
                            </button>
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
        // Password validation
        document.getElementById('newPassword').addEventListener('input', function() {
            validatePassword(this.value);
        });
        
        // Confirm password validation
        document.getElementById('confirmPassword').addEventListener('input', function() {
            const newPassword = document.getElementById('newPassword').value;
            const confirmPassword = this.value;
            
            if (confirmPassword && newPassword === confirmPassword) {
                document.getElementById('passwordMatch').classList.remove('hidden');
            } else {
                document.getElementById('passwordMatch').classList.add('hidden');
            }
        });
        
        // Toggle password visibility
        document.querySelectorAll('.toggle-password').forEach(button => {
            button.addEventListener('click', function() {
                const input = this.parentElement.querySelector('input');
                const icon = this.querySelector('i');
                
                if (input.type === 'password') {
                    input.type = 'text';
                    icon.classList.remove('fa-eye');
                    icon.classList.add('fa-eye-slash');
                } else {
                    input.type = 'password';
                    icon.classList.remove('fa-eye-slash');
                    icon.classList.add('fa-eye');
                }
            });
        });

        // Validate password strength
        function validatePassword(password) {
            const requirements = {
                length: password.length >= 8,
                uppercase: /[A-Z]/.test(password),
                number: /[0-9]/.test(password)
            };
            
            // Update UI for each requirement
            Object.keys(requirements).forEach(key => {
                const element = document.getElementById(key);
                const icon = element.querySelector('i');
                
                if (requirements[key]) {
                    icon.className = 'fas fa-check-circle mr-1 text-green-500';
                } else {
                    icon.className = 'fas fa-circle mr-1 text-gray-300';
                }
            });
            
            // Enable/disable reset button based on all requirements
            const allValid = Object.values(requirements).every(val => val);
            document.getElementById('resetPasswordBtn').disabled = !allValid;
        }

        // Initialize validation on page load
        document.addEventListener('DOMContentLoaded', function() {
            validatePassword(document.getElementById('newPassword').value);
        });
    </script>
</body>
</html>