<?php
session_start();
include '../config/koneksi.php';

// 1. Jika sudah login, langsung arahkan ke dashboard masing-masing sesuai role
if (isset($_SESSION['login'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: ../admin/dashboard.php");
        exit;
    } elseif ($_SESSION['role'] === 'pimpinan') {
        header("Location: ../pimpinan/dashboard.php");
        exit;
    }
}

$error = "";

if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $password = mysqli_real_escape_string($koneksi, $_POST['password']);

    // 2. Izinkan role 'admin' atau 'pemimpin' untuk masuk
    $query = "SELECT * FROM user WHERE username = '$username' AND password = '$password' AND role IN ('admin', 'pemimpin')";
    $result = mysqli_query($koneksi, $query);

    if (mysqli_num_rows($result) === 1) {
        $row = mysqli_fetch_assoc($result);

        // Simpan data ke dalam session
        $_SESSION['login']   = true;
        $_SESSION['id_user'] = $row['id_user'];
        $_SESSION['nama']    = $row['nama'];
        $_SESSION['role']    = $row['role'];

        // 3. Lempar ke halaman tujuan berdasarkan role
        if ($row['role'] === 'admin') {
            header("Location: ../admin/dashboard.php");
        } elseif ($row['role'] === 'pemimpin') {
            header("Location: ../pimpinan/dashboard.php");
        }
        exit;
    } else {
        $error = "Username atau password salah, atau Anda tidak memiliki hak akses staff!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Petugas - LibraryHub</title>

 
    <link rel="stylesheet" href="../assets/css/login.css">
</head>
<body>

 
    <div class="clock-container" style="position: absolute; top: 24px; right: 30px; display: flex; align-items: center; gap: 10px; background: #ffffff; padding: 8px 16px; border-radius: 10px; border: 1px solid #e2e8f0; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.02);">
        <span class="clock-badge">WIB</span>
        
     
        <div class="clock-time" id="jam-sistem">00:00:00</div>
        
        <span style="color: #cbd5e1; font-size: 14px;">|</span>
        <span style="color: #64748b; font-size: 14px; font-weight: 600;"><?= date('d M Y'); ?></span>
    </div>

 
    <div class="login-container">
        <h2 style="text-align: center; margin-top:0; margin-bottom: 25px; letter-spacing: -0.5px;">Login Staff</h2>
        
        <?php if ($error): ?>
            <div class="error-box"><?= $error; ?></div>
        <?php endif; ?>

        <form action="" method="POST">
            <div class="form-group">
                <label for="username">Username Petugas</label>
                <input type="text" placeholder="Masukkan username..." name="username" id="username" autocomplete="off">
            </div>
            
            <div class="form-group" style="margin-bottom: 15px;">
                <label for="inputPassword" style="display: block; margin-bottom: 5px; font-weight: 600;">Password</label>
                <div style="position: relative; display: flex; align-items: center; max-width: 100%;">
                    <input type="password" id="inputPassword" name="password" placeholder="Masukkan password..."
                        style="width: 100%; padding: 10px 90px 10px 10px; border: 1px solid #cbd5e1; border-radius: 8px; box-sizing: border-box;">
                    <button type="button" class="toggle-password-btn" id="togglePasswordBtn">
                        Lihat
                    </button>
                </div>
            </div>

            <button type="submit" name="login" class="btn-submit">Masuk Ke Sistem</button>

            <div style="text-align:center; margin-top:20px;">
                <a href="../index.php" style="font-size:13px; color:#64748b; text-decoration:none;">&larr; Kembali ke Katalog</a>
            </div>
        </form>
    </div>

    <script src="../assets/js/validasi_login.js"></script>
    <script src="../assets/js/lihat_password.js"></script>
    <script src="../assets/js/jam_digital.js"></script>
            

</body>

</html>