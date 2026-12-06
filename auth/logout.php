<?php
// 1. WAJIB: Pastikan tidak ada spasi atau baris kosong di atas tag <?php ini
session_start();

// 2. TAHAP KONFIRMASI: Cek apakah user sudah menekan tombol "OK" pada dialog konfirmasi
if (!isset($_GET['confirm']) || $_GET['confirm'] !== 'yes') {
    echo "<script>
            if (confirm('Apakah Anda yakin ingin keluar dari sistem?')) {
                window.location.href = 'logout.php?confirm=yes';
            } else {
                window.history.back();
            }
          </script>";
    exit;
}

// 3. Jika user memilih "OK" (confirm=yes), bersihkan seluruh variabel session
$_SESSION = array();

// 4. Hancurkan cookie session jika ada
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 5. Hancurkan session secara permanen dari server
session_destroy();

// 6. Tampilkan informasi berhasil logout dan alihkan ke halaman utama depan
echo "<script>
        alert('Anda telah keluar dari sistem petugas.');
        window.location.href = '../index.php';
      </script>";
exit;
?>
