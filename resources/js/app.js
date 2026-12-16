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
