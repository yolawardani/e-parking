<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ParkOne - Solusi Parkir Digital</title>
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
    </style>
</head>
<body class="bg-gray-50">
    <!-- Header & Navigation -->
    <header class="bg-white shadow-md sticky top-0 z-50">
        <div class="container mx-auto px-4 py-3 flex justify-between items-center">
            <div class="flex items-center">
                <div class="w-10 h-10 rounded-full gradient-bg flex items-center justify-center text-white font-bold mr-3">
                    P
                </div>
                <h1 class="text-2xl font-bold gradient-text">ParkOne</h1>
            </div>
            
            <nav class="hidden md:flex space-x-8">
                <a href="#beranda" class="text-gray-700 hover:text-purple-600 font-medium transition-colors">Beranda</a>
                <a href="#layanan" class="text-gray-700 hover:text-purple-600 font-medium transition-colors">Layanan</a>
                <a href="#tentang" class="text-gray-700 hover:text-purple-600 font-medium transition-colors">Tentang</a>
                <a href="#kontak" class="text-gray-700 hover:text-purple-600 font-medium transition-colors">Kontak</a>
            </nav>
            
            <div class="flex items-center space-x-4">
                <a href="login.php" class="btn-primary text-white px-4 py-2 rounded-lg font-medium transition-all hover:shadow-lg">
                    Login Petugas
                </a>
                <button class="md:hidden text-gray-700">
                    <i class="fas fa-bars text-xl"></i>
                </button>
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <section id="beranda" class="gradient-bg text-white py-16 md:py-24">
        <div class="container mx-auto px-4 flex flex-col md:flex-row items-center">
            <div class="md:w-1/2 mb-10 md:mb-0">
                <h2 class="text-4xl md:text-5xl font-bold mb-4">Solusi Parkir Digital Masa Kini</h2>
                <p class="text-xl mb-8 opacity-90">Nikmati pengalaman parkir yang lebih mudah, cepat, dan efisien dengan teknologi terbaru kami.</p>
                <div class="flex space-x-4">
                    <button class="bg-white text-purple-600 px-6 py-3 rounded-lg font-bold hover:bg-gray-100 transition-colors">
                        Pelajari Lebih Lanjut
                    </button>
                    <button class="bg-transparent border-2 border-white text-white px-6 py-3 rounded-lg font-bold hover:bg-white hover:bg-opacity-10 transition-colors">
                        Download App
                    </button>
                </div>
            </div>
            <div class="md:w-1/2 flex justify-center">
                <div class="relative w-80 h-80 bg-white bg-opacity-20 rounded-2xl flex items-center justify-center">
                    <div class="w-64 h-64 bg-white bg-opacity-30 rounded-xl flex items-center justify-center">
                        <div class="w-48 h-48 bg-white bg-opacity-40 rounded-lg flex items-center justify-center">
                            <i class="fas fa-car text-6xl text-white opacity-70"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Layanan Section -->
    <section id="layanan" class="py-16 bg-white">
        <div class="container mx-auto px-4">
            <h2 class="text-3xl font-bold text-center mb-4 gradient-text">Layanan Kami</h2>
            <p class="text-center text-gray-600 max-w-2xl mx-auto mb-12">Kami menyediakan berbagai solusi parkir digital untuk memudahkan aktivitas kendaraan Anda</p>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="bg-white p-6 rounded-2xl shadow-md hover:shadow-lg transition-shadow border border-gray-100">
                    <div class="w-16 h-16 rounded-full gradient-bg flex items-center justify-center text-white text-2xl mb-4">
                        <i class="fas fa-qrcode"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-3 text-gray-800">Scan QR Code</h3>
                    <p class="text-gray-600">Akses parkir dengan mudah menggunakan QR Code pada aplikasi mobile ParkOne.</p>
                </div>
                
                <div class="bg-white p-6 rounded-2xl shadow-md hover:shadow-lg transition-shadow border border-gray-100">
                    <div class="w-16 h-16 rounded-full gradient-bg flex items-center justify-center text-white text-2xl mb-4">
                        <i class="fas fa-credit-card"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-3 text-gray-800">Pembayaran Digital</h3>
                    <p class="text-gray-600">Bayar parkir dengan berbagai metode pembayaran digital yang tersedia.</p>
                </div>
                
                <div class="bg-white p-6 rounded-2xl shadow-md hover:shadow-lg transition-shadow border border-gray-100">
                    <div class="w-16 h-16 rounded-full gradient-bg flex items-center justify-center text-white text-2xl mb-4">
                        <i class="fas fa-map-marker-alt"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-3 text-gray-800">Panduan Parkir</h3>
                    <p class="text-gray-600">Temukan slot parkir kosong dengan panduan real-time di aplikasi kami.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Tentang Section -->
    <section id="tentang" class="py-16 bg-gray-100">
        <div class="container mx-auto px-4">
            <div class="flex flex-col md:flex-row items-center">
                <div class="md:w-1/2 mb-10 md:mb-0">
                    <h2 class="text-3xl font-bold mb-6 gradient-text">Tentang ParkOne</h2>
                    <p class="text-gray-600 mb-4">
                        ParkOne adalah platform parkir digital yang didesain untuk memberikan pengalaman parkir yang lebih baik, efisien, dan nyaman bagi pengguna.
                    </p>
                    <p class="text-gray-600 mb-4">
                        Dengan teknologi terkini, kami menghadirkan solusi parkir yang mengintegrasikan sistem pembayaran digital, pemantauan slot parkir real-time, dan manajemen akses kendaraan yang terpadu.
                    </p>
                    <p class="text-gray-600">
                        Didirikan pada tahun 2020, ParkOne telah melayani lebih dari 100.000 pengguna di seluruh Indonesia dengan berbagai mitra properti komersial.
                    </p>
                </div>
                <div class="md:w-1/2 flex justify-center">
                    <div class="relative w-80 h-80 bg-gradient-to-br from-purple-100 to-blue-100 rounded-2xl flex items-center justify-center">
                        <div class="absolute -top-4 -left-4 w-40 h-40 bg-purple-200 rounded-xl opacity-70"></div>
                        <div class="absolute -bottom-4 -right-4 w-40 h-40 bg-blue-200 rounded-xl opacity-70"></div>
                        <div class="relative z-10 bg-white p-6 rounded-xl shadow-lg w-64">
                            <h3 class="text-xl font-bold mb-2 text-gray-800">Visi Kami</h3>
                            <p class="text-gray-600">Menjadi platform parkir digital terdepan di Indonesia dengan inovasi teknologi yang berkelanjutan.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Kontak Section -->
    <section id="kontak" class="py-16 bg-white">
        <div class="container mx-auto px-4">
            <h2 class="text-3xl font-bold text-center mb-4 gradient-text">Hubungi Kami</h2>
            <p class="text-center text-gray-600 max-w-2xl mx-auto mb-12">Butuh bantuan atau memiliki pertanyaan? Tim kami siap membantu Anda.</p>
            
            <div class="max-w-4xl mx-auto">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <!-- Informasi Kontak -->
                    <div class="gradient-bg text-white p-8 rounded-2xl shadow-lg">
                        <h3 class="text-2xl font-bold mb-6">Informasi Kontak</h3>
                        
                        <div class="space-y-6">
                            <div class="flex items-start">
                                <i class="fas fa-map-marker-alt mt-1 mr-4 text-lg"></i>
                                <div>
                                    <h4 class="font-bold text-lg">Alamat</h4>
                                    <p>Jl. Teknologi No. 123, Jakarta Selatan</p>
                                </div>
                            </div>
                            
                            <div class="flex items-start">
                                <i class="fas fa-phone mt-1 mr-4 text-lg"></i>
                                <div>
                                    <h4 class="font-bold text-lg">Telepon</h4>
                                    <p>+62 21 1234 5678</p>
                                </div>
                            </div>
                            
                            <div class="flex items-start">
                                <i class="fas fa-envelope mt-1 mr-4 text-lg"></i>
                                <div>
                                    <h4 class="font-bold text-lg">Email</h4>
                                    <p>info@parkone.id</p>
                                </div>
                            </div>
                            
                            <div class="flex items-start">
                                <i class="fas fa-clock mt-1 mr-4 text-lg"></i>
                                <div>
                                    <h4 class="font-bold text-lg">Jam Operasional</h4>
                                    <p>Senin - Jumat: 08:00 - 17:00</p>
                                    <p>Sabtu: 08:00 - 14:00</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="flex space-x-4 mt-8">
                            <a href="#" class="w-10 h-10 rounded-full bg-white bg-opacity-20 flex items-center justify-center hover:bg-opacity-30 transition-colors">
                                <i class="fab fa-facebook-f"></i>
                            </a>
                            <a href="#" class="w-10 h-10 rounded-full bg-white bg-opacity-20 flex items-center justify-center hover:bg-opacity-30 transition-colors">
                                <i class="fab fa-twitter"></i>
                            </a>
                            <a href="#" class="w-10 h-10 rounded-full bg-white bg-opacity-20 flex items-center justify-center hover:bg-opacity-30 transition-colors">
                                <i class="fab fa-instagram"></i>
                            </a>
                            <a href="#" class="w-10 h-10 rounded-full bg-white bg-opacity-20 flex items-center justify-center hover:bg-opacity-30 transition-colors">
                                <i class="fab fa-linkedin-in"></i>
                            </a>
                        </div>
                    </div>
                    
                    <!-- Peta Lokasi -->
                    <div class="bg-gray-100 p-8 rounded-2xl shadow-lg">
                        <h3 class="text-2xl font-bold mb-6 text-gray-800">Lokasi Kami</h3>
                        <div class="bg-gray-300 h-64 rounded-lg flex items-center justify-center">
                            <div class="text-center text-gray-600">
                                <i class="fas fa-map text-4xl mb-2"></i>
                                <p>Peta Lokasi</p>
                                <p class="text-sm">Jl. Teknologi No. 123, Jakarta Selatan</p>
                            </div>
                        </div>
                        <div class="mt-4 text-center">
                            <button class="btn-primary text-white px-4 py-2 rounded-lg font-medium transition-all hover:shadow-lg">
                                <i class="fas fa-directions mr-2"></i> Dapatkan Petunjuk Arah
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-12">
        <div class="container mx-auto px-4">
            <div class="flex flex-col md:flex-row justify-between">
                <div class="mb-8 md:mb-0">
                    <div class="flex items-center mb-4">
                        <div class="w-10 h-10 rounded-full gradient-bg flex items-center justify-center text-white font-bold mr-3">
                            P
                        </div>
                        <h2 class="text-2xl font-bold">ParkOne</h2>
                    </div>
                    <p class="text-gray-400 max-w-md">Solusi parkir digital terdepan di Indonesia dengan teknologi terkini untuk kemudahan dan kenyamanan Anda.</p>
                </div>
                
                <div class="grid grid-cols-2 md:grid-cols-3 gap-8">
                    <div>
                        <h3 class="text-lg font-bold mb-4">Tautan Cepat</h3>
                        <ul class="space-y-2">
                            <li><a href="#beranda" class="text-gray-400 hover:text-white transition-colors">Beranda</a></li>
                            <li><a href="#layanan" class="text-gray-400 hover:text-white transition-colors">Layanan</a></li>
                            <li><a href="#tentang" class="text-gray-400 hover:text-white transition-colors">Tentang</a></li>
                            <li><a href="#kontak" class="text-gray-400 hover:text-white transition-colors">Kontak</a></li>
                        </ul>
                    </div>
                    
                    <div>
                        <h3 class="text-lg font-bold mb-4">Layanan</h3>
                        <ul class="space-y-2">
                            <li><a href="#" class="text-gray-400 hover:text-white transition-colors">Parkir Harian</a></li>
                            <li><a href="#" class="text-gray-400 hover:text-white transition-colors">Parkir Bulanan</a></li>
                            <li><a href="#" class="text-gray-400 hover:text-white transition-colors">Reservasi Parkir</a></li>
                            <li><a href="#" class="text-gray-400 hover:text-white transition-colors">Parkir Event</a></li>
                        </ul>
                    </div>
                    
                    <div>
                        <h3 class="text-lg font-bold mb-4">Legal</h3>
                        <ul class="space-y-2">
                            <li><a href="#" class="text-gray-400 hover:text-white transition-colors">Kebijakan Privasi</a></li>
                            <li><a href="#" class="text-gray-400 hover:text-white transition-colors">Syarat & Ketentuan</a></li>
                            <li><a href="#" class="text-gray-400 hover:text-white transition-colors">FAQ</a></li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <div class="border-t border-gray-700 mt-8 pt-8 text-center text-gray-400">
                <p>&copy; 2023 ParkOne. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script>
        // Smooth scroll untuk navigasi
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                
                const targetId = this.getAttribute('href');
                if (targetId === '#') return;
                
                const targetElement = document.querySelector(targetId);
                if (targetElement) {
                    window.scrollTo({
                        top: targetElement.offsetTop - 80,
                        behavior: 'smooth'
                    });
                }
            });
        });
    </script>
