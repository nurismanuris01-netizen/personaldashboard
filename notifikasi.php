<?php
// =============================================
// FILE: notifikasi.php (LENGKAP DENGAN WA)
// =============================================

error_reporting(E_ALL);
ini_set('display_errors', 1);

$host = "localhost";
$user = "root";
$pass = "";
$db = "personal_dashboard";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}

// =============================================
// FUNGSI KIRIM WA VIA FONNTE (GRATIS)
// =============================================
function sendWA($no_hp, $judul, $pesan, $deadline) {
    // Format nomor HP (hapus 0 di awal, tambah 62)
    $no_hp = preg_replace('/^0/', '62', $no_hp);
    
    // Format pesan
    $message = "*🔔 $judul*\n\n";
    $message .= "$pesan\n\n";
    $message .= "📅 Deadline: " . date('d/m/Y', strtotime($deadline)) . "\n";
    $message .= "⏰ Waktu: " . date('H:i') . "\n\n";
    $message .= "📌 *Personal Dashboard*\n";
    $message .= "Jangan lupa selesaikan tugas tepat waktu!";
    
    $curl = curl_init();
    curl_setopt_array($curl, array(
        CURLOPT_URL => 'https://api.fonnte.com/send',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => array(
            'target' => $no_hp,
            'message' => $message,
        ),
        CURLOPT_HTTPHEADER => array(
          'Authorization: TOOLONG_xxxxxxxxxxxxx' // Token asli dari Fonnte
        ),
    ));
    
    $response = curl_exec($curl);
    curl_close($curl);
    
    return $response;
}

// =============================================
// CEK DAN BUAT TABEL
// =============================================

