<?php
session_start();
include '../config/koneksi.php';

// Proteksi halaman
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    echo "<script>alert('Akses Ditolak!'); window.location='../auth/login.php';</script>";
    exit;
}

// 1. Ambil ID Buku dari URL untuk memuat data lama
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: buku_tampil.php");
    exit;
}

$id_buku = mysqli_real_escape_string($koneksi, $_GET['id']);
$buku = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM buku WHERE id_buku = '$id_buku'"));

if (!$buku) {
    echo "<script>alert('Buku tidak ditemukan!'); window.location='buku_tampil.php';</script>";
    exit;
}

// Ambil list kategori untuk select option
$kategori_options = mysqli_query($koneksi, "SELECT * FROM kategori ORDER BY nama_kategori ASC");

// 2. Proses update data ketika form di-submit
if (isset($_POST['update'])) {
    $judul       = mysqli_real_escape_string($koneksi, $_POST['judul']);
    $deskripsi   = mysqli_real_escape_string($koneksi, $_POST['deskripsi']);
    $id_kategori = $_POST['id_kategori'];
    $pengarang   = mysqli_real_escape_string($koneksi, $_POST['pengarang']);
    $penerbit    = mysqli_real_escape_string($koneksi, $_POST['penerbit']);
    $tahun       = $_POST['tahun_terbit'];
    $stok        = $_POST['stok'];

   
    $gambar_lama = $buku['gambar'];
    $nama_gambar = $_FILES['gambar']['name'];
    $tmp_gambar  = $_FILES['gambar']['tmp_name'];

    if ($nama_gambar != "") {
        $ekstensi = pathinfo($nama_gambar, PATHINFO_EXTENSION);
        $gambar_baru = time() . '_' . rand(100, 999) . '.' . $ekstensi;
        move_uploaded_file($tmp_gambar, "../assets/images/" . $gambar_baru);
    } else {
        $gambar_baru = $gambar_lama;
    }

   
    $query_update = "UPDATE buku SET 
                        id_kategori = '$id_kategori', 
                        judul = '$judul', 
                        deskripsi = '$deskripsi', 
                        pengarang = '$pengarang', 
                        penerbit = '$penerbit', 
                        tahun_terbit = '$tahun', 
                        stok = '$stok', 
                        gambar = '$gambar_baru' 
                     WHERE id_buku = '$id_buku'";

    if (mysqli_query($koneksi, $query_update)) {
        echo "<script>alert('Katalog buku berhasil diperbarui!'); window.location='buku_tampil.php';</script>";
    } else {
        echo "Gagal memperbarui: " . mysqli_error($koneksi);
    }
}


?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Edit Buku - LibraryHub Staff</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>

<body>

    <div class="sidebar">
        <h3>LibraryHub Staff</h3>
        <a href="dashboard.php">Dashboard</a>
        <a href="buku_tampil.php">Kelola Data Buku</a>
        <a href="transaksi_pinjam.php">Input Transaksi Pinjam</a>
     
        <a href="transaksi_pantau.php">Pantau Peminjaman</a>
        <a href="../index.php">Lihat Web Katalog</a>
        <a href="../auth/logout.php" style="color: #ef4444; margin-top: 60px;">Logout</a>
    </div>


    <div class="content">
        <h2>Ubah Detail Katalog Buku</h2>

        <div class="form-card">
            <form action="" method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Judul Buku</label>
                    <input type="text" name="judul" id="judul" value="<?= $buku['judul']; ?>">
                </div>
                <div class="form-group">
                    <label>Deskripsi / Ringkasan</label>
                    <textarea name="deskripsi" id="deskripsi" rows="4"><?= $buku['deskripsi']; ?></textarea>
                </div>
                <div class="form-group">
                    <label>Kategori</label>
                    <select name="id_kategori">
                        <?php while ($kat = mysqli_fetch_assoc($kategori_options)): ?>
                            <option value="<?= $kat['id_kategori']; ?>" <?= $buku['id_kategori'] == $kat['id_kategori'] ? 'selected' : ''; ?>>
                                <?= $kat['nama_kategori']; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Pengarang</label>
                    <input type="text" name="pengarang" value="<?= $buku['pengarang']; ?>">
                </div>
                <div class="form-group">
                    <label>Penerbit</label>
                    <input type="text" name="penerbit" value="<?= $buku['penerbit']; ?>">
                </div>
                <div class="form-group" style="display: flex; gap: 15px;">
                    <div style="flex: 1;">
                        <label>Tahun Terbit</label>
                        <input type="number" name="tahun_terbit" value="<?= $buku['tahun_terbit']; ?>">
                    </div>
                    <div style="flex: 1;">
                        <label>Jumlah Stok Baru</label>
                        <input type="number" name="stok" id="stok" min="0" value="<?= $buku['stok']; ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label>Ganti Sampul Gambar (Biarkan kosong jika tidak diubah)</label>
                    <input type="file" name="gambar" accept="image/*">
                    <p style="font-size: 12px; color: #64748b; margin-top: 5px;">File aktif saat ini: <?= $buku['gambar']; ?></p>
                </div>

                <button type="submit" name="update" class="btn btn-success">Simpan Perubahan</button>
                <a href="buku_tampil.php" style="margin-left: 15px; color:#64748b; text-decoration:none; font-size:14px; font-weight:600;">Batal</a>
            </form>
        </div>
    </div>

 
    <script src="../assets/js/validasi_edit_buku.js"></script>
</body>

</html>