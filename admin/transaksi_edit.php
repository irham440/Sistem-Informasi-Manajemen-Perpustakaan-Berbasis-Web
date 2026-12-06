<?php
session_start();
include '../config/koneksi.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    exit("Akses Ditolak");
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: transaksi_pantau.php");
    exit;
}

$id_pinjam = mysqli_real_escape_string($koneksi, $_GET['id']);

// 1. Ambil data transaksi lama
$query_lama = "SELECT peminjaman.*, detail_peminjaman.id_buku 
               FROM peminjaman 
               INNER JOIN detail_peminjaman ON peminjaman.id_pinjam = detail_peminjaman.id_pinjam 
               WHERE peminjaman.id_pinjam = '$id_pinjam'";
$transaksi = mysqli_fetch_assoc(mysqli_query($koneksi, $query_lama));

if (!$transaksi) {
    header("Location: transaksi_pantau.php");
    exit;
}

$buku_options = mysqli_query($koneksi, "SELECT * FROM buku WHERE stok > 0 OR id_buku = '".$transaksi['id_buku']."' ORDER BY judul ASC");
$anggota_options = mysqli_query($koneksi, "SELECT * FROM user WHERE role = 'anggota' ORDER BY nama ASC");

// 2. Proses Perubahan Data
if (isset($_POST['update'])) {
    $id_user     = $_POST['id_user'];
    $id_buku_baru = $_POST['id_buku'];
    $tgl_pinjam  = $_POST['tgl_pinjam'];
    $tgl_kembali = $_POST['tgl_kembali'];
    $id_buku_lama = $transaksi['id_buku'];

   
    mysqli_query($koneksi, "UPDATE peminjaman SET id_user='$id_user', tgl_pinjam='$tgl_pinjam', tgl_kembali='$tgl_kembali' WHERE id_pinjam='$id_pinjam'");
    
   
    if ($id_buku_lama != $id_buku_baru) {
        mysqli_query($koneksi, "UPDATE detail_peminjaman SET id_buku='$id_buku_baru' WHERE id_pinjam='$id_pinjam'");
        mysqli_query($koneksi, "UPDATE buku SET stok = stok + 1 WHERE id_buku = '$id_buku_lama'");
        mysqli_query($koneksi, "UPDATE buku SET stok = stok - 1 WHERE id_buku = '$id_buku_baru'");
    }

    echo "<script>alert('Transaksi sirkulasi berhasil diperbarui!'); window.location='transaksi_pantau.php';</script>";
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Transaksi - LibraryHub Staff</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <div class="sidebar">
        <h3>LibraryHub Staff</h3>
        <a href="dashboard.php">Dashboard</a>
        <a href="buku_tampil.php">Kelola Data Buku</a>
        <a href="anggota_tampil.php">Kelola Anggota</a>
        <a href="transaksi_pantau.php" class="active">Pantau Peminjaman</a>
        <a href="../auth/logout.php" style="color:#ef4444; margin-top:60px;">Logout</a>
    </div>

    <div class="content">
        <h2>Ubah Data Transaksi Sirkulasi</h2>
        <div class="form-card">
            <form action="" method="POST">
                <div class="form-group">
                    <label>Nama Mahasiswa</label>
                    <select name="id_user">
                        <?php while($user = mysqli_fetch_assoc($anggota_options)): ?>
                            <option value="<?= $user['id_user']; ?>" <?= $transaksi['id_user'] == $user['id_user'] ? 'selected' : ''; ?>><?= $user['nama']; ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Judul Buku</label>
                    <select name="id_buku">
                        <?php while($buku = mysqli_fetch_assoc($buku_options)): ?>
                            <option value="<?= $buku['id_buku']; ?>" <?= $transaksi['id_buku'] == $buku['id_buku'] ? 'selected' : ''; ?>><?= $buku['judul']; ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group" style="display:flex; gap:15px;">
                    <div style="flex:1;"><label>Tanggal Pinjam</label><input type="date" name="tgl_pinjam" id="tgl_pinjam" value="<?= $transaksi['tgl_pinjam']; ?>"></div>
                    <div style="flex:1;"><label>Tenggat Kembali</label><input type="date" name="tgl_kembali" id="tgl_kembali" value="<?= $transaksi['tgl_kembali']; ?>"></div>
                </div>
                <button type="submit" name="update" class="btn btn-success">Simpan Perubahan</button>
                <a href="transaksi_pantau.php" style="margin-left:15px; color:#64748b; text-decoration:none; font-size:14px; font-weight:600;">Batal</a>
            </form>
        </div>
    </div>
    <script src="../assets/js/validasi_transaksi.js"></script>
</body>
</html>
