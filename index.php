<?php
include 'config/koneksi.php';

// 1. Logika Pagination
$jumlah_buku_per_halaman = 8;
$halaman_aktif = (isset($_GET['halaman'])) ? (int)$_GET['halaman'] : 1;
if ($halaman_aktif < 1) {
    $halaman_aktif = 1;
}
$awal_data = ($jumlah_buku_per_halaman * $halaman_aktif) - $jumlah_buku_per_halaman;

// 2. Logika Saring & Cari
$kata_kunci = isset($_GET['cari']) ? mysqli_real_escape_string($koneksi, $_GET['cari']) : '';
$filter_kategori = isset($_GET['filter_kategori']) ? mysqli_real_escape_string($koneksi, $_GET['filter_kategori']) : '';

$kondisi_sql = " WHERE 1=1 ";
if ($kata_kunci != '') {
    $kondisi_sql .= " AND (buku.judul LIKE '%$kata_kunci%' OR buku.pengarang LIKE '%$kata_kunci%') ";
}
if ($filter_kategori != '') {
    $kondisi_sql .= " AND buku.id_kategori = '$filter_kategori' ";
}

// 3. Ambil Daftar Opsi Dropdown Kategori
$query_kat = "SELECT * FROM kategori ORDER BY nama_kategori ASC";
$result_kat = mysqli_query($koneksi, $query_kat);

// 4. Hitung Batas Halaman Navigasi
$query_total = "SELECT COUNT(*) as total FROM buku $kondisi_sql";
$total_data = mysqli_fetch_assoc(mysqli_query($koneksi, $query_total))['total'];
$total_halaman = ceil($total_data / $jumlah_buku_per_halaman);
if ($total_halaman < 1) {
    $total_halaman = 1;
}

// --- LOGIKA PEMBATAS ANGKA PAGINATION KATALOG UTAMA ---
$jumlah_nomor_disekeliling = 1;
$nomor_awal = ($halaman_aktif > $jumlah_nomor_disekeliling) ? $halaman_aktif - $jumlah_nomor_disekeliling : 1;
$nomor_akhir = ($halaman_aktif < ($total_halaman - $jumlah_nomor_disekeliling)) ? $halaman_aktif + $jumlah_nomor_disekeliling : $total_halaman;


// 5. Query Menampilkan Data Terbatas
$query_buku = "SELECT buku.*, kategori.nama_kategori 
               FROM buku 
               LEFT JOIN kategori ON buku.id_kategori = kategori.id_kategori 
               $kondisi_sql
               ORDER BY id_buku DESC 
               LIMIT $awal_data, $jumlah_buku_per_halaman";
