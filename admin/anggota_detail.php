<?php
session_start();
include '../config/koneksi.php';

// Proteksi halaman admin
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    echo "<script>alert('Akses Ditolak!'); window.location='../auth/login.php';</script>";
    exit;
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: anggota_tampil.php");
    exit;
}

$id_user = mysqli_real_escape_string($koneksi, $_GET['id']);

// 1. Ambil Data Identitas Anggota
$anggota = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM user WHERE id_user = '$id_user' AND role = 'anggota'"));
if (!$anggota) {
    echo "<script>alert('Anggota tidak ditemukan!'); window.location='anggota_tampil.php';</script>";
    exit;
}

// 2. Ambil Daftar Kategori untuk Opsi Dropdown Saring
$result_drop_kategori = mysqli_query($koneksi, "SELECT * FROM kategori ORDER BY nama_kategori ASC");

// 3. Tangkap Parameter Filter dari URL
$kata_kunci = isset($_GET['cari']) ? mysqli_real_escape_string($koneksi, trim($_GET['cari'])) : '';
$filter_kategori = isset($_GET['filter_kategori']) ? mysqli_real_escape_string($koneksi, $_GET['filter_kategori']) : '';

$kondisi_sql = "";
if ($kata_kunci != '') {
    $kondisi_sql .= " AND (buku.judul LIKE '%$kata_kunci%' OR buku.pengarang LIKE '%$kata_kunci%') ";
}
if ($filter_kategori != '') {
    $kondisi_sql .= " AND buku.id_kategori = '$filter_kategori' ";
}

// =========================================================================
// 4. LOGIKA PAGINATION YANG MENCONTEK 100% RUMUS TRANSAKSI_PANTAU (ANTI-LOOP)
// =========================================================================
$jumlah_data_per_halaman = 5;

// --- MATEMATIKA PAGINATION LAJUR AKTIF (DIPINJAM) ---
$halaman_aktif_buku = (isset($_GET['hlm_aktif'])) ? (int)$_GET['hlm_aktif'] : 1;
if ($halaman_aktif_buku < 1) {
    $halaman_aktif_buku = 1;
}
$awal_data_aktif = ($jumlah_data_per_halaman * $halaman_aktif_buku) - $jumlah_data_per_halaman;

$total_aktif = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM peminjaman INNER JOIN detail_peminjaman ON peminjaman.id_pinjam = detail_peminjaman.id_pinjam INNER JOIN buku ON detail_peminjaman.id_buku = buku.id_buku WHERE peminjaman.id_user = '$id_user' AND peminjaman.status = 'dipinjam' $kondisi_sql"))['total'];
$total_hlm_aktif = ceil($total_aktif / $jumlah_data_per_halaman);
if ($total_hlm_aktif < 1) {
    $total_hlm_aktif = 1;
}

// --- MATEMATIKA PAGINATION LAJUR ARSIP (SELESAI) ---
$halaman_selesai_buku = (isset($_GET['hlm_selesai'])) ? (int)$_GET['hlm_selesai'] : 1;
if ($halaman_selesai_buku < 1) {
    $halaman_selesai_buku = 1;
}
$awal_data_selesai = ($jumlah_data_per_halaman * $halaman_selesai_buku) - $jumlah_data_per_halaman;

$total_selesai = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM peminjaman INNER JOIN detail_peminjaman ON peminjaman.id_pinjam = detail_peminjaman.id_pinjam INNER JOIN buku ON detail_peminjaman.id_buku = buku.id_buku WHERE peminjaman.id_user = '$id_user' AND peminjaman.status = 'selesai' $kondisi_sql"))['total'];
$total_hlm_selesai = ceil($total_selesai / $jumlah_data_per_halaman);
if ($total_hlm_selesai < 1) {
    $total_hlm_selesai = 1;
}

