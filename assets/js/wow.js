// Character sheet: the class select only offers what the race can play, the spec select what the class has (data/rules/, App\DataClass\Rules).
// A choice that doesn't fit anymore is cleared before the autosave (ajax.js) sends the form.
function filter(select, allowed) {
    for (const option of select.options) {
        option.hidden = option.value !== '' && !(allowed ?? []).includes(option.value);
    }
    if (select.selectedOptions[0]?.hidden) select.value = '';
}

function sync(form) {
    const [race, cls, spec] = ['race', 'class', 'spec'].map((k) => form.querySelector(`[data-wow="${k}"]`));
    if (!race) return;
    filter(cls, race.value ? JSON.parse(cls.dataset.options)[race.value] : Object.keys(JSON.parse(spec.dataset.options)));
    filter(spec, JSON.parse(spec.dataset.options)[cls.value]);
}

document.addEventListener('change', (e) => e.target.matches('[data-wow]') && sync(e.target.form), true);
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
