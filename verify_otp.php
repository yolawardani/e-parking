<?php
session_start();

// Redirect jika tidak ada email di session
if (!isset($_SESSION['reset_email']) || !isset($_SESSION['otp_code'])) {
    header("Location: forgot.php");
    exit();
}

// Cek apakah OTP sudah kadaluarsa
if (time() > $_SESSION['otp_expires']) {
    session_unset();
    session_destroy();
    header("Location: forgot.php?error=Kode OTP telah kadaluarsa. Silakan request ulang.");
    exit();
}

// Cek apakah OTP sudah digunakan
if (isset($_SESSION['otp_used']) && $_SESSION['otp_used'] === true) {
    session_unset();
    session_destroy();
    header("Location: forgot.php?error=Kode OTP sudah digunakan. Silakan request ulang.");
    exit();
}

$error = "";
$email = $_SESSION['reset_email'];

// Proses verifikasi OTP
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['otp'])) {
    $entered_otp = trim($_POST['otp']);
    
    // Validasi OTP
    if ($entered_otp === $_SESSION['otp_code']) {
        // Tandai OTP sebagai digunakan
        $_SESSION['otp_used'] = true;
        $_SESSION['otp_verified'] = true;
        
        // Redirect ke halaman reset password
        header("Location: reset_password.php");
        exit();
    } else {
        $error = "Kode OTP tidak valid.";
    }
}

// Hitung waktu tersisa
$time_left = $_SESSION['otp_expires'] - time();
$minutes_left = floor($time_left / 60);
$seconds_left = $time_left % 60;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi OTP - ParkOne</title>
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
        .otp-input {
            width: 50px;
            height: 50px;
            text-align: center;
            font-size: 1.5rem;
            font-weight: bold;
            border: 2px solid #d1d5db;
            border-radius: 10px;
        }
        .otp-input:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.2);
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen flex flex-col">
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

    <main class="flex-grow flex items-center justify-center py-12 px-4">
        <div class="w-full max-w-md">
            <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
                <div class="gradient-bg py-6 px-8 text-center">
                    <h2 class="text-2xl font-bold text-white">Verifikasi OTP</h2>
                    <p class="text-white opacity-90 mt-2">Masukkan kode verifikasi yang dikirim ke email Anda</p>
                </div>
                
                <div class="p-8">
                    <div class="bg-blue-50 border border-blue-200 text-blue-700 px-4 py-3 rounded mb-4">
                        <strong>Kode OTP telah dikirim ke:</strong><br>
                        <?php echo htmlspecialchars($email); ?>
                    </div>
                    
                    <div class="bg-yellow-50 border border-yellow-200 text-yellow-700 px-4 py-3 rounded mb-4">
                        Waktu tersisa: <span id="time" class="font-bold"><?php echo sprintf("%02d:%02d", $minutes_left, $seconds_left); ?></span>
                    </div>
                    
                    <?php if (!empty($error)): ?>
                        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                            <?php echo $error; ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <div class="mb-6">
                            <label class="block text-gray-700 mb-2 font-medium">Kode Verifikasi (6 digit)</label>
                            <div class="flex justify-between mb-4">
                                <input type="text" maxlength="1" class="otp-input" name="otp1" required autocomplete="off">
                                <input type="text" maxlength="1" class="otp-input" name="otp2" required autocomplete="off">
                                <input type="text" maxlength="1" class="otp-input" name="otp3" required autocomplete="off">
                                <input type="text" maxlength="1" class="otp-input" name="otp4" required autocomplete="off">
                                <input type="text" maxlength="1" class="otp-input" name="otp5" required autocomplete="off">
                                <input type="text" maxlength="1" class="otp-input" name="otp6" required autocomplete="off">
                            </div>
                            <input type="hidden" name="otp" id="fullOtp">
                        </div>
                        
                        <button type="submit" class="btn-primary text-white w-full py-3 rounded-lg font-bold transition-all hover:shadow-lg mb-4">
                            Verifikasi
                        </button>
                    </form>
                    
                    <div class="text-center text-sm text-gray-600">
                        Tidak menerima kode? <a href="forgot.php?email=<?php echo urlencode($email); ?>" class="text-purple-600 hover:text-purple-800 font-medium">Kirim ulang OTP</a>
                    </div>
                    
                    <div class="text-center mt-4">
                        <a href="forgot.php" class="text-gray-700 hover:text-purple-600 font-medium transition-colors">
                            <i class="fas fa-arrow-left mr-1"></i> Kembali
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Fungsi untuk mengelola input OTP
        const otpInputs = document.querySelectorAll('.otp-input');
        const fullOtpInput = document.getElementById('fullOtp');
        const submitBtn = document.querySelector('button[type="submit"]');
        const timerElement = document.getElementById('time');
        
        otpInputs.forEach((input, index) => {
            input.addEventListener('input', (e) => {
                // Hanya allow angka
                e.target.value = e.target.value.replace(/\D/g, '');
                
                // Pindah ke input berikutnya jika sudah diisi
                if (e.target.value.length === 1 && index < otpInputs.length - 1) {
                    otpInputs[index + 1].focus();
                }
                
                // Update hidden input dengan nilai OTP lengkap
                updateFullOtp();
            });
            
            input.addEventListener('keydown', (e) => {
                // Pindah ke input sebelumnya jika menekan backspace dan input kosong
                if (e.key === 'Backspace' && e.target.value === '' && index > 0) {
                    otpInputs[index - 1].focus();
                }
            });
        });
        
        function updateFullOtp() {
            let otp = '';
            otpInputs.forEach(input => {
                otp += input.value;
            });
            fullOtpInput.value = otp;
        }
        
        // Timer countdown
        let timeLeft = <?php echo $time_left; ?>;
        
        function updateTimer() {
            if (timeLeft <= 0) {
                timerElement.textContent = "00:00";
                submitBtn.disabled = true;
                submitBtn.textContent = "OTP Kadaluarsa";
                alert("Kode OTP telah kadaluarsa. Silakan request kode baru.");
                window.location.href = "forgot.php?email=<?php echo urlencode($email); ?>";
                return;
            }
            
            const minutes = Math.floor(timeLeft / 60);
            const seconds = timeLeft % 60;
            timerElement.textContent = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
            timeLeft--;
        }
        
        // Update timer setiap detik
        setInterval(updateTimer, 1000);
        
        // Auto-focus pada input pertama saat halaman dimuat
        window.addEventListener('load', () => {
            otpInputs[0].focus();
        });
    </script>
</body>
</html>