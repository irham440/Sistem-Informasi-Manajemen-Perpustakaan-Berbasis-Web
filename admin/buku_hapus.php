<?php
session_start();
include '../config/koneksi.php';

// Proteksi halaman: Wajib login petugas admin
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    echo "<script>alert('Akses Ditolak! Halaman ini khusus Petugas Perpustakaan.'); window.location='../auth/login.php';</script>";
    exit;
}

// Mengambil ID buku yang dilempar dari tombol hapus
if (isset($_GET['id'])) {
    $id_buku = $_GET['id'];

   
    $query = "DELETE FROM buku WHERE id_buku = '$id_buku'";
    
    if (mysqli_query($koneksi, $query)) {
        echo "<script>alert('Buku berhasil dihapus!'); window.location='buku_tampil.php';</script>";
    } else {
        echo "Gagal menghapus data: " . mysqli_error($koneksi);
    }
} else {
    header("Location: buku_tampil.php");
    exit;
}
?>
