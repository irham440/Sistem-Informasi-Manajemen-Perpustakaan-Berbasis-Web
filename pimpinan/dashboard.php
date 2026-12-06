<?php
session_start();
include '../config/koneksi.php';

// 1. Proteksi Hak Akses: Hanya role 'pimpinan' yang boleh masuk
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'pemimpin') {
    header("Location: ../auth/login.php");
    exit;
}

// 2. Ambil profil pimpinan yang sedang login
$id_user = $_SESSION['id_user'];
$profil_pimpinan = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM user WHERE id_user = '$id_user'"));

// 3. Query Statistik Utama (Sama seperti dashboard admin)
$hitung_buku       = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM buku"))['total'] ?? 0;
$hitung_total_stok = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT SUM(stok) AS total FROM buku"))['total'] ?? 0;
$hitung_kategori   = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM kategori"))['total'] ?? 0;
$hitung_user       = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM user WHERE role = 'anggota'"))['total'] ?? 0;
$hitung_pinjam     = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM peminjaman WHERE status = 'dipinjam'"))['total'] ?? 0;
$total_denda       = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT SUM(denda) AS total FROM detail_peminjaman"))['total'] ?? 0;
$hitung_terlambat  = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM peminjaman WHERE status = 'dipinjam' AND tgl_kembali < CURDATE()"))['total'] ?? 0;
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Pimpinan - LibraryHub</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="../assets/css/dashboard_admin.css">
</head>

<body>

    <!-- Sidebar Khusus Pimpinan (Hanya Monitoring & Laporan) -->
    <div class="sidebar">
        <h3>LibraryHub Eksekutif</h3>
        <a href="dashboard.php" class="active">Dashboard</a>
        <!-- Sesuaikan href di bawah ini dengan nama file laporan kamu di folder admin/ -->
        <a href="laporan_tampil.php">Laporan Sirkulasi</a>
        <a href="../index.php">Lihat Web Katalog</a>
        <a href="../auth/logout.php" style="color: #ef4444; margin-top: 60px;">Logout</a>
    </div>

    <div class="content">
        <div class="header">
            <h2>Dashboard Pimpinan Perpustakaan</h2>
            <div class="clock-container">
                <span class="clock-badge">WIB</span>
                <div class="clock-time" id="jam-sistem">00:00:00</div>
                <span style="color: #cbd5e1; font-size: 14px;">|</span>
                <span style="color: #64748b; font-size: 14px; font-weight: 600;"><?= date('d M Y'); ?></span>
            </div>
        </div>

        <!-- Kartu Statistik Eksekutif -->
        <div class="cards" style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 24px; margin-bottom: 40px;">
            <a href="../admin/laporan.php" class="card-link">
                <div class="card card-click">
                    <h3>Koleksi Buku</h3>
                    <h2><?= $hitung_buku; ?> <span style="font-size:14px; font-weight:normal; color:#64748b">Judul</span></h2>
                </div>
            </a>

            <a href="../admin/laporan.php" class="card-link">
                <div class="card card-click">
                    <h3>Total Stok Buku</h3>
                    <h2><?= $hitung_total_stok; ?> <span style="font-size:14px; font-weight:normal; color:#64748b">Buku</span></h2>
                </div>
            </a>

            <a href="../admin/laporan.php" class="card-link">
                <div class="card card-click">
                    <h3>Anggota Terdaftar</h3>
                    <h2><?= $hitung_user; ?> <span style="font-size:14px; font-weight:normal; color:#64748b">Mahasiswa</span></h2>
                </div>
            </a>

            <a href="../admin/laporan.php" class="card-link">
                <div class="card card-click">
                    <h3>Sirkulasi Aktif</h3>
                    <h2 style="color: #3b82f6;"><?= $hitung_pinjam; ?> <span style="font-size:14px; font-weight:normal; color:#64748b">Buku</span></h2>
                </div>
            </a>

            <a href="../admin/laporan.php" class="card-link">
                <div class="card card-click">
                    <h3>Total Pendapatan Denda</h3>
                    <h2 style="color: #10b981;">Rp <?= number_format($total_denda, 0, ',', '.'); ?></h2>
                </div>
            </a>

            <a href="../admin/laporan.php" class="card-link">
                <div class="card card-click card-danger-click" style="<?= $hitung_terlambat > 0 ? 'border-color: #fca5a5; background: #fff5f5;' : ''; ?>">
                    <h3 style="<?= $hitung_terlambat > 0 ? 'color: #b91c1c;' : ''; ?>">Keterlambatan Aktif</h3>
                    <h2 style="color: <?= $hitung_terlambat > 0 ? '#ef4444' : '#1e3a8a'; ?>;">
                        <?= $hitung_terlambat; ?>
                        <span style="font-size:14px; font-weight:normal; color:#64748b">Mahasiswa</span>
                    </h2>
                </div>
            </a>
        </div>

        <!-- Kartu Profil Pimpinan -->
        <h3 style="font-size: 14px; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 12px; font-weight: 600;">Pimpinan Perpustakaan Aktif</h3>
        <div class="profile-card">
            <div class="profile-avatar">
                <?= strtoupper(substr($profil_pimpinan['nama'] ?? 'P', 0, 1)); ?>
            </div>
            <div class="profile-details">
                <h4><?= $profil_pimpinan['nama'] ?? 'Pimpinan'; ?></h4>
                <p>ID Akses: <code><?= $profil_pimpinan['username'] ?? '-'; ?></code> &bull; Otoritas: Pimpinan Perpustakaan</p>
                <p>Email: <?= $profil_pimpinan['email'] ?? '-'; ?></p>
                <p>No. HP: <?= $profil_pimpinan['no_hp'] ?? '-'; ?></p>
            </div>
        </div>

        <!-- Grafik Rumpun Koleksi Buku -->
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

        <div class="dashboard-visual-section" style="margin-top: 40px;">
            <div class="visual-card" style="background: #ffffff; padding: 26px; border-radius: 20px; border: 1px solid #e2e8f0; box-shadow: 0 4px 10px rgba(0, 0, 0, 0.01);">
                <h3 style="margin: 0 0 20px 0; font-size: 14px; color: #64748b; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">Statistik Rumpun Koleksi Buku</h3>

                <div class="chart-container" style="display: flex; flex-direction: column; gap: 16px;">
                    <?php while ($data_bar = mysqli_fetch_assoc($result_grafik)) :
                        $persen_lebar = ($data_bar['jumlah_buku'] / $maksimal_buku) * 100;
                        if ($persen_lebar > 100) $persen_lebar = 100;
                    ?>
                        <div class="chart-item">
                            <div class="chart-label" style="display: flex; justify-content: space-between; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">
                                <span><?= $data_bar['nama_kategori']; ?></span>
                                <span style="color: #2563eb;"><?= $data_bar['jumlah_buku']; ?> Judul</span>
                            </div>
                            <div style="width: 100%; height: 12px; background: #f1f5f9; border-radius: 6px; overflow: hidden;">
                                <div style="width: <?= $persen_lebar; ?>%; height: 100%; background: linear-gradient(to right, #3b82f6, #2563eb); border-radius: 6px;"></div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        function updateJam() {
            const now = new Date();
            document.getElementById('jam-sistem').innerText = now.toTimeString().split(' ')[0];
        }
        setInterval(updateJam, 1000);
        updateJam();
    </script>
</body>
</html>
