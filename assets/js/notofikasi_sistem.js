
window.addEventListener('DOMContentLoaded', function() {
   
    const parameterURL = new URLSearchParams(window.location.search);
    const statusNotif = parameterURL.get('notif');

   
    if (statusNotif === 'sukses_hapus') {
        alert("Sukses! Data transaksi peminjaman berhasil dihapus secara permanen dari sistem.");
        
       
        window.history.replaceState({}, document.title, window.location.pathname);
    } else if (statusNotif === 'sukses_kembali') {
        alert("Sukses! Buku fisik berhasil dikembalikan dan kuantitas stok di rak otomatis bertambah.");
        window.history.replaceState({}, document.title, window.location.pathname);
    } else if (satusNotif === 'sukses_edit') {
        alert("Sukses! Data transaksi peminjaman berhasil diperbarui.");
        window.history.replaceState({}, document.title, window.location.pathname);
    }
});
