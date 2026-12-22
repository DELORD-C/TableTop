// "Installer l'application" in the account menu, shown when the browser offers it (Chrome / Android).
let installPrompt = null;
const buttons = () => document.querySelectorAll('.app-install');

window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    installPrompt = event;
    buttons().forEach((b) => b.hidden = false);
});
document.addEventListener('turbo:load', () => buttons().forEach((b) => b.hidden = !installPrompt));

document.addEventListener('click', async (e) => {
    if (!e.target.closest('.app-install') || !installPrompt) return;
    await installPrompt.prompt();
    installPrompt = null;
    buttons().forEach((b) => b.hidden = true);
});

window.addEventListener('appinstalled', () => {
    installPrompt = null;
    buttons().forEach((b) => b.hidden = true);
});