</body>
</html><!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ParkOne - Solusi Parkir Digital</title>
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
    </style>
</head>
<body class="bg-gray-50">
    <!-- Header & Navigation -->
    <header class="bg-white shadow-md sticky top-0 z-50">
        <div class="container mx-auto px-4 py-3 flex justify-between items-center">
            <div class="flex items-center">
                <div class="w-10 h-10 rounded-full gradient-bg flex items-center justify-center text-white font-bold mr-3">
                    P
                </div>
                <h1 class="text-2xl font-bold gradient-text">ParkOne</h1>
            </div>
            
            <nav class="hidden md:flex space-x-8">
                <a href="#beranda" class="text-gray-700 hover:text-purple-600 font-medium transition-colors">Beranda</a>
                <a href="#layanan" class="text-gray-700 hover:text-purple-600 font-medium transition-colors">Layanan</a>
                <a href="#tentang" class="text-gray-700 hover:text-purple-600 font-medium transition-colors">Tentang</a>
                <a href="#kontak" class="text-gray-700 hover:text-purple-600 font-medium transition-colors">Kontak</a>
            </nav>
            
            <div class="flex items-center space-x-4">
                <a href="login.html" class="btn-primary text-white px-4 py-2 rounded-lg font-medium transition-all hover:shadow-lg">
                    Login Petugas
                </a>
                <button class="md:hidden text-gray-700">
                    <i class="fas fa-bars text-xl"></i>
                </button>
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <section id="beranda" class="gradient-bg text-white py-16 md:py-24">
        <div class="container mx-auto px-4 flex flex-col md:flex-row items-center">
            <div class="md:w-1/2 mb-10 md:mb-0">
                <h2 class="text-4xl md:text-5xl font-bold mb-4">Solusi Parkir Digital Masa Kini</h2>
                <p class="text-xl mb-8 opacity-90">Nikmati pengalaman parkir yang lebih mudah, cepat, dan efisien dengan teknologi terbaru kami.</p>
                <div class="flex space-x-4">
                    <button class="bg-white text-purple-600 px-6 py-3 rounded-lg font-bold hover:bg-gray-100 transition-colors">
                        Pelajari Lebih Lanjut
                    </button>
                    <button class="bg-transparent border-2 border-white text-white px-6 py-3 rounded-lg font-bold hover:bg-white hover:bg-opacity-10 transition-colors">
                        Download App
                    </button>
                </div>
            </div>
            <div class="md:w-1/2 flex justify-center">
                <div class="relative w-80 h-80 bg-white bg-opacity-20 rounded-2xl flex items-center justify-center">
                    <div class="w-64 h-64 bg-white bg-opacity-30 rounded-xl flex items-center justify-center">
                        <div class="w-48 h-48 bg-white bg-opacity-40 rounded-lg flex items-center justify-center">
                            <i class="fas fa-car text-6xl text-white opacity-70"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Layanan Section -->
    <section id="layanan" class="py-16 bg-white">
        <div class="container mx-auto px-4">
            <h2 class="text-3xl font-bold text-center mb-4 gradient-text">Layanan Kami</h2>
            <p class="text-center text-gray-600 max-w-2xl mx-auto mb-12">Kami menyediakan berbagai solusi parkir digital untuk memudahkan aktivitas kendaraan Anda</p>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="bg-white p-6 rounded-2xl shadow-md hover:shadow-lg transition-shadow border border-gray-100">
                    <div class="w-16 h-16 rounded-full gradient-bg flex items-center justify-center text-white text-2xl mb-4">
                        <i class="fas fa-qrcode"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-3 text-gray-800">Scan QR Code</h3>
                    <p class="text-gray-600">Akses parkir dengan mudah menggunakan QR Code pada aplikasi mobile ParkOne.</p>
                </div>
                
                <div class="bg-white p-6 rounded-2xl shadow-md hover:shadow-lg transition-shadow border border-gray-100">
                    <div class="w-16 h-16 rounded-full gradient-bg flex items-center justify-center text-white text-2xl mb-4">
                        <i class="fas fa-credit-card"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-3 text-gray-800">Pembayaran Digital</h3>
                    <p class="text-gray-600">Bayar parkir dengan berbagai metode pembayaran digital yang tersedia.</p>
                </div>
                
                <div class="bg-white p-6 rounded-2xl shadow-md hover:shadow-lg transition-shadow border border-gray-100">
                    <div class="w-16 h-16 rounded-full gradient-bg flex items-center justify-center text-white text-2xl mb-4">
                        <i class="fas fa-map-marker-alt"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-3 text-gray-800">Panduan Parkir</h3>
                    <p class="text-gray-600">Temukan slot parkir kosong dengan panduan real-time di aplikasi kami.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Tentang Section -->
    <section id="tentang" class="py-16 bg-gray-100">
        <div class="container mx-auto px-4">
            <div class="flex flex-col md:flex-row items-center">
                <div class="md:w-1/2 mb-10 md:mb-0">
                    <h2 class="text-3xl font-bold mb-6 gradient-text">Tentang ParkOne</h2>
                    <p class="text-gray-600 mb-4">
                        ParkOne adalah platform parkir digital yang didesain untuk memberikan pengalaman parkir yang lebih baik, efisien, dan nyaman bagi pengguna.
                    </p>
                    <p class="text-gray-600 mb-4">
                        Dengan teknologi terkini, kami menghadirkan solusi parkir yang mengintegrasikan sistem pembayaran digital, pemantauan slot parkir real-time, dan manajemen akses kendaraan yang terpadu.
                    </p>
                    <p class="text-gray-600">
                        Didirikan pada tahun 2020, ParkOne telah melayani lebih dari 100.000 pengguna di seluruh Indonesia dengan berbagai mitra properti komersial.
                    </p>
                </div>
                <div class="md:w-1/2 flex justify-center">
                    <div class="relative w-80 h-80 bg-gradient-to-br from-purple-100 to-blue-100 rounded-2xl flex items-center justify-center">
                        <div class="absolute -top-4 -left-4 w-40 h-40 bg-purple-200 rounded-xl opacity-70"></div>
                        <div class="absolute -bottom-4 -right-4 w-40 h-40 bg-blue-200 rounded-xl opacity-70"></div>
                        <div class="relative z-10 bg-white p-6 rounded-xl shadow-lg w-64">
                            <h3 class="text-xl font-bold mb-2 text-gray-800">Visi Kami</h3>
                            <p class="text-gray-600">Menjadi platform parkir digital terdepan di Indonesia dengan inovasi teknologi yang berkelanjutan.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Kontak Section -->
    <section id="kontak" class="py-16 bg-white">
        <div class="container mx-auto px-4">
            <h2 class="text-3xl font-bold text-center mb-4 gradient-text">Hubungi Kami</h2>
            <p class="text-center text-gray-600 max-w-2xl mx-auto mb-12">Butuh bantuan atau memiliki pertanyaan? Tim kami siap membantu Anda.</p>
            
            <div class="max-w-4xl mx-auto">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <!-- Informasi Kontak -->
                    <div class="gradient-bg text-white p-8 rounded-2xl shadow-lg">
                        <h3 class="text-2xl font-bold mb-6">Informasi Kontak</h3>
                        
                        <div class="space-y-6">
                            <div class="flex items-start">
                                <i class="fas fa-map-marker-alt mt-1 mr-4 text-lg"></i>
                                <div>
                                    <h4 class="font-bold text-lg">Alamat</h4>
                                    <p>Jl. Teknologi No. 123, Jakarta Selatan</p>
                                </div>
                            </div>
                            
                            <div class="flex items-start">
                                <i class="fas fa-phone mt-1 mr-4 text-lg"></i>
                                <div>
                                    <h4 class="font-bold text-lg">Telepon</h4>
                                    <p>+62 21 1234 5678</p>
                                </div>
                            </div>
                            
                            <div class="flex items-start">
                                <i class="fas fa-envelope mt-1 mr-4 text-lg"></i>
                                <div>
                                    <h4 class="font-bold text-lg">Email</h4>
                                    <p>info@parkone.id</p>
                                </div>
                            </div>
                            
                            <div class="flex items-start">
                                <i class="fas fa-clock mt-1 mr-4 text-lg"></i>
                                <div>
                                    <h4 class="font-bold text-lg">Jam Operasional</h4>
                                    <p>Senin - Jumat: 08:00 - 17:00</p>
                                    <p>Sabtu: 08:00 - 14:00</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="flex space-x-4 mt-8">
                            <a href="#" class="w-10 h-10 rounded-full bg-white bg-opacity-20 flex items-center justify-center hover:bg-opacity-30 transition-colors">
                                <i class="fab fa-facebook-f"></i>
                            </a>
                            <a href="#" class="w-10 h-10 rounded-full bg-white bg-opacity-20 flex items-center justify-center hover:bg-opacity-30 transition-colors">
                                <i class="fab fa-twitter"></i>
                            </a>
                            <a href="#" class="w-10 h-10 rounded-full bg-white bg-opacity-20 flex items-center justify-center hover:bg-opacity-30 transition-colors">
                                <i class="fab fa-instagram"></i>
                            </a>
                            <a href="#" class="w-10 h-10 rounded-full bg-white bg-opacity-20 flex items-center justify-center hover:bg-opacity-30 transition-colors">
                                <i class="fab fa-linkedin-in"></i>
                            </a>
                        </div>
                    </div>
                    
                    <!-- Peta Lokasi -->
                    <div class="bg-gray-100 p-8 rounded-2xl shadow-lg">
                        <h3 class="text-2xl font-bold mb-6 text-gray-800">Lokasi Kami</h3>
                        <div class="bg-gray-300 h-64 rounded-lg flex items-center justify-center">
                            <div class="text-center text-gray-600">
                                <i class="fas fa-map text-4xl mb-2"></i>
                                <p>Peta Lokasi</p>
                                <p class="text-sm">Jl. Teknologi No. 123, Jakarta Selatan</p>
                            </div>
                        </div>
                        <div class="mt-4 text-center">
                            <button class="btn-primary text-white px-4 py-2 rounded-lg font-medium transition-all hover:shadow-lg">
                                <i class="fas fa-directions mr-2"></i> Dapatkan Petunjuk Arah
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-12">
        <div class="container mx-auto px-4">
            <div class="flex flex-col md:flex-row justify-between">
                <div class="mb-8 md:mb-0">
                    <div class="flex items-center mb-4">
                        <div class="w-10 h-10 rounded-full gradient-bg flex items-center justify-center text-white font-bold mr-3">
                            P
                        </div>
                        <h2 class="text-2xl font-bold">ParkOne</h2>
                    </div>
                    <p class="text-gray-400 max-w-md">Solusi parkir digital terdepan di Indonesia dengan teknologi terkini untuk kemudahan dan kenyamanan Anda.</p>
                </div>
                
                <div class="grid grid-cols-2 md:grid-cols-3 gap-8">
                    <div>
                        <h3 class="text-lg font-bold mb-4">Tautan Cepat</h3>
                        <ul class="space-y-2">
                            <li><a href="#beranda" class="text-gray-400 hover:text-white transition-colors">Beranda</a></li>
                            <li><a href="#layanan" class="text-gray-400 hover:text-white transition-colors">Layanan</a></li>
                            <li><a href="#tentang" class="text-gray-400 hover:text-white transition-colors">Tentang</a></li>
                            <li><a href="#kontak" class="text-gray-400 hover:text-white transition-colors">Kontak</a></li>
                        </ul>
                    </div>
                    
                    <div>
                        <h3 class="text-lg font-bold mb-4">Layanan</h3>
                        <ul class="space-y-2">
                            <li><a href="#" class="text-gray-400 hover:text-white transition-colors">Parkir Harian</a></li>
                            <li><a href="#" class="text-gray-400 hover:text-white transition-colors">Parkir Bulanan</a></li>
                            <li><a href="#" class="text-gray-400 hover:text-white transition-colors">Reservasi Parkir</a></li>
                            <li><a href="#" class="text-gray-400 hover:text-white transition-colors">Parkir Event</a></li>
                        </ul>
                    </div>
                    
                    <div>
                        <h3 class="text-lg font-bold mb-4">Legal</h3>
                        <ul class="space-y-2">
                            <li><a href="#" class="text-gray-400 hover:text-white transition-colors">Kebijakan Privasi</a></li>
                            <li><a href="#" class="text-gray-400 hover:text-white transition-colors">Syarat & Ketentuan</a></li>
                            <li><a href="#" class="text-gray-400 hover:text-white transition-colors">FAQ</a></li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <div class="border-t border-gray-700 mt-8 pt-8 text-center text-gray-400">
                <p>&copy; 2023 ParkOne. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script>
        // Smooth scroll untuk navigasi
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                
                const targetId = this.getAttribute('href');
                if (targetId === '#') return;
                
                const targetElement = document.querySelector(targetId);
                if (targetElement) {
                    window.scrollTo({
                        top: targetElement.offsetTop - 80,
                        behavior: 'smooth'
                    });
                }
            });
        });
    </script>
</body>
</html>