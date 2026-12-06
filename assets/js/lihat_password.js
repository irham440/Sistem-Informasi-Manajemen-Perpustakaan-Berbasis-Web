// Memastikan script berjalan setelah seluruh elemen HTML selesai dimuat
document.addEventListener('DOMContentLoaded', function() {
    const passwordInput = document.getElementById('inputPassword');
    const toggleButton = document.getElementById('togglePasswordBtn');

   
    if (passwordInput && toggleButton) {
        toggleButton.addEventListener('click', function(e) {
           
            e.preventDefault(); 
            
           
            if (passwordInput.getAttribute('type') === 'password') {
                passwordInput.setAttribute('type', 'text');
                toggleButton.textContent = 'Sembunyi';
                toggleButton.style.color = '#3b82f6';
            } else {
                passwordInput.setAttribute('type', 'password');
                toggleButton.textContent = 'Lihat';
                toggleButton.style.color = '#64748b';
            }
        });
    }
});
