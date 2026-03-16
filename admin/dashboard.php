<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Ambil statistik
$total_buku = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM buku"))['total'];
$total_user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE role != 'admin'"))['total'];
$buku_dipinjam = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM peminjaman WHERE status='dipinjam'"))['total'];
$buku_tersedia = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM buku WHERE status='tersedia'"))['total'];

// Ambil peminjaman terbaru
$peminjaman = mysqli_query($conn, "SELECT p.*, u.nama_lengkap, b.judul 
                                   FROM peminjaman p 
                                   JOIN users u ON p.id_user = u.id_user 
                                   JOIN buku b ON p.id_buku = b.id_buku 
                                   ORDER BY p.created_at DESC LIMIT 5");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Perpustakaan</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            display: flex;
            min-height: 100vh;
            background: #f4f6f9;
        }
        
        /* Sidebar */
        .sidebar {
            width: 250px;
            background: #2c3e50;
            color: white;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }
        
        .sidebar-header {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid #34495e;
        }
        
        .sidebar-header h3 {
            margin-top: 10px;
            font-size: 18px;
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
        
        .menu-item i {
            margin-right: 10px;
            width: 20px;
        }
        
        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 250px;
            padding: 20px;
        }
        
        /* Header */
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
        
        .header h1 {
            font-size: 24px;
            color: #2c3e50;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .user-info span {
            color: #666;
        }
        
        .logout-btn {
            padding: 8px 15px;
            background: #e74c3c;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: background 0.3s;
        }
        
        .logout-btn:hover {
            background: #c0392b;
        }
        
        /* Cards */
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
        
        /* Table */
        .table-container {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .table-container h2 {
            margin-bottom: 20px;
            color: #2c3e50;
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
            font-weight: 600;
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
        
        .status.dikembalikan {
            background: #d4edda;
            color: #155724;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h3>Perpustakaan Kampus</h3>
            <p>Admin Panel</p>
        </div>
        
        <div class="sidebar-menu">
            <a href="dashboard.php" class="menu-item active">
                <i>📊</i> Dashboard
            </a>
            <a href="buku.php" class="menu-item">
                <i>📚</i> Data Buku
            </a>
            <a href="users.php" class="menu-item">
                <i>👥</i> Data Users
            </a>
            <a href="peminjaman.php" class="menu-item">
                <i>📋</i> Peminjaman
            </a>
            <a href="lokasi.php" class="menu-item">
                <i>📍</i> Lokasi Buku
            </a>
            <a href="laporan.php" class="menu-item">
                <i>📈</i> Laporan
            </a>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <div class="header">
            <h1>Dashboard</h1>
            <div class="user-info">
                <span>Halo, <?php echo $_SESSION['nama']; ?></span>
                <a href="../logout.php" class="logout-btn">Logout</a>
            </div>
        </div>
        
        <!-- Cards -->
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
                    <h3>Total User</h3>
                    <div class="number"><?php echo $total_user; ?></div>
                </div>
                <div class="card-icon">👥</div>
            </div>
            
            <div class="card">
                <div class="card-info">
                    <h3>Buku Dipinjam</h3>
                    <div class="number"><?php echo $buku_dipinjam; ?></div>
                </div>
                <div class="card-icon">📖</div>
            </div>
            
            <div class="card">
                <div class="card-info">
                    <h3>Buku Tersedia</h3>
                    <div class="number"><?php echo $buku_tersedia; ?></div>
                </div>
                <div class="card-icon">✅</div>
            </div>
        </div>
        
        <!-- Recent Transactions -->
        <div class="table-container">
            <h2>Peminjaman Terbaru</h2>
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Peminjam</th>
                        <th>Judul Buku</th>
                        <th>Tanggal Pinjam</th>
                        <th>Tanggal Kembali</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = 1;
                    while ($row = mysqli_fetch_assoc($peminjaman)): 
                    ?>
                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td><?php echo $row['nama_lengkap']; ?></td>
                        <td><?php echo $row['judul']; ?></td>
                        <td><?php echo date('d/m/Y', strtotime($row['tanggal_pinjam'])); ?></td>
                        <td>
                            <?php 
                            echo $row['tanggal_kembali'] ? date('d/m/Y', strtotime($row['tanggal_kembali'])) : '-'; 
                            ?>
                        </td>
                        <td>
                            <span class="status <?php echo $row['status']; ?>">
                                <?php echo ucfirst($row['status']); ?>
                            </span>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    
                    <?php if (mysqli_num_rows($peminjaman) == 0): ?>
                    <tr>
                        <td colspan="6" style="text-align: center;">Belum ada data peminjaman</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

        <script src="/assets/js/script.js"></script>
</body>
</html>