// Dirección web (slug) automática a partir del nombre, mientras no se edite a mano.
// Uso: un input con data-slug-source y otro con data-slug-target en el mismo form.
const slugify = (text) =>
    text
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '')
        .slice(0, 50);

document.querySelectorAll('[data-slug-source]').forEach((source) => {
    const target = source.form?.querySelector('[data-slug-target]');

    if (!target) {
        return;
    }

    // Si ya viene con valor (por ejemplo, tras un error de validación), no se pisa.
    let edited = target.value !== '';

    target.addEventListener('input', () => {
        edited = target.value !== '';
    });

    source.addEventListener('input', () => {
        if (!edited) {
            target.value = slugify(source.value);
        }
    });
});

// Horario semanal (HU-09): agregar y quitar tramos, "Atiende" y copiar un día a otros.
// Solo arma el formulario; la validación es siempre del servidor.
const schedule = document.querySelector('[data-schedule]');

if (schedule) {
    const MAX_SLOTS = 4;
    const template = schedule.querySelector('template[data-slot-template]');
    const status = schedule.querySelector('[data-copy-status]');
    let next = Date.now(); // índices nuevos que no choquen con los que ya están

    const refresh = (day) => {
        const active = day.querySelector('[data-day-toggle]').checked;
        day.querySelector('[data-day-body]').hidden = !active;
        day.querySelector('[data-day-off]').hidden = active;
        day.querySelector('[data-add-slot]').hidden = day.querySelectorAll('[data-slot]').length >= MAX_SLOTS;
    };

    const addSlot = (day, start = '', end = '') => {
        const list = day.querySelector('[data-slots]');

        if (list.querySelectorAll('[data-slot]').length >= MAX_SLOTS) {
            return null;
        }

        list.insertAdjacentHTML(
            'beforeend',
            template.innerHTML.replaceAll('__DAY__', day.dataset.day).replaceAll('__INDEX__', String(next++)),
        );
        const row = list.lastElementChild;
        row.querySelector('[data-start]').value = start;
        row.querySelector('[data-end]').value = end;
        refresh(day);

        return row;
    };

    const slotsOf = (day) =>
        [...day.querySelectorAll('[data-slot]')].map((row) => [
            row.querySelector('[data-start]').value,
            row.querySelector('[data-end]').value,
        ]);

    const copyDay = (source, mode) => {
        const active = source.querySelector('[data-day-toggle]').checked;
        const slots = slotsOf(source);
        const targets = [...schedule.querySelectorAll('[data-day]')].filter(
            (day) => day !== source && (mode === 'all' || Number(day.dataset.day) <= 5),
        );

        targets.forEach((day) => {
            day.querySelector('[data-day-toggle]').checked = active;
            day.querySelector('[data-slots]').replaceChildren();
            slots.forEach(([start, end]) => addSlot(day, start, end));
            refresh(day);
        });

        const where = mode === 'all' ? 'Todos los días' : 'De lunes a viernes';
        status.textContent = `${where} quedó igual que el ${source.dataset.label.toLowerCase()}. Tocá "Guardar horario" para que quede.`;
    };

    schedule.addEventListener('click', (event) => {
        const day = event.target.closest('[data-day]');

        if (!day) {
            return;
        }

        if (event.target.closest('[data-add-slot]')) {
            addSlot(day)?.querySelector('[data-start]').focus();
        }

        if (event.target.closest('[data-remove-slot]')) {
            event.target.closest('[data-slot]').remove();

            // Sin horarios, ese día no atiende.
            if (!day.querySelector('[data-slot]')) {
                day.querySelector('[data-day-toggle]').checked = false;
            }

            refresh(day);
        }

        const copy = event.target.closest('[data-copy]');

        if (copy) {
            copyDay(day, copy.dataset.copy);
        }
    });

    schedule.addEventListener('change', (event) => {
        const toggle = event.target.closest('[data-day-toggle]');

        if (!toggle) {
            return;
        }

        const day = toggle.closest('[data-day]');

        if (toggle.checked && !day.querySelector('[data-slot]')) {
            addSlot(day, '09:00', '18:00');
        }

        refresh(day);
    });
}
