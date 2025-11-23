<?php
// inventory_list.php - Tampilan Data Berkas Inventory (Admin Only)
require_once 'config.php';
requireAdmin();

$success = '';
$error = '';

// Handle delete
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_id'])) {
    $delete_id = $_POST['delete_id'];
    
    try {
        $pdo->beginTransaction();

        // 1. Dapatkan informasi berkas sebelum dihapus
        $stmt = $pdo->prepare("SELECT * FROM berkas_inventory WHERE id = ?");
        $stmt->execute([$delete_id]);
        $berkas_data = $stmt->fetch();

        if (!$berkas_data) {
            $error = 'Data berkas tidak ditemukan!';
        } else {
            // Check if berkas is being borrowed
            if ($berkas_data['status'] == 'dipinjam') {
                $error = 'Tidak dapat menghapus berkas yang sedang dipinjam!';
            } else {
                // 2. Catat ke log_penghapusan
                $stmt = $pdo->prepare("INSERT INTO log_penghapusan (berkas_id, no_dosir, nama_peserta, no_rak, no_box, deleted_by, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
                $stmt->execute([
                    $berkas_data['id'],
                    $berkas_data['no_dosir'],
                    $berkas_data['nama_peserta'],
                    $berkas_data['no_rak'],
                    $berkas_data['no_box'],
                    $_SESSION['user_id']
                ]);

                // 3. Hapus berkas dari tabel inventory
                $stmt = $pdo->prepare("DELETE FROM berkas_inventory WHERE id = ?");
                $stmt->execute([$delete_id]);
                
                $success = 'Data berkas berhasil dihapus dan dicatat ke log!';
            }
        }
        $pdo->commit();

    } catch(PDOException $e) {
        $pdo->rollBack();
        $error = 'Terjadi kesalahan saat menghapus: ' . $e->getMessage();
    }
}

// Search functionality
$search = $_GET['search'] ?? '';
$filter_rak = $_GET['filter_rak'] ?? '';
$filter_box = $_GET['filter_box'] ?? '';
$filter_status = $_GET['filter_status'] ?? '';

$where_clauses = [];
$params = [];

if (!empty($search)) {
    $where_clauses[] = "(no_dosir LIKE ? OR nama_peserta LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($filter_rak)) {
    $where_clauses[] = "no_rak = ?";
    $params[] = $filter_rak;
}

if (!empty($filter_box)) {
    $where_clauses[] = "no_box = ?";
    $params[] = $filter_box;
}

if (!empty($filter_status)) {
    $where_clauses[] = "status = ?";
    $params[] = $filter_status;
}

$where_sql = count($where_clauses) > 0 ? "WHERE " . implode(" AND ", $where_clauses) : "";
$sql = "SELECT * FROM berkas_inventory " . $where_sql . " ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$inventory_data = $stmt->fetchAll();

