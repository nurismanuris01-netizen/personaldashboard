<?php
// ============================================
// FILE: register.php
// DESKRIPSI: Halaman pendaftaran akun baru
// DIBUAT: 2024
// ============================================

require_once 'koneksi.php';

// ============================================
// CEK STATUS LOGIN - Jika sudah login, redirect
// ============================================
if(isset($_SESSION['user_id'])) {
    if($_SESSION['level'] == 'admin') {
        header("Location: admin.php");
        exit;
    } else {
        header("Location: user.php");
        exit;
    }
}

// ============================================
// INISIALISASI VARIABEL
// ============================================
$error = '';
$success = '';
$form_data = [
    'username' => '',
    'nama_lengkap' => '',
    'email' => '',
    'no_hp' => ''
];

// ============================================
// PROSES REGISTRASI - Jika form dikirim
// ============================================
if(isset($_POST['register'])) {
    
    // ============================================
    // AMBIL DAN BERSIHKAN DATA DARI FORM
    // ============================================
    $username = trim($_POST['username']);
    $nama_lengkap = trim($_POST['nama_lengkap']);
    $password = $_POST['password'];
    $password2 = $_POST['password2']; // Konfirmasi password
    $email = trim($_POST['email']);
    $no_hp = trim($_POST['no_hp']);
    
    // Simpan data untuk ditampilkan kembali jika error
    $form_data = [
        'username' => htmlspecialchars($username),
        'nama_lengkap' => htmlspecialchars($nama_lengkap),
        'email' => htmlspecialchars($email),
        'no_hp' => htmlspecialchars($no_hp)
    ];
    
    // ============================================
    // VALIDASI DATA
    // ============================================
    
    // Cek field kosong
    if(empty($username) || empty($nama_lengkap) || empty($password) || empty($email) || empty($no_hp)) {
        $error = "Semua field harus diisi!";
    }
    // Validasi username
    elseif(strlen($username) < 3) {
        $error = "Username minimal 3 karakter!";
    }
    elseif(!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $error = "Username hanya boleh huruf, angka, dan underscore!";
    }
    // Validasi password
    elseif(strlen($password) < 6) {
        $error = "Password minimal 6 karakter!";
    }
    elseif(!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).+$/', $password)) {
        $error = "Password harus mengandung huruf besar, huruf kecil, dan angka!";
    }
    // Validasi konfirmasi password
    elseif($password != $password2) {
        $error = "Konfirmasi password tidak cocok!";
    }
    // Validasi email
    elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid!";
    }
    // Validasi nomor HP
    elseif(!preg_match('/^[0-9]{10,13}$/', $no_hp)) {
        $error = "Nomor HP harus 10-13 digit angka!";
    }
    else {
        // ============================================
        // CEK KEUNIKAN DATA DI DATABASE
        // ============================================
        
        // Cek apakah username sudah ada
        $cek_username = mysqli_query($koneksi, "SELECT id FROM pengguna WHERE username='$username'");
        if(mysqli_num_rows($cek_username) > 0) {
            $error = "Username sudah digunakan!";
        }
        // Cek apakah email sudah ada
        elseif(mysqli_num_rows(mysqli_query($koneksi, "SELECT id FROM pengguna WHERE email='$email'")) > 0) {
            $error = "Email sudah terdaftar!";
        }
        // Cek apakah nomor HP sudah ada (opsional)
        elseif(mysqli_num_rows(mysqli_query($koneksi, "SELECT id FROM pengguna WHERE no_hp='$no_hp'")) > 0) {
            $error = "Nomor HP sudah terdaftar!";
        }
        else {
            // ============================================
            // SIMPAN DATA KE DATABASE
            // ============================================
            
            // Hash password dengan MD5
            $password_hash = md5($password);
            
            // Insert ke database
            $query = "INSERT INTO pengguna (username, nama_lengkap, password, email, no_hp, level, status, created_at) 
                      VALUES ('$username', '$nama_lengkap', '$password_hash', '$email', '$no_hp', 'user', 'aktif', NOW())";
            
            if(mysqli_query($koneksi, $query)) {
                // ============================================
                // REGISTRASI BERHASIL
                // ============================================
                $success = "Pendaftaran berhasil! Silakan <a href='login.php' class='alert-link'>login</a> sekarang.";
                
                // Kosongkan form
                $form_data = [
                    'username' => '',
                    'nama_lengkap' => '',
                    'email' => '',
                    'no_hp' => ''
                ];
                
                // Reset POST
                $_POST = array();
                
                // Optional: Kirim email selamat datang
                // mail($email, "Selamat Datang di Personal Dashboard", "Terima kasih telah mendaftar...");
                
            } else {
                // ============================================
                // REGISTRASI GAGAL - Error database
                // ============================================
                $error = "Pendaftaran gagal: " . mysqli_error($koneksi);
            }
        }
    }
}

