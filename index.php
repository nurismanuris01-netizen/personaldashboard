<?php
// ============================================
// FILE: index.php
// DESKRIPSI: Halaman utama landing page website
// DIBUAT: 2024
// ============================================

require_once 'koneksi.php';

// ============================================
// CEK STATUS LOGIN - Redirect jika sudah login
// ============================================
if(isset($_SESSION['user_id'])) {
    if($_SESSION['level'] == 'admin') {
        header("Location: admin.php?page=dashboard");
        exit;
    } else {
        header("Location: user.php?page=dashboard");
        exit;
    }
}

// ============================================
// AMBIL STATISTIK UNTUK DITAMPILKAN
// ============================================

// Statistik Pengguna
$total_users = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM pengguna WHERE level='user'"))['total'];
$total_users = $total_users ?: 1250; // Default jika kosong

// Statistik Tabungan
$total_tabungan = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM tabungan"))['total'];
$total_tabungan = $total_tabungan ?: 3450;

// Statistik Nominal
$total_nominal = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COALESCE(SUM(saldo),0) as total FROM tabungan"))['total'];
$total_nominal = $total_nominal ?: 2500000000;

// Statistik Tugas
$total_tugas = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM tugas"))['total'];
$total_tugas = $total_tugas ?: 5678;

$tugas_selesai = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM tugas WHERE status='selesai'"))['total'];
$tugas_selesai = $tugas_selesai ?: 4230;

// ============================================
// AMBIL TESTIMONIAL DINAMIS (Jika ada di database)
// ============================================
$testimonials = [];
$testimonial_query = mysqli_query($koneksi, "SELECT * FROM testimonial ORDER BY id DESC LIMIT 3");
if($testimonial_query && mysqli_num_rows($testimonial_query) > 0) {
    while($t = mysqli_fetch_assoc($testimonial_query)) {
        $testimonials[] = $t;
    }
} else {
    // Testimonial default jika tidak ada di database
    $testimonials = [
        [
            'nama' => 'Andi Pratama',
            'role' => 'Mahasiswa',
            'text' => 'Aplikasi ini sangat membantu saya mengatur keuangan. Progress bar-nya memotivasi saya untuk terus menabung!',
            'avatar' => 'A'
        ],
        [
            'nama' => 'Budi Santoso',
            'role' => 'Freelancer',
            'text' => 'To-do list-nya sangat membantu produktivitas saya. Deadline tracker-nya bikin saya tidak pernah telat lagi.',
            'avatar' => 'B'
        ],
        [
            'nama' => 'Citra Dewi',
            'role' => 'Manajer',
            'text' => 'Sebagai admin, fitur laporannya sangat lengkap. Bisa pantau semua user dan statistik dengan mudah.',
            'avatar' => 'C'
        ]
    ];
}

// ============================================
// FITUR UNGGULAN (Bisa diambil dari database jika perlu)
// ============================================
$features = [
    [
        'icon' => 'wallet',
        'title' => 'Manajemen Tabungan',
        'desc' => 'Catat tabungan, pantau progress dengan visualisasi menarik, dan capai target finansialmu dengan mudah.'
    ],
    [
        'icon' => 'tasks',
        'title' => 'To-Do List Cerdas',
        'desc' => 'Atur tugas harian, deadline, prioritas, dan dapatkan notifikasi agar tidak ada yang terlewat.'
    ],
    [
        'icon' => 'chart-line',
        'title' => 'Statistik Real-time',
        'desc' => 'Lihat perkembangan tabungan dan tugasmu dalam bentuk grafik dan diagram yang mudah dipahami.'
    ],
    [
        'icon' => 'bullseye',
        'title' => 'Target Tracker',
        'desc' => 'Set target nominal dan deadline, pantau progress dengan visualisasi progress bar yang interaktif.'
    ],
    [
        'icon' => 'users',
        'title' => 'Multi User & Role',
        'desc' => 'Support untuk banyak pengguna dengan level admin dan user biasa, lengkap dengan manajemen hak akses.'
    ],
    [
        'icon' => 'mobile-alt',
        'title' => 'Responsive Design',
        'desc' => 'Akses dari mana saja, di HP, tablet, atau laptop dengan tampilan yang selalu nyaman dan responsif.'
    ]
];

// ============================================
// PAKET HARGA
// ============================================
$pricing_plans = [
    [
        'name' => 'Gratis',
        'price' => '0',
        'icon' => '🌱',
        'features' => [
            'Hingga 10 tabungan',
            'Hingga 20 tugas',
            'Statistik dasar',
            'Dukungan email'
        ],
        'limited' => [
            'Fitur laporan',
            'Export data'
        ],
        'button_text' => 'Pilih Gratis',
        'button_class' => 'btn-outline',
        'popular' => false
    ],
    [
        'name' => 'Pro',
        'price' => '50.000',
        'icon' => '⭐',
        'features' => [
            'Tabungan tidak terbatas',
            'Tugas tidak terbatas',
            'Statistik lengkap',
            'Prioritas support',
            'Laporan bulanan',
            'Export ke Excel'
        ],
        'limited' => [],
        'button_text' => 'Pilih Pro',
        'button_class' => 'btn-primary',
        'popular' => true
    ],
    [
        'name' => 'Bisnis',
        'price' => '150.000',
        'icon' => '👑',
        'features' => [
            'Semua fitur Pro',
            'Manajemen tim (5 user)',
            'API akses',
            'Dedicated support',
            'Konsultasi pribadi',
            'Training untuk tim'
        ],
        'limited' => [],
        'button_text' => 'Hubungi Kami',
        'button_class' => 'btn-outline',
        'popular' => false
    ]
];

