<?php
// print-card.php
require_once '../../config.php';
session_start();

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

// Ambil data member berdasarkan ID dari GET atau POST
$member_id = 0;
if (isset($_GET['member_id'])) {
    $member_id = intval($_GET['member_id']);
} elseif (isset($_POST['member_id'])) {
    $member_id = intval($_POST['member_id']);
} elseif (isset($_GET['id'])) {
    $member_id = intval($_GET['id']);
} elseif (isset($_POST['id'])) {
    $member_id = intval($_POST['id']);
}

if ($member_id <= 0) {
    die("
        <div style='padding: 20px; text-align: center; font-family: Arial, sans-serif;'>
            <h2 style='color: #e53e3e;'>Error: ID Member Tidak Valid</h2>
            <p>ID member tidak diberikan atau tidak valid.</p>
            <p><a href='javascript:history.back()' style='color: #667eea; text-decoration: none;'>Kembali ke halaman sebelumnya</a></p>
        </div>
    ");
}

try {
    // Query data member
    $stmt = $pdo->prepare("
        SELECT m.*, p.username as petugas 
        FROM members m 
        LEFT JOIN pengguna p ON m.fid_pengguna = p.id 
        WHERE m.id = ?
    ");
    $stmt->execute([$member_id]);
    $member = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$member) {
        die("
            <div style='padding: 20px; text-align: center; font-family: Arial, sans-serif;'>
                <h2 style='color: #e53e3e;'>Error: Member Tidak Ditemukan</h2>
                <p>Member dengan ID $member_id tidak ditemukan dalam database.</p>
                <p><a href='javascript:history.back()' style='color: #667eea; text-decoration: none;'>Kembali ke halaman sebelumnya</a></p>
            </div>
        ");
    }

    // Hitung tanggal kadaluarsa (1 tahun dari tanggal bergabung)
    $tanggal_bergabung = new DateTime($member['tanggal_bergabung']);
    $tanggal_kadaluarsa = $tanggal_bergabung->modify('+1 year')->format('d/m/Y');

} catch (PDOException $e) {
    die("
        <div style='padding: 20px; text-align: center; font-family: Arial, sans-serif;'>
            <h2 style='color: #e53e3e;'>Error Database</h2>
            <p>Terjadi kesalahan: " . $e->getMessage() . "</p>
            <p><a href='javascript:history.back()' style='color: #667eea; text-decoration: none;'>Kembali ke halaman sebelumnya</a></p>
        </div>
    ");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Kartu Member - Park One</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <!-- Tambahkan library jsPDF dan html2canvas -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .container {
            max-width: 900px;
            width: 100%;
            background-color: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            padding: 30px;
            margin: 20px 0;
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .header h1 {
            color: #6a11cb;
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
        
        .header p {
            color: #666;
            font-size: 1.1rem;
        }
        
        .card-container {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 30px;
            margin-bottom: 30px;
        }
        
        .card {
            width: 400px;
            height: 250px;
            background: linear-gradient(135deg, #8a2be2 0%, #9400d3 100%);
            border-radius: 15px;
            padding: 20px;
            color: white;
            box-shadow: 0 8px 20px rgba(138, 43, 226, 0.4);
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }
        
        .card::before {
            content: "";
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0) 70%);
            transform: rotate(30deg);
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            z-index: 1;
            position: relative;
        }
        
        .logo {
            font-weight: bold;
            font-size: 1.8rem;
        }
        
        .logo span {
            color: #ffcc00;
        }
        
        .card-type {
            background-color: rgba(255, 255, 255, 0.2);
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: bold;
        }
        
        .card-body {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-grow: 1;
            z-index: 1;
            position: relative;
        }
        
        .member-info {
            flex: 1;
        }
        
        .member-id {
            font-size: 1rem;
            margin-bottom: 10px;
            color: #e6e6fa;
        }
        
        .member-name {
            font-size: 1.6rem;
            font-weight: bold;
            margin-bottom: 12px;
            line-height: 1.2;
        }
        
        .member-status {
            display: inline-block;
            background-color: <?php echo $member['status'] == 'active' ? '#00cc66' : '#ff3333'; ?>;
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .additional-info {
            margin-top: 5px;
            font-size: 0.9rem;
            color: #e6e6fa;
            line-height: 1.4;
        }
        
        .qr-code {
            width: 110px;
            height: 110px;
            background-color: white;
            border-radius: 10px;
            padding: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-left: 15px;
        }
        
        .card-footer {
            position: relative;
            margin-top: auto;
            font-size: 0.8rem;
            color: #e6e6fa;
            text-align: right;
            z-index: 1;
            padding-top: 10px;
        }
        
        .controls {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 20px;
        }
        
        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 50px;
            font-size: 1rem;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-print {
            background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(106, 17, 203, 0.4);
        }
        
        .btn-download {
            background: linear-gradient(135deg, #00b09b 0%, #96c93d 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(0, 176, 155, 0.4);
        }
        
        .btn-back {
            background-color: #f0f0f0;
            color: #333;
        }
        
        .btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.2);
        }
        
        .btn:active {
            transform: translateY(0);
        }
        
        @media print {
            body {
                background: white;
                padding: 0;
            }
            
            .container {
                box-shadow: none;
                max-width: 100%;
                padding: 10px;
                margin: 0;
            }
            
            .controls {
                display: none;
            }
            
            .card {
                box-shadow: none;
                margin: 0 auto;
                page-break-inside: avoid;
            }
        }

        /* Loading spinner untuk proses download PDF */
        .loading-spinner {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 9999;
            justify-content: center;
            align-items: center;
            flex-direction: column;
            color: white;
        }

        .spinner {
            border: 5px solid #f3f3f3;
            border-top: 5px solid #667eea;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            animation: spin 1s linear infinite;
            margin-bottom: 15px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Style khusus untuk PDF */
        .card-pdf {
            width: 400px;
            height: 250px;
            background: linear-gradient(135deg, #8a2be2 0%, #9400d3 100%);
            border-radius: 15px;
            padding: 20px;
            color: white;
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }
    </style>
</head>
<body>
    <!-- Loading Spinner -->
    <div id="loadingSpinner" class="loading-spinner">
        <div class="spinner"></div>
        <p>Membuat PDF, harap tunggu...</p>
    </div>

    <div class="container">
        <div class="header">
            <h1>Cetak Kartu Member</h1>
            <p>Park One - Parking Solution</p>
        </div>
        
        <div class="card-container">
            <div class="card" id="memberCard">
                <div class="card-header">
                    <div class="logo">PARK<span>ONE</span></div>
                    <div class="card-type">MEMBER CARD</div>
                </div>
                
                <div class="card-body">
                    <div class="member-info">
                        <div class="member-id">ID: <?php echo htmlspecialchars($member['id_kartu_anggota']); ?></div>
                        <div class="member-name"><?php echo htmlspecialchars($member['nama']); ?></div>
                        <div class="member-status"><?php echo strtoupper($member['status']); ?></div>
                        <div class="additional-info">
                            <?php if (!empty($member['no_telp'])): ?>
                                <br>Telp: <?php echo htmlspecialchars($member['no_telp']); ?>
                            <?php endif; ?>
                            <?php if (!empty($member['alamat'])): ?>
                                <br>Alamat: <?php echo htmlspecialchars(substr($member['alamat'], 0, 30)); ?><?php echo strlen($member['alamat']) > 30 ? '...' : ''; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="qr-code" id="qrcode">
                        <?php if (!empty($member['qr_code'])): ?>
                            <!-- Gunakan QR code dari database jika ada -->
                            <img src="<?php echo htmlspecialchars($member['qr_code']); ?>" alt="QR Code" style="width: 94px; height: 94px;">
                        <?php else: ?>
                            <!-- Fallback: Generate QR code dengan JavaScript jika tidak ada di database -->
                            <div id="qrcode-container"></div>
                        <?php endif; ?>
                    </div>
                </div>
                
            
            </div>
        </div>
        
        <div class="controls">
            <button class="btn btn-download" onclick="downloadPDF()">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                    <path d="M.5 9.9a.5.5 0 0 1 .5.5v2.5a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-2.5a.5.5 0 0 1 1 0v2.5a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2v-2.5a.5.5 0 0 1 .5-.5z"/>
                    <path d="M7.646 11.854a.5.5 0 0 0 .708 0l3-3a.5.5 0 0 0-.708-.708L8.5 10.293V1.5a.5.5 0 0 0-1 0v8.793L5.354 8.146a.5.5 0 1 0-.708.708l3 3z"/>
                </svg>
                Download PDF
            </button>
            <button class="btn btn-back" onclick="window.location.href='kelola-member.php'">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                    <path fill-rule="evenodd" d="M15 8a.5.5 0 0 0-.5-.5H2.707l3.147-3.146a.5.5 0 1 0-.708-.708l-4 4a.5.5 0 0 0 0 .708l4 4a.5.5 0 0 0 .708-.708L2.707 8.5H14.5A.5.5 0 0 0 15 8z"/>
                </svg>
                Kembali
            </button>
        </div>
    </div>

    <script>
        // Inisialisasi jsPDF
        const { jsPDF } = window.jspdf;

        // Generate QR Code dengan data member HANYA JIKA tidak ada di database
        document.addEventListener('DOMContentLoaded', function() {
            <?php if (empty($member['qr_code'])): ?>
                // Hanya generate QR code jika tidak ada di database
                var memberData = "PARKONE-MEMBER\nID: <?php echo $member['id_kartu_anggota']; ?>\nNama: <?php echo $member['nama']; ?> \nStatus: <?php echo $member['status']; ?>";
                
                var qrcode = new QRCode(document.getElementById("qrcode-container"), {
                    text: memberData,
                    width: 94,
                    height: 94,
                    colorDark : "#000000",
                    colorLight : "#ffffff",
                    correctLevel : QRCode.CorrectLevel.H
                });
            <?php endif; ?>
        });

        // Fungsi untuk download PDF dengan kualitas tinggi
        function downloadPDF() {
            const loadingSpinner = document.getElementById('loadingSpinner');
            loadingSpinner.style.display = 'flex';
            
            // Buat elemen khusus untuk PDF
            const pdfContainer = document.createElement('div');
            pdfContainer.style.position = 'absolute';
            pdfContainer.style.left = '-9999px';
            pdfContainer.style.top = '0';
            pdfContainer.style.width = '400px';
            pdfContainer.style.height = '250px';
            
            // Clone elemen kartu
            const cardElement = document.getElementById('memberCard');
            const cardClone = cardElement.cloneNode(true);
            
            // Hapus ID dan class yang mungkin menyebabkan konflik
            cardClone.removeAttribute('id');
            cardClone.className = 'card-pdf';
            
            // Tambahkan ke container PDF
            pdfContainer.appendChild(cardClone);
            document.body.appendChild(pdfContainer);
            
            // Tunggu sebentar untuk memastikan elemen sudah dirender
            setTimeout(() => {
                html2canvas(pdfContainer, {
                    scale: 3,
                    useCORS: true,
                    logging: false,
                    backgroundColor: null,
                    width: 400,
                    height: 250
                }).then(canvas => {
                    // Hapus container PDF setelah selesai
                    document.body.removeChild(pdfContainer);
                    
                    // Buat PDF dengan ukuran yang sesuai dengan kartu
                    const pdf = new jsPDF({
                        orientation: 'landscape',
                        unit: 'mm',
                        format: [86, 54] // Ukuran kartu member standar
                    });
                    
                    // Hitung aspect ratio untuk gambar
                    const imgWidth = 86;
                    const imgHeight = (canvas.height * imgWidth) / canvas.width;
                    
                    // Tambahkan gambar ke PDF
                    const imgData = canvas.toDataURL('image/png', 1.0);
                    pdf.addImage(imgData, 'PNG', 0, 0, imgWidth, imgHeight);
                    
                    // Download PDF
                    const fileName = `Kartu_Member_<?php echo htmlspecialchars($member['id_kartu_anggota']); ?>.pdf`;
                    pdf.save(fileName);
                    
                    // Sembunyikan loading spinner
                    loadingSpinner.style.display = 'none';
                }).catch(error => {
                    console.error('Error generating PDF:', error);
                    alert('Terjadi kesalahan saat membuat PDF. Silakan coba lagi.');
                    document.body.removeChild(pdfContainer);
                    loadingSpinner.style.display = 'none';
                });
            }, 1000);
        }
    </script>
</body>
</html>