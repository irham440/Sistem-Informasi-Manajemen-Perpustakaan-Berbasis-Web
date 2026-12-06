document.querySelector('form').addEventListener('submit', function(event) {
    let nama = document.getElementById('nama').value.trim();
    let username = document.getElementById('username').value.trim();
    let password = document.getElementById('password').value.trim();
    let no_hp = document.getElementById('no_hp').value.trim();
    let email = document.getElementById('email').value.trim();

    if (nama === "" || username === "" || password === "" || no_hp === "" || email === "") {
        event.preventDefault();
        alert("Pendaftaran Gagal! Semua kolom formulir termasuk Nomor HP dan Email wajib diisi.");
    }
});
