<?php
session_start();
include '../config/koneksi.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'pemimpin') {
    header("Location: ../auth/login.php");
    exit;
}

// 1. Ambil Parameter Filter dari Form URL (Tambahkan jenis_laporan)
// 1. Ambil Parameter Filter dari Form URL
$jenis_laporan = isset($_GET['jenis_laporan']) ? $_GET['jenis_laporan'] : 'sirkulasi';
$tipe_filter   = isset($_GET['tipe_filter']) ? $_GET['tipe_filter'] : 'hari';
$pilihan_tgl   = isset($_GET['pilihan_tanggal']) ? $_GET['pilihan_tanggal'] : date('Y-m-d');

// 2. Set Kondisi SQL Berdasarkan Opsi Pilihan Waktu Admin
// 2. Set Kondisi SQL Berdasarkan Opsi Pilihan Dokumen Admin (Sirkulasi vs Keuangan vs Terfavorit)
// 2. Set Kondisi SQL Berdasarkan Opsi Pilihan Dokumen Admin (Sirkulasi vs Keuangan vs Terfavorit)
// 2. REVISI LOGIKA UTAMA (SANGAT LOGIS UNTUK PIMPINAN): Menyaring berdasarkan waktu UANG MASUK KAS
$kondisi_waktu = "";
if ($jenis_laporan === 'sirkulasi') {

    $kondisi_waktu = " WHERE peminjaman.status = 'selesai' ";
} else if ($jenis_laporan === 'keuangan') {

    $kondisi_waktu = " WHERE peminjaman.status = 'selesai' AND detail_peminjaman.denda > 0 ";
} else {
    $kondisi_waktu = " WHERE peminjaman.id_pinjam IS NOT NULL ";
}

// STRUKTUR FILTER PERIODE DIUBAH MENGGUNAKAN 'tgl_dikembalikan' (BUKAN tgl_pinjam LAGI!)
// --- FUNGSI UNIVERSAL UNTUK MENGUBAH BULAN INGGRIS KE INDONESIA LENGKAP ---
function bulan_indo_lengkap($tanggal)
{
    $bulan_inggris = array('January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December');
    $bulan_indo    = array('Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember');

    $format_inggris = date('d F Y', strtotime($tanggal));
    return str_replace($bulan_inggris, $bulan_indo, $format_inggris);
}

// UBAH SETIAP VARIABEL $label_periode PADA PERCABANGAN IF-ELSE ANDA MENJADI:
if ($tipe_filter === 'hari') {
    $kondisi_waktu .= " AND detail_peminjaman.tgl_dikembalikan = '$pilihan_tgl' ";
    $label_periode = "Hari Ini (" . bulan_indo_lengkap($pilihan_tgl) . ")";
} else if ($tipe_filter === 'minggu') {
    $kondisi_waktu .= " AND detail_peminjaman.tgl_dikembalikan BETWEEN '$pilihan_tgl' AND DATE_ADD('$pilihan_tgl', INTERVAL 7 DAY) ";
    $tgl_akhir_otomatis = date('Y-m-d', strtotime($pilihan_tgl . ' + 7 days'));
    $label_periode = "Mingguan (" . bulan_indo_lengkap($pilihan_tgl) . " s/d " . bulan_indo_lengkap($tgl_akhir_otomatis) . ")";
} else if ($tipe_filter === 'bulan') {
    $bulan_pilihan = date('m', strtotime($pilihan_tgl));
    $tahun_pilihan = date('Y', strtotime($pilihan_tgl));
    $kondisi_waktu .= " AND MONTH(detail_peminjaman.tgl_dikembalikan) = '$bulan_pilihan' AND YEAR(detail_peminjaman.tgl_dikembalikan) = '$tahun_pilihan' ";


    $nama_bulan_saja = str_replace($bulan_inggris, $bulan_indo, date('F Y', strtotime($pilihan_tgl)));
    $label_periode = "Bulan Ini (" . $nama_bulan_saja . ")";
} else if ($tipe_filter === 'tahun') {
    $tahun_pilihan = date('Y', strtotime($pilihan_tgl));
    $kondisi_waktu .= " AND YEAR(detail_peminjaman.tgl_dikembalikan) = '$tahun_pilihan' ";
    $label_periode = "Tahun Ini (" . $tahun_pilihan . ")";
} else {
    $label_periode = "Keseluruhan Data";
}


