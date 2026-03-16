<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['id_user']) || $_SESSION['role'] == 'admin') {
    header("Location: ../login.php");
    exit();
}

// Ambil parameter pencarian
$search = isset($_GET['search']) ? $_GET['search'] : '';
$kategori = isset($_GET['kategori']) ? $_GET['kategori'] : '';

// Query pencarian buku
$query = "SELECT b.*, l.nama_rak, l.nama_lemari 
          FROM buku b 
          LEFT JOIN lokasi_buku l ON b.id_lokasi = l.id_lokasi 
          WHERE 1=1";

if (!empty($search)) {
    $search = mysqli_real_escape_string($conn, $search);
    $query .= " AND (b.judul LIKE '%$search%' 
                     OR b.pengarang LIKE '%$search%' 
                     OR b.no_induk LIKE '%$search%'
                     OR b.kategori LIKE '%$search%')";
}

if (!empty($kategori)) {
    $kategori = mysqli_real_escape_string($conn, $kategori);
    $query .= " AND b.kategori = '$kategori'";
}

$query .= " ORDER BY b.judul ASC";

$buku = mysqli_query($conn, $query);

// Ambil daftar kategori unik
$kategori_list = mysqli_query($conn, "SELECT DISTINCT kategori FROM buku WHERE kategori IS NOT NULL ORDER BY kategori");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cari Buku - Perpustakaan</title>
        <link rel="stylesheet" href="assets/css/style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            display: flex;
            background: #f4f6f9;
        }
        
        .sidebar {
            width: 250px;
            background: #2c3e50;
            color: white;
            position: fixed;
            height: 100vh;
        }
        
        .sidebar-header {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid #34495e;
        }
        
        .sidebar-menu {
            padding: 20px 0;
        }
        
        .menu-item {
            padding: 12px 20px;
            display: flex;
            align-items: center;
            color: #ecf0f1;
            text-decoration: none;
        }
        
        .menu-item:hover, .menu-item.active {
            background: #34495e;
        }
        
        .main-content {
            flex: 1;
            margin-left: 250px;
            padding: 20px;
        }
        
        .header {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .search-section {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .search-form {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .search-input {
            flex: 2;
            min-width: 250px;
            padding: 12px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 16px;
        }
        
        .search-input:focus {
            outline: none;
            border-color: #3498db;
        }
        
        .kategori-select {
            flex: 1;
            min-width: 150px;
            padding: 12px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 16px;
            background: white;
        }
        
        .btn-search {
            padding: 12px 30px;
            background: #3498db;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
        }
        
        .btn-search:hover {
            background: #2980b9;
        }
        
        .btn-reset {
            padding: 12px 30px;
            background: #95a5a6;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            text-decoration: none;
            display: inline-block;
        }
        
        .book-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }
        
        .book-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        
        .book-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }
        
        .book-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px;
        }
        
        .book-header h3 {
            font-size: 18px;
            margin-bottom: 5px;
        }
        
        .book-header p {
            font-size: 13px;
            opacity: 0.9;
        }
        
        .book-body {
            padding: 15px;
        }
        
        .book-info {
            margin-bottom: 10px;
            font-size: 14px;
        }
        
        .book-info i {
            width: 20px;
            color: #666;
        }
        
        .book-status {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-top: 10px;
        }
        
        .status-tersedia {
            background: #d4edda;
            color: #155724;
        }
        
        .status-dipinjam {
            background: #fff3cd;
            color: #856404;
        }
        
        .book-location {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 5px;
            margin-top: 10px;
            font-size: 13px;
            color: #666;
        }
        
        .btn-pinjam {
            display: block;
            width: 100%;
            padding: 10px;
            background: #27ae60;
            color: white;
            text-align: center;
            text-decoration: none;
            border: none;
            border-radius: 5px;
            margin-top: 15px;
            cursor: pointer;
            font-size: 14px;
        }
        
        .btn-pinjam:hover {
            background: #219a52;
        }
        
        .btn-pinjam:disabled {
            background: #95a5a6;
            cursor: not-allowed;
        }
        
        .result-count {
            margin-bottom: 15px;
            color: #666;
        }
        
        .no-results {
            text-align: center;
            padding: 50px;
            background: white;
            border-radius: 10px;
            color: #666;
        }
        
        .no-results i {
            font-size: 50px;
            color: #ddd;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header">
            <h3>Perpustakaan Kampus</h3>
            <p><?php echo $_SESSION['role'] == 'mahasiswa' ? 'Mahasiswa' : 'Dosen'; ?></p>
        </div>
        
        <div class="sidebar-menu">
            <a href="dashboard.php" class="menu-item">📊 Dashboard</a>
            <a href="cari_buku.php" class="menu-item active">🔍 Cari Buku</a>
            <a href="pinjam_buku.php" class="menu-item">📖 Pinjam Buku</a>
            <a href="riwayat.php" class="menu-item">📜 Riwayat</a>
        </div>
    </div>
    
    <div class="main-content">
        <div class="header">
            <h1>Cari Buku</h1>
            <div>
                <span><?php echo $_SESSION['nama']; ?></span>
                <a href="../logout.php" style="margin-left: 20px; color: #e74c3c;">Logout</a>
            </div>
        </div>
        
        <div class="search-section">
            <form method="GET" action="" class="search-form">
                <input type="text" name="search" class="search-input" 
                       placeholder="Cari judul, pengarang, atau kata kunci..." 
                       value="<?php echo htmlspecialchars($search); ?>">
                
                <select name="kategori" class="kategori-select">
                    <option value="">Semua Kategori</option>
                    <?php while ($kat = mysqli_fetch_assoc($kategori_list)): ?>
                    <option value="<?php echo $kat['kategori']; ?>" 
                        <?php echo $kategori == $kat['kategori'] ? 'selected' : ''; ?>>
                        <?php echo $kat['kategori']; ?>
                    </option>
                    <?php endwhile; ?>
                </select>
                
                <button type="submit" class="btn-search">Cari</button>
                <a href="cari_buku.php" class="btn-reset">Reset</a>
            </form>
        </div>
        
        <div class="result-count">
            Ditemukan <?php echo mysqli_num_rows($buku); ?> buku
        </div>
        
        <?php if (mysqli_num_rows($buku) > 0): ?>
        <div class="book-grid">
            <?php while ($row = mysqli_fetch_assoc($buku)): ?>
            <div class="book-card">
                <div class="book-header">
                    <h3><?php echo $row['judul']; ?></h3>
                    <p><?php echo $row['pengarang'] ?: '-'; ?></p>
                </div>
                <div class="book-body">
                    <div class="book-info">
                        <i>📌</i> No. Induk: <?php echo $row['no_induk']; ?>
                    </div>
                    <div class="book-info">
                        <i>📂</i> Kategori: <?php echo $row['kategori'] ?: '-'; ?>
                    </div>
                    <div class="book-info">
                        <i>📅</i> Tahun: <?php echo $row['tahun_terbit'] ?: '-'; ?>
                    </div>
                    
                    <?php if ($row['nama_rak']): ?>
                    <div class="book-location">
                        <i>📍</i> Lokasi: <?php echo $row['nama_rak'] . ' - ' . $row['nama_lemari']; ?>
                    </div>
                    <?php endif; ?>
                    
                    <span class="book-status <?php echo $row['status'] == 'tersedia' ? 'status-tersedia' : 'status-dipinjam'; ?>">
                        <?php echo $row['status'] == 'tersedia' ? '✓ Tersedia' : '✗ Dipinjam'; ?>
                    </span>
                    
                    <?php if ($row['status'] == 'tersedia'): ?>
                    <a href="pinjam_buku.php?pinjam=<?php echo $row['id_buku']; ?>" class="btn-pinjam">
                        Pinjam Buku
                    </a>
                    <?php else: ?>
                    <button class="btn-pinjam" disabled>Tidak Tersedia</button>
                    <?php endif; ?>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
        <?php else: ?>
        <div class="no-results">
            <div>🔍</div>
            <h3>Tidak ada buku ditemukan</h3>
            <p>Coba gunakan kata kunci atau kategori yang berbeda</p>
        </div>
        <?php endif; ?>
    </div>

        <script src="/assets/js/script.js"></script>
</body>
</html>