<?php

$host = "localhost";     
$user = "root";          
$pass = "";             
$db   = "personal_dashboard";   
// Membuat koneksi ke database
$koneksi = mysqli_connect($host, $user, $pass, $db);

// Cek koneksi - Jika gagal, tampilkan error
if (!$koneksi) {
    die("
        <div style='background: #ffebee; color: #c62828; padding: 20px; border: 2px solid #ef5350; border-radius: 10px; margin: 20px; font-family: Arial;'>
            <h2>❌ KONEKSI DATABASE GAGAL!</h2>
            <p><strong>Error:</strong> " . mysqli_connect_error() . "</p>
            <p><strong>Yang perlu dicek:</strong></p>
            <ul>
                <li>Apakah MySQL sudah jalan di XAMPP?</li>
                <li>Apakah database '{$db}' sudah dibuat?</li>
                <li>Cek di phpMyAdmin: <a href='http://localhost/phpmyadmin'>http://localhost/phpmyadmin</a></li>
            </ul>
        </div>
    ");
}

function cek_login() {
    if (!isset($_SESSION['user']) && !isset($_SESSION['admin'])) {
        header("Location: login.php");
        exit();
    }
}

/**
 * Fungsi untuk cek level user
 */
function is_admin() {
    return isset($_SESSION['level']) && $_SESSION['level'] === 'admin';
}

/**
 * Fungsi untuk mendapatkan nama user yang login
 */
function get_user_name() {
    if (isset($_SESSION['user']['nama'])) {
        return $_SESSION['user']['nama'];
    } elseif (isset($_SESSION['admin']['nama'])) {
        return $_SESSION['admin']['nama'];
    }
    return "Pengguna";
}

?>