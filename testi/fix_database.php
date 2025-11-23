<?php
// fix_database.php - Script untuk memperbaiki masalah database
require_once 'config.php';

// Set headers untuk mencegah caching halaman
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Wed, 11 Jan 1984 05:00:00 GMT");

echo "<h2>Database Fix Script</h2>";
echo "<p>Memperbaiki struktur database dan data yang bermasalah...</p><br>";

try {
    // 1. Pastikan kolom tanggal_pengembalian ada di tabel pinjaman_dosir
    echo "1. Memeriksa struktur tabel pinjaman_dosir...<br>";
    
    $stmt = $pdo->prepare("SHOW COLUMNS FROM pinjaman_dosir LIKE 'tanggal_pengembalian'");
    $stmt->execute();
    $column_exists = $stmt->fetch();
    
    if (!$column_exists) {
        echo "   - Menambahkan kolom tanggal_pengembalian...<br>";
        $pdo->exec("ALTER TABLE pinjaman_dosir ADD COLUMN tanggal_pengembalian DATE NULL AFTER tanggal_peminjaman");
        echo "   ✅ Kolom tanggal_pengembalian berhasil ditambahkan.<br>";
    } else {
        echo "   ✅ Kolom tanggal_pengembalian sudah ada.<br>";
    }
    
    // 2. Pastikan kolom berkas_id ada
    echo "<br>2. Memeriksa kolom berkas_id...<br>";
    
    $stmt = $pdo->prepare("SHOW COLUMNS FROM pinjaman_dosir LIKE 'berkas_id'");
    $stmt->execute();
    $berkas_id_exists = $stmt->fetch();
    
    if (!$berkas_id_exists) {
        echo "   - Menambahkan kolom berkas_id...<br>";
        $pdo->exec("ALTER TABLE pinjaman_dosir ADD COLUMN berkas_id INT NULL AFTER id");
        echo "   ✅ Kolom berkas_id berhasil ditambahkan.<br>";
    } else {
        echo "   ✅ Kolom berkas_id sudah ada.<br>";
    }

    // 3. Memastikan semua data pinjaman yang lama memiliki berkas_id
    echo "<br>3. Menghubungkan data lama dengan tabel berkas_inventory...<br>";
    $stmt = $pdo->query("SELECT * FROM pinjaman_dosir WHERE berkas_id IS NULL");
    $old_loans = $stmt->fetchAll();
    
    $updated_count = 0;
    foreach ($old_loans as $loan) {
        $stmt = $pdo->prepare("SELECT id FROM berkas_inventory WHERE no_dosir = ? LIMIT 1");
        $stmt->execute([$loan['no_dosir']]);
        $berkas = $stmt->fetch();
        
        if ($berkas) {
            $stmt = $pdo->prepare("UPDATE pinjaman_dosir SET berkas_id = ? WHERE id = ?");
            $stmt->execute([$berkas['id'], $loan['id']]);
            $updated_count++;
        }
    }
    
    echo "   ✅ $updated_count data peminjaman lama berhasil dihubungkan dengan berkas_id.<br>";
    
    // 4. Memastikan semua berkas yang sedang dipinjam memiliki status 'dipinjam'
    echo "<br>4. Memastikan status berkas yang sedang dipinjam...<br>";
    $stmt = $pdo->query("SELECT DISTINCT berkas_id FROM pinjaman_dosir WHERE status = 'dipinjam'");
    $borrowed_ids = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);

    if (count($borrowed_ids) > 0) {
        $placeholders = implode(',', array_fill(0, count($borrowed_ids), '?'));
        $stmt = $pdo->prepare("UPDATE berkas_inventory SET status = 'dipinjam' WHERE id IN ($placeholders)");
        $stmt->execute($borrowed_ids);
        echo "   ✅ Status " . $stmt->rowCount() . " berkas berhasil diperbarui menjadi 'dipinjam'.<br>";
    } else {
        echo "   ✅ Tidak ada berkas yang perlu diperbarui statusnya.<br>";
    }
    
    echo "<br><hr><br><div style='background: #e3f2fd; padding: 15px; border-radius: 8px; color: #0d47a1; border: 1px solid #90caf9; margin: 20px 0;'>";
    echo "<h3>✅ Perbaikan Selesai!</h3>";
    echo "<p>Semua skrip perbaikan telah dijalankan dengan sukses. Struktur database dan data telah disesuaikan.</p>";
    echo "<a href='dashboard.php' style='display: inline-block; margin-top: 15px; background: #667eea; color: white; padding: 12px 25px; text-decoration: none; border-radius: 5px;'>Kembali ke Dashboard</a>";
    echo "<a href='data_pinjaman.php' style='display: inline-block; margin-top: 15px; background: #667eea; color: white; padding: 12px 25px; text-decoration: none; border-radius: 5px;'>Lihat Data Berkas</a>";
    echo "</div>";
    
} catch(Exception $e) {
    echo "<div style='background: #f8d7da; padding: 15px; border-radius: 8px; color: #721c24; border: 1px solid #f5c6cb; margin: 20px 0;'>";
    echo "<h3>❌ Error:</h3>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Fix - Sistem Pencatatan Berkas Dosir</title>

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
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
        }
        
        h1, h2, h3 {
            color: #333;
        }
        
        p, li {
            color: #555;
        }
    </style>
</head>
<body>
    <div class="container">
        </div>
</body>
</html>