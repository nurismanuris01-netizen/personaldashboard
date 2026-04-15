<?php
session_start();
require_once 'koneksi.php';


if($_SESSION['level'] != 'admin') {
    header("Location: user.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';


// ============================================
// AMBIL DATA ADMIN YANG LOGIN
// ============================================
$result_admin = mysqli_query($koneksi, "SELECT * FROM pengguna WHERE id='$user_id'");
$admin = mysqli_fetch_assoc($result_admin);

// ============================================
// FUNGSI RUPIAH
// ============================================
function rupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

// ============================================
// HANDLE ACTIONS
// ============================================

// HANDLE TAMBAH USER
if(isset($_POST['tambah_user'])) {
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $nama_lengkap = mysqli_real_escape_string($koneksi, $_POST['nama_lengkap']);
    $password = md5($_POST['password']);
    $email = mysqli_real_escape_string($koneksi, $_POST['email']);
    $no_hp = mysqli_real_escape_string($koneksi, $_POST['no_hp']);
    $level = $_POST['level'];
    $status = $_POST['status'];
    
    $cek = mysqli_query($koneksi, "SELECT * FROM pengguna WHERE username='$username' OR email='$email'");
    
    if(mysqli_num_rows($cek) == 0) {
        $query = "INSERT INTO pengguna (username, nama_lengkap, password, email, no_hp, level, status, created_at) 
                  VALUES ('$username', '$nama_lengkap', '$password', '$email', '$no_hp', '$level', '$status', NOW())";
        if(mysqli_query($koneksi, $query)) {
            $_SESSION['success'] = "User berhasil ditambahkan!";
        } else {
            $_SESSION['error'] = "Gagal menambah user: " . mysqli_error($koneksi);
        }
    } else {
        $_SESSION['error'] = "Username atau email sudah terdaftar!";
    }
    header("Location: admin.php?page=users");
    exit;
}

// HANDLE EDIT USER
if(isset($_POST['edit_user'])) {
    $id = $_POST['id_user'];
    $nama_lengkap = mysqli_real_escape_string($koneksi, $_POST['nama_lengkap']);
    $email = mysqli_real_escape_string($koneksi, $_POST['email']);
    $no_hp = mysqli_real_escape_string($koneksi, $_POST['no_hp']);
    $level = $_POST['level'];
    $status = $_POST['status'];
    
    $query = "UPDATE pengguna SET nama_lengkap='$nama_lengkap', email='$email', no_hp='$no_hp', level='$level', status='$status' WHERE id='$id'";
    if(mysqli_query($koneksi, $query)) {
        $_SESSION['success'] = "User berhasil diupdate!";
    } else {
        $_SESSION['error'] = "Gagal update user: " . mysqli_error($koneksi);
    }
    header("Location: admin.php?page=users");
    exit;
}

// HANDLE RESET PASSWORD
if(isset($_GET['reset_password'])) {
    $id = $_GET['reset_password'];
    $query = "UPDATE pengguna SET password=MD5('user123') WHERE id='$id'";
    if(mysqli_query($koneksi, $query)) {
        $_SESSION['success'] = "Password berhasil direset menjadi 'user123'!";
    } else {
        $_SESSION['error'] = "Gagal reset password: " . mysqli_error($koneksi);
    }
    header("Location: admin.php?page=users");
    exit;
}

// HANDLE HAPUS USER
if(isset($_GET['hapus_user'])) {
    $id = $_GET['hapus_user'];
    
    $cek_tabungan = mysqli_query($koneksi, "SELECT * FROM tabungan WHERE id_user='$id'");
    $cek_tugas = mysqli_query($koneksi, "SELECT * FROM tugas WHERE id_user='$id'");
    
    if(mysqli_num_rows($cek_tabungan) > 0 || mysqli_num_rows($cek_tugas) > 0) {
        mysqli_query($koneksi, "DELETE FROM tabungan WHERE id_user='$id'");
        mysqli_query($koneksi, "DELETE FROM tugas WHERE id_user='$id'");
    }
    
    $query = "DELETE FROM pengguna WHERE id='$id'";
    if(mysqli_query($koneksi, $query)) {
        $_SESSION['success'] = "User berhasil dihapus!";
    } else {
        $_SESSION['error'] = "Gagal hapus user: " . mysqli_error($koneksi);
    }
    header("Location: admin.php?page=users");
    exit;
}

// HANDLE UPDATE 
if(isset($_POST['update_profile'])) {
    $nama_lengkap = mysqli_real_escape_string($koneksi, $_POST['nama_lengkap']);
    $email = mysqli_real_escape_string($koneksi, $_POST['email']);
    $no_hp = mysqli_real_escape_string($koneksi, $_POST['no_hp']);
    
    $query = "UPDATE pengguna SET nama_lengkap='$nama_lengkap', email='$email', no_hp='$no_hp' WHERE id='$user_id'";
    if(mysqli_query($koneksi, $query)) {
        $_SESSION['nama_lengkap'] = $nama_lengkap;
        $_SESSION['success'] = "Profile berhasil diupdate!";
    } else {
        $_SESSION['error'] = "Gagal update profile: " . mysqli_error($koneksi);
    }
    header("Location: admin.php?page=profile");
    exit;
}

// HANDLE GANTI PASSWORD ADMIN
if(isset($_POST['ganti_password'])) {
    $password_lama = md5($_POST['password_lama']);
    $password_baru = md5($_POST['password_baru']);
    
    $cek = mysqli_query($koneksi, "SELECT * FROM pengguna WHERE id='$user_id' AND password='$password_lama'");
    
    if(mysqli_num_rows($cek) == 0) {
        $_SESSION['error'] = "Password lama salah!";
    } elseif($_POST['password_baru'] != $_POST['konfirmasi_password']) {
        $_SESSION['error'] = "Password baru tidak cocok!";
    } else {
        $query = "UPDATE pengguna SET password='$password_baru' WHERE id='$user_id'";
        if(mysqli_query($koneksi, $query)) {
            $_SESSION['success'] = "Password berhasil diganti!";
        } else {
            $_SESSION['error'] = "Gagal ganti password: " . mysqli_error($koneksi);
        }
    }
    header("Location: admin.php?page=profile");
    exit;
}

// ============================================
// AMBIL DATA
// ============================================

// Statistik Utama
$result_total_user = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM pengguna WHERE level='user'");
$total_user = $result_total_user ? mysqli_fetch_assoc($result_total_user)['total'] : 0;

$result_total_admin = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM pengguna WHERE level='admin'");
$total_admin = $result_total_admin ? mysqli_fetch_assoc($result_total_admin)['total'] : 0;

$result_total_tabungan = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM tabungan");
$total_tabungan = $result_total_tabungan ? mysqli_fetch_assoc($result_total_tabungan)['total'] : 0;

$result_total_tugas = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM tugas");
$total_tugas = $result_total_tugas ? mysqli_fetch_assoc($result_total_tugas)['total'] : 0;

$result_total_nominal = mysqli_query($koneksi, "SELECT SUM(saldo) as total FROM tabungan");
$total_nominal = $result_total_nominal ? mysqli_fetch_assoc($result_total_nominal)['total'] : 0;

$result_total_target = mysqli_query($koneksi, "SELECT SUM(target_nominal) as total FROM tabungan");
$total_target = $result_total_target ? mysqli_fetch_assoc($result_total_target)['total'] : 0;

// Statistik Tugas
$result_tugas_selesai = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM tugas WHERE status='selesai'");
$tugas_selesai = $result_tugas_selesai ? mysqli_fetch_assoc($result_tugas_selesai)['total'] : 0;

$result_tugas_belum = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM tugas WHERE status='belum'");
$tugas_belum = $result_tugas_belum ? mysqli_fetch_assoc($result_tugas_belum)['total'] : 0;

// Data Users
$users = mysqli_query($koneksi, "SELECT * FROM pengguna WHERE level='user' ORDER BY created_at DESC");

// Data Tabungan
$tabungan = mysqli_query($koneksi, "SELECT t.*, p.username, p.nama_lengkap FROM tabungan t JOIN pengguna p ON t.id_user = p.id ORDER BY t.tanggal_dibuat DESC");

// Data Tugas
$tugas = mysqli_query($koneksi, "SELECT * FROM tugas ORDER BY deadline DESC");

// Data untuk Laporan
$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');

$laporan_tabungan = mysqli_query($koneksi, "SELECT t.*, p.username FROM tabungan t JOIN pengguna p ON t.id_user = p.id WHERE MONTH(t.tanggal_dibuat)='$bulan' AND YEAR(t.tanggal_dibuat)='$tahun'");
$laporan_tugas = mysqli_query($koneksi, "SELECT * FROM tugas WHERE MONTH(tgl_dibuat)='$bulan' AND YEAR(tgl_dibuat)='$tahun'");

// Session Messages
$success = isset($_SESSION['success']) ? $_SESSION['success'] : '';
$error = isset($_SESSION['error']) ? $_SESSION['error'] : '';
unset($_SESSION['success'], $_SESSION['error']);

$nama_bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];


?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?= htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Admin') ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        :root {
            --primary: #4361ee;
            --primary-dark: #3a56d4;
            --secondary: #7209b7;
            --success: #06d6a0;
            --danger: #ef476f;
            --warning: #ffd166;
            --dark: #073b4c;
            --light: #f8f9fa;
            --gray: #6c757d;
            --text: #212529;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            min-height: 100vh;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .navbar {
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 15px 0;
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        
        .navbar .container {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            font-size: 24px;
            font-weight: bold;
            color: var(--primary);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .logo i {
            font-size: 28px;
        }
        
        .nav-menu {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }
        
        .nav-menu a {
            text-decoration: none;
            color: var(--text);
            padding: 8px 15px;
            border-radius: 8px;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 14px;
        }
        
        .nav-menu a i {
            font-size: 16px;
        }
        
        .nav-menu a:hover {
            background: var(--light);
            color: var(--primary);
        }
        
        .nav-menu a.active {
            background: var(--primary);
            color: white;
        }
        
        .user-profile {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .user-name {
            font-weight: 600;
            color: var(--dark);
        }
        
        .user-name i {
            color: var(--primary);
            margin-right: 5px;
        }
        
        .logout-btn {
            background: var(--danger);
            color: white;
            padding: 8px 15px;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .logout-btn:hover {
            background: #c53030;
            transform: translateY(-2px);
        }
        
        .content-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin: 30px 0;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            animation: fadeIn 0.5s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .page-header h1 {
            font-size: 28px;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .page-header h1 i {
            color: var(--primary);
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
            font-size: 14px;
            font-weight: 500;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(67,97,238,0.3);
        }
        
        .btn-success {
            background: var(--success);
            color: white;
        }
        
        .btn-success:hover {
            background: #05b586;
            transform: translateY(-2px);
        }
        
        .btn-danger {
            background: var(--danger);
            color: white;
        }
        
        .btn-danger:hover {
            background: #d63e38;
            transform: translateY(-2px);
        }
        
        .btn-warning {
            background: var(--warning);
            color: #744210;
        }
        
        .btn-warning:hover {
            background: #e6b85c;
            transform: translateY(-2px);
        }
        
        .btn-sm {
            padding: 5px 10px;
            font-size: 12px;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideIn 0.3s ease;
        }
        
        @keyframes slideIn {
            from { transform: translateX(-20px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #155724;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #721c24;
        }
        
        .alert i {
            font-size: 20px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s;
            border: 1px solid #e2e8f0;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(67,97,238,0.1);
            border-color: var(--primary);
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            background: var(--primary);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 15px;
        }
        
        .stat-icon i {
            font-size: 24px;
            color: white;
        }
        
        .stat-card h3 {
            color: var(--gray);
            font-size: 14px;
            margin-bottom: 5px;
            font-weight: 500;
        }
        
        .stat-value {
            font-size: 28px;
            font-weight: bold;
            color: var(--dark);
        }
        
        .stat-desc {
            font-size: 12px;
            color: var(--gray);
            margin-top: 5px;
        }
        
        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .table-responsive {
            overflow-x: auto;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .table th {
            background: var(--light);
            padding: 12px;
            text-align: left;
            font-weight: 600;
            color: var(--dark);
            border-bottom: 2px solid #e2e8f0;
        }
        
        .table td {
            padding: 12px;
            border-bottom: 1px solid #e2e8f0;
            color: var(--text);
        }
        
        .table tbody tr:hover {
            background: var(--light);
        }
        
        .badge {
            padding: 3px 8px;
            border-radius: 5px;
            font-size: 11px;
            font-weight: 600;
            display: inline-block;
        }
        
        .badge-success {
            background: #d4edda;
            color: #155724;
        }
        
        .badge-danger {
            background: #f8d7da;
            color: #721c24;
        }
        
        .badge-warning {
            background: #fff3cd;
            color: #856404;
        }
        
        .badge-info {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            align-items: center;
            justify-content: center;
            z-index: 2000;
            backdrop-filter: blur(5px);
        }
        
        .modal.show {
            display: flex;
            animation: modalFade 0.3s ease;
        }
        
        @keyframes modalFade {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 15px;
            max-width: 500px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
            animation: modalSlide 0.3s ease;
        }
        
        @keyframes modalSlide {
            from { transform: translateY(-50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--primary);
        }
        
        .modal-header h2 {
            color: var(--dark);
            font-size: 20px;
        }
        
        .close {
            font-size: 28px;
            cursor: pointer;
            color: var(--gray);
            transition: all 0.3s;
        }
        
        .close:hover {
            color: var(--danger);
            transform: rotate(90deg);
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            color: var(--text);
            font-weight: 500;
            font-size: 14px;
        }
        
        .form-group input, .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(67,97,238,0.1);
        }
        
        .filter-box {
            background: var(--light);
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: flex-end;
        }
        
        .filter-group {
            flex: 1;
            min-width: 150px;
        }
        
        .filter-group label {
            display: block;
            margin-bottom: 5px;
            color: var(--text);
            font-weight: 500;
            font-size: 13px;
        }
        
        .filter-group select {
            width: 100%;
            padding: 8px;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
        }
        
        .profile-container {
            max-width: 800px;
            margin: 0 auto;
            text-align: center;
        }
        
        .profile-avatar {
            width: 130px;
            height: 130px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px auto;
            color: white;
            font-size: 52px;
            font-weight: bold;
            box-shadow: 0 10px 25px rgba(67,97,238,0.4);
            border: 4px solid white;
        }
        
        .profile-header {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #f0f2f5;
            flex-wrap: wrap;
        }
        
        .profile-name {
            font-size: 26px;
            color: var(--dark);
            font-weight: 600;
        }
        
        .profile-role-badge {
            background: var(--primary);
            color: white;
            padding: 5px 15px;
            border-radius: 50px;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
            text-align: left;
        }
        
        .info-item {
            background: #f8fafc;
            padding: 18px;
            border-radius: 12px;
            border-left: 4px solid var(--primary);
            transition: all 0.3s;
        }
        
        .info-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            background: white;
        }
        
        .info-label {
            font-size: 12px;
            color: var(--primary);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .info-value {
            font-size: 18px;
            color: var(--dark);
            font-weight: 600;
        }
        
        .profile-actions {
            text-align: center;
            margin-top: 20px;
        }
        
        .profile-actions .btn {
            margin: 0 5px;
        }
        
        .progress-container {
            width: 100px;
            height: 6px;
            background: #e2e8f0;
            border-radius: 3px;
            overflow: hidden;
            display: inline-block;
            margin-right: 5px;
        }
        
        .progress-bar {
            height: 100%;
            border-radius: 3px;
        }
        
        .empty-state {
            text-align: center;
            padding: 50px 20px;
            color: var(--gray);
        }
        
        .empty-state i {
            font-size: 60px;
            margin-bottom: 15px;
            color: var(--primary);
            opacity: 0.5;
        }
        
        @media (max-width: 1024px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 768px) {
            .navbar .container {
                flex-direction: column;
                gap: 15px;
            }
            
            .nav-menu {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .grid-2, .info-grid {
                grid-template-columns: 1fr;
            }
            
            .filter-box {
                flex-direction: column;
            }
            
            .filter-group {
                width: 100%;
            }
            
            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <a href="admin.php" class="logo">
                <i class="fas fa-crown"></i> Admin Dashboard
            </a>
            
            <div class="nav-menu">
                <a href="admin.php?page=dashboard" class="<?= $page=='dashboard' ? 'active' : '' ?>">
                    <i class="fas fa-home"></i> Dashboard
                </a>
                <a href="admin.php?page=users" class="<?= $page=='users' ? 'active' : '' ?>">
                    <i class="fas fa-users"></i> Kelola User
                </a>
                <a href="admin.php?page=tabungan" class="<?= $page=='tabungan' ? 'active' : '' ?>">
                    <i class="fas fa-wallet"></i> Data Tabungan
                </a>
                <a href="admin.php?page=tugas" class="<?= $page=='tugas' ? 'active' : '' ?>">
                    <i class="fas fa-tasks"></i> Data Tugas
                </a>
                <a href="admin.php?page=laporan" class="<?= $page=='laporan' ? 'active' : '' ?>">
                    <i class="fas fa-chart-bar"></i> Laporan
                </a>
                <a href="admin.php?page=profile" class="<?= $page=='profile' ? 'active' : '' ?>">
                    <i class="fas fa-user-cog"></i> Profile
                </a>
            </div>
            
            <div class="user-profile">
                <span class="user-name">
                    <i class="fas fa-user-shield"></i> <?= htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Admin') ?>
                </span>
                <a href="logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </nav>
    
    <div class="container">
        <?php if($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?= htmlspecialchars($success) ?>
                <span style="margin-left: auto; cursor: pointer;" onclick="this.parentElement.remove()">&times;</span>
            </div>
        <?php endif; ?>
        
        <?php if($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?= htmlspecialchars($error) ?>
                <span style="margin-left: auto; cursor: pointer;" onclick="this.parentElement.remove()">&times;</span>
            </div>
        <?php endif; ?>
        
        <!-- HALAMAN DASHBOARD -->
        <?php if($page == 'dashboard'): ?>
            <div class="content-card">
                <h1>Halo, <?= htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Admin') ?>! 👋</h1>
                <p>Selamat datang di dashboard admin. Kelola semua data pengguna di sini.</p>
            </div>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-users"></i></div>
                    <h3>Total User</h3>
                    <div class="stat-value"><?= $total_user ?></div>
                    <div class="stat-desc">Admin: <?= $total_admin ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-wallet"></i></div>
                    <h3>Total Tabungan</h3>
                    <div class="stat-value"><?= $total_tabungan ?></div>
                    <div class="stat-desc">Total nominal: <?= rupiah($total_nominal) ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-tasks"></i></div>
                    <h3>Total Tugas</h3>
                    <div class="stat-value"><?= $total_tugas ?></div>
                    <div class="stat-desc">Selesai: <?= $tugas_selesai ?> | Belum: <?= $tugas_belum ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
                    <h3>Progress Tabungan</h3>
                    <?php $progress = $total_target > 0 ? round(($total_nominal/$total_target)*100) : 0; ?>
                    <div class="stat-value"><?= $progress ?>%</div>
                    <div class="stat-desc">Dari target <?= rupiah($total_target) ?></div>
                </div>
            </div>
            
            <div class="grid-2">
                <div class="content-card">
                    <h3>📋 User Terbaru</h3>
                    <div class="table-responsive">
                        <table class="table">
                            <thead><tr><th>Username</th><th>Nama</th><th>Status</th></tr></thead>
                            <tbody>
                                <?php 
                                $recent_users = mysqli_query($koneksi, "SELECT username, nama_lengkap, status FROM pengguna WHERE level='user' ORDER BY created_at DESC LIMIT 5");
                                if($recent_users && mysqli_num_rows($recent_users) > 0):
                                    while($ru = mysqli_fetch_assoc($recent_users)): 
                                ?>
                                <tr><td><b><?= htmlspecialchars($ru['username']) ?></b></td><td><?= htmlspecialchars($ru['nama_lengkap']) ?></td><td><span class="badge <?= $ru['status']=='aktif' ? 'badge-success' : 'badge-danger' ?>"><?= $ru['status'] ?></span></td></tr>
                                <?php endwhile; else: ?>
                                <tr><td colspan="3" style="text-align: center;">Belum ada user</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <div class="content-card">
                    <h3>💰 Tabungan Terbaru</h3>
                    <div class="table-responsive">
                        <table class="table">
                            <thead><tr><th>User</th><th>Tabungan</th><th>Nominal</th></tr></thead>
                            <tbody>
                                <?php 
                                $recent_tabungan = mysqli_query($koneksi, "SELECT t.nama, t.saldo, p.username FROM tabungan t JOIN pengguna p ON t.id_user = p.id ORDER BY t.tanggal_dibuat DESC LIMIT 5");
                                if($recent_tabungan && mysqli_num_rows($recent_tabungan) > 0):
                                    while($rt = mysqli_fetch_assoc($recent_tabungan)): 
                                ?>
                                <tr><td><b><?= htmlspecialchars($rt['username']) ?></b></td><td><?= htmlspecialchars($rt['nama']) ?></td><td><?= rupiah($rt['saldo']) ?></td></tr>
                                <?php endwhile; else: ?>
                                <tr><td colspan="3" style="text-align: center;">Belum ada tabungan</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
        <!-- HALAMAN KELOLA USER -->
        <?php elseif($page == 'users'): ?>
            <div class="content-card">
                <div class="page-header">
                    <h1><i class="fas fa-users"></i> Kelola User</h1>
                    <button onclick="showModal('modal-user')" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Tambah User
                    </button>
                </div>
                
                <div id="modal-user" class="modal">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h2><i class="fas fa-user-plus"></i> Tambah User Baru</h2>
                            <span class="close" onclick="hideModal('modal-user')">&times;</span>
                        </div>
                        <form method="POST">
                            <div class="form-group">
                                <label>Username</label>
                                <input type="text" name="username" placeholder="Masukkan username" required>
                            </div>
                            <div class="form-group">
                                <label>Nama Lengkap</label>
                                <input type="text" name="nama_lengkap" placeholder="Masukkan nama lengkap" required>
                            </div>
                            <div class="form-group">
                                <label>Password</label>
                                <input type="password" name="password" placeholder="Masukkan password" required>
                            </div>
                            <div class="form-group">
                                <label>Email</label>
                                <input type="email" name="email" placeholder="contoh@email.com" required>
                            </div>
                            <div class="form-group">
                                <label>No. HP</label>
                                <input type="text" name="no_hp" placeholder="081234567890" required>
                            </div>
                            <div class="form-group">
                                <label>Level</label>
                                <select name="level">
                                    <option value="user">User</option>
                                    <option value="admin">Admin</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Status</label>
                                <select name="status">
                                    <option value="aktif">Aktif</option>
                                    <option value="nonaktif">Nonaktif</option>
                                </select>
                            </div>
                            <button type="submit" name="tambah_user" class="btn btn-primary">Simpan</button>
                        </form>
                    </div>
                </div>
                
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Username</th>
                                <th>Nama Lengkap</th>
                                <th>Email</th>
                                <th>No. HP</th>
                                <th>Level</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($users && mysqli_num_rows($users) > 0): ?>
                                <?php while($u = mysqli_fetch_assoc($users)): ?>
                                <tr>
                                    <td><?= $u['id'] ?></td>
                                    <td><b><?= htmlspecialchars($u['username']) ?></b></td>
                                    <td><?= htmlspecialchars($u['nama_lengkap']) ?></td>
                                    <td><?= htmlspecialchars($u['email']) ?></td>
                                    <td><?= htmlspecialchars($u['no_hp']) ?></td>
                                    <td><span class="badge <?= $u['level']=='admin' ? 'badge-success' : 'badge-warning' ?>"><?= $u['level'] ?></span></td>
                                    <td><span class="badge <?= $u['status']=='aktif' ? 'badge-success' : 'badge-danger' ?>"><?= $u['status'] ?></span></td>
                                    <td>
                                        <a href="?reset_password=<?= $u['id'] ?>" class="btn btn-warning btn-sm" onclick="return confirm('Reset password user ini?')" title="Reset Password">
                                            <i class="fas fa-key"></i>
                                        </a>
                                        <?php if($u['level'] != 'admin'): ?>
                                        <a href="?hapus_user=<?= $u['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus user ini? Semua tabungan dan tugasnya juga akan ikut terhapus!')" title="Hapus User">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="8" style="text-align: center;">Belum ada user</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
        <!-- HALAMAN DATA TABUNGAN -->
        <?php elseif($page == 'tabungan'): ?>
            <div class="content-card">
                <h1><i class="fas fa-wallet"></i> Data Tabungan</h1>
                
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>User</th>
                                <th>Nama Tabungan</th>
                                <th>Jenis</th>
                                <th>Target</th>
                                <th>Saldo</th>
                                <th>Status</th>
                                <th>Progress</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($tabungan && mysqli_num_rows($tabungan) > 0): ?>
                                <?php while($t = mysqli_fetch_assoc($tabungan)): 
                                    $progress = $t['target_nominal'] > 0 ? round(($t['saldo'] / $t['target_nominal']) * 100) : 0;
                                ?>
                                <tr>
                                    <td><?= $t['id_tabungan'] ?></td>
                                    <td><b><?= htmlspecialchars($t['username']) ?></b></td>
                                    <td><?= htmlspecialchars($t['nama']) ?></td>
                                    <td><?= $t['jenis'] ?></td>
                                    <td><?= rupiah($t['target_nominal']) ?></td>
                                    <td><?= rupiah($t['saldo']) ?></td>
                                    <td><span class="badge <?= $t['status']=='aktif' ? 'badge-warning' : 'badge-success' ?>"><?= $t['status'] ?></span></td>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 5px;">
                                            <div class="progress-container">
                                                <div class="progress-bar" style="width: <?= $progress ?>%; background: <?= $t['warna'] ?? '#4361ee' ?>;"></div>
                                            </div>
                                            <span><?= $progress ?>%</span>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="8" style="text-align: center;">Belum ada data tabungan</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
        <!-- HALAMAN DATA TUGAS -->
        <?php elseif($page == 'tugas'): ?>
            <div class="content-card">
                <h1><i class="fas fa-tasks"></i> Data Tugas</h1>
                
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Tugas</th>
                                <th>Deadline</th>
                                <th>Status</th>
                                <th>Dibuat</th>
                                <th>Selesai</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($tugas && mysqli_num_rows($tugas) > 0): ?>
                                <?php while($t = mysqli_fetch_assoc($tugas)): ?>
                                <tr>
                                    <td><?= $t['id'] ?></td>
                                    <td><b><?= htmlspecialchars($t['tugas']) ?></b></td>
                                    <td><?= date('d/m/Y', strtotime($t['deadline'])) ?></td>
                                    <td><span class="badge <?= $t['status']=='selesai' ? 'badge-success' : 'badge-warning' ?>"><?= $t['status'] ?></span></td>
                                    <td><?= date('d/m/Y', strtotime($t['tgl_dibuat'])) ?></td>
                                    <td><?= $t['tgl_selesai'] ? date('d/m/Y', strtotime($t['tgl_selesai'])) : '-' ?></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="6" style="text-align: center;">Belum ada data tugas</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
        <!-- HALAMAN LAPORAN - DENGAN TOTAL TABUNGAN PER USER -->
        <?php elseif($page == 'laporan'): ?>
            <div class="content-card">
                <div class="page-header">
                    <h1><i class="fas fa-chart-bar"></i> Laporan</h1>
                </div>
                
                <div class="filter-box">
                    <div class="filter-group">
                        <label>Bulan</label>
                        <select id="bulan" onchange="window.location.href='?page=laporan&bulan='+this.value+'&tahun='+document.getElementById('tahun').value">
                            <?php for($i=1; $i<=12; $i++): ?>
                            <option value="<?= $i ?>" <?= $bulan==$i ? 'selected' : '' ?>><?= $nama_bulan[$i-1] ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Tahun</label>
                        <select id="tahun" onchange="window.location.href='?page=laporan&bulan='+document.getElementById('bulan').value+'&tahun='+this.value">
                            <?php for($i=date('Y'); $i>=2020; $i--): ?>
                            <option value="<?= $i ?>" <?= $tahun==$i ? 'selected' : '' ?>><?= $i ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
                
                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 30px;">
                    <div style="background: white; padding: 25px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); border-left: 4px solid var(--primary);">
                        <h3 style="color: var(--gray); font-size: 14px; margin-bottom: 10px;">Total User</h3>
                        <div style="font-size: 32px; font-weight: bold; color: var(--dark);"><?= $total_user ?></div>
                    </div>
                    
                    <div style="background: white; padding: 25px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); border-left: 4px solid var(--success);">
                        <h3 style="color: var(--gray); font-size: 14px; margin-bottom: 10px;">Tabungan Bulan Ini</h3>
                        <div style="font-size: 32px; font-weight: bold; color: var(--dark);"><?= mysqli_num_rows($laporan_tabungan) ?></div>
                    </div>
                    
                    <div style="background: white; padding: 25px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); border-left: 4px solid var(--warning);">
                        <h3 style="color: var(--gray); font-size: 14px; margin-bottom: 10px;">Tugas Bulan Ini</h3>
                        <div style="font-size: 32px; font-weight: bold; color: var(--dark);"><?= mysqli_num_rows($laporan_tugas) ?></div>
                    </div>
                </div>
                
                <h3 style="margin: 30px 0 15px;">Daftar User</h3>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Total Tabungan</th>
                                <th>Email</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $laporan_users = mysqli_query($koneksi, "SELECT * FROM pengguna WHERE level='user' ORDER BY created_at DESC");
                            
                            if($laporan_users && mysqli_num_rows($laporan_users) > 0): 
                                while($u = mysqli_fetch_assoc($laporan_users)): 
                                    $query_total_tabungan = mysqli_query($koneksi, "SELECT COUNT(*) as total, SUM(saldo) as total_saldo FROM tabungan WHERE id_user='".$u['id']."'");
                                    $data_tabungan = mysqli_fetch_assoc($query_total_tabungan);
                                    $total_tabungan_user = $data_tabungan['total'] ?? 0;
                                    $total_nominal_user = $data_tabungan['total_saldo'] ?? 0;
                            ?>
                                <tr>
                                    <td>
                                        <b><?= htmlspecialchars($u['username']) ?></b><br>
                                        <small><?= htmlspecialchars($u['nama_lengkap']) ?></small>
                                    </td>
                                    <td>
                                        <?= $total_tabungan_user ?> tabungan<br>
                                        <small><?= rupiah($total_nominal_user) ?></small>
                                    </td>
                                    <td><?= htmlspecialchars($u['email']) ?></td>
                                    <td>
                                        <span class="badge <?= $u['status']=='aktif' ? 'badge-success' : 'badge-danger' ?>">
                                            <?= $u['status'] ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php 
                                endwhile; 
                            else: 
                            ?>
                                <tr><td colspan="4" style="text-align: center;">Belum ada user</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
        <!-- HALAMAN PROFILE ADMIN -->
        <?php elseif($page == 'profile'): ?>
            <div class="content-card">
                <div class="profile-container">
                    <div class="profile-avatar">
                        <?= strtoupper(substr($admin['nama_lengkap'] ?? 'A', 0, 1)) ?>
                    </div>
                    
                    <div class="profile-header">
                        <span class="profile-name">
                            <?= htmlspecialchars($admin['nama_lengkap'] ?? 'Admin') ?>
                        </span>
                        <span class="profile-role-badge">
                            <i class="fas fa-crown"></i> ADMIN
                        </span>
                    </div>
                    
                    <div class="info-grid">
                        <div class="info-item">
                            <div class="info-label"><i class="fas fa-user"></i> USERNAME</div>
                            <div class="info-value"><?= htmlspecialchars($admin['username'] ?? '-') ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label"><i class="fas fa-id-card"></i> NAMA LENGKAP</div>
                            <div class="info-value"><?= htmlspecialchars($admin['nama_lengkap'] ?? '-') ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label"><i class="fas fa-envelope"></i> EMAIL</div>
                            <div class="info-value"><?= htmlspecialchars($admin['email'] ?? '-') ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label"><i class="fas fa-phone"></i> NO. HP</div>
                            <div class="info-value"><?= htmlspecialchars($admin['no_hp'] ?? '-') ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label"><i class="fas fa-tag"></i> LEVEL</div>
                            <div class="info-value"><span style="background: var(--primary); color: white; padding: 5px 15px; border-radius: 50px; font-size: 14px;"><i class="fas fa-crown"></i> ADMIN</span></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label"><i class="fas fa-circle"></i> STATUS</div>
                            <div class="info-value"><span style="color: var(--success);">● AKTIF</span></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label"><i class="fas fa-calendar-alt"></i> BERGABUNG</div>
                            <div class="info-value"><?= isset($admin['created_at']) ? date('d F Y', strtotime($admin['created_at'])) : '-' ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label"><i class="fas fa-clock"></i> TERAKHIR LOGIN</div>
                            <div class="info-value"><?= isset($admin['last_login']) && $admin['last_login'] ? date('d F Y H:i', strtotime($admin['last_login'])) : '-' ?></div>
                        </div>
                    </div>
                    
                    <div class="profile-actions">
                        <button onclick="showModal('modal-profile')" class="btn btn-primary">
                            <i class="fas fa-edit"></i> Edit Profile
                        </button>
                        <button onclick="showModal('modal-password')" class="btn btn-warning">
                            <i class="fas fa-key"></i> Ganti Password
                        </button>
                    </div>
                </div>
            </div>
            
            <div id="modal-profile" class="modal">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2><i class="fas fa-edit"></i> Edit Profile</h2>
                        <span class="close" onclick="hideModal('modal-profile')">&times;</span>
                    </div>
                    <form method="POST">
                        <div class="form-group">
                            <label>Nama Lengkap</label>
                            <input type="text" name="nama_lengkap" value="<?= htmlspecialchars($admin['nama_lengkap'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" value="<?= htmlspecialchars($admin['email'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label>No. HP</label>
                            <input type="text" name="no_hp" value="<?= htmlspecialchars($admin['no_hp'] ?? '') ?>" required>
                        </div>
                        <button type="submit" name="update_profile" class="btn btn-primary">Simpan Perubahan</button>
                    </form>
                </div>
            </div>
            
            <div id="modal-password" class="modal">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2><i class="fas fa-key"></i> Ganti Password</h2>
                        <span class="close" onclick="hideModal('modal-password')">&times;</span>
                    </div>
                    <form method="POST">
                        <div class="form-group">
                            <label>Password Lama</label>
                            <input type="password" name="password_lama" required>
                        </div>
                        <div class="form-group">
                            <label>Password Baru</label>
                            <input type="password" name="password_baru" required>
                        </div>
                        <div class="form-group">
                            <label>Konfirmasi Password</label>
                            <input type="password" name="konfirmasi_password" required>
                        </div>
                        <button type="submit" name="ganti_password" class="btn btn-primary">Ganti Password</button>
                    </form>
                </div>
            </div>
            
        <?php endif; ?>
    </div>
    
    <script>
        function showModal(id) {
            document.getElementById(id).classList.add('show');
            document.body.style.overflow = 'hidden';
        }
        
        function hideModal(id) {
            document.getElementById(id).classList.remove('show');
            document.body.style.overflow = 'auto';
        }
        
        window.onclick = function(event) {
            if(event.target.classList.contains('modal')) {
                event.target.classList.remove('show');
                document.body.style.overflow = 'auto';
            }
        }
        
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);
    </script>
</body>
</html>
