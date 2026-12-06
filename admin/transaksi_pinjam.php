<?php
session_start();
include '../config/koneksi.php';

// Proteksi halaman: Wajib login petugas admin
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    echo "<script>alert('Akses Ditolak! Halaman ini khusus Petugas Perpustakaan.'); window.location='../auth/login.php';</script>";
    exit;
}

// Ambil data buku yang siap dipinjam (stok > 0)
$buku_options = mysqli_query($koneksi, "SELECT * FROM buku WHERE stok > 0 ORDER BY judul ASC");
// Ambil data mahasiswa terdaftar (role = anggota)
$anggota_options = mysqli_query($koneksi, "SELECT * FROM user WHERE role = 'anggota' ORDER BY nama ASC");

if (isset($_POST['pinjam'])) {
    $id_user     = $_POST['id_user'];
    $id_buku     = $_POST['id_buku'];
    $tgl_pinjam  = $_POST['tgl_pinjam'];
    $tgl_kembali = $_POST['tgl_kembali'];

   
    $query_pinjam = "INSERT INTO peminjaman (id_user, tgl_pinjam, tgl_kembali, status) 
                     VALUES ('$id_user', '$tgl_pinjam', '$tgl_kembali', 'dipinjam')";

    if (mysqli_query($koneksi, $query_pinjam)) {
       
        $id_pinjam = mysqli_insert_id($koneksi);

       
        $query_detail = "INSERT INTO detail_peminjaman (id_pinjam, id_buku, tgl_dikembalikan, denda) 
                         VALUES ('$id_pinjam', '$id_buku', NULL, 0)";
        mysqli_query($koneksi, $query_detail);

       
        $query_potong_stok = "UPDATE buku SET stok = stok - 1 WHERE id_buku = '$id_buku'";
        mysqli_query($koneksi, $query_potong_stok);

        echo "<script>alert('Transaksi berhasil dicatat! Stok buku di rak otomatis berkurang.'); window.location='transaksi_pinjam.php';</script>";
    } else {
        echo "Gagal memproses sirkulasi: " . mysqli_error($koneksi);
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Peminjaman - LibraryHub Staff</title>

 
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>

<body>

 
    <div class="sidebar">
        <h3>LibraryHub Staff</h3>
        <a href="dashboard.php">Dashboard</a>
        <a href="buku_tampil.php">Kelola Data Buku</a>
        <a href="anggota_tampil.php">Kelola Anggota</a> <!-- MENU BARU -->
        <a href="transaksi_pantau.php">Kelola Peminjaman</a>
        <a href="../index.php">Lihat Web Katalog</a>
        <a href="../auth/logout.php" style="color: #ef4444; margin-top: 60px;">Logout</a>
    </div>




 
    <div class="content">
        <h2>Pencatatan Sirkulasi Peminjaman Buku</h2>

        <div class="form-card">
            <form action="" method="POST">
                <div class="form-group">
                    <label for="id_user">Nama Mahasiswa (Peminjam)</label>
                    <select name="id_user" id="id_user">
                        <option value="">-- Pilih Anggota Terdaftar --</option>
                        <?php if (mysqli_num_rows($anggota_options) == 0): ?>
                            <option value="" disabled>Belum ada data anggota, silakan registrasi online di depan.</option>
                        <?php else: ?>
                            <?php while ($user = mysqli_fetch_assoc($anggota_options)): ?>
                                <option value="<?= $user['id_user']; ?>"><?= $user['nama']; ?> (NIM: <?= $user['username']; ?>)</option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="id_buku">Judul Buku Fisik</label>
                    <select name="id_buku" id="id_buku">
                        <option value="">-- Pilih Buku Tersedia --</option>
                        <?php
                       
                        $id_buku_terpilih = isset($_GET['id_buku']) ? $_GET['id_buku'] : '';
                        while ($buku = mysqli_fetch_assoc($buku_options)):
                        ?>
                            <option value="<?= $buku['id_buku']; ?>" <?= $id_buku_terpilih == $buku['id_buku'] ? 'selected' : ''; ?>>
                                <?= $buku['judul']; ?> (Sisa Rak: <?= $buku['stok']; ?> Pcs)
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group" style="display: flex; gap: 15px;">
                    <div style="flex: 1;">
                        <label for="tgl_pinjam">Tanggal Penyerahan</label>
                     
                        <input type="date" name="tgl_pinjam" id="tgl_pinjam" value="<?= date('Y-m-d'); ?>">
                    </div>
                    <div style="flex: 1;">
                        <label for="tgl_kembali">Batas Wajib Kembali (Jatuh Tempo)</label>
                     
                        <input type="date" name="tgl_kembali" id="tgl_kembali" value="<?= date('Y-m-d', strtotime('+7 days')); ?>">
                    </div>
                </div>

                <button type="submit" name="pinjam" class="btn" style="margin-top: 10px;">Proses Sirkulasi</button>
                <a href="dashboard.php" style="margin-left: 15px; color:#64748b; text-decoration:none; font-size:14px; font-weight:600;">Batal</a>
            </form>
        </div>
    </div>

 
    <script src="../assets/js/validasi_transaksi.js"></script>
</body>

</html>