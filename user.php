<?php
session_start();

// Koneksi database
$koneksi = mysqli_connect('localhost', 'root', '', 'personal_dashboard');
if (!$koneksi) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

// Cek login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$id_user = $_SESSION['user_id'];
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';

// ============================================
// HANDLE ACTIONS TABUNGAN
// ============================================

// TAMBAH TABUNGAN (warna default kuning)
if(isset($_POST['tambah_tabungan'])) {
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $target_nominal = (int)$_POST['target_nominal'];
    $target_deadline = mysqli_real_escape_string($koneksi, $_POST['target_deadline']);
    $warna = '#ffd166';
    $saldo_awal = (int)$_POST['saldo_awal'];
    
    $query = "INSERT INTO tabungan (id_user, nama, target_nominal, target_deadline, warna, status, saldo) 
              VALUES ('$id_user', '$nama', '$target_nominal', '$target_deadline', '$warna', 'aktif', '$saldo_awal')";
    
    if(mysqli_query($koneksi, $query)) {
        $_SESSION['success'] = "Tabungan berhasil ditambahkan!";
    } else {
        $_SESSION['error'] = "Gagal menambah tabungan: " . mysqli_error($koneksi);
    }
    header("Location: user.php?page=tabungan");
    exit;
}

// EDIT TABUNGAN (digabung dengan setor/tarik)
if(isset($_POST['edit_tabungan'])) {
    $id_tabungan = (int)$_POST['id_tabungan'];
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $target_nominal = (int)$_POST['target_nominal'];
    $target_deadline = mysqli_real_escape_string($koneksi, $_POST['target_deadline']);
    $status = mysqli_real_escape_string($koneksi, $_POST['status']);
    
    // Data untuk transaksi (opsional)
    $jenis_transaksi = isset($_POST['jenis_transaksi']) ? mysqli_real_escape_string($koneksi, $_POST['jenis_transaksi']) : '';
    $nominal_transaksi = isset($_POST['nominal_transaksi']) ? (int)$_POST['nominal_transaksi'] : 0;
    $tanggal_transaksi = isset($_POST['tanggal_transaksi']) ? mysqli_real_escape_string($koneksi, $_POST['tanggal_transaksi']) : '';
    
    $cek = mysqli_query($koneksi, "SELECT * FROM tabungan WHERE id_tabungan='$id_tabungan' AND id_user='$id_user'");
    if(mysqli_num_rows($cek) > 0) {
        $tab = mysqli_fetch_assoc($cek);
        $current_saldo = (int)$tab['saldo'];
        $new_saldo = $current_saldo;
        $pesan_transaksi = '';
        
        // Proses transaksi jika ada
        if($jenis_transaksi != '' && $nominal_transaksi > 0) {
            if($jenis_transaksi == 'setor') {
                $new_saldo = $current_saldo + $nominal_transaksi;
                $pesan_transaksi = " + Setor Rp " . number_format($nominal_transaksi, 0, ',', '.');
            } elseif($jenis_transaksi == 'tarik') {
                if($nominal_transaksi > $current_saldo) {
                    $_SESSION['error'] = "Saldo tidak mencukupi! Saldo saat ini: Rp " . number_format($current_saldo, 0, ',', '.');
                    header("Location: user.php?page=tabungan&edit_tabungan=$id_tabungan");
                    exit;
                }
                $new_saldo = $current_saldo - $nominal_transaksi;
                $pesan_transaksi = " - Tarik Rp " . number_format($nominal_transaksi, 0, ',', '.');
            }
        }
        
        // Update warna berdasarkan progress baru
        $progress = ($target_nominal > 0) ? round(($new_saldo / $target_nominal) * 100) : 0;
        
        if($jenis_transaksi == 'tarik') {
            $warna_baru = '#ef476f'; // Merah
        } else {
            if($progress >= 90) {
                $warna_baru = '#06d6a0'; // Hijau
            } elseif($progress >= 70) {
                $warna_baru = '#4361ee'; // Biru
            } else {
                $warna_baru = '#ffd166'; // Kuning
            }
        }
        
        $query = "UPDATE tabungan SET 
                  nama='$nama', 
                  target_nominal='$target_nominal', 
                  target_deadline='$target_deadline', 
                  warna='$warna_baru',
                  saldo='$new_saldo',
                  status='$status' 
                  WHERE id_tabungan='$id_tabungan' AND id_user='$id_user'";
        
        if(mysqli_query($koneksi, $query)) {
            if($pesan_transaksi != '') {
                $_SESSION['success'] = "Tabungan berhasil diupdate! $pesan_transaksi";
            } else {
                $_SESSION['success'] = "Tabungan berhasil diupdate!";
            }
        } else {
            $_SESSION['error'] = "Gagal update tabungan: " . mysqli_error($koneksi);
        }
    } else {
        $_SESSION['error'] = "Tabungan tidak ditemukan!";
    }
    header("Location: user.php?page=tabungan");
    exit;
}

// HAPUS TABUNGAN
if(isset($_GET['hapus_tabungan'])) {
    $id_tabungan = (int)$_GET['hapus_tabungan'];
    
    $cek = mysqli_query($koneksi, "SELECT * FROM tabungan WHERE id_tabungan='$id_tabungan' AND id_user='$id_user'");
    if(mysqli_num_rows($cek) > 0) {
        $query = "DELETE FROM tabungan WHERE id_tabungan='$id_tabungan' AND id_user='$id_user'";
        
        if(mysqli_query($koneksi, $query)) {
            $_SESSION['success'] = "Tabungan berhasil dihapus!";
        } else {
            $_SESSION['error'] = "Gagal hapus tabungan: " . mysqli_error($koneksi);
        }
    } else {
        $_SESSION['error'] = "Tabungan tidak ditemukan!";
    }
    header("Location: user.php?page=tabungan");
    exit;
}

