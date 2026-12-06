<?php
session_start();
include '../config/koneksi.php';

// Proteksi halaman admin
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    echo "<script>alert('Akses Ditolak!'); window.location='../auth/login.php';</script>";
    exit;
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: transaksi_pantau.php");
    exit;
}

$id_pinjam = mysqli_real_escape_string($koneksi, $_GET['id']);

// Query Join Kompleks untuk menarik SELURUH data sirkulasi, buku, dan kontak anggota secara utuh
$query = "SELECT peminjaman.*, 
                 user.nama AS nama_mhs, user.username AS nim, user.no_hp, user.email, user.password AS sandi_mhs,
                 buku.judul, buku.pengarang, buku.penerbit, buku.gambar, buku.tahun_terbit, buku.stok AS sisa_stok
          FROM peminjaman
          INNER JOIN detail_peminjaman ON peminjaman.id_pinjam = detail_peminjaman.id_pinjam
          INNER JOIN user ON peminjaman.id_user = user.id_user
          INNER JOIN buku ON detail_peminjaman.id_buku = buku.id_buku
          WHERE peminjaman.id_pinjam = '$id_pinjam'";
$transaksi = mysqli_fetch_assoc(mysqli_query($koneksi, $query));

if (!$transaksi) {
    echo "<script>alert('Data transaksi tidak ditemukan!'); window.location='transaksi_pantau.php';</script>";
    exit;
}

// LOGIKA FIX GAMBER LOKAL: Naik 1 tingkat keluar folder admin menuju assets/images/
$nama_file = $transaksi['gambar'];
if (!empty($nama_file) && file_exists("../assets/images/" . $nama_file) && $nama_file != 'default.jpg') {
    $sumber_gambar = "../assets/images/" . $nama_file;
} else {
   
    $sumber_gambar = "https://unsplash.com";
}
?>


