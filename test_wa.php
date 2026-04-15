<?php
function sendWA($no_hp, $pesan) {
    $no_hp = preg_replace('/^0/', '62', $no_hp);
    
    $curl = curl_init();
    curl_setopt_array($curl, array(
        CURLOPT_URL => 'https://api.fonnte.com/send',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => array(
            'target' => $no_hp,
            'message' => $pesan,
        ),
        CURLOPT_HTTPHEADER => array(
            'Authorization: YOUR_REAL_TOKEN_HERE' // Ganti dengan token asli
        ),
    ));
    
    $response = curl_exec($curl);
    $error = curl_error($curl);
    curl_close($curl);
    
    echo "Response: " . $response . "\n";
    if ($error) echo "Error: " . $error . "\n";
}

// Test dengan nomor Anda
sendWA("08123456789", "Test notifikasi dari sistem");
?>