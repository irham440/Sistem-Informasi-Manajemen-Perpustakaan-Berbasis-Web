<?php
include 'config/koneksi.php';

$pesan_html = "";
if (isset($_POST['daftar'])) {
    $nama     = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $password = mysqli_real_escape_string($koneksi, $_POST['password']);
    $no_hp    = mysqli_real_escape_string($koneksi, $_POST['no_hp']);
    $email    = mysqli_real_escape_string($koneksi, $_POST['email']);

    $cek_user = mysqli_query($koneksi, "SELECT * FROM user WHERE username = '$username'");
    if (mysqli_num_rows($cek_user) > 0) {
        $pesan_html = "<div class='alert-message' style='background:#fef2f2; color:#991b1b;'>Username/NIM ini sudah terdaftar!</div>";
    } else {
        $query_reg = "INSERT INTO user (nama, username, password, no_hp, email, role) 
                      VALUES ('$nama', '$username', '$password', '$no_hp', '$email', 'anggota')";
        if (mysqli_query($koneksi, $query_reg)) {
            $pesan_html = "<div class='alert-message' style='background:#ecfdf5; color:#065f46;'>Registrasi Sukses! Akun Anda telah terdaftar.</div>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gabung Anggota - LibraryHub</title>
    <link rel="stylesheet" href="assets/css/pendaftaran.css">
</head>

<body>

    <nav class="navbar">
        <a href="index.php" class="logo">LibraryHub</a>
        <div class="menu">
            <a href="index.php">Katalog Buku</a>
            <a href="pendaftaran.php" class="active">Daftar Anggota</a>
            <a href="riwayat_cek.php">Cek Riwayat Pinjam</a> <!-- LINK BARU -->
            <a href="informasi.php">Informasi & Aturan</a>
            <a href="auth/login.php" class="btn-login">Login Staff (Petugas)</a>
        </div>
    </nav>

    <div class="form-box">
        <h2 style="margin-top:0; letter-spacing:-0.5px;">Registrasi Anggota Baru</h2>
        <p style="color:#64748b; font-size:14px; margin-bottom:25px; line-height:1.5;">Lengkapi data diri Anda untuk membuat akun keanggotaan perpustakaan.</p>

        <?= $pesan_html; ?>

        <form action="" method="POST">
            <div class="form-group">
                <label>Nama Lengkap</label>
                <input type="text" name="nama" id="nama" autocomplete="off">
            </div>
            <div class="form-group">
                <label>Nomor Induk Mahasiswa (NIM) / Username</label>
                <input type="text" name="username" id="username" autocomplete="off">
            </div>
            <div class="form-group">
                <label>Kata Sandi (Password)</label>
                <input type="password" name="password" id="password">
            </div>
            <div class="form-group">
                <label>Nomor HP / WhatsApp Aktif</label>
                <input type="text" name="no_hp" id="no_hp" autocomplete="off" placeholder="Contoh: 08123456789">
            </div>
            <div class="form-group">
                <label>Alamat Email Kampus</label>
                <input type="email" name="email" id="email" autocomplete="off" placeholder="Contoh: mhs@kampus.ac.id">
            </div>
            <button type="submit" name="daftar" class="btn-submit">Kirim Data Pendaftaran</button>
        </form>
    </div>

    <script src="assets/js/validasi_daftar.js"></script>
</body>

</html>