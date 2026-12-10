document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-incoming-form]');
    if (!form) return;

    const itemsList = form.querySelector('[data-incoming-items]');
    const itemTemplate = document.querySelector('#incoming-item-template');
    const dateInput = form.querySelector('[data-incoming-date]');
    const status = form.querySelector('[data-incoming-status]');
    const moneyFormat = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
    const weightFormat = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 3 });
    let requestSequence = 0;
    const itemIndexes = Array.from(itemsList.querySelectorAll('input[name^="items["]'))
        .map((input) => input.name.match(/^items\[(\d+)\]/))
        .filter(Boolean)
        .map((match) => Number(match[1]));
    let nextIndex = itemIndexes.length ? Math.max(...itemIndexes) + 1 : 0;

    const money = (amount) => `Rp${moneyFormat.format(amount)}`;
    const formatWeight = (weight) => weight === 0 ? '0' : weightFormat.format(weight);
    const roundMoney = (amount) => Math.round((amount + Number.EPSILON) * 100) / 100;

    const calculateItem = (item) => {
        const weight = Number(item.querySelector('[data-incoming-weight]').value || 0);
        const unitPrice = Number(item.dataset.unitPrice || 0);
        const discountPercent = Number(item.dataset.discountPercent || 0);
        const gross = roundMoney(weight * unitPrice);
        const discount = roundMoney(gross * discountPercent / 100);
        const net = roundMoney(gross - discount);

        item.querySelector('[data-unit-price-display]').textContent = money(unitPrice);
        item.querySelector('[data-discount-display]').textContent = `${weightFormat.format(discountPercent)}%`;
        item.querySelector('[data-line-net]').textContent = money(net);
        item.querySelector('[data-unit-price-input]').value = String(unitPrice);
        item.querySelector('[data-discount-input]').value = String(discountPercent);

        return { weight, gross, discount, net };
    };

    const updateSummary = () => {
        const items = Array.from(itemsList.querySelectorAll('[data-incoming-item]'));
        const calculations = items.map(calculateItem);
        const totals = calculations.reduce((sum, item) => ({
            weight: sum.weight + item.weight,
            gross: sum.gross + item.gross,
            discount: sum.discount + item.discount,
            net: sum.net + item.net,
        }), { weight: 0, gross: 0, discount: 0, net: 0 });
        const selectedTypes = new Set(items
            .map((item) => item.querySelector('[data-incoming-type]').value)
            .filter(Boolean));
        const typeCount = selectedTypes.size;
        const typeLabel = `${typeCount} jenis`;
        const totalWeight = `${formatWeight(totals.weight)} kg`;

        form.querySelector('[data-summary-types]').textContent = typeLabel;
        form.querySelector('[data-summary-types-short]').textContent = `${typeLabel} sampah`;
        form.querySelector('[data-summary-weight]').textContent = totalWeight;
        form.querySelector('[data-summary-weight-short]').textContent = totalWeight;
        form.querySelector('[data-summary-gross]').textContent = money(totals.gross);
        form.querySelector('[data-summary-discount]').textContent = `− ${money(totals.discount)}`;
        form.querySelector('[data-summary-net]').textContent = money(totals.net);
        form.querySelector('[data-summary-formula]').textContent = `Nilai kotor ${money(totals.gross)} − potongan ${money(totals.discount)} = ${money(totals.net)}`;

        const removeButtons = itemsList.querySelectorAll('[data-remove-item]');
        removeButtons.forEach((button) => {
            button.disabled = items.length <= 1;
        });
    };

    const setRate = (item, unitPrice, discountPercent) => {
        item.dataset.unitPrice = String(unitPrice);
        item.dataset.discountPercent = String(discountPercent);
        updateSummary();
    };

    const loadRate = async (item) => {
        const typeId = item.querySelector('[data-incoming-type]').value;
        const transactionDate = dateInput.value;
        const requestId = String(++requestSequence);
        item.dataset.rateRequest = requestId;

        if (!typeId) {
            setRate(item, 0, 0);
            const hasOtherSelectedType = Array.from(itemsList.querySelectorAll('[data-incoming-type]'))
                .some((select) => select.value);
            if (!hasOtherSelectedType) status.textContent = '';
            return;
        }

        setRate(item, 0, 0);
        status.textContent = 'Memuat harga yang berlaku pada tanggal transaksi...';

        const url = `${window.defaultPriceUrlTemplate.replace('__TYPE__', encodeURIComponent(typeId))}?date=${encodeURIComponent(transactionDate)}`;

        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('Harga acuan tidak dapat dimuat.');
            const rate = await response.json();

            if (item.dataset.rateRequest !== requestId
                || item.querySelector('[data-incoming-type]').value !== typeId
                || dateInput.value !== transactionDate) return;

            if (rate.unit_price === null) {
                status.textContent = 'Belum ada harga acuan pada tanggal ini. Nilai sementara 0.';
                return;
            }

            setRate(item, Number(rate.unit_price), Number(rate.discount_percent));
            status.textContent = 'Harga acuan dan potongan terisi sesuai tanggal transaksi.';
        } catch {
            if (item.dataset.rateRequest !== requestId) return;
            status.textContent = 'Harga acuan tidak dapat dimuat. Coba pilih jenis sampah atau tanggal kembali.';
        }
    };

    itemsList.addEventListener('input', (event) => {
        if (event.target.matches('[data-incoming-weight]')) updateSummary();
    });

    itemsList.addEventListener('change', (event) => {
        if (event.target.matches('[data-incoming-type]')) loadRate(event.target.closest('[data-incoming-item]'));
    });

    itemsList.addEventListener('click', (event) => {
        const removeButton = event.target.closest('[data-remove-item]');
        if (!removeButton || removeButton.disabled) return;

        const item = removeButton.closest('[data-incoming-item]');
        item.dataset.rateRequest = String(++requestSequence);
        item.remove();
        updateSummary();
    });

    form.querySelector('[data-add-item]').addEventListener('click', () => {
        const item = itemTemplate.content.firstElementChild.cloneNode(true);
        item.innerHTML = item.innerHTML.replace(/__INDEX__/g, String(nextIndex++));
        itemsList.append(item);
        updateSummary();
        item.querySelector('[data-incoming-type]').focus();
    });

    dateInput.addEventListener('change', () => {
        const selectedItems = Array.from(itemsList.querySelectorAll('[data-incoming-item]'))
            .filter((item) => item.querySelector('[data-incoming-type]').value);
        if (!selectedItems.length) {
            status.textContent = '';
            updateSummary();
            return;
        }

        status.textContent = 'Tanggal berubah. Memuat kembali harga yang berlaku...';
        selectedItems.forEach(loadRate);
    });

    updateSummary();
});
