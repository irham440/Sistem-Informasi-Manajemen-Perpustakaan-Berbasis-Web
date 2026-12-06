<?php
session_start();
include '../config/koneksi.php';

// Proteksi halaman: Wajib login petugas admin
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    echo "<script>alert('Akses Ditolak! Halaman ini
     khusus Petugas Perpustakaan.'); window.location='../auth/login.php';</script>";
    exit;
}

// 1. Ambil daftar kategori untuk isi menu dropdown filter
$query_kat = "SELECT * FROM kategori ORDER BY nama_kategori ASC";
$result_kat = mysqli_query($koneksi, $query_kat);

// =========================================================================
// 2. LOGIKA UTAMA PAGINATION & FILTER PENCARIAN / KATEGORI
// =========================================================================
$jumlah_data_per_halaman = 5;
$halaman_aktif = (isset($_GET['halaman'])) ? (int)$_GET['halaman'] : 1;
if ($halaman_aktif < 1) {
    $halaman_aktif = 1;
}

// Rumus menentukan baris awal data di MySQL Query (OFFSET)
$awal_data = ($jumlah_data_per_halaman * $halaman_aktif) - $jumlah_data_per_halaman;

// Tangkap parameter filter saring dan kata kunci cari dari URL
$filter_kategori = isset($_GET['filter_kategori']) ? mysqli_real_escape_string($koneksi, $_GET['filter_kategori']) : '';
$kata_kunci = isset($_GET['cari']) ? mysqli_real_escape_string($koneksi, $_GET['cari']) : '';

// Susun klausa kondisi query gabungan secara dinamis
$kondisi_sql = " WHERE buku.id_kategori = kategori.id_kategori ";
if ($filter_kategori != '') {
    $kondisi_sql .= " AND buku.id_kategori = '$filter_kategori' ";
}
if ($kata_kunci != '') {
    $kondisi_sql .= " AND (buku.judul LIKE '%$kata_kunci%' OR buku.pengarang LIKE '%$kata_kunci%' OR buku.penerbit LIKE '%$kata_kunci%') ";
}

// 3. Hitung Total Buku Sesuai Filter untuk Menentukan Jumlah Halaman Navigasi
$query_total = "SELECT COUNT(*) as total FROM buku, kategori $kondisi_sql";
$total_data = mysqli_fetch_assoc(mysqli_query($koneksi, $query_total))['total'];

$total_halaman = ceil($total_data / $jumlah_data_per_halaman);
if ($total_halaman < 1) {
    $total_halaman = 1;
}

// --- LOGIKA PEMBATAS ANGKA PAGINATION BUKU ---
$jumlah_nomor_disekeliling = 1;
$nomor_awal = ($halaman_aktif > $jumlah_nomor_disekeliling) ? $halaman_aktif - $jumlah_nomor_disekeliling : 1;
$nomor_akhir = ($halaman_aktif < ($total_halaman - $jumlah_nomor_disekeliling)) ? $halaman_aktif + $jumlah_nomor_disekeliling : $total_halaman;


// 4. Query Utama Mengambil Data Buku Terbatas (LIMIT & OFFSET)
$query_tampil = "SELECT buku.*, kategori.nama_kategori 
                 FROM buku, kategori 
                 $kondisi_sql
                 ORDER BY id_buku DESC 
                 LIMIT $awal_data, $jumlah_data_per_halaman";
$result_buku = mysqli_query($koneksi, $query_tampil);
?>


<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Data Buku - LibraryHub Staff</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="../assets/css/pagination.css">
</head>

