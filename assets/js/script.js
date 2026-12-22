window.addEventListener('turbo:load', function () {
    initToolbar();
});

// Only the burger opens/closes the sidebar; the state survives page changes via localStorage.
function initToolbar() {
    document.getElementById("sidebarToggle")?.addEventListener("click", function () {
        document.documentElement.classList.toggle('sb-sidenav-toggled');
        localStorage.setItem('sidebar', document.documentElement.classList.contains('sb-sidenav-toggled') ? 'true' : 'false');
    })
}
