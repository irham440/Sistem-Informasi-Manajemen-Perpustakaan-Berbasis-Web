<?php
session_start();
include '../config/koneksi.php';

// Proteksi: Wajib login petugas admin
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    echo "<script>alert('Akses Ditolak! Halaman ini khusus Petugas Perpustakaan.'); window.location='../auth/login.php';</script>";
    exit;
}

// Ambil ID petugas dari data session login
$id_petugas_aktif = $_SESSION['id_user'];
// Query mengambil data lengkap staff yang sedang bertugas hari ini
$profil_staff = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM user WHERE id_user = '$id_petugas_aktif'"));

// 1. Hitung Total Koleksi Judul Buku
$hitung_buku = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM buku"))['total'];

// 2. Hitung Total Anggota Mahasiswa Terdaftar
$hitung_user = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM user WHERE role='anggota'"))['total'];

// 3. Hitung Total Buku yang Sedang Dipinjam saat ini
$hitung_pinjam = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM peminjaman WHERE status='dipinjam'"))['total'];

// 4. Hitung Total Kategori Rumpun Ilmu
$hitung_kategori = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM kategori"))['total'];

// 5. Hitung Berapa Banyak Transaksi yang Sudah Melewati Jatuh Tempo (Terlambat)
$tgl_hari_ini = date('Y-m-d');
$query_terlambat = "SELECT COUNT(*) as total FROM peminjaman WHERE status='dipinjam' AND tgl_kembali < '$tgl_hari_ini'";
$hitung_terlambat = mysqli_fetch_assoc(mysqli_query($koneksi, $query_terlambat))['total'];
$query_total_stok = "SELECT SUM(stok) as total_stok FROM buku";
$hitung_total_stok = mysqli_fetch_assoc(mysqli_query($koneksi, $query_total_stok))['total_stok'];
// Jika database masih kosong, set nilai ke angka 0 agar tampilan tidak kosong
if (empty($hitung_total_stok)) {
    $hitung_total_stok = 0;
}

// 1. Hitung total transaksi peminjaman pada minggu ini (7 hari terakhir)
$query_minggu_ini = "SELECT COUNT(*) as total FROM peminjaman 
                     WHERE tgl_pinjam BETWEEN DATE_SUB(CURDATE(), INTERVAL 7 DAY) AND CURDATE()";
$total_minggu_ini = (int)mysqli_fetch_assoc(mysqli_query($koneksi, $query_minggu_ini))['total'];

// 2. Hitung total transaksi peminjaman pada minggu lalu (hari ke-8 sampai ke-14 ke belakang)
$query_minggu_lalu = "SELECT COUNT(*) as total FROM peminjaman 
                      WHERE tgl_pinjam BETWEEN DATE_SUB(CURDATE(), INTERVAL 14 DAY) AND DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
$total_minggu_lalu = (int)mysqli_fetch_assoc(mysqli_query($koneksi, $query_minggu_lalu))['total'];

// RUMUS MEMANFAATKAN VARIABEL YANG SUDAH ADA: Total Stok dikurangi Buku yang Sedang Dipinjam
$sisa_stok_rak = (int)$hitung_total_stok - (int)$hitung_pinjam;
if ($sisa_stok_rak < 0) {
    $sisa_stok_rak = 0;
}

// 3. Rumus Matematika Perhitungan Persentase Tren Sirkulasi Otomatis
$persen_tren = 0;
$status_panah = "▲";
$warna_badge = "#10b981";
$warna_bg_badge = "#ecfdf5";
$warna_border_badge = "#d1fae5";

if ($total_minggu_lalu > 0) {
   
    $selisih = $total_minggu_ini - $total_minggu_lalu;
    $persen_tren = ($selisih / $total_minggu_lalu) * 100;
} else if ($total_minggu_ini > 0 && $total_minggu_lalu == 0) {
   
    $persen_tren = 100;
}