// Fetch unique Rak and Box numbers for filters
$rak_list = $pdo->query("SELECT DISTINCT no_rak FROM berkas_inventory ORDER BY no_rak")->fetchAll(PDO::FETCH_COLUMN);
$box_list = $pdo->query("SELECT DISTINCT no_box FROM berkas_inventory ORDER BY no_box")->fetchAll(PDO::FETCH_COLUMN);
$status_list = ['tersedia', 'dipinjam'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Berkas Inventory</title>
    <style>
        /* CSS yang sama dengan file lainnya */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f6fa;
            min-height: 100vh;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .nav {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 20px;
        }
        
        .logo {
            font-size: 24px;
            font-weight: bold;
        }
        
        .nav-menu {
            display: flex;
            gap: 20px;
            align-items: center;
        }
        
        .nav-menu a {
            color: white;
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 5px;
            transition: background 0.3s;
        }
        
        .nav-menu a:hover {
            background: rgba(255,255,255,0.2);
        }
        
        .user-info {
            color: rgba(255,255,255,0.9);
            font-size: 14px;
        }
        
        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            padding: 30px;
            margin-bottom: 20px;
        }
        
        .card h1 {
            color: #333;
            font-size: 28px;
            margin-bottom: 10px;
        }
        
        .card > p {
            color: #666;
            margin-bottom: 30px;
            font-size: 16px;
        }
        
        .search-controls {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .search-controls input, .search-controls select, .search-controls button {
            padding: 12px;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        
        .search-controls input:focus, .search-controls select:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .search-controls input {
            flex: 1;
            min-width: 200px;
        }
        
        .search-controls button {
            background: #667eea;
            color: white;
            border: none;
            cursor: pointer;
        }
        
        .search-controls .btn-success {
            background-color: #28a745;
        }
        
        .message {
            padding: 15px;
            border-radius: 10px;
            margin: 20px 0;
            font-weight: 500;
        }
        
        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .table-container {
            overflow-x: auto;
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        .data-table th, .data-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #e1e5e9;
        }
        
        .data-table th {
            background-color: #f8f9fa;
            font-weight: 600;
            color: #555;
        }
        
        .data-table tr:hover {
            background-color: #f1f2f6;
        }
        
        .status-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: bold;
            color: white;
        }
        
        .status-tersedia {
            background-color: #28a745;
        }
        
        .status-dipinjam {
            background-color: #dc3545;
        }
        
        .table-actions .btn {
            padding: 8px 12px;
            text-decoration: none;
            border-radius: 5px;
            font-size: 14px;
            margin-right: 5px;
        }
        
        .btn-warning {
            background-color: #ffc107;
            color: black;
            border: none;
        }
        
        .btn-danger {
            background-color: #dc3545;
            color: white;
            border: none;
        }
        
        .no-data {
            text-align: center;
            padding: 40px;
            color: #777;
        }
        
        @media (max-width: 768px) {
            .nav {
                flex-direction: column;
                gap: 10px;
            }
            
            .nav-menu {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .search-controls {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="nav">
            <div class="logo">Sistem Pencatatan Berkas Dosir</div>
            <div class="nav-menu">
                <?php if (isAdmin()): ?>
                    <a href="inventory_input.php">Input Berkas</a>
                    <a href="inventory_list.php">Data Berkas</a>
                    <a href="data_pinjaman.php">Data Pinjaman</a>
                    <a href="check_dosir.php">Cari Berkas</a>
                    <a href="log_penghapusan.php">Log Penghapusan</a>
                <?php else: ?>
                    <a href="dashboard.php">Dashboard</a>
                    <a href="check_dosir.php">Cari & Pinjam Berkas</a>
                    <a href="data_pinjaman.php">Data Pinjaman</a>
                <?php endif; ?>
                <div class="user-info">
                    <?php echo htmlspecialchars($_SESSION['nama']); ?> (<?php echo ucfirst($_SESSION['role']); ?>)
                </div>
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </div>
    
    <div class="container">
        <div class="card">
            <h1>Data Berkas Inventory</h1>
            <p>Kelola dan lihat daftar seluruh berkas dosir yang tersedia.</p>
            
            <?php if ($success): ?>
                <div class="message success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="message error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <form method="GET" action="inventory_list.php" class="search-controls">
                <input type="text" name="search" placeholder="Cari No. Dosir / Nama Peserta" value="<?php echo htmlspecialchars($search); ?>">
                <select name="filter_rak">
                    <option value="">Semua Rak</option>
                    <?php foreach ($rak_list as $rak): ?>
                        <option value="<?php echo htmlspecialchars($rak); ?>" <?php echo $filter_rak == $rak ? 'selected' : ''; ?>>Rak <?php echo htmlspecialchars($rak); ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="filter_box">
                    <option value="">Semua Box</option>
                    <?php foreach ($box_list as $box): ?>
                        <option value="<?php echo htmlspecialchars($box); ?>" <?php echo $filter_box == $box ? 'selected' : ''; ?>>Box <?php echo htmlspecialchars($box); ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="filter_status">
                    <option value="">Semua Status</option>
                    <?php foreach ($status_list as $status): ?>
                        <option value="<?php echo htmlspecialchars($status); ?>" <?php echo $filter_status == $status ? 'selected' : ''; ?>>
                            <?php echo ucfirst($status); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit">Filter</button>
                <a href="inventory_input.php" class="btn btn-success" style="text-decoration:none; color:white;">+ Tambah Berkas</a>
            </form>
            
            <?php if ($inventory_data): ?>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>No. Dosir</th>
                                <th>Nama Peserta</th>
                                <th>No. Rak</th>
                                <th>No. Box</th>
                                <th>Status</th>
                                <th>Tanggal Ditambahkan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no = 1; ?>
                            <?php foreach ($inventory_data as $item): ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td><?php echo htmlspecialchars($item['no_dosir']); ?></td>
                                    <td><?php echo htmlspecialchars($item['nama_peserta']); ?></td>
                                    <td><?php echo htmlspecialchars($item['no_rak']); ?></td>
                                    <td><?php echo htmlspecialchars($item['no_box']); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo strtolower($item['status']); ?>">
                                            <?php echo ucfirst($item['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('d-m-Y', strtotime($item['created_at'])); ?></td>
                                    <td class="table-actions">
                                        <a href="inventory_input.php?edit=<?php echo $item['id']; ?>" class="btn btn-warning btn-sm">Edit</a>
                                        <?php if ($item['status'] == 'tersedia'): ?>
                                            <form method="POST" style="display: inline;" 
                                                  onsubmit="return confirm('Apakah Anda yakin ingin menghapus berkas ini?')">
                                                <input type="hidden" name="delete_id" value="<?php echo $item['id']; ?>">
                                                <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="no-data">
                    <h3>Tidak ada data berkas yang ditemukan</h3>
                    <p>Silakan tambah data berkas baru atau ubah kriteria pencarian</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>