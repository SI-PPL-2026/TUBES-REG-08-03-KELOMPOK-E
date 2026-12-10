document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-transaction-form]');
    if (!form) return;

    const typeSelect = form.querySelector('[data-waste-type]');
    const weight = form.querySelector('[data-weight]');
    const price = form.querySelector('[data-price]');
    const discount = form.querySelector('[data-discount]');
    const status = form.querySelector('#quote_message');
    const subtotal = form.querySelector('#invoice-grand-total');
    const money = new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    });

    const updateTotal = () => {
        const gross = Number(weight.value || 0) * Number(price.value || 0);
        const net = gross - (gross * Number(discount.value || 0) / 100);
        subtotal.textContent = money.format(Math.round((net + Number.EPSILON) * 100) / 100);
    };

    typeSelect.addEventListener('change', async () => {
        const typeId = typeSelect.value;
        price.value = '';
        discount.value = '';
        updateTotal();

        if (!typeId) {
            status.textContent = '';
            return;
        }

        status.textContent = 'Memuat harga acuan...';
        const url = window.defaultPriceUrlTemplate.replace('__TYPE__', encodeURIComponent(typeId));
        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('Harga acuan tidak dapat dimuat.');
            const rate = await response.json();
            if (typeSelect.value !== typeId) return;
            if (rate.unit_price !== null) {
                price.value = rate.unit_price;
                discount.value = rate.discount_percent;
                status.textContent = 'Harga acuan dan potongan default telah diisikan. Keduanya masih dapat diubah.';
            } else {
                status.textContent = 'Harga acuan belum tersedia. Isi harga dan potongan secara manual.';
            }
        } catch {
            status.textContent = 'Harga acuan tidak dapat dimuat. Isi harga dan potongan secara manual.';
        }
        updateTotal();
    });

    form.addEventListener('input', (event) => {
        if (event.target.matches('[data-weight], [data-price], [data-discount]')) updateTotal();
    });

    updateTotal();
});