// ============================================
// AMBIL STATISTIK UNTUK DITAMPILKAN
// ============================================
$total_users = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM pengguna"))['total'];
$total_users = $total_users ?: 1250;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!-- ============================================
         SEO & META TAGS
    ============================================ -->
    <title>Daftar Akun Baru - Personal Dashboard</title>
    <meta name="description" content="Daftar akun baru Personal Dashboard dan mulai kelola keuangan serta tugas dengan mudah. Gratis selamanya!">
    <meta name="keywords" content="daftar, registrasi, akun baru, personal dashboard">
    
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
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
            /* ===== VARIABEL UNIK BARU ===== */
            --gradient-1: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --gradient-2: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --gradient-3: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --gradient-4: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
            --gradient-5: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
            --shadow-sm: 0 2px 10px rgba(0,0,0,0.1);
            --shadow-md: 0 5px 20px rgba(0,0,0,0.15);
            --shadow-lg: 0 10px 40px rgba(0,0,0,0.2);
            --shadow-primary: 0 10px 30px rgba(102,126,234,0.3);
            --shadow-success: 0 10px 30px rgba(72,187,120,0.3);
            --shadow-danger: 0 10px 30px rgba(245,101,101,0.3);
        }
        
        body {
            font-family: 'Poppins', 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }
        
        /* ===== ANIMASI-ANIMASI UNIK ===== */
        @keyframes float {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            25% { transform: translateY(-15px) rotate(2deg); }
            75% { transform: translateY(15px) rotate(-2deg); }
        }

        @keyframes float-slow {
            0%, 100% { transform: translateY(0) scale(1); }
            50% { transform: translateY(-20px) scale(1.05); }
        }

        @keyframes pulse-glow {
            0%, 100% { filter: drop-shadow(0 0 5px rgba(102,126,234,0.3)); }
            50% { filter: drop-shadow(0 0 25px rgba(102,126,234,0.8)); }
        }

        @keyframes rotate-slow {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        @keyframes rotate-scale {
            0% { transform: rotate(0) scale(1); }
            50% { transform: rotate(180deg) scale(1.2); }
            100% { transform: rotate(360deg) scale(1); }
        }

        @keyframes shimmer {
            0% { background-position: -1000px 0; }
            100% { background-position: 1000px 0; }
        }

        @keyframes blink {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-20px); }
        }

        @keyframes bounce-rotate {
            0% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-15px) rotate(10deg); }
            100% { transform: translateY(0) rotate(0deg); }
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            10%, 30%, 50%, 70%, 90% { transform: translateX(-5px); }
            20%, 40%, 60%, 80% { transform: translateX(5px); }
        }

        @keyframes heartbeat {
            0% { transform: scale(1); }
            14% { transform: scale(1.1); }
            28% { transform: scale(1); }
            42% { transform: scale(1.1); }
            70% { transform: scale(1); }
        }

        @keyframes wave {
            0% { transform: rotate(0deg); }
            10% { transform: rotate(14deg); }
            20% { transform: rotate(-8deg); }
            30% { transform: rotate(14deg); }
            40% { transform: rotate(-4deg); }
            50% { transform: rotate(10deg); }
            60% { transform: rotate(0deg); }
            100% { transform: rotate(0deg); }
        }

        @keyframes slideInLeft {
            from { transform: translateX(-50px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        @keyframes slideInRight {
            from { transform: translateX(50px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        @keyframes slideInUp {
            from { transform: translateY(50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        @keyframes zoomIn {
            from { transform: scale(0.5); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }

        @keyframes flipIn {
            from { transform: perspective(400px) rotateY(90deg); opacity: 0; }
            to { transform: perspective(400px) rotateY(0); opacity: 1; }
        }

        @keyframes confetti {
            0% { transform: translateY(0) rotate(0); opacity: 1; }
            100% { transform: translateY(-100vh) rotate(720deg); opacity: 0; }
        }

        @keyframes typing {
            from { width: 0; }
            to { width: 100%; }
        }

        @keyframes blink-caret {
            from, to { border-color: transparent; }
            50% { border-color: var(--primary); }
        }

        @keyframes border-pulse {
            0%, 100% { border-color: rgba(102,126,234,0.3); }
            50% { border-color: rgba(102,126,234,0.8); }
        }

        @keyframes glow-pulse {
            0%, 100% { box-shadow: 0 0 5px var(--primary); }
            50% { box-shadow: 0 0 30px var(--primary); }
        }

        @keyframes ripple {
            to {
                transform: scale(4);
                opacity: 0;
            }
        }

        @keyframes slideOutRight {
            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }
        
        /* ============================================
           ANIMASI BACKGROUND
        ============================================ */
        .bg-bubbles {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 1;
            overflow: hidden;
        }
        
        .bg-bubbles li {
            position: absolute;
            list-style: none;
            display: block;
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.15);
            bottom: -160px;
            animation: square 25s infinite;
            border-radius: 50%;
        }
        
        .bg-bubbles li:nth-child(1) { left: 10%; width: 80px; height: 80px; animation-delay: 0s; }
        .bg-bubbles li:nth-child(2) { left: 20%; width: 60px; height: 60px; animation-delay: 2s; }
        .bg-bubbles li:nth-child(3) { left: 25%; width: 40px; height: 40px; animation-delay: 4s; }
        .bg-bubbles li:nth-child(4) { left: 40%; width: 100px; height: 100px; animation-delay: 0s; }
        .bg-bubbles li:nth-child(5) { left: 70%; width: 50px; height: 50px; animation-delay: 0s; }
        .bg-bubbles li:nth-child(6) { left: 80%; width: 70px; height: 70px; animation-delay: 3s; }
        .bg-bubbles li:nth-child(7) { left: 32%; width: 120px; height: 120px; animation-delay: 7s; }
        .bg-bubbles li:nth-child(8) { left: 55%; width: 45px; height: 45px; animation-delay: 15s; }
        .bg-bubbles li:nth-child(9) { left: 15%; width: 35px; height: 35px; animation-delay: 2s; }
        .bg-bubbles li:nth-child(10) { left: 90%; width: 90px; height: 90px; animation-delay: 11s; }
        
        @keyframes square {
            0% { transform: translateY(0) rotate(0deg); opacity: 1; }
            100% { transform: translateY(-1000px) rotate(720deg); opacity: 0; }
        }

        /* ===== EFEK BACKGROUND UNIK ===== */
        .floating-shapes {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 1;
            overflow: hidden;
            pointer-events: none;
        }

        .shape {
            position: absolute;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            animation: float-slow 15s infinite ease-in-out;
        }

        .shape-1 {
            width: 200px;
            height: 200px;
            top: 10%;
            left: 5%;
            animation-delay: 0s;
        }

        .shape-2 {
            width: 150px;
            height: 150px;
            top: 60%;
            right: 5%;
            animation-delay: 2s;
            animation-duration: 18s;
        }

        .shape-3 {
            width: 100px;
            height: 100px;
            bottom: 10%;
            left: 20%;
            animation-delay: 4s;
            animation-duration: 20s;
        }

        .shape-4 {
            width: 80px;
            height: 80px;
            top: 30%;
            right: 20%;
            animation-delay: 6s;
            background: rgba(102, 126, 234, 0.2);
            border-radius: 30% 70% 70% 30% / 30% 30% 70% 70%;
        }

        .shape-5 {
            width: 120px;
            height: 120px;
            bottom: 30%;
            left: 10%;
            animation-delay: 8s;
            background: rgba(118, 75, 162, 0.2);
            border-radius: 30% 70% 70% 30% / 30% 30% 70% 70%;
        }

        .confetti {
            position: absolute;
            width: 10px;
            height: 10px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            opacity: 0;
            pointer-events: none;
            z-index: 9999;
        }
        
        /* ============================================
           KONTAINER REGISTRASI
        ============================================ */
        .register-container {
            position: relative;
            z-index: 2;
            width: 100%;
            max-width: 550px;
        }
        
        /* ============================================
           TOMBOL KEMBALI
        ============================================ */
        .back-home {
            position: absolute;
            top: 30px;
            left: 30px;
            z-index: 3;
            animation: slideInLeft 0.5s ease;
        }
        
        .back-home a {
            color: white;
            text-decoration: none;
            font-size: 1rem;
            display: flex;
            align-items: center;
            gap: 8px;
            background: rgba(255, 255, 255, 0.2);
            padding: 10px 20px;
            border-radius: 50px;
            backdrop-filter: blur(10px);
            transition: all 0.3s;
            border: 1px solid rgba(255,255,255,0.3);
            position: relative;
            overflow: hidden;
        }
        
        .back-home a::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            transition: left 0.5s ease;
        }

        .back-home a:hover::before {
            left: 100%;
        }
        
        .back-home a:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateX(-5px) scale(1.05);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .back-home a i {
            transition: all 0.3s ease;
        }

        .back-home a:hover i {
            transform: translateX(-5px);
        }
        
        /* ============================================
           KARTU REGISTRASI
        ============================================ */
        .register-card {
            background: white;
            border-radius: 30px;
            padding: 50px 40px;
            box-shadow: 0 30px 60px rgba(0,0,0,0.3);
            animation: slideInUp 0.8s ease, glow-pulse 3s infinite;
            border: 1px solid rgba(255,255,255,0.2);
            position: relative;
            overflow: hidden;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }

        .register-card::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.2) 0%, transparent 70%);
            animation: rotate-slow 20s linear infinite;
            z-index: 0;
        }

        .register-card::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 3px;
            background: var(--gradient-1);
            transform: scaleX(0);
            transform-origin: left;
            animation: border-pulse 2s infinite;
        }

        .register-card:hover::after {
            transform: scaleX(1);
        }

        .register-card > * {
            position: relative;
            z-index: 2;
        }
        
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(50px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* ============================================
           HEADER
        ============================================ */
        .register-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .register-header .logo {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            box-shadow: 0 10px 20px rgba(102,126,234,0.3);
            animation: pulse 2s infinite, float 4s ease-in-out infinite;
            position: relative;
        }

        .register-header .logo::before {
            content: '';
            position: absolute;
            top: -10px;
            left: -10px;
            right: -10px;
            bottom: -10px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-radius: 50%;
            opacity: 0.3;
            animation: pulse-glow 2s infinite;
            z-index: -1;
        }

        .register-header .logo::after {
            content: '';
            position: absolute;
            top: -5px;
            left: -5px;
            right: -5px;
            bottom: -5px;
            border: 2px solid rgba(255,255,255,0.5);
            border-radius: 50%;
            animation: rotate-slow 10s linear infinite;
        }
        
        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(102, 126, 234, 0.7); }
            70% { box-shadow: 0 0 0 15px rgba(102, 126, 234, 0); }
            100% { box-shadow: 0 0 0 0 rgba(102, 126, 234, 0); }
        }
        
        .register-header .logo i {
            font-size: 40px;
            color: white;
            animation: rotate-scale 10s linear infinite;
        }
        
        .register-header h1 {
            font-size: 28px;
            color: var(--dark);
            margin-bottom: 5px;
            font-weight: 700;
            background: var(--gradient-1);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            animation: pulse-glow 2s infinite;
            position: relative;
            display: inline-block;
        }

        .register-header h1::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 100%;
            height: 2px;
            background: var(--gradient-1);
            animation: shimmer 3s infinite;
        }
        
        .register-header p {
            color: var(--gray);
            font-size: 14px;
            animation: blink 3s infinite;
        }
        
        /* ============================================
           STATISTIK CEPAT
        ============================================ */
        .quick-stats {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-bottom: 30px;
            background: linear-gradient(135deg, rgba(102,126,234,0.1), rgba(118,75,162,0.1));
            border-radius: 15px;
            padding: 15px;
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(255,255,255,0.1);
            animation: slideInLeft 0.6s ease;
        }

        .quick-stats::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            animation: shimmer 3s infinite;
        }
        
        .stat-item {
            text-align: center;
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
            padding: 10px;
            border-radius: 10px;
        }

        .stat-item:hover {
            transform: translateY(-5px) scale(1.05);
            background: rgba(255,255,255,0.1);
        }
        
        .stat-item .value {
            font-size: 20px;
            font-weight: bold;
            color: var(--primary);
            animation: pulse-glow 2s infinite;
        }

        .stat-item:nth-child(1) .value { animation-delay: 0s; }
        .stat-item:nth-child(2) .value { animation-delay: 0.3s; }
        .stat-item:nth-child(3) .value { animation-delay: 0.6s; }
        
        .stat-item .label {
            font-size: 11px;
            color: var(--gray);
        }
        
        /* ============================================
           ALERT MESSAGES
        ============================================ */
        .alert {
            padding: 15px 20px;
            border-radius: 15px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideIn 0.4s ease, shake 0.5s ease;
            position: relative;
            overflow: hidden;
            border: none;
        }

        .alert::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            transition: left 0.5s ease;
        }

        .alert:hover::before {
            left: 100%;
        }

        .alert i {
            animation: bounce 1s infinite;
        }
        
        @keyframes slideIn {
            from { opacity: 0; transform: translateX(-20px); }
            to { opacity: 1; transform: translateX(0); }
        }
        
        .alert-error {
            background: linear-gradient(135deg, #fee, #fdd);
            color: #c33;
            border-left: 4px solid #c33;
        }
        
        .alert-success {
            background: linear-gradient(135deg, #d4edda, #c3e6cb);
            color: #155724;
            border-left: 4px solid #155724;
        }
        
        .alert i {
            font-size: 20px;
        }
        
        .alert-link {
            color: inherit;
            font-weight: 600;
            text-decoration: underline;
        }
        
        /* ============================================
           FORM GROUP
        ============================================ */
        .form-group {
            margin-bottom: 20px;
            animation: slideInRight 0.5s ease;
            animation-fill-mode: both;
        }

        .form-group:nth-child(1) { animation-delay: 0.1s; }
        .form-group:nth-child(2) { animation-delay: 0.2s; }
        .form-group:nth-child(3) { animation-delay: 0.3s; }
        .form-group:nth-child(4) { animation-delay: 0.4s; }
        .form-group:nth-child(5) { animation-delay: 0.5s; }
        .form-group:nth-child(6) { animation-delay: 0.6s; }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--text);
            font-weight: 500;
            font-size: 14px;
        }
        
        .form-group label i {
            margin-right: 5px;
            color: var(--primary);
        }
        
        .input-group {
            position: relative;
            border-radius: 15px;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .input-group::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            transition: left 0.5s ease;
            z-index: 2;
        }

        .input-group:hover::before {
            left: 100%;
        }
        
        .input-group i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray);
            font-size: 18px;
            transition: all 0.3s;
            z-index: 3;
        }

        .input-group:hover i {
            color: var(--primary);
            transform: translateY(-50%) scale(1.2) rotate(10deg);
        }
        
        .input-group input {
            width: 100%;
            padding: 14px 14px 14px 45px;
            border: 2px solid #e0e0e0;
            border-radius: 15px;
            font-size: 15px;
            transition: all 0.3s;
            background: rgba(255, 255, 255, 0.9);
            font-family: 'Poppins', sans-serif;
            border: 2px solid transparent;
        }
        
        .input-group input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: var(--shadow-primary);
            transform: translateY(-3px) scale(1.02);
        }
        
        .input-group input:focus + i {
            color: var(--primary);
        }
        
        .input-group input.error {
            border-color: var(--danger);
        }
        
        .input-group input.valid {
            border-color: var(--success);
        }
        
        /* ============================================
           PASSWORD HINT & VALIDATION
        ============================================ */
        .password-hint {
            font-size: 12px;
            color: var(--gray);
            margin-top: 8px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .password-strength {
            margin-top: 8px;
            height: 5px;
            background: #e0e0e0;
            border-radius: 3px;
            overflow: hidden;
            position: relative;
        }
        
        .strength-bar {
            height: 100%;
            width: 0;
            transition: all 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            border-radius: 3px;
        }
        
        .strength-bar.weak { 
            width: 33%; 
            background: linear-gradient(90deg, #f56565, #fc8181);
            animation: pulse-glow 1s infinite;
        }
        .strength-bar.medium { 
            width: 66%; 
            background: linear-gradient(90deg, #ecc94b, #f6e05e);
            animation: pulse-glow 1s infinite 0.3s;
        }
        .strength-bar.strong { 
            width: 100%; 
            background: linear-gradient(90deg, #48bb78, #68d391);
            animation: pulse-glow 1s infinite 0.6s;
        }
        
        .validation-list {
            list-style: none;
            margin-top: 10px;
            font-size: 12px;
        }
        
        .validation-list li {
            margin-bottom: 5px;
            color: var(--gray);
            display: flex;
            align-items: center;
            gap: 5px;
            transition: all 0.3s ease;
            animation: slideInLeft 0.3s ease;
            animation-fill-mode: both;
        }

        .validation-list li:nth-child(1) { animation-delay: 0.1s; }
        .validation-list li:nth-child(2) { animation-delay: 0.2s; }
        .validation-list li:nth-child(3) { animation-delay: 0.3s; }
        .validation-list li:nth-child(4) { animation-delay: 0.4s; }

        .validation-list li i {
            font-size: 12px;
            transition: all 0.3s ease;
        }

        .validation-list li.valid i {
            animation: bounce 0.5s ease;
        }
        
        .validation-list li.valid {
            color: var(--success);
        }
        
        .validation-list li i {
            font-size: 12px;
        }
        
        /* ============================================
           TOMBOL DAFTAR
        ============================================ */
        .btn-register {
            width: 100%;
            padding: 16px;
            background: var(--gradient-1);
            color: white;
            border: none;
            border-radius: 15px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 20px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
            background-size: 200% 200%;
            animation: pulse-glow 2s infinite, heartbeat 2s infinite;
        }
        
        .btn-register:before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.4), transparent);
            transition: left 0.5s;
        }
        
        .btn-register:hover:before {
            left: 100%;
        }
        
        .btn-register:hover {
            transform: translateY(-5px) scale(1.05);
            background-position: 100% 100%;
            box-shadow: var(--shadow-lg);
        }

        .btn-register i {
            margin-right: 8px;
            transition: all 0.3s ease;
        }

        .btn-register:hover i {
            transform: translateX(5px) rotate(10deg) scale(1.2);
        }
        
        .btn-register:active {
            transform: translateY(2px) scale(0.98);
        }
        
        .btn-register:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }
        
        /* ============================================
           LINK LOGIN
        ============================================ */
        .login-link {
            text-align: center;
            margin-top: 25px;
            color: var(--gray);
            font-size: 14px;
            animation: slideInUp 0.5s ease 0.8s both;
        }
        
        .login-link a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            position: relative;
        }

        .login-link a::before {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--gradient-1);
            transition: width 0.3s ease;
        }

        .login-link a:hover::before {
            width: 100%;
        }

        .login-link a:hover {
            transform: translateX(5px);
            color: var(--secondary);
        }
        
        /* ============================================
           TERMS & CONDITIONS
        ============================================ */
        .terms {
            margin-top: 20px;
            font-size: 12px;
            color: var(--gray);
            text-align: center;
            animation: slideInLeft 0.5s ease 0.9s both;
        }

        .terms input[type="checkbox"] {
            transition: all 0.3s ease;
            transform: scale(1);
        }

        .terms input[type="checkbox"]:checked {
            transform: scale(1.2);
            animation: bounce 0.5s ease;
        }
        
        .terms a {
            color: var(--primary);
            text-decoration: none;
            position: relative;
            transition: all 0.3s ease;
        }

        .terms a::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 0;
            height: 1px;
            background: var(--primary);
            transition: width 0.3s ease;
        }

        .terms a:hover::after {
            width: 100%;
        }
        
        .terms a:hover {
            text-decoration: underline;
        }
        
        /* ============================================
           LOADING SPINNER
        ============================================ */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: white;
            animation: rotate-slow 1s linear infinite, pulse-glow 1s infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        /* ============================================
           RESPONSIVE
        ============================================ */
        @media (max-width: 576px) {
            .register-card {
                padding: 30px 20px;
            }
            
            .back-home {
                top: 15px;
                left: 15px;
            }
            
            .back-home a {
                padding: 8px 15px;
                font-size: 14px;
            }
            
            .quick-stats {
                flex-direction: column;
                gap: 10px;
            }
        }
        
        /* ============================================
           DARK MODE SUPPORT
        ============================================ */
        @media (prefers-color-scheme: dark) {
            .register-card {
                background: rgba(26, 32, 44, 0.95);
            }
            
            .register-header h1 {
                color: #f7fafc;
            }
            
            .register-header p {
                color: #cbd5e0;
            }
            
            .form-group label {
                color: #cbd5e0;
            }
            
            .input-group input {
                background: #2d3748;
                border-color: #4a5568;
                color: #f7fafc;
            }
            
            .quick-stats {
                background: rgba(102, 126, 234, 0.2);
            }
            
            .stat-item .label {
                color: #cbd5e0;
            }
            
            .login-link {
                color: #cbd5e0;
            }
        }
    </style>