// ============================================
// HANDLE ACTIONS TUGAS
// ============================================

// TAMBAH TUGAS
if(isset($_POST['tambah_tugas'])) {
    $tugas = mysqli_real_escape_string($koneksi, $_POST['tugas']);
    $deadline = mysqli_real_escape_string($koneksi, $_POST['deadline']);
    
    $query = "INSERT INTO tugas (id_user, tugas, deadline, status) 
              VALUES ('$id_user', '$tugas', '$deadline', 'belum')";
    
    if(mysqli_query($koneksi, $query)) {
        $_SESSION['success'] = "Tugas berhasil ditambahkan!";
    } else {
        $_SESSION['error'] = "Gagal menambah tugas: " . mysqli_error($koneksi);
    }
    header("Location: user.php?page=tugas");
    exit;
}

// EDIT TUGAS
if(isset($_POST['edit_tugas'])) {
    $id_tugas = (int)$_POST['id_tugas'];
    $tugas = mysqli_real_escape_string($koneksi, $_POST['tugas']);
    $deadline = mysqli_real_escape_string($koneksi, $_POST['deadline']);
    
    $cek = mysqli_query($koneksi, "SELECT * FROM tugas WHERE id='$id_tugas' AND id_user='$id_user'");
    if(mysqli_num_rows($cek) > 0) {
        $query = "UPDATE tugas SET tugas='$tugas', deadline='$deadline' WHERE id='$id_tugas' AND id_user='$id_user'";
        
        if(mysqli_query($koneksi, $query)) {
            $_SESSION['success'] = "Tugas berhasil diupdate!";
        } else {
            $_SESSION['error'] = "Gagal update tugas: " . mysqli_error($koneksi);
        }
    } else {
        $_SESSION['error'] = "Tugas tidak ditemukan!";
    }
    header("Location: user.php?page=tugas");
    exit;
}

// TOGGLE STATUS TUGAS
if(isset($_GET['toggle_tugas'])) {
    $id_tugas = (int)$_GET['toggle_tugas'];
    
    $result = mysqli_query($koneksi, "SELECT * FROM tugas WHERE id='$id_tugas' AND id_user='$id_user'");
    if(mysqli_num_rows($result) > 0) {
        $t = mysqli_fetch_assoc($result);
        
        if($t['status'] == 'belum') {
            $query = "UPDATE tugas SET status='selesai' WHERE id='$id_tugas' AND id_user='$id_user'";
            $_SESSION['success'] = "Tugas selesai! Selamat! 🎉";
        } else {
            $query = "UPDATE tugas SET status='belum' WHERE id='$id_tugas' AND id_user='$id_user'";
            $_SESSION['success'] = "Tugas dibatalkan!";
        }
        
        mysqli_query($koneksi, $query);
    }
    header("Location: user.php?page=tugas");
    exit;
}

// HAPUS TUGAS
if(isset($_GET['hapus_tugas'])) {
    $id_tugas = (int)$_GET['hapus_tugas'];
    
    $cek = mysqli_query($koneksi, "SELECT * FROM tugas WHERE id='$id_tugas' AND id_user='$id_user'");
    if(mysqli_num_rows($cek) > 0) {
        $query = "DELETE FROM tugas WHERE id='$id_tugas' AND id_user='$id_user'";
        
        if(mysqli_query($koneksi, $query)) {
            $_SESSION['success'] = "Tugas berhasil dihapus!";
        } else {
            $_SESSION['error'] = "Gagal hapus tugas: " . mysqli_error($koneksi);
        }
    } else {
        $_SESSION['error'] = "Tugas tidak ditemukan!";
    }
    header("Location: user.php?page=tugas");
    exit;
}

// ============================================
// AMBIL DATA UNTUK DITAMPILKAN
// ============================================

// Data user untuk profile
$result_user = mysqli_query($koneksi, "SELECT * FROM pengguna WHERE id='$id_user'");
$user_data = $result_user ? mysqli_fetch_assoc($result_user) : [];

// Statistik Dashboard
$result_total_tabungan = mysqli_query($koneksi, "SELECT COALESCE(SUM(saldo),0) as total FROM tabungan WHERE id_user='$id_user'");
$total_tabungan = $result_total_tabungan ? mysqli_fetch_assoc($result_total_tabungan)['total'] : 0;

$result_total_target = mysqli_query($koneksi, "SELECT COALESCE(SUM(target_nominal),0) as total FROM tabungan WHERE id_user='$id_user'");
$total_target = $result_total_target ? mysqli_fetch_assoc($result_total_target)['total'] : 0;

$result_tugas_belum = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM tugas WHERE id_user='$id_user' AND status='belum'");
$tugas_belum = $result_tugas_belum ? mysqli_fetch_assoc($result_tugas_belum)['total'] : 0;

$result_tugas_selesai = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM tugas WHERE id_user='$id_user' AND status='selesai'");
$tugas_selesai = $result_tugas_selesai ? mysqli_fetch_assoc($result_tugas_selesai)['total'] : 0;

$progress_keseluruhan = $total_target > 0 ? round(($total_tabungan / $total_target) * 100) : 0;

