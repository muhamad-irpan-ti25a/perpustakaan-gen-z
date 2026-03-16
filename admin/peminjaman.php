<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Proses pengembalian buku
if (isset($_GET['kembalikan'])) {
    $id_peminjaman = mysqli_real_escape_string($conn, $_GET['kembalikan']);
    
    // Update status peminjaman
    mysqli_query($conn, "UPDATE peminjaman SET status='dikembalikan', tanggal_kembali=CURDATE() 
                         WHERE id_peminjaman = $id_peminjaman");
    
    // Update status buku
    $peminjaman = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id_buku FROM peminjaman WHERE id_peminjaman = $id_peminjaman"));
    mysqli_query($conn, "UPDATE buku SET status='tersedia' WHERE id_buku = " . $peminjaman['id_buku']);
    
    header("Location: peminjaman.php?msg=returned");
    exit();
}

// Proses perpanjangan peminjaman
if (isset($_GET['perpanjang'])) {
    $id_peminjaman = mysqli_real_escape_string($conn, $_GET['perpanjang']);
    
    // Tambah 7 hari dari tanggal pinjam
    mysqli_query($conn, "UPDATE peminjaman SET tanggal_kembali = DATE_ADD(tanggal_kembali, INTERVAL 7 DAY) 
                         WHERE id_peminjaman = $id_peminjaman AND status='dipinjam'");
    
    header("Location: peminjaman.php?msg=extended");
    exit();
}

// Ambil data peminjaman dengan JOIN lengkap
$peminjaman = mysqli_query($conn, "SELECT p.*, 
                                   u.nama_lengkap, u.nomor_induk, u.role, u.jurusan,
                                   b.judul, b.no_induk as no_induk_buku, b.pengarang,
                                   DATEDIFF(CURDATE(), p.tanggal_pinjam) as lama_pinjam,
                                   CASE 
                                       WHEN p.status = 'dipinjam' AND DATEDIFF(CURDATE(), p.tanggal_pinjam) > 14 THEN 'terlambat'
                                       WHEN p.status = 'dipinjam' AND DATEDIFF(CURDATE(), p.tanggal_pinjam) > 7 THEN 'segera_kembali'
                                       ELSE 'normal'
                                   END as status_pinjam
                                   FROM peminjaman p 
                                   JOIN users u ON p.id_user = u.id_user 
                                   JOIN buku b ON p.id_buku = b.id_buku 
                                   ORDER BY 
                                   CASE 
                                       WHEN p.status = 'dipinjam' THEN 1
                                       ELSE 2
                                   END,
                                   p.tanggal_pinjam DESC");

// Hitung statistik peminjaman
$total_peminjaman = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM peminjaman"))['total'];
$peminjaman_hari_ini = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM peminjaman WHERE DATE(tanggal_pinjam) = CURDATE()"))['total'];
$peminjaman_aktif = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM peminjaman WHERE status='dipinjam'"))['total'];
$peminjaman_terlambat = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM peminjaman WHERE status='dipinjam' AND DATEDIFF(CURDATE(), tanggal_pinjam) > 14"))['total'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Peminjaman - Admin</title>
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
            overflow-y: auto;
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
            transition: all 0.3s;
        }
        
        .menu-item:hover, .menu-item.active {
            background: #34495e;
            padding-left: 30px;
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
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        .stat-info h3 {
            font-size: 14px;
            color: #666;
            margin-bottom: 5px;
        }
        
        .stat-number {
            font-size: 28px;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            background: #f0f3ff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: #3498db;
        }
        
        .filter-section {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: flex-end;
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
            font-size: 14px;
        }
        
        .filter-group input, .filter-group select {
            width: 100%;
            padding: 10px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 14px;
        }
        
        .filter-group input:focus, .filter-group select:focus {
            outline: none;
            border-color: #3498db;
        }
        
        .btn-filter {
            padding: 10px 25px;
            background: #3498db;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            height: 42px;
        }
        
        .btn-filter:hover {
            background: #2980b9;
        }
        
        .btn-reset {
            padding: 10px 25px;
            background: #95a5a6;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-size: 14px;
            height: 42px;
            display: inline-flex;
            align-items: center;
        }
        
        .table-container {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            overflow-x: auto;
        }
        
        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .table-header h2 {
            color: #2c3e50;
        }
        
        .search-box {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        .search-box input {
            padding: 10px 15px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            width: 300px;
            font-size: 14px;
        }
        
        .search-box input:focus {
            outline: none;
            border-color: #3498db;
        }
        
        .btn {
            padding: 8px 15px;
            background: #3498db;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-size: 13px;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .btn-success {
            background: #27ae60;
        }
        
        .btn-success:hover {
            background: #219a52;
        }
        
        .btn-warning {
            background: #f39c12;
        }
        
        .btn-warning:hover {
            background: #e67e22;
        }
        
        .btn-danger {
            background: #e74c3c;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }
        
        th {
            text-align: left;
            padding: 15px 12px;
            background: #f8f9fa;
            color: #2c3e50;
            font-weight: 600;
            white-space: nowrap;
        }
        
        td {
            padding: 12px;
            border-bottom: 1px solid #e9ecef;
            vertical-align: middle;
        }
        
        .user-info {
            display: flex;
            flex-direction: column;
        }
        
        .user-name {
            font-weight: 600;
            color: #2c3e50;
        }
        
        .user-nim {
            font-size: 12px;
            color: #666;
        }
        
        .user-role {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: 600;
            margin-top: 3px;
        }
        
        .role-mahasiswa {
            background: #d4edda;
            color: #155724;
        }
        
        .role-dosen {
            background: #cce5ff;
            color: #004085;
        }
        
        .status {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }
        
        .status.dipinjam {
            background: #fff3cd;
            color: #856404;
        }
        
        .status.dikembalikan {
            background: #d4edda;
            color: #155724;
        }
        
        .status.terlambat {
            background: #f8d7da;
            color: #721c24;
        }
        
        .warning-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: 600;
            margin-left: 5px;
        }
        
        .warning-segera {
            background: #fff3cd;
            color: #856404;
        }
        
        .warning-terlambat {
            background: #f8d7da;
            color: #721c24;
        }
        
        .action-buttons {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }
        
        .alert {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }
        
        .pagination {
            display: flex;
            justify-content: flex-end;
            gap: 5px;
            margin-top: 20px;
        }
        
        .page-link {
            padding: 8px 12px;
            border: 1px solid #dee2e6;
            color: #007bff;
            text-decoration: none;
            border-radius: 5px;
        }
        
        .page-link.active {
            background: #007bff;
            color: white;
            border-color: #007bff;
        }
        
        .no-results {
            text-align: center;
            padding: 40px;
            color: #666;
        }
        
        .no-results i {
            font-size: 48px;
            color: #ddd;
            margin-bottom: 15px;
            display: block;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                display: none;
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .filter-section {
                flex-direction: column;
            }
            
            .filter-group {
                width: 100%;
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
            <a href="dashboard.php" class="menu-item">📊 Dashboard</a>
            <a href="buku.php" class="menu-item">📚 Data Buku</a>
            <a href="users.php" class="menu-item">👥 Data Users</a>
            <a href="peminjaman.php" class="menu-item active">📋 Peminjaman</a>
            <a href="lokasi.php" class="menu-item">📍 Lokasi Buku</a>
            <a href="laporan.php" class="menu-item">📈 Laporan</a>
        </div>
    </div>
    
    <div class="main-content">
        <div class="header">
            <h1>Manajemen Peminjaman</h1>
            <div>
                <span>👤 <?php echo $_SESSION['nama']; ?></span>
                <a href="../logout.php" style="margin-left: 20px; color: #e74c3c;">🚪 Logout</a>
            </div>
        </div>
        
        <?php if (isset($_GET['msg'])): ?>
            <div class="alert alert-success">
                <?php 
                if ($_GET['msg'] == 'returned') echo "✅ Buku berhasil dikembalikan!";
                if ($_GET['msg'] == 'extended') echo "✅ Masa pinjam berhasil diperpanjang!";
                ?>
            </div>
        <?php endif; ?>
        
        <!-- Statistik Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Total Peminjaman</h3>
                    <div class="stat-number"><?php echo $total_peminjaman; ?></div>
                </div>
                <div class="stat-icon">📋</div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Hari Ini</h3>
                    <div class="stat-number"><?php echo $peminjaman_hari_ini; ?></div>
                </div>
                <div class="stat-icon">📅</div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Sedang Dipinjam</h3>
                    <div class="stat-number"><?php echo $peminjaman_aktif; ?></div>
                </div>
                <div class="stat-icon">📖</div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Terlambat</h3>
                    <div class="stat-number" style="color: #e74c3c;"><?php echo $peminjaman_terlambat; ?></div>
                </div>
                <div class="stat-icon">⚠️</div>
            </div>
        </div>
        
        <!-- Filter Section -->
        <div class="filter-section">
            <div class="filter-group">
                <label>🔍 Cari (Nama / NIM / Judul Buku)</label>
                <input type="text" id="searchInput" placeholder="Ketik kata kunci..." onkeyup="filterTable()">
            </div>
            <div class="filter-group">
                <label>📌 Status</label>
                <select id="statusFilter" onchange="filterTable()">
                    <option value="">Semua Status</option>
                    <option value="dipinjam">Sedang Dipinjam</option>
                    <option value="dikembalikan">Sudah Dikembalikan</option>
                    <option value="terlambat">Terlambat</option>
                </select>
            </div>
            <div class="filter-group">
                <label>👥 Role</label>
                <select id="roleFilter" onchange="filterTable()">
                    <option value="">Semua Role</option>
                    <option value="mahasiswa">Mahasiswa</option>
                    <option value="dosen">Dosen</option>
                </select>
            </div>
            <div class="filter-group">
                <label>📅 Tanggal</label>
                <select id="dateFilter" onchange="filterTable()">
                    <option value="">Semua Waktu</option>
                    <option value="today">Hari Ini</option>
                    <option value="week">Minggu Ini</option>
                    <option value="month">Bulan Ini</option>
                </select>
            </div>
            <button class="btn-filter" onclick="resetFilters()">Reset Filter</button>
        </div>
        
        <div class="table-container">
            <div class="table-header">
                <h2>📋 Daftar Transaksi Peminjaman</h2>
                <div class="search-box">
                    <span>🔍</span>
                    <input type="text" id="quickSearch" placeholder="Cari cepat..." onkeyup="filterTable()">
                </div>
            </div>
            
            <table id="peminjamanTable">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Peminjam</th>
                        <th>Buku</th>
                        <th>Tgl Pinjam</th>
                        <th>Tgl Kembali</th>
                        <th>Lama</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = 1;
                    if (mysqli_num_rows($peminjaman) > 0) {
                        while ($row = mysqli_fetch_assoc($peminjaman)): 
                    ?>
                    <tr data-status="<?php echo $row['status']; ?>" 
                        data-role="<?php echo $row['role']; ?>"
                        data-nama="<?php echo strtolower($row['nama_lengkap']); ?>"
                        data-nim="<?php echo strtolower($row['nomor_induk']); ?>"
                        data-judul="<?php echo strtolower($row['judul']); ?>"
                        data-tanggal="<?php echo $row['tanggal_pinjam']; ?>">
                        <td><?php echo $no++; ?></td>
                        <td>
                            <div class="user-info">
                                <span class="user-name"><?php echo $row['nama_lengkap']; ?></span>
                                <span class="user-nim"><?php echo $row['nomor_induk']; ?></span>
                                <span class="user-role role-<?php echo $row['role']; ?>">
                                    <?php echo ucfirst($row['role']); ?>
                                    <?php if ($row['jurusan']): ?>(<?php echo $row['jurusan']; ?>)<?php endif; ?>
                                </span>
                            </div>
                        </td>
                        <td>
                            <strong><?php echo $row['judul']; ?></strong><br>
                            <small><?php echo $row['pengarang']; ?></small><br>
                            <small>📌 <?php echo $row['no_induk_buku']; ?></small>
                        </td>
                        <td><?php echo date('d/m/Y', strtotime($row['tanggal_pinjam'])); ?></td>
                        <td>
                            <?php 
                            if ($row['tanggal_kembali']) {
                                echo date('d/m/Y', strtotime($row['tanggal_kembali']));
                            } else {
                                $estimasi = date('d/m/Y', strtotime($row['tanggal_pinjam'] . ' +7 days'));
                                echo "<span style='color: #666;'>Estimasi: $estimasi</span>";
                            }
                            ?>
                        </td>
                        <td>
                            <?php echo $row['lama_pinjam']; ?> hari
                            <?php if ($row['status_pinjam'] == 'segera_kembali'): ?>
                                <span class="warning-badge warning-segera">⚠️ Segera</span>
                            <?php elseif ($row['status_pinjam'] == 'terlambat'): ?>
                                <span class="warning-badge warning-terlambat">❗ Terlambat</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="status <?php echo $row['status']; ?>">
                                <?php 
                                if ($row['status'] == 'dipinjam') echo '📖 Dipinjam';
                                else echo '✅ Dikembalikan';
                                ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <?php if ($row['status'] == 'dipinjam'): ?>
                                    <a href="?kembalikan=<?php echo $row['id_peminjaman']; ?>" 
                                       class="btn btn-success" 
                                       onclick="return confirm('Konfirmasi pengembalian buku?')">
                                        ✅ Kembalikan
                                    </a>
                                    <a href="?perpanjang=<?php echo $row['id_peminjaman']; ?>" 
                                       class="btn btn-warning" 
                                       onclick="return confirm('Perpanjang masa pinjam 7 hari?')">
                                        ⏱️ Perpanjang
                                    </a>
                                <?php else: ?>
                                    <span class="btn" style="background: #95a5a6;" disabled>Selesai</span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php 
                        endwhile; 
                    } else {
                    ?>
                    <tr>
                        <td colspan="8" class="no-results">
                            <div>📭</div>
                            <h3>Belum ada data peminjaman</h3>
                            <p>Data peminjaman akan muncul setelah ada transaksi</p>
                        </td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
            
            <!-- Pagination -->
            <div class="pagination">
                <a href="#" class="page-link active">1</a>
                <a href="#" class="page-link">2</a>
                <a href="#" class="page-link">3</a>
                <a href="#" class="page-link">4</a>
                <a href="#" class="page-link">5</a>
            </div>
        </div>
    </div>
    
    <script>
        function filterTable() {
            const searchInput = document.getElementById('searchInput').value.toLowerCase();
            const quickSearch = document.getElementById('quickSearch').value.toLowerCase();
            const statusFilter = document.getElementById('statusFilter').value;
            const roleFilter = document.getElementById('roleFilter').value;
            const dateFilter = document.getElementById('dateFilter').value;
            
            // Gabungkan kata kunci pencarian
            const searchTerm = searchInput || quickSearch;
            
            const table = document.getElementById('peminjamanTable');
            const tr = table.getElementsByTagName('tr');
            
            // Hitung jumlah baris yang ditampilkan
            let visibleCount = 0;
            
            for (let i = 1; i < tr.length; i++) {
                const row = tr[i];
                
                // Skip jika bukan baris data
                if (row.classList.contains('no-results')) continue;
                
                // Ambil data dari atribut dataset
                const status = row.dataset.status;
                const role = row.dataset.role;
                const nama = row.dataset.nama || '';
                const nim = row.dataset.nim || '';
                const judul = row.dataset.judul || '';
                const tanggal = row.dataset.tanggal;
                
                // Filter berdasarkan status
                let statusMatch = true;
                if (statusFilter) {
                    if (statusFilter === 'terlambat') {
                        // Cek apakah ada badge terlambat di baris ini
                        const warningBadge = row.querySelector('.warning-badge.warning-terlambat');
                        statusMatch = warningBadge !== null;
                    } else {
                        statusMatch = status === statusFilter;
                    }
                }
                
                // Filter berdasarkan role
                const roleMatch = !roleFilter || role === roleFilter;
                
                // Filter berdasarkan pencarian (nama, nim, judul)
                const searchMatch = !searchTerm || 
                                   nama.includes(searchTerm) || 
                                   nim.includes(searchTerm) || 
                                   judul.includes(searchTerm);
                
                // Filter berdasarkan tanggal
                let dateMatch = true;
                if (dateFilter) {
                    const today = new Date();
                    const rowDate = new Date(tanggal);
                    
                    if (dateFilter === 'today') {
                        dateMatch = rowDate.toDateString() === today.toDateString();
                    } else if (dateFilter === 'week') {
                        const weekAgo = new Date(today.setDate(today.getDate() - 7));
                        dateMatch = rowDate >= weekAgo;
                    } else if (dateFilter === 'month') {
                        const monthAgo = new Date(today.setMonth(today.getMonth() - 1));
                        dateMatch = rowDate >= monthAgo;
                    }
                }
                
                // Tampilkan atau sembunyikan baris
                if (statusMatch && roleMatch && searchMatch && dateMatch) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            }
            
            // Tampilkan pesan jika tidak ada hasil
            const tbody = table.querySelector('tbody');
            let noResultsRow = tbody.querySelector('.no-results-row');
            
            if (visibleCount === 0) {
                if (!noResultsRow) {
                    noResultsRow = document.createElement('tr');
                    noResultsRow.className = 'no-results-row';
                    noResultsRow.innerHTML = `
                        <td colspan="8" class="no-results">
                            <div>🔍</div>
                            <h3>Tidak ada data ditemukan</h3>
                            <p>Coba gunakan filter atau kata kunci yang berbeda</p>
                        </td>
                    `;
                    tbody.appendChild(noResultsRow);
                }
            } else {
                if (noResultsRow) {
                    noResultsRow.remove();
                }
            }
        }
        
        function resetFilters() {
            document.getElementById('searchInput').value = '';
            document.getElementById('quickSearch').value = '';
            document.getElementById('statusFilter').value = '';
            document.getElementById('roleFilter').value = '';
            document.getElementById('dateFilter').value = '';
            filterTable();
        }
        
        // Export ke Excel
        function exportToExcel() {
            const table = document.getElementById('peminjamanTable');
            const rows = table.querySelectorAll('tr');
            let csv = [];
            
            rows.forEach(row => {
                const cells = row.querySelectorAll('td, th');
                const rowData = [];
                cells.forEach(cell => {
                    // Hanya ambil teks, ignore HTML
                    let text = cell.textContent.replace(/,/g, ';').replace(/\n/g, ' ');
                    rowData.push('"' + text + '"');
                });
                csv.push(rowData.join(','));
            });
            
            const csvContent = csv.join('\n');
            const blob = new Blob([csvContent], { type: 'text/csv' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'data_peminjaman.csv';
            a.click();
        }
        
        // Inisialisasi filter saat halaman dimuat
        window.onload = function() {
            filterTable();
        };
    </script>

        <script src="/assets/js/script.js"></script>
</body>
</html>