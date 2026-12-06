document.querySelector('form').addEventListener('submit', function(event) {
    let user = document.getElementById('id_user').value;
    let buku = document.getElementById('id_buku').value;
    let tglPinjam = document.getElementById('tgl_pinjam').value;
    let tglKembali = document.getElementById('tgl_kembali').value;

    if (user === "" || buku === "" || tglPinjam === "" || tglKembali === "") {
        event.preventDefault();
        alert("Gagal Memproses! Semua kolom formulir kasir wajib dipilih dan diisi lengkap.");
        return;
    }

    if (new Date(tglKembali) < new Date(tglPinjam)) {
        event.preventDefault();
        alert("Kesalahan Logika Tanggal! Tanggal wajib kembali tidak boleh kurang atau sebelum tanggal pinjam.");
    }
});

