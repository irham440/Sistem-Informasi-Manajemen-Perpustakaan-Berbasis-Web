<?php
session_start();
include '../config/koneksi.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    exit("Akses Ditolak");
}

if (isset($_GET['id'])) {
    $id_user = mysqli_real_escape_string($koneksi, $_GET['id']);
    
   
    $query = "DELETE FROM user WHERE id_user = '$id_user' AND role = 'anggota'";
    if (mysqli_query($koneksi, $query)) {
        echo "<script>alert('Data anggota berhasil dihapus!'); window.location='anggota_tampil.php';</script>";
    } else {
        echo "Gagal menghapus: " . mysqli_error($koneksi);
    }
} else {
    header("Location: anggota_tampil.php");
    exit;
}
?>
