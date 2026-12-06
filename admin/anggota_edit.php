<?php
session_start();
include '../config/koneksi.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    echo "<script>alert('Akses Ditolak!'); window.location='../auth/login.php';</script>";
    exit;
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: anggota_tampil.php");
    exit;
}

$id_user = mysqli_real_escape_string($koneksi, $_GET['id']);
$query_ambil = "SELECT * FROM user WHERE id_user = '$id_user' AND role = 'anggota'";
$result_ambil = mysqli_query($koneksi, $query_ambil);

if (mysqli_num_rows($result_ambil) === 0) {
    echo "<script>alert('Data anggota tidak ditemukan!'); window.location='anggota_tampil.php';</script>";
    exit;
}

$anggota = mysqli_fetch_assoc($result_ambil);

if (isset($_POST['update'])) {
    $nama     = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $password = mysqli_real_escape_string($koneksi, $_POST['password']);
    $no_hp    = mysqli_real_escape_string($koneksi, $_POST['no_hp']);
    $email    = mysqli_real_escape_string($koneksi, $_POST['email']);

   
    if (empty($password)) {
        $query_update = "UPDATE user SET nama = '$nama', username = '$username', no_hp = '$no_hp', email = '$email' WHERE id_user = '$id_user'";
    } else {
        $query_update = "UPDATE user SET nama = '$nama', username = '$username', password = '$password', no_hp = '$no_hp', email = '$email' WHERE id_user = '$id_user'";
    }

    if (mysqli_query($query_update)) {
        echo "<script>alert('Data identitas dan kontak anggota berhasil diperbarui!'); window.location='anggota_tampil.php';</script>";
    } else {
        echo "Gagal memperbarui data: " . mysqli_error($koneksi);
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Edit Anggota - LibraryHub Staff</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>

<body>

    <div class="sidebar">
        <h3>LibraryHub Staff</h3>
        <a href="dashboard.php">Dashboard</a>
        <a href="buku_tampil.php">Kelola Data Buku</a>
        <a href="anggota_tampil.php" class="active">Kelola Anggota</a>
        <a href="transaksi_pinjam.php">Input Transaksi Pinjam</a>
        <a href="transaksi_pantau.php">Pantau Peminjaman</a>
        <a href="../index.php">Lihat Web Katalog</a>
        <a href="../auth/logout.php" style="color: #ef4444; margin-top: 60px;">Logout</a>
    </div>

    <div class="content">
        <h2>Ubah Identitas & Kontak Anggota</h2>

        <div class="form-card">
            <form action="" method="POST">
                <div class="form-group">
                    <label>Nama Lengkap Mahasiswa</label>
                    <input type="text" name="nama" id="nama" value="<?= $anggota['nama']; ?>" autocomplete="off">
                </div>
                <div class="form-group">
                    <label>Nomor Induk Mahasiswa (NIM) / Username</label>
                    <input type="text" name="username" id="username" value="<?= $anggota['username']; ?>" autocomplete="off">
                </div>
                <div class="form-group" style="margin-bottom: 15px;">
                    <label for="inputPassword" style="display: block; margin-bottom: 5px; font-weight: 600;">Password Anggota (biarkan kosong jika tidak diubah)</label>

                 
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
                    <label>Nomor HP / WhatsApp</label>
                    <input type="text" name="no_hp" id="no_hp" value="<?= $anggota['no_hp']; ?>" autocomplete="off">
                </div>
                <div class="form-group" style="margin-bottom: 30px;">
                    <label>Alamat Email</label>
                    <input type="email" name="email" id="email" value="<?= $anggota['email']; ?>" autocomplete="off">
                </div>

                <button type="submit" name="update" class="btn btn-success">Simpan Perubahan</button>
                <a href="anggota_detail.php?id=<?= $anggota['id_user']; ?>" style="margin-left: 15px; color:#64748b; text-decoration:none; font-size:14px; font-weight:600;">Batal</a>
            </form>
        </div>
    </div>

 
    <script src="../assets/js/validasi_pendaftaran_admin.js"></script>
    <script src="../assets/js/lihat_password.js"></script>
</body>

</html>