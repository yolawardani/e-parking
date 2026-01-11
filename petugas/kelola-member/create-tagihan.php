<?php
session_start();

// Cek apakah pengguna sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php");
    exit();
}

// Include file config untuk koneksi database
require_once '../../config.php';
$pdo = $conn;

// Proses pembuatan tagihan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $member_id = $_POST['member_id'] ?? '';
    $periode_tagihan = $_POST['periode_tagihan'] ?? '';
    
    if (empty($member_id) || empty($periode_tagihan)) {
        header("Location: edit-member.php?id=" . $member_id . "&error=invalid_data");
        exit();
    }
    
    // Format periode tagihan menjadi tanggal 2
    $periode_tagihan = date('Y-m-02', strtotime($periode_tagihan));
    
    try {
        // Cek apakah tagihan untuk periode ini sudah ada
        $stmt = $pdo->prepare("SELECT id FROM tagihan_member WHERE id_member = ? AND periode_tagihan = ?");
        $stmt->execute([$member_id, $periode_tagihan]);
        
        if ($stmt->fetch()) {
            header("Location: edit-member.php?id=" . $member_id . "&error=tagihan_sudah_ada");
            exit();
        }
        
        // Buat tagihan baru
        $stmt = $pdo->prepare("
            INSERT INTO tagihan_member 
            (id_member, periode_tagihan, jumlah, status, fid_pergguna, dibuat_pada) 
            VALUES (?, ?, 150000, 'belum_lunas', ?, NOW())
        ");
        $stmt->execute([
            $member_id,
            $periode_tagihan,
            $_SESSION['user_id']
        ]);
        
        header("Location: edit-member.php?id=" . $member_id . "&success=tagihan_dibuat");
        exit();
        
    } catch (Exception $e) {
        header("Location: edit-member.php?id=" . $member_id . "&error=create_failed");
        exit();
    }
} else {
    header("Location: kelola-member.php");
    exit();
}
?>