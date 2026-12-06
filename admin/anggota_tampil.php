<?php
session_start();
include '../config/koneksi.php';

// Proteksi halaman admin
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    echo "<script>alert('Akses Ditolak!'); window.location='../auth/login.php';</script>";
    exit;
}

// =========================================================================
// 1. LOGIKA UTAMA PAGINATION (PEMBATASAN HALAMAN) VIA PHP
// =========================================================================
$jumlah_data_per_halaman = 5;
$halaman_aktif = (isset($_GET['halaman'])) ? (int)$_GET['halaman'] : 1;
if ($halaman_aktif < 1) {
    $halaman_aktif = 1;
}

// Rumus menentukan baris awal data di MySQL Query (OFFSET)
$awal_data = ($jumlah_data_per_halaman * $halaman_aktif) - $jumlah_data_per_halaman;

// =========================================================================
// 2. LOGIKA UTAMA FILTER PENCARIAN MULTI-KOLOM (NAMA, NIM, EMAIL, NO HP)
// =========================================================================
$kata_kunci = isset($_GET['cari']) ? mysqli_real_escape_string($koneksi, $_GET['cari']) : '';

// Menyusun klausa SQL kondisional untuk memeriksa 4 atribut sekaligus
$klausa_cari = "";
if ($kata_kunci != '') {
    $klausa_cari = " AND (nama LIKE '%$kata_kunci%' 
                        OR username LIKE '%$kata_kunci%' 
                        OR no_hp LIKE '%$kata_kunci%' 
                        OR email LIKE '%$kata_kunci%') ";
}

// 3. Menghitung Total Seluruh Anggota Sesuai Kata Kunci Pencarian
$query_total = "SELECT COUNT(*) as total FROM user WHERE role = 'anggota' $klausa_cari";
$total_data = mysqli_fetch_assoc(mysqli_query($koneksi, $query_total))['total'];

// Rumus pembulatan ke atas untuk menentukan total halaman navigasi
$total_halaman = ceil($total_data / $jumlah_data_per_halaman);
if ($total_halaman < 1) {
    $total_halaman = 1;
}

// --- LOGIKA PEMBATAS ANGKA PAGINATION ANGGOTA ---
$jumlah_nomor_disekeliling = 1;
$nomor_awal = ($halaman_aktif > $jumlah_nomor_disekeliling) ? $halaman_aktif - $jumlah_nomor_disekeliling : 1;
$nomor_akhir = ($halaman_aktif < ($total_halaman - $jumlah_nomor_disekeliling)) ? $halaman_aktif + $jumlah_nomor_disekeliling : $total_halaman;


// 4. Query Utama Mengambil Data Terbatas (LIMIT & OFFSET)
$query_tampil = "SELECT * FROM user 
                 WHERE role = 'anggota' $klausa_cari 
                 ORDER BY id_user DESC 
                 LIMIT $awal_data, $jumlah_data_per_halaman";
