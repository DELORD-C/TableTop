window.addEventListener('turbo:load', function () {
    initToolbar();
});

// The burger opens/closes the sidebar; the state survives page changes via localStorage.
// On mobile (GM only, players have the tab bar) a click in the page closes it too.
function initToolbar() {
    document.getElementById("sidebarToggle")?.addEventListener("click", function () {
        document.documentElement.classList.toggle('sb-sidenav-toggled');
        saveSidebar();
    })

    document.getElementById("layoutSidenav_content")?.addEventListener("click", closeMobileSidebar)
    document.querySelector('nav.sb-topnav')?.addEventListener("click", function (e) {
        if (e.target === e.currentTarget) closeMobileSidebar();
    })
}

function closeMobileSidebar() {
    if ((document.querySelector('nav.navbar')?.offsetWidth ?? innerWidth) >= 992) return;
    document.documentElement.classList.remove('sb-sidenav-toggled');
    saveSidebar();
}

function saveSidebar() {
    localStorage.setItem('sidebar', document.documentElement.classList.contains('sb-sidenav-toggled') ? 'true' : 'false');
}
