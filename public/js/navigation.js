document.querySelectorAll('.portal-nav button[aria-controls]').forEach((navigationToggle) => {
    const navigationLinks = document.getElementById(navigationToggle.getAttribute('aria-controls'));
    if (!navigationLinks) return;

    navigationToggle.addEventListener('click', () => {
        const expanded = navigationToggle.getAttribute('aria-expanded') === 'true';
        navigationToggle.setAttribute('aria-expanded', String(!expanded));
        navigationLinks.classList.toggle('d-none', expanded);
        navigationLinks.classList.toggle('d-flex', !expanded);
    });
});
