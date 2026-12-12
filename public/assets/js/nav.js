// Menu burger mobile : le header ouvre l'overlay, l'overlay contient le logo et un burger de fermeture.
const burgers = document.querySelectorAll('.burger');
const overlay = document.querySelector('.overlay');
const overlayLinks = document.querySelectorAll('.overlay__nav a');

const isMenuOpen = () => overlay?.classList.contains('is-active') === true;

function setMenu(open) {
    overlay?.classList.toggle('is-active', open);
    overlay?.setAttribute('aria-hidden', String(!open));

    burgers.forEach((burger) => {
        burger.classList.toggle('is-open', open);
        burger.setAttribute('aria-expanded', String(open));
        burger.setAttribute('aria-label', open ? 'Fermer le menu' : 'Ouvrir le menu');
    });

    document.body.classList.toggle('is-locked', open);
}

burgers.forEach((burger) => {
    burger.addEventListener('click', () => setMenu(!isMenuOpen()));
});

overlayLinks.forEach((link) => {
    link.addEventListener('click', () => setMenu(false));
});

overlay?.addEventListener('click', (event) => {
    if (event.target === overlay) {
        setMenu(false);
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && isMenuOpen()) {
        setMenu(false);
    }
});
