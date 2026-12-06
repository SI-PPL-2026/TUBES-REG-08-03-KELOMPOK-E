document.addEventListener('DOMContentLoaded', () => {
    const search = document.querySelector('[data-help-search]');
    const items = [...document.querySelectorAll('[data-help-item]')];
    const count = document.querySelector('[data-help-count]');
    const empty = document.querySelector('[data-help-empty]');

    if (!search || items.length === 0 || !count || !empty) {
        return;
    }

    search.addEventListener('input', () => {
        const query = search.value.trim().toLocaleLowerCase('id-ID');
        let visibleCount = 0;

        items.forEach((item) => {
            const matches = item.textContent.toLocaleLowerCase('id-ID').includes(query);
            item.hidden = !matches;
            visibleCount += matches ? 1 : 0;
        });

        empty.hidden = visibleCount > 0;
        count.textContent = query
            ? `${visibleCount} panduan cocok`
            : 'Semua panduan ditampilkan.';
    });
});
