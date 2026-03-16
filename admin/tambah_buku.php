<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Ambil data lokasi untuk dropdown
$lokasi = mysqli_query($conn, "SELECT * FROM lokasi_buku ORDER BY nama_rak, nama_lemari");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $no_induk = mysqli_real_escape_string($conn, $_POST['no_induk']);
    $no_klas = mysqli_real_escape_string($conn, $_POST['no_klas']);
    $judul = mysqli_real_escape_string($conn, $_POST['judul']);
    $pengarang = mysqli_real_escape_string($conn, $_POST['pengarang']);
    $kategori = mysqli_real_escape_string($conn, $_POST['kategori']);
    $tahun_terbit = mysqli_real_escape_string($conn, $_POST['tahun_terbit']);
    $isbn = mysqli_real_escape_string($conn, $_POST['isbn']);
    $id_lokasi = !empty($_POST['id_lokasi']) ? $_POST['id_lokasi'] : 'NULL';
    
    $query = "INSERT INTO buku (no_induk, no_klas, judul, pengarang, kategori, tahun_terbit, isbn, id_lokasi) 
              VALUES ('$no_induk', '$no_klas', '$judul', '$pengarang', '$kategori', '$tahun_terbit', '$isbn', $id_lokasi)";
    
    if (mysqli_query($conn, $query)) {
        header("Location: buku.php?msg=added");
        exit();
    } else {
        $error = "Gagal menambah buku: " . mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Buku - Admin</title>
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
        
        .form-container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            max-width: 800px;
            margin: 0 auto;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            color: #555;
            font-weight: 500;
        }
        
        input, select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }
        
        input:focus, select:focus {
            outline: none;
            border-color: #3498db;
        }
        
        .btn {
            padding: 12px 30px;
            background: #3498db;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }
        
        .btn:hover {
            background: #2980b9;
        }
        
        .btn-secondary {
            background: #95a5a6;
            margin-left: 10px;
        }
        
        .btn-secondary:hover {
            background: #7f8c8d;
        }
        
        .error {
            background: #fee;
            color: #c33;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header" style="padding: 20px; text-align: center;">
            <h3>Perpustakaan Kampus</h3>
            <p>Admin Panel</p>
        </div>
    </div>
    
    <div class="main-content">
        <div class="header">
            <h1>Tambah Buku Baru</h1>
            <div>
                <span>Halo, <?php echo $_SESSION['nama']; ?></span>
                <a href="../logout.php" style="margin-left: 20px; color: #e74c3c;">Logout</a>
            </div>
        </div>
        
        <div class="form-container">
            <?php if (isset($error)): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label>No Induk Buku *</label>
                        <input type="text" name="no_induk" required placeholder="Contoh: BK001">
                    </div>
                    
                    <div class="form-group">
                        <label>No Klasifikasi</label>
                        <input type="text" name="no_klas" placeholder="Contoh: 001.42">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Judul Buku *</label>
                    <input type="text" name="judul" required placeholder="Masukkan judul buku">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Pengarang</label>
                        <input type="text" name="pengarang" placeholder="Nama pengarang">
                    </div>
                    
                    <div class="form-group">
                        <label>Kategori</label>
                        <select name="kategori">
                            <option value="">Pilih Kategori</option>
                            <option value="Pemrograman">Pemrograman</option>
                            <option value="Matematika">Matematika</option>
                            <option value="Sastra">Sastra</option>
                            <option value="Sejarah">Sejarah</option>
                            <option value="Agama">Agama</option>
                            <option value="Teknik">Teknik</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Tahun Terbit</label>
                        <input type="number" name="tahun_terbit" placeholder="2024" min="1900" max="2024">
                    </div>
                    
                    <div class="form-group">
                        <label>ISBN</label>
                        <input type="text" name="isbn" placeholder="978-602-1234-01">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Lokasi Buku</label>
                    <select name="id_lokasi">
                        <option value="">Pilih Lokasi</option>
                        <?php while ($row = mysqli_fetch_assoc($lokasi)): ?>
                        <option value="<?php echo $row['id_lokasi']; ?>">
                            <?php echo $row['nama_rak'] . ' - ' . $row['nama_lemari']; ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div style="margin-top: 30px;">
                    <button type="submit" class="btn">Simpan Buku</button>
                    <a href="buku.php" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>

        <script src="/assets/js/script.js"></script>
</body>
</html>