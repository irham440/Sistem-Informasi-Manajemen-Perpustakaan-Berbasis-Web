<?php
session_start();
include '../config/koneksi.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    exit("Akses Ditolak");
}

if (isset($_GET['id']) && !empty($_GET['id'])) {
    $id_pinjam = mysqli_real_escape_string($koneksi, $_GET['id']);

   
    $query_cek = "SELECT peminjaman.status, detail_peminjaman.id_buku 
                  FROM peminjaman 
                  INNER JOIN detail_peminjaman ON peminjaman.id_pinjam = detail_peminjaman.id_pinjam 
                  WHERE peminjaman.id_pinjam = '$id_pinjam'";
    $data_transaksi = mysqli_fetch_assoc(mysqli_query($koneksi, $query_cek));

    if ($data_transaksi) {
        $status_lama = $data_transaksi['status'];
        $id_buku_lama = $data_transaksi['id_buku'];

       
        if ($status_lama === 'dipinjam') {
            $query_restok = "UPDATE buku SET stok = stok + 1 WHERE id_buku = '$id_buku_lama'";
            mysqli_query($koneksi, $query_restok);
        }

       
        $query_hapus_induk = "DELETE FROM peminjaman WHERE id_pinjam = '$id_pinjam'";

        if (mysqli_query($koneksi, $query_hapus_induk)) {
            header("Location: transaksi_pantau.php?notif=sukses_hapus");
            exit;
        } else {
            echo "Gagal menghapus data: " . mysqli_error($koneksi);
        }
    } else {
        header("Location: transaksi_pantau.php");
        exit;
    }
}
?>
