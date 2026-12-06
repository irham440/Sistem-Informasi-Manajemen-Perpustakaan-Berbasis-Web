<?php
session_start();
include '../config/koneksi.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    echo "<script>alert('Akses Ditolak!'); window.location='../auth/login.php';</script>";
    exit;
}

if (isset($_POST['simpan'])) {
    $nama     = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $password = mysqli_real_escape_string($koneksi, $_POST['password']);
    $no_hp    = mysqli_real_escape_string($koneksi, $_POST['no_hp']);
    $email    = mysqli_real_escape_string($koneksi, $_POST['email']);

    $cek = mysqli_query($koneksi, "SELECT * FROM user WHERE username = '$username'");
    if (mysqli_num_rows($cek) > 0) {
        echo "<script>alert('Gagal! Username/NIM tersebut sudah terdaftar.');</script>";
    } else {
       
        $query = "INSERT INTO user (nama, username, password, no_hp, email, role) 
                  VALUES ('$nama', '$username', '$password', '$no_hp', '$email', 'anggota')";
        if (mysqli_query($koneksi, $query)) {
            echo "<script>alert('Anggota baru berhasil didaftarkan petugas!'); window.location='anggota_tampil.php';</script>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Daftarkan Anggota - LibraryHub Staff</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>

<body>

    <div class="sidebar">
        <h3>LibraryHub Staff</h3>
        <a href="dashboard.php">Dashboard</a>
        <a href="buku_tampil.php">Kelola Data Buku</a>
        <a href="anggota_tampil.php" class="active">Kelola Anggota</a>
        <a href="transaksi_pantau.php">Kelola Peminjaman</a>
        <a href="../index.php">Lihat Web Katalog</a>
        <a href="../auth/logout.php" style="color: #ef4444; margin-top: 60px;">Logout</a>
    </div>

    <div class="content">
        <h2>Registrasi Anggota Baru di Tempat (Offline)</h2>

        <div class="form-card">
            <form action="" method="POST">
                <div class="form-group">
                    <label for="nama">Nama Lengkap Mahasiswa</label>
                    <input type="text" name="nama" id="nama" autocomplete="off" placeholder="Contoh: Ahmad Fauzi">
                </div>
                <div class="form-group">
                    <label for="username">Nomor Induk Mahasiswa (NIM) / Username</label>
                    <input type="text" name="username" id="username" autocomplete="off" placeholder="Contoh: A11.2024.12345">
                </div>
                <div class="form-group" style="margin-bottom: 15px;">
                    <label for="inputPassword" style="display: block; margin-bottom: 5px; font-weight: 600;">Password Anggota</label>

                 
                    <div style="position: relative; display: flex; align-items: center; max-width: 100%;">
                     
                        <input type="password" id="inputPassword" name="password" placeholder="Masukkan password..."
                            style="width: 100%; padding: 10px 90px 10px 10px; border: 1px solid #cbd5e1; border-radius: 8px; box-sizing: border-box;">

                     
                        <button type="button" id="togglePasswordBtn"
                            style="position: absolute; right: 10px; background: none; border: none; cursor: pointer; color: #64748b; font-size: 14px; padding: 5px; font-weight: 600; user-select: none;">
                            Lihat
                        </button>
                    </div>
                </div>
             
                <div class="form-group">
                    <label for="no_hp">Nomor HP / WhatsApp Aktif</label>
                    <input type="text" name="no_hp" id="no_hp" autocomplete="off" placeholder="Contoh: 081234567890">
                </div>
                <div class="form-group" style="margin-bottom: 30px;">
                    <label for="email">Alamat Email</label>
                    <input type="email" name="email" id="email" autocomplete="off" placeholder="Contoh: fauzi@mhs.ac.id">
                </div>

                <button type="submit" name="simpan" class="btn btn-success">Daftarkan Anggota</button>
                <a href="anggota_tampil.php" style="margin-left: 15px; color:#64748b; text-decoration:none; font-size:14px; font-weight:600;">Batal</a>
            </form>
        </div>
    </div>

    <script src="../assets/js/validasi_pendaftaran_admin.js"></script>
    <script src="../assets/js/lihat_password.js"></script>

</body>

</html>