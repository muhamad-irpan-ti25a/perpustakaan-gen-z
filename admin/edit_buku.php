<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

$id = mysqli_real_escape_string($conn, $_GET['id']);
$buku = mysqli_query($conn, "SELECT * FROM buku WHERE id_buku = $id");
$data = mysqli_fetch_assoc($buku);

if (!$data) {
    header("Location: buku.php");
    exit();
}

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
    
    $query = "UPDATE buku SET 
              no_induk = '$no_induk',
              no_klas = '$no_klas',
              judul = '$judul',
              pengarang = '$pengarang',
              kategori = '$kategori',
              tahun_terbit = '$tahun_terbit',
              isbn = '$isbn',
              id_lokasi = $id_lokasi
              WHERE id_buku = $id";
    
    if (mysqli_query($conn, $query)) {
        header("Location: buku.php?msg=updated");
        exit();
    } else {
        $error = "Gagal update buku: " . mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Buku - Admin</title>
        <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* CSS sama dengan tambah_buku.php */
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
            <h1>Edit Buku</h1>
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
                        <input type="text" name="no_induk" required value="<?php echo $data['no_induk']; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>No Klasifikasi</label>
                        <input type="text" name="no_klas" value="<?php echo $data['no_klas']; ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Judul Buku *</label>
                    <input type="text" name="judul" required value="<?php echo $data['judul']; ?>">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Pengarang</label>
                        <input type="text" name="pengarang" value="<?php echo $data['pengarang']; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>Kategori</label>
                        <select name="kategori">
                            <option value="">Pilih Kategori</option>
                            <option value="Pemrograman" <?php echo $data['kategori'] == 'Pemrograman' ? 'selected' : ''; ?>>Pemrograman</option>
                            <option value="Matematika" <?php echo $data['kategori'] == 'Matematika' ? 'selected' : ''; ?>>Matematika</option>
                            <option value="Sastra" <?php echo $data['kategori'] == 'Sastra' ? 'selected' : ''; ?>>Sastra</option>
                            <option value="Sejarah" <?php echo $data['kategori'] == 'Sejarah' ? 'selected' : ''; ?>>Sejarah</option>
                            <option value="Agama" <?php echo $data['kategori'] == 'Agama' ? 'selected' : ''; ?>>Agama</option>
                            <option value="Teknik" <?php echo $data['kategori'] == 'Teknik' ? 'selected' : ''; ?>>Teknik</option>
                            <option value="Lainnya" <?php echo $data['kategori'] == 'Lainnya' ? 'selected' : ''; ?>>Lainnya</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Tahun Terbit</label>
                        <input type="number" name="tahun_terbit" value="<?php echo $data['tahun_terbit']; ?>" min="1900" max="2024">
                    </div>
                    
                    <div class="form-group">
                        <label>ISBN</label>
                        <input type="text" name="isbn" value="<?php echo $data['isbn']; ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Lokasi Buku</label>
                    <select name="id_lokasi">
                        <option value="">Pilih Lokasi</option>
                        <?php 
                        mysqli_data_seek($lokasi, 0);
                        while ($row = mysqli_fetch_assoc($lokasi)): 
                        ?>
                        <option value="<?php echo $row['id_lokasi']; ?>" 
                            <?php echo $data['id_lokasi'] == $row['id_lokasi'] ? 'selected' : ''; ?>>
                            <?php echo $row['nama_rak'] . ' - ' . $row['nama_lemari']; ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div style="margin-top: 30px;">
                    <button type="submit" class="btn">Update Buku</button>
                    <a href="buku.php" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>

        <script src="/assets/js/script.js"></script>
</body>


</html>