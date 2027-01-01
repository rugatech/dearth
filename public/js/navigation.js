const navigationToggle = document.getElementById('portal-nav-toggle');
const navigationLinks = document.getElementById('portal-nav-links');

navigationToggle.addEventListener('click', () => {
    const expanded = navigationToggle.getAttribute('aria-expanded') === 'true';
    navigationToggle.setAttribute('aria-expanded', String(!expanded));
    navigationLinks.classList.toggle('d-none', expanded);
    navigationLinks.classList.toggle('d-flex', !expanded);
});
