<?php
require_once 'config.php';

// Set headers untuk mencegah caching halaman
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Wed, 11 Jan 1984 05:00:00 GMT");

try {
    echo "<h2>Proses Perbaikan Database</h2>";
    
    // Check if the 'jenis_berkas' column exists
    $stmt = $pdo->prepare("SHOW COLUMNS FROM berkas_inventory LIKE 'jenis_berkas'");
    $stmt->execute();
    $column_exists = $stmt->fetch();

    if ($column_exists) {
        echo "<p>Menghapus kolom 'jenis_berkas'...</p>";
        $pdo->exec("ALTER TABLE berkas_inventory DROP COLUMN jenis_berkas");
        echo "<p style='color: green; font-weight: bold;'>✅ Kolom 'jenis_berkas' berhasil dihapus.</p>";
    } else {
        echo "<p style='color: orange; font-weight: bold;'>Kolom 'jenis_berkas' sudah tidak ada. Tidak ada tindakan yang diperlukan.</p>";
    }

} catch(PDOException $e) {
    echo "<p style='color: red; font-weight: bold;'>❌ Gagal menghapus kolom: " . $e->getMessage() . "</p>";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perbaikan Database - Sistem Dosir</title>

    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
</head>
<body>

</body>
</html>