// =========================================================================
// 5. QUERY UTAMA DENGAN FILTER LIMIT DAN OFFSET YANG AKURAT
// =========================================================================
$result_aktif = mysqli_query($koneksi, "SELECT peminjaman.*, buku.judul, buku.gambar, kategori.nama_kategori
                FROM peminjaman
                INNER JOIN detail_peminjaman ON peminjaman.id_pinjam = detail_peminjaman.id_pinjam
                INNER JOIN buku ON detail_peminjaman.id_buku = buku.id_buku
                LEFT JOIN kategori ON buku.id_kategori = kategori.id_kategori
                WHERE peminjaman.id_user = '$id_user' AND peminjaman.status = 'dipinjam' $kondisi_sql
                ORDER BY peminjaman.id_pinjam DESC 
                LIMIT $awal_data_aktif, $jumlah_data_per_halaman");

$result_selesai = mysqli_query($koneksi, "SELECT peminjaman.*, buku.judul, buku.gambar, detail_peminjaman.denda, kategori.nama_kategori
                  FROM peminjaman
                  INNER JOIN detail_peminjaman ON peminjaman.id_pinjam = detail_peminjaman.id_pinjam
                  INNER JOIN buku ON detail_peminjaman.id_buku = buku.id_buku
                  LEFT JOIN kategori ON buku.id_kategori = kategori.id_kategori
                  WHERE peminjaman.id_user = '$id_user' AND peminjaman.status = 'selesai' $kondisi_sql
                  ORDER BY peminjaman.id_pinjam DESC 
                  LIMIT $awal_data_selesai, $jumlah_data_per_halaman");


?>


<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Kanban - <?= $anggota['nama']; ?></title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="../assets/css/kanban_anggota.css">
</head>

<body>

 
    <div class="sidebar">
        <h3>LibraryHub Staff</h3>
        <a href="dashboard.php">Dashboard</a>
        <a href="buku_tampil.php">Kelola Data Buku</a>
        <a href="anggota_tampil.php" class="active">Kelola Anggota</a>
        <a href="transaksi_pantau.php">Pantau Peminjaman</a>
        <a href="../index.php">Lihat Web Katalog</a>
        <a href="../auth/logout.php" style="color: #ef4444; margin-top: 60px;">Logout</a>
    </div>

 
    <div class="content">
        <div class="header">
            <h2>Profil & Papan Kerja Anggota</h2>
            <a href="anggota_tampil.php" class="btn" style="background: #64748b;">&larr; Kembali</a>
        </div>

     
        <div class="form-card" style="max-width: 100%; margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h3 style="margin: 0 0 6px 0; font-size: 20px; color: #2563eb;"><?= $anggota['nama']; ?></h3>
                <p style="margin: 0; font-size: 13px; color: #64748b;">NIM / ID Anggota: <code><?= $anggota['username']; ?></code></p>
                <p style="margin: 4px 0 0 0; font-size: 13px; color: #475569;">✉️ Email: <?= $anggota['email']; ?> &bull;  WA: <?= $anggota['no_hp']; ?></p>
            </div>
            <a href="anggota_edit.php?id=<?= $id_user; ?>" class="btn">Ubah Kontak</a>
        </div>

     
        <div class="filter-box">
            <form action="" method="GET" style="display: flex; gap: 12px; align-items: center;">
                <input type="hidden" name="id" value="<?= $id_user; ?>">

                <input type="text" name="cari" value="<?= htmlspecialchars($kata_kunci); ?>" placeholder="Cari judul buku atau penulis di papan kanban...">

                <select name="filter_kategori" onchange="this.form.submit()">
                    <option value="">-- Semua Kategori --</option>
                    <?php
                    if ($result_drop_kategori) {
                        while ($row_drop_kat = mysqli_fetch_assoc($result_drop_kategori)) {
                            $selected = ($filter_kategori == $row_drop_kat['id_kategori']) ? 'selected' : '';
                            echo "<option value='" . $row_drop_kat['id_kategori'] . "' " . $selected . ">" . $row_drop_kat['nama_kategori'] . "</option>";
                        }
                    }
                    ?>
                </select>

                <button type="submit" class="btn">Saring</button>
                <?php if ($kata_kunci != '' || $filter_kategori != ''): ?>
                    <a href="anggota_detail.php?id=<?= $id_user; ?>" class="btn btn-danger" style="display: inline-flex; align-items: center; justify-content: center;">Reset</a>
                <?php endif; ?>
            </form>
        </div>
     
        <div class="kanban-board">

         
            <div class="kanban-column column-aktif">
                <h3>Sedang Membawa Buku (<?= $total_aktif; ?>)</h3>
                <div class="kanban-cards-wrapper">
                    <?php if (mysqli_num_rows($result_aktif) == 0): ?>
                        <p style="font-size:13px; color:#94a3b8; text-align:center; padding: 30px 0;">Tidak ada tanggungan peminjaman aktif.</p>
                    <?php else: ?>
                        <?php while ($b = mysqli_fetch_assoc($result_aktif)): ?>
                            <div class="kanban-card">
                                <?php
                                $nama_file = $b['gambar'];
                                if (!empty($nama_file) && file_exists("../assets/images/" . $nama_file) && $nama_file != 'default.jpg') {
                                    $sumber_gambar = "../assets/images/" . $nama_file;
                                } else {
                                    $sumber_gambar = "https://unsplash.com";
                                }
                                ?>
                                <img src="<?= $sumber_gambar; ?>" alt="Cover Buku">
                                <div class="card-info">
                                    <strong><?= $b['judul']; ?></strong>
                                    <p style="font-size:11px; color:#3b82f6; font-weight:600; margin-bottom:3px;">Kategori: <?= $b['nama_kategori'] ?? 'Umum'; ?></p>
                                    <p>Pinjam: <?= date('d M Y', strtotime($b['tgl_pinjam'])); ?></p>

                                 
                                    <?php
                                    $tgl_sekarang = time();
                                    $tgl_wajib_kembali = strtotime($b['tgl_kembali']);
                                    $apakah_telat = ($tgl_sekarang > $tgl_wajib_kembali);
                                    ?>
                                    <p style="color: <?= $apakah_telat ? '#ef4444' : '#64748b'; ?>; font-weight: 600;">
                                        Batas: <?= date('d M Y', $tgl_wajib_kembali); ?>
                                    </p>

                                    <?php
                                    if ($apakah_telat) {
                                        $selisih_hari = floor(($tgl_sekarang - $tgl_wajib_kembali) / (60 * 60 * 24));
                                        if ($selisih_hari > 0) {
                                            $total_denda = $selisih_hari * 1000;
                                            echo "<div class='card-badge-denda'>Terlambat " . $selisih_hari . " Hari (Denda: Rp" . number_format($total_denda, 0, ',', '.') . ")</div>";
                                        }
                                    }
                                    ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </div>

             
                <?php if ($total_aktif > 0): ?>
                    <div class="kanban-pagination">
                        <?php if ($halaman_aktif_buku > 1): ?>
                            <a href="anggota_detail.php?id=<?= $id_user; ?>&hlm_aktif=<?= $halaman_aktif_buku - 1; ?>&hlm_selesai=<?= $halaman_selesai_buku; ?>&cari=<?= urlencode($kata_kunci); ?>&filter_kategori=<?= urlencode($filter_kategori); ?>">&laquo;</a>
                        <?php else: ?>
                            <span class="disabled">&laquo;</span>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $total_hlm_aktif; $i++): ?>
                            <a href="anggota_detail.php?id=<?= $id_user; ?>&hlm_aktif=<?= $i; ?>&hlm_selesai=<?= $halaman_selesai_buku; ?>&cari=<?= urlencode($kata_kunci); ?>&filter_kategori=<?= urlencode($filter_kategori); ?>" class="<?= $i == $halaman_aktif_buku ? 'active-page' : ''; ?>"><?= $i; ?></a>
                        <?php endfor; ?>

                        <?php if ($halaman_aktif_buku < $total_hlm_aktif): ?>
                            <a href="anggota_detail.php?id=<?= $id_user; ?>&hlm_aktif=<?= $halaman_aktif_buku + 1; ?>&hlm_selesai=<?= $halaman_selesai_buku; ?>&cari=<?= urlencode($kata_kunci); ?>&filter_kategori=<?= urlencode($filter_kategori); ?>">&raquo;</a>
                        <?php else: ?>
                            <span class="disabled">&raquo;</span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

         
            <div class="kanban-column column-selesai">
                `<h3>Histori Selesai (<?= $total_selesai; ?>)</h3>
                <div class="kanban-cards-wrapper">
                    <?php if (mysqli_num_rows($result_selesai) == 0): ?>
                        <p style="font-size:13px; color:#94a3b8; text-align:center; padding: 30px 0;">Belum memiliki riwayat arsip peminjaman.</p>
                    <?php else: ?>
                        <?php while ($b = mysqli_fetch_assoc($result_selesai)): ?>
                            <div class="kanban-card" style="opacity: 0.85;">
                                <?php
                                $nama_file = $b['gambar'];
                                if (!empty($nama_file) && file_exists("../assets/images/" . $nama_file) && $nama_file != 'default.jpg') {
                                    $sumber_gambar = "../assets/images/" . $nama_file;
                                } else {
                                    $sumber_gambar = "https://unsplash.com";
                                }
                                ?>
                                <img src="<?= $sumber_gambar; ?>" alt="Cover Buku">
                                <div class="card-info">
                                    <strong><?= $b['judul']; ?></strong>
                                    <p style="font-size:11px; color:#10b981; font-weight:600; margin-bottom:3px;">Kategori: <?= $b['nama_kategori'] ?? 'Umum'; ?></p>
                                    <p>Dipinjam: <?= date('d M Y', strtotime($b['tgl_pinjam'])); ?></p>
                                    <p style="color: #10b981; font-weight: 700; margin-top: 4px; font-size: 11px;">Sudah Dikembalikan</p>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </div>

             
                <?php if ($total_selesai > 0): ?>
                    <div class="kanban-pagination">
                        <?php if ($halaman_selesai_buku > 1): ?>
                            <a href="anggota_detail.php?id=<?= $id_user; ?>&hlm_aktif=<?= $halaman_aktif_buku; ?>&hlm_selesai=<?= $halaman_selesai_buku - 1; ?>&cari=<?= urlencode($kata_kunci); ?>&filter_kategori=<?= urlencode($filter_kategori); ?>">&laquo;</a>
                        <?php else: ?>
                            <span class="disabled">&laquo;</span>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $total_hlm_selesai; $i++): ?>
                            <a href="anggota_detail.php?id=<?= $id_user; ?>&hlm_aktif=<?= $halaman_aktif_buku; ?>&hlm_selesai=<?= $i; ?>&cari=<?= urlencode($kata_kunci); ?>&filter_kategori=<?= urlencode($filter_kategori); ?>" class="<?= $i == $halaman_selesai_buku ? 'active-page' : ''; ?>"><?= $i; ?></a>
                        <?php endfor; ?>

                        <?php if ($halaman_selesai_buku < $total_hlm_selesai): ?>
                            <a href="anggota_detail.php?id=<?= $id_user; ?>&hlm_aktif=<?= $halaman_aktif_buku; ?>&hlm_selesai=<?= $halaman_selesai_buku + 1; ?>&cari=<?= urlencode($kata_kunci); ?>&filter_kategori=<?= urlencode($filter_kategori); ?>">&raquo;</a>
                        <?php else: ?>
                            <span class="disabled">&raquo;</span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

        </div> <!-- Penutup .kanban-board -->
    </div> <!-- Penutup .content -->

</body>

</html>