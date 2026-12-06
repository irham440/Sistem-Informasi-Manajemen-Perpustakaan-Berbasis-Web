document.querySelector('form').addEventListener('submit', function(event) {
    let nama = document.getElementById('nama').value.trim();
    let username = document.getElementById('username').value.trim();

    if (nama === "" || username === "") {
        event.preventDefault();
        alert("Gagal Memperbarui! Kolom Nama Lengkap dan Username/NIM tidak boleh dikosongkan.");
    }
});
