<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['id_user']) || $_SESSION['role'] == 'admin') {
    header("Location: ../login.php");
    exit();
}

$id_user = $_SESSION['id_user'];

// Statistik untuk user
$total_buku = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM buku"))['total'];
$buku_dipinjam = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM peminjaman WHERE id_user = $id_user AND status='dipinjam'"))['total'];
$riwayat_pinjam = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM peminjaman WHERE id_user = $id_user"))['total'];

// Buku yang sedang dipinjam
$sedang_dipinjam = mysqli_query($conn, "SELECT p.*, b.judul, b.pengarang, b.no_induk 
                                        FROM peminjaman p 
                                        JOIN buku b ON p.id_buku = b.id_buku 
                                        WHERE p.id_user = $id_user AND p.status='dipinjam' 
                                        ORDER BY p.tanggal_pinjam DESC");

// Rekomendasi buku (buku yang paling sering dipinjam)
$rekomendasi = mysqli_query($conn, "SELECT b.*, COUNT(p.id_buku) as total_pinjam 
                                     FROM buku b 
                                     LEFT JOIN peminjaman p ON b.id_buku = p.id_buku 
                                     GROUP BY b.id_buku 
                                     ORDER BY total_pinjam DESC 
                                     LIMIT 5");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard User - Perpustakaan</title>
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
        
        .sidebar-header p {
            font-size: 14px;
            opacity: 0.8;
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
            transition: all 0.3s;
        }
        
        .menu-item:hover {
            background: #34495e;
            padding-left: 30px;
        }
        
        .menu-item.active {
            background: #3498db;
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
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .user-detail {
            text-align: right;
        }
        
        .user-name {
            font-weight: bold;
            color: #2c3e50;
        }
        
        .user-role {
            font-size: 12px;
            color: #666;
        }
        
        .logout-btn {
            padding: 8px 15px;
            background: #e74c3c;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        .card-info h3 {
            font-size: 14px;
            color: #666;
            margin-bottom: 5px;
        }
        
        .card-info .number {
            font-size: 32px;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .card-icon {
            width: 60px;
            height: 60px;
            background: #f0f3ff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: #3498db;
        }
        
        .section {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .section-title {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .section-title h2 {
            color: #2c3e50;
            font-size: 20px;
        }
        
        .btn {
            padding: 8px 15px;
            background: #3498db;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .btn:hover {
            background: #2980b9;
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
        
        .status {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .status.dipinjam {
            background: #fff3cd;
            color: #856404;
        }
        
        .book-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .book-card {
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 15px;
            transition: transform 0.3s;
        }
        
        .book-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .book-title {
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 5px;
        }
        
        .book-author {
            font-size: 13px;
            color: #666;
            margin-bottom: 10px;
        }
        
        .book-status {
            font-size: 12px;
            color: #27ae60;
        }
        
        .welcome-message {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        .welcome-message h2 {
            font-size: 24px;
            margin-bottom: 10px;
        }
        
        .welcome-message p {
            opacity: 0.9;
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
            <a href="dashboard.php" class="menu-item active">📊 Dashboard</a>
            <a href="cari_buku.php" class="menu-item">🔍 Cari Buku</a>
            <a href="pinjam_buku.php" class="menu-item">📖 Pinjam Buku</a>
            <a href="riwayat.php" class="menu-item">📜 Riwayat</a>
        </div>
    </div>
    
    <div class="main-content">
        <div class="header">
            <h1>Dashboard</h1>
            <div class="user-info">
                <div class="user-detail">
                    <div class="user-name"><?php echo $_SESSION['nama']; ?></div>
                    <div class="user-role"><?php echo $_SESSION['nomor_induk']; ?></div>
                </div>
                <a href="../logout.php" class="logout-btn">Logout</a>
            </div>
        </div>
        
        <div class="welcome-message">
            <h2>Selamat datang, <?php echo $_SESSION['nama']; ?>! 👋</h2>
            <p>Selamat membaca dan memanfaatkan koleksi buku perpustakaan kampus.</p>
        </div>
        
        <div class="cards">
            <div class="card">
                <div class="card-info">
                    <h3>Total Buku</h3>
                    <div class="number"><?php echo $total_buku; ?></div>
                </div>
                <div class="card-icon">📚</div>
            </div>
            
            <div class="card">
                <div class="card-info">
                    <h3>Sedang Dipinjam</h3>
                    <div class="number"><?php echo $buku_dipinjam; ?></div>
                </div>
                <div class="card-icon">📖</div>
            </div>
            
            <div class="card">
                <div class="card-info">
                    <h3>Riwayat Peminjaman</h3>
                    <div class="number"><?php echo $riwayat_pinjam; ?></div>
                </div>
                <div class="card-icon">📋</div>
            </div>
        </div>
        
        <div class="section">
            <div class="section-title">
                <h2>Buku yang Sedang Anda Pinjam</h2>
                <a href="riwayat.php" class="btn">Lihat Semua</a>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>No Induk</th>
                        <th>Judul Buku</th>
                        <th>Pengarang</th>
                        <th>Tanggal Pinjam</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = 1;
                    if (mysqli_num_rows($sedang_dipinjam) > 0) {
                        while ($row = mysqli_fetch_assoc($sedang_dipinjam)): 
                    ?>
                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td><?php echo $row['no_induk']; ?></td>
                        <td><?php echo $row['judul']; ?></td>
                        <td><?php echo $row['pengarang']; ?></td>
                        <td><?php echo date('d/m/Y', strtotime($row['tanggal_pinjam'])); ?></td>
                        <td>
                            <span class="status dipinjam">Dipinjam</span>
                        </td>
                    </tr>
                    <?php 
                        endwhile; 
                    } else {
                    ?>
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 20px;">
                            Anda sedang tidak meminjam buku apapun
                        </td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
        
        <div class="section">
            <div class="section-title">
                <h2>Rekomendasi Buku</h2>
                <a href="cari_buku.php" class="btn">Cari Buku</a>
            </div>
            
            <div class="book-grid">
                <?php while ($row = mysqli_fetch_assoc($rekomendasi)): ?>
                <div class="book-card">
                    <div class="book-title"><?php echo $row['judul']; ?></div>
                    <div class="book-author"><?php echo $row['pengarang'] ?: '-'; ?></div>
                    <div class="book-status">Tersedia: <?php echo $row['status']; ?></div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>

        <script src="/assets/js/script.js"></script>
</body>
</html>