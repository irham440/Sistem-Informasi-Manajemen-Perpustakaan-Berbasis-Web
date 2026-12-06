<?php
session_start();
include 'config/koneksi.php';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$id_buku = mysqli_real_escape_string($koneksi, $_GET['id']);

$query = "SELECT buku.*, kategori.nama_kategori 
          FROM buku 
          LEFT JOIN kategori ON buku.id_kategori = kategori.id_kategori 
          WHERE buku.id_buku = '$id_buku'";
$result = mysqli_query($koneksi, $query);

if (mysqli_num_rows($result) === 0) {
    echo "<script>alert('Buku tidak ditemukan!'); window.location='index.php';</script>";
    exit;
}

$buku = mysqli_fetch_assoc($result);

$nama_file = $buku['gambar'];
if (!empty($nama_file) && file_exists("assets/images/" . $nama_file) && $nama_file != 'default.jpg') {
    $sumber_gambar = "assets/images/" . $nama_file;
} else {
    $sumber_gambar = "assets/images/default.jpg";
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail - <?= $buku['judul']; ?></title>

 
    <link rel="stylesheet" href="assets/css/buku_detail.css">
</head>

<body>

    <nav class="navbar">
        <a href="index.php" class="logo">LibraryHub</a>
        <div class="menu">
            <a href="index.php" class="active">Katalog Buku</a>
            <a href="pendaftaran.php">Daftar Anggota</a>
            <a href="riwayat_cek.php">Cek Riwayat Pinjam</a> <!-- LINK BARU -->
            <a href="informasi.php">Informasi & Aturan</a>
            <a href="auth/login.php" class="btn-login">Login Staff (Petugas)</a>
        </div>
    </nav>

    <div class="container">
        <a href="index.php" class="back-link">&larr; Kembali ke Katalog Utama</a>

        <div class="detail-wrapper">
            <img src="<?= $sumber_gambar; ?>" class="detail-img" alt="Cover Buku">

            <div class="detail-info">
                <span class="book-badge"><?= $buku['nama_kategori'] ?? 'Umum'; ?></span>
                <h1><?= $buku['judul']; ?></h1>
                <div class="author">Oleh: <strong><?= $buku['pengarang']; ?></strong></div>

                <h3>Sinopsis Buku</h3>
                <p class="synopsis"><?= nl2br($buku['deskripsi'] ?? 'Tidak ada sinopsis.'); ?></p>

                <div class="meta-grid">
                    <div class="meta-item">
                        <span>Penerbit</span>
                        <strong><?= $buku['penerbit']; ?></strong>
                    </div>
                    <div class="meta-item">
                        <span>Tahun Terbit</span>
                        <strong><?= $buku['tahun_terbit']; ?></strong>
                    </div>
                    <div class="meta-item">
                        <span>Sisa Stok di Rak</span>
                        <strong><?= $buku['stok']; ?> Buku</strong>
                    </div>
                    <div class="meta-item">
                        <span>Status Ketersediaan</span>
                        <strong style="color: <?= $buku['stok'] > 0 ? '#10b981' : '#ef4444'; ?>">
                            <?= $buku['stok'] > 0 ? 'Dapat Dipinjam Langsung' : 'Stok Kosong'; ?>
                        </strong>
                    </div>
                </div>

                <div class="info-alert-box">
                    📌 Hubungi petugas administrasi di meja perpustakaan fisik dengan membawa kartu anggota untuk memproses peminjaman buku ini.
                </div>
            </div>
        </div>
    </div>

</body>

</html>