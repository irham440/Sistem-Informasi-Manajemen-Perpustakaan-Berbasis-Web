<?php
session_start();
include '../config/koneksi.php';

// Proteksi halaman admin
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    exit("Akses Ditolak");
}

// Tangkap ID Pinjam yang dilempar dari tombol Selesai
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $id_pinjam = mysqli_real_escape_string($koneksi, $_GET['id']);
    $tgl_hari_ini = date('Y-m-d');

   
    $query_cek = "SELECT peminjaman.tgl_kembali, detail_peminjaman.id_buku 
                  FROM peminjaman 
                  INNER JOIN detail_peminjaman ON peminjaman.id_pinjam = detail_peminjaman.id_pinjam 
                  WHERE peminjaman.id_pinjam = '$id_pinjam'";
    $data_lama = mysqli_fetch_assoc(mysqli_query($koneksi, $query_cek));

    if ($data_lama) {
              $id_buku = $data_lama['id_buku'];
        $denda_akhir = 0;

       
        $detik_wajib_kembali = strtotime($data_lama['tgl_kembali']);
        $detik_hari_ini      = strtotime(date('Y-m-d'));

       
        if ($detik_hari_ini > $detik_wajib_kembali) {
            $selisih_hari = floor(($detik_hari_ini - $detik_wajib_kembali) / (60 * 60 * 24));
            $denda_akhir = $selisih_hari * 1000;
        

        }

       
        $update_peminjaman = "UPDATE peminjaman SET status = 'selesai' WHERE id_pinjam = '$id_pinjam'";
        mysqli_query($koneksi, $update_peminjaman);

       
        $update_detail = "UPDATE detail_peminjaman SET 
                            tgl_dikembalikan = '$tgl_hari_ini', 
                            denda = '$denda_akhir' 
                          WHERE id_pinjam = '$id_pinjam'";
        mysqli_query($koneksi, $update_detail);

       
        $update_stok = "UPDATE buku SET stok = stok + 1 WHERE id_buku = '$id_buku'";
        mysqli_query($koneksi, $update_stok);

        echo "<script>
                alert('Buku berhasil dikembalikan! Status selesai dan stok rak otomatis bertambah (+1).');
                window.location.href = 'transaksi_pantau.php';
              </script>";
        exit;
    } else {
        header("Location: transaksi_pantau.php");
        exit;
    }
} else {
    header("Location: transaksi_pantau.php");
    exit;
}
?>
