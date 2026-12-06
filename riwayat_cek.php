<?php
include 'config/koneksi.php';

$nim_dicari = isset($_GET['nim']) ? mysqli_real_escape_string($koneksi, trim($_GET['nim'])) : '';
$result_riwayat = null;
$nama_mahasiswa = "";

if ($nim_dicari != '') {
   
    $query_user = "SELECT nama FROM user WHERE username = '$nim_dicari' AND role = 'anggota'";
    $run_user = mysqli_query($koneksi, $query_user);
    
    if (mysqli_num_rows($run_user) === 1) {
        $nama_mahasiswa = mysqli_fetch_assoc($run_user)['nama'];
        
       
        $query_riwayat = "SELECT buku.judul, peminjaman.tgl_pinjam, peminjaman.tgl_kembali, peminjaman.status, detail_peminjaman.denda
                          FROM peminjaman
                          INNER JOIN detail_peminjaman ON peminjaman.id_pinjam = detail_peminjaman.id_pinjam
                          INNER JOIN user ON peminjaman.id_user = user.id_user
                          INNER JOIN buku ON detail_peminjaman.id_buku = buku.id_buku
                          WHERE user.username = '$nim_dicari'
                          ORDER BY peminjaman.id_pinjam DESC";
        $result_riwayat = mysqli_query($koneksi, $query_riwayat);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cek Riwayat Peminjaman - LibraryHub</title>
    <link rel="stylesheet" href="assets/css/riwayat.css">
 
    <link rel="stylesheet" href="assets/css/publik.css"> 
</head>
<body>

 
    <nav class="navbar">
        <a href="index.php" class="logo">LibraryHub</a>
        <div class="menu">
            <a href="index.php">Katalog Buku</a>
            <a href="pendaftaran.php">Daftar Anggota</a>
            <a href="riwayat_cek.php" class="active">Cek Riwayat Pinjam</a>
            <a href="informasi.php">Informasi & Aturan</a>
            <a href="auth/login.php" class="btn-login">Login Staff (Petugas)</a>
        </div>
    </nav>

    <div class="riwayat-container">
        <div class="search-card">
            <h2 style="margin:0; font-size:22px; letter-spacing:-0.5px;">Pencatatan Mandiri Riwayat Sirkulasi</h2>
            <p style="color:#64748b; font-size:14px; margin:5px 0 20px 0;">Masukkan Nomor Induk Mahasiswa (NIM) Anda untuk memantau daftar buku yang sedang dipinjam beserta status denda.</p>
            
            <form action="" method="GET">
                <div class="search-box">
                    <input type="text" name="nim" value="<?= htmlspecialchars($nim_dicari); ?>" placeholder="Ketik NIM Anda disini... (Contoh: A11.2024.10003)" autocomplete="off" required>
                    <button type="submit" class="btn">Periksa Akun</button>
                </div>
            </form>
        </div>

     
        <?php if ($nim_dicari != ''): ?>
            <?php if ($nama_mahasiswa == ""): ?>
                <div style="background:#fef2f2; color:#991b1b; padding:15px; border-radius:12px; border:1px solid #fee2e2; text-align:center; font-weight:500;">
                    ❌ Nomor Induk Mahasiswa (NIM) tidak terdaftar di sistem perpustakaan.
                </div>
            <?php else: ?>
                <h3 style="margin-bottom: 15px; font-size: 16px;">
                    Daftar Sirkulasi Atas Nama: <span style="color:#3b82f6; font-weight:700;"><?= $nama_mahasiswa; ?></span>
                </h3>
                
                <table class="result-table">
                    <thead>
                        <tr>
                            <th style="width: 50px;">No</th>
                            <th>Judul Buku</th>
                            <th>Tanggal Pinjam</th>
                            <th>Batas Kembali</th>
                            <th>Status Buku</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($result_riwayat) == 0): ?>
                            <tr><td colspan="5" style="text-align:center; color:#64748b; padding:30px;">Akun Anda bersih. Belum pernah melakukan transaksi peminjaman buku.</td></tr>
                        <?php else: ?>
                            <?php $no = 1; while($row = mysqli_fetch_assoc($result_riwayat)): ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><strong style="color:#0f172a;"><?= $row['judul']; ?></strong></td>
                                <td><?= date('d M Y', strtotime($row['tgl_pinjam'])); ?></td>
                                <td><?= date('d M Y', strtotime($row['tgl_kembali'])); ?></td>
                                <td>
                                    <?php if ($row['status'] == 'selesai'): ?>
                                        <span class="badge-status" style="background:#ecfdf5; color:#065f46;">Sudah Dikembalikan</span>
                                    <?php else: ?>
                                     
                                        <?php 
                                        $tgl_sekarang = time();
                                        $tgl_wajib_kembali = strtotime($row['tgl_kembali']);
                                        if ($tgl_sekarang > $tgl_wajib_kembali) {
                                            $selisih_hari = floor(($tgl_sekarang - $tgl_wajib_kembali) / (60 * 60 * 24));
                                            $total_denda = $selisih_hari * 1000;
                                           
                                            echo "<span class='badge-status' style='background:#fef2f2; color:#991b1b; border:1px solid #fee2e2;'>🔴 Terlambat ".$selisih_hari." Hari (Denda: Rp".number_format($total_denda, 0, ',', '.').")</span>";
                                        } else {
                                           
                                            echo "<span class='badge-status' style='background:#eff6ff; color:#1e40af;'>🔵 Sedang Dipinjam</span>";
                                        }

                                        ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        <?php endif; ?>
    </div>

</body>
</html>
