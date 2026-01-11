<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scan Struk - ParkOne</title>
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
        .scan-area {
            border: 2px dashed #667eea;
            background: rgba(102, 126, 234, 0.05);
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    <!-- Header -->
    <header class="bg-white shadow-sm">
        <div class="container mx-auto px-4 py-4 flex justify-between items-center">
            <div class="flex items-center">
                <a href="dashboard.html" class="flex items-center">
                    <div class="w-10 h-10 rounded-full gradient-bg flex items-center justify-center text-white font-bold mr-3">
                        P
                    </div>
                    <h1 class="text-xl font-bold gradient-text">ParkOne</h1>
                </a>
                <span class="mx-3 text-gray-300">|</span>
                <span class="text-gray-700">Scan Struk</span>
            </div>
            
            <div class="flex items-center space-x-4">
                <a href="nonmember.php" class="text-gray-700 hover:text-purple-600 font-medium transition-colors">
                    <i class="fas fa-arrow-left mr-1"></i> Kembali
                </a>
                <div class="w-8 h-8 rounded-full bg-gray-200 flex items-center justify-center">
                    <i class="fas fa-user text-gray-500"></i>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="container mx-auto px-4 py-8">
        <div class="max-w-2xl mx-auto">
            <!-- Page Title -->
            <div class="text-center mb-8">
                <h2 class="text-3xl font-bold text-gray-800 mb-4">Scan Struk Keluar</h2>
                <p class="text-gray-600">
                    Arahkan kamera ke QR code pada struk parkir untuk memproses keluar kendaraan
                </p>
            </div>

            <!-- Scanner Area -->
            <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
                <div class="gradient-bg p-6 text-white text-center">
                    <h3 class="text-xl font-bold">Scanner Kamera</h3>
                </div>
                
                <div class="p-6">
                    <!-- Camera Preview -->
                    <div class="scan-area rounded-xl p-4 mb-6">
                        <div id="camera-preview" class="w-full h-64 bg-gray-800 rounded-lg flex flex-col items-center justify-center text-white">
                            <i class="fas fa-camera text-4xl mb-4 opacity-70"></i>
                            <p class="text-lg font-medium">Kamera Scanner</p>
                            <p class="text-sm opacity-80 mt-2">Arahkan kamera ke QR code pada struk</p>
                        </div>
                    </div>
                    
                    <!-- Scanner Controls -->
                    <div class="flex space-x-3 mb-6">
                        <button id="startScanner" class="btn-primary text-white px-6 py-3 rounded-lg font-medium flex-1 transition-all hover:shadow-lg">
                            <i class="fas fa-camera mr-2"></i> Aktifkan Scanner
                        </button>
                        <button id="toggleFlash" class="px-4 py-3 border border-gray-300 text-gray-700 rounded-lg font-medium hover:bg-gray-50 transition-colors">
                            <i class="fas fa-bolt"></i>
                        </button>
                    </div>
                    
                    <!-- Manual Entry -->
                    <div class="border-t border-gray-200 pt-6">
                        <p class="text-gray-600 text-sm mb-3">Atau masukkan kode struk secara manual:</p>
                        <div class="flex space-x-3">
                            <input type="text" id="manualCode" class="flex-1 px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500" placeholder="Masukkan kode struk">
                            <button id="manualSubmit" class="px-6 py-3 bg-gray-700 text-white rounded-lg font-medium hover:bg-gray-800 transition-colors">
                                Cari
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Scanner functionality
        const startScannerBtn = document.getElementById('startScanner');
        const cameraPreview = document.getElementById('camera-preview');
        const toggleFlashBtn = document.getElementById('toggleFlash');
        
        let scannerActive = false;
        let flashOn = false;
        
        startScannerBtn.addEventListener('click', function() {
            if (!scannerActive) {
                // Simulate starting scanner
                cameraPreview.innerHTML = `
                    <div class="w-full h-full bg-black rounded-lg flex flex-col items-center justify-center text-white">
                        <div class="relative w-48 h-48 border-2 border-green-500 rounded-lg mb-4">
                            <div class="absolute top-0 left-0 w-full h-1 bg-green-500 animate-pulse"></div>
                            <div class="absolute bottom-0 left-0 w-full h-1 bg-green-500 animate-pulse"></div>
                        </div>
                        <p class="text-lg font-medium">Memindai QR Code...</p>
                        <p class="text-sm opacity-80 mt-2">Tempatkan QR code dalam frame</p>
                    </div>
                `;
                
                startScannerBtn.innerHTML = '<i class="fas fa-stop mr-2"></i> Stop Scanner';
                scannerActive = true;
                
                // Simulate successful scan after 3 seconds
                setTimeout(() => {
                    if (scannerActive) {
                        simulateSuccessfulScan();
                    }
                }, 3000);
            } else {
                // Stop scanner
                cameraPreview.innerHTML = `
                    <i class="fas fa-camera text-4xl mb-4 opacity-70"></i>
                    <p class="text-lg font-medium">Kamera Scanner</p>
                    <p class="text-sm opacity-80 mt-2">Arahkan kamera ke QR code pada struk</p>
                `;
                
                startScannerBtn.innerHTML = '<i class="fas fa-camera mr-2"></i> Aktifkan Scanner';
                scannerActive = false;
                flashOn = false;
                toggleFlashBtn.innerHTML = '<i class="fas fa-bolt"></i>';
            }
        });
        
        toggleFlashBtn.addEventListener('click', function() {
            flashOn = !flashOn;
            if (flashOn) {
                toggleFlashBtn.innerHTML = '<i class="fas fa-bolt text-yellow-400"></i>';
                toggleFlashBtn.classList.add('bg-yellow-100', 'border-yellow-300');
            } else {
                toggleFlashBtn.innerHTML = '<i class="fas fa-bolt"></i>';
                toggleFlashBtn.classList.remove('bg-yellow-100', 'border-yellow-300');
            }
        });
        
        function simulateSuccessfulScan() {
            cameraPreview.innerHTML = `
                <div class="w-full h-full bg-green-500 rounded-lg flex flex-col items-center justify-center text-white">
                    <i class="fas fa-check-circle text-5xl mb-4"></i>
                    <p class="text-lg font-medium">Struk Terdeteksi!</p>
                    <p class="text-sm opacity-80 mt-2">Mengarahkan ke detail parkir...</p>
                </div>
            `;
            
            // Redirect to parking details after success
            setTimeout(() => {
                alert('Berhasil memindai struk! Akan diarahkan ke halaman detail parkir.');
                // In real application: window.location.href = 'parking-details.html';
            }, 2000);
        }
        
        // Manual code entry
        document.getElementById('manualSubmit').addEventListener('click', function() {
            const manualCode = document.getElementById('manualCode').value;
            if (manualCode) {
                // Simulate finding the ticket
                alert(`Struk dengan kode ${manualCode} ditemukan! Mengarahkan ke detail parkir.`);
                // In real application: window.location.href = 'parking-details.html';
            } else {
                alert('Harap masukkan kode struk');
            }
        });
    </script>
</body>
</html>