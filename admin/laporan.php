<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Filter tanggal
$tanggal_awal = isset($_GET['tanggal_awal']) ? $_GET['tanggal_awal'] : date('Y-m-01');
$tanggal_akhir = isset($_GET['tanggal_akhir']) ? $_GET['tanggal_akhir'] : date('Y-m-t');

// Statistik umum
$total_buku = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM buku"))['total'];
$total_user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE role != 'admin'"))['total'];
$total_peminjaman = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM peminjaman"))['total'];
$peminjaman_aktif = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM peminjaman WHERE status='dipinjam'"))['total'];

// Statistik berdasarkan periode
$peminjaman_periode = mysqli_query($conn, "SELECT DATE(tanggal_pinjam) as tgl, COUNT(*) as total 
                                           FROM peminjaman 
                                           WHERE tanggal_pinjam BETWEEN '$tanggal_awal' AND '$tanggal_akhir'
                                           GROUP BY DATE(tanggal_pinjam) 
                                           ORDER BY tgl");

// Buku paling sering dipinjam
$buku_populer = mysqli_query($conn, "SELECT b.judul, b.pengarang, COUNT(p.id_buku) as total_pinjam 
                                     FROM buku b 
                                     LEFT JOIN peminjaman p ON b.id_buku = p.id_buku 
                                     GROUP BY b.id_buku 
                                     ORDER BY total_pinjam DESC 
                                     LIMIT 10");

// User paling aktif
$user_aktif = mysqli_query($conn, "SELECT u.nama_lengkap, u.nomor_induk, u.role, COUNT(p.id_user) as total_pinjam 
                                   FROM users u 
                                   LEFT JOIN peminjaman p ON u.id_user = p.id_user 
                                   WHERE u.role != 'admin'
                                   GROUP BY u.id_user 
                                   ORDER BY total_pinjam DESC 
                                   LIMIT 10");

// Kategori buku
$kategori = mysqli_query($conn, "SELECT kategori, COUNT(*) as total 
                                 FROM buku 
                                 WHERE kategori IS NOT NULL 
                                 GROUP BY kategori 
                                 ORDER BY total DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan - Admin</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        
        .filter-section {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            display: flex;
            gap: 15px;
            align-items: flex-end;
            flex-wrap: wrap;
        }
        
        .filter-group {
            flex: 1;
            min-width: 200px;
        }
        
        .filter-group label {
            display: block;
            margin-bottom: 5px;
            color: #555;
            font-weight: 500;
        }
        
        .filter-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        
        .btn-filter {
            padding: 10px 30px;
            background: #3498db;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        
        .btn-print {
            padding: 10px 30px;
            background: #27ae60;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .stat-card h3 {
            color: #666;
            font-size: 14px;
            margin-bottom: 10px;
        }
        
        .stat-number {
            font-size: 36px;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .chart-container {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .chart-container h2 {
            margin-bottom: 20px;
            color: #2c3e50;
        }
        
        .chart-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .table-container {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            overflow-x: auto;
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
        
        .export-buttons {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        
        .btn-export {
            padding: 8px 15px;
            background: #95a5a6;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .btn-export.excel {
            background: #27ae60;
        }
        
        .btn-export.pdf {
            background: #e74c3c;
        }
        
        @media print {
            .sidebar, .header, .filter-section, .export-buttons, .btn-print {
                display: none;
            }
            
            .main-content {
                margin-left: 0;
                padding: 0;
            }
            
            .chart-container, .table-container {
                box-shadow: none;
                border: 1px solid #ddd;
            }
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
            <a href="laporan.php" class="menu-item active">Laporan</a>
        </div>
    </div>
    
    <div class="main-content">
        <div class="header">
            <h1>Laporan Perpustakaan</h1>
            <div>
                <span>Halo, <?php echo $_SESSION['nama']; ?></span>
                <a href="../logout.php" style="margin-left: 20px; color: #e74c3c;">Logout</a>
            </div>
        </div>
        
        <!-- Filter Tanggal -->
        <div class="filter-section">
            <div class="filter-group">
                <label>Tanggal Awal</label>
                <input type="date" id="tanggal_awal" value="<?php echo $tanggal_awal; ?>">
            </div>
            <div class="filter-group">
                <label>Tanggal Akhir</label>
                <input type="date" id="tanggal_akhir" value="<?php echo $tanggal_akhir; ?>">
            </div>
            <button class="btn-filter" onclick="filterLaporan()">Terapkan Filter</button>
            <button class="btn-print" onclick="window.print()">🖨️ Cetak Laporan</button>
        </div>
        
        <!-- Export Buttons -->
        <div class="export-buttons">
            <a href="#" class="btn-export excel">📊 Export Excel</a>
            <a href="#" class="btn-export pdf">📄 Export PDF</a>
        </div>
        
        <!-- Statistik Umum -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Buku</h3>
                <div class="stat-number"><?php echo $total_buku; ?></div>
            </div>
            <div class="stat-card">
                <h3>Total User</h3>
                <div class="stat-number"><?php echo $total_user; ?></div>
            </div>
            <div class="stat-card">
                <h3>Total Peminjaman</h3>
                <div class="stat-number"><?php echo $total_peminjaman; ?></div>
            </div>
            <div class="stat-card">
                <h3>Peminjaman Aktif</h3>
                <div class="stat-number"><?php echo $peminjaman_aktif; ?></div>
            </div>
        </div>
        
        <!-- Grafik Peminjaman -->
        <div class="chart-container">
            <h2>Grafik Peminjaman Periode <?php echo date('d/m/Y', strtotime($tanggal_awal)); ?> - <?php echo date('d/m/Y', strtotime($tanggal_akhir)); ?></h2>
            <canvas id="peminjamanChart" style="width:100%; max-height:400px;"></canvas>
        </div>
        
        <!-- Grafik Kategori -->
        <div class="chart-row">
            <div class="chart-container">
                <h2>Buku per Kategori</h2>
                <canvas id="kategoriChart" style="width:100%; max-height:300px;"></canvas>
            </div>
            
            <div class="chart-container">
                <h2>Status Peminjaman</h2>
                <canvas id="statusChart" style="width:100%; max-height:300px;"></canvas>
            </div>
        </div>
        
        <!-- Buku Populer -->
        <div class="table-container">
            <h2 style="margin-bottom: 20px;">📚 Buku Paling Sering Dipinjam</h2>
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Judul Buku</th>
                        <th>Pengarang</th>
                        <th>Total Dipinjam</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = 1;
                    while ($row = mysqli_fetch_assoc($buku_populer)): 
                    ?>
                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td><?php echo $row['judul']; ?></td>
                        <td><?php echo $row['pengarang'] ?: '-'; ?></td>
                        <td><span class="badge"><?php echo $row['total_pinjam']; ?> kali</span></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        
        <!-- User Paling Aktif -->
        <div class="table-container" style="margin-top: 20px;">
            <h2 style="margin-bottom: 20px;">👥 User Paling Aktif</h2>
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nomor Induk</th>
                        <th>Nama</th>
                        <th>Role</th>
                        <th>Total Pinjam</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = 1;
                    while ($row = mysqli_fetch_assoc($user_aktif)): 
                    ?>
                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td><?php echo $row['nomor_induk']; ?></td>
                        <td><?php echo $row['nama_lengkap']; ?></td>
                        <td><?php echo ucfirst($row['role']); ?></td>
                        <td><span class="badge"><?php echo $row['total_pinjam']; ?> kali</span></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <script>
        // Data untuk grafik peminjaman
        const peminjamanData = {
            labels: [<?php 
                $labels = [];
                $values = [];
                mysqli_data_seek($peminjaman_periode, 0);
                while ($row = mysqli_fetch_assoc($peminjaman_periode)) {
                    $labels[] = "'" . date('d/m', strtotime($row['tgl'])) . "'";
                    $values[] = $row['total'];
                }
                echo implode(',', $labels);
            ?>],
            datasets: [{
                label: 'Jumlah Peminjaman',
                data: [<?php echo implode(',', $values); ?>],
                backgroundColor: 'rgba(52, 152, 219, 0.2)',
                borderColor: 'rgba(52, 152, 219, 1)',
                borderWidth: 2,
                tension: 0.4
            }]
        };
        
        new Chart(document.getElementById('peminjamanChart'), {
            type: 'line',
            data: peminjamanData,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });
        
        // Data untuk grafik kategori
        const kategoriData = {
            labels: [<?php 
                $labels = [];
                $values = [];
                mysqli_data_seek($kategori, 0);
                while ($row = mysqli_fetch_assoc($kategori)) {
                    $labels[] = "'" . $row['kategori'] . "'";
                    $values[] = $row['total'];
                }
                echo implode(',', $labels);
            ?>],
            datasets: [{
                data: [<?php echo implode(',', $values); ?>],
                backgroundColor: [
                    '#3498db', '#e74c3c', '#f39c12', '#27ae60', '#9b59b6',
                    '#1abc9c', '#e67e22', '#34495e', '#7f8c8d', '#16a085'
                ]
            }]
        };
        
        new Chart(document.getElementById('kategoriChart'), {
            type: 'pie',
            data: kategoriData,
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });
        
        // Data untuk grafik status
        new Chart(document.getElementById('statusChart'), {
            type: 'doughnut',
            data: {
                labels: ['Dipinjam', 'Dikembalikan'],
                datasets: [{
                    data: [<?php echo $peminjaman_aktif; ?>, <?php echo $total_peminjaman - $peminjaman_aktif; ?>],
                    backgroundColor: ['#f39c12', '#27ae60']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });
        
        function filterLaporan() {
            const tglAwal = document.getElementById('tanggal_awal').value;
            const tglAkhir = document.getElementById('tanggal_akhir').value;
            window.location.href = `laporan.php?tanggal_awal=${tglAwal}&tanggal_akhir=${tglAkhir}`;
        }
    </script>

        <script src="/assets/js/script.js"></script>
</body>
</html>