<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Tambah lokasi
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah'])) {
    $nama_rak = mysqli_real_escape_string($conn, $_POST['nama_rak']);
    $nama_lemari = mysqli_real_escape_string($conn, $_POST['nama_lemari']);
    $keterangan = mysqli_real_escape_string($conn, $_POST['keterangan']);
    
    $query = "INSERT INTO lokasi_buku (nama_rak, nama_lemari, keterangan) 
              VALUES ('$nama_rak', '$nama_lemari', '$keterangan')";
    
    if (mysqli_query($conn, $query)) {
        $success = "Lokasi berhasil ditambahkan!";
    } else {
        $error = "Gagal menambah lokasi: " . mysqli_error($conn);
    }
}

// Hapus lokasi
if (isset($_GET['hapus'])) {
    $id = mysqli_real_escape_string($conn, $_GET['hapus']);
    
    // Cek apakah lokasi masih digunakan
    $cek = mysqli_query($conn, "SELECT * FROM buku WHERE id_lokasi = $id");
    if (mysqli_num_rows($cek) > 0) {
        $error = "Lokasi tidak bisa dihapus karena masih digunakan oleh buku!";
    } else {
        mysqli_query($conn, "DELETE FROM lokasi_buku WHERE id_lokasi = $id");
        $success = "Lokasi berhasil dihapus!";
    }
}

// Ambil data lokasi
$lokasi = mysqli_query($conn, "SELECT l.*, 
                               (SELECT COUNT(*) FROM buku WHERE id_lokasi = l.id_lokasi) as jumlah_buku 
                               FROM lokasi_buku l 
                               ORDER BY l.nama_rak, l.nama_lemari");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lokasi Buku - Admin</title>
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
        
        .alert {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
        }
        
        .btn {
            padding: 10px 20px;
            background: #3498db;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            font-size: 14px;
        }
        
        .btn-danger {
            background: #e74c3c;
        }
        
        .two-column {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 20px;
        }
        
        .form-container {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .form-container h2 {
            margin-bottom: 20px;
            color: #2c3e50;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            color: #555;
            font-weight: 500;
        }
        
        input, textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        
        textarea {
            resize: vertical;
            min-height: 80px;
        }
        
        .table-container {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th {
            text-align: left;
            padding: 12px;
            background: #f8f9fa;
            color: #2c3e50;
        }
        
        td {
            padding: 12px;
            border-bottom: 1px solid #e9ecef;
        }
        
        .badge {
            background: #3498db;
            color: white;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 12px;
        }
        
        .action-btns {
            display: flex;
            gap: 5px;
        }
        
        .action-btns a {
            padding: 5px 10px;
            text-decoration: none;
            border-radius: 3px;
            font-size: 12px;
        }
        
        .btn-edit {
            background: #f39c12;
            color: white;
        }
        
        .btn-delete {
            background: #e74c3c;
            color: white;
        }
        
        .location-map {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }
        
        .location-card {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid #3498db;
        }
        
        .location-card h4 {
            color: #2c3e50;
            margin-bottom: 5px;
        }
        
        .location-card p {
            color: #666;
            font-size: 13px;
            margin-bottom: 10px;
        }
        
        .book-count {
            font-size: 12px;
            color: #3498db;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header">
            <h3>Perpustakaan Kampus</h3>
            <p>Admin Panel</p>
        </div>
        <div class="sidebar-menu">
            <a href="dashboard.php" class="menu-item">Dashboard</a>
            <a href="buku.php" class="menu-item">Data Buku</a>
            <a href="users.php" class="menu-item">Data Users</a>
            <a href="peminjaman.php" class="menu-item">Peminjaman</a>
            <a href="lokasi.php" class="menu-item active">Lokasi Buku</a>
            <a href="laporan.php" class="menu-item">Laporan</a>
        </div>
    </div>
    
    <div class="main-content">
        <div class="header">
            <h1>Manajemen Lokasi Buku</h1>
            <div>
                <span>Halo, <?php echo $_SESSION['nama']; ?></span>
                <a href="../logout.php" style="margin-left: 20px; color: #e74c3c;">Logout</a>
            </div>
        </div>
        
        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="two-column">
            <!-- Form Tambah Lokasi -->
            <div class="form-container">
                <h2>Tambah Lokasi Baru</h2>
                <form method="POST" action="">
                    <div class="form-group">
                        <label>Nama Rak *</label>
                        <input type="text" name="nama_rak" required placeholder="Contoh: Rak A">
                    </div>
                    
                    <div class="form-group">
                        <label>Nama Lemari *</label>
                        <input type="text" name="nama_lemari" required placeholder="Contoh: Lemari 1">
                    </div>
                    
                    <div class="form-group">
                        <label>Keterangan</label>
                        <textarea name="keterangan" placeholder="Deskripsi lokasi..."></textarea>
                    </div>
                    
                    <button type="submit" name="tambah" class="btn">Tambah Lokasi</button>
                </form>
            </div>
            
            <!-- Daftar Lokasi -->
            <div class="table-container">
                <h2 style="margin-bottom: 20px;">Daftar Lokasi</h2>
                
                <div class="location-map">
                    <?php while ($row = mysqli_fetch_assoc($lokasi)): ?>
                    <div class="location-card">
                        <h4><?php echo $row['nama_rak'] . ' - ' . $row['nama_lemari']; ?></h4>
                        <?php if ($row['keterangan']): ?>
                        <p><?php echo $row['keterangan']; ?></p>
                        <?php endif; ?>
                        <div class="book-count">📚 <?php echo $row['jumlah_buku']; ?> buku</div>
                        <div class="action-btns" style="margin-top: 10px;">
                            <a href="edit_lokasi.php?id=<?php echo $row['id_lokasi']; ?>" class="btn-edit">Edit</a>
                            <a href="?hapus=<?php echo $row['id_lokasi']; ?>" class="btn-delete" onclick="return confirm('Yakin ingin menghapus lokasi ini?')">Hapus</a>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
    </div>
</body>

    <script src="/assets/js/script.js"></script>
</html>