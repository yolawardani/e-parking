<?php
session_start();
require_once '../../config.php';

// PERBAIKAN: Set timezone ke Asia/Jakarta
date_default_timezone_set('Asia/Jakarta');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Get user data
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM pengguna WHERE id = ?");
$stmt->execute([$user_id]);
$user_data = $stmt->fetch();

if (!$user_data) {
    header('Location: login.php');
    exit;
}

// Get token from URL
$token = $_GET['token'] ?? '';

if (empty($token)) {
    header('Location: kelola-nm.php');
    exit;
}

// Get completed transaction data
$stmt = $pdo->prepare("
    SELECT * FROM transaksi_parkir 
    WHERE token_parkir = ? AND status = 'keluar'
    ORDER BY id DESC 
    LIMIT 1
");
$stmt->execute([$token]);
$transaction = $stmt->fetch();

if (!$transaction) {
    header('Location: kelola-nm.php?error=invalid_invoice_token');
    exit;
}

// Format waktu untuk display
$waktu_masuk = new DateTime($transaction['waktu_masuk'], new DateTimeZone('Asia/Jakarta'));
$waktu_keluar = new DateTime($transaction['waktu_keluar'], new DateTimeZone('Asia/Jakarta'));
$waktu_sekarang = new DateTime('now', new DateTimeZone('Asia/Jakarta'));

// Hitung selisih waktu
$selisih = $waktu_keluar->diff($waktu_masuk);

// Hitung total menit parkir
$total_menit = ($selisih->days * 24 * 60) + ($selisih->h * 60) + $selisih->i;

// Format display lama parkir
$jam_display = floor($total_menit / 60);
$menit_display = $total_menit % 60;
$lama_parkir_display = $jam_display . " jam " . $menit_display . " menit";

// Format waktu untuk display
$waktu_masuk_display = $waktu_masuk->format('d/m/Y H:i:s');
$waktu_keluar_display = $waktu_keluar->format('d/m/Y H:i:s');
$waktu_sekarang_display = $waktu_sekarang->format('d/m/Y H:i:s');

// Data dari transaksi
$plat_nomor = $transaction['plat_nomor'];
$total_biaya = $transaction['total_biaya'];
$tunai_dibayar = $transaction['tunai_dibayar'];
$kembalian = $transaction['kembalian'];
$lama_parkir_jam = $transaction['lama_parkir_jam'];

// Hitung breakdown tarif untuk display
if ($lama_parkir_jam <= 1) {
    $tarif_jam_pertama = $total_biaya;
    $tarif_jam_berikutnya = 0;
    $jumlah_jam_berikutnya = 0;
} else {
    $tarif_jam_pertama = 3000;
    $jumlah_jam_berikutnya = $lama_parkir_jam - 1;
    $tarif_jam_berikutnya = $jumlah_jam_berikutnya * 2000;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice Parkir - ParkOne</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #f3e5f5 0%, #e8eaf6 100%);
        }
        
        .invoice-container {
            background: linear-gradient(135deg, #ffffff 0%, #fafafa 100%);
            box-shadow: 0 10px 30px rgba(106, 76, 147, 0.15);
        }
        
        .header-gradient {
            background: linear-gradient(135deg, #7e57c2 0%, #5e35b1 100%);
        }
        
        .divider {
            height: 2px;
            background: linear-gradient(90deg, transparent 0%, #7e57c2 50%, transparent 100%);
        }
        
        .highlight-box {
            background: linear-gradient(135deg, #f3e5f5 0%, #e8eaf6 100%);
            border-left: 4px solid #7e57c2;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #7e57c2 0%, #5e35b1 100%);
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, #6a4aa8 0%, #4d2c91 100%);
            box-shadow: 0 5px 15px rgba(106, 76, 147, 0.4);
        }
        
        .receipt-style {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            border: 2px dashed #cbd5e1;
        }
        
        .watermark {
            position: absolute;
            opacity: 0.03;
            font-size: 120px;
            font-weight: bold;
            transform: rotate(-45deg);
            z-index: 0;
            color: #7e57c2;
        }
        
        /* PERBAIKAN: Style khusus untuk PDF */
        .pdf-content {
            width: 100%;
        }
        
        .pdf-section {
            page-break-inside: avoid;
        }
        
        .pdf-no-break {
            page-break-inside: avoid;
        }
        
        @media print {
            body {
                background: white !important;
            }
            .no-print {
                display: none !important;
            }
            .invoice-container {
                box-shadow: none !important;
                margin: 0;
                padding: 0;
            }
            .header-gradient {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .highlight-box {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body class="min-h-screen py-8 px-4">
    <div class="max-w-4xl mx-auto">
        <!-- Invoice Container -->
        <div class="invoice-container rounded-2xl overflow-hidden relative pdf-content">
            <!-- Watermark -->
            <div class="watermark top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2">
                PAID
            </div>
            
            <!-- Header -->
            <div class="header-gradient p-8 text-white pdf-no-break">
                <div class="flex flex-col md:flex-row justify-between items-center">
                    <div class="flex items-center mb-6 md:mb-0">
                        <div class="w-16 h-16 rounded-full bg-white bg-opacity-20 flex items-center justify-center text-white font-bold text-2xl mr-4">
                            <i class="fas fa-parking"></i>
                        </div>
                        <div>
                            <h1 class="text-3xl font-bold">ParkOne</h1>
                            <p class="opacity-90">Sistem Parkir Modern</p>
                        </div>
                    </div>
                    <div class="text-center md:text-right">
                        <h2 class="text-2xl font-bold">INVOICE</h2>
                        <p class="opacity-90">Transaksi Parkir Non-Member</p>
                        <p class="mt-2 bg-white bg-opacity-20 px-4 py-1 rounded-full inline-block">
                            <?php echo date('d/m/Y'); ?>
                        </p>
                    </div>
                </div>
            </div>
            
            <!-- Invoice Content -->
            <div class="p-8 relative z-10 pdf-content">
                <!-- Transaction Details -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-8 pdf-section">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-receipt mr-2 text-purple-600"></i>
                            Detail Transaksi
                        </h3>
                        <div class="space-y-3">
                            <div class="flex justify-between">
                                <span class="text-gray-600">Token Parkir:</span>
                                <span class="font-semibold"><?php echo htmlspecialchars($token); ?></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Plat Nomor:</span>
                                <span class="font-semibold"><?php echo htmlspecialchars($plat_nomor); ?></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Status:</span>
                                <span class="font-semibold text-green-600">LUNAS</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">ID Transaksi:</span>
                                <span class="font-semibold">#<?php echo str_pad($transaction['id'], 6, '0', STR_PAD_LEFT); ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-user mr-2 text-purple-600"></i>
                            Informasi Petugas
                        </h3>
                        <div class="space-y-3">
                            <div class="flex justify-between">
                                <span class="text-gray-600">Nama Petugas:</span>
                                <span class="font-semibold"><?php echo htmlspecialchars($user_data['username']); ?></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">ID Petugas:</span>
                                <span class="font-semibold">#<?php echo str_pad($user_id, 4, '0', STR_PAD_LEFT); ?></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Waktu Proses:</span>
                                <span class="font-semibold"><?php echo $waktu_sekarang_display; ?></span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Divider -->
                <div class="divider my-6"></div>
                
                <!-- Time Details -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8 pdf-section">
                    <div class="text-center p-4 rounded-lg highlight-box">
                        <div class="text-purple-600 mb-2">
                            <i class="fas fa-sign-in-alt text-2xl"></i>
                        </div>
                        <h4 class="font-semibold text-gray-800">Waktu Masuk</h4>
                        <p class="text-lg font-bold text-gray-700 mt-2"><?php echo $waktu_masuk_display; ?></p>
                    </div>
                    
                    <div class="text-center p-4 rounded-lg highlight-box">
                        <div class="text-purple-600 mb-2">
                            <i class="fas fa-sign-out-alt text-2xl"></i>
                        </div>
                        <h4 class="font-semibold text-gray-800">Waktu Keluar</h4>
                        <p class="text-lg font-bold text-gray-700 mt-2"><?php echo $waktu_keluar_display; ?></p>
                    </div>
                    
                    <div class="text-center p-4 rounded-lg highlight-box">
                        <div class="text-purple-600 mb-2">
                            <i class="fas fa-clock text-2xl"></i>
                        </div>
                        <h4 class="font-semibold text-gray-800">Lama Parkir</h4>
                        <p class="text-lg font-bold text-gray-700 mt-2"><?php echo $lama_parkir_display; ?></p>
                    </div>
                </div>
                
                <!-- Pricing Information -->
                <div class="mb-8 pdf-section">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                        <i class="fas fa-info-circle mr-2 text-purple-600"></i>
                        Informasi Tarif
                    </h3>
                    <div class="bg-purple-50 border border-purple-200 rounded-lg p-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="flex items-start">
                                <i class="fas fa-check text-purple-600 mt-1 mr-2"></i>
                                <div>
                                    <p class="font-semibold text-gray-800">Jam Pertama</p>
                                    <p class="text-gray-600 text-sm">Rp 3.000 (0-60 menit)</p>
                                </div>
                            </div>
                            <div class="flex items-start">
                                <i class="fas fa-check text-purple-600 mt-1 mr-2"></i>
                                <div>
                                    <p class="font-semibold text-gray-800">Jam Berikutnya</p>
                                    <p class="text-gray-600 text-sm">Rp 2.000 per jam</p>
                                </div>
                            </div>
                        </div>
                        <div class="mt-3 pt-3 border-t border-purple-200">
                            <p class="text-sm text-gray-600">
                                <i class="fas fa-calculator mr-1 text-purple-600"></i>
                                Detail Perhitungan: <?php echo $total_menit; ?> menit = <?php echo $lama_parkir_jam; ?> jam tarif
                            </p>
                        </div>
                    </div>
                </div>
                
                <!-- Cost Breakdown -->
                <div class="receipt-style rounded-lg p-6 mb-8 pdf-section">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4 text-center">
                        Rincian Biaya
                    </h3>
                    <div class="space-y-3">
                        <div class="flex justify-between items-center p-3 bg-white rounded-lg">
                            <div>
                                <span class="text-gray-700">Jam pertama (<?php echo min($total_menit, 60); ?> menit)</span>
                            </div>
                            <span class="font-semibold">Rp 3.000</span>
                        </div>
                        
                        <?php if ($lama_parkir_jam > 1): ?>
                        <div class="flex justify-between items-center p-3 bg-white rounded-lg">
                            <div>
                                <span class="text-gray-700">Jam tambahan (<?php echo ($lama_parkir_jam - 1); ?> jam × Rp 2.000)</span>
                            </div>
                            <span class="font-semibold">Rp <?php echo number_format(($lama_parkir_jam - 1) * 2000, 0, ',', '.'); ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <div class="border-t border-gray-300 pt-3 mt-3">
                            <div class="flex justify-between items-center font-bold text-lg">
                                <span>Total Biaya:</span>
                                <span class="text-purple-600">Rp <?php echo number_format($total_biaya, 0, ',', '.'); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Payment Summary -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 pdf-section">
                    <div class="text-center p-4 rounded-lg bg-green-50 border border-green-200">
                        <div class="text-green-600 mb-2">
                            <i class="fas fa-money-bill-wave text-2xl"></i>
                        </div>
                        <h4 class="font-semibold text-gray-800">Tunai Dibayar</h4>
                        <p class="text-lg font-bold text-gray-700 mt-2">Rp <?php echo number_format($tunai_dibayar, 0, ',', '.'); ?></p>
                    </div>
                    
                    <div class="text-center p-4 rounded-lg bg-blue-50 border border-blue-200">
                        <div class="text-blue-600 mb-2">
                            <i class="fas fa-coins text-2xl"></i>
                        </div>
                        <h4 class="font-semibold text-gray-800">Kembalian</h4>
                        <p class="text-lg font-bold text-gray-700 mt-2">Rp <?php echo number_format($kembalian, 0, ',', '.'); ?></p>
                    </div>
                    
                    <div class="text-center p-4 rounded-lg bg-purple-50 border border-purple-200">
                        <div class="text-purple-600 mb-2">
                            <i class="fas fa-file-invoice-dollar text-2xl"></i>
                        </div>
                        <h4 class="font-semibold text-gray-800">Status</h4>
                        <p class="text-lg font-bold text-green-600 mt-2">LUNAS</p>
                    </div>
                </div>
                
                <!-- Footer Note -->
                <div class="mt-8 text-center text-gray-500 text-sm pdf-no-break">
                    <p>Terima kasih telah menggunakan layanan ParkOne</p>
                    <p>Invoice ini sah dan dapat digunakan sebagai bukti pembayaran</p>
                </div>
            </div>
        </div>
        
        <!-- Action Buttons -->
        <div class="flex flex-col sm:flex-row gap-4 mt-8 no-print">
            <a href="kelola-nm.php" class="flex-1 bg-gray-500 text-white py-3 rounded-lg font-semibold text-center hover:bg-gray-600 transition-colors flex items-center justify-center">
                <i class="fas fa-arrow-left mr-2"></i> Kembali ke Scanner
            </a>
            <button id="download-pdf" class="flex-1 btn-primary text-white py-3 rounded-lg font-semibold hover:shadow-lg transition-all flex items-center justify-center">
                <i class="fas fa-file-pdf mr-2"></i> Download PDF Invoice
            </button>
            <button id="print-invoice" class="flex-1 bg-indigo-500 text-white py-3 rounded-lg font-semibold text-center hover:bg-indigo-600 transition-colors flex items-center justify-center">
                <i class="fas fa-print mr-2"></i> Cetak Invoice
            </button>
        </div>
    </div>

    <script>
        // PERBAIKAN: Fungsi Download PDF yang lebih baik
        document.getElementById('download-pdf').addEventListener('click', function() {
            const element = document.querySelector('.invoice-container');
            
            // Options untuk PDF
            const options = {
                margin: [10, 10, 10, 10],
                filename: 'invoice-parkir-<?php echo htmlspecialchars($token); ?>.pdf',
                image: { 
                    type: 'jpeg', 
                    quality: 0.98 
                },
                html2canvas: { 
                    scale: 2,
                    useCORS: true,
                    logging: false,
                    scrollX: 0,
                    scrollY: 0,
                    // PERBAIKAN: Pastikan semua konten terrender
                    windowWidth: document.documentElement.offsetWidth,
                    width: element.offsetWidth
                },
                jsPDF: { 
                    unit: 'mm', 
                    format: 'a4', 
                    orientation: 'portrait' 
                }
            };
            
            // Show loading state
            const originalText = this.innerHTML;
            this.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Membuat PDF...';
            this.disabled = true;
            
            // PERBAIKAN: Tambahkan timeout untuk memastikan semua elemen terload
            setTimeout(() => {
                // Generate PDF
                html2pdf().set(options).from(element).save().then(() => {
                    // Restore button state
                    this.innerHTML = originalText;
                    this.disabled = false;
                }).catch((error) => {
                    console.error('Error generating PDF:', error);
                    this.innerHTML = originalText;
                    this.disabled = false;
                    alert('Terjadi kesalahan saat membuat PDF. Silakan coba lagi.');
                });
            }, 500);
        });
        
        // Print Functionality
        document.getElementById('print-invoice').addEventListener('click', function() {
            window.print();
        });
        
        // Auto print after 1 second if URL has print parameter
        if (window.location.search.includes('print=true')) {
            setTimeout(() => {
                window.print();
            }, 1000);
        }
        
        // PERBAIKAN: Pastikan semua gambar dan font sudah dimuat sebelum download PDF
        window.addEventListener('load', function() {
            // Preload font untuk PDF
            const link = document.createElement('link');
            link.href = 'https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap';
            link.rel = 'stylesheet';
            document.head.appendChild(link);
        });
    </script>
</body>
</html>