<body>

 
    <div class="sidebar">
        <h3>LibraryHub Staff</h3>
        <a href="dashboard.php">Dashboard</a>
        <a href="buku_tampil.php" class="active">Kelola Data Buku</a>
        <a href="anggota_tampil.php">Kelola Anggota</a>
     
        <a href="transaksi_pantau.php">Kelola Peminjaman</a>
        <a href="../index.php">Lihat Web Katalog</a>
        <a href="../auth/logout.php" style="color: #ef4444; margin-top: 60px;">Logout</a>
    </div>

 
    <div class="content">
        <div class="header">
            <h2>Manajemen Katalog Buku</h2>
            <a href="buku_tambah.php" class="btn btn-success">+ Tambah Buku Baru</a>
        </div>

     
        <div class="filter-box" style="display: flex; flex-wrap: wrap; gap: 15px; justify-content: space-between; align-items: center;">
            <form action="" method="GET" style="display: flex; align-items: center; gap: 12px; width: 100%; max-width: 750px;">
                <input type="text" name="cari" value="<?= htmlspecialchars($kata_kunci); ?>" placeholder="Cari Judul, Pengarang, Penerbit..." style="flex: 2; background: #f8fafc;">

                <select name="filter_kategori" onchange="this.form.submit()" style="flex: 1; background: #f8fafc;">
                    <option value="">-- Semua Kategori --</option>
                    <?php
                    mysqli_data_seek($result_kat, 0);
                    while ($row_kat = mysqli_fetch_assoc($result_kat)):
                    ?>
                        <option value="<?= $row_kat['id_kategori']; ?>" <?= $filter_kategori == $row_kat['id_kategori'] ? 'selected' : ''; ?>>
                            <?= $row_kat['nama_kategori']; ?>
                        </option>
                    <?php endwhile; ?>
                </select>

                <button type="submit" class="btn">Saring</button>

                <?php if ($kata_kunci != '' || $filter_kategori != ''): ?>
                    <a href="buku_tampil.php" class="btn btn-danger" style="display: inline-flex; align-items: center; justify-content: center;">Reset</a>
                <?php endif; ?>
            </form>
        </div>

     
        <table>
            <thead>
                <tr>
                    <th style="width: 60px;">No</th>
                    <th style="width: 80px;">Cover</th>
                    <th>Judul Buku</th>
                    <th>Kategori</th>
                    <th>Pengarang / Penerbit</th>
                    <th style="width: 120px;">Sisa Stok</th>
                    <th style="text-align: center; width: 140px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($result_buku) == 0): ?>
                    <tr>
                        <td colspan="7" style="text-align: center; color: #64748b; padding: 30px;">Data koleksi buku tidak ditemukan.</td>
                    </tr>
                <?php else: ?>
                    <?php $no = $awal_data + 1;
                    while ($row = mysqli_fetch_assoc($result_buku)): ?>
                        <tr>
                            <td><?= $no++; ?></td>
                            <td>
                                <?php
                                $nama_file = $row['gambar'];
                                if (!empty($nama_file) && file_exists("../assets/images/" . $nama_file) && $nama_file != 'default.jpg') {
                                    $sumber_gambar = "../assets/images/" . $nama_file;
                                } else {
                                    $sumber_gambar = "../assets/images/default.jpg";
                                }
                                ?>
                                <img src="<?= $sumber_gambar; ?>" class="thumb-cover" alt="Cover">
                            </td>
                            <td>
                                <strong style="color: #0f172a; display: block; font-size: 15px;"><?= $row['judul']; ?></strong>
                                <span style="font-size: 12px; color: #94a3b8;">Tahun Terbit: <?= $row['tahun_terbit']; ?></span>
                            </td>
                            <td><span class="badge-kat"><?= $row['nama_kategori'] ?? 'Umum'; ?></span></td>
                            <td>
                                <span style="display: block; font-weight: 500;"><?= $row['pengarang']; ?></span>
                                <span style="font-size: 12px; color: #64748b;">Penerbit: <?= $row['penerbit']; ?></span>
                            </td>
                            <td>
                                <strong style="color: <?= $row['stok'] > 0 ? '#10b981' : '#ef4444'; ?>; font-size: 15px;"><?= $row['stok']; ?></strong>
                                <span style="color: #64748b; font-size: 13px;">Buku</span>
                            </td>
                            <td style="text-align: center;">
                                <div class="action-dropdown">
                                    <button class="btn-trigger" onclick="toggleDropdownMenu(event, <?= $row['id_buku']; ?>)">Aksi ▾</button>
                                    <div id="menu-target-<?= $row['id_buku']; ?>" class="dropdown-menu-content">
                                                                   
                                        <a href="buku_edit.php?id=<?= $row['id_buku']; ?>" style="color: #10b981;">Edit</a>

                                        <a href="buku_hapus.php?id=<?= $row['id_buku']; ?>" onclick="return confirm('Apakah Anda yakin ingin menghapus data buku ini secara permanen dari katalog?'); " style="color: #ef4444;">Hapus</a>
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
                    Menampilkan <strong><?= $awal_data + 1; ?></strong> - <strong><?= min($awal_data + $jumlah_data_per_halaman, $total_data); ?></strong> dari <strong><?= $total_data; ?></strong> total koleksi buku terdaftar.
                </div>

             
                <div class="pagination-list">
                 
                    <?php if ($halaman_aktif > 1): ?>
                        <a href="buku_tampil.php?halaman=<?= $halaman_aktif - 1; ?>&cari=<?= urlencode($kata_kunci); ?>&filter_kategori=<?= urlencode($filter_kategori); ?>">&laquo;</a>
                    <?php else: ?>
                        <a class="disabled-page">&laquo;</a>
                    <?php endif; ?>

                 
                    <?php if ($nomor_awal > 1) : ?>
                        <a href="buku_tampil.php?halaman=1&cari=<?= urlencode($kata_kunci); ?>&filter_kategori=<?= urlencode($filter_kategori); ?>">1</a>
                        <?php if ($nomor_awal > 2) : ?>
                            <span class="pagination-dots" style="padding: 0 4px; color: #94a3b8; font-weight: 600;">...</span>
                        <?php endif; ?>
                    <?php endif; ?>

                 
                    <?php for ($i = $nomor_awal; $i <= $nomor_akhir; $i++): ?>
                        <a href="buku_tampil.php?halaman=<?= $i; ?>&cari=<?= urlencode($kata_kunci); ?>&filter_kategori=<?= urlencode($filter_kategori); ?>" class="<?= $i == $halaman_aktif ? 'active-page' : ''; ?>"><?= $i; ?></a>
                    <?php endfor; ?>

                 
                    <?php if ($nomor_akhir < $total_halaman) : ?>
                        <?php if ($nomor_akhir < $total_halaman - 1) : ?>
                            <span class="pagination-dots" style="padding: 0 4px; color: #94a3b8; font-weight: 600;">...</span>
                        <?php endif; ?>
                        <a href="buku_tampil.php?halaman=<?= $total_halaman; ?>&cari=<?= urlencode($kata_kunci); ?>&filter_kategori=<?= urlencode($filter_kategori); ?>"><?= $total_halaman; ?></a>
                    <?php endif; ?>

                 
                    <?php if ($halaman_aktif < $total_halaman): ?>
                        <a href="buku_tampil.php?halaman=<?= $halaman_aktif + 1; ?>&cari=<?= urlencode($kata_kunci); ?>&filter_kategori=<?= urlencode($filter_kategori); ?>">&raquo;</a>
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