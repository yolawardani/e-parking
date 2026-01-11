<?php

$host = "localhost";
$username = "root";  // Ganti dengan username MySQL Anda
$password = "";      // Ganti dengan password MySQL Anda
$database = "e-parkir";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$database;charset=latin1", $username, $password);
    
    // Set mode error PDO ke exception
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $conn = $pdo;     // Untuk file login.php yang pakai $conn
    $koneksi = $pdo;  // Untuk file lama yang pakai $koneksi
    
    // echo "Koneksi database berhasil!";
    
} catch(PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}
?>