<div class="sidebar-menu">
    <a href="dashboard.php" class="menu-item <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
        📊 Dashboard
    </a>
    <a href="buku.php" class="menu-item <?php echo basename($_SERVER['PHP_SELF']) == 'buku.php' ? 'active' : ''; ?>">
        📚 Data Buku
    </a>
    <a href="users.php" class="menu-item <?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : ''; ?>">
        👥 Data Users
    </a>
    <a href="peminjaman.php" class="menu-item <?php echo basename($_SERVER['PHP_SELF']) == 'peminjaman.php' ? 'active' : ''; ?>">
        📋 Peminjaman
    </a>
    <a href="lokasi.php" class="menu-item <?php echo basename($_SERVER['PHP_SELF']) == 'lokasi.php' ? 'active' : ''; ?>">
        📍 Lokasi Buku
    </a>
    <a href="laporan.php" class="menu-item <?php echo basename($_SERVER['PHP_SELF']) == 'laporan.php' ? 'active' : ''; ?>">
        📈 Laporan
    </a>
    <a href="notifikasi.php" class="menu-item <?php echo basename($_SERVER['PHP_SELF']) == 'notifikasi.php' ? 'active' : ''; ?>">
        🔔 Notifikasi
        <?php
        // Hitung notifikasi yang belum dibaca
        $notif_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM peminjaman 
                                            WHERE status='dipinjam' 
                                            AND DATEDIFF(CURDATE(), DATE_ADD(tanggal_pinjam, INTERVAL 7 DAY)) > 0");
        $notif_count = mysqli_fetch_assoc($notif_query)['total'];
        if ($notif_count > 0) {
            echo "<span style='background: #e74c3c; color: white; padding: 2px 6px; border-radius: 10px; font-size: 11px; margin-left: 5px;'>$notif_count</span>";
        }
        ?>
    </a>
</div>