// ============================================
// FAQ (Pertanyaan Umum)
// ============================================
$faqs = [
    [
        'question' => 'Apakah benar-benar gratis?',
        'answer' => 'Ya! Paket gratis dapat digunakan selamanya dengan fitur dasar yang sudah cukup untuk kebutuhan personal.'
    ],
    [
        'question' => 'Bagaimana cara upgrade ke paket Pro?',
        'answer' => 'Anda bisa upgrade kapan saja melalui menu Settings di dashboard. Pembayaran dapat dilakukan via transfer bank atau kartu kredit.'
    ],
    [
        'question' => 'Apakah data saya aman?',
        'answer' => 'Keamanan data adalah prioritas kami. Semua data dienkripsi dan backup dilakukan secara rutin setiap hari.'
    ],
    [
        'question' => 'Bisakah digunakan di HP?',
        'answer' => 'Tentu! Dashboard kami responsif dan bisa diakses dari smartphone, tablet, maupun desktop dengan nyaman.'
    ],
    [
        'question' => 'Apakah ada batasan jumlah tabungan?',
        'answer' => 'Untuk paket gratis dibatasi 10 tabungan. Untuk paket Pro dan Bisnis tidak terbatas.'
    ],
    [
        'question' => 'Bagaimana cara reset password?',
        'answer' => 'Anda bisa klik "Lupa Password" di halaman login, lalu ikuti petunjuk yang dikirim ke email Anda.'
    ]
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!-- ============================================
         SEO & META TAGS
    ============================================ -->
    <title>Personal Dashboard - Kelola Tabungan & Tugas dengan Mudah</title>
    <meta name="description" content="Aplikasi dashboard pribadi untuk mengelola tabungan dan tugas harian dengan mudah, aman, dan menyenangkan. Gratis selamanya!">
    <meta name="keywords" content="dashboard pribadi, manajemen keuangan, to-do list, tabungan, tugas, produktivitas">
    <meta name="author" content="Personal Dashboard">
    
    <!-- Open Graph / Social Media -->
    <meta property="og:title" content="Personal Dashboard - Kelola Keuangan & Tugas">
    <meta property="og:description" content="Kelola keuangan dan tugas jadi lebih mudah dengan dashboard pribadi">
    <meta property="og:type" content="website">
    <meta property="og:url" content="https://personaldashboard.com">
    <meta property="og:image" content="assets/og-image.jpg">
    
    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Personal Dashboard">
    <meta name="twitter:description" content="Kelola keuangan dan tugas jadi lebih mudah">
    <meta name="twitter:image" content="assets/og-image.jpg">
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="assets/favicon.png">
    
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Google Fonts - Poppins -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- AOS Animation Library -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <!-- Swiper Slider (untuk testimonial) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />
    
    <style>
        /* ============================================
           RESET & VARIABEL CSS
        ============================================ */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        :root {
            --primary: #667eea;
            --primary-dark: #5a67d8;
            --secondary: #764ba2;
            --success: #48bb78;
            --danger: #f56565;
            --warning: #ecc94b;
            --dark: #2d3748;
            --light: #f7fafc;
            --gray: #a0aec0;
            --text: #4a5568;
        }
        
        body {
            font-family: 'Poppins', 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            min-height: 100vh;
            overflow-x: hidden;
            color: var(--text);
        }
        
        /* ============================================
           CUSTOM SCROLLBAR
        ============================================ */
        ::-webkit-scrollbar {
            width: 12px;
        }
        
        ::-webkit-scrollbar-track {
            background: var(--light);
        }
        
        ::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-radius: 6px;
            border: 3px solid var(--light);
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(135deg, var(--secondary), var(--primary));
        }
        
        /* ============================================
           UTILITY CLASSES
        ============================================ */
        .container {
            max-width: 1280px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        .section-padding {
            padding: 100px 0;
        }
        
        .text-center {
            text-align: center;
        }
        
        /* ============================================
           NAVBAR
        ============================================ */
        .navbar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            padding: 1rem 0;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            transition: all 0.3s ease;
        }
        
        .navbar.scrolled {
            padding: 0.5rem 0;
            background: rgba(255, 255, 255, 0.98);
            box-shadow: 0 4px 25px rgba(0,0,0,0.15);
        }
        
        .navbar .container {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            font-size: 1.8rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .logo i {
            font-size: 2rem;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .nav-menu {
            display: flex;
            gap: 30px;
            align-items: center;
        }
        
        .nav-menu a {
            text-decoration: none;
            color: var(--text);
            font-weight: 500;
            transition: all 0.3s;
            position: relative;
            font-size: 0.95rem;
        }
        
        .nav-menu a:not(.btn):after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 0;
            height: 2px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            transition: width 0.3s ease;
        }
        
        .nav-menu a:not(.btn):hover:after {
            width: 100%;
        }
        
        .nav-menu a:hover {
            color: var(--primary);
        }
        
        .btn {
            padding: 10px 25px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-block;
            border: none;
            cursor: pointer;
            position: relative;
            overflow: hidden;
            z-index: 1;
            font-size: 0.95rem;
        }
        
        .btn:before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: rgba(255,255,255,0.2);
            transition: left 0.3s ease;
            z-index: -1;
        }
        
        .btn:hover:before {
            left: 0;
        }
        
        .btn-outline {
            border: 2px solid var(--primary);
            color: var(--primary);
            background: transparent;
        }
        
        .btn-outline:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.5);
        }
        
        .btn-white {
            background: white;
            color: var(--primary);
        }
        
        .btn-white:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(255,255,255,0.3);
        }
        
        .btn-large {
            padding: 15px 40px;
            font-size: 1.1rem;
        }
        
        /* ============================================
           MOBILE MENU
        ============================================ */
        .menu-toggle {
            display: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--text);
            width: 40px;
            height: 40px;
            background: rgba(102, 126, 234, 0.1);
            border-radius: 10px;
            display: none;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
        }
        
        .menu-toggle:hover {
            background: rgba(102, 126, 234, 0.2);
            color: var(--primary);
        }
        
        /* ============================================
           HERO SECTION
        ============================================ */
        .hero {
            padding: 150px 0 100px;
            color: white;
            text-align: center;
            min-height: 100vh;
            display: flex;
            align-items: center;
            position: relative;
            overflow: hidden;
        }
        
        .hero:before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.15) 0%, transparent 70%);
            animation: rotate 30s linear infinite;
        }
        
        .hero:after {
            content: '';
            position: absolute;
            bottom: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: rotate 40s linear infinite reverse;
        }
        
        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        
        .hero-content {
            position: relative;
            z-index: 2;
            width: 100%;
        }
        
        .hero h1 {
            font-size: 4.2rem;
            margin-bottom: 20px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.2);
            animation: fadeInDown 1s ease;
            line-height: 1.2;
            font-weight: 800;
        }
        
        .hero .highlight {
            background: linear-gradient(135deg, #ffd700, #ffa500);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            display: inline-block;
            position: relative;
        }
        
        .hero .highlight:after {
            content: '';
            position: absolute;
            bottom: 5px;
            left: 0;
            width: 100%;
            height: 8px;
            background: rgba(255, 215, 0, 0.3);
            border-radius: 4px;
            z-index: -1;
        }
        
        .hero p {
            font-size: 1.3rem;
            margin-bottom: 40px;
            opacity: 0.95;
            max-width: 700px;
            margin-left: auto;
            margin-right: auto;
            animation: fadeInUp 1s ease 0.2s both;
            line-height: 1.6;
        }
        
        .hero-buttons {
            display: flex;
            gap: 20px;
            justify-content: center;
            animation: fadeInUp 1s ease 0.4s both;
            margin-bottom: 60px;
        }
        
        /* ============================================
           STATS COUNTER
        ============================================ */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 30px;
            margin-top: 50px;
            animation: fadeInUp 1s ease 0.6s both;
        }
        
        .stat-item {
            text-align: center;
            padding: 25px;
            background: rgba(255,255,255,0.1);
            border-radius: 20px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.2);
            transition: transform 0.3s ease;
        }
        
        .stat-item:hover {
            transform: translateY(-10px);
            background: rgba(255,255,255,0.15);
        }
        
        .stat-value {
            font-size: 3rem;
            font-weight: 800;
            margin-bottom: 5px;
            line-height: 1;
        }
        
        .stat-label {
            font-size: 1rem;
            opacity: 0.9;
            font-weight: 500;
        }
        
        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* ============================================
           FEATURES SECTION
        ============================================ */
        .features {
            background: white;
            padding: 100px 0;
            position: relative;
        }
        
        .features:before {
            content: '';
            position: absolute;
            top: -50px;
            left: 0;
            right: 0;
            height: 50px;
            background: linear-gradient(to bottom, transparent, white);
        }
        
        .section-title {
            text-align: center;
            font-size: 2.8rem;
            margin-bottom: 20px;
            color: var(--dark);
            position: relative;
            font-weight: 700;
        }
        
        .section-subtitle {
            text-align: center;
            color: var(--gray);
            max-width: 700px;
            margin: 0 auto 60px;
            font-size: 1.2rem;
            line-height: 1.6;
        }
        
        .section-title:after {
            content: '';
            position: absolute;
            bottom: -15px;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 4px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-radius: 2px;
        }
        
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 30px;
        }
        
        .feature-card {
            padding: 40px 30px;
            border-radius: 20px;
            background: var(--light);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            text-align: center;
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(102, 126, 234, 0.1);
        }
        
        .feature-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            transform: scaleX(0);
            transition: transform 0.4s ease;
        }
        
        .feature-card:hover {
            transform: translateY(-15px) scale(1.02);
            box-shadow: 0 30px 40px rgba(102, 126, 234, 0.2);
            border-color: transparent;
        }
        
        .feature-card:hover::before {
            transform: scaleX(1);
        }
        
        .feature-icon {
            width: 90px;
            height: 90px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
            transition: all 0.3s ease;
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }
        
        .feature-card:hover .feature-icon {
            transform: rotateY(180deg) scale(1.1);
        }
        
        .feature-icon i {
            font-size: 2.8rem;
            color: white;
        }
        
        .feature-card h3 {
            font-size: 1.6rem;
            margin-bottom: 15px;
            color: var(--dark);
            font-weight: 600;
        }
        
        .feature-card p {
            color: var(--text);
            line-height: 1.7;
            font-size: 0.95rem;
        }
        
        /* ============================================
           HOW IT WORKS
        ============================================ */
        .how-it-works {
            background: linear-gradient(135deg, #f5f7fa 0%, #e4e8f0 100%);
            padding: 100px 0;
        }
        
        .steps-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 40px;
            margin-top: 60px;
        }
        
        .step-card {
            text-align: center;
            position: relative;
        }
        
        .step-number {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.2rem;
            font-weight: bold;
            margin: 0 auto 25px;
            position: relative;
            z-index: 2;
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }
        
        .step-card:not(:last-child) .step-number:after {
            content: '';
            position: absolute;
            top: 40px;
            left: 50%;
            width: 200%;
            height: 2px;
            background: linear-gradient(90deg, var(--primary), transparent);
            z-index: -1;
        }
        
        .step-card h3 {
            font-size: 1.5rem;
            margin-bottom: 15px;
            color: var(--dark);
            font-weight: 600;
        }
        
        .step-card p {
            color: var(--text);
            line-height: 1.6;
            font-size: 1rem;
        }
        
        /* ============================================
           TESTIMONIALS
        ============================================ */
        .testimonials {
            background: white;
            padding: 100px 0;
        }
        
        .testimonials-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 30px;
            margin-top: 60px;
        }
        
        .testimonial-card {
            background: var(--light);
            padding: 35px;
            border-radius: 20px;
            position: relative;
            transition: all 0.3s ease;
            border: 1px solid rgba(102, 126, 234, 0.1);
        }
        
        .testimonial-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 30px rgba(102, 126, 234, 0.15);
            border-color: var(--primary);
        }
        
        .testimonial-card:before {
            content: '"';
            position: absolute;
            top: 10px;
            left: 20px;
            font-size: 5rem;
            color: rgba(102, 126, 234, 0.1);
            font-family: serif;
            line-height: 1;
        }
        
        .testimonial-text {
            font-style: italic;
            margin-bottom: 25px;
            color: var(--text);
            line-height: 1.7;
            font-size: 0.95rem;
            position: relative;
            z-index: 1;
        }
        
        .testimonial-author {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .author-avatar {
            width: 55px;
            height: 55px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 1.3rem;
            box-shadow: 0 5px 10px rgba(102, 126, 234, 0.3);
        }
        
        .author-info h4 {
            font-size: 1.1rem;
            margin-bottom: 5px;
            color: var(--dark);
            font-weight: 600;
        }
        
        .author-info p {
            font-size: 0.9rem;
            color: var(--gray);
        }
        
        /* ============================================
           PRICING SECTION
        ============================================ */
        .pricing {
            background: linear-gradient(135deg, #f5f7fa 0%, #e4e8f0 100%);
            padding: 100px 0;
        }
        
        .pricing-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 30px;
            margin-top: 60px;
        }
        
        .pricing-card {
            background: white;
            border-radius: 20px;
            padding: 40px 30px;
            text-align: center;
            position: relative;
            transition: all 0.3s ease;
            border: 2px solid transparent;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .pricing-card:hover {
            transform: translateY(-15px);
            border-color: var(--primary);
            box-shadow: 0 30px 40px rgba(102, 126, 234, 0.2);
        }
        
        .pricing-card.popular {
            border: 2px solid var(--primary);
            transform: scale(1.05);
            box-shadow: 0 20px 40px rgba(102, 126, 234, 0.3);
        }
        
        .popular-badge {
            position: absolute;
            top: -12px;
            left: 50%;
            transform: translateX(-50%);
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 5px 25px;
            border-radius: 25px;
            font-size: 0.8rem;
            font-weight: 600;
            letter-spacing: 1px;
            box-shadow: 0 5px 10px rgba(102, 126, 234, 0.3);
        }
        
        .pricing-icon {
            font-size: 3.5rem;
            margin-bottom: 20px;
        }
        
        .pricing-card h3 {
            font-size: 1.8rem;
            margin-bottom: 15px;
            color: var(--dark);
            font-weight: 700;
        }
        
        .price {
            font-size: 2.8rem;
            font-weight: 800;
            color: var(--primary);
            margin-bottom: 25px;
        }
        
        .price span {
            font-size: 1rem;
            color: var(--gray);
            font-weight: 400;
        }
        
        .pricing-features {
            list-style: none;
            margin-bottom: 35px;
            text-align: left;
        }
        
        .pricing-features li {
            padding: 10px 0;
            color: var(--text);
            border-bottom: 1px solid #edf2f7;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .pricing-features li i {
            color: var(--success);
            font-size: 1rem;
            width: 20px;
        }
        
        .pricing-features li.text-muted {
            color: var(--gray);
        }
        
        .pricing-features li.text-muted i {
            color: var(--gray);
        }
        
        /* ============================================
           FAQ SECTION
        ============================================ */
        .faq {
            background: white;
            padding: 100px 0;
        }
        
        .faq-grid {
            max-width: 900px;
            margin: 60px auto 0;
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }
        
        .faq-item {
            margin-bottom: 0;
            border: 1px solid #e2e8f0;
            border-radius: 15px;
            overflow: hidden;
            background: white;
            transition: all 0.3s ease;
        }
        
        .faq-item:hover {
            border-color: var(--primary);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.1);
        }
        
        .faq-question {
            padding: 20px;
            background: var(--light);
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 600;
            color: var(--dark);
            transition: all 0.3s;
        }
        
        .faq-question:hover {
            background: #edf2f7;
        }
        
        .faq-question i {
            transition: transform 0.3s ease;
            color: var(--primary);
        }
        
        .faq-question.active i {
            transform: rotate(180deg);
        }
        
        .faq-answer {
            padding: 0 20px;
            max-height: 0;
            overflow: hidden;
            transition: all 0.3s ease;
            background: white;
            color: var(--text);
            line-height: 1.7;
        }
        
        .faq-answer.show {
            padding: 20px;
            max-height: 200px;
            border-top: 1px solid #e2e8f0;
        }
        
        /* ============================================
           CTA SECTION
        ============================================ */
        .cta-section {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            padding: 100px 0;
            position: relative;
            overflow: hidden;
        }
        
        .cta-section::before {
            content: '';
            position: absolute;
            top: -50px;
            right: -50px;
            width: 300px;
            height: 300px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            animation: float 6s ease-in-out infinite;
        }
        
        .cta-section::after {
            content: '';
            position: absolute;
            bottom: -50px;
            left: -50px;
            width: 300px;
            height: 300px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            animation: float 8s ease-in-out infinite reverse;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(10deg); }
        }
        
        .cta-content {
            position: relative;
            z-index: 1;
            text-align: center;
            color: white;
        }
        
        .cta-content h2 {
            font-size: 3.2rem;
            margin-bottom: 20px;
            font-weight: 700;
        }
        
        .cta-content p {
            font-size: 1.3rem;
            margin-bottom: 40px;
            opacity: 0.95;
        }
        
        .cta-buttons {
            display: flex;
            gap: 20px;
            justify-content: center;
        }
        
        /* ============================================
           FOOTER
        ============================================ */
        .footer {
            background: var(--dark);
            color: white;
            padding: 80px 0 20px;
        }
        
        .footer-grid {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1.5fr;
            gap: 50px;
            margin-bottom: 50px;
        }
        
        .footer-col h4 {
            margin-bottom: 25px;
            font-size: 1.2rem;
            position: relative;
            font-weight: 600;
            color: white;
        }
        
        .footer-col h4:after {
            content: '';
            position: absolute;
            bottom: -8px;
            left: 0;
            width: 50px;
            height: 3px;
            background: var(--primary);
            border-radius: 2px;
        }
        
        .footer-col p {
            color: #cbd5e0;
            line-height: 1.7;
            margin-bottom: 25px;
            font-size: 0.95rem;
        }
        
        .footer-col ul {
            list-style: none;
        }
        
        .footer-col ul li {
            margin-bottom: 12px;
        }
        
        .footer-col ul li a {
            color: #cbd5e0;
            text-decoration: none;
            transition: all 0.3s;
            display: inline-block;
            font-size: 0.95rem;
        }
        
        .footer-col ul li a:hover {
            color: white;
            transform: translateX(5px);
        }
        
        .social-links {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }
        
        .social-links a {
            width: 45px;
            height: 45px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            text-decoration: none;
            transition: all 0.3s;
            font-size: 1.2rem;
        }
        
        .social-links a:hover {
            background: var(--primary);
            transform: translateY(-5px);
        }
        
        .newsletter-form {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        
        .newsletter-form input {
            flex: 1;
            padding: 12px 15px;
            border: none;
            border-radius: 10px;
            background: rgba(255,255,255,0.1);
            color: white;
            font-size: 0.95rem;
        }
        
        .newsletter-form input::placeholder {
            color: #a0aec0;
        }
        
        .newsletter-form input:focus {
            outline: 2px solid var(--primary);
        }
        
        .newsletter-form button {
            padding: 12px 20px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 1rem;
        }
        
        .newsletter-form button:hover {
            background: var(--secondary);
            transform: scale(1.05);
        }
        
        .contact-info {
            margin-top: 30px;
        }
        
        .contact-info li {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
            color: #cbd5e0;
            font-size: 0.95rem;
        }
        
        .contact-info i {
            width: 20px;
            color: var(--primary);
        }
        
        .copyright {
            text-align: center;
            padding-top: 40px;
            border-top: 1px solid #4a5568;
            color: #a0aec0;
            font-size: 0.9rem;
        }
        
        .copyright i {
            color: var(--danger);
            margin: 0 3px;
        }
        
        /* ============================================
           BACK TO TOP BUTTON
        ============================================ */
        .back-to-top {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 55px;
            height: 55px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            text-decoration: none;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s;
            z-index: 999;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
            font-size: 1.3rem;
        }
        
        .back-to-top.show {
            opacity: 1;
            visibility: visible;
        }
        
        .back-to-top:hover {
            transform: translateY(-5px) scale(1.1);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.6);
        }
        
        /* ============================================
           ANIMATIONS
        ============================================ */
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        
        .pulse {
            animation: pulse 2s infinite;
        }
        
        /* ============================================
           RESPONSIVE DESIGN
        ============================================ */
        @media (max-width: 1024px) {
            .hero h1 { font-size: 3.5rem; }
            .section-title { font-size: 2.5rem; }
            .footer-grid { grid-template-columns: 1fr 1fr; }
        }
        
        @media (max-width: 768px) {
            .hero h1 { font-size: 2.8rem; }
            .hero p { font-size: 1.1rem; }
            
            .menu-toggle {
                display: flex;
            }
            
            .nav-menu {
                display: none;
                position: absolute;
                top: 100%;
                left: 0;
                right: 0;
                background: white;
                flex-direction: column;
                padding: 25px;
                box-shadow: 0 10px 30px rgba(0,0,0,0.2);
                border-radius: 0 0 20px 20px;
                gap: 15px;
            }
            
            .nav-menu.active {
                display: flex;
            }
            
            .nav-menu a {
                width: 100%;
                text-align: center;
                padding: 12px;
            }
            
            .nav-menu a:not(.btn):after {
                display: none;
            }
            
            .stats-container {
                grid-template-columns: 1fr 1fr;
                gap: 15px;
            }
            
            .stat-value { font-size: 2.2rem; }
            
            .steps-grid,
            .pricing-grid,
            .faq-grid {
                grid-template-columns: 1fr;
            }
            
            .pricing-card.popular {
                transform: scale(1);
            }
            
            .cta-content h2 { font-size: 2.2rem; }
            .cta-buttons { flex-direction: column; }
            
            .footer-grid { grid-template-columns: 1fr; }
        }
        
        @media (max-width: 480px) {
            .hero h1 { font-size: 2.2rem; }
            .hero-buttons { flex-direction: column; }
            .stats-container { grid-template-columns: 1fr; }
            .features-grid { grid-template-columns: 1fr; }
            .testimonials-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <!-- ============================================
         NAVBAR - Navigation Bar
    ============================================ -->
    <nav class="navbar" id="navbar">
        <div class="container">
            <!-- Logo -->
            <a href="index.php" class="logo">
                <i class="fas fa-chart-pie"></i> Personal Dashboard
            </a>
            
            <!-- Mobile Menu Toggle -->
            <div class="menu-toggle" id="menuToggle">
                <i class="fas fa-bars"></i>
            </div>
            
            <!-- Navigation Menu -->
            <div class="nav-menu" id="navMenu">
                <a href="#home">Home</a>
                <a href="#features">Fitur</a>
                <a href="#how-it-works">Cara Kerja</a>
                <a href="#pricing">Harga</a>
                <a href="#faq">FAQ</a>
                <a href="#about">Tentang</a>
                <a href="login.php" class="btn btn-outline">Login</a>
                <a href="register.php" class="btn btn-primary">Daftar</a>
            </div>
        </div>
    </nav>
    
    <!-- ============================================
         HERO SECTION - Bagian Utama
    ============================================ -->
    <section class="hero" id="home">
        <div class="container hero-content">
            <h1 data-aos="fade-down">
                Kelola <span class="highlight">Tabungan</span> & <span class="highlight">Tugas</span><br>
                Jadi Lebih Mudah
            </h1>
            <p data-aos="fade-up" data-aos-delay="200">
                Pantau tabungan,dan kelola tugas harian dalam satu dashboard 
                yang simpel, powerful, dan menyenangkan. Gratis selamanya!
            </p>
            
            <!-- Call to Action Buttons -->
            <div class="hero-buttons" data-aos="fade-up" data-aos-delay="400">
                <a href="register.php" class="btn btn-primary btn-large">
                    <i class="fas fa-rocket"></i> Mulai Gratis
                </a>
                <a href="#features" class="btn btn-outline btn-large" style="color: white; border-color: white;">
                    <i class="fas fa-play"></i> Lihat Demo
                </a>
            </div>
            
            <!-- Stats Counter -->
            <div class="stats-container">
                <div class="stat-item" data-aos="zoom-in" data-aos-delay="600">
                    <div class="stat-value counter" data-target="<?= $total_users ?>">0</div>
                    <div class="stat-label">Pengguna Aktif</div>
                </div>
                <div class="stat-item" data-aos="zoom-in" data-aos-delay="700">
                    <div class="stat-value counter" data-target="<?= $total_tabungan ?>">0</div>
                    <div class="stat-label">Total Tabungan</div>
                </div>
                <div class="stat-item" data-aos="zoom-in" data-aos-delay="800">
                    <div class="stat-value">Rp <span class="counter" data-target="<?= round($total_nominal/1000000) ?>">0</span>jt</div>
                    <div class="stat-label">Nominal Tabungan</div>
                </div>
                <div class="stat-item" data-aos="zoom-in" data-aos-delay="900">
                    <div class="stat-value counter" data-target="<?= $tugas_selesai ?>">0</div>
                    <div class="stat-label">Tugas Selesai</div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- ============================================
         FEATURES SECTION - Fitur Unggulan
    ============================================ -->
    <section class="features" id="features">
        <div class="container">
            <h2 class="section-title" data-aos="fade-up">Fitur Unggulan</h2>
            <p class="section-subtitle" data-aos="fade-up" data-aos-delay="100">
                Semua yang Anda butuhkan untuk mengelola keuangan dan produktivitas dalam satu tempat
            </p>
            
            <div class="features-grid">
                <?php foreach($features as $index => $feature): ?>
                <div class="feature-card" data-aos="flip-left" data-aos-delay="<?= 200 + ($index * 100) ?>">
                    <div class="feature-icon">
                        <i class="fas fa-<?= $feature['icon'] ?>"></i>
                    </div>
                    <h3><?= $feature['title'] ?></h3>
                    <p><?= $feature['desc'] ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    
    <!-- ============================================
         HOW IT WORKS - Cara Kerja
    ============================================ -->
    <section class="how-it-works" id="how-it-works">
        <div class="container">
            <h2 class="section-title" data-aos="fade-up">Bagaimana Cara Kerjanya?</h2>
            <p class="section-subtitle" data-aos="fade-up" data-aos-delay="100">
                Mulai kelola keuangan dan tugas dalam 3 langkah mudah
            </p>
            
            <div class="steps-grid">
                <div class="step-card" data-aos="fade-right" data-aos-delay="200">
                    <div class="step-number">1</div>
                    <h3>Daftar Akun</h3>
                    <p>Buat akun gratis dalam 1 menit. Isi data diri dan siap menggunakan dashboard.</p>
                </div>
                
                <div class="step-card" data-aos="fade-up" data-aos-delay="300">
                    <div class="step-number">2</div>
                    <h3>Tambah Data</h3>
                    <p>Mulai tambahkan tabungan dan tugas. Atur target nominal dan deadline.</p>
                </div>
                
                <div class="step-card" data-aos="fade-left" data-aos-delay="400">
                    <div class="step-number">3</div>
                    <h3>Pantau Progress</h3>
                    <p>Lihat perkembangan secara real-time dan capai targetmu!</p>
                </div>
            </div>
        </div>
    </section>
    
    <!-- ============================================
         TESTIMONIALS - Testimoni Pengguna
    ============================================ -->
    <section class="testimonials">
        <div class="container">
            <h2 class="section-title" data-aos="fade-up">Apa Kata Pengguna?</h2>
            <p class="section-subtitle" data-aos="fade-up" data-aos-delay="100">
                Ribuan pengguna telah merasakan manfaatnya
            </p>
            
            <div class="testimonials-grid">
                <?php foreach($testimonials as $index => $testimonial): ?>
                <div class="testimonial-card" data-aos="zoom-in" data-aos-delay="<?= 200 + ($index * 100) ?>">
                    <p class="testimonial-text">"<?= $testimonial['text'] ?>"</p>
                    <div class="testimonial-author">
                        <div class="author-avatar"><?= $testimonial['avatar'] ?></div>
                        <div class="author-info">
                            <h4><?= $testimonial['nama'] ?></h4>
                            <p><?= $testimonial['role'] ?></p>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    
    <!-- ============================================
         PRICING SECTION - Harga Paket
    ============================================ -->
    <section class="pricing" id="pricing">
        <div class="container">
            <h2 class="section-title" data-aos="fade-up">Pilihan Harga</h2>
            <p class="section-subtitle" data-aos="fade-up" data-aos-delay="100">
                Pilih paket yang sesuai dengan kebutuhan Anda
            </p>
            
            <div class="pricing-grid">
                <?php foreach($pricing_plans as $index => $plan): ?>
                <div class="pricing-card <?= $plan['popular'] ? 'popular' : '' ?>" 
                     data-aos="<?= $index == 0 ? 'fade-right' : ($index == 1 ? 'zoom-in' : 'fade-left') ?>" 
                     data-aos-delay="<?= 200 + ($index * 100) ?>">
                    
                    <?php if($plan['popular']): ?>
                    <div class="popular-badge">Paling Populer</div>
                    <?php endif; ?>
                    
                    <div class="pricing-icon"><?= $plan['icon'] ?></div>
                    <h3><?= $plan['name'] ?></h3>
                    <div class="price">Rp <?= $plan['price'] ?> <span>/bulan</span></div>
                    
                    <ul class="pricing-features">
                        <?php foreach($plan['features'] as $feature): ?>
                        <li><i class="fas fa-check"></i> <?= $feature ?></li>
                        <?php endforeach; ?>
                        
                        <?php foreach($plan['limited'] as $limited): ?>
                        <li class="text-muted"><i class="fas fa-times"></i> <?= $limited ?></li>
                        <?php endforeach; ?>
                    </ul>
                    
                    <a href="register.php" class="btn <?= $plan['button_class'] ?>"><?= $plan['button_text'] ?></a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    
    <!-- ============================================
         FAQ SECTION - Pertanyaan Umum
    ============================================ -->
    <section class="faq" id="faq">
        <div class="container">
            <h2 class="section-title" data-aos="fade-up">Pertanyaan Umum</h2>
            <p class="section-subtitle" data-aos="fade-up" data-aos-delay="100">
                Temukan jawaban untuk pertanyaan yang sering diajukan
            </p>
            
            <div class="faq-grid">
                <?php foreach($faqs as $index => $faq): ?>
                <div class="faq-item" data-aos="fade-up" data-aos-delay="<?= 50 * $index ?>">
                    <div class="faq-question">
                        <?= $faq['question'] ?>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <?= $faq['answer'] ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    
    <!-- ============================================
         CTA SECTION - Call to Action
    ============================================ -->
    <section class="cta-section">
        <div class="container cta-content">
            <h2 data-aos="zoom-in">Siap Mengatur Keuangan & Tugas?</h2>
            <p data-aos="zoom-in" data-aos-delay="100">Gabung dengan ribuan pengguna lainnya dan rasakan kemudahannya!</p>
            <div class="cta-buttons" data-aos="zoom-in" data-aos-delay="200">
                <a href="register.php" class="btn btn-white btn-large">
                    <i class="fas fa-user-plus"></i> Daftar Sekarang
                </a>
                <a href="login.php" class="btn btn-outline btn-large" style="color: white; border-color: white;">
                    <i class="fas fa-sign-in-alt"></i> Login
                </a>
            </div>
        </div>
    </section>
    
    <!-- ============================================
         FOOTER - Bagian Bawah
    ============================================ -->
    <footer class="footer" id="about">
        <div class="container">
            <div class="footer-grid">
                <!-- Company Info -->
                <div class="footer-col">
                    <h4>Personal Dashboard</h4>
                    <p>Solusi praktis mengelola keuangan dan tugas dalam satu platform yang mudah digunakan, aman, dan powerful. Dapatkan kendali penuh atas finansial dan produktivitas Anda.</p>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-linkedin-in"></i></a>
                        <a href="#"><i class="fab fa-github"></i></a>
                    </div>
                </div>
                
                <!-- Features Links -->
                <div class="footer-col">
                    <h4>Fitur</h4>
                    <ul>
                        <li><a href="#features">Manajemen Tabungan</a></li>
                        <li><a href="#features">To-Do List Cerdas</a></li>
                        <li><a href="#features">Target Tracker</a></li>
                        <li><a href="#features">Statistik Real-time</a></li>
                        <li><a href="#features">Laporan Keuangan</a></li>
                        <li><a href="#features">Export Data</a></li>
                    </ul>
                </div>
                
                <!-- Company Links -->
                <div class="footer-col">
                    <h4>Perusahaan</h4>
                    <ul>
                        <li><a href="#">Tentang Kami</a></li>
                        <li><a href="#">Blog</a></li>
                        <li><a href="#">Karir</a></li>
                        <li><a href="#">Kontak</a></li>
                        <li><a href="#">Privacy Policy</a></li>
                        <li><a href="#">Terms of Service</a></li>
                    </ul>
                </div>
                
                <!-- Newsletter & Contact -->
                <div class="footer-col">
                    <h4>Newsletter</h4>
                    <p>Dapatkan update fitur terbaru dan tips keuangan.</p>
                    <form class="newsletter-form" id="newsletterForm">
                        <input type="email" placeholder="Email Anda" required>
                        <button type="submit"><i class="fas fa-paper-plane"></i></button>
                    </form>
                    
                    <div class="contact-info">
                        <h4 style="margin-top: 30px;">Kontak</h4>
                        <ul>
                            <li><i class="fas fa-envelope"></i> hello@personaldashboard.com</li>
                            <li><i class="fas fa-phone"></i> (021) 1234-5678</li>
                            <li><i class="fas fa-map-marker-alt"></i> Jakarta, Indonesia</li>
                            <li><i class="fas fa-clock"></i> Senin - Jumat, 09:00 - 17:00</li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <!-- Copyright -->
            <div class="copyright">
                <p>&copy; 2024 Personal Dashboard. All rights reserved. Made with <i class="fas fa-heart"></i> in Indonesia</p>
            </div>
        </div>
    </footer>
    
    <!-- ============================================
         BACK TO TOP BUTTON
    ============================================ -->
    <a href="#" class="back-to-top" id="backToTop">
        <i class="fas fa-arrow-up"></i>
    </a>

    <!-- ============================================
         JAVASCRIPT LIBRARIES
    ============================================ -->
    <!-- AOS Animation Library -->
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    
    <!-- ============================================
         CUSTOM JAVASCRIPT
    ============================================ -->
    <script>
        // ============================================
        // INISIALISASI AOS ANIMATION
        // ============================================
        AOS.init({
            duration: 1000,
            once: true,
            offset: 100,
            easing: 'ease-in-out'
        });
        
        // ============================================
        // MOBILE MENU TOGGLE
        // ============================================
        const menuToggle = document.getElementById('menuToggle');
        const navMenu = document.getElementById('navMenu');
        
        if(menuToggle) {
            menuToggle.addEventListener('click', function(e) {
                e.stopPropagation();
                navMenu.classList.toggle('active');
                
                // Change icon
                const icon = this.querySelector('i');
                if(navMenu.classList.contains('active')) {
                    icon.classList.remove('fa-bars');
                    icon.classList.add('fa-times');
                } else {
                    icon.classList.remove('fa-times');
                    icon.classList.add('fa-bars');
                }
            });
        }
        
        // Close menu when clicking outside
        document.addEventListener('click', function(event) {
            if(navMenu && navMenu.classList.contains('active') && 
               !navMenu.contains(event.target) && 
               !menuToggle.contains(event.target)) {
                navMenu.classList.remove('active');
                const icon = menuToggle.querySelector('i');
                icon.classList.remove('fa-times');
                icon.classList.add('fa-bars');
            }
        });
        
        // ============================================
        // NAVBAR SCROLL EFFECT
        // ============================================
        const navbar = document.getElementById('navbar');
        
        window.addEventListener('scroll', function() {
            if(window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
            
            // Back to top button
            const backToTop = document.getElementById('backToTop');
            if(window.scrollY > 500) {
                backToTop.classList.add('show');
            } else {
                backToTop.classList.remove('show');
            }
        });
        
        // ============================================
        // COUNTER ANIMATION
        // ============================================
        const counters = document.querySelectorAll('.counter');
        const speed = 200;
        
        const startCounter = (counter) => {
            const updateCount = () => {
                const target = parseInt(counter.getAttribute('data-target'));
                const count = parseInt(counter.innerText);
                const increment = Math.ceil(target / speed);
                
                if(count < target) {
                    counter.innerText = count + increment;
                    setTimeout(updateCount, 10);
                } else {
                    counter.innerText = target;
                }
            }
            updateCount();
        };
        
        // Trigger counter when in viewport
        const observerOptions = {
            threshold: 0.3,
            rootMargin: '0px'
        };
        
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if(entry.isIntersecting) {
                    const counters = entry.target.querySelectorAll('.counter');
                    counters.forEach(counter => {
                        if(parseInt(counter.innerText) === 0) {
                            startCounter(counter);
                        }
                    });
                }
            });
        }, observerOptions);
        
        const statsContainer = document.querySelector('.stats-container');
        if(statsContainer) {
            observer.observe(statsContainer);
        }
        
        // ============================================
        // BACK TO TOP FUNCTION
        // ============================================
        const backToTop = document.getElementById('backToTop');
        
        backToTop.addEventListener('click', function(e) {
            e.preventDefault();
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });
        
        // ============================================
        // FAQ ACCORDION
        // ============================================
        const faqQuestions = document.querySelectorAll('.faq-question');
        
        faqQuestions.forEach(question => {
            question.addEventListener('click', function() {
                const answer = this.nextElementSibling;
                const icon = this.querySelector('i');
                
                // Toggle current
                this.classList.toggle('active');
                answer.classList.toggle('show');
                
                // Rotate icon
                if(answer.classList.contains('show')) {
                    icon.style.transform = 'rotate(180deg)';
                } else {
                    icon.style.transform = 'rotate(0)';
                }
                
                // Close other FAQs
                faqQuestions.forEach(q => {
                    if(q !== this && q.classList.contains('active')) {
                        q.classList.remove('active');
                        q.nextElementSibling.classList.remove('show');
                        q.querySelector('i').style.transform = 'rotate(0)';
                    }
                });
            });
        });
        
        // ============================================
        // SMOOTH SCROLL FOR ANCHOR LINKS
        // ============================================
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                e.preventDefault();
                const targetId = this.getAttribute('href');
                
                if(targetId === '#') return;
                
                const target = document.querySelector(targetId);
                if(target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                    
                    // Close mobile menu after click
                    if(navMenu && navMenu.classList.contains('active')) {
                        navMenu.classList.remove('active');
                        const icon = menuToggle.querySelector('i');
                        icon.classList.remove('fa-times');
                        icon.classList.add('fa-bars');
                    }
                }
            });
        });
        
        // ============================================
        // NEWSLETTER FORM SUBMIT
        // ============================================
        const newsletterForm = document.getElementById('newsletterForm');
        if(newsletterForm) {
            newsletterForm.addEventListener('submit', function(e) {
                e.preventDefault();
                const email = this.querySelector('input[type="email"]').value;
                
                // Simple validation
                if(email && email.includes('@') && email.includes('.')) {
                    alert('Terima kasih! Anda akan mendapatkan update terbaru dari kami.');
                    this.reset();
                } else {
                    alert('Masukkan email yang valid!');
                }
            });
        }
        
        // ============================================
        // LAZY LOADING IMAGES (jika ada)
        // ============================================
        if ('loading' in HTMLImageElement.prototype) {
            const images = document.querySelectorAll('img[loading="lazy"]');
            images.forEach(img => {
                img.loading = 'lazy';
            });
        }
        
        // ============================================
        // PRELOADER (opsional)
        // ============================================
        window.addEventListener('load', function() {
            document.body.classList.add('loaded');
        });
    </script>
</body>
</html>