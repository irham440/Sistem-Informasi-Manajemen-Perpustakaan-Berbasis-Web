<?php
session_start();
include '../config/koneksi.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    echo "<script>alert('Akses Ditolak!'); window.location='../auth/login.php';</script>";
    exit;
}

$jumlah_data_per_halaman = 5;
$halaman_aktif = (isset($_GET['halaman'])) ? (int)$_GET['halaman'] : 1;
if ($halaman_aktif < 1) {
    $halaman_aktif = 1;
}
$awal_data = ($jumlah_data_per_halaman * $halaman_aktif) - $jumlah_data_per_halaman;

$kata_kunci   = isset($_GET['cari']) ? mysqli_real_escape_string($koneksi, $_GET['cari']) : '';
$tipe_filter  = isset($_GET['tipe_filter']) ? mysqli_real_escape_string($koneksi, $_GET['tipe_filter']) : 'semua';
$pilihan_tgl  = isset($_GET['pilihan_tanggal']) ? mysqli_real_escape_string($koneksi, $_GET['pilihan_tanggal']) : date('Y-m-d');

$kondisi_sql = " WHERE peminjaman.status = 'dipinjam' ";

if ($kata_kunci != '') {
    $kondisi_sql .= " AND (user.nama LIKE '%$kata_kunci%' OR user.username LIKE '%$kata_kunci%') ";
}

// LOGIKA PENYARINGAN KALENDER BERDASARKAN TANGGAL JATUH TEMPO (tgl_kembali)
if ($tipe_filter === 'hari') {
    $kondisi_sql .= " AND peminjaman.tgl_kembali = '$pilihan_tgl' ";
} else if ($tipe_filter === 'minggu') {
    $kondisi_sql .= " AND peminjaman.tgl_kembali BETWEEN '$pilihan_tgl' AND DATE_ADD('$pilihan_tgl', INTERVAL 7 DAY) ";
} else if ($tipe_filter === 'bulan') {
    $bulan_pilihan = date('m', strtotime($pilihan_tgl));
    $tahun_pilihan = date('Y', strtotime($pilihan_tgl));
    $kondisi_sql .= " AND MONTH(peminjaman.tgl_kembali) = '$bulan_pilihan' AND YEAR(peminjaman.tgl_kembali) = '$tahun_pilihan' ";
} else if ($tipe_filter === 'tahun') {
    $tahun_pilihan = date('Y', strtotime($pilihan_tgl));
    $kondisi_sql .= " AND YEAR(peminjaman.tgl_kembali) = '$tahun_pilihan' ";
}


// 3. Hitung Total Data Sesuai Filter untuk Pagination
$query_total = "SELECT COUNT(DISTINCT peminjaman.id_pinjam) as total 
                FROM peminjaman
                INNER JOIN detail_peminjaman ON peminjaman.id_pinjam = detail_peminjaman.id_pinjam
                INNER JOIN user ON peminjaman.id_user = user.id_user
                $kondisi_sql";


$total_data = mysqli_fetch_assoc(mysqli_query($koneksi, $query_total))['total'];
$total_halaman = ceil($total_data / $jumlah_data_per_halaman);
if ($total_halaman < 1) {
    $total_halaman = 1;
}

$jumlah_nomor_disekeliling = 1;
$nomor_awal = ($halaman_aktif > $jumlah_nomor_disekeliling) ? $halaman_aktif - $jumlah_nomor_disekeliling : 1;
$nomor_akhir = ($halaman_aktif < ($total_halaman - $jumlah_nomor_disekeliling)) ? $halaman_aktif + $jumlah_nomor_disekeliling : $total_halaman;


$query_tampil = "SELECT peminjaman.id_pinjam, user.nama AS nama_mahasiswa, user.username AS nim, 
                        buku.judul AS judul_buku, peminjaman.tgl_pinjam, peminjaman.tgl_kembali
                 FROM peminjaman
                 INNER JOIN detail_peminjaman ON peminjaman.id_pinjam = detail_peminjaman.id_pinjam
                 INNER JOIN user ON peminjaman.id_user = user.id_user
                 INNER JOIN buku ON detail_peminjaman.id_buku = buku.id_buku
                 $kondisi_sql
                 GROUP BY peminjaman.id_pinjam 
                 ORDER BY peminjaman.id_pinjam DESC 
                 LIMIT $awal_data, $jumlah_data_per_halaman";

$result = mysqli_query($koneksi, $query_tampil);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitoring Sirkulasi - LibraryHub Staff</title>

 
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="../assets/css/pagination.css">
</head>

