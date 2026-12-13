// Petits comportements communs à toutes les pages (JavaScript pur, sans librairie).

// Menu "hamburger" sur mobile
const boutonMenu = document.getElementById('bouton-menu');
if (boutonMenu) {
    boutonMenu.addEventListener('click', () => {
        document.getElementById('menu').classList.toggle('show');
    });
}

// Croix pour fermer les messages (alertes)
document.querySelectorAll('.alert .btn-close').forEach((croix) => {
    croix.addEventListener('click', () => croix.closest('.alert').remove());
});