// 3. Query Utama Ambil Data Gabungan (Mengunci variabel denda murni dari database)
if ($jenis_laporan === 'sirkulasi' || $jenis_laporan === 'keuangan') {
    $query_laporan = "SELECT peminjaman.*, user.nama, buku.judul, detail_peminjaman.denda
                      FROM peminjaman
                      INNER JOIN user ON peminjaman.id_user = user.id_user
                      INNER JOIN detail_peminjaman ON peminjaman.id_pinjam = detail_peminjaman.id_pinjam
                      INNER JOIN buku ON detail_peminjaman.id_buku = buku.id_buku
                      $kondisi_waktu
                      ORDER BY peminjaman.id_pinjam DESC";
} else {

    $query_laporan = "SELECT buku.judul, buku.pengarang, buku.penerbit, COUNT(detail_peminjaman.id_buku) as total_dipinjam
                      FROM detail_peminjaman
                      INNER JOIN peminjaman ON detail_peminjaman.id_pinjam = peminjaman.id_pinjam
                      INNER JOIN buku ON detail_peminjaman.id_buku = buku.id_buku
                      $kondisi_waktu
                      GROUP BY detail_peminjaman.id_buku
                      ORDER BY total_dipinjam DESC
                      LIMIT 10";
}
$result_laporan = mysqli_query($koneksi, $query_laporan);

// 4. Hitung Total Akumulasi Uang Kas Masuk Khusus Laporan Keuangan dari database riil
$total_kas_denda = 0;
if ($jenis_laporan === 'keuangan') {
    $query_total = "SELECT SUM(detail_peminjaman.denda) as total_masuk 
                    FROM detail_peminjaman 
                    INNER JOIN peminjaman ON detail_peminjaman.id_pinjam = peminjaman.id_pinjam 
                    $kondisi_waktu";
    $total_kas_denda = (int)mysqli_fetch_assoc(mysqli_query($koneksi, $query_total))['total_masuk'];
}

// Hitung total baris lembar dokumen transaksi yang masuk saringan
$total_baris_laporan = mysqli_num_rows($result_laporan);

// Hitung total mahasiswa unik (tanpa duplikat) yang masuk ke dalam baris laporan
$query_mhs_unik = "SELECT COUNT(DISTINCT peminjaman.id_user) as total_mhs FROM peminjaman 
                   INNER JOIN detail_peminjaman ON peminjaman.id_pinjam = detail_peminjaman.id_pinjam $kondisi_waktu";
$total_mhs_unik = (int)mysqli_fetch_assoc(mysqli_query($koneksi, $query_mhs_unik))['total_mhs'];
?>



<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Sistem Pelaporan Sirkulasi - LibraryHub</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="../assets/css/laporan_cetak.css">
</head>

