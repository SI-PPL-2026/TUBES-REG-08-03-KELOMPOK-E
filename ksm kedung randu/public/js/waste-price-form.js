document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-price-form]');
    if (!form) return;

    const price = form.querySelector('[data-price-value]');
    const discount = form.querySelector('[data-price-discount]');
    const net = form.querySelector('[data-price-net]');
    const formula = form.querySelector('[data-price-formula]');
    const currency = new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    });
    const percent = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });

    const updateNet = () => {
        const unitPrice = Number(price.value || 0);
        const discountPercent = Number(discount.value || 0);
        const discountValue = Math.round((unitPrice * discountPercent / 100 + Number.EPSILON) * 100) / 100;
        const netValue = Math.round((unitPrice - discountValue + Number.EPSILON) * 100) / 100;

        net.textContent = currency.format(netValue);
        formula.textContent = `${currency.format(unitPrice)} − ${currency.format(discountValue)} potongan (${percent.format(discountPercent)}%)`;
    };

    form.addEventListener('input', (event) => {
        if (event.target.matches('[data-price-value], [data-price-discount]')) updateNet();
    });

    updateNet();
});
