// Character sheet: the class select only offers what the race can play, the spec select what the class has (data/rules/, App\DataClass\Rules).
// A choice that doesn't fit anymore is cleared before the autosave (ajax.js) sends the form.
function filter(select, allowed) {
    for (const option of select.options) {
        option.hidden = option.value !== '' && !(allowed ?? []).includes(option.value);
    }
    if (select.selectedOptions[0]?.hidden) select.value = '';
}

// A locked race or class (player) has no select: the class select carries the race in data-race, the spec select the class in data-class.
function sync(form) {
    const [race, cls, spec] = ['race', 'class', 'spec'].map((k) => form.querySelector(`[data-wow="${k}"]`));
    if (cls) {
        const picked = race ? race.value : cls.dataset.race;
        filter(cls, picked ? JSON.parse(cls.dataset.options)[picked] : [...cls.options].map((o) => o.value));
    }
    spec && filter(spec, JSON.parse(spec.dataset.options)[cls ? cls.value : spec.dataset.class]);
}

document.addEventListener('change', (e) => e.target.matches('[data-wow]') && sync(e.target.form), true);
// A select keeps the focus once picked and live.js leaves a region alone while it has it: let go, so the sheet's head refreshes (icons, portrait).
document.addEventListener('change', (e) => e.target.matches('.sheet-head select') && e.target.blur());
document.addEventListener('turbo:load', () => document.querySelectorAll('form:has([data-wow])').forEach(sync));
document.addEventListener('live:replaced', () => document.querySelectorAll('form:has([data-wow])').forEach(sync));

// PNJ form and sheet's profession: the WoW icon picked, shown next to its select (PNJType, PlayerEditType, App\DataClass\WowIcons).
// The option's data-icon names the file, else its value does; no icon, no picture.
function preview(select) {
    let img = select.parentElement.querySelector('.icon-preview');
    const icon = select.selectedOptions[0]?.dataset.icon ?? select.value;
    if (!icon) return img?.remove();
    if (!img) {
        img = Object.assign(document.createElement('img'), { className: 'icon-preview', alt: '' });
        select.before(img);
    }
    img.src = '/wow/' + icon + '.jpg';
}
document.addEventListener('change', (e) => e.target.matches('[data-icon-preview]') && preview(e.target));
document.addEventListener('turbo:load', () => document.querySelectorAll('[data-icon-preview]').forEach(preview));
document.addEventListener('live:replaced', () => document.querySelectorAll('[data-icon-preview]').forEach(preview));

// Ability icon (_icon-field.html.twig): the button opens the page's grid (_icon-dialog.html.twig), the icon clicked fills its hidden input.
let picking = null;
document.addEventListener('click', (e) => {
    const pick = e.target.closest('[data-icon-pick]');
    const dialog = document.querySelector('.icon-dialog');
    if (pick && dialog) {
        picking = pick.parentElement;
        dialog.showModal();
        return;
    }
    if (!e.target.closest('.icon-dialog')) return;
    if (e.target.closest('[data-icon-close]')) return e.target.closest('dialog').close();
    const choice = e.target.closest('button[value]');
    if (!choice || !picking) return;
    const icon = choice.value;
    picking.querySelector('input').value = icon;
    const [img, placeholder] = picking.querySelectorAll('img, i');
    img.src = icon ? '/wow/' + icon + '.jpg' : '';
    img.hidden = !icon;
    placeholder.hidden = !!icon;
    choice.closest('dialog').close();
});
document.addEventListener('input', (e) => {
    if (!e.target.matches('[data-icon-filter]')) return;
    const text = e.target.value.trim().toLowerCase();
    e.target.closest('dialog').querySelectorAll('.icon-grid').forEach((grid) => {
        grid.querySelectorAll('button').forEach((b) => { b.hidden = !b.value.includes(text); });
        grid.hidden = grid.previousElementSibling.hidden = !grid.querySelector('button:not([hidden])'); // a family left empty hides with its title
    });
});
