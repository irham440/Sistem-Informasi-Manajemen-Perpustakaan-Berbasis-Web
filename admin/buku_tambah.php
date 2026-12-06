<?php
session_start();
include '../config/koneksi.php';

// Proteksi halaman: Wajib login petugas admin
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    echo "<script>alert('Akses Ditolak! Halaman ini khusus Petugas Perpustakaan.'); window.location='../auth/login.php';</script>";
    exit;
}

// Ambil opsi kategori dari tabel database
$kategori_options = mysqli_query($koneksi, "SELECT * FROM kategori ORDER BY nama_kategori ASC");

if (isset($_POST['simpan'])) {
    $judul       = mysqli_real_escape_string($koneksi, $_POST['judul']);
    $deskripsi   = mysqli_real_escape_string($koneksi, $_POST['deskripsi']);
    $id_kategori = $_POST['id_kategori'];
    $pengarang   = mysqli_real_escape_string($koneksi, $_POST['pengarang']);
    $penerbit    = mysqli_real_escape_string($koneksi, $_POST['penerbit']);
    $tahun       = $_POST['tahun_terbit'];
    $stok        = $_POST['stok'];

   
    $nama_gambar = $_FILES['gambar']['name'];
    $tmp_gambar  = $_FILES['gambar']['tmp_name'];
    
    if ($nama_gambar != "") {
        $ekstensi = pathinfo($nama_gambar, PATHINFO_EXTENSION);
       
        $gambar_baru = time() . '_' . rand(100,999) . '.' . $ekstensi;
        move_uploaded_file($tmp_gambar, "../assets/images/" . $gambar_baru);
    } else {
        $gambar_baru = "default.jpg";
    }

   
    $query = "INSERT INTO buku (id_kategori, judul, deskripsi, pengarang, penerbit, tahun_terbit, stok, gambar) 
              VALUES ('$id_kategori', '$judul', '$deskripsi', '$pengarang', '$penerbit', '$tahun', '$stok', '$gambar_baru')";
    
    if (mysqli_query($koneksi, $query)) {
        echo "<script>alert('Buku baru berhasil ditambahkan ke katalog!'); window.location='buku_tampil.php';</script>";
    } else {
        echo "Gagal menyimpan data: " . mysqli_error($koneksi);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Buku - LibraryHub Staff</title>
    
 
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>

 
    <div class="sidebar">
        <h3>LibraryHub Staff</h3>
        <a href="dashboard.php">Dashboard</a>
        <a href="buku_tampil.php" class="active">Kelola Data Buku</a>
        <a href="anggota_tampil.php">Kelola Anggota</a>
        <a href="transaksi_pantau.php">Kelola Peminjaman</a>
        <a href="../index.php">Lihat Web Katalog</a>
        <a href="../auth/logout.php" style="color: #ef4444; margin-top: 60px;">Logout</a>
    </div>

 
    <div class="content">
        <h2>Tambah Koleksi Buku Baru</h2>
        
        <div class="form-card">
         
            <form action="" method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="judul">Judul Buku</label>
                    <input type="text" name="judul" id="judul" autocomplete="off">
                </div>
                <div class="form-group">
                    <label for="deskripsi">Sinopsis / Deskripsi Buku</label>
                    <textarea name="deskripsi" id="deskripsi" rows="4"></textarea>
                </div>
                <div class="form-group">
                    <label for="id_kategori">Kategori Rumpun Ilmu</label>
                    <select name="id_kategori" id="id_kategori">
                        <option value="">-- Pilih Kategori --</option>
                        <?php while($kat = mysqli_fetch_assoc($kategori_options)): ?>
                            <option value="<?= $kat['id_kategori']; ?>"><?= $kat['nama_kategori']; ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="pengarang">Nama Pengarang</label>
                    <input type="text" name="pengarang" id="pengarang" autocomplete="off">
                </div>
                <div class="form-group">
                    <label for="penerbit">Perusahaan Penerbit</label>
                    <input type="text" name="penerbit" id="penerbit" autocomplete="off">
                </div>
                <div class="form-group" style="display: flex; gap: 15px;">
                    <div style="flex: 1;">
                        <label for="tahun_terbit">Tahun Terbit</label>
                        <input type="number" name="tahun_terbit" id="tahun_terbit" min="1900" max="2030" value="<?= date('Y'); ?>">
                    </div>
                    <div style="flex: 1;">
                        <label for="stok">Jumlah Pasokan Stok</label>
                        <input type="number" name="stok" id="stok" min="0">
                    </div>
                </div>
                <div class="form-group" style="margin-bottom: 30px;">
                    <label for="gambar">Pilih Gambar Sampul (Format JPG/PNG)</label>
                    <input type="file" name="gambar" id="gambar" accept="image/*" style="background: none; padding: 5px 0; border: none;">
                </div>
                
                <button type="submit" name="simpan" class="btn btn-success">Simpan Ke Katalog</button>
                <a href="buku_tampil.php" style="margin-left: 15px; color:#64748b; text-decoration:none; font-size:14px; font-weight:600;">Batal</a>
            </form>
        </div>
    </div>

 
    <script src="../assets/js/validasi_tambah_buku.js"></script>
</body>
</html>