$conn->query("CREATE TABLE IF NOT EXISTS notifikasi (
    id int(11) NOT NULL AUTO_INCREMENT,
    id_user int(11) NOT NULL,
    id_tugas int(11) NOT NULL,
    judul varchar(100) NOT NULL,
    pesan text NOT NULL,
    status enum('belum_dibaca','dibaca') DEFAULT 'belum_dibaca',
    wa_terkirim int(11) DEFAULT 0,
    created_at datetime DEFAULT CURRENT_TIMESTAMP,
    dibaca_pada datetime DEFAULT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS pengingat_log (
    id int(11) NOT NULL AUTO_INCREMENT,
    id_tugas int(11) NOT NULL,
    h_minus int(11) NOT NULL,
    created_at datetime DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Cek kolom deadline_time
$conn->query("ALTER TABLE tugas ADD COLUMN IF NOT EXISTS deadline_time TIME DEFAULT NULL");
$conn->query("ALTER TABLE pengguna ADD COLUMN IF NOT EXISTS no_hp varchar(20) DEFAULT NULL");

// =============================================
// PROSES KIRIM NOTIFIKASI
// =============================================

$today = date('Y-m-d');
$pesan_hasil = [];
$wa_terkirim = 0;

$sql = "SELECT 
            t.id,
            t.id_user,
            t.tugas,
            t.deadline,
            t.deadline_time,
            u.nama_lengkap,
            u.no_hp,
            DATEDIFF(t.deadline, '$today') AS hari_tersisa
        FROM tugas t
        JOIN pengguna u ON t.id_user = u.id
        LEFT JOIN pengingat_log p ON p.id_tugas = t.id AND p.h_minus = DATEDIFF(t.deadline, '$today')
        WHERE t.status = 'belum'
          AND t.deadline >= '$today'
          AND DATEDIFF(t.deadline, '$today') IN (3, 2, 1, 0)
          AND p.id IS NULL";

$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $id_tugas = (int)$row['id'];
        $id_user = (int)$row['id_user'];
        $tugas = $row['tugas'];
        $deadline = $row['deadline'];
        $no_hp = $row['no_hp'];
        $hari_tersisa = (int)$row['hari_tersisa'];
        
        switch ($hari_tersisa) {
            case 3:
                $judul = "📌 3 Hari Lagi";
                $pesan = "Tugas '$tugas' deadline 3 hari lagi. Siapkan dari sekarang!";
                break;
            case 2:
                $judul = "⚠️ 2 Hari Lagi";
                $pesan = "Tugas '$tugas' deadline 2 hari lagi. Jangan lupa dikerjakan!";
                break;
            case 1:
                $judul = "⏰ Besok Deadline!";
                $pesan = "Tugas '$tugas' DEADLINE BESOK. Selesaikan hari ini!";
                break;
            default:
                $judul = "🚨 Hari Ini Deadline!";
                $pesan = "Tugas '$tugas' DEADLINE HARI INI. Segera submit!";
                break;
        }
        
        // Simpan ke tabel notifikasi
        $stmt = $conn->prepare("INSERT INTO notifikasi (id_user, id_tugas, judul, pesan, status, created_at) VALUES (?, ?, ?, ?, 'belum_dibaca', NOW())");
        $stmt->bind_param("iiss", $id_user, $id_tugas, $judul, $pesan);
        $stmt->execute();
        $stmt->close();
        
        // Kirim WA jika nomor HP ada
        if (!empty($no_hp)) {
            $wa_result = sendWA($no_hp, $judul, $pesan, $deadline);
            $conn->query("UPDATE notifikasi SET wa_terkirim = 1 WHERE id_user = $id_user AND id_tugas = $id_tugas ORDER BY id DESC LIMIT 1");
            $wa_terkirim++;
        }
        
        // Simpan ke pengingat_log
        $stmt2 = $conn->prepare("INSERT INTO pengingat_log (id_tugas, h_minus) VALUES (?, ?)");
        $stmt2->bind_param("ii", $id_tugas, $hari_tersisa);
        $stmt2->execute();
        $stmt2->close();
        
        $pesan_hasil[] = "✅ $tugas (H-$hari_tersisa) - WA: " . ($no_hp ? "Terkirim" : "No HP kosong");
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifikasi Tugas + WA</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
        }
        .card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }
        h1 { color: #333; margin-bottom: 10px; }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 10px; margin-bottom: 20px; border-left: 5px solid #28a745; }
        .info { background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 10px; margin-bottom: 20px; border-left: 5px solid #17a2b8; }
        .btn {
            display: inline-block;
            padding: 12px 25px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            text-decoration: none;
            border-radius: 50px;
            margin-top: 15px;
        }
        .cron-box {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            font-family: monospace;
            margin-top: 15px;
            border: 1px solid #ddd;
        }
    </style>
</head>
<body>

    <div class="container">
        <div class="card">
            <h1>🔔 Sistem Notifikasi + WhatsApp</h1>
            
            <?php if (!empty($pesan_hasil)): ?>
                <div class="success">
                    <strong>✅ <?php echo count($pesan_hasil); ?> notifikasi terkirim!</strong><br>
                    📱 WA terkirim: <?php echo $wa_terkirim; ?> pesan<br><br>
                    <?php foreach ($pesan_hasil as $p): ?>
                        <?php echo $p; ?><br>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="info">
                    📭 Tidak ada tugas yang perlu diingatkan saat ini.
                </div>
            <?php endif; ?>
            
            <a href="user.php" class="btn">← Kembali ke Dashboard</a>
            <a href="notifikasi.php" class="btn" style="background: linear-gradient(135deg, #28a745, #20c997); margin-left: 10px;">🔄 Cek Lagi</a>
        </div>
        
        <div class="card">
            <h2>📋 Cara Setup</h2>
            <p>1. Daftar di <a href="https://fonnte.com" target="_blank">Fonnte.com</a> (gratis)</p>
            <p>2. Ambil API Token dan ganti <code>YOUR_API_TOKEN_HERE</code></p>
            <p>3. Pastikan user mengisi nomor HP di profil</p>
            <p>4. Jalankan file ini setiap hari jam 08:00 via cron job</p>
            
            <div class="cron-box">
                # Windows Task Scheduler<br>
                "C:\xampp\php\php.exe" -f "C:\xampp\htdocs\personaldashboard\notifikasi.php"
            </div>
        </div>
    </div>
</body>
</html>
<?php $conn->close(); ?>