</head>
<body>
    <!-- ============================================
         ANIMASI BACKGROUND
    ============================================ -->
    <ul class="bg-bubbles">
        <li></li><li></li><li></li><li></li><li></li>
        <li></li><li></li><li></li><li></li><li></li>
    </ul>

    <!-- Floating Shapes -->
    <div class="floating-shapes">
        <div class="shape shape-1"></div>
        <div class="shape shape-2"></div>
        <div class="shape shape-3"></div>
        <div class="shape shape-4"></div>
        <div class="shape shape-5"></div>
    </div>
    
    <!-- ============================================
         TOMBOL KEMBALI
    ============================================ -->
    <div class="back-home">
        <a href="index.php">
            <i class="fas fa-arrow-left"></i> Kembali ke Beranda
        </a>
    </div>
    
    <!-- ============================================
         KONTAINER REGISTRASI
    ============================================ -->
    <div class="register-container">
        <div class="register-card">
            
            <!-- ============================================
                 HEADER
            ============================================ -->
            <div class="register-header">
                <div class="logo">
                    <i class="fas fa-chart-pie"></i>
                </div>
                <h1 id="typingTitle">Daftar Akun Baru</h1>
                <p>Bergabung dan kelola keuanganmu dengan mudah</p>
            </div>
            
            <!-- ============================================
                 STATISTIK CEPAT
            ============================================ -->
            <div class="quick-stats">
                <div class="stat-item">
                    <div class="value"><?= number_format($total_users) ?>+</div>
                    <div class="label">Pengguna Aktif</div>
                </div>
                <div class="stat-item">
                    <div class="value">Gratis</div>
                    <div class="label">Selamanya</div>
                </div>
                <div class="stat-item">
                    <div class="value">24/7</div>
                    <div class="label">Dukungan</div>
                </div>
            </div>
            
            <!-- ============================================
                 PESAN ERROR/SUCCESS
            ============================================ -->
            <?php if($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= $error ?>
                </div>
            <?php endif; ?>
            
            <?php if($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?= $success ?>
                </div>
            <?php endif; ?>
            
            <!-- ============================================
                 FORM REGISTRASI
            ============================================ -->
            <form method="POST" id="registerForm">
                <!-- Username -->
                <div class="form-group">
                    <label><i class="fas fa-user"></i> Username</label>
                    <div class="input-group">
                        <i class="fas fa-user"></i>
                        <input type="text" name="username" id="username" 
                               value="<?= $form_data['username'] ?>" 
                               placeholder="Contoh: johndoe" 
                               required minlength="3"
                               pattern="[a-zA-Z0-9_]+"
                               title="Hanya huruf, angka, dan underscore">
                    </div>
                    <small class="password-hint">
                        <i class="fas fa-info-circle"></i> 
                        Minimal 3 karakter, hanya huruf, angka, dan underscore
                    </small>
                </div>
                
                <!-- Nama Lengkap -->
                <div class="form-group">
                    <label><i class="fas fa-id-card"></i> Nama Lengkap</label>
                    <div class="input-group">
                        <i class="fas fa-id-card"></i>
                        <input type="text" name="nama_lengkap" id="nama_lengkap" 
                               value="<?= $form_data['nama_lengkap'] ?>" 
                               placeholder="Contoh: John Doe" 
                               required>
                    </div>
                </div>
                
                <!-- Email -->
                <div class="form-group">
                    <label><i class="fas fa-envelope"></i> Email</label>
                    <div class="input-group">
                        <i class="fas fa-envelope"></i>
                        <input type="email" name="email" id="email" 
                               value="<?= $form_data['email'] ?>" 
                               placeholder="contoh@email.com" 
                               required>
                    </div>
                </div>
                
                <!-- No. HP -->
                <div class="form-group">
                    <label><i class="fas fa-phone"></i> No. HP</label>
                    <div class="input-group">
                        <i class="fas fa-phone"></i>
                        <input type="tel" name="no_hp" id="no_hp" 
                               value="<?= $form_data['no_hp'] ?>" 
                               placeholder="081234567890" 
                               required
                               pattern="[0-9]{10,13}"
                               title="10-13 digit angka">
                    </div>
                    <small class="password-hint">
                        <i class="fas fa-info-circle"></i> 
                        10-13 digit angka
                    </small>
                </div>
                
                <!-- Password -->
                <div class="form-group">
                    <label><i class="fas fa-lock"></i> Password</label>
                    <div class="input-group">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="password" id="password" 
                               placeholder="Minimal 6 karakter" 
                               required minlength="6">
                    </div>
                    
                    <!-- Password Strength Bar -->
                    <div class="password-strength">
                        <div class="strength-bar" id="strengthBar"></div>
                    </div>
                    
                    <!-- Password Validation List -->
                    <ul class="validation-list" id="passwordValidation">
                        <li id="length">
                            <i class="far fa-circle"></i> Minimal 6 karakter
                        </li>
                        <li id="uppercase">
                            <i class="far fa-circle"></i> Huruf besar (A-Z)
                        </li>
                        <li id="lowercase">
                            <i class="far fa-circle"></i> Huruf kecil (a-z)
                        </li>
                        <li id="number">
                            <i class="far fa-circle"></i> Angka (0-9)
                        </li>
                    </ul>
                </div>
                
                <!-- Konfirmasi Password -->
                <div class="form-group">
                    <label><i class="fas fa-lock"></i> Konfirmasi Password</label>
                    <div class="input-group">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="password2" id="password2" 
                               placeholder="Ulangi password" 
                               required minlength="6">
                    </div>
                    <small class="password-hint" id="matchMessage"></small>
                </div>
                
                <!-- Terms and Conditions -->
                <div class="terms">
                    <input type="checkbox" id="terms" required>
                    <label for="terms">
                        Saya menyetujui <a href="#">Syarat & Ketentuan</a> dan 
                        <a href="#">Kebijakan Privasi</a>
                    </label>
                </div>
                
                <!-- Tombol Daftar -->
                <button type="submit" name="register" class="btn-register" id="registerBtn">
                    <i class="fas fa-user-plus"></i> Daftar Sekarang
                </button>
            </form>
            
            <!-- ============================================
                 LINK LOGIN
            ============================================ -->
            <div class="login-link">
                Sudah punya akun? <a href="login.php">Login di sini</a>
            </div>
        </div>
    </div>
    
    <!-- ============================================
         JAVASCRIPT
    ============================================ -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js"></script>
    
    <script>
        // ============================================
        // DOM ELEMENTS
        // ============================================
        const password = document.getElementById('password');
        const password2 = document.getElementById('password2');
        const strengthBar = document.getElementById('strengthBar');
        const registerBtn = document.getElementById('registerBtn');
        const terms = document.getElementById('terms');
        
        // Validation elements
        const lengthValid = document.getElementById('length');
        const uppercaseValid = document.getElementById('uppercase');
        const lowercaseValid = document.getElementById('lowercase');
        const numberValid = document.getElementById('number');
        const matchMessage = document.getElementById('matchMessage');
        
        // ============================================
        // EFEK CONFETTI SAAT REGISTRASI BERHASIL
        // ============================================
        function createConfetti() {
            if (!document.querySelector('.alert-success')) return;
            
            for (let i = 0; i < 50; i++) {
                const confetti = document.createElement('div');
                confetti.classList.add('confetti');
                confetti.style.left = Math.random() * 100 + '%';
                confetti.style.background = `linear-gradient(135deg, 
                    hsl(${Math.random() * 360}, 70%, 60%), 
                    hsl(${Math.random() * 360}, 70%, 60%))`;
                confetti.style.width = Math.random() * 10 + 5 + 'px';
                confetti.style.height = confetti.style.width;
                confetti.style.animation = `confetti ${Math.random() * 3 + 2}s ease-out forwards`;
                confetti.style.animationDelay = Math.random() * 2 + 's';
                document.body.appendChild(confetti);
                
                setTimeout(() => {
                    confetti.remove();
                }, 5000);
            }
        }
        
        // Panggil confetti jika ada success alert
        if (document.querySelector('.alert-success')) {
            createConfetti();
        }

        // ============================================
        // EFEK TYPING UNTUK JUDUL
        // ============================================
        const title = document.getElementById('typingTitle');
        if (title && !title.classList.contains('typing-done')) {
            const originalText = title.textContent;
            title.textContent = '';
            title.style.borderRight = '2px solid var(--primary)';
            title.style.display = 'inline-block';
            title.style.animation = 'typing 2s steps(20, end), blink-caret 0.75s step-end infinite';
            
            let i = 0;
            const typing = setInterval(() => {
                if (i < originalText.length) {
                    title.textContent += originalText.charAt(i);
                    i++;
                } else {
                    clearInterval(typing);
                    title.style.animation = 'none';
                    title.style.borderRight = 'none';
                    title.classList.add('typing-done');
                }
            }, 100);
        }

        // ============================================
        // EFEK PARTICLE UNTUK BACKGROUND
        // ============================================
        function createParticles() {
            const container = document.querySelector('body');
            for (let i = 0; i < 30; i++) {
                const particle = document.createElement('div');
                particle.style.position = 'absolute';
                particle.style.width = Math.random() * 8 + 2 + 'px';
                particle.style.height = particle.style.width;
                particle.style.background = `rgba(255, 255, 255, ${Math.random() * 0.3})`;
                particle.style.borderRadius = '50%';
                particle.style.left = Math.random() * 100 + '%';
                particle.style.animation = `float-slow ${Math.random() * 10 + 10}s linear infinite`;
                particle.style.animationDelay = Math.random() * 5 + 's';
                particle.style.pointerEvents = 'none';
                particle.style.zIndex = '1';
                container.appendChild(particle);
            }
        }
        createParticles();

        // ============================================
        // EFEK RIPPLE UNTUK TOMBOL
        // ============================================
        function createRipple(e) {
            const button = e.currentTarget;
            const ripple = document.createElement('span');
            const diameter = Math.max(button.clientWidth, button.clientHeight);
            const radius = diameter / 2;
            
            ripple.style.width = ripple.style.height = diameter + 'px';
            ripple.style.left = e.clientX - button.getBoundingClientRect().left - radius + 'px';
            ripple.style.top = e.clientY - button.getBoundingClientRect().top - radius + 'px';
            ripple.style.position = 'absolute';
            ripple.style.background = 'rgba(255, 255, 255, 0.5)';
            ripple.style.borderRadius = '50%';
            ripple.style.transform = 'scale(0)';
            ripple.style.animation = 'ripple 0.6s ease-out';
            ripple.style.pointerEvents = 'none';
            
            button.style.position = 'relative';
            button.style.overflow = 'hidden';
            button.appendChild(ripple);
            
            setTimeout(() => {
                ripple.remove();
            }, 600);
        }

        // Tambahkan event listener ke tombol
        document.querySelectorAll('.btn-register, .back-home a').forEach(btn => {
            btn.addEventListener('click', createRipple);
        });

        // ============================================
        // EFEK PARALLAX UNTUK BACKGROUND
        // ============================================
        document.addEventListener('mousemove', (e) => {
            const shapes = document.querySelectorAll('.shape');
            const mouseX = e.clientX / window.innerWidth;
            const mouseY = e.clientY / window.innerHeight;
            
            shapes.forEach((shape, index) => {
                const speed = (index + 1) * 20;
                const x = (mouseX * speed) - (speed / 2);
                const y = (mouseY * speed) - (speed / 2);
                shape.style.transform = `translate(${x}px, ${y}px)`;
            });
        });

        // ============================================
        // EFEK PROGRESS BAR DI ATAS
        // ============================================
        const progressBar = document.createElement('div');
        progressBar.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            width: 0%;
            height: 3px;
            background: linear-gradient(90deg, #667eea, #764ba2, #667eea);
            z-index: 9999;
            transition: width 0.3s ease;
        `;
        document.body.appendChild(progressBar);

        window.addEventListener('scroll', () => {
            const winScroll = document.body.scrollTop || document.documentElement.scrollTop;
            const height = document.documentElement.scrollHeight - document.documentElement.clientHeight;
            const scrolled = (winScroll / height) * 100;
            progressBar.style.width = scrolled + '%';
        });

        // ============================================
        // EFEK FLOATING UNTUK LABEL
        // ============================================
        document.querySelectorAll('.input-group input').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.style.transform = 'scale(1.02)';
                this.parentElement.style.boxShadow = 'var(--shadow-primary)';
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.style.transform = 'scale(1)';
                this.parentElement.style.boxShadow = 'none';
            });
        });

        // ============================================
        // EFEK NOTIFIKASI UNTUK VALIDASI
        // ============================================
        function showNotification(message, type = 'success') {
            const notif = document.createElement('div');
            notif.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                background: ${type === 'success' ? 'linear-gradient(135deg, #48bb78, #38a169)' : 'linear-gradient(135deg, #f56565, #c53030)'};
                color: white;
                padding: 15px 25px;
                border-radius: 10px;
                animation: slideInRight 0.3s ease, pulse-glow 1s infinite;
                z-index: 10000;
                box-shadow: 0 5px 20px rgba(0,0,0,0.2);
                font-weight: 500;
            `;
            notif.innerHTML = `<i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'}"></i> ${message}`;
            document.body.appendChild(notif);
            
            setTimeout(() => {
                notif.style.animation = 'slideOutRight 0.3s ease';
                setTimeout(() => notif.remove(), 300);
            }, 3000);
        }

        // ============================================
        // REAL-TIME PASSWORD VALIDATION
        // ============================================
        password.addEventListener('input', function() {
            const val = this.value;
            
            // Check length
            if(val.length >= 6) {
                lengthValid.innerHTML = '<i class="fas fa-check-circle" style="color:#48bb78"></i> Minimal 6 karakter';
                lengthValid.classList.add('valid');
            } else {
                lengthValid.innerHTML = '<i class="far fa-circle"></i> Minimal 6 karakter';
                lengthValid.classList.remove('valid');
            }
            
            // Check uppercase
            if(/[A-Z]/.test(val)) {
                uppercaseValid.innerHTML = '<i class="fas fa-check-circle" style="color:#48bb78"></i> Huruf besar (A-Z)';
                uppercaseValid.classList.add('valid');
            } else {
                uppercaseValid.innerHTML = '<i class="far fa-circle"></i> Huruf besar (A-Z)';
                uppercaseValid.classList.remove('valid');
            }
            
            // Check lowercase
            if(/[a-z]/.test(val)) {
                lowercaseValid.innerHTML = '<i class="fas fa-check-circle" style="color:#48bb78"></i> Huruf kecil (a-z)';
                lowercaseValid.classList.add('valid');
            } else {
                lowercaseValid.innerHTML = '<i class="far fa-circle"></i> Huruf kecil (a-z)';
                lowercaseValid.classList.remove('valid');
            }
            
            // Check number
            if(/[0-9]/.test(val)) {
                numberValid.innerHTML = '<i class="fas fa-check-circle" style="color:#48bb78"></i> Angka (0-9)';
                numberValid.classList.add('valid');
            } else {
                numberValid.innerHTML = '<i class="far fa-circle"></i> Angka (0-9)';
                numberValid.classList.remove('valid');
            }
            
            // Calculate strength
            let strength = 0;
            if(val.length >= 6) strength++;
            if(/[A-Z]/.test(val)) strength++;
            if(/[a-z]/.test(val)) strength++;
            if(/[0-9]/.test(val)) strength++;
            
            // Update strength bar
            strengthBar.className = 'strength-bar';
            if(strength <= 1) {
                strengthBar.classList.add('weak');
            } else if(strength <= 3) {
                strengthBar.classList.add('medium');
            } else {
                strengthBar.classList.add('strong');
            }
            
            // Check password match
            checkPasswordMatch();

            // Efek khusus untuk password kuat
            if (val.length >= 6 && /[A-Z]/.test(val) && /[a-z]/.test(val) && /[0-9]/.test(val)) {
                this.style.animation = 'pulse-glow 0.5s';
                setTimeout(() => {
                    this.style.animation = '';
                }, 500);
            }
        });
        
        // ============================================
        // PASSWORD MATCH CHECK
        // ============================================
        function checkPasswordMatch() {
            if(password2.value.length > 0) {
                if(password.value === password2.value) {
                    password2.style.borderColor = '#48bb78';
                    matchMessage.innerHTML = '<i class="fas fa-check-circle" style="color:#48bb78"></i> Password cocok';
                    matchMessage.style.color = '#48bb78';
                } else {
                    password2.style.borderColor = '#f56565';
                    matchMessage.innerHTML = '<i class="fas fa-exclamation-circle" style="color:#f56565"></i> Password tidak cocok';
                    matchMessage.style.color = '#f56565';
                }
            } else {
                password2.style.borderColor = '#e0e0e0';
                matchMessage.innerHTML = '';
            }
        }
        
        password2.addEventListener('input', checkPasswordMatch);
        
        // ============================================
        // USERNAME VALIDATION
        // ============================================
        document.getElementById('username').addEventListener('input', function() {
            const username = this.value;
            const pattern = /^[a-zA-Z0-9_]+$/;
            
            if(username.length > 0) {
                if(username.length < 3) {
                    this.style.borderColor = '#f56565';
                } else if(!pattern.test(username)) {
                    this.style.borderColor = '#f56565';
                } else {
                    this.style.borderColor = '#48bb78';
                }
            } else {
                this.style.borderColor = '#e0e0e0';
            }
        });
        
        // ============================================
        // EMAIL VALIDATION
        // ============================================
        document.getElementById('email').addEventListener('input', function() {
            const email = this.value;
            const pattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            
            if(email.length > 0) {
                if(pattern.test(email)) {
                    this.style.borderColor = '#48bb78';
                } else {
                    this.style.borderColor = '#f56565';
                }
            } else {
                this.style.borderColor = '#e0e0e0';
            }
        });
        
        // ============================================
        // PHONE NUMBER VALIDATION
        // ============================================
        document.getElementById('no_hp').addEventListener('input', function() {
            const phone = this.value;
            const pattern = /^[0-9]{10,13}$/;
            
            if(phone.length > 0) {
                if(pattern.test(phone)) {
                    this.style.borderColor = '#48bb78';
                } else {
                    this.style.borderColor = '#f56565';
                }
            } else {
                this.style.borderColor = '#e0e0e0';
            }
        });
        
        // ============================================
        // FORM SUBMIT VALIDATION
        // ============================================
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const username = document.getElementById('username').value;
            const password = document.getElementById('password').value;
            const password2 = document.getElementById('password2').value;
            const email = document.getElementById('email').value;
            const phone = document.getElementById('no_hp').value;
            
            // Username validation
            if(username.length < 3) {
                e.preventDefault();
                alert('Username minimal 3 karakter!');
                return;
            }
            
            // Password validation
            if(password.length < 6) {
                e.preventDefault();
                alert('Password minimal 6 karakter!');
                return;
            }
            
            // Password match
            if(password !== password2) {
                e.preventDefault();
                alert('Password dan konfirmasi password tidak cocok!');
                document.getElementById('password2').focus();
                return;
            }
            
            // Email validation
            const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if(!emailPattern.test(email)) {
                e.preventDefault();
                alert('Format email tidak valid!');
                return;
            }
            
            // Phone validation
            const phonePattern = /^[0-9]{10,13}$/;
            if(!phonePattern.test(phone)) {
                e.preventDefault();
                alert('Nomor HP harus 10-13 digit angka!');
                return;
            }
            
            // Terms checkbox
            if(!terms.checked) {
                e.preventDefault();
                alert('Anda harus menyetujui Syarat & Ketentuan!');
                return;
            }
            
            // Loading effect
            const btn = document.getElementById('registerBtn');
            btn.innerHTML = '<span class="loading"></span> Memproses...';
            btn.disabled = true;
        });
        
        // ============================================
        // AUTO-HIDE ALERT
        // ============================================
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                alert.style.transition = 'all 0.5s ease';
                alert.style.opacity = '0';
                alert.style.transform = 'translateX(100px)';
                setTimeout(() => {
                    if(alert.parentNode) {
                        alert.remove();
                    }
                }, 500);
            });
        }, 5000);
        
        // ============================================
        // PREVENT FORM RESUBMIT ON REFRESH
        // ============================================
        if(window.history.replaceState) {
            window.history.replaceState(null, null, window.location.href);
        }
    </script>
</body>
</html>