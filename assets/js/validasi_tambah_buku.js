document.querySelector('form').addEventListener('submit', function(event) {
    let judul = document.getElementById('judul').value.trim();
    let kategori = document.getElementById('id_kategori').value;
    let pengarang = document.getElementById('pengarang').value.trim();
    let stok = document.getElementById('stok').value;

    if (judul === "" || kategori === "" || pengarang === "" || stok === "") {
        event.preventDefault();
        alert("Gagal Menyimpan! Kolom Judul, Kategori, Pengarang, dan Jumlah Stok wajib diisi.");
    }
});