<body>

 
    <div class="sidebar">
        <h3>LibraryHub Staff</h3>
        <a href="dashboard.php">Dashboard</a>
        <a href="buku_tampil.php">Kelola Data Buku</a>
        <a href="anggota_tampil.php">Kelola Anggota</a>
        <a href="transaksi_pantau.php" class="active">Kelola Peminjaman</a>
        <a href="../index.php">Lihat Web Katalog</a>
        <a href="../auth/logout.php" style="color: #ef4444; margin-top: 60px;">Logout</a>
    </div>

 
    <div class="content">
        <div class="header">
            <h2>Daftar Buku yang Sedang Dipinjam</h2>
            <a href="transaksi_pinjam.php" class="btn btn-success">+ Tambah Transaksi Pinjam</a>
        </div>

        <div class="filter-box" style="display: flex; flex-wrap: wrap; gap: 15px; justify-content: space-between; align-items: center;">
            <form action="" method="GET" style="display: flex; align-items: center; gap: 12px; width: 100%; max-width: 850px;">

                <input type="text" name="cari" value="<?= htmlspecialchars($kata_kunci); ?>" placeholder="Cari Nama atau NIM..." style="flex: 2; background: #f8fafc;">

                <select name="tipe_filter" style="flex: 1.5; background: #f8fafc; padding: 10px; border-radius: 8px; border: 1px solid #cbd5e1; font-size: 13px; font-weight: 500; cursor: pointer;">
                    <option value="semua" <?= $tipe_filter == 'semua' ? 'selected' : ''; ?>>-- Semua Transaksi Aktif --</option>
                    <option value="hari" <?= $tipe_filter == 'hari' ? 'selected' : ''; ?>>Harian</option>
                    <option value="minggu" <?= $tipe_filter == 'minggu' ? 'selected' : ''; ?>>Mingguan (7 Hari)</option>
                    <option value="bulan" <?= $tipe_filter == 'bulan' ? 'selected' : ''; ?>>Bulanan</option>
                    <option value="tahun" <?= $tipe_filter == 'tahun' ? 'selected' : ''; ?>>Tahunan</option>
                </select>

                <input type="date" name="pilihan_tanggal" value="<?= $pilihan_tgl; ?>" style="flex: 1.5; background: #f8fafc; padding: 8px 10px; border-radius: 8px; border: 1px solid #cbd5e1; font-size: 13px;">

                <button type="submit" class="btn">Saring</button>

                <?php if ($kata_kunci != '' || $tipe_filter !== 'semua'): ?>
                    <a href="transaksi_pantau.php" class="btn btn-danger" style="display: inline-flex; align-items: center; justify-content: center;">Reset</a>
                <?php endif; ?>

            </form>
        </div>


        <table>
            <thead>
                <tr>
                    <th style="width: 50px;">No</th>
                    <th style="width: 110px;">Nota Pinjam</th>
                    <th>Identitas Mahasiswa</th>
                    <th>Judul Buku Fisik</th>
                    <th>Tanggal Pinjam</th>
                    <th>Tenggat Kembali</th>
                    <th>Status / Denda</th>
                    <th style="text-align: center; width: 110px;">Pilihan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($result) == 0): ?>
                    <tr>
                        <td colspan="8" style="text-align: center; color: #64748b; padding: 40px;">Data sirkulasi tidak ditemukan.</td>
                    </tr>
                <?php else: ?>
                    <?php $no = $awal_data + 1;
                    while ($row = mysqli_fetch_assoc($result)): ?>
                        <tr>
                            <td><?= $no++; ?></td>
                            <td>
                                <a href="transaksi_detail.php?id=<?= $row['id_pinjam']; ?>" style="color: #2563eb; font-weight: 700; text-decoration: none;">
                                    #TRX-<?= str_pad($row['id_pinjam'], 4, '0', STR_PAD_LEFT); ?>
                                </a>
                            </td>
                            <td>
                                <strong style="color: #0f172a; display: block; font-size: 14px;"><?= $row['nama_mahasiswa']; ?></strong>
                                <span style="font-size: 12px; color: #64748b;">NIM: <?= $row['nim']; ?></span>
                            </td>
                            <td><span style="font-weight: 500; color: #334155;"><?= $row['judul_buku']; ?></span></td>
                            <td><?= date('d M Y', strtotime($row['tgl_pinjam'])); ?></td>
                            <td><?= date('d M Y', strtotime($row['tgl_kembali'])); ?></td>

                         
                         
                            <td style="text-align: center; vertical-align: middle;">
                                <?php
                                $tgl_sekarang = time();
                                $tgl_wajib_kembali = strtotime($row['tgl_kembali']);

                                if ($tgl_sekarang > $tgl_wajib_kembali) {
                                   
                                    $selisih_hari = floor(($tgl_sekarang - $tgl_wajib_kembali) / (60 * 60 * 24));
                                    $total_denda = $selisih_hari * 1000;

                                   
                                    echo "<div style='display: flex; flex-direction: column; align-items: center; gap: 4px; justify-content: center;'>";

                                   
                                    echo "<span class='badge-status' style='display: inline-block; min-width: 140px; text-align: center; color:#ef4444; font-weight:700; background:#fef2f2; padding:5px 10px; border-radius:6px; font-size:11px; border:1px solid #fee2e2;'>";
                                    echo "Terlambat " . $selisih_hari . " Hari";
                                    echo "</span>";

                                   
                                    echo "<span class='badge-status' style='display: inline-block; min-width: 140px; text-align: center; color:#ea580c; font-weight:700; background:#fff7ed; padding:5px 10px; border-radius:6px; font-size:11px; border:1px solid #ffedd5;'>";
                                    echo "Denda: Rp" . number_format($total_denda, 0, ',', '.');
                                    echo "</span>";

                                    echo "</div>";
                                } else {
                                   
                                    echo "<div style='display: flex; justify-content: center;'>";
                                    echo "<span class='badge-status' style='display: inline-block; min-width: 140px; text-align: center; color:#10b981; font-weight:600; background:#ecfdf5; padding:6px 12px; border-radius:6px; font-size:11px; border:1px solid #d1fae5;'>";
                                    echo "Sedang Dipinjam";
                                    echo "</span>";
                                    echo "</div>";
                                }
                                ?>
                            </td>


                         
                            <td style="text-align: center;">
                                <div class="action-dropdown">
                                    <button class="btn-trigger" onclick="toggleDropdownMenu(event, <?= $row['id_pinjam']; ?>)">Aksi ▾</button>
                                    <div id="menu-target-<?= $row['id_pinjam']; ?>" class="dropdown-menu-content">
                                        <a href="transaksi_detail.php?id=<?= $row['id_pinjam']; ?>">Detail Nota</a>

                                     
                                        <a href="#" onclick="konfirmasiAksiSirkulasi(event, 'transaksi_selesai.php?id=<?= $row['id_pinjam']; ?>', 'selesai')" style="color: #10b981;">Selesai Pinjam</a>

                                     
                                        <a href="#" onclick="konfirmasiAksiSirkulasi(event, 'transaksi_hapus.php?id=<?= $row['id_pinjam']; ?>', 'hapus')" style="color: #ef4444;">Hapus Riwayat</a>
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
                    Menampilkan <strong><?= $awal_data + 1; ?></strong> - <strong><?= min($awal_data + $jumlah_data_per_halaman, $total_data); ?></strong> dari <strong><?= $total_data; ?></strong> total sirkulasi aktif.
                </div>

                <div class="pagination-list">
                 
                    <?php if ($halaman_aktif > 1): ?>
                        <a href="transaksi_pantau.php?halaman=<?= $halaman_aktif - 1; ?>&cari=<?= urlencode($kata_kunci); ?>&tipe_filter=<?= urlencode($tipe_filter); ?>&pilihan_tanggal=<?= urlencode($pilihan_tgl); ?>">&laquo;</a>
                    <?php else: ?>
                        <a class="disabled-page">&laquo;</a>
                    <?php endif; ?>

                 
                    <?php if ($nomor_awal > 1) : ?>
                        <a href="transaksi_pantau.php?halaman=1&cari=<?= urlencode($kata_kunci); ?>&tipe_filter=<?= urlencode($tipe_filter); ?>&pilihan_tanggal=<?= urlencode($pilihan_tgl); ?>">1</a>
                        <?php if ($nomor_awal > 2) : ?>
                            <span class="pagination-dots" style="padding: 0 4px; color: #94a3b8; font-weight: 600;">...</span>
                        <?php endif; ?>
                    <?php endif; ?>

                 
                    <?php for ($i = $nomor_awal; $i <= $nomor_akhir; $i++): ?>
                        <a href="transaksi_pantau.php?halaman=<?= $i; ?>&cari=<?= urlencode($kata_kunci); ?>&tipe_filter=<?= urlencode($tipe_filter); ?>&pilihan_tanggal=<?= urlencode($pilihan_tgl); ?>" class="<?= $i == $halaman_aktif ? 'active-page' : ''; ?>"><?= $i; ?></a>
                    <?php endfor; ?>

                 
                    <?php if ($nomor_akhir < $total_halaman) : ?>
                        <?php if ($nomor_akhir < $total_halaman - 1) : ?>
                            <span class="pagination-dots" style="padding: 0 4px; color: #94a3b8; font-weight: 600;">...</span>
                        <?php endif; ?>
                        <a href="transaksi_pantau.php?halaman=<?= $total_halaman; ?>&cari=<?= urlencode($kata_kunci); ?>&tipe_filter=<?= urlencode($tipe_filter); ?>&pilihan_tanggal=<?= urlencode($pilihan_tgl); ?>"><?= $total_halaman; ?></a>
                    <?php endif; ?>

                 
                    <?php if ($halaman_aktif < $total_halaman): ?>
                        <a href="transaksi_pantau.php?halaman=<?= $halaman_aktif + 1; ?>&cari=<?= urlencode($kata_kunci); ?>&tipe_filter=<?= urlencode($tipe_filter); ?>&pilihan_tanggal=<?= urlencode($pilihan_tgl); ?>">&raquo;</a>
                    <?php else: ?>
                        <a class="disabled-page">&raquo;</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>


    </div>

 
    <script src="../assets/js/dropdown_transaksi.js"></script>
    <script src="../assets/js/konfirmasi_aksi_sirkulasi.js"></script>
    <script src="../assets/js/notofikasi_sistem.js"></script>
</body>

</html>