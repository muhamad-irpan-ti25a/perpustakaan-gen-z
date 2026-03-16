<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Ambil notifikasi peminjaman yang akan jatuh tempo
$jatuh_tempo = mysqli_query($conn, "SELECT p.*, u.nama_lengkap, u.nomor_induk, u.email, u.role,
                                    b.judul, b.pengarang,
                                    DATEDIFF(DATE_ADD(p.tanggal_pinjam, INTERVAL 7 DAY), CURDATE()) as sisa_hari
                                    FROM peminjaman p
                                    JOIN users u ON p.id_user = u.id_user
                                    JOIN buku b ON p.id_buku = b.id_buku
                                    WHERE p.status = 'dipinjam'
                                    AND DATEDIFF(DATE_ADD(p.tanggal_pinjam, INTERVAL 7 DAY), CURDATE()) BETWEEN 0 AND 2
                                    ORDER BY sisa_hari ASC");

// Ambil notifikasi keterlambatan
$terlambat = mysqli_query($conn, "SELECT p.*, u.nama_lengkap, u.nomor_induk, u.email, u.role,
                                  b.judul, b.pengarang,
                                  DATEDIFF(CURDATE(), DATE_ADD(p.tanggal_pinjam, INTERVAL 7 DAY)) as hari_terlambat
                                  FROM peminjaman p
                                  JOIN users u ON p.id_user = u.id_user
                                  JOIN buku b ON p.id_buku = b.id_buku
                                  WHERE p.status = 'dipinjam'
                                  AND DATEDIFF(CURDATE(), DATE_ADD(p.tanggal_pinjam, INTERVAL 7 DAY)) > 0
                                  ORDER BY hari_terlambat DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifikasi - Admin</title>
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
        
        .notifications-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .notification-section {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .section-title {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e9ecef;
        }
        
        .section-title h2 {
            color: #2c3e50;
            font-size: 18px;
        }
        
        .badge {
            background: #e74c3c;
            color: white;
            padding: 3px 8px;
            border-radius: 20px;
            font-size: 12px;
        }
        
        .notification-card {
            background: #f8f9fa;
            border-left: 4px solid;
            padding: 15px;
            margin-bottom: 15px;
            border-radius: 5px;
        }
        
        .notification-card.warning {
            border-left-color: #f39c12;
        }
        
        .notification-card.danger {
            border-left-color: #e74c3c;
        }
        
        .notification-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 10px;
        }
        
        .notification-title {
            font-weight: bold;
            color: #2c3e50;
        }
        
        .notification-time {
            font-size: 12px;
            color: #666;
        }
        
        .notification-body {
            margin-bottom: 10px;
        }
        
        .notification-body p {
            color: #666;
            font-size: 14px;
            margin-bottom: 5px;
        }
        
        .notification-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .btn {
            padding: 5px 10px;
            background: #3498db;
            color: white;
            text-decoration: none;
            border-radius: 3px;
            font-size: 12px;
        }
        
        .btn:hover {
            background: #2980b9;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #666;
        }
        
        .empty-state i {
            font-size: 48px;
            color: #ddd;
            margin-bottom: 15px;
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
            <a href="lokasi.php" class="menu-item">Lokasi Buku</a>
            <a href="laporan.php" class="menu-item">Laporan</a>
            <a href="notifikasi.php" class="menu-item active">Notifikasi</a>
        </div>
    </div>
    
    <div class="main-content">
        <div class="header">
            <h1>Notifikasi & Pengingat</h1>
            <div>
                <span>Halo, <?php echo $_SESSION['nama']; ?></span>
                <a href="../logout.php" style="margin-left: 20px; color: #e74c3c;">Logout</a>
            </div>
        </div>
        
        <div class="notifications-container">
            <!-- Jatuh Tempo -->
            <div class="notification-section">
                <div class="section-title">
                    <h2>⏰ Akan Jatuh Tempo</h2>
                    <span class="badge"><?php echo mysqli_num_rows($jatuh_tempo); ?></span>
                </div>
                
                <?php if (mysqli_num_rows($jatuh_tempo) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($jatuh_tempo)): ?>
                    <div class="notification-card warning">
                        <div class="notification-header">
                            <span class="notification-title"><?php echo $row['judul']; ?></span>
                            <span class="notification-time">Sisa <?php echo $row['sisa_hari']; ?> hari</span>
                        </div>
                        <div class="notification-body">
                            <p>👤 <?php echo $row['nama_lengkap']; ?> (<?php echo $row['nomor_induk']; ?>)</p>
                            <p>📅 Pinjam: <?php echo date('d/m/Y', strtotime($row['tanggal_pinjam'])); ?></p>
                        </div>
                        <div class="notification-footer">
                            <span>⏱️ Jatuh tempo: <?php echo date('d/m/Y', strtotime($row['tanggal_pinjam'] . ' +7 days')); ?></span>
                            <a href="peminjaman.php" class="btn">Lihat</a>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <div>✅</div>
                        <p>Tidak ada buku yang akan jatuh tempo</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Terlambat -->
            <div class="notification-section">
                <div class="section-title">
                    <h2>⚠️ Terlambat Dikembalikan</h2>
                    <span class="badge"><?php echo mysqli_num_rows($terlambat); ?></span>
                </div>
                
                <?php if (mysqli_num_rows($terlambat) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($terlambat)): ?>
                    <div class="notification-card danger">
                        <div class="notification-header">
                            <span class="notification-title"><?php echo $row['judul']; ?></span>
                            <span class="notification-time">Terlambat <?php echo $row['hari_terlambat']; ?> hari</span>
                        </div>
                        <div class="notification-body">
                            <p>👤 <?php echo $row['nama_lengkap']; ?> (<?php echo $row['nomor_induk']; ?>)</p>
                            <p>📅 Pinjam: <?php echo date('d/m/Y', strtotime($row['tanggal_pinjam'])); ?></p>
                        </div>
                        <div class="notification-footer">
                            <span>❗ Harusnya kembali: <?php echo date('d/m/Y', strtotime($row['tanggal_pinjam'] . ' +7 days')); ?></span>
                            <a href="peminjaman.php" class="btn">Proses</a>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <div>🎉</div>
                        <p>Tidak ada keterlambatan</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

        <script src="/assets/js/script.js"></script>
</body>
</html>