<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['id_user']) || $_SESSION['role'] == 'admin') {
    header("Location: ../login.php");
    exit();
}

$id_user = $_SESSION['id_user'];

// Ambil riwayat peminjaman
$riwayat = mysqli_query($conn, "SELECT p.*, b.judul, b.pengarang, b.no_induk 
                                FROM peminjaman p 
                                JOIN buku b ON p.id_buku = b.id_buku 
                                WHERE p.id_user = $id_user 
                                ORDER BY p.tanggal_pinjam DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Peminjaman - Perpustakaan</title>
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
        
        .stats-container {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .stat-number {
            font-size: 32px;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .stat-label {
            color: #666;
            font-size: 14px;
            margin-top: 5px;
        }
        
        .filter-section {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
        }
        
        .filter-section select, .filter-section input {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            flex: 1;
        }
        
        .btn-filter {
            padding: 10px 20px;
            background: #3498db;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        
        .timeline {
            position: relative;
            padding: 20px 0;
        }
        
        .timeline::before {
            content: '';
            position: absolute;
            left: 20px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #e9ecef;
        }
        
        .timeline-item {
            position: relative;
            padding-left: 50px;
            margin-bottom: 30px;
        }
        
        .timeline-dot {
            position: absolute;
            left: 12px;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            background: #3498db;
            border: 3px solid white;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .timeline-dot.dipinjam {
            background: #f39c12;
        }
        
        .timeline-dot.dikembalikan {
            background: #27ae60;
        }
        
        .timeline-content {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .timeline-date {
            font-size: 12px;
            color: #666;
            margin-bottom: 5px;
        }
        
        .timeline-title {
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 5px;
        }
        
        .timeline-subtitle {
            font-size: 14px;
            color: #666;
        }
        
        .status-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-top: 10px;
        }
        
        .status-dipinjam {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-dikembalikan {
            background: #d4edda;
            color: #155724;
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
        
        .view-toggle {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        
        .toggle-btn {
            padding: 10px 20px;
            background: white;
            border: 1px solid #ddd;
            border-radius: 5px;
            cursor: pointer;
        }
        
        .toggle-btn.active {
            background: #3498db;
            color: white;
            border-color: #3498db;
        }
        
        .timeline-view {
            display: block;
        }
        
        .table-view {
            display: none;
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
            <a href="cari_buku.php" class="menu-item">🔍 Cari Buku</a>
            <a href="pinjam_buku.php" class="menu-item">📖 Pinjam Buku</a>
            <a href="riwayat.php" class="menu-item active">📜 Riwayat</a>
        </div>
    </div>
    
    <div class="main-content">
        <div class="header">
            <h1>Riwayat Peminjaman</h1>
            <div>
                <span><?php echo $_SESSION['nama']; ?></span>
                <a href="../logout.php" style="margin-left: 20px; color: #e74c3c;">Logout</a>
            </div>
        </div>
        
        <?php
        // Hitung statistik
        $total_pinjam = mysqli_num_rows($riwayat);
        $sedang_dipinjam = 0;
        $sudah_dikembalikan = 0;
        
        mysqli_data_seek($riwayat, 0);
        while ($row = mysqli_fetch_assoc($riwayat)) {
            if ($row['status'] == 'dipinjam') {
                $sedang_dipinjam++;
            } else {
                $sudah_dikembalikan++;
            }
        }
        mysqli_data_seek($riwayat, 0);
        ?>
        
        <div class="stats-container">
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_pinjam; ?></div>
                <div class="stat-label">Total Peminjaman</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $sedang_dipinjam; ?></div>
                <div class="stat-label">Sedang Dipinjam</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $sudah_dikembalikan; ?></div>
                <div class="stat-label">Sudah Dikembalikan</div>
            </div>
        </div>
        
        <div class="filter-section">
            <input type="text" id="searchRiwayat" placeholder="Cari judul buku..." onkeyup="filterRiwayat()">
            <select id="statusFilter" onchange="filterRiwayat()">
                <option value="">Semua Status</option>
                <option value="dipinjam">Sedang Dipinjam</option>
                <option value="dikembalikan">Sudah Dikembalikan</option>
            </select>
            <select id="sortFilter" onchange="filterRiwayat()">
                <option value="terbaru">Terbaru</option>
                <option value="terlama">Terlama</option>
            </select>
        </div>
        
        <div class="view-toggle">
            <button class="toggle-btn active" onclick="showView('timeline')">📅 Timeline</button>
            <button class="toggle-btn" onclick="showView('table')">📊 Tabel</button>
        </div>
        
        <!-- Timeline View -->
        <div id="timelineView" class="timeline-view">
            <div class="timeline">
                <?php if (mysqli_num_rows($riwayat) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($riwayat)): ?>
                    <div class="timeline-item" data-status="<?php echo $row['status']; ?>" data-judul="<?php echo strtolower($row['judul']); ?>" data-date="<?php echo $row['tanggal_pinjam']; ?>">
                        <div class="timeline-dot <?php echo $row['status']; ?>"></div>
                        <div class="timeline-content">
                            <div class="timeline-date">
                                📅 Dipinjam: <?php echo date('d F Y', strtotime($row['tanggal_pinjam'])); ?>
                                <?php if ($row['tanggal_kembali']): ?>
                                <br>📅 Dikembalikan: <?php echo date('d F Y', strtotime($row['tanggal_kembali'])); ?>
                                <?php endif; ?>
                            </div>
                            <div class="timeline-title"><?php echo $row['judul']; ?></div>
                            <div class="timeline-subtitle">
                                <?php echo $row['pengarang']; ?> • No. Induk: <?php echo $row['no_induk']; ?>
                            </div>
                            <span class="status-badge status-<?php echo $row['status']; ?>">
                                <?php echo $row['status'] == 'dipinjam' ? '📖 Sedang Dipinjam' : '✅ Sudah Dikembalikan'; ?>
                            </span>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div style="text-align: center; padding: 50px; background: white; border-radius: 10px;">
                        <div style="font-size: 50px; margin-bottom: 20px;">📚</div>
                        <h3>Belum ada riwayat peminjaman</h3>
                        <p style="color: #666; margin-top: 10px;">Anda belum pernah meminjam buku</p>
                        <a href="cari_buku.php" style="display: inline-block; margin-top: 20px; padding: 10px 20px; background: #3498db; color: white; text-decoration: none; border-radius: 5px;">Cari Buku</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Table View -->
        <div id="tableView" class="table-view">
            <div class="table-container">
                <table id="riwayatTable">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>No Induk Buku</th>
                            <th>Judul Buku</th>
                            <th>Pengarang</th>
                            <th>Tanggal Pinjam</th>
                            <th>Tanggal Kembali</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $no = 1;
                        mysqli_data_seek($riwayat, 0);
                        while ($row = mysqli_fetch_assoc($riwayat)): 
                        ?>
                        <tr data-status="<?php echo $row['status']; ?>" data-judul="<?php echo strtolower($row['judul']); ?>">
                            <td><?php echo $no++; ?></td>
                            <td><?php echo $row['no_induk']; ?></td>
                            <td><?php echo $row['judul']; ?></td>
                            <td><?php echo $row['pengarang']; ?></td>
                            <td><?php echo date('d/m/Y', strtotime($row['tanggal_pinjam'])); ?></td>
                            <td>
                                <?php echo $row['tanggal_kembali'] ? date('d/m/Y', strtotime($row['tanggal_kembali'])) : '-'; ?>
                            </td>
                            <td>
                                <span class="status-badge status-<?php echo $row['status']; ?>">
                                    <?php echo $row['status'] == 'dipinjam' ? 'Dipinjam' : 'Dikembalikan'; ?>
                                </span>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <script>
        function showView(view) {
            const timelineView = document.getElementById('timelineView');
            const tableView = document.getElementById('tableView');
            const buttons = document.querySelectorAll('.toggle-btn');
            
            if (view === 'timeline') {
                timelineView.style.display = 'block';
                tableView.style.display = 'none';
                buttons[0].classList.add('active');
                buttons[1].classList.remove('active');
            } else {
                timelineView.style.display = 'none';
                tableView.style.display = 'block';
                buttons[0].classList.remove('active');
                buttons[1].classList.add('active');
            }
        }
        
        function filterRiwayat() {
            const search = document.getElementById('searchRiwayat').value.toLowerCase();
            const status = document.getElementById('statusFilter').value;
            const sort = document.getElementById('sortFilter').value;
            
            // Filter timeline items
            const timelineItems = document.querySelectorAll('.timeline-item');
            timelineItems.forEach(item => {
                const itemStatus = item.dataset.status;
                const itemJudul = item.dataset.judul;
                
                let show = true;
                
                if (status && itemStatus !== status) show = false;
                if (search && !itemJudul.includes(search)) show = false;
                
                item.style.display = show ? 'block' : 'none';
            });
            
            // Filter table rows
            const tableRows = document.querySelectorAll('#riwayatTable tbody tr');
            tableRows.forEach(row => {
                const rowStatus = row.dataset.status;
                const rowJudul = row.dataset.judul;
                
                let show = true;
                
                if (status && rowStatus !== status) show = false;
                if (search && !rowJudul.includes(search)) show = false;
                
                row.style.display = show ? '' : 'none';
            });
        }
    </script>

        <script src="/assets/js/script.js"></script>
</body>
</html>