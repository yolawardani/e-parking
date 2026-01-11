<?php
session_start();
require_once '../../config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

// Get user data
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM pengguna WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    session_destroy();
    header('Location: ../../login.php');
    exit();
}

// Include Dompdf library
require_once '../../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

// Ambil data laporan dari database HANYA untuk petugas yang login
try {
    // Data laporan member (tagihan yang sudah lunas dan diproses oleh petugas ini)
    $stmt_member = $pdo->prepare("
        SELECT tm.*, m.nama, m.id_kartu_anggota 
        FROM tagihan_member tm 
        JOIN members m ON tm.id_member = m.id 
        WHERE tm.status = 'lunas' AND tm.fid_pengguna = ?
        ORDER BY tm.tanggal_pembayaran DESC
    ");
    $stmt_member->execute([$user_id]);
    $memberReports = $stmt_member->fetchAll(PDO::FETCH_ASSOC);

    // Data laporan non-member (transaksi parkir yang sudah selesai dan diproses oleh petugas ini)
    $stmt_non_member = $pdo->prepare("
        SELECT tp.* 
        FROM transaksi_parkir tp 
        WHERE tp.waktu_keluar IS NOT NULL AND tp.diproses_oleh_id_petugas = ?
        ORDER BY tp.waktu_keluar DESC
    ");
    $stmt_non_member->execute([$user_id]);
    $nonMemberReports = $stmt_non_member->fetchAll(PDO::FETCH_ASSOC);

    // Hitung statistik untuk petugas ini
    $total_transaksi_member = count($memberReports);
    $total_transaksi_non_member = count($nonMemberReports);
    $total_transaksi = $total_transaksi_member + $total_transaksi_non_member;
    
    // Hitung total pendapatan untuk petugas ini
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
    
    // Filter data berdasarkan jenis laporan, tahun, bulan, dan HANYA untuk petugas ini
    $data_export = [];
    $total_pendapatan_export = 0;
    $total_transaksi_export = 0;
    
    if ($jenis_laporan === 'member') {
        $query = "
            SELECT tm.*, m.nama, m.id_kartu_anggota 
            FROM tagihan_member tm 
            JOIN members m ON tm.id_member = m.id 
            WHERE tm.status = 'lunas' AND tm.fid_pengguna = ?
        ";
        
        $params = [$user_id];
        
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
            SELECT tp.* 
            FROM transaksi_parkir tp 
            WHERE tp.waktu_keluar IS NOT NULL AND tp.diproses_oleh_id_petugas = ?
        ";
        
        $params = [$user_id];
        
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
        <title>Laporan Parkir - Petugas</title>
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
            <h1>LAPORAN PARKIR - PETUGAS</h1>
            <p>Sistem Parkir ParkOne - Healthybites Store</p>
            <p>Petugas: ' . htmlspecialchars($user['username']) . '</p>
        </div>
        
        <div class="info">
            <h3 style="margin: 0 0 10px 0;">INFORMASI LAPORAN</h3>
            <p style="margin: 2px 0;"><strong>Jenis Laporan:</strong> ' . $judul_laporan . '</p>
            <p style="margin: 2px 0;"><strong>Periode:</strong> ' . ($bulan ? date('F', mktime(0, 0, 0, $bulan, 1)) . " " : "") . ($tahun ?: 'Semua Tahun') . '</p>
            <p style="margin: 2px 0;"><strong>Tanggal Export:</strong> ' . date('d F Y') . '</p>
            <p style="margin: 2px 0;"><strong>Petugas:</strong> ' . htmlspecialchars($user['username']) . '</p>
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
                </tr>';
            $no++;
        }
    }
    
    $html .= '
            </tbody>
        </table>
        
        <div class="footer">
            <p>Dicetak secara otomatis oleh Sistem Parkir ParkOne - Healthybites Store</p>
            <p>Petugas: ' . htmlspecialchars($user['username']) . '</p>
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
        .input-focus:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.2);
        }
        .tab-active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .table-row-hover:hover {
            background-color: #f9fafb;
        }
        .pagination-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        .pagination-btn:disabled:hover {
            background-color: #f3f4f6;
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
        <div class="p-4 border-b border-gray-200 flex items-center">
            <?php 
            // PERBAIKAN: Path foto profil
            $gambar_path = '';
            if (!empty($user['gambar'])) {
                // Cek jika path sudah mengandung 'uploads/'
                if (strpos($user['gambar'], 'uploads/') === 0) {
                    $gambar_path = '../../' . $user['gambar'];
                } else {
                    $gambar_path = '../../uploads/' . $user['gambar'];
                }
                
                // Cek jika file exists
                if (!file_exists($gambar_path)) {
                    $gambar_path = '';
                }
            }
            ?>
            
            <?php if (!empty($gambar_path)): ?>
                <img src="<?php echo htmlspecialchars($gambar_path); ?>" alt="Profile" class="w-12 h-12 rounded-full object-cover mr-3">
            <?php else: ?>
                <div class="w-12 h-12 rounded-full bg-gray-200 flex items-center justify-center mr-3">
                    <i class="fas fa-user text-gray-500"></i>
                </div>
            <?php endif; ?>
            <div>
                <h3 class="font-medium text-gray-800"><?php echo htmlspecialchars($user['username']); ?></h3>
                <p class="text-xs text-gray-500">Petugas Parkir</p>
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
                    <a href="../kelola-member/kelola-member.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-purple-50 hover:text-purple-600 transition-colors">
                        <i class="fas fa-users mr-3"></i>
                        <span>Kelola Member</span>
                    </a>
                </li>
                <li>
                    <a href="../kelola-nm/kelola-nm.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-purple-50 hover:text-purple-600 transition-colors">
                        <i class="fas fa-user-clock mr-3"></i>
                        <span>Kelola Non-Member</span>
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
                <div>
                    <h2 class="text-xl font-bold text-gray-800">Laporan</h2>
                    <p class="text-sm text-gray-600">Transaksi yang Anda tangani</p>
                </div>
            </div>
            
            <div class="flex items-center space-x-4">
                <!-- User Menu -->
                <div class="relative">
                    <button id="userMenuButton" class="flex items-center text-gray-700 hover:text-gray-900">
                        <?php if (!empty($gambar_path)): ?>
                            <img src="<?php echo htmlspecialchars($gambar_path); ?>" alt="Profile" class="w-8 h-8 rounded-full object-cover mr-2">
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
                        <a href="#" class="block px-4 py-2 text-gray-700 hover:bg-gray-100 transition-colors">
                            <i class="fas fa-user mr-2"></i> Profil Saya
                        </a>
                        <div class="border-t border-gray-200 my-1"></div>
                        <a href="../../logout.php" class="block px-4 py-2 text-gray-700 hover:bg-red-50 hover:text-red-600 transition-colors">
                            <i class="fas fa-sign-out-alt mr-2"></i> Keluar
                        </a>
                    </div>
                </div>
            </div>
        </header>

        <!-- Dashboard Content -->
        <div class="flex-1 p-6 overflow-y-auto">
            <!-- Stats Overview -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                <div class="bg-white rounded-xl shadow-sm p-4 card-hover">
                    <div class="flex justify-between items-center">
                        <div>
                            <p class="text-gray-500 text-sm">Total Pendapatan Anda</p>
                            <h3 class="text-2xl font-bold text-gray-800 mt-1" id="totalRevenue">Rp <?php echo number_format($total_pendapatan, 0, ',', '.'); ?></h3>
                            <p class="text-green-500 text-xs mt-1">
                                <i class="fas fa-chart-line mr-1"></i> Data Real-time
                            </p>
                        </div>
                        <div class="w-10 h-10 rounded-full bg-green-100 flex items-center justify-center">
                            <i class="fas fa-money-bill-wave text-green-600"></i>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-xl shadow-sm p-4 card-hover">
                    <div class="flex justify-between items-center">
                        <div>
                            <p class="text-gray-500 text-sm">Transaksi Member Anda</p>
                            <h3 class="text-2xl font-bold text-gray-800 mt-1" id="memberTransactions"><?php echo number_format($total_transaksi_member); ?></h3>
                            <p class="text-green-500 text-xs mt-1">
                                <i class="fas fa-chart-line mr-1"></i> Data Real-time
                            </p>
                        </div>
                        <div class="w-10 h-10 rounded-full bg-blue-100 flex items-center justify-center">
                            <i class="fas fa-users text-blue-600"></i>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-xl shadow-sm p-4 card-hover">
                    <div class="flex justify-between items-center">
                        <div>
                            <p class="text-gray-500 text-sm">Transaksi Non-Member Anda</p>
                            <h3 class="text-2xl font-bold text-gray-800 mt-1" id="nonMemberTransactions"><?php echo number_format($total_transaksi_non_member); ?></h3>
                            <p class="text-green-500 text-xs mt-1">
                                <i class="fas fa-chart-line mr-1"></i> Data Real-time
                            </p>
                        </div>
                        <div class="w-10 h-10 rounded-full bg-purple-100 flex items-center justify-center">
                            <i class="fas fa-user-clock text-purple-600"></i>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-xl shadow-sm p-4 card-hover">
                    <div class="flex justify-between items-center">
                        <div>
                            <p class="text-gray-500 text-sm">Total Transaksi Anda</p>
                            <h3 class="text-2xl font-bold text-gray-800 mt-1" id="totalTransactions"><?php echo number_format($total_transaksi); ?></h3>
                            <p class="text-green-500 text-xs mt-1">
                                <i class="fas fa-chart-line mr-1"></i> Data Real-time
                            </p>
                        </div>
                        <div class="w-10 h-10 rounded-full bg-orange-100 flex items-center justify-center">
                            <i class="fas fa-receipt text-orange-600"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- PERBAIKAN: Layout Filter yang lebih rapi -->
            <div class="bg-white rounded-2xl shadow-lg p-6 mb-6 card-hover">
                <div class="grid grid-cols-1 lg:grid-cols-5 gap-4 items-end">
                    <!-- Year Filter -->
                    <div>
                        <label class="block text-gray-700 text-sm font-medium mb-2">Tahun</label>
                        <select id="yearFilter" class="w-full px-4 py-3 border border-gray-300 rounded-lg input-focus focus:outline-none">
                            <option value="">Semua Tahun</option>
                            <?php
                            $current_year = date('Y');
                            for ($year = $current_year; $year >= 2020; $year--) {
                                echo "<option value='$year'>$year</option>";
                            }
                            ?>
                        </select>
                    </div>
                    
                    <!-- Month Filter -->
                    <div>
                        <label class="block text-gray-700 text-sm font-medium mb-2">Bulan</label>
                        <select id="monthFilter" class="w-full px-4 py-3 border border-gray-300 rounded-lg input-focus focus:outline-none">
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

                    <!-- Type Filter -->
                    <div>
                        <label class="block text-gray-700 text-sm font-medium mb-2">Jenis Laporan</label>
                        <div class="flex border border-gray-300 rounded-lg overflow-hidden">
                            <button id="memberTab" class="flex-1 py-3 text-center font-medium tab-active">Member</button>
                            <button id="nonMemberTab" class="flex-1 py-3 text-center font-medium bg-gray-100 text-gray-700">Non-Member</button>
                        </div>
                    </div>

                    <!-- PDF Export Button -->
                    <div>
                        <form method="POST" class="flex items-center space-x-2">
                            <input type="hidden" name="jenis_laporan" id="pdf_jenis_laporan" value="member">
                            <input type="hidden" name="tahun" id="pdf_tahun" value="">
                            <input type="hidden" name="bulan" id="pdf_bulan" value="">
                            <button type="submit" name="export_pdf" class="btn-secondary text-white w-full py-3 rounded-lg font-medium transition-all hover:shadow-lg flex items-center justify-center">
                                <i class="fas fa-file-pdf mr-2"></i> Download PDF
                            </button>
                        </form>
                    </div>

                    <!-- Apply Filter Button -->
                    <div>
                        <button id="applyFilter" class="btn-primary text-white w-full py-3 rounded-lg font-medium transition-all hover:shadow-lg flex items-center justify-center">
                            <i class="fas fa-filter mr-2"></i> Terapkan Filter
                        </button>
                    </div>
                </div>
            </div>

            <!-- Reports Table -->
            <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
                <div class="overflow-x-auto">
                    <!-- Member Report Table -->
                    <table class="w-full" id="memberTable">
                        <thead>
                            <tr class="bg-gradient-to-r from-purple-500 to-indigo-600">
                                <th class="py-4 px-6 text-left text-white font-medium text-sm uppercase tracking-wider">No</th>
                                <th class="py-4 px-6 text-left text-white font-medium text-sm uppercase tracking-wider">ID Kartu Anggota</th>
                                <th class="py-4 px-6 text-left text-white font-medium text-sm uppercase tracking-wider">Nama Pelanggan</th>
                                <th class="py-4 px-6 text-left text-white font-medium text-sm uppercase tracking-wider">Periode</th>
                                <th class="py-4 px-6 text-left text-white font-medium text-sm uppercase tracking-wider">Jumlah</th>
                                <th class="py-4 px-6 text-left text-white font-medium text-sm uppercase tracking-wider">Uang Bayar</th>
                                <th class="py-4 px-6 text-left text-white font-medium text-sm uppercase tracking-wider">Kembalian</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200" id="memberTableBody">
                            <!-- Data akan diisi oleh JavaScript -->
                        </tbody>
                    </table>
                    
                    <!-- Non-Member Report Table -->
                    <table class="w-full hidden" id="nonMemberTable">
                        <thead>
                            <tr class="bg-gradient-to-r from-cyan-500 to-blue-500">
                                <th class="py-4 px-6 text-left text-white font-medium text-sm uppercase tracking-wider">No</th>
                                <th class="py-4 px-6 text-left text-white font-medium text-sm uppercase tracking-wider">Plat Nomor</th>
                                <th class="py-4 px-6 text-left text-white font-medium text-sm uppercase tracking-wider">Token</th>
                                <th class="py-4 px-6 text-left text-white font-medium text-sm uppercase tracking-wider">Kategori</th>
                                <th class="py-4 px-6 text-left text-white font-medium text-sm uppercase tracking-wider">Total Biaya</th>
                                <th class="py-4 px-6 text-left text-white font-medium text-sm uppercase tracking-wider">Uang Bayar</th>
                                <th class="py-4 px-6 text-left text-white font-medium text-sm uppercase tracking-wider">Kembalian</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200" id="nonMemberTableBody">
                            <!-- Data akan diisi oleh JavaScript -->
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
                
                <!-- PERBAIKAN: Pagination dengan limit 5 records -->
                <div class="bg-gray-50 px-6 py-4 border-t border-gray-200">
                    <div class="flex flex-col md:flex-row justify-between items-center space-y-4 md:space-y-0">
                        <div class="text-sm text-gray-600">
                            <span id="display-count">Menampilkan 0 dari 0 transaksi</span>
                        </div>
                        
                        <div class="flex items-center space-x-4">
                            <div class="text-sm text-gray-600">
                                Halaman <span id="current-page">1</span> dari <span id="total-pages">1</span>
                            </div>
                            <div class="flex space-x-2">
                                <button id="prevPage" class="pagination-btn px-4 py-2 border border-gray-300 rounded-lg text-gray-600 hover:bg-gray-100 transition-colors disabled:opacity-50 disabled:cursor-not-allowed" disabled>
                                    <i class="fas fa-chevron-left mr-2"></i> Sebelumnya
                                </button>
                                <button id="nextPage" class="pagination-btn px-4 py-2 border border-gray-300 rounded-lg text-gray-600 hover:bg-gray-100 transition-colors disabled:opacity-50 disabled:cursor-not-allowed" disabled>
                                    Selanjutnya <i class="fas fa-chevron-right ml-2"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Data real dari database (hanya untuk petugas ini)
        const memberReports = <?php echo json_encode($memberReports); ?>;
        const nonMemberReports = <?php echo json_encode($nonMemberReports); ?>;

        // PERBAIKAN: Ubah itemsPerPage menjadi 5
        let currentPage = 1;
        const itemsPerPage = 5; // Diubah dari 10 menjadi 5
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
        const applyFilter = document.getElementById('applyFilter');
        const displayCount = document.getElementById('display-count');
        const prevPage = document.getElementById('prevPage');
        const nextPage = document.getElementById('nextPage');
        const currentPageElement = document.getElementById('current-page');
        const totalPagesElement = document.getElementById('total-pages');
        const pdfJenisLaporan = document.getElementById('pdf_jenis_laporan');
        const pdfTahun = document.getElementById('pdf_tahun');
        const pdfBulan = document.getElementById('pdf_bulan');

        // Toggle sidebar on mobile
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            const sidebar = document.querySelector('.sidebar');
            sidebar.classList.toggle('hidden');
            sidebar.classList.toggle('md:flex');
        });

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

        // Initialize the page
        function initPage() {
            renderReportsTable();
            setupEventListeners();
            updateStats();
        }

        // Update statistics
        function updateStats() {
            const totalRevenueElement = document.getElementById('totalRevenue');
            const memberTransactionsElement = document.getElementById('memberTransactions');
            const nonMemberTransactionsElement = document.getElementById('nonMemberTransactions');
            const totalTransactionsElement = document.getElementById('totalTransactions');

            if (totalRevenueElement) {
                let totalRevenue = 0;
                if (currentReportType === 'member') {
                    totalRevenue = filteredReports.reduce((sum, report) => sum + parseFloat(report.jumlah), 0);
                } else {
                    totalRevenue = filteredReports.reduce((sum, report) => sum + parseFloat(report.total_biaya || 0), 0);
                }
                totalRevenueElement.textContent = 'Rp ' + totalRevenue.toLocaleString('id-ID');
            }

            if (memberTransactionsElement) {
                memberTransactionsElement.textContent = 
                    currentReportType === 'member' ? filteredReports.length.toLocaleString('id-ID') : '0';
            }

            if (nonMemberTransactionsElement) {
                nonMemberTransactionsElement.textContent = 
                    currentReportType === 'nonMember' ? filteredReports.length.toLocaleString('id-ID') : '0';
            }

            if (totalTransactionsElement) {
                totalTransactionsElement.textContent = filteredReports.length.toLocaleString('id-ID');
            }
        }

        // Render reports table based on current type
        function renderReportsTable() {
            // Calculate pagination
            const startIndex = (currentPage - 1) * itemsPerPage;
            const endIndex = Math.min(startIndex + itemsPerPage, filteredReports.length);
            const paginatedReports = filteredReports.slice(startIndex, endIndex);
            
            // Calculate total pages
            const totalPages = Math.ceil(filteredReports.length / itemsPerPage);
            
            // Update display count
            const startDisplay = filteredReports.length > 0 ? startIndex + 1 : 0;
            displayCount.textContent = `Menampilkan ${startDisplay}-${endIndex} dari ${filteredReports.length} transaksi`;
            
            // PERBAIKAN: Update pagination info
            currentPageElement.textContent = currentPage;
            totalPagesElement.textContent = totalPages;
            
            // PERBAIKAN: Update pagination buttons dengan logika yang benar
            prevPage.disabled = currentPage <= 1;
            nextPage.disabled = currentPage >= totalPages || totalPages === 0;
            
            // Add/remove classes based on disabled state
            if (prevPage.disabled) {
                prevPage.classList.add('opacity-50', 'cursor-not-allowed');
                prevPage.classList.remove('hover:bg-gray-100');
            } else {
                prevPage.classList.remove('opacity-50', 'cursor-not-allowed');
                prevPage.classList.add('hover:bg-gray-100');
            }
            
            if (nextPage.disabled) {
                nextPage.classList.add('opacity-50', 'cursor-not-allowed');
                nextPage.classList.remove('hover:bg-gray-100');
            } else {
                nextPage.classList.remove('opacity-50', 'cursor-not-allowed');
                nextPage.classList.add('hover:bg-gray-100');
            }
            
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
                renderMemberTable(paginatedReports, startIndex);
            } else {
                memberTable.classList.add('hidden');
                nonMemberTable.classList.remove('hidden');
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
                        <td class="py-4 px-6 text-gray-700 font-semibold">Rp ${parseFloat(report.jumlah).toLocaleString('id-ID')}</td>
                        <td class="py-4 px-6 text-gray-700">Rp ${parseFloat(report.tunai_dibayar || 0).toLocaleString('id-ID')}</td>
                        <td class="py-4 px-6 text-gray-700">Rp ${parseFloat(report.kembalian || 0).toLocaleString('id-ID')}</td>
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
                            <div class="text-gray-700 bg-gray-100 px-3 py-1 rounded-full text-sm inline-block font-mono">${report.token_parkir}</div>
                        </td>
                        <td class="py-4 px-6">
                            <div class="text-gray-700 bg-gray-100 px-3 py-1 rounded-full text-sm inline-block capitalize">${report.kategori_kendaraan}</div>
                        </td>
                        <td class="py-4 px-6 text-gray-700 font-semibold">Rp ${parseFloat(report.total_biaya || 0).toLocaleString('id-ID')}</td>
                        <td class="py-4 px-6 text-gray-700">Rp ${parseFloat(report.tunai_dibayar || 0).toLocaleString('id-ID')}</td>
                        <td class="py-4 px-6 text-gray-700">Rp ${parseFloat(report.kembalian || 0).toLocaleString('id-ID')}</td>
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
            
            // Apply filter button
            applyFilter.addEventListener('click', function() {
                // Show loading state
                const originalText = this.innerHTML;
                this.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Memproses...';
                this.disabled = true;
                
                // Simulate processing time
                setTimeout(() => {
                    filterReports();
                    renderReportsTable();
                    
                    // Reset button
                    this.innerHTML = originalText;
                    this.disabled = false;
                }, 500);
            });
            
            // PERBAIKAN: Pagination dengan event listener yang benar
            prevPage.addEventListener('click', () => {
                if (currentPage > 1) {
                    currentPage--;
                    renderReportsTable();
                }
            });
            
            nextPage.addEventListener('click', () => {
                const totalPages = Math.ceil(filteredReports.length / itemsPerPage);
                if (currentPage < totalPages) {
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
