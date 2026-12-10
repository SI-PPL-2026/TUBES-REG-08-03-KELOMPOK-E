document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('#selected-invoice-form');
    const submitButton = document.querySelector('[data-selected-invoice-submit]');
    if (!form || !submitButton) return;

    const checkboxes = Array.from(document.querySelectorAll('input[name="transaction_ids[]"]'));
    const countDisplay = submitButton.querySelector('[data-selected-invoice-count]');

    const updateSelection = () => {
        const selected = checkboxes.filter((checkbox) => checkbox.checked);
        const sameBuyerAndDate = selected.length < 2 || selected.every((checkbox) => {
            const row = checkbox.closest('[data-invoice-row]');
            const firstRow = selected[0].closest('[data-invoice-row]');

            return row.dataset.invoiceBuyer === firstRow.dataset.invoiceBuyer
                && row.dataset.invoiceDate === firstRow.dataset.invoiceDate;
        });

        submitButton.disabled = selected.length < 2 || !sameBuyerAndDate;
        submitButton.title = sameBuyerAndDate
            ? 'Pilih minimal dua transaksi untuk digabungkan.'
            : 'Pilih transaksi dengan pembeli dan tanggal yang sama.';
        countDisplay.textContent = `(${selected.length})`;
    };

    checkboxes.forEach((checkbox) => checkbox.addEventListener('change', updateSelection));
    updateSelection();
});