<body>


    <div class="sidebar">
        <h3>LibraryHub Eksekutif</h3>
        <a href="dashboard.php">Dashboard</a>
        <!-- Sesuaikan href di bawah ini dengan nama file laporan kamu di folder admin/ -->
        <a href="laporan_tampil.php" class="active">Laporan Sirkulasi</a>
        <a href="../index.php">Lihat Web Katalog</a>
        <a href="../auth/logout.php" style="color: #ef4444; margin-top: 60px;">Logout</a>
    </div>


    <div class="content" style="margin-left: 260px; padding: 40px 20px; box-sizing: border-box; background: #f8fafc; min-height: 100vh;">


        <div style="max-width: 1000px; margin: 0 auto; display: flex; flex-direction: column; gap: 25px; width: 100%;">





            <div class="visual-card no-print" style="background:#ffffff; padding:20px; border-radius:12px; border:1px solid #e2e8f0; width:100%; box-sizing:border-box;">
                <form method="GET" action="" style="display:flex; gap:15px; align-items:center; flex-wrap:wrap;">


                    <div class="form-group" style="margin:0;">
                        <label style="font-size:12px; font-weight:700; color:#64748b; display:block; margin-bottom:4px;">Jenis Laporan</label>
                        <select name="jenis_laporan" style="padding:8px 12px; border-radius:6px; border:1px solid #cbd5e1; font-size:13px; background:#ffffff; font-weight:bold; color:#2563eb;">
                            <option value="sirkulasi" <?= $jenis_laporan == 'sirkulasi' ? 'selected' : ''; ?>>Laporan Sirkulasi Buku</option>
                            <option value="keuangan" <?= $jenis_laporan == 'keuangan' ? 'selected' : ''; ?>>Laporan Keuangan Denda</option>

                            <option value="terfavorit" <?= $jenis_laporan == 'terfavorit' ? 'selected' : ''; ?>>Laporan Buku Terfavorit</option>
                        </select>

                    </div>

                    <div class="form-group" style="margin:0;">
                        <label style="font-size:12px; font-weight:700; color:#64748b; display:block; margin-bottom:4px;">Periode Acuan</label>
                        <select name="tipe_filter" style="padding:8px 12px; border-radius:6px; border:1px solid #cbd5e1; font-size:13px; background:#ffffff;">
                            <option value="hari" <?= $tipe_filter == 'hari' ? 'selected' : ''; ?>>Harian</option>
                            <option value="minggu" <?= $tipe_filter == 'minggu' ? 'selected' : ''; ?>>Mingguan (7 Hari)</option>
                            <option value="bulan" <?= $tipe_filter == 'bulan' ? 'selected' : ''; ?>>Bulanan</option>
                            <option value="tahun" <?= $tipe_filter == 'tahun' ? 'selected' : ''; ?>>Tahunan</option>
                            <option value="semua" <?= $tipe_filter == 'semua' ? 'selected' : ''; ?>>Semua Data</option>

                        </select>
                    </div>

                    <div class="form-group" style="margin:0;">
                        <label style="font-size:12px; font-weight:700; color:#64748b; display:block; margin-bottom:4px;">Pilih Tanggal Dasar</label>
                        <input type="date" name="pilihan_tanggal" value="<?= $pilihan_tgl; ?>" style="padding:7px 12px; border-radius:6px; border:1px solid #cbd5e1; font-size:13px;">
                    </div>

                    <button type="submit" style="padding:9px 16px; background:#2563eb; color:#ffffff; border:none; border-radius:6px; font-weight:700; font-size:13px; cursor:pointer; margin-top:18px;">Saring Data</button>
                    <button type="button" onclick="window.print()" style="padding:9px 16px; background:#10b981; color:#ffffff; border:none; border-radius:6px; font-weight:700; font-size:13px; cursor:pointer; margin-top:18px;">Cetak Dokumen</button>
                </form>
            </div>


            <div class="laporan-box" style="background:#ffffff; padding:50px; border-radius:12px; border:1px solid #cbd5e1; width:100%; box-sizing:border-box; font-family:'Times New Roman', Times, serif;">

                <div style="text-align:center; border-bottom:4px solid #000000; padding-bottom:15px; margin-bottom:30px;">
                    <h3 style="margin:0; font-size:16px; font-weight:bold; letter-spacing:1px; text-transform:uppercase; color:#000000;">Politeknik Purbaya Kabupaten Tegal</h3>
                    <h2 style="margin:5px 0; font-size:22px; font-weight:bold; text-transform:uppercase; color:#000000;">Sistem Informasi Manajemen Perpustakaan "LibraryHub"</h2>
                    <p style="margin:0; font-size:12px; color:#475569; font-style:italic;">Jl. Merapi No.02, Dukuh Ringin, Dukuhwringin, Kec. Slawi, Kabupaten Tegal, Jawa Tengah 52419</p>
                </div>


                <div style="text-align:center; margin-bottom:35px;">
                    <h3 style="margin:0; font-size:16px; font-weight:bold; text-transform:uppercase; text-decoration:underline; color:#000000;">
                        <?php
                        if ($jenis_laporan === 'sirkulasi') {
                            echo 'Laporan Rekapitulasi Sirkulasi Peminjaman Buku';
                        } else if ($jenis_laporan === 'keuangan') {
                            echo 'Laporan Rekapitulasi Keuangan Uang Denda';
                        } else {
                            echo 'Laporan Peringkat Koleksi Buku Terfavorit';
                        }
                        ?>
                    </h3>

                    <p style="margin:5px 0 0 0; font-size:13px; color:#334155; font-weight:600;">Periode: <?= $label_periode; ?></p>
                </div>
                <table style="width:100%; border-collapse:collapse; margin-top:15px; font-size:13px; color:#000000;">
                    <thead>
                        <tr style="background:#f1f5f9; border-top:1px solid #000000; border-bottom:1px solid #000000;">
                            <th style="padding:10px; text-align:center; border:1px solid #000000; width:5%">No</th>
                            <?php if ($jenis_laporan === 'sirkulasi' || $jenis_laporan === 'keuangan'): ?>

                                <th style="padding:10px; text-align:center; border:1px solid #000000; width:15%;">Nota Pinjam</th>
                                <th style="padding:10px; text-align:left; border:1px solid #000000; width:25%;">Nama Mahasiswa</th>
                                <th style="padding:10px; text-align:left; border:1px solid #000000; width:35%;">Judul Buku Koleksi</th>
                                <?php if ($jenis_laporan === 'sirkulasi'): ?>
                                    <th style="padding:10px; text-align:center; border:1px solid #000000; width:10%;">Tgl Pinjam</th>
                                    <th style="padding:10px; text-align:center; border:1px solid #000000; width:10%;">Jatuh Tempo</th>
                                <?php else: ?>
                                    <th style="padding:10px; text-align:center; border:1px solid #000000; width:10%;">Hari Telat</th>
                                    <th style="padding:10px; text-align:right; border:1px solid #000000; width:10%;">Jumlah Denda</th>
                                <?php endif; ?>
                            <?php else: ?>

                                <th style="padding:10px; text-align:left; border:1px solid #000000; width:45%;">Judul Buku Koleksi</th>
                                <th style="padding:10px; text-align:left; border:1px solid #000000; width:20%;">Nama Pengarang</th>
                                <th style="padding:10px; text-align:left; border:1px solid #000000; width:20%;">Penerbit</th>
                                <th style="padding:10px; text-align:center; border:1px solid #000000; width:15%;">Total Sirkulasi</th>

                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;
                        if (mysqli_num_rows($result_laporan) > 0):
                            while ($row = mysqli_fetch_assoc($result_laporan)):


                                $tgl_kembali = strtotime($row['tgl_kembali']);
                                $tgl_skrg = time();
                                $hari_telat = ($tgl_skrg > $tgl_kembali) ? floor(($tgl_skrg - $tgl_kembali) / (60 * 60 * 24)) : 0;


                                $nominal_denda = (int)$row['denda'];
                                if ($nominal_denda == 0 && $hari_telat > 0) {
                                    $nominal_denda = $hari_telat * 1000;
                                }
                        ?>
                                <tr style="border-bottom:1px solid #cbd5e1;">
                                    <td style="padding:10px; text-align:center; border:1px solid #000000;"><?= $no++; ?></td>


                                    <?php if ($jenis_laporan === 'sirkulasi' || $jenis_laporan === 'keuangan'): ?>
                                        <td style="padding:10px; text-align:center; border:1px solid #000000; font-weight:bold;">#TRX-<?= str_pad($row['id_pinjam'], 4, '0', STR_PAD_LEFT); ?></td>
                                        <td style="padding:10px; border:1px solid #000000; font-weight:600;"><?= $row['nama']; ?></td>
                                        <td style="padding:10px; border:1px solid #000000;"><?= $row['judul']; ?></td>

                                        <?php if ($jenis_laporan === 'sirkulasi'): ?>

                                            <td style="padding:10px; text-align:center; border:1px solid #000000;"><?= date('d-m-Y', strtotime($row['tgl_pinjam'])); ?></td>
                                            <td style="padding:10px; text-align:center; border:1px solid #000000;"><?= date('d-m-Y', strtotime($row['tgl_kembali'])); ?></td>
                                        <?php else: ?>

                                            <td style="padding:10px; text-align:center; border:1px solid #000000; color:#991b1b !important; font-weight:bold;"><?= $hari_telat; ?> Hari</td>
                                            <td style="padding:10px; text-align:right; border:1px solid #000000; color:#991b1b !important; font-weight:bold;">Rp<?= number_format($nominal_denda, 0, ',', '.'); ?></td>
                                        <?php endif; ?>


                                    <?php else: ?>
                                        <td style="padding:10px; border:1px solid #000000; font-weight:600;"><?= $row['judul']; ?></td>
                                        <td style="padding:10px; border:1px solid #000000; "><?= $row['pengarang']; ?></td>
                                        <td style="padding:10px; border:1px solid #000000;"><?= $row['penerbit']; ?></td>
                                        <td style="padding:10px; text-align:center; border:1px solid #000000; font-weight:bold;"><?= $row['total_dipinjam']; ?> Kali</td>
                                    <?php endif; ?>
                                </tr>
                            <?php
                            endwhile;


                            if ($jenis_laporan === 'keuangan'):

                                $total_kas_live = 0;
                                mysqli_data_seek($result_laporan, 0);
                                while ($hitung_total = mysqli_fetch_assoc($result_laporan)) {
                                    $t_kembali = strtotime($hitung_total['tgl_kembali']);
                                    $t_skrg = time();
                                    $h_telat = ($t_skrg > $t_kembali) ? floor(($t_skrg - $t_kembali) / (60 * 60 * 24)) : 0;
                                    $n_denda = (int)$hitung_total['denda'] > 0 ? (int)$hitung_total['denda'] : $h_telat * 1000;
                                    $total_kas_live += $n_denda;
                                }
                            ?>
                                <tr style="background:#f1f5f9; font-weight:bold; font-size:13px;">
                                    <td colspan="5" style="padding:12px; text-align:right; border:1px solid #000000;">Total Pemasukan Kas Denda Perpustakaan:</td>
                                    <td style="padding:12px; text-align:right; border:1px solid #000000; color:#991b1b !important;">Rp<?= number_format($total_kas_live, 0, ',', '.'); ?></td>
                                </tr>
                            <?php
                            endif;
                        else:
                            ?>
                            <tr>
                                <td colspan="6" style="padding:25px; text-align:center; border:1px solid #000000; color:#64748b; font-style:italic;">Tidak ditemukan rekam jejak data pada kriteria periode ini.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>

                </table>


                <div style="margin-top: 25px; display: flex; justify-content: flex-start; font-family: 'Times New Roman', Times, serif;">
                    <table style="width: 45%; border-collapse: collapse; font-size: 12px; color: #000000;">
                        <tr style="background: #f1f5f9;">
                            <td colspan="2" style="padding: 6px 10px; font-weight: bold; border: 1px solid #000000; text-align: center; text-transform: uppercase;">Rangkuman Rekapitulasi</td>
                        </tr>
                        <tr>
                            <td style="padding: 6px 10px; border: 1px solid #000000; width: 65%;">Total Riwayat Transaksi</td>
                            <td style="padding: 6px 10px; border: 1px solid #000000; text-align: center; font-weight: bold;"><?= $total_baris_laporan; ?> Dokumen</td>
                        </tr>
                        <tr>
                            <td style="padding: 6px 10px; border: 1px solid #000000;">Total Mahasiswa Terlibat</td>
                            <td style="padding: 6px 10px; border: 1px solid #000000; text-align: center; font-weight: bold;"><?= $total_mhs_unik; ?> Orang</td>
                        </tr>
                        <?php if ($jenis_laporan === 'keuangan'): ?>

                            <tr>
                                <td style="padding: 6px 10px; border: 1px solid #000000; font-weight: bold;">Total Kas Denda Masuk</td>

                                <td style="padding: 6px 10px; border: 1px solid #000000; text-align: center; font-weight: bold; color: #991b1b;">
                                    Rp<?= number_format($total_kas_live, 0, ',', '.'); ?>
                                </td>
                            </tr>

                        <?php endif; ?>
                    </table>
                </div>



                <div style="margin-top:50px; display:flex; justify-content:flex-end; font-size:14px; color:#000000;">
                    <div style="text-align:center; width:250px;">
                        <p style="margin:0;">Slawi, <?= bulan_indo_lengkap(date('Y-m-d')); ?></p>
                        <p style="margin:5px 0 0 0; font-weight:600;">Mengetahui,</p>
                        <p style="margin:0 0 70px 0; font-weight:600;">Kepala Perpustakaan</p>

                        <p style="margin:0; font-weight:bold; text-decoration:underline;">Muhammad Irham Fahmi</p>
                        <p style="margin:0; font-size:12px; color:#334155;">NIM. 2502023</p>
                    </div>
                </div>

            </div> <!-- Penutup laporan-box -->
        </div> <!-- Penutup pembungkus center -->
    </div> <!-- Penutup content -->

</body>

</html>