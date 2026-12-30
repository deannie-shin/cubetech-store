// Opens and closes the menu on small screens.
const toggle = document.querySelector('.menu-toggle');
toggle?.addEventListener('click', () => {
    const open = document.getElementById('menu').classList.toggle('open');
    toggle.setAttribute('aria-expanded', open);
});
