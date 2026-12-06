function JamDigital() {
    const elemenJam = document.getElementById('jam-sistem');
    if (!elemenJam) return;

    const sekarang = new Date();
    
   
    const jam = String(sekarang.getHours()).padStart(2, '0');
    const menit = String(sekarang.getMinutes()).padStart(2, '0');
    const detik = String(sekarang.getSeconds()).padStart(2, '0');

   
    elemenJam.textContent = `${jam}:${menit}:${detik}`;
}

// Jalankan fungsi pertama kali saat halaman dimuat
JamDigital();

setInterval(JamDigital, 1000);