$result_buku = mysqli_query($koneksi, $query_buku);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katalog Perpustakaan - LibraryHub</title>

 
    <link rel="stylesheet" href="assets/css/publik.css">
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

    <section class="section">
        <div class="section-title">
            <div class="katalog-clock-box">
                <span class="katalog-clock-label">Waktu Live</span>
                <div class="katalog-clock-time" id="jam-sistem">00:00:00</div>
            </div>
            <h2>Jelajahi Koleksi Buku Kami</h2>
            <p>Gunakan kolom pencarian atau filter kategori untuk menemukan referensi bacaan terbaik Anda.</p>
        </div>

        <div class="search-filter-wrapper">
            <form action="" method="GET">
                <input type="text" name="cari" value="<?= htmlspecialchars($kata_kunci); ?>" placeholder="Cari berdasarkan judul buku atau nama pengarang...">

                <select name="filter_kategori">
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

                <button type="submit" class="btn">Saring Katalog</button>

                <?php if ($kata_kunci != '' || $filter_kategori != ''): ?>
                    <a href="index.php" class="btn btn-danger">Reset Filter</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="book-grid">
            <?php if (mysqli_num_rows($result_buku) == 0): ?>
                <p style="grid-column: 1/-1; text-align: center; color: #64748b; padding: 40px; font-weight: 500;">
                    Maaf, koleksi buku yang Anda cari tidak ditemukan dalam katalog perpustakaan.
                </p>
            <?php else: ?>
                <?php while ($buku = mysqli_fetch_assoc($result_buku)): ?>
                    <div class="book-card">
                        <div class="book-cover-box">
                            <?php
                            $nama_file = $buku['gambar'];
                            if (!empty($nama_file) && file_exists("assets/images/" . $nama_file) && $nama_file != 'default.jpg') {
                                $sumber_gambar = "assets/images/" . $nama_file;
                            } else {
                                $sumber_gambar = "https://unsplash.com";
                            }
                            ?>
                            <img src="<?= $sumber_gambar; ?>" alt="Cover Buku">
                        </div>
                        <div class="book-details">
                            <div>
                                <span class="book-badge"><?= $buku['nama_kategori'] ?? 'Umum'; ?></span>
                                <div class="book-title">
                                    <a href="buku_detail.php?id=<?= $buku['id_buku']; ?>">
                                        <?= $buku['judul']; ?>
                                    </a>
                                </div>
                                <p class="book-author">Karya: <?= $buku['pengarang']; ?></p>
                                <div class="book-desc"><?= $buku['deskripsi']; ?></div>
                            </div>

                            <div class="book-footer">
                                <span class="status-stok" style="color: <?= $buku['stok'] > 0 ? '#10b981' : '#ef4444'; ?>;">
                                    <?= $buku['stok'] > 0 ? 'Tersedia di Rak: ' . $buku['stok'] . ' Pcs' : 'Sedang Habis'; ?>
                                </span>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>

        <?php if ($total_data > 0): ?>
            <div class="pagination-bar">
             
                <?php if ($halaman_aktif > 1): ?>
                    <a href="index.php?halaman=<?= $halaman_aktif - 1; ?>&cari=<?= urlencode($kata_kunci); ?>&filter_kategori=<?= urlencode($filter_kategori); ?>">&laquo;</a>
                <?php else: ?>
                    <a class="disabled-page">&laquo;</a>
                <?php endif; ?>

             
                <?php if ($nomor_awal > 1) : ?>
                    <a href="index.php?halaman=1&cari=<?= urlencode($kata_kunci); ?>&filter_kategori=<?= urlencode($filter_kategori); ?>">1</a>
                    <?php if ($nomor_awal > 2) : ?>
                        <span class="pagination-dots" style="padding: 0 4px; color: #94a3b8; font-weight: 600;">...</span>
                    <?php endif; ?>
                <?php endif; ?>

             
                <?php for ($i = $nomor_awal; $i <= $nomor_akhir; $i++): ?>
                    <a href="index.php?halaman=<?= $i; ?>&cari=<?= urlencode($kata_kunci); ?>&filter_kategori=<?= urlencode($filter_kategori); ?>" class="<?= $i == $halaman_aktif ? 'active-page' : ''; ?>"><?= $i; ?></a>
                <?php endfor; ?>

             
                <?php if ($nomor_akhir < $total_halaman) : ?>
                    <?php if ($nomor_akhir < $total_halaman - 1) : ?>
                        <span class="pagination-dots" style="padding: 0 4px; color: #94a3b8; font-weight: 600;">...</span>
                    <?php endif; ?>
                    <a href="index.php?halaman=<?= $total_halaman; ?>&cari=<?= urlencode($kata_kunci); ?>&filter_kategori=<?= urlencode($filter_kategori); ?>"><?= $total_halaman; ?></a>
                <?php endif; ?>

             
                <?php if ($halaman_aktif < $total_halaman): ?>
                    <a href="index.php?halaman=<?= $halaman_aktif + 1; ?>&cari=<?= urlencode($kata_kunci); ?>&filter_kategori=<?= urlencode($filter_kategori); ?>">&raquo;</a>
                <?php else: ?>
                    <a class="disabled-page">&raquo;</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

    </section>

    <script src="assets/js/validasi_cari.js"></script>
    <script src="assets/js/jam_digital.js"></script>

</body>

</html>