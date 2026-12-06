document.querySelector('form').addEventListener('submit', function(event) {
    let judul = document.getElementById('judul').value.trim();
    let stok = document.getElementById('stok').value;

    if (judul === "" || stok === "") {
        event.preventDefault();
        alert("Gagal Memperbarui! Kolom Judul dan Jumlah Stok tidak boleh dikosongkan.");
    }
});
