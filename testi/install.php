<?php
// install.php - Auto Setup Database
$host = 'localhost';
$dbname = 'sistem_dosir';
$username = 'root';
$password = '';



try {
    // Connect to MySQL server (without database)
    $pdo_server = new PDO("mysql:host=$host;charset=utf8", $username, $password);
    $pdo_server->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create database if not exists
    $pdo_server->exec("CREATE DATABASE IF NOT EXISTS $dbname");
    echo "✅ Database '$dbname' berhasil dibuat atau sudah ada.<br>";
    
    // Connect to the specific database
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create users table
    $sql_users = "
    CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
        nama VARCHAR(100) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql_users);
    echo "✅ Tabel 'users' berhasil dibuat.<br>";
    
    // Create pinjaman_dosir table
    $sql_pinjaman = "
    CREATE TABLE IF NOT EXISTS pinjaman_dosir (
        id INT AUTO_INCREMENT PRIMARY KEY,
        berkas_id INT,
        no_dosir VARCHAR(50) NOT NULL,
        nama_peminjam VARCHAR(100) NOT NULL,
        tanggal_peminjaman DATE NOT NULL,
        tanggal_pengembalian DATE NULL,
        nama_pencatat VARCHAR(100) NOT NULL,
        status ENUM('dipinjam', 'dikembalikan') NOT NULL DEFAULT 'dipinjam',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql_pinjaman);
    echo "✅ Tabel 'pinjaman_dosir' berhasil dibuat.<br>";

    // Create berkas_inventory table
    $sql_inventory = "
    CREATE TABLE IF NOT EXISTS berkas_inventory (
        id INT AUTO_INCREMENT PRIMARY KEY,
        no_dosir VARCHAR(50) NOT NULL UNIQUE,
        nama_peserta VARCHAR(100) NOT NULL,
        no_rak VARCHAR(20) NOT NULL,
        no_box VARCHAR(20) NOT NULL,
        status ENUM('tersedia', 'dipinjam') NOT NULL DEFAULT 'tersedia',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql_inventory);
    echo "✅ Tabel 'berkas_inventory' berhasil dibuat.<br>";
    
    // Create log_penghapusan table
    $sql_log_penghapusan = "
    CREATE TABLE IF NOT EXISTS log_penghapusan (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tanggal_hapus DATETIME NOT NULL,
        user_hapus VARCHAR(100) NOT NULL,
        jenis_data VARCHAR(50) NOT NULL,
        data_terhapus JSON NOT NULL,
        alasan_hapus TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql_log_penghapusan);
    echo "✅ Tabel 'log_penghapusan' berhasil dibuat.<br>";

    // Insert a default admin user if not exists
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'admin'");
    $stmt->execute();
    if ($stmt->fetchColumn() == 0) {
        $hashed_password = password_hash('123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, password, role, nama) VALUES ('admin', ?, 'admin', 'Administrator')");
        $stmt->execute([$hashed_password]);
        echo "✅ User 'admin' dengan password '123' berhasil ditambahkan.<br>";
    } else {
        echo "✅ User 'admin' sudah ada.<br>";
    }
    
    echo "<br><hr>";
    echo "<h3>🎉 Setup Selesai!</h3>";
    echo "<p>Database dan tabel telah berhasil diatur. Anda sekarang dapat <a href='index.php'>login</a> ke sistem.</p>";

} catch(PDOException $e) {
    echo "❌ Gagal membuat database atau tabel: " . $e->getMessage() . "<br>";
    echo "<ul>";
    echo "<li>Pastikan service MySQL Anda berjalan</li>";
    echo "<li>Periksa username dan password database di config.php</li>";
    echo "<li>Pastikan port MySQL tidak terblokir</li>";
    echo "</ul>";
    echo "</div>";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Database - Sistem Pencatatan Berkas Dosir</title>

    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">

    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            margin: 0;
            padding: 20px;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
        }
        
        h1 {
            color: #333;
            text-align: center;
            margin-bottom: 20px;
        }
        
        h3 {
            color: #333;
            text-align: center;
            margin-top: 20px;
        }
        
        p, li {
            color: #555;
            line-height: 1.6;
        }
        
        hr {
            border: none;
            border-top: 1px solid #ddd;
            margin: 20px 0;
        }

        a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }
        
        a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        </div>
</body>
</html>