// The sidebar and the mobile tab bar are kept between pages (data-turbo-permanent): mark the current page's links here.
document.addEventListener('turbo:load', () => {
    const path = location.pathname;
    for (const link of document.querySelectorAll('#layoutSidenav_nav a.nav-link[href]:not([href="#"]), #player-tabs > a[href]')) {
        const current = new URL(link.href).pathname === path;
        link.classList.toggle('active', current);
        current ? link.setAttribute('aria-current', 'page') : link.removeAttribute('aria-current');
    }
    // collapsible groups (Joueurs, PNJ…): active anywhere under their section, e.g. /mj/player/edit/6
    for (const group of document.querySelectorAll('#layoutSidenav_nav [data-bs-toggle="collapse"]')) {
        const sections = [...document.querySelectorAll(group.dataset.bsTarget + ' a[href]')]
            .map((a) => new URL(a.href).pathname.split('/').slice(0, 3).join('/'));
        group.classList.toggle('active', sections.some((s) => path === s || path.startsWith(s + '/')));
    }
});
