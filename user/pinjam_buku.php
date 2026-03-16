<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['id_user']) || $_SESSION['role'] == 'admin') {
    header("Location: ../login.php");
    exit();
}

$id_user = $_SESSION['id_user'];

// Proses peminjaman buku
if (isset($_GET['pinjam'])) {
    $id_buku = mysqli_real_escape_string($conn, $_GET['pinjam']);
    
    // Cek apakah buku tersedia
    $cek_buku = mysqli_query($conn, "SELECT * FROM buku WHERE id_buku = $id_buku AND status = 'tersedia'");
    
    if (mysqli_num_rows($cek_buku) > 0) {
        // Cek apakah user masih punya pinjaman aktif
        $cek_pinjam = mysqli_query($conn, "SELECT * FROM peminjaman WHERE id_user = $id_user AND status = 'dipinjam'");
        
        if (mysqli_num_rows($cek_pinjam) < 3) { // Maksimal 3 buku
            // Insert peminjaman
            $query = "INSERT INTO peminjaman (id_user, id_buku, tanggal_pinjam, status) 
                      VALUES ($id_user, $id_buku, CURDATE(), 'dipinjam')";
            
            if (mysqli_query($conn, $query)) {
                // Update status buku
                mysqli_query($conn, "UPDATE buku SET status = 'dipinjam' WHERE id_buku = $id_buku");
                $success = "Buku berhasil dipinjam!";
            } else {
                $error = "Gagal meminjam buku: " . mysqli_error($conn);
            }
        } else {
            $error = "Anda sudah mencapai batas maksimal peminjaman (3 buku)";
        }
    } else {
        $error = "Buku tidak tersedia untuk dipinjam";
    }
}

// Ambil daftar buku tersedia
$buku_tersedia = mysqli_query($conn, "SELECT b.*, l.nama_rak, l.nama_lemari 
                                      FROM buku b 
                                      LEFT JOIN lokasi_buku l ON b.id_lokasi = l.id_lokasi 
                                      WHERE b.status = 'tersedia' 
                                      ORDER BY b.judul ASC");

// Ambil buku yang sedang dipinjam user
$sedang_dipinjam = mysqli_query($conn, "SELECT p.*, b.judul, b.pengarang, b.no_induk 
                                        FROM peminjaman p 
                                        JOIN buku b ON p.id_buku = b.id_buku 
                                        WHERE p.id_user = $id_user AND p.status = 'dipinjam'");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pinjam Buku - Perpustakaan</title>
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
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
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
            padding-bottom: 10px;
            border-bottom: 2px solid #e9ecef;
        }
        
        .section-title h2 {
            color: #2c3e50;
            font-size: 20px;
        }
        
        .badge {
            background: #3498db;
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
        }
        
        .current-loan {
            background: #f8f9fa;
            border-left: 4px solid #3498db;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 10px;
        }
        
        .current-loan:last-child {
            margin-bottom: 0;
        }
        
        .book-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
        }
        
        .book-card {
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 15px;
            transition: all 0.3s;
        }
        
        .book-card:hover {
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
        
        .book-detail {
            font-size: 13px;
            color: #666;
            margin-bottom: 5px;
        }
        
        .btn-pinjam {
            display: inline-block;
            padding: 8px 15px;
            background: #27ae60;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-size: 14px;
            margin-top: 10px;
        }
        
        .btn-pinjam:hover {
            background: #219a52;
        }
        
        .info-box {
            background: #e7f3ff;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .info-icon {
            font-size: 24px;
        }
        
        .info-text {
            flex: 1;
        }
        
        .info-text h4 {
            color: #2c3e50;
            margin-bottom: 5px;
        }
        
        .info-text p {
            color: #666;
            font-size: 14px;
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
            <a href="pinjam_buku.php" class="menu-item active">📖 Pinjam Buku</a>
            <a href="riwayat.php" class="menu-item">📜 Riwayat</a>
        </div>
    </div>
    
    <div class="main-content">
        <div class="header">
            <h1>Pinjam Buku</h1>
            <div>
                <span><?php echo $_SESSION['nama']; ?></span>
                <a href="../logout.php" style="margin-left: 20px; color: #e74c3c;">Logout</a>
            </div>
        </div>
        
        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <!-- Info Box -->
        <div class="info-box">
            <div class="info-icon">📋</div>
            <div class="info-text">
                <h4>Ketentuan Peminjaman</h4>
                <p>Maksimal peminjaman 3 buku per mahasiswa/dosen. Masa pinjam 7 hari dan dapat diperpanjang.</p>
            </div>
        </div>
        
        <!-- Sedang Dipinjam -->
        <div class="section">
            <div class="section-title">
                <h2>Buku yang Sedang Anda Pinjam</h2>
                <span class="badge"><?php echo mysqli_num_rows($sedang_dipinjam); ?>/3 Buku</span>
            </div>
            
            <?php if (mysqli_num_rows($sedang_dipinjam) > 0): ?>
                <?php while ($row = mysqli_fetch_assoc($sedang_dipinjam)): ?>
                <div class="current-loan">
                    <div style="display: flex; justify-content: space-between; align-items: start;">
                        <div>
                            <strong><?php echo $row['judul']; ?></strong><br>
                            <small><?php echo $row['pengarang']; ?></small>
                        </div>
                        <small>Dipinjam: <?php echo date('d/m/Y', strtotime($row['tanggal_pinjam'])); ?></small>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p style="color: #666; text-align: center; padding: 20px;">
                    Anda sedang tidak meminjam buku apapun
                </p>
            <?php endif; ?>
        </div>
        
        <!-- Daftar Buku Tersedia -->
        <div class="section">
            <div class="section-title">
                <h2>Buku Tersedia untuk Dipinjam</h2>
                <span class="badge"><?php echo mysqli_num_rows($buku_tersedia); ?> Buku</span>
            </div>
            
            <?php if (mysqli_num_rows($buku_tersedia) > 0): ?>
                <div class="book-grid">
                    <?php while ($row = mysqli_fetch_assoc($buku_tersedia)): ?>
                    <div class="book-card">
                        <div class="book-title"><?php echo $row['judul']; ?></div>
                        <div class="book-author"><?php echo $row['pengarang'] ?: 'Pengarang tidak diketahui'; ?></div>
                        <div class="book-detail">📌 No. Induk: <?php echo $row['no_induk']; ?></div>
                        <div class="book-detail">📂 Kategori: <?php echo $row['kategori'] ?: '-'; ?></div>
                        <?php if ($row['nama_rak']): ?>
                        <div class="book-detail">📍 Rak: <?php echo $row['nama_rak'] . ' - ' . $row['nama_lemari']; ?></div>
                        <?php endif; ?>
                        
                        <?php if (mysqli_num_rows($sedang_dipinjam) < 3): ?>
                        <a href="?pinjam=<?php echo $row['id_buku']; ?>" 
                           class="btn-pinjam" 
                           onclick="return confirm('Pinjam buku <?php echo $row['judul']; ?>?')">
                            Pinjam Buku
                        </a>
                        <?php else: ?>
                        <button class="btn-pinjam" style="background: #95a5a6;" disabled>
                            Batas Peminjaman Tercapai
                        </button>
                        <?php endif; ?>
                    </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <p style="color: #666; text-align: center; padding: 20px;">
                    Tidak ada buku tersedia saat ini
                </p>
            <?php endif; ?>
        </div>
    </div>

        <script src="/assets/js/script.js"></script>
</body>
</html>