// Jika tren bernilai minus (mengalami penurunan transaksi sirkulasi)
if ($persen_tren < 0) {
    $status_panah = "▼";
    $persen_tren = abs($persen_tren);
    $warna_badge = "#ef4444";
    $warna_bg_badge = "#fef2f2";
    $warna_border_badge = "#fee2e2";
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Staff - LibraryHub</title>
 
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="../assets/css/dashboard_admin.css">
</head>

<body>

 
    <div class="sidebar">
        <h3>LibraryHub Staff</h3>
        <a href="dashboard.php" class="active">Dashboard</a>
        <a href="buku_tampil.php">Kelola Data Buku</a>
        <a href="anggota_tampil.php">Kelola Anggota</a>
     
        <a href="transaksi_pantau.php">Kelola Peminjaman</a>
        <a href="../index.php">Lihat Web Katalog</a>
        <a href="../auth/logout.php" style="color: #ef4444; margin-top: 60px;">Logout</a>
    </div>

 
    <div class="content">
        <div class="header">
            <h2>Panel Kerja Administrasi</h2>
            <div class="clock-container">
                <span class="clock-badge">WIB</span>
                <div class="clock-time" id="jam-sistem">00:00:00</div>
                <span style="color: #cbd5e1; font-size: 14px;">|</span>
                <span style="color: #64748b; font-size: 14px; font-weight: 600;"><?= date('d M Y'); ?></span>
            </div>
        </div>

     
        <div class="cards" style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 24px; margin-bottom: 40px;">
            <a href="buku_tampil.php" class="card-link">
                <div class="card card-click">
                    <h3>Koleksi Buku</h3>
                    <h2><?= $hitung_buku; ?> <span style="font-size:14px; font-weight:normal; color:#64748b">Judul</span></h2>
                </div>
            </a>
            <a href="buku_tampil.php" class="card-link">
                <div class="card card-click">
                    <h3>Total Stok Buku</h3>
                    <h2><?= $hitung_total_stok; ?> <span style="font-size:14px; font-weight:normal; color:#64748b">Buku</span></h2>
                </div>
            </a>

            <a href="buku_tampil.php" class="card-link">
                <div class="card card-click">
                    <h3>Rumpun Kategori</h3>
                    <h2><?= $hitung_kategori; ?> <span style="font-size:14px; font-weight:normal; color:#64748b">Bidang</span></h2>
                </div>
            </a>

            <a href="anggota_tampil.php" class="card-link">
                <div class="card card-click">
                 <h3>Anggota Terdaftar</h3>
                    <h2><?= $hitung_user; ?> <span style="font-size:14px; font-weight:normal; color:#64748b">Mahasiswa</span></h2>
                </div>
            </a>

            <a href="transaksi_pantau.php" class="card-link">
                <div class="card card-click">
                    <h3>Sirkulasi Aktif</h3>
                    <h2 style="color: #3b82f6;"><?= $hitung_pinjam; ?> <span style="font-size:14px; font-weight:normal; color:#64748b">Buku</span></h2>
                </div>
            </a>
         
            <a href="buku_tampil.php" class="card-link">
                <div class="card card-click">
                    <h3>Sisa Stok di Rak</h3>
                    <h2 style="color: #10b981;"><?= $sisa_stok_rak; ?> <span style="font-size:14px; font-weight:normal; color:#64748b">Buku</span></h2>
                </div>
            </a>


            <a href="transaksi_pantau.php?status_telat=1" class="card-link">
                <div class="card card-click card-danger-click" style="<?= $hitung_terlambat > 0 ? 'border-color: #fca5a5; background: #fff5f5;' : ''; ?>">
                    <h3 style="<?= $hitung_terlambat > 0 ? 'color: #b91c1c;' : ''; ?>">Pelanggaran Waktu</h3>
                    <h2 style="color: <?= $hitung_terlambat > 0 ? '#ef4444' : '#1e3a8a'; ?>;">
                        <?= $hitung_terlambat; ?>
                        <span style="font-size:14px; font-weight:normal; color:#64748b">Mahasiswa</span>
                    </h2>
                </div>
            </a>
        </div>

     
        <h3 style="font-size: 14px; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 12px; font-weight: 600;">Petugas Meja Sirkulasi Aktif</h3>
        <div class="profile-card">
         
            <div class="profile-avatar">
                <?= strtoupper(substr($profil_staff['nama'], 0, 1)); ?>
            </div>
            <div class="profile-details">
                <h4><?= $profil_staff['nama']; ?></h4>
                <p>ID Akses Petugas: <code><?= $profil_staff['username']; ?></code> &bull; Otoritas: Staf Administrasi Perpustakaan</p>
                <p>email: <?= $profil_staff['email']; ?> </p>
                <p>no_hp: <?= $profil_staff['no_hp']; ?></p>
            </div>
        </div>
        <?php
       
        $query_max_buku = "SELECT MAX(total_buku) as buku_terbanyak FROM (
                        SELECT COUNT(id_buku) as total_buku FROM buku GROUP BY id_kategori
                   ) as tabel_sementara";
        $data_max = mysqli_fetch_assoc(mysqli_query($koneksi, $query_max_buku));

       
        $maksimal_buku = (!empty($data_max['buku_terbanyak']) && $data_max['buku_terbanyak'] > 0) ? (int)$data_max['buku_terbanyak'] : 1;


       
        $query_grafik = "SELECT kategori.nama_kategori, COUNT(buku.id_buku) as jumlah_buku 
                 FROM kategori 
                 LEFT JOIN buku ON kategori.id_kategori = buku.id_kategori 
                 GROUP BY kategori.id_kategori 
                 ORDER BY jumlah_buku DESC";
        $result_grafik = mysqli_query($koneksi, $query_grafik);
        ?>


     
        <div class="dashboard-visual-section" style="margin-top: 40px; display: grid; grid-template-columns: 2fr 1fr; gap: 24px;">

         
            <div class="visual-card" style="background: #ffffff; padding: 26px; border-radius: 20px; border: 1px solid #e2e8f0; box-shadow: 0 4px 10px rgba(0, 0, 0, 0.01);">
                <h3 style="margin: 0 0 20px 0; font-size: 14px; color: #64748b; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">Statistik Rumpun Koleksi Buku</h3>

                <div class="chart-container" style="display: flex; flex-direction: column; gap: 16px;">
                    <?php while ($data_bar = mysqli_fetch_assoc($result_grafik)) :
                       
                        $persen_lebar = ($data_bar['jumlah_buku'] / $maksimal_buku) * 100;

                       
                        if ($persen_lebar > 100) {
                            $persen_lebar = 100;
                        }
                    ?>
                        <div class="chart-item">
                            <div class="chart-label" style="display: flex; justify-content: space-between; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">
                                <span><?= $data_bar['nama_kategori']; ?></span>
                                <span style="color: #2563eb;"><?= $data_bar['jumlah_buku']; ?> Judul</span>
                            </div>
                            <div style="width: 100%; height: 12px; background: #f1f5f9; border-radius: 6px; overflow: hidden;">
                                <div style="width: <?= $persen_lebar; ?>%; height: 100%; background: linear-gradient(to right, #3b82f6, #2563eb); border-radius: 6px; transition: width 0.5s ease;"></div>
                            </div>
                        </div>
                    <?php endwhile; ?>


                </div>
            </div>

         
         
            <div class="visual-card" style="background: #ffffff; padding: 26px; border-radius: 20px; border: 1px solid #e2e8f0; box-shadow: 0 4px 10px rgba(0, 0, 0, 0.01); display: flex; flex-direction: column; justify-content: space-between;">
                <div>
                    <h3 style="margin: 0 0 15px 0; font-size: 14px; color: #64748b; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">Tren Transaksi Sirkulasi</h3>
                    <div style="display: flex; align-items: baseline; gap: 10px; margin-bottom: 5px;">
                     
                        <h2 style="margin: 0; font-size: 32px; font-weight: 800; color: #0f172a;">
                            <?= ($status_panah === "▲") ? "+" : "-"; ?><?= number_format($persen_tren, 1); ?>%
                        </h2>
                        <span style="background: <?= $warna_bg_badge; ?>; color: <?= $warna_badge; ?>; font-size: 12px; font-weight: 700; padding: 4px 8px; border-radius: 6px; border: 1px solid <?= $warna_border_badge; ?>;">
                            <?= $status_panah; ?> Pekan Ini
                        </span>
                    </div>
                    <p style="margin: 0; font-size: 12px; color: #64748b; font-weight: 500;">Perbandingan grafik frekuensi peminjaman buku oleh mahasiswa berdasarkan kalender waktu server MySQL.</p>
                </div>

                <div style="border-top: 1px dashed #e2e8f0; padding-top: 15px; margin-top: 15px;">
                    <span style="font-size: 11px; font-weight: 700; color: #94a3b8; text-transform: uppercase; display: block; margin-bottom: 8px;">Status Layanan Kasir</span>
                    <div style="display: flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 600; color: #10b981;">
                        <div style="width: 8px; height: 8px; background: #10b981; border-radius: 50%;"></div>
                        <span>Server Database Online</span>
                    </div>
                </div>
            </div>


        </div>


    </div>
    <script src="../assets/js/jam_digital.js"></script>
</body>

</html>