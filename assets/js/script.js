window.addEventListener('turbo:load', function () {
    initToolbar();
});

function initToolbar() {
    document.getElementById("sidebarToggle")?.addEventListener("click", function () {
        document.documentElement.classList.toggle('sb-sidenav-toggled');
        localStorage.setItem('sidebar', document.documentElement.classList.contains('sb-sidenav-toggled') ? 'true' : 'false');
    })

    document.getElementById("layoutSidenav_content")?.addEventListener("click", function () {
        collapseSidebar()
    })

    document.querySelector('nav.sb-topnav')?.addEventListener("click", function (e) {
        if (e.target === document.querySelector('nav.sb-topnav')) {
            collapseSidebar()
        }
    })
}

function collapseSidebar () {
    if ((document.querySelector('nav.navbar')?.offsetWidth ?? innerWidth) >= 992) {
        document.documentElement.classList.add('sb-sidenav-toggled');
    }
    else {
        document.documentElement.classList.remove('sb-sidenav-toggled');
    }
    localStorage.setItem('sidebar', document.documentElement.classList.contains('sb-sidenav-toggled') ? 'true' : 'false');
}