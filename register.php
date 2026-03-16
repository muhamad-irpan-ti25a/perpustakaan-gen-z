<?php
session_start();
require_once 'config/database.php';

if (isset($_SESSION['id_user'])) {
    header("Location: index.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $role = mysqli_real_escape_string($conn, $_POST['role']);
    $nama_lengkap = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = md5($_POST['password']);
    $nomor_induk = mysqli_real_escape_string($conn, $_POST['nomor_induk']);
    $jurusan = isset($_POST['jurusan']) ? mysqli_real_escape_string($conn, $_POST['jurusan']) : null;
    
    // Cek email sudah terdaftar
    $check_query = "SELECT * FROM users WHERE email = '$email' OR nomor_induk = '$nomor_induk'";
    $check_result = mysqli_query($conn, $check_query);
    
    if (mysqli_num_rows($check_result) > 0) {
        $error = "Email atau Nomor Induk sudah terdaftar!";
    } else {
        $query = "INSERT INTO users (nomor_induk, nama_lengkap, email, password, role, jurusan) 
                  VALUES ('$nomor_induk', '$nama_lengkap', '$email', '$password', '$role', " . 
                  ($jurusan ? "'$jurusan'" : "NULL") . ")";
        
        if (mysqli_query($conn, $query)) {
            $success = "Registrasi berhasil! Silakan login.";
        } else {
            $error = "Registrasi gagal: " . mysqli_error($conn);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Sistem Perpustakaan</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            width: 500px;
            padding: 40px;
        }
        
        h2 {
            text-align: center;
            color: #333;
            margin-bottom: 30px;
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
            border-color: #667eea;
        }
        
        button {
            width: 100%;
            padding: 12px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
        }
        
        button:hover {
            background: #5a67d8;
        }
        
        .error {
            background: #fee;
            color: #c33;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .success {
            background: #d4edda;
            color: #155724;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .login-link {
            text-align: center;
            margin-top: 20px;
        }
        
        .login-link a {
            color: #667eea;
            text-decoration: none;
        }
        
        .login-link a:hover {
            text-decoration: underline;
        }
        
        .role-selector {
            display: flex;
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .role-card {
            flex: 1;
            padding: 20px;
            border: 2px solid #ddd;
            border-radius: 10px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .role-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .role-card.active {
            border-color: #667eea;
            background: #f0f3ff;
        }
        
        .role-card input {
            display: none;
        }
        
        .role-icon {
            font-size: 40px;
            margin-bottom: 10px;
        }
        
        .role-title {
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .role-desc {
            font-size: 12px;
            color: #666;
        }
        
        .jurusan-field {
            display: none;
        }
        
        .jurusan-field.show {
            display: block;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Daftar Akun Perpustakaan</h2>
        
        <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="" id="registerForm">
            <div class="role-selector">
                <label class="role-card">
                    <input type="radio" name="role" value="mahasiswa" checked>
                    <div class="role-icon">👨‍🎓</div>
                    <div class="role-title">Mahasiswa</div>
                    <div class="role-desc">Daftar sebagai mahasiswa</div>
                </label>
                
                <label class="role-card">
                    <input type="radio" name="role" value="dosen">
                    <div class="role-icon">👨‍🏫</div>
                    <div class="role-title">Dosen</div>
                    <div class="role-desc">Daftar sebagai dosen</div>
                </label>
            </div>
            
            <div class="form-group">
                <label>Nama Lengkap</label>
                <input type="text" name="nama_lengkap" required placeholder="Masukkan nama lengkap">
            </div>
            
            <div class="form-group">
                <label id="nomorLabel">NIM (Nomor Induk Mahasiswa)</label>
                <input type="text" name="nomor_induk" required placeholder="Masukkan NIM/NID">
            </div>
            
            <div class="form-group jurusan-field show" id="jurusanField">
                <label>Jurusan</label>
                <select name="jurusan">
                    <option value="">Pilih Jurusan</option>
                    <option value="Teknik Informatika">Teknik Informatika</option>
                    <option value="Sistem Informasi">Sistem Informasi</option>
                    <option value="Teknik Elektro">Teknik Elektro</option>
                    <option value="Teknik Mesin">Teknik Mesin</option>
                    <option value="Teknik Sipil">Teknik Sipil</option>
                </select>
            </div>
            
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" required placeholder="Masukkan email">
            </div>
            
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required placeholder="Masukkan password">
            </div>
            
            <button type="submit">Daftar</button>
        </form>
        
        <div class="login-link">
            Sudah punya akun? <a href="login.php">Login disini</a>
        </div>
    </div>
    
    <script>
        const roleCards = document.querySelectorAll('.role-card');
        const jurusanField = document.getElementById('jurusanField');
        const nomorLabel = document.getElementById('nomorLabel');
        const nomorInput = document.querySelector('input[name="nomor_induk"]');
        
        roleCards.forEach(card => {
            card.addEventListener('click', function() {
                roleCards.forEach(c => c.classList.remove('active'));
                this.classList.add('active');
                
                const role = this.querySelector('input').value;
                
                if (role === 'mahasiswa') {
                    jurusanField.classList.add('show');
                    nomorLabel.textContent = 'NIM (Nomor Induk Mahasiswa)';
                    nomorInput.placeholder = 'Masukkan NIM';
                } else {
                    jurusanField.classList.remove('show');
                    nomorLabel.textContent = 'NID (Nomor Induk Dosen)';
                    nomorInput.placeholder = 'Masukkan NID';
                }
            });
        });
    </script>
    <script src="/assets/js/script.js"></script>
</body>
</html>