$result = mysqli_query($koneksi, $query_tampil);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Anggota - LibraryHub Staff</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="../assets/css/anggota.css">
    <link rel="stylesheet" href="../assets/css/pagination.css">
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
        <div class="header">
            <h2>Manajemen Data Anggota</h2>
            <a href="anggota_tambah.php" class="btn btn-success">+ Daftarkan Anggota Baru</a>
        </div>

     
        <div class="filter-box">
            <form action="" method="GET" style="display: flex; gap: 10px; width: 100%; max-width: 500px;">
                <input type="text" name="cari" value="<?= htmlspecialchars($kata_kunci); ?>" placeholder="Cari berdasarkan Nama, NIM, Email, atau No HP...">
                <button type="submit" class="btn">Cari</button>
                <?php if ($kata_kunci != ''): ?>
                    <a href="anggota_tampil.php" class="btn btn-danger" style="display: inline-flex; align-items: center;">Reset</a>
                <?php endif; ?>
            </form>
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width: 50px;">No</th>
                    <th>Nama Lengkap / NIM</th>
                    <th>Kontak WhatsApp</th>
                    <th>Alamat Email</th>
                    <th>Status</th>
                    <th style="text-align: center; width: 150px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($result) == 0): ?>
                    <tr>
                        <td colspan="6" style="text-align: center; color: #64748b; padding: 40px; font-weight: 500;">
                            Data anggota tidak ditemukan atau belum ada yang terdaftar.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php
                   
                    $no = $awal_data + 1;
                    while ($row = mysqli_fetch_assoc($result)):
                    ?>
                        <tr>
                            <td><?= $no++; ?></td>
                            <td>
                             
                                <a href="anggota_detail.php?id=<?= $row['id_user']; ?>" style="text-decoration: none; display: block;">
                                    <strong style="color: #2563eb; font-size: 15px; display: block; hover: underline;"><?= $row['nama']; ?></strong>
                                </a>
                                <span style="font-size: 12px; color: #64748b;">NIM: <?= $row['username']; ?></span>
                            </td>

                            <td>
                                <a href="https://wa.me<?= $row['no_hp']; ?>" target="_blank" class="wa-link">
                                    <?= $row['no_hp'] ? $row['no_hp'] : 'Belum Diisi'; ?>
                                </a>
                            </td>
                            <td>
                                <a href="mailto:<?= $row['email']; ?>" class="email-text">
                                    <?= $row['email'] ? $row['email'] : 'Belum Diisi'; ?>
                                </a>
                            </td>
                            <td><span class="badge-status">Aktif</span></td>
                            <td style="text-align: center;">
                                <div class="action-dropdown">
                                    <button class="btn-trigger" onclick="toggleDropdownMenu(event, <?= $row['id_user']; ?>)">Aksi ▾</button>
                                    <div id="menu-target-<?= $row['id_user']; ?>" class="dropdown-menu-content">
                                        <a href="anggota_detail.php?id=<?= $row['id_user']; ?>">Lihat Detail</a>

                                     
                                        <a href="anggota_edit.php?id=<?= $row['id_user']; ?>" style="color: #10b981;">Edit</a>

                                     
                                        <a href="anggota_hapus.php?id=<?= $row['id_user']; ?>" onclick="return confirm('Apakah Anda yakin ingin menghapus data anggota ini secara permanen dari database?'); " style="color: #ef4444;">Hapus</a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>

     
        <?php if ($total_data > 0): ?>
            <div class="pagination-container">
             
                <div class="pagination-info">
                    Menampilkan <strong><?= $awal_data + 1; ?></strong> - <strong><?= min($awal_data + $jumlah_data_per_halaman, $total_data); ?></strong> dari <strong><?= $total_data; ?></strong> total anggota terdaftar.
                </div>

             
                <div class="pagination-list">
                 
                    <?php if ($halaman_aktif > 1): ?>
                        <a href="anggota_tampil.php?halaman=<?= $halaman_aktif - 1; ?>&cari=<?= urlencode($kata_kunci); ?>">&laquo;</a>
                    <?php else: ?>
                        <a class="disabled-page">&laquo;</a>
                    <?php endif; ?>

                 
                    <?php if ($nomor_awal > 1) : ?>
                        <a href="anggota_tampil.php?halaman=1&cari=<?= urlencode($kata_kunci); ?>">1</a>
                        <?php if ($nomor_awal > 2) : ?>
                            <span class="pagination-dots" style="padding: 0 4px; color: #94a3b8; font-weight: 600;">...</span>
                        <?php endif; ?>
                    <?php endif; ?>

                 
                    <?php for ($i = $nomor_awal; $i <= $nomor_akhir; $i++): ?>
                        <a href="anggota_tampil.php?halaman=<?= $i; ?>&cari=<?= urlencode($kata_kunci); ?>" class="<?= $i == $halaman_aktif ? 'active-page' : ''; ?>"><?= $i; ?></a>
                    <?php endfor; ?>

                 
                    <?php if ($nomor_akhir < $total_halaman) : ?>
                        <?php if ($nomor_akhir < $total_halaman - 1) : ?>
                            <span class="pagination-dots" style="padding: 0 4px; color: #94a3b8; font-weight: 600;">...</span>
                        <?php endif; ?>
                        <a href="anggota_tampil.php?halaman=<?= $total_halaman; ?>&cari=<?= urlencode($kata_kunci); ?>"><?= $total_halaman; ?></a>
                    <?php endif; ?>

                 
                    <?php if ($halaman_aktif < $total_halaman): ?>
                        <a href="anggota_tampil.php?halaman=<?= $halaman_aktif + 1; ?>&cari=<?= urlencode($kata_kunci); ?>">&raquo;</a>
                    <?php else: ?>
                        <a class="disabled-page">&raquo;</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>


    </div>

    <script src="../assets/js/dropdown_transaksi.js"></script>

</body>

</html>