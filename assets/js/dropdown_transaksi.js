
function toggleDropdownMenu(event, id) {
    event.stopPropagation();
    
    const semuaMenu = document.querySelectorAll('.dropdown-menu-content');
    
    semuaMenu.forEach(function(menu) {
        if (menu.id !== 'menu-target-' + id) {
            menu.classList.remove('show-menu');
        }
    });

    const targetMenu = document.getElementById('menu-target-' + id);
    if (targetMenu) {
        targetMenu.classList.toggle('show-menu');
    }
}

window.addEventListener('click', function() {
    const semuaMenu = document.querySelectorAll('.dropdown-menu-content');
    semuaMenu.forEach(function(menu) {
        menu.classList.remove('show-menu');
    });
});

