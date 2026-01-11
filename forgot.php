<?php
session_start();

// Load Composer's autoloader
require __DIR__ . '/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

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

$error = "";
$success = "";

// Proses pengiriman OTP
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['email'])) {
    $email = trim($_POST['email']);
    
    // Validasi email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid.";
    } else {
        // Cek apakah email terdaftar di database
        $stmt = $pdo->prepare("SELECT * FROM pengguna WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user) {
            $error = "Email tidak terdaftar dalam sistem.";
        } else {
            // Generate OTP 6 digit
            $otp = sprintf("%06d", mt_rand(1, 999999));
            $otp_expires = time() + 300; // 5 menit dari sekarang
            
            // Simpan OTP di session
            $_SESSION['reset_email'] = $email;
            $_SESSION['otp_code'] = $otp;
            $_SESSION['otp_expires'] = $otp_expires;
            $_SESSION['otp_used'] = false;
            
            // Kirim OTP via email menggunakan PHPMailer
            $mail = new PHPMailer(true);
            
            try {
                // Server settings untuk Gmail
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = 'yolawardani10@gmail.com';
                $mail->Password = 'gppr jgbn xqkf abij';
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = 587;
                
                // Settings tambahan untuk kompatibilitas
                $mail->SMTPOptions = array(
                    'ssl' => array(
                        'verify_peer' => false,
                        'verify_peer_name' => false,
                        'allow_self_signed' => true
                    )
                );
                
                // Pengirim dan penerima
                $mail->setFrom('yolawardani10@gmail.com', 'ParkOne');
                $mail->addAddress($email);
                $mail->addReplyTo('yolawardani10@gmail.com', 'ParkOne');
                
                // Konten email
                $mail->isHTML(true);
                $mail->Subject = 'Kode OTP Reset Password - ParkOne';
                $mail->Body = "
                    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;'>
                        <div style='text-align: center; margin-bottom: 20px;'>
                            <h2 style='color: #667eea; margin: 0;'>ParkOne</h2>
                            <p style='color: #666; margin: 5px 0;'>Reset Password</p>
                        </div>
                        
                        <div style='background: #f8f9fa; padding: 20px; border-radius: 10px; border-left: 4px solid #667eea;'>
                            <p>Halo,</p>
                            <p>Anda telah meminta untuk mereset password akun ParkOne.</p>
                            
                            <div style='text-align: center; margin: 25px 0;'>
                                <div style='display: inline-block; background: #667eea; color: white; padding: 15px 30px; border-radius: 8px; font-size: 28px; font-weight: bold; letter-spacing: 3px;'>
                                    $otp
                                </div>
                            </div>
                            
                            <p><strong>Kode ini berlaku selama 5 menit.</strong></p>
                            <p style='color: #666; font-size: 14px;'>
                                Jika Anda tidak meminta reset password, abaikan email ini.
                            </p>
                        </div>
                        
                        <div style='text-align: center; margin-top: 20px; padding-top: 20px; border-top: 1px solid #eee;'>
                            <p style='color: #999; font-size: 12px;'>
                                Email ini dikirim secara otomatis. Jangan dibalas.
                            </p>
                        </div>
                    </div>
                ";
                
                // Tambahkan plain text version
                $mail->AltBody = "Kode OTP Reset Password ParkOne: $otp\nKode berlaku 5 menit.\n\nJika tidak meminta, abaikan email ini.";
                
                if ($mail->send()) {
                    // Redirect langsung ke verify_otp.php tanpa menampilkan OTP
                    header("Location: verify_otp.php");
                    exit();
                } else {
                    throw new Exception('Gagal mengirim email');
                }
                
            } catch (Exception $e) {
                $error = "Gagal mengirim OTP. Silakan coba lagi dalam beberapa saat.";
                // Log error untuk debugging
                error_log("PHPMailer Error: " . $e->getMessage());
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - ParkOne</title>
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
                    <h2 class="text-2xl font-bold text-white">Reset Password</h2>
                    <p class="text-white opacity-90 mt-2">Masukkan email Anda untuk memulai proses reset password</p>
                </div>
                
                <div class="p-8">
                    <?php if ($error): ?>
                        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                            <i class="fas fa-exclamation-triangle mr-2"></i>
                            <?php echo $error; ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="">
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
                                    required
                                    value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                                >
                            </div>
                            <p class="text-sm text-gray-500 mt-2">
                                Kami akan mengirimkan kode OTP ke email Anda untuk verifikasi.
                            </p>
                        </div>
                        
                        <button 
                            type="submit" 
                            class="btn-primary text-white w-full py-3 rounded-lg font-bold transition-all hover:shadow-lg mb-4"
                        >
                            Kirim Kode OTP
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </main>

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
</body>
</html>