// Data Tabungan
$tabungan = mysqli_query($koneksi, "SELECT * FROM tabungan WHERE id_user='$id_user' ORDER BY 
                                    CASE WHEN status='aktif' THEN 0 ELSE 1 END, 
                                    target_deadline ASC");
$tabungan_aktif = 0;
$tabungan_selesai = 0;
if($tabungan) {
    while($t = mysqli_fetch_assoc($tabungan)) {
        if($t['status'] == 'aktif') $tabungan_aktif++;
        else $tabungan_selesai++;
    }
    mysqli_data_seek($tabungan, 0);
}

// Ambil data tabungan untuk edit
$edit_tabungan = null;
if(isset($_GET['edit_tabungan'])) {
    $id_edit = (int)$_GET['edit_tabungan'];
    $result = mysqli_query($koneksi, "SELECT * FROM tabungan WHERE id_tabungan='$id_edit' AND id_user='$id_user'");
    $edit_tabungan = $result ? mysqli_fetch_assoc($result) : null;
}

// Data Tugas
$tugas = mysqli_query($koneksi, "SELECT * FROM tugas WHERE id_user='$id_user' ORDER BY 
                                 CASE WHEN status='belum' THEN 0 ELSE 1 END, 
                                 deadline ASC");
$total_tugas = $tugas ? mysqli_num_rows($tugas) : 0;
$belum = $tugas_belum;
$selesai = $tugas_selesai;

// Ambil data tugas untuk edit
$edit_tugas = null;
if(isset($_GET['edit_tugas'])) {
    $id_edit = (int)$_GET['edit_tugas'];
    $result = mysqli_query($koneksi, "SELECT * FROM tugas WHERE id='$id_edit' AND id_user='$id_user'");
    $edit_tugas = $result ? mysqli_fetch_assoc($result) : null;
}

// Ambil session messages
$success = isset($_SESSION['success']) ? $_SESSION['success'] : '';
$error = isset($_SESSION['error']) ? $_SESSION['error'] : '';
unset($_SESSION['success']);
unset($_SESSION['error']);

// Fungsi rupiah
function rupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= ucfirst($page) ?> - Personal Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        :root {
            --primary: #4361ee;
            --primary-dark: #3a56d4;
            --secondary: #7209b7;
            --success: #06d6a0;
            --danger: #ef476f;
            --warning: #ffd166;
            --info: #118ab2;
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
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .navbar {
            background: white;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            padding: 15px 0;
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        
        .navbar .container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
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
        
        .nav-menu {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }
        
        .nav-menu a {
            text-decoration: none;
            color: var(--text);
            padding: 8px 15px;
            border-radius: 50px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            font-weight: 500;
        }
        
        .nav-menu a:hover,
        .nav-menu a.active {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
        }
        
        .user-profile {
            display: flex;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        .user-name {
            font-weight: 600;
            color: var(--dark);
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 18px;
        }
        
        .logout-btn {
            background: linear-gradient(135deg, var(--danger), #c53030);
            color: white;
            padding: 8px 15px;
            border-radius: 50px;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .content-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            margin: 30px 0;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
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
            font-size: 32px;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 50px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            font-size: 14px;
            font-weight: 600;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(67,97,238,0.5);
        }
        
        .btn-warning {
            background: linear-gradient(135deg, #ffd166, #e6b85c);
            color: white;
        }
        
        .btn-danger {
            background: linear-gradient(135deg, #ef476f, #d43f62);
            color: white;
        }
        
        .btn-info {
            background: linear-gradient(135deg, #17a2b8, #138496);
            color: white;
        }
        
        .btn-sm {
            padding: 8px 15px;
            font-size: 12px;
        }
        
        .alert {
            padding: 15px 25px;
            border-radius: 15px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 15px;
            border-left: 5px solid;
        }
        
        .alert-success {
            background: rgba(6, 214, 160, 0.1);
            color: #0b5e42;
            border-left-color: #06d6a0;
        }
        
        .alert-error {
            background: rgba(239, 71, 111, 0.1);
            color: #a5384f;
            border-left-color: #ef476f;
        }
        
        .close-alert {
            margin-left: auto;
            cursor: pointer;
            font-size: 20px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin: 20px 0 30px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 20px;
            box-shadow: 0 10px 20px rgba(0,0,0,0.05);
            border: 1px solid #eee;
        }
        
        .stat-card h3 {
            color: var(--gray);
            font-size: 14px;
            margin-bottom: 10px;
        }
        
        .stat-value {
            font-size: 28px;
            font-weight: 800;
            color: var(--dark);
        }
        
        .progress-container {
            margin: 15px 0;
        }
        
        .progress-info {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
            font-size: 13px;
        }
        
        .progress-bar-bg {
            width: 100%;
            height: 10px;
            background: #e9ecef;
            border-radius: 10px;
            overflow: hidden;
        }
        
        .progress-bar-fill {
            height: 100%;
            border-radius: 10px;
            transition: width 0.3s ease;
        }
        
        .tabungan-list {
            display: grid;
            gap: 15px;
        }
        
        .tabungan-item {
            background: white;
            border: 1px solid #eee;
            padding: 20px;
            border-radius: 15px;
            transition: all 0.3s ease;
        }
        
        .tabungan-item:hover {
            transform: translateX(5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        
        .tabungan-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .tabungan-nama {
            font-size: 20px;
            font-weight: 700;
            color: var(--dark);
        }
        
        .badge {
            padding: 5px 12px;
            border-radius: 50px;
            font-size: 11px;
            font-weight: 600;
            display: inline-block;
        }
        
        .badge-aktif {
            background: #e7f5ff;
            color: #1971c2;
        }
        
        .badge-selesai {
            background: #d3f9d8;
            color: #2b8a3e;
        }
        
        .tabungan-amount {
            display: flex;
            justify-content: space-between;
            margin: 15px 0;
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            font-weight: 600;
        }
        
        .tabungan-footer {
            display: flex;
            justify-content: space-between;
            font-size: 13px;
            color: var(--gray);
            margin-top: 10px;
        }
        
        .tabungan-actions {
            display: flex;
            gap: 8px;
            justify-content: flex-end;
            margin-top: 15px;
        }
        
        .tugas-list {
            display: grid;
            gap: 10px;
        }
        
        .tugas-item {
            background: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            border: 1px solid #eee;
            border-radius: 15px;
        }
        
        .tugas-item.overdue {
            border-left: 5px solid var(--danger);
        }
        
        .tugas-item.selesai {
            opacity: 0.7;
            background: #f8f9fa;
        }
        
        .tugas-item.selesai .tugas-title {
            text-decoration: line-through;
            color: var(--gray);
        }
        
        .tugas-info {
            display: flex;
            align-items: center;
            gap: 15px;
            flex: 1;
        }
        
        .tugas-checkbox {
            width: 28px;
            height: 28px;
            border: 2px solid var(--gray);
            border-radius: 8px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            color: white;
        }
        
        .tugas-checkbox.checked {
            background: var(--success);
            border-color: var(--success);
        }
        
        .tugas-title {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 5px;
        }
        
        .tugas-meta {
            font-size: 12px;
            color: var(--gray);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .tugas-actions {
            display: flex;
            gap: 8px;
            align-items: center;
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 9999;
            overflow-y: auto;
        }

        .modal.show {
            display: block;
        }

        .modal-content {
            background: white;
            border-radius: 20px;
            max-width: 550px;
            width: 90%;
            margin: 50px auto;
            padding: 30px;
            position: relative;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--primary);
        }

        .modal-header h2 {
            font-size: 24px;
            color: var(--dark);
            margin: 0;
        }

        .close {
            font-size: 30px;
            cursor: pointer;
            color: var(--gray);
            text-decoration: none;
        }

        .close:hover {
            color: var(--danger);
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--text);
            font-weight: 600;
            font-size: 14px;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e4e7e9;
            border-radius: 10px;
            font-size: 14px;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--primary);
        }
        
        .divider {
            text-align: center;
            margin: 20px 0;
            position: relative;
        }
        
        .divider:before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: #e4e7e9;
        }
        
        .divider span {
            background: white;
            padding: 0 15px;
            position: relative;
            color: var(--gray);
            font-size: 12px;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--gray);
        }
        
        .empty-state i {
            font-size: 80px;
            margin-bottom: 20px;
            color: var(--primary);
            opacity: 0.5;
        }
        
        .empty-state h3 {
            color: var(--dark);
            margin-bottom: 10px;
        }
        
        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .dashboard-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            border: 1px solid rgba(255,255,255,0.2);
        }
        
        .dashboard-card h2 {
            color: var(--dark);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .dashboard-stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
        }
        
        .stat-item {
            background: linear-gradient(135deg, #f8f9fa, #ffffff);
            padding: 25px;
            border-radius: 15px;
            text-align: center;
            border: 1px solid #eee;
        }
        
        .stat-item i {
            font-size: 40px;
            color: var(--primary);
            margin-bottom: 10px;
        }
        
        .stat-item h3 {
            font-size: 14px;
            color: var(--gray);
            margin-bottom: 5px;
        }
        
        .stat-item .value {
            font-size: 28px;
            font-weight: 700;
            color: var(--dark);
        }
        
        .recent-title {
            font-size: 18px;
            color: var(--dark);
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--primary);
        }
        
        .recent-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px;
            border-bottom: 1px solid #eee;
        }
        
        .recent-item:last-child {
            border-bottom: none;
        }
        
        .recent-info h4 {
            font-size: 16px;
            color: var(--dark);
        }
        
        .recent-info p {
            font-size: 12px;
            color: var(--gray);
        }
        
        .recent-amount {
            font-weight: 600;
            color: var(--primary);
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
        
        .profile-name {
            font-size: 26px;
            color: var(--dark);
            margin-bottom: 5px;
        }
        
        .profile-role {
            color: var(--primary);
            font-weight: 500;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #f0f2f5;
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
        
        /* Notifikasi Popup */
        .notif-popup {
            position: fixed;
            top: 80px;
            right: 20px;
            width: 320px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            z-index: 10000;
            overflow: hidden;
            animation: slideIn 0.3s ease;
        }
        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        .notif-popup-header {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 12px 15px;
            font-weight: bold;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .notif-close {
            cursor: pointer;
            font-size: 20px;
        }
        .notif-popup-item {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
        }
        .notif-popup-item:last-child {
            border-bottom: none;
        }
        .notif-title {
            font-weight: bold;
            color: var(--dark);
            margin-bottom: 5px;
        }
        .notif-pesan {
            font-size: 13px;
            color: var(--gray);
            margin-bottom: 5px;
        }
        .notif-waktu {
            font-size: 11px;
            color: #aaa;
        }
        .notif-lihat-semua {
            display: block;
            text-align: center;
            padding: 10px;
            background: #f8f9fa;
            color: var(--primary);
            text-decoration: none;
            font-size: 13px;
        }
        .notif-lihat-semua:hover {
            background: #e9ecef;
        }
        
        @media (max-width: 768px) {
            .stats-grid, .grid-2, .info-grid, .dashboard-stats {
                grid-template-columns: 1fr;
            }
            
            .navbar .container {
                flex-direction: column;
            }
            
            .nav-menu {
                justify-content: center;
            }
            
            .user-profile {
                justify-content: center;
            }
            
            .notif-popup {
                width: calc(100% - 40px);
                left: 20px;
                right: 20px;
                top: 70px;
            }
        }
    </style></head>
<body>
    <nav class="navbar">
        <div class="container">
            <a href="user.php" class="logo">
                <i class="fas fa-chart-pie"></i> Personal Dashboard
            </a>
            <div class="nav-menu">
                <a href="user.php?page=dashboard" class="<?= $page=='dashboard' ? 'active' : '' ?>">
                    <i class="fas fa-home"></i> Dashboard
                </a>
                <a href="user.php?page=tabungan" class="<?= $page=='tabungan' ? 'active' : '' ?>">
                    <i class="fas fa-wallet"></i> Tabungan
                </a>
                <a href="user.php?page=tugas" class="<?= $page=='tugas' ? 'active' : '' ?>">
                    <i class="fas fa-tasks"></i> Tugas
                </a>
                <a href="user.php?page=profil" class="<?= $page=='profil' ? 'active' : '' ?>">
                    <i class="fas fa-user"></i> Profil
                </a>
            </div>
            <div class="user-profile">
    <?php 
    // Ambil jumlah notifikasi belum dibaca
    $notif_count = 0;
    $query_notif = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM notifikasi WHERE id_user='$id_user' AND status='belum_dibaca'");
    if($query_notif) {
        $notif_count = mysqli_fetch_assoc($query_notif)['total'];
    }
    ?>
    <a href="notifikasi.php?id_user=<?= $id_user ?>" style="position: relative; text-decoration: none; color: var(--dark);">
        <i class="fas fa-bell" style="font-size: 20px;"></i>
        <?php if($notif_count > 0): ?>
            <span style="position: absolute; top: -8px; right: -12px; background: var(--danger); color: white; font-size: 10px; padding: 2px 6px; border-radius: 50%;"><?= $notif_count ?></span>
        <?php endif; ?>
    </a>
    <span class="user-name"><?= htmlspecialchars($_SESSION['nama_lengkap'] ?? 'User') ?></span>
    <div class="user-avatar">
        <?= strtoupper(substr($_SESSION['nama_lengkap'] ?? 'U', 0, 1)) ?>
    </div>
    <a href="logout.php" class="logout-btn">
        <i class="fas fa-sign-out-alt"></i> Logout
    </a>
</div>
        </div>
    </nav>
    
    <div class="container">
        <!-- DASHBOARD PAGE -->
        <?php if($page == 'dashboard'): ?>
            <div class="dashboard-card">
                <h2><i class="fas fa-chart-line"></i> Ringkasan Dashboard</h2>
                
                <div class="dashboard-stats">
                    <div class="stat-item">
                        <i class="fas fa-wallet"></i>
                        <h3>Total Tabungan</h3>
                        <div class="value"><?= rupiah($total_tabungan) ?></div>
                    </div>
                    
                    <div class="stat-item">
                        <i class="fas fa-bullseye"></i>
                        <h3>Total Target</h3>
                        <div class="value"><?= rupiah($total_target) ?></div>
                    </div>
                    
                    <div class="stat-item">
                        <i class="fas fa-tasks"></i>
                        <h3>Tugas Belum</h3>
                        <div class="value"><?= $tugas_belum ?></div>
                    </div>
                    
                    <div class="stat-item">
                        <i class="fas fa-check-circle"></i>
                        <h3>Tugas Selesai</h3>
                        <div class="value"><?= $tugas_selesai ?></div>
                    </div>
                </div>
                
                <div style="margin-top: 40px;">
                    <h3 style="margin-bottom: 20px;">Progress Keseluruhan Tabungan</h3>
                    <div class="progress-container">
                        <div class="progress-info">
                            <span>Terkumpul: <?= rupiah($total_tabungan) ?></span>
                            <span>Target: <?= rupiah($total_target) ?></span>
                        </div>
                        <div class="progress-bar-bg">
                            <div class="progress-bar-fill" style="width: <?= $progress_keseluruhan ?>%; background: linear-gradient(90deg, var(--primary), var(--secondary));"></div>
                        </div>
                        <div class="progress-percent"><?= $progress_keseluruhan ?>%</div>
                    </div>
                </div>
                
                <div class="grid-2" style="margin-top: 40px;">
                    <div>
                        <h3 class="recent-title"><i class="fas fa-piggy-bank"></i> Tabungan Aktif</h3>
                        <?php 
                        $recent_tabungan = mysqli_query($koneksi, "SELECT * FROM tabungan WHERE id_user='$id_user' AND status='aktif' ORDER BY target_deadline ASC LIMIT 5");
                        if($recent_tabungan && mysqli_num_rows($recent_tabungan) > 0):
                            while($rt = mysqli_fetch_assoc($recent_tabungan)): 
                        ?>
                        <div class="recent-item">
                            <div class="recent-info">
                                <h4><?= htmlspecialchars($rt['nama']) ?></h4>
                                <p>Target: <?= date('d M Y', strtotime($rt['target_deadline'])) ?></p>
                            </div>
                            <div class="recent-amount"><?= rupiah($rt['saldo']) ?></div>
                        </div>
                        <?php endwhile; else: ?>
                        <p style="color: var(--gray); text-align: center; padding: 20px;">Belum ada tabungan aktif</p>
                        <?php endif; ?>
                    </div>
                    
                    <div>
                        <h3 class="recent-title"><i class="fas fa-clock"></i> Tugas Belum Selesai</h3>
                        <?php 
                        $recent_tugas = mysqli_query($koneksi, "SELECT * FROM tugas WHERE id_user='$id_user' AND status='belum' ORDER BY deadline ASC LIMIT 5");
                        if($recent_tugas && mysqli_num_rows($recent_tugas) > 0):
                            while($rtg = mysqli_fetch_assoc($recent_tugas)): 
                                $days = ceil((strtotime($rtg['deadline']) - time()) / (60*60*24));
                        ?>
                        <div class="recent-item">
                            <div class="recent-info">
                                <h4><?= htmlspecialchars($rtg['tugas']) ?></h4>
                                <p>Deadline: <?= date('d M Y', strtotime($rtg['deadline'])) ?></p>
                            </div>
                            <div class="recent-amount">
                                <?= $days > 0 ? "H-{$days}" : ($days == 0 ? "Hari ini" : "Terlewat") ?>
                            </div>
                        </div>
                        <?php endwhile; else: ?>
                        <p style="color: var(--gray); text-align: center; padding: 20px;">Semua tugas sudah selesai! 🎉</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
        <!-- TABUNGAN PAGE -->
        <?php elseif($page == 'tabungan'): ?>
            <div class="content-card">
                <div class="page-header">
                    <h1><i class="fas fa-wallet"></i> Tabungan Saya</h1>
                    <button onclick="showModal('modal-tabungan')" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Tambah Tabungan
                    </button>
                </div>
                
                <div class="stats-grid">
                    <div class="stat-card">
                        <h3>Tabungan Aktif</h3>
                        <div class="stat-value"><?= $tabungan_aktif ?></div>
                    </div>
                    <div class="stat-card">
                        <h3>Tabungan Selesai</h3>
                        <div class="stat-value"><?= $tabungan_selesai ?></div>
                    </div>
                    <div class="stat-card">
                        <h3>Total Saldo</h3>
                        <div class="stat-value"><?= rupiah($total_tabungan) ?></div>
                    </div>
                    <div class="stat-card">
                        <h3>Total Target</h3>
                        <div class="stat-value"><?= rupiah($total_target) ?></div>
                    </div>
                </div>
                
                <!-- MODAL TAMBAH TABUNGAN -->
                <div id="modal-tabungan" class="modal">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h2><i class="fas fa-plus-circle"></i> Tambah Tabungan</h2>
                            <span class="close" onclick="hideModal('modal-tabungan')">&times;</span>
                        </div>
                        <form method="POST">
                            <div class="form-group">
                                <label>Nama Tabungan</label>
                                <input type="text" name="nama" placeholder="Contoh: Liburan ke Bali" required>
                            </div>
                            <div class="form-group">
                                <label>Target Nominal (Rp)</label>
                                <input type="number" name="target_nominal" placeholder="1000000" required>
                            </div>
                            <div class="form-group">
                                <label>Target Deadline</label>
                                <input type="date" name="target_deadline" required>
                            </div>
                            <div class="form-group">
                                <label>Saldo Awal (Rp)</label>
                                <input type="number" name="saldo_awal" placeholder="0" value="0">
                            </div>
                            <button type="submit" name="tambah_tabungan" class="btn btn-primary">Simpan Tabungan</button>
                        </form>
                    </div>
                </div>
                
                <!-- MODAL EDIT TABUNGAN (digabung dengan setor/tarik) -->
                <?php if($edit_tabungan): ?>
                <div id="modal-edit-tabungan" class="modal show">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h2><i class="fas fa-edit"></i> Edit Tabungan</h2>
                            <a href="user.php?page=tabungan" class="close">&times;</a>
                        </div>
                        <form method="POST">
                            <input type="hidden" name="id_tabungan" value="<?= $edit_tabungan['id_tabungan'] ?>">
                            
                            <div class="form-group">
                                <label>Nama Tabungan</label>
                                <input type="text" name="nama" value="<?= htmlspecialchars($edit_tabungan['nama'] ?? '') ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Target Nominal (Rp)</label>
                                <input type="number" name="target_nominal" value="<?= $edit_tabungan['target_nominal'] ?? '' ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Target Deadline</label>
                                <input type="date" name="target_deadline" value="<?= $edit_tabungan['target_deadline'] ?? '' ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Status</label>
                                <select name="status">
                                    <option value="aktif" <?= ($edit_tabungan['status'] ?? '')=='aktif'?'selected':'' ?>>Aktif</option>
                                    <option value="selesai" <?= ($edit_tabungan['status'] ?? '')=='selesai'?'selected':'' ?>>Selesai</option>
                                </select>
                            </div>
                            
                            <div class="divider">
                                <span>ATAU</span>
                            </div>
                            
                            <h4 style="margin-bottom: 15px; color: var(--primary);"><i class="fas fa-exchange-alt"></i> Setor / Tarik Uang</h4>
                            
                            <div class="form-group">
                                <label>Jenis Transaksi</label>
                                <select name="jenis_transaksi" id="jenis_transaksi_edit">
                                    <option value="">-- Pilih --</option>
                                    <option value="setor">💵 Setor / Tambah Saldo</option>
                                    <option value="tarik">💰 Tarik / Kurangi Saldo</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label id="nominal_label_edit">Nominal (Rp)</label>
                                <input type="number" name="nominal_transaksi" id="nominal_transaksi_edit" placeholder="Masukkan nominal" value="0">
                            </div>
                            <div class="form-group">
                                <label>Tanggal Transaksi</label>
                                <input type="date" name="tanggal_transaksi" value="<?= date('Y-m-d') ?>">
                            </div>
                            
                            <button type="submit" name="edit_tabungan" class="btn btn-primary">Simpan Perubahan</button>
                            <a href="user.php?page=tabungan" class="btn btn-danger" style="margin-left:10px;">Batal</a>
                        </form>
                    </div>
                </div>
                
                <script>
                document.getElementById('jenis_transaksi_edit').addEventListener('change', function() {
                    var label = document.getElementById('nominal_label_edit');
                    if(this.value == 'setor') {
                        label.innerHTML = 'Nominal Setor (Rp)';
                    } else if(this.value == 'tarik') {
                        label.innerHTML = 'Nominal Tarik (Rp)';
                    } else {
                        label.innerHTML = 'Nominal (Rp)';
                    }
                });
                </script>
                <?php endif; ?>
                
                <!-- DAFTAR TABUNGAN -->
                <div class="tabungan-list">
                    <?php if($tabungan && mysqli_num_rows($tabungan) > 0): 
                        while($t = mysqli_fetch_assoc($tabungan)): 
                            $saldo = floatval($t['saldo'] ?? 0);
                            $target = floatval($t['target_nominal'] ?? 0);
                            
                            if($target > 0) {
                                $progress = round(($saldo / $target) * 100);
                                $progress = min(100, $progress);
                                $sisa = $target - $saldo;
                            } else {
                                $progress = 0;
                                $sisa = 0;
                            }
                            
                            $warna = $t['warna'] ?? '#ffd166';
                        ?>
                        <div class="tabungan-item" style="border-left: 5px solid <?= $warna ?>;">
                            <div class="tabungan-header">
                                <span class="tabungan-nama">
                                    <i class="fas fa-piggy-bank" style="color: <?= $warna ?>;"></i>
                                    <?= htmlspecialchars($t['nama']) ?>
                                </span>
                                <div>
                                    <span class="badge <?= $t['status']=='aktif'?'badge-aktif':'badge-selesai' ?>">
                                        <?= $t['status'] ?>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="tabungan-amount">
                                <span>Saldo: <b><?= rupiah($saldo) ?></b></span>
                                <span>Target: <b><?= rupiah($target) ?></b></span>
                            </div>
                            
                            <div class="progress-container">
                                <div class="progress-info">
                                    <span><?= $progress ?>%</span>
                                    <span>Sisa: <?= rupiah(max($sisa, 0)) ?></span>
                                </div>
                                <div class="progress-bar-bg">
                                    <div class="progress-bar-fill" style="width: <?= $progress ?>%; background: <?= $warna ?>;"></div>
                                </div>
                            </div>
                            
                            <div class="tabungan-footer">
                                <span><i class="far fa-calendar-alt"></i> Deadline: <?= date('d M Y', strtotime($t['target_deadline'])) ?></span>
                            </div>
                            
                            <div class="tabungan-actions">
                                <a href="user.php?page=tabungan&edit_tabungan=<?= $t['id_tabungan'] ?>" class="btn btn-warning btn-sm">
                                    <i class="fas fa-edit"></i> Edit / Setor/Tarik
                                </a>
                                <a href="user.php?hapus_tabungan=<?= $t['id_tabungan'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin ingin menghapus tabungan <?= $t['nama'] ?>?')">
                                    <i class="fas fa-trash"></i> Hapus
                                </a>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-piggy-bank"></i>
                            <h3>Belum Ada Tabungan</h3>
                            <p>Mulai menabung untuk mewujudkan impianmu!</p>
                            <button onclick="showModal('modal-tabungan')" class="btn btn-primary">
                                <i class="fas fa-plus"></i> Tambah Tabungan
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
        <!-- TUGAS PAGE -->
        <?php elseif($page == 'tugas'): ?>
            <div class="content-card">
                <div class="page-header">
                    <h1><i class="fas fa-tasks"></i> Daftar Tugas</h1>
                    <button onclick="showModal('modal-tugas')" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Tambah Tugas
                    </button>
                </div>
                
                <div class="stats-grid">
                    <div class="stat-card">
                        <h3>Total Tugas</h3>
                        <div class="stat-value"><?= $total_tugas ?></div>
                    </div>
                    <div class="stat-card">
                        <h3>Belum Selesai</h3>
                        <div class="stat-value"><?= $belum ?></div>
                    </div>
                    <div class="stat-card">
                        <h3>Selesai</h3>
                        <div class="stat-value"><?= $selesai ?></div>
                    </div>
                    <div class="stat-card">
                        <h3>Progress</h3>
                        <div class="stat-value"><?= $total_tugas>0?round(($selesai/$total_tugas)*100):0 ?>%</div>
                    </div>
                </div>
                
                <div id="modal-tugas" class="modal">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h2><i class="fas fa-plus-circle"></i> Tambah Tugas</h2>
                            <span class="close" onclick="hideModal('modal-tugas')">&times;</span>
                        </div>
                        <form method="POST">
                            <div class="form-group">
                                <label>Nama Tugas</label>
                                <input type="text" name="tugas" placeholder="Contoh: Belajar PHP" required>
                            </div>
                            <div class="form-group">
                                <label>Deadline</label>
                                <input type="date" name="deadline" required>
                            </div>
                            <button type="submit" name="tambah_tugas" class="btn btn-primary">Simpan Tugas</button>
                        </form>
                    </div>
                </div>
                
                <?php if($edit_tugas): ?>
                <div id="modal-edit-tugas" class="modal show">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h2><i class="fas fa-edit"></i> Edit Tugas</h2>
                            <a href="user.php?page=tugas" class="close">&times;</a>
                        </div>
                        <form method="POST">
                            <input type="hidden" name="id_tugas" value="<?= $edit_tugas['id'] ?>">
                            <div class="form-group">
                                <label>Nama Tugas</label>
                                <input type="text" name="tugas" value="<?= htmlspecialchars($edit_tugas['tugas'] ?? '') ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Deadline</label>
                                <input type="date" name="deadline" value="<?= $edit_tugas['deadline'] ?? '' ?>" required>
                            </div>
                            <button type="submit" name="edit_tugas" class="btn btn-primary">Update Tugas</button>
                            <a href="user.php?page=tugas" class="btn btn-danger">Batal</a>
                        </form>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="tugas-list">
                    <?php if($tugas && mysqli_num_rows($tugas) > 0): ?>
                        <?php while($t = mysqli_fetch_assoc($tugas)): 
                            $deadline = strtotime($t['deadline']);
                            $today = time();
                            $isOverdue = ($deadline < $today) && $t['status'] == 'belum';
                            $daysLeft = ceil(($deadline - $today) / (60*60*24));
                        ?>
                        <div class="tugas-item <?= $isOverdue ? 'overdue' : '' ?> <?= $t['status']=='selesai'?'selesai':'' ?>">
                            <div class="tugas-info">
                                <a href="user.php?toggle_tugas=<?= $t['id'] ?>" class="tugas-checkbox <?= $t['status']=='selesai'?'checked':'' ?>">
                                    <?= $t['status'] == 'selesai' ? '✓' : '' ?>
                                </a>
                                <div>
                                    <div class="tugas-title"><?= htmlspecialchars($t['tugas']) ?></div>
                                    <div class="tugas-meta">
                                        <i class="far fa-calendar-alt"></i> 
                                        <?= date('d M Y', $deadline) ?>
                                        <?php if($t['status'] == 'belum'): ?>
                                            <?php if($isOverdue): ?>
                                                <span style="color: var(--danger);">(Terlewat)</span>
                                            <?php elseif($daysLeft == 0): ?>
                                                <span style="color: var(--danger);">(Hari ini!)</span>
                                            <?php elseif($daysLeft <= 3): ?>
                                                <span style="color: var(--warning);">(H-<?= $daysLeft ?>)</span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span style="color: var(--success);">✓ Selesai</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <div class="tugas-actions">
                                <a href="user.php?page=tugas&edit_tugas=<?= $t['id'] ?>" class="btn btn-warning btn-sm">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="user.php?hapus_tugas=<?= $t['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus tugas ini?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-check-circle"></i>
                            <h3>Belum Ada Tugas</h3>
                            <p>Tambah tugas untuk memulai produktivitasmu!</p>
                            <button onclick="showModal('modal-tugas')" class="btn btn-primary">
                                <i class="fas fa-plus"></i> Tambah Tugas
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
        <!-- PROFIL PAGE -->
        <?php elseif($page == 'profil'): ?>
            <div class="content-card">
                <div class="profile-container">
                    <div class="profile-avatar">
                        <?= strtoupper(substr($user_data['nama_lengkap'] ?? $_SESSION['nama_lengkap'] ?? 'U', 0, 1)) ?>
                    </div>
                    
                    <div class="profile-name">
                        <?= htmlspecialchars($user_data['nama_lengkap'] ?? $_SESSION['nama_lengkap'] ?? 'User') ?>
                    </div>
                    
                    <div class="profile-role">
                        <i class="fas fa-user-circle"></i> Member
                    </div>
                    
                    <div class="info-grid">
                        <div class="info-item">
                            <div class="info-label">
                                <i class="fas fa-user"></i> USERNAME
                            </div>
                            <div class="info-value">
                                <?= htmlspecialchars($user_data['username'] ?? $_SESSION['username'] ?? '-') ?>
                            </div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-label">
                                <i class="fas fa-id-card"></i> NAMA LENGKAP
                            </div>
                            <div class="info-value">
                                <?= htmlspecialchars($user_data['nama_lengkap'] ?? $_SESSION['nama_lengkap'] ?? '-') ?>
                            </div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-label">
                                <i class="fas fa-envelope"></i> EMAIL
                            </div>
                            <div class="info-value">
                                <?= htmlspecialchars($user_data['email'] ?? $_SESSION['email'] ?? '-') ?>
                            </div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-label">
                                <i class="fas fa-phone"></i> NO. HP
                            </div>
                            <div class="info-value">
                                <?= htmlspecialchars($user_data['no_hp'] ?? '-') ?>
                            </div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-label">
                                <i class="fas fa-tag"></i> LEVEL
                            </div>
                            <div class="info-value">
                                <span style="background: var(--primary); color: white; padding: 5px 15px; border-radius: 50px; font-size: 14px;">
                                    <?= ucfirst($user_data['level'] ?? $_SESSION['level'] ?? 'user') ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-label">
                                <i class="fas fa-circle"></i> STATUS
                            </div>
                            <div class="info-value">
                                <span style="color: var(--success);">● <?= ucfirst($user_data['status'] ?? 'aktif') ?></span>
                            </div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-label">
                                <i class="fas fa-calendar-alt"></i> BERGABUNG
                            </div>
                            <div class="info-value">
                                <?= isset($user_data['created_at']) ? date('d F Y', strtotime($user_data['created_at'])) : date('d F Y') ?>
                            </div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-label">
                                <i class="fas fa-clock"></i> TERAKHIR LOGIN
                            </div>
                            <div class="info-value">
                                <?= isset($user_data['last_login']) && $user_data['last_login'] ? date('d F Y H:i', strtotime($user_data['last_login'])) : '-' ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="profile-actions">
                        <a href="#" class="btn btn-primary" onclick="alert('Fitur edit profil akan segera hadir!')">
                            <i class="fas fa-edit"></i> Edit Profil
                        </a>
                        <a href="#" class="btn btn-warning" onclick="alert('Fitur ganti password akan segera hadir!')">
                            <i class="fas fa-key"></i> Ganti Password
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <script>
    function showModal(id) {
        var modal = document.getElementById(id);
        if (modal) {
            modal.classList.add('show');
            document.body.style.overflow = 'hidden';
        }
    }
    
    function hideModal(id) {
        var modal = document.getElementById(id);
        if (modal) {
            modal.classList.remove('show');
            document.body.style.overflow = 'auto';
        }
    }
    
    window.onclick = function(event) {
        if (event.target.classList.contains('modal')) {
            event.target.classList.remove('show');
            document.body.style.overflow = 'auto';
        }
    }
    
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            var modals = document.querySelectorAll('.modal.show');
            for(var i = 0; i < modals.length; i++) {
                modals[i].classList.remove('show');
            }
            document.body.style.overflow = 'auto';
        }
    });
    
    setTimeout(function() {
        var alerts = document.querySelectorAll('.alert');
        for(var i = 0; i < alerts.length; i++) {
            alerts[i].remove();
        }
    }, 5000);
    </script>
</body>
</html>