<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Sirkulasi #<?= $id_pinjam; ?></title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="../assets/css/transaksi_detail.css">
</head>
<body>

 
    <div class="sidebar">
        <h3>LibraryHub Staff</h3>
        <a href="dashboard.php">Dashboard</a>
        <a href="buku_tampil.php">Kelola Data Buku</a>
        <a href="anggota_tampil.php">Kelola Anggota</a>
        <a href="transaksi_pantau.php" class="active">Pantau Peminjaman</a>
        <a href="../index.php">Lihat Web Katalog</a>
        <a href="../auth/logout.php" style="color: #ef4444; margin-top: 60px;">Logout</a>
    </div>

 
    <div class="content">
        <div class="header">
            <h2>Nota Sirkulasi Transaksi #TRX-<?= str_pad($id_pinjam, 4, '0', STR_PAD_LEFT); ?></h2>
            <a href="transaksi_pantau.php" class="btn" style="background:#64748b;">&larr; Kembali ke Pemantauan</a>
        </div>

        <div class="detail-card">
            
         
            <div class="info-section">
                <div class="info-block">
                    <h4>Profil Mahasiswa (Peminjam)</h4>
                    <p style="font-size: 17px; color: #2563eb;"><?= $transaksi['nama_mhs']; ?></p>
                    <span style="font-size:13px; color:#64748b; font-weight: 500;">Nomor Induk / NIM: <code><?= $transaksi['nim']; ?></code></span>
                </div>
                <div class="info-block">
                    <h4>Kredensial Login Mandiri Siswa</h4>
                    <span style="font-size:13px; color:#64748b; display:block; margin-top:2px;">Username: <code><?= $transaksi['nim']; ?></code></span>
                </div>
            </div>

         
            <div class="info-section" style="margin-top: -10px;">
                <div class="info-block">
                    <h4>Nomor WhatsApp Kontak</h4>
                    <p><a href="https://wa.me<?= $transaksi['no_hp']; ?>" target="_blank" style="color: #10b981; text-decoration: none;"><?= $transaksi['no_hp'] ? $transaksi['no_hp'] : 'Belum Melengkapi'; ?></a></p>
                </div>
                <div class="info-block">
                    <h4>Alamat Surel / Email Resmi</h4>
                    <p style="color: #475569; font-size: 14px; font-weight: 500;">✉️ <?= $transaksi['email'] ? $transaksi['email'] : 'Belum Melengkapi'; ?></p>
                </div>
            </div>

            <div style="border-top: 1px solid #f1f5f9; margin-bottom: 25px;"></div>

         
            <div class="info-section">
                <div class="info-block">
                    <h4>Tanggal Penyerahan Buku</h4>
                    <p>📅 <?= date('d F Y', strtotime($transaksi['tgl_pinjam'])); ?></p>
                </div>
                <div class="info-block">
                    <h4>Batas Tenggat Wajib Kembali</h4>
                    <p style="color:#ef4444;">⏰ <?= date('d F Y', strtotime($transaksi['tgl_kembali'])); ?></p>
                </div>
            </div>

         
            <div class="info-section" style="margin-top: -10px; margin-bottom: 35px;">
                <div class="info-block">
                    <h4>Status Keaktifan Dokumen</h4>
                    <?php 
                    $tgl_sekarang = time();
                    $tgl_wajib_kembali = strtotime($transaksi['tgl_kembali']);
                    
                    if ($tgl_sekarang > $tgl_wajib_kembali) {
                        echo "<span class='badge-detail' style='background:#fef2f2; color:#ef4444; border-color:#fca5a5;'>⚠️ Masa Pinjam Terlewat</span>";
                    } else {
                        echo "<span class='badge-detail' style='background:#ecfdf5; color:#10b981; border-color:#d1fae5;'>Sirkulasi Aman</span>";
                    }
                    ?>
                </div>
                <div class="info-block">
                    <h4>Akumulasi Denda Berjalan</h4>
                    <?php 
                    if ($tgl_sekarang > $tgl_wajib_kembali) {
                        $selisih_hari = floor(($tgl_sekarang - $tgl_wajib_kembali) / (60 * 60 * 24));
                        $total_denda = $selisih_hari * 1000;
                        echo "<strong style='color:#ef4444; font-size:16px;'>Rp ".number_format($total_denda, 0, ',', '.')."</strong>";
                        echo "<span style='font-size:12px; color:#64748b; display:block; font-weight:500;'>Terlambat penyerahan fisik selama ".$selisih_hari." hari.</span>";
                    } else {
                        echo "<strong style='color:#10b981; font-size:16px;'>Rp 0</strong>";
                        echo "<span style='font-size:12px; color:#64748b; display:block; font-weight:500;'>Mahasiswa tertib administrasi perpustakaan.</span>";
                    }
                    ?>
                </div>
            </div>

            <div style="border-top: 1px solid #f1f5f9; margin-bottom: 25px;"></div>

         
            <div class="form-group">
                <label style="color:#64748b; font-size:12px; text-transform:uppercase; font-weight:700;">Buku Fisik yang Berada di Luar Rak</label>
                <div class="book-snippet">
                 
                    <img src="<?= $sumber_gambar; ?>" style="width:55px; height:75px; object-fit:contain; border-radius:6px; background:#fff; border:1px solid #e2e8f0; box-shadow: 0 4px 6px rgba(0,0,0,0.03);" alt="Cover Buku">
                    <div>
                        <strong style="color:#0f172a; display:block; font-size:15px; margin-bottom: 2px;"><?= $transaksi['judul']; ?></strong>
                        <span style="font-size:13px; color:#475569; display:block; font-weight:500;">Penulis: <?= $transaksi['pengarang']; ?> &bull; Penerbit: <?= $transaksi['penerbit']; ?></span>
                        <span style="font-size:12px; color:#94a3b8;">Tahun Rilis: <?= $transaksi['tahun_terbit']; ?> &bull; Sisa Pasokan di Rak Utama: <?= $transaksi['sisa_stok']; ?> Pcs</span>
                    </div>
                </div>
            </div>

         
            <div style="margin-top: 40px; display: flex; gap: 12px; border-top: 1px solid #f1f5f9; padding-top: 25px;">
                <a href="transaksi_edit.php?id=<?= $id_pinjam; ?>" class="btn" style="padding: 12px 24px; font-weight:600; border-radius:10px; background: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe;">Ubah Data Sirkulasi</a>
                
                <?php if($transaksi['status'] == 'dipinjam'): ?>
                    <a href="transaksi_selesai.php?id=<?= $id_pinjam; ?>" class="btn btn-success" style="padding: 12px 24px; font-weight:600; border-radius:10px;" onclick="return confirm('Apakah mahasiswa ini menyerahkan buku fisik dengan benar?');">Proses Pengembalian</a>
                <?php endif; ?>
            </div>
            
        </div>
    </div>

</body>
</html>
