<?php
// login.php
session_start();
require_once 'koneksi.php';

// Redirect jika sudah login
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['level'] == 'admin') {
        header("Location: admin.php");
        exit();
    } else {
        header("Location: user.php");
        exit();
    }
}

$error = '';
$success = '';
$debug_info = '';
$show_debug = isset($_GET['debug']) && $_GET['debug'] == '1';

// CEK DAN TAMPILKAN SEMUA DATA USER (untuk debugging)
if ($show_debug) {
    $check_query = "SELECT id, username, password, level, status, nama_lengkap FROM pengguna";
    $check_result = mysqli_query($koneksi, $check_query);
    $users_list = [];
    if ($check_result && mysqli_num_rows($check_result) > 0) {
        while ($row = mysqli_fetch_assoc($check_result)) {
            $users_list[] = $row;
        }
    }
}

// Handle login
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim(mysqli_real_escape_string($koneksi, $_POST['username']));
    $password = $_POST['password'];
    
    if (empty($username) || empty($password)) {
        $error = "Username dan password harus diisi!";
    } else {
        // Debug info
        if ($show_debug) {
            $debug_info = "🔍 Mencoba login dengan:<br>";
            $debug_info .= "- Username: <strong>'$username'</strong><br>";
            $debug_info .= "- Password: <strong>'$password'</strong><br>";
            $debug_info .= "- MD5 Password: <strong>" . md5($password) . "</strong><br><br>";
        }
        
        // Gunakan prepared statement
        $query = "SELECT * FROM pengguna WHERE username = ? AND status = 'aktif'";
        $stmt = mysqli_prepare($koneksi, $query);
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if (mysqli_num_rows($result) > 0) {
            $user = mysqli_fetch_assoc($result);
            
            if ($show_debug) {
                $debug_info .= "✅ User ditemukan di database:<br>";
                $debug_info .= "- ID: {$user['id']}<br>";
                $debug_info .= "- Username: {$user['username']}<br>";
                $debug_info .= "- Nama Lengkap: {$user['nama_lengkap']}<br>";
                $debug_info .= "- Level: <strong>{$user['level']}</strong><br>";
                $debug_info .= "- Status: {$user['status']}<br>";
                $debug_info .= "- Password Hash di DB: {$user['password']}<br>";
                $debug_info .= "- MD5 dari input: " . md5($password) . "<br><br>";
            }
            
            // Cek password
            if (md5($password) == $user['password']) {
                if ($show_debug) {
                    $debug_info .= "✅ <strong style='color: #10b981'>PASSWORD COCOK!</strong><br>";
                    $debug_info .= "✅ Login berhasil untuk user level: {$user['level']}<br>";
                }
                
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
                $_SESSION['level'] = $user['level'];
                $_SESSION['login_time'] = time();
                
                // Update last login
                $update_query = "UPDATE pengguna SET last_login = NOW() WHERE id = ?";
                $update_stmt = mysqli_prepare($koneksi, $update_query);
                mysqli_stmt_bind_param($update_stmt, "i", $user['id']);
                mysqli_stmt_execute($update_stmt);
                mysqli_stmt_close($update_stmt);
                
                // Redirect berdasarkan level
                if ($user['level'] == 'admin') {
                    if ($show_debug) {
                        $debug_info .= "🔐 Mengarahkan ke <strong>admin.php</strong>";
                        $_SESSION['login_debug'] = $debug_info;
                    }
                    header("Location: admin.php");
                } else {
                    if ($show_debug) {
                        $debug_info .= "🔐 Mengarahkan ke <strong>user.php</strong>";
                        $_SESSION['login_debug'] = $debug_info;
                    }
                    header("Location: user.php");
                }
                exit();
            } else {
                $error = "Password salah!";
                if ($show_debug) {
                    $debug_info .= "❌ <strong style='color: #ef4444'>PASSWORD SALAH!</strong><br>";
                    $debug_info .= "MD5 input tidak cocok dengan hash di database.<br>";
                    
                    // Coba tebak password yang benar
                    $debug_info .= "💡 Password yang benar untuk akun ini adalah: ";
                    $common_passwords = ['admin123', 'admin', 'password', '123456', 'admin12345', 'user123', 'rahasia'];
                    $found_password = false;
                    foreach ($common_passwords as $test_pass) {
                        if (md5($test_pass) == $user['password']) {
                            $debug_info .= "<strong style='color: #10b981'>'$test_pass'</strong> ";
                            $found_password = true;
                        }
                    }
                    if (!$found_password) {
                        $debug_info .= "<span style='color: #ef4444'>Tidak diketahui (bukan password umum)</span>";
                    }
                    $debug_info .= "<br>💡 Hint: Coba periksa password yang Anda gunakan";
                }
            }
        } else {
            $error = "Username tidak ditemukan atau akun tidak aktif!";
            if ($show_debug) {
                $debug_info .= "❌ <strong style='color: #ef4444'>USERNAME TIDAK DITEMUKAN!</strong><br>";
                $debug_info .= "Username '$username' tidak ada di database atau status tidak 'aktif'.<br><br>";
                
                // Tampilkan semua username yang ada
                $query_all = "SELECT username, level, status FROM pengguna";
                $result_all = mysqli_query($koneksi, $query_all);
                $debug_info .= "📋 Daftar username yang tersedia di database:<br>";
                if (mysqli_num_rows($result_all) > 0) {
                    while ($row = mysqli_fetch_assoc($result_all)) {
                        $debug_info .= "- <strong>'{$row['username']}'</strong> (Level: {$row['level']}, Status: {$row['status']})<br>";
                    }
                } else {
                    $debug_info .= "- <span style='color: #ef4444'>Tidak ada user di database!</span><br>";
                }
            }
        }
        mysqli_stmt_close($stmt);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Sistem Informasi</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(145deg, #0f172a 0%, #1e293b 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }
        
        .bg-animation {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
            overflow: hidden;
        }
        
        .bg-animation .circle {
            position: absolute;
            background: rgba(99, 102, 241, 0.1);
            border-radius: 50%;
            animation: float 20s infinite ease-in-out;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
        }
        
        .container {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 500px;
        }
        
        .back-home-top {
            margin-bottom: 20px;
            text-align: left;
        }
        
        .back-home-top a {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
            padding: 10px 20px;
            border-radius: 50px;
            color: white;
            text-decoration: none;
            font-weight: 500;
            font-size: 14px;
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
        
        .back-home-top a:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateX(-5px);
            gap: 12px;
        }
        
        .back-home-top a i {
            font-size: 16px;
            transition: transform 0.3s ease;
        }
        
        .back-home-top a:hover i {
            transform: translateX(-3px);
        }
        
        .login-card {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(10px);
            border-radius: 32px;
            padding: 48px 40px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .login-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 35px 60px -15px rgba(0, 0, 0, 0.3);
        }
        
        .logo {
            text-align: center;
            margin-bottom: 32px;
        }
        
        .logo-icon {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
            animation: pulse 2s ease-in-out infinite;
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }
        
        .logo-icon i {
            font-size: 32px;
            color: white;
        }
        
        h1 {
            font-size: 32px;
            font-weight: 800;
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 8px;
        }
        
        .subtitle {
            color: #64748b;
            font-size: 14px;
            font-weight: 500;
        }
        
        .form-group {
            margin-bottom: 24px;
        }
        
        .input-group {
            position: relative;
            display: flex;
            align-items: center;
        }
        
        .input-group i {
            position: absolute;
            left: 16px;
            color: #94a3b8;
            font-size: 18px;
            transition: color 0.3s ease;
        }
        
        input {
            width: 100%;
            padding: 14px 16px 14px 48px;
            border: 2px solid #e2e8f0;
            border-radius: 16px;
            font-size: 15px;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s ease;
            background: white;
        }
        
        input:focus {
            outline: none;
            border-color: #6366f1;
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1);
        }
        
        .toggle-password {
            position: absolute;
            right: 16px;
            cursor: pointer;
            color: #94a3b8;
            transition: color 0.3s ease;
        }
        
        .toggle-password:hover {
            color: #6366f1;
        }
        
        button {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
            color: white;
            border: none;
            border-radius: 16px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        button::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.3);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }
        
        button:hover::before {
            width: 300px;
            height: 300px;
        }
        
        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px -5px rgba(99, 102, 241, 0.4);
        }
        
        .error-message, .success-message {
            padding: 12px 16px;
            border-radius: 16px;
            margin-bottom: 24px;
            font-size: 13px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: shake 0.5s ease;
        }
        
        .error-message {
            background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%);
            color: #dc2626;
            border-left: 4px solid #dc2626;
        }
        
        .success-message {
            background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
            color: #16a34a;
            border-left: 4px solid #16a34a;
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }
        
        .debug-box {
            background: #1e293b;
            color: #a5f3fc;
            padding: 16px;
            border-radius: 16px;
            margin-bottom: 24px;
            font-size: 12px;
            font-family: 'Courier New', monospace;
            border-left: 4px solid #06b6d4;
            overflow-x: auto;
            white-space: pre-wrap;
            word-break: break-all;
            max-height: 400px;
            overflow-y: auto;
        }
        
        .debug-box i {
            color: #06b6d4;
            margin-right: 8px;
        }
        
        .info-box {
            background: #f8fafc;
            padding: 16px;
            border-radius: 16px;
            margin-top: 24px;
            border: 1px solid #e2e8f0;
        }
        
        .info-title {
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 12px;
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .demo-account {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 12px;
            cursor: pointer;
            transition: all 0.2s ease;
            border-radius: 12px;
            margin-bottom: 8px;
        }
        
        .demo-account:hover {
            background: white;
            transform: translateX(5px);
        }
        
        .demo-info {
            flex: 1;
        }
        
        .demo-username {
            font-weight: 600;
            color: #1e293b;
            font-size: 13px;
        }
        
        .demo-role {
            font-size: 11px;
            color: #64748b;
            margin-top: 2px;
        }
        
        .demo-badge {
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }
        
        .badge-user {
            background: linear-gradient(135deg, #10b981 0%, #34d399 100%);
            color: white;
        }
        
        .fill-btn {
            background: transparent;
            border: 1px solid #e2e8f0;
            padding: 6px 12px;
            border-radius: 10px;
            font-size: 11px;
            font-weight: 500;
            color: #6366f1;
            cursor: pointer;
            transition: all 0.2s ease;
            width: auto;
            margin-left: 12px;
        }
        
        .fill-btn:hover {
            background: #6366f1;
            color: white;
            border-color: #6366f1;
            transform: none;
            box-shadow: none;
        }
        
        .debug-link {
            text-align: center;
            margin-top: 20px;
        }
        
        .debug-link a {
            color: #94a3b8;
            font-size: 11px;
            text-decoration: none;
        }
        
        .debug-link a:hover {
            color: #6366f1;
        }
        
        @media (max-width: 480px) {
            .login-card {
                padding: 32px 24px;
            }
            
            h1 {
                font-size: 28px;
            }
            
            .back-home-top a {
                padding: 8px 16px;
                font-size: 12px;
            }
        }
        
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 2px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 0.6s linear infinite;
            margin-left: 8px;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="bg-animation">
        <?php for($i = 1; $i <= 6; $i++): ?>
        <div class="circle"></div>
        <?php endfor; ?>
    </div>
    
    <div class="container">
        <!-- Tombol Kembali ke Beranda di Atas -->
        <div class="back-home-top">
            <a href="index.php">
                <i class="fas fa-arrow-left"></i>
                <span>Kembali ke Beranda</span>
            </a>
        </div>
        
        <div class="login-card">
            <div class="logo">
                <div class="logo-icon">
                    <i class="fas fa-laptop-code"></i>
                </div>
                <h1>Welcome Back</h1>
                <p class="subtitle">Masuk ke akun Anda</p>
            </div>
            
            <?php if ($error): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="success-message">
                    <i class="fas fa-check-circle"></i>
                    <span><?= htmlspecialchars($success) ?></span>
                </div>
            <?php endif; ?>
            
            <?php if ($show_debug && $debug_info): ?>
                <div class="debug-box">
                    <i class="fas fa-bug"></i>
                    <strong>🔍 Debug Information:</strong><br><br>
                    <?= $debug_info ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" id="loginForm">
                <div class="form-group">
                    <div class="input-group">
                        <i class="fas fa-user"></i>
                        <input type="text" id="username" name="username" placeholder="Username" required autofocus>
                    </div>
                </div>
                
                <div class="form-group">
                    <div class="input-group">
                        <i class="fas fa-lock"></i>
                        <input type="password" id="password" name="password" placeholder="Password" required>
                        <i class="fas fa-eye toggle-password" onclick="togglePassword()"></i>
                    </div>
                </div>
                
                <button type="submit" id="loginBtn">
                    <span>Login</span>
                    <i class="fas fa-arrow-right" style="margin-left: 8px;"></i>
                </button>
            </form>
            
            <div class="info-box">
                <div class="info-title">
                    <i class="fas fa-info-circle"></i>
                    <span>Akun yang Tersedia</span>
                </div>
                
                <?php
                // Query untuk mengambil hanya user dengan level 'user'
                $user_query = "SELECT username, level, password FROM pengguna WHERE level = 'user' AND status = 'aktif' LIMIT 1";
                $user_result = mysqli_query($koneksi, $user_query);
                $user_account = mysqli_fetch_assoc($user_result);
                
                if ($user_account):
                    // Cari password yang benar untuk user ini
                    $common_passwords = ['user123', 'user', 'password', '123456'];
                    $correct_password = '';
                    foreach ($common_passwords as $test_pass) {
                        if (md5($test_pass) == $user_account['password']) {
                            $correct_password = $test_pass;
                            break;
                        }
                    }
                    
                    if (empty($correct_password)) {
                        $correct_password = 'user123';
                    }
                ?>
                <div class="demo-account" onclick="fillCredentials('<?= htmlspecialchars($user_account['username']) ?>', '<?= $correct_password ?>')">
                    <div class="demo-info">
                        <div class="demo-username"><?= htmlspecialchars($user_account['username']) ?></div>
                        <div class="demo-role">User Biasa (Password: <?= $correct_password ?>)</div>
                    </div>
                    <span class="demo-badge badge-user">User</span>
                    <button type="button" class="fill-btn" onclick="event.stopPropagation(); fillCredentials('<?= htmlspecialchars($user_account['username']) ?>', '<?= $correct_password ?>')">
                        <i class="fas fa-fill-drip"></i> Isi
                    </button>
                </div>
                <?php else: ?>
                <div class="demo-account" onclick="fillCredentials('user', 'user123')">
                    <div class="demo-info">
                        <div class="demo-username">user</div>
                        <div class="demo-role">User Biasa (Password: user123)</div>
                    </div>
                    <span class="demo-badge badge-user">User</span>
                    <button type="button" class="fill-btn" onclick="event.stopPropagation(); fillCredentials('user', 'user123')">
                        <i class="fas fa-fill-drip"></i> Isi
                    </button>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="debug-link">
                <a href="?debug=1">
                    <i class="fas fa-bug"></i> Debug Mode
                </a>
                <?php if($show_debug): ?>
                <span style="color: #94a3b8; margin: 0 5px">|</span>
                <a href="?">
                    <i class="fas fa-times"></i> Tutup Debug
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.querySelector('.toggle-password');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        }
        
        function fillCredentials(username, password) {
            document.getElementById('username').value = username;
            document.getElementById('password').value = password;
            
            const usernameField = document.getElementById('username');
            const passwordField = document.getElementById('password');
            
            usernameField.style.borderColor = '#10b981';
            passwordField.style.borderColor = '#10b981';
            
            setTimeout(() => {
                usernameField.style.borderColor = '#e2e8f0';
                passwordField.style.borderColor = '#e2e8f0';
            }, 1000);
        }
        
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const btn = document.getElementById('loginBtn');
            const originalContent = btn.innerHTML;
            
            btn.innerHTML = '<span>Memproses</span><div class="loading"></div>';
            btn.disabled = true;
            
            setTimeout(() => {
                if (btn.disabled) {
                    btn.innerHTML = originalContent;
                    btn.disabled = false;
                }
            }, 3000);
        });
        
        const circles = document.querySelectorAll('.circle');
        circles.forEach(circle => {
            const size = Math.random() * 200 + 100;
            circle.style.width = `${size}px`;
            circle.style.height = `${size}px`;
            circle.style.top = `${Math.random() * 100}%`;
            circle.style.left = `${Math.random() * 100}%`;
            circle.style.animationDuration = `${Math.random() * 20 + 15}s`;
            circle.style.animationDelay = `${Math.random() * 5}s`;
        });
        
        const inputs = document.querySelectorAll('input');
        inputs.forEach(input => {
            input.addEventListener('focus', () => {
                const errorDiv = document.querySelector('.error-message');
                if (errorDiv) {
                    errorDiv.style.display = 'none';
                }
            });
        });
    </script>
</body>
</html>