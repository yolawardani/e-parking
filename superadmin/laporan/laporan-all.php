<?php
session_start();
require_once '../../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'superadmin') {
    header('Location: ../../login.php');
    exit();
}

// Ambil data user dari database
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM pengguna WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    session_destroy();
    header('Location: ../../login.php');
    exit();
}

// Fungsi untuk mendapatkan path gambar yang benar
function getImagePath($gambar) {
    if (empty($gambar)) {
        return null;
    }
    
    // Cek jika gambar sudah memiliki path lengkap
    if (strpos($gambar, 'http') === 0) {
        return $gambar;
    }
    
    // Cek jika file exists di berbagai lokasi yang mungkin
    $possible_paths = [
        $gambar,
        '../' . $gambar,
        '../../' . $gambar,
        'uploads/' . basename($gambar),
        '../uploads/' . basename($gambar),
        '../../uploads/' . basename($gambar)
    ];
    
    foreach ($possible_paths as $path) {
        if (file_exists($path)) {
            return $path;
        }
    }
    
    return null;
}

// Include Dompdf library
require_once '../../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

// Ambil data laporan dari database
try {
    // Data laporan member (tagihan yang sudah lunas)
    $stmt_member = $pdo->prepare("
        SELECT tm.*, m.nama, m.id_kartu_anggota, p.username as petugas 
        FROM tagihan_member tm 
        JOIN members m ON tm.id_member = m.id 
        LEFT JOIN pengguna p ON tm.fid_pengguna = p.id 
        WHERE tm.status = 'lunas'
        ORDER BY tm.tanggal_pembayaran DESC
    ");
    $stmt_member->execute();
    $memberReports = $stmt_member->fetchAll(PDO::FETCH_ASSOC);

    // Data laporan non-member (transaksi parkir yang sudah selesai)
    $stmt_non_member = $pdo->prepare("
        SELECT tp.*, p.username as petugas 
        FROM transaksi_parkir tp 
        JOIN pengguna p ON tp.diproses_oleh_id_petugas = p.id 
        WHERE tp.waktu_keluar IS NOT NULL 
        ORDER BY tp.waktu_keluar DESC
    ");
    $stmt_non_member->execute();
    $nonMemberReports = $stmt_non_member->fetchAll(PDO::FETCH_ASSOC);

    // Hitung statistik
    $total_transaksi_member = count($memberReports);
    $total_transaksi_non_member = count($nonMemberReports);
    $total_transaksi = $total_transaksi_member + $total_transaksi_non_member;
    
    // Hitung total pendapatan
    $total_pendapatan_member = 0;
    foreach ($memberReports as $report) {
        $total_pendapatan_member += $report['jumlah'];
    }
    
    $total_pendapatan_non_member = 0;
    foreach ($nonMemberReports as $report) {
        $total_pendapatan_non_member += $report['total_biaya'];
    }
    $total_pendapatan = $total_pendapatan_member + $total_pendapatan_non_member;

} catch (PDOException $e) {
    $error = "Terjadi kesalahan: " . $e->getMessage();
    $memberReports = [];
    $nonMemberReports = [];
    $total_transaksi = 0;
    $total_pendapatan = 0;
    $total_transaksi_member = 0;
    $total_transaksi_non_member = 0;
}

// Handle export PDF dengan Dompdf
if (isset($_POST['export_pdf'])) {
    $jenis_laporan = $_POST['jenis_laporan'];
    $tahun = $_POST['tahun'];
    $bulan = $_POST['bulan'];
    
    // Filter data berdasarkan jenis laporan, tahun, dan bulan
    $data_export = [];
    $total_pendapatan_export = 0;
    $total_transaksi_export = 0;
    
    if ($jenis_laporan === 'member') {
        $query = "
            SELECT tm.*, m.nama, m.id_kartu_anggota, p.username as petugas 
            FROM tagihan_member tm 
            JOIN members m ON tm.id_member = m.id 
            LEFT JOIN pengguna p ON tm.fid_pengguna = p.id 
            WHERE tm.status = 'lunas'
        ";
        
        $params = [];
        
        if (!empty($tahun) || !empty($bulan)) {
            $query .= " AND ";
            $conditions = [];
            
            if (!empty($tahun)) {
                $conditions[] = "YEAR(tm.periode_tagihan) = ?";
                $params[] = $tahun;
            }
            
            if (!empty($bulan)) {
                $conditions[] = "MONTH(tm.periode_tagihan) = ?";
                $params[] = $bulan;
            }
            
            $query .= implode(" AND ", $conditions);
        }
        
        $query .= " ORDER BY tm.tanggal_pembayaran DESC";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $data_export = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $judul_laporan = "Laporan Transaksi Member";
        
        foreach ($data_export as $report) {
            $total_pendapatan_export += $report['jumlah'];
        }
        
    } else {
        $query = "
            SELECT tp.*, p.username as petugas 
            FROM transaksi_parkir tp 
            JOIN pengguna p ON tp.diproses_oleh_id_petugas = p.id 
            WHERE tp.waktu_keluar IS NOT NULL
        ";
        
        $params = [];
        
        if (!empty($tahun) || !empty($bulan)) {
            $query .= " AND ";
            $conditions = [];
            
            if (!empty($tahun)) {
                $conditions[] = "YEAR(tp.waktu_keluar) = ?";
                $params[] = $tahun;
            }
            
            if (!empty($bulan)) {
                $conditions[] = "MONTH(tp.waktu_keluar) = ?";
                $params[] = $bulan;
            }
            
            $query .= implode(" AND ", $conditions);
        }
        
        $query .= " ORDER BY tp.waktu_keluar DESC";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $data_export = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $judul_laporan = "Laporan Transaksi Non-Member";
        
        foreach ($data_export as $report) {
            $total_pendapatan_export += $report['total_biaya'];
        }
    }
    
    $total_transaksi_export = count($data_export);
    
    // Generate HTML content untuk PDF
    $html = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Laporan Parkir</title>
        <style>
            body { 
                font-family: DejaVu Sans, sans-serif; 
                margin: 20px; 
                font-size: 12px;
            }
            .header { 
                text-align: center; 
                margin-bottom: 20px; 
                border-bottom: 2px solid #333; 
                padding-bottom: 10px; 
            }
            .header h1 { 
                margin: 0; 
                color: #333; 
                font-size: 18px;
            }
            .header p {
                margin: 5px 0;
                color: #666;
            }
            .info { 
                margin: 15px 0; 
                padding: 10px; 
                background: #f5f5f5; 
                border-radius: 5px; 
            }
            .summary { 
                margin: 15px 0; 
                padding: 10px; 
                background: #e8f4fd; 
                border-radius: 5px; 
            }
            table { 
                width: 100%; 
                border-collapse: collapse; 
                margin: 15px 0; 
                font-size: 10px;
            }
            th, td { 
                border: 1px solid #ddd; 
                padding: 6px; 
                text-align: left; 
            }
            th { 
                background-color: #667eea; 
                color: white; 
                font-weight: bold;
            }
            tr:nth-child(even) { 
                background-color: #f9f9f9; 
            }
            .footer { 
                margin-top: 20px; 
                text-align: center; 
                color: #666; 
                font-size: 10px; 
                border-top: 1px solid #ddd;
                padding-top: 10px;
            }
            .text-right {
                text-align: right;
            }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>LAPORAN PARKIR</h1>
            <p>Sistem Parkir ParkOne - Healthybites Store</p>
        </div>
        
        <div class="info">
            <h3 style="margin: 0 0 10px 0;">INFORMASI LAPORAN</h3>
            <p style="margin: 2px 0;"><strong>Jenis Laporan:</strong> ' . $judul_laporan . '</p>
            <p style="margin: 2px 0;"><strong>Periode:</strong> ' . ($bulan ? date('F', mktime(0, 0, 0, $bulan, 1)) . " " : "") . ($tahun ?: 'Semua Tahun') . '</p>
            <p style="margin: 2px 0;"><strong>Tanggal Export:</strong> ' . date('d F Y') . '</p>
        </div>
        
        <div class="summary">
            <h3 style="margin: 0 0 10px 0;">RINGKASAN LAPORAN</h3>
            <p style="margin: 2px 0;"><strong>Total Transaksi:</strong> ' . number_format($total_transaksi_export) . '</p>
            <p style="margin: 2px 0;"><strong>Total Pendapatan:</strong> Rp ' . number_format($total_pendapatan_export, 0, ',', '.') . '</p>
        </div>
        
        <h3 style="margin: 20px 0 10px 0;">DETAIL TRANSAKSI</h3>';

    if ($jenis_laporan === 'member') {
        $html .= '
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>ID Kartu Anggota</th>
                    <th>Nama Pelanggan</th>
                    <th>Periode</th>
                    <th class="text-right">Jumlah</th>
                    <th class="text-right">Uang Bayar</th>
                    <th class="text-right">Kembalian</th>
                    <th>Petugas</th>
                </tr>
            </thead>
            <tbody>';
        
        $no = 1;
        foreach ($data_export as $report) {
            $periode = new DateTime($report['periode_tagihan']);
            $html .= '
                <tr>
                    <td>' . $no . '</td>
                    <td>' . $report['id_kartu_anggota'] . '</td>
                    <td>' . $report['nama'] . '</td>
                    <td>' . $periode->format('F Y') . '</td>
                    <td class="text-right">Rp ' . number_format($report['jumlah'], 0, ',', '.') . '</td>
                    <td class="text-right">Rp ' . number_format($report['tunai_dibayar'] ?? 0, 0, ',', '.') . '</td>
                    <td class="text-right">Rp ' . number_format($report['kembalian'] ?? 0, 0, ',', '.') . '</td>
                    <td>' . ($report['petugas'] ?? 'System') . '</td>
                </tr>';
            $no++;
        }
    } else {
        $html .= '
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Plat Nomor</th>
                    <th>Token</th>
                    <th>Kategori</th>
                    <th class="text-right">Total Biaya</th>
                    <th class="text-right">Uang Bayar</th>
                    <th class="text-right">Kembalian</th>
                    <th>Petugas</th>
                </tr>
            </thead>
            <tbody>';
        
        $no = 1;
        foreach ($data_export as $report) {
            $html .= '
                <tr>
                    <td>' . $no . '</td>
                    <td>' . $report['plat_nomor'] . '</td>
                    <td>' . $report['token_parkir'] . '</td>
                    <td>' . ucfirst($report['kategori_kendaraan']) . '</td>
                    <td class="text-right">Rp ' . number_format($report['total_biaya'] ?? 0, 0, ',', '.') . '</td>
                    <td class="text-right">Rp ' . number_format($report['tunai_dibayar'] ?? 0, 0, ',', '.') . '</td>
                    <td class="text-right">Rp ' . number_format($report['kembalian'] ?? 0, 0, ',', '.') . '</td>
                    <td>' . $report['petugas'] . '</td>
                </tr>';
            $no++;
        }
    }
    
    $html .= '
            </tbody>
        </table>
        
        <div class="footer">
            <p>Dicetak secara otomatis oleh Sistem Parkir ParkOne - Healthybites Store</p>
        </div>
    </body>
    </html>';

    // Configure Dompdf
    $options = new Options();
    $options->set('isHtml5ParserEnabled', true);
    $options->set('isRemoteEnabled', true);
    $options->set('defaultFont', 'DejaVu Sans');

    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();

    // Output the generated PDF
    $dompdf->stream('laporan_parkir_' . $jenis_laporan . '_' . date('Y-m-d_H-i-s') . '.pdf', [
        'Attachment' => true
    ]);
    
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan - ParkOne</title>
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
        .table-row-hover:hover {
            background-color: #f9fafb;
        }
        .tab-active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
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
            <p class="text-xs text-gray-500 mt-1">Superadmin Dashboard</p>
        </div>
        
        <!-- User Info -->
        <a href="../profile.php" class="block p-4 border-b border-gray-200 flex items-center hover:bg-gray-50 transition-colors">
            <?php 
            $userImagePath = getImagePath($user['gambar']);
            if ($userImagePath): ?>
                <img src="<?php echo htmlspecialchars($userImagePath); ?>" alt="Profile" class="w-12 h-12 rounded-full object-cover mr-3">
            <?php else: ?>
                <div class="w-12 h-12 rounded-full bg-gray-200 flex items-center justify-center mr-3">
                    <i class="fas fa-user-shield text-gray-500"></i>
                </div>
            <?php endif; ?>
            <div>
                <h3 class="font-medium text-gray-800"><?php echo htmlspecialchars($user['username']); ?></h3>
                <p class="text-xs text-gray-500">Superadmin</p>
            </div>
        </a>
        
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
                    <a href="../kelola-petugas/kelola-petugas.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-purple-50 hover:text-purple-600 transition-colors">
                        <i class="fas fa-users-cog mr-3"></i>
                        <span>Kelola Petugas</span>
                    </a>
                </li>
                <li>
                    <a href="#" class="flex items-center px-6 py-3 text-gray-700 hover:bg-purple-50 hover:text-purple-600 transition-colors active-section">
                        <i class="fas fa-chart-bar mr-3 text-purple-600"></i>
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
                <h2 class="text-xl font-bold text-gray-800">Laporan Parkir</h2>
            </div>
            
            <div class="flex items-center space-x-4">
                <div class="hidden md:flex items-center bg-purple-50 px-3 py-1 rounded-full">
                    <div class="w-2 h-2 rounded-full bg-purple-500 mr-2"></div>
                    <span class="text-purple-700 text-sm font-medium">Superadmin</span>
                </div>
                
                <!-- User Menu -->
                <div class="relative">
                    <button id="userMenuButton" class="flex items-center text-gray-700 hover:text-gray-900 focus:outline-none">
                        <?php 
                        $userImagePath = getImagePath($user['gambar']);
                        if ($userImagePath): ?>
                            <img src="<?php echo htmlspecialchars($userImagePath); ?>" alt="Profile" class="w-8 h-8 rounded-full object-cover mr-2">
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
                        <a href="../profile.php" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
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
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6">
                <div>
                    <h1 class="text-2xl font-bold text-gray-800 mb-2">Laporan Parkir</h1>
                    <p class="text-gray-600">Lihat dan analisis data transaksi parkir</p>
                </div>
                <div class="mt-4 md:mt-0 flex space-x-2">
                    <!-- Form untuk export PDF -->
                    <form method="POST" class="flex items-center space-x-2">
                        <input type="hidden" name="jenis_laporan" id="pdf_jenis_laporan" value="member">
                        <input type="hidden" name="tahun" id="pdf_tahun" value="">
                        <input type="hidden" name="bulan" id="pdf_bulan" value="">
                        <button type="submit" name="export_pdf" class="bg-green-500 text-white px-4 py-2 rounded-lg font-medium transition-all hover:bg-green-600 flex items-center">
                            <i class="fas fa-file-pdf mr-2"></i> Export PDF
                        </button>
                    </form>
                </div>
            </div>

            <!-- Filter Section -->
            <div class="bg-white rounded-xl shadow-md p-6 mb-6 card-hover">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label for="yearFilter" class="block text-gray-700 font-medium mb-2">Tahun</label>
                        <select id="yearFilter" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500">
                            <option value="">Semua Tahun</option>
                            <?php
                            $current_year = date('Y');
                            for ($year = $current_year; $year >= 2020; $year--) {
                                echo "<option value='$year'>$year</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div>
                        <label for="monthFilter" class="block text-gray-700 font-medium mb-2">Bulan</label>
                        <select id="monthFilter" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500">
                            <option value="">Semua Bulan</option>
                            <option value="1">Januari</option>
                            <option value="2">Februari</option>
                            <option value="3">Maret</option>
                            <option value="4">April</option>
                            <option value="5">Mei</option>
                            <option value="6">Juni</option>
                            <option value="7">Juli</option>
                            <option value="8">Agustus</option>
                            <option value="9">September</option>
                            <option value="10">Oktober</option>
                            <option value="11">November</option>
                            <option value="12">Desember</option>
                        </select>
                    </div>
                    <div>
                        <label for="reportType" class="block text-gray-700 font-medium mb-2">Jenis Laporan</label>
                        <div class="flex border border-gray-300 rounded-lg overflow-hidden">
                            <button id="memberTab" class="flex-1 py-3 text-center font-medium tab-active">Member</button>
                            <button id="nonMemberTab" class="flex-1 py-3 text-center font-medium bg-gray-100 text-gray-700">Non-Member</button>
                        </div>
                    </div>
                    <div class="flex items-end">
                        <button id="filterBtn" class="btn-primary text-white w-full py-3 rounded-lg font-medium transition-all hover:shadow-lg flex items-center justify-center">
                            <i class="fas fa-filter mr-2"></i> Terapkan Filter
                        </button>
                    </div>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                <div class="bg-white rounded-xl shadow-md p-6 card-hover">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-gray-500 text-sm">Total Transaksi</p>
                            <h3 class="text-2xl font-bold text-gray-800 mt-1" id="totalTransactions"><?php echo number_format($total_transaksi); ?></h3>
                            <p class="text-green-500 text-sm mt-1">
                                <i class="fas fa-chart-line mr-1"></i> Data Real-time
                            </p>
                        </div>
                        <div class="w-12 h-12 rounded-full bg-blue-100 flex items-center justify-center">
                            <i class="fas fa-receipt text-blue-600"></i>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-xl shadow-md p-6 card-hover">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-gray-500 text-sm">Total Pendapatan</p>
                            <h3 class="text-2xl font-bold text-gray-800 mt-1" id="totalRevenue">Rp <?php echo number_format($total_pendapatan, 0, ',', '.'); ?></h3>
                            <p class="text-green-500 text-sm mt-1">
                                <i class="fas fa-chart-line mr-1"></i> Data Real-time
                            </p>
                        </div>
                        <div class="w-12 h-12 rounded-full bg-green-100 flex items-center justify-center">
                            <i class="fas fa-money-bill-wave text-green-600"></i>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-xl shadow-md p-6 card-hover">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-gray-500 text-sm">Transaksi Member</p>
                            <h3 class="text-2xl font-bold text-gray-800 mt-1" id="memberTransactions"><?php echo number_format($total_transaksi_member); ?></h3>
                            <p class="text-green-500 text-sm mt-1">
                                <i class="fas fa-chart-line mr-1"></i> Data Real-time
                            </p>
                        </div>
                        <div class="w-12 h-12 rounded-full bg-purple-100 flex items-center justify-center">
                            <i class="fas fa-user-check text-purple-600"></i>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-xl shadow-md p-6 card-hover">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-gray-500 text-sm">Transaksi Non-Member</p>
                            <h3 class="text-2xl font-bold text-gray-800 mt-1" id="nonMemberTransactions"><?php echo number_format($total_transaksi_non_member); ?></h3>
                            <p class="text-green-500 text-sm mt-1">
                                <i class="fas fa-chart-line mr-1"></i> Data Real-time
                            </p>
                        </div>
                        <div class="w-12 h-12 rounded-full bg-orange-100 flex items-center justify-center">
                            <i class="fas fa-user-clock text-orange-600"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Report Table -->
            <div class="bg-white rounded-xl shadow-lg overflow-hidden">
                <div class="p-6 border-b border-gray-200 flex justify-between items-center">
                    <h3 class="text-xl font-bold text-gray-800" id="tableTitle">Laporan Transaksi Member</h3>
                    <div class="text-sm text-gray-500">
                        Diperbarui: <span id="lastUpdated"><?php echo date('d M Y H:i'); ?></span>
                    </div>
                </div>
                
                <div class="overflow-x-auto">
                    <!-- Member Report Table -->
                    <table class="w-full" id="memberTable">
                        <thead class="bg-gradient-to-r from-purple-500 to-indigo-600">
                            <tr>
                                <th class="py-4 px-6 text-left text-white font-medium text-sm uppercase tracking-wider">No</th>
                                <th class="py-4 px-6 text-left text-white font-medium text-sm uppercase tracking-wider">ID Kartu Anggota</th>
                                <th class="py-4 px-6 text-left text-white font-medium text-sm uppercase tracking-wider">Nama Pelanggan</th>
                                <th class="py-4 px-6 text-left text-white font-medium text-sm uppercase tracking-wider">Periode</th>
                                <th class="py-4 px-6 text-left text-white font-medium text-sm uppercase tracking-wider">Jumlah</th>
                                <th class="py-4 px-6 text-left text-white font-medium text-sm uppercase tracking-wider">Uang Bayar</th>
                                <th class="py-4 px-6 text-left text-white font-medium text-sm uppercase tracking-wider">Kembalian</th>
                                <th class="py-4 px-6 text-left text-white font-medium text-sm uppercase tracking-wider">Petugas</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200" id="memberTableBody">
                            <!-- Data laporan member akan dimuat di sini -->
                        </tbody>
                    </table>
                    
                    <!-- Non-Member Report Table -->
                    <table class="w-full hidden" id="nonMemberTable">
                        <thead class="bg-gradient-to-r from-cyan-500 to-blue-500">
                            <tr>
                                <th class="py-4 px-6 text-left text-white font-medium text-sm uppercase tracking-wider">No</th>
                                <th class="py-4 px-6 text-left text-white font-medium text-sm uppercase tracking-wider">Plat Nomor</th>
                                <th class="py-4 px-6 text-left text-white font-medium text-sm uppercase tracking-wider">Token</th>
                                <th class="py-4 px-6 text-left text-white font-medium text-sm uppercase tracking-wider">Kategori</th>
                                <th class="py-4 px-6 text-left text-white font-medium text-sm uppercase tracking-wider">Total Biaya</th>
                                <th class="py-4 px-6 text-left text-white font-medium text-sm uppercase tracking-wider">Uang Bayar</th>
                                <th class="py-4 px-6 text-left text-white font-medium text-sm uppercase tracking-wider">Kembalian</th>
                                <th class="py-4 px-6 text-left text-white font-medium text-sm uppercase tracking-wider">Petugas</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200" id="nonMemberTableBody">
                            <!-- Data laporan non-member akan dimuat di sini -->
                        </tbody>
                    </table>
                </div>
                
                <!-- Empty State -->
                <div id="emptyState" class="hidden py-12 text-center">
                    <div class="w-24 h-24 mx-auto rounded-full bg-gray-100 flex items-center justify-center mb-4">
                        <i class="fas fa-chart-bar text-gray-400 text-3xl"></i>
                    </div>
                    <h3 class="text-lg font-medium text-gray-700 mb-2">Tidak ada data laporan</h3>
                    <p class="text-gray-500 mb-6">Coba ubah filter pencarian untuk melihat data</p>
                </div>
                
                <!-- Pagination -->
                <div class="px-6 py-4 border-t border-gray-200 flex items-center justify-between">
                    <div class="text-sm text-gray-700">
                        Menampilkan <span id="startItem">1</span> - <span id="endItem">10</span> dari <span id="totalItems">0</span> transaksi
                    </div>
                    <div class="flex space-x-2">
                        <button id="prevPage" class="px-3 py-1 border border-gray-300 rounded text-sm disabled:opacity-50 hover:bg-gray-50 transition-colors" disabled>
                            <i class="fas fa-chevron-left"></i>
                        </button>
                        <button id="nextPage" class="px-3 py-1 border border-gray-300 rounded text-sm disabled:opacity-50 hover:bg-gray-50 transition-colors" disabled>
                            <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Data real dari database
        const memberReports = <?php echo json_encode($memberReports); ?>;
        const nonMemberReports = <?php echo json_encode($nonMemberReports); ?>;

        // Variabel global
        let currentPage = 1;
        const itemsPerPage = 5;
        let currentReportType = 'member';
        let filteredReports = [...memberReports];

        // DOM Elements
        const memberTable = document.getElementById('memberTable');
        const nonMemberTable = document.getElementById('nonMemberTable');
        const memberTableBody = document.getElementById('memberTableBody');
        const nonMemberTableBody = document.getElementById('nonMemberTableBody');
        const emptyState = document.getElementById('emptyState');
        const yearFilter = document.getElementById('yearFilter');
        const monthFilter = document.getElementById('monthFilter');
        const memberTab = document.getElementById('memberTab');
        const nonMemberTab = document.getElementById('nonMemberTab');
        const filterBtn = document.getElementById('filterBtn');
        const tableTitle = document.getElementById('tableTitle');
        const prevPage = document.getElementById('prevPage');
        const nextPage = document.getElementById('nextPage');
        const startItem = document.getElementById('startItem');
        const endItem = document.getElementById('endItem');
        const totalItems = document.getElementById('totalItems');
        const userMenuButton = document.getElementById('userMenuButton');
        const userDropdown = document.getElementById('userDropdown');
        const pdfJenisLaporan = document.getElementById('pdf_jenis_laporan');
        const pdfTahun = document.getElementById('pdf_tahun');
        const pdfBulan = document.getElementById('pdf_bulan');

        // Toggle sidebar on mobile
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            const sidebar = document.querySelector('.sidebar');
            sidebar.classList.toggle('hidden');
            sidebar.classList.toggle('md:flex');
        });

        // Toggle user dropdown
        userMenuButton.addEventListener('click', function(e) {
            e.stopPropagation();
            userDropdown.classList.toggle('hidden');
        });

        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (!userMenuButton.contains(e.target) && !userDropdown.contains(e.target)) {
                userDropdown.classList.add('hidden');
            }
        });

        // Initialize the page
        function initPage() {
            renderReportsTable();
            setupEventListeners();
            updateStats();
        }

        // Update statistics
        function updateStats() {
            document.getElementById('totalTransactions').textContent = filteredReports.length.toLocaleString('id-ID');
            
            let totalRevenue = 0;
            if (currentReportType === 'member') {
                totalRevenue = filteredReports.reduce((sum, report) => sum + parseFloat(report.jumlah), 0);
            } else {
                totalRevenue = filteredReports.reduce((sum, report) => sum + parseFloat(report.total_biaya || 0), 0);
            }
            document.getElementById('totalRevenue').textContent = 'Rp ' + totalRevenue.toLocaleString('id-ID');
            
            document.getElementById('memberTransactions').textContent = 
                currentReportType === 'member' ? filteredReports.length.toLocaleString('id-ID') : '0';
            document.getElementById('nonMemberTransactions').textContent = 
                currentReportType === 'nonMember' ? filteredReports.length.toLocaleString('id-ID') : '0';
        }

        // Render reports table based on current type
        function renderReportsTable() {
            // Calculate pagination
            const startIndex = (currentPage - 1) * itemsPerPage;
            const endIndex = Math.min(startIndex + itemsPerPage, filteredReports.length);
            const paginatedReports = filteredReports.slice(startIndex, endIndex);
            
            // Update pagination info
            startItem.textContent = filteredReports.length > 0 ? startIndex + 1 : 0;
            endItem.textContent = endIndex;
            totalItems.textContent = filteredReports.length;
            
            // Enable/disable pagination buttons
            prevPage.disabled = currentPage === 1;
            nextPage.disabled = endIndex >= filteredReports.length;
            
            // Show empty state if no reports
            if (filteredReports.length === 0) {
                memberTableBody.innerHTML = '';
                nonMemberTableBody.innerHTML = '';
                emptyState.classList.remove('hidden');
                memberTable.classList.add('hidden');
                nonMemberTable.classList.add('hidden');
                return;
            }
            
            // Hide empty state
            emptyState.classList.add('hidden');
            
            // Show the correct table
            if (currentReportType === 'member') {
                memberTable.classList.remove('hidden');
                nonMemberTable.classList.add('hidden');
                tableTitle.textContent = 'Laporan Transaksi Member';
                renderMemberTable(paginatedReports, startIndex);
            } else {
                memberTable.classList.add('hidden');
                nonMemberTable.classList.remove('hidden');
                tableTitle.textContent = 'Laporan Transaksi Non-Member';
                renderNonMemberTable(paginatedReports, startIndex);
            }
            
            updateStats();
        }

        // Render member table
        function renderMemberTable(reports, startIndex) {
            let tableHTML = '';
            reports.forEach((report, index) => {
                const rowNumber = startIndex + index + 1;
                const periode = new Date(report['periode_tagihan']).toLocaleDateString('id-ID', {
                    month: 'long',
                    year: 'numeric'
                });
                
                tableHTML += `
                    <tr class="table-row-hover">
                        <td class="py-4 px-6 text-gray-700 font-medium">${rowNumber}</td>
                        <td class="py-4 px-6">
                            <div class="font-medium text-gray-800">${report.id_kartu_anggota}</div>
                        </td>
                        <td class="py-4 px-6 text-gray-700">${report.nama}</td>
                        <td class="py-4 px-6">
                            <div class="text-gray-700 bg-gray-100 px-3 py-1 rounded-full text-sm inline-block">${periode}</div>
                        </td>
                        <td class="py-4 px-6 text-gray-700">Rp ${parseFloat(report.jumlah).toLocaleString('id-ID')}</td>
                        <td class="py-4 px-6 text-gray-700">Rp ${parseFloat(report.tunai_dibayar || 0).toLocaleString('id-ID')}</td>
                        <td class="py-4 px-6 text-gray-700">Rp ${parseFloat(report.kembalian || 0).toLocaleString('id-ID')}</td>
                        <td class="py-4 px-6">
                            <div class="flex items-center">
                                <div class="w-8 h-8 rounded-full bg-purple-100 flex items-center justify-center mr-2">
                                    <i class="fas fa-user text-purple-600 text-xs"></i>
                                </div>
                                <span class="text-gray-700">${report.petugas || 'System'}</span>
                            </div>
                        </td>
                    </tr>
                `;
            });
            
            memberTableBody.innerHTML = tableHTML;
        }

        // Render non-member table
        function renderNonMemberTable(reports, startIndex) {
            let tableHTML = '';
            reports.forEach((report, index) => {
                const rowNumber = startIndex + index + 1;
                
                tableHTML += `
                    <tr class="table-row-hover">
                        <td class="py-4 px-6 text-gray-700 font-medium">${rowNumber}</td>
                        <td class="py-4 px-6">
                            <div class="font-medium text-gray-800">${report.plat_nomor}</div>
                        </td>
                        <td class="py-4 px-6">
                            <div class="text-gray-700 bg-gray-100 px-3 py-1 rounded-full text-sm inline-block">${report.token_parkir}</div>
                        </td>
                        <td class="py-4 px-6">
                            <div class="text-gray-700 bg-gray-100 px-3 py-1 rounded-full text-sm inline-block capitalize">${report.kategori_kendaraan}</div>
                        </td>
                        <td class="py-4 px-6 text-gray-700">Rp ${parseFloat(report.total_biaya || 0).toLocaleString('id-ID')}</td>
                        <td class="py-4 px-6 text-gray-700">Rp ${parseFloat(report.tunai_dibayar || 0).toLocaleString('id-ID')}</td>
                        <td class="py-4 px-6 text-gray-700">Rp ${parseFloat(report.kembalian || 0).toLocaleString('id-ID')}</td>
                        <td class="py-4 px-6">
                            <div class="flex items-center">
                                <div class="w-8 h-8 rounded-full bg-cyan-100 flex items-center justify-center mr-2">
                                    <i class="fas fa-user text-cyan-600 text-xs"></i>
                                </div>
                                <span class="text-gray-700">${report.petugas}</span>
                            </div>
                        </td>
                    </tr>
                `;
            });
            
            nonMemberTableBody.innerHTML = tableHTML;
        }

        // Filter reports based on selected filters
        function filterReports() {
            const yearValue = yearFilter.value;
            const monthValue = monthFilter.value;
            
            // Update PDF form values
            pdfJenisLaporan.value = currentReportType;
            pdfTahun.value = yearValue;
            pdfBulan.value = monthValue;
            
            // Determine which dataset to use
            const sourceData = currentReportType === 'member' ? memberReports : nonMemberReports;
            
            filteredReports = sourceData.filter(report => {
                let match = true;
                
                if (yearValue) {
                    if (currentReportType === 'member') {
                        const reportYear = new Date(report.periode_tagihan).getFullYear().toString();
                        if (reportYear !== yearValue) match = false;
                    } else {
                        const reportYear = new Date(report.waktu_keluar).getFullYear().toString();
                        if (reportYear !== yearValue) match = false;
                    }
                }
                
                if (monthValue && match) {
                    if (currentReportType === 'member') {
                        const reportMonth = (new Date(report.periode_tagihan).getMonth() + 1).toString();
                        if (reportMonth !== monthValue) match = false;
                    } else {
                        const reportMonth = (new Date(report.waktu_keluar).getMonth() + 1).toString();
                        if (reportMonth !== monthValue) match = false;
                    }
                }
                
                return match;
            });
            
            // Reset to first page when filtering
            currentPage = 1;
        }

        // Setup event listeners
        function setupEventListeners() {
            // Report type tabs
            memberTab.addEventListener('click', function() {
                currentReportType = 'member';
                memberTab.classList.remove('bg-gray-100', 'text-gray-700');
                memberTab.classList.add('tab-active');
                nonMemberTab.classList.remove('tab-active');
                nonMemberTab.classList.add('bg-gray-100', 'text-gray-700');
                filterReports();
                renderReportsTable();
            });
            
            nonMemberTab.addEventListener('click', function() {
                currentReportType = 'nonMember';
                nonMemberTab.classList.remove('bg-gray-100', 'text-gray-700');
                nonMemberTab.classList.add('tab-active');
                memberTab.classList.remove('tab-active');
                memberTab.classList.add('bg-gray-100', 'text-gray-700');
                filterReports();
                renderReportsTable();
            });
            
            // Filter button
            filterBtn.addEventListener('click', function() {
                filterReports();
                renderReportsTable();
            });
            
            // Pagination
            prevPage.addEventListener('click', () => {
                if (currentPage > 1) {
                    currentPage--;
                    renderReportsTable();
                }
            });
            
            nextPage.addEventListener('click', () => {
                if (currentPage * itemsPerPage < filteredReports.length) {
                    currentPage++;
                    renderReportsTable();
                }
            });
        }

        // Initialize the page
        document.addEventListener('DOMContentLoaded', initPage);
    </script>
</body>
</html>