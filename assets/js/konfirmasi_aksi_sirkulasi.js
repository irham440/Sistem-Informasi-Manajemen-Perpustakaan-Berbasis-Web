// 1. FUNGSI KONFIRMASI UNIVERSAL BERBASIS PARAMETER AKSI (ANTI-DUPLIKASI-KODE)
function konfirmasiAksiSirkulasi(event, url, jenisAksi) {
    event.preventDefault();
    
    let teksPesan = "";
    
   
    if (jenisAksi === 'selesai') {
        teksPesan = "Apakah Anda yakin ingin memproses pengembalian buku fisik ini?";
    } else if (jenisAksi === 'hapus') {
        teksPesan = "PERINGATAN: Apakah Anda yakin ingin menghapus data transaksi ini secara permanen?";
    } else if (jenisAksi === 'edit') {
        teksPesan = "Apakah Anda yakin ingin menyimpan perubahan data katalog ini?";
    } else {
        teksPesan = "Apakah Anda yakin ingin melanjutkan tindakan ini?";
    }

   
    const setuju = confirm(teksPesan);
    if (setuju) {
        window.location.href = url;
    }
}
