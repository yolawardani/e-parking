<?php
require_once 'config.php';
require 'vendor/autoload.php'; // pastikan path ke autoload PHPMailer benar

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_var($_POST['email'], FILTER_VALIDATE_EMAIL);

    if (!$email) {
        echo json_encode(['success' => false, 'message' => 'Email tidak valid']);
        exit;
    }

    // Cek apakah email terdaftar di database
    $stmt = $pdo->prepare("SELECT * FROM pengguna WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'Email tidak terdaftar']);
        exit;
    }

    // Generate OTP 6 digit
    $otp = sprintf("%06d", mt_rand(1, 999999));

    // Simpan OTP di session
    $_SESSION['otp'] = $otp;
    $_SESSION['otp_email'] = $email;
    $_SESSION['otp_expiry'] = time() + 300; // OTP berlaku 5 menit

    // Kirim OTP via email
    $mail = new PHPMailer(true);

    try {
        //Server settings
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'yolawardani10@gmail.com'; // Email pengirim
        $mail->Password = 'jzgg ovcb bbip nzfc'; // App password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        //Recipients
        $mail->setFrom('yolawardani10@gmail.com', 'ParkOne');
        $mail->addAddress($email); // Email penerima

        // Content
        $mail->isHTML(true);
        $mail->Subject = 'Kode OTP untuk Reset Password';
        $mail->Body    = 'Kode OTP Anda adalah: <b>' . $otp . '</b>. Kode ini berlaku selama 5 menit.';

        $mail->send();
        echo json_encode(['success' => true, 'message' => 'Kode OTP telah dikirim ke email Anda.']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Gagal mengirim OTP. Error: ' . $mail->ErrorInfo]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Method tidak diizinkan']);
}
?>