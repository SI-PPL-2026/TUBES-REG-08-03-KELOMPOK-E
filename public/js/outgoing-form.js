document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-outgoing-form]');
    if (!form) return;

    const itemsList = form.querySelector('[data-outgoing-items]');
    const itemTemplate = document.querySelector('#outgoing-item-template');
    const dateInput = form.querySelector('[data-outgoing-date]');
    const status = form.querySelector('[data-outgoing-status]');
    const addButton = form.querySelector('[data-add-outgoing-item]');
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

    const updateStock = (item) => {
        const typeId = item.querySelector('[data-outgoing-type]').value;
        const stockCell = item.querySelector('[data-stock-value]');
        const stock = Number(window.availableStockByType[typeId] || 0);
        stockCell.dataset.stock = String(stock);
        stockCell.querySelector('[data-stock-display]').textContent = `${formatWeight(stock)} kg`;
    };

    const calculateItem = (item) => {
        const weight = Number(item.querySelector('[data-outgoing-weight]').value || 0);
        const unitPrice = Number(item.querySelector('[data-outgoing-price]').value || 0);
        const discountPercent = Number(item.querySelector('[data-outgoing-discount]').value || 0);
        const gross = roundMoney(weight * unitPrice);
        const discount = roundMoney(gross * discountPercent / 100);
        const net = roundMoney(gross - discount);

        item.querySelector('[data-line-net]').textContent = money(net);

        return { weight, gross, discount, net };
    };

    const updateSummary = () => {
        const items = Array.from(itemsList.querySelectorAll('[data-outgoing-item]'));
        const calculations = items.map(calculateItem);
        const totals = calculations.reduce((sum, item) => ({
            weight: sum.weight + item.weight,
            gross: sum.gross + item.gross,
            discount: sum.discount + item.discount,
            net: sum.net + item.net,
        }), { weight: 0, gross: 0, discount: 0, net: 0 });
        const selectedTypes = new Set(items
            .map((item) => item.querySelector('[data-outgoing-type]').value)
            .filter(Boolean));
        const typeCount = selectedTypes.size;
        const typeLabel = `${typeCount} jenis`;
        const totalWeight = `${formatWeight(totals.weight)} kg`;

        form.querySelector('[data-outgoing-summary-types]').textContent = typeLabel;
        form.querySelector('[data-outgoing-summary-weight]').textContent = totalWeight;
        form.querySelector('[data-outgoing-summary-gross]').textContent = money(totals.gross);
        form.querySelector('[data-outgoing-summary-discount]').textContent = `− ${money(totals.discount)}`;
        form.querySelector('[data-outgoing-summary-net]').textContent = money(totals.net);

        items.forEach((item) => updateStock(item));
        itemsList.querySelectorAll('[data-remove-outgoing-item]').forEach((button) => {
            button.disabled = items.length <= 1;
        });
        addButton.disabled = items.length >= 25;
    };

    const setRate = (item, unitPrice, discountPercent) => {
        item.querySelector('[data-outgoing-price]').value = String(unitPrice);
        item.querySelector('[data-outgoing-discount]').value = String(discountPercent);
        updateSummary();
    };

    const loadRate = async (item) => {
        const typeId = item.querySelector('[data-outgoing-type]').value;
        const transactionDate = dateInput.value;
        const requestId = String(++requestSequence);
        item.dataset.rateRequest = requestId;

        if (!typeId) {
            setRate(item, 0, 0);
            if (!Array.from(itemsList.querySelectorAll('[data-outgoing-type]')).some((select) => select.value)) {
                status.textContent = '';
            }
            return;
        }

        setRate(item, 0, 0);
        status.textContent = 'Memuat harga acuan...';
        const url = `${window.defaultPriceUrlTemplate.replace('__TYPE__', encodeURIComponent(typeId))}?date=${encodeURIComponent(transactionDate)}`;

        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('Harga acuan tidak dapat dimuat.');
            const rate = await response.json();

            if (!item.isConnected
                || item.dataset.rateRequest !== requestId
                || item.querySelector('[data-outgoing-type]').value !== typeId
                || dateInput.value !== transactionDate) return;

            if (rate.unit_price === null) {
                status.textContent = 'Harga acuan belum tersedia. Isi harga dan potongan secara manual.';
                return;
            }

            setRate(item, Number(rate.unit_price), Number(rate.discount_percent));
            status.textContent = 'Harga acuan dan potongan terisi. Keduanya masih dapat diedit.';
        } catch {
            if (item.dataset.rateRequest !== requestId) return;
            status.textContent = 'Harga acuan tidak dapat dimuat. Periksa koneksi atau isi harga secara manual.';
        }
    };

    itemsList.addEventListener('input', (event) => {
        if (event.target.matches('[data-outgoing-weight], [data-outgoing-price], [data-outgoing-discount]')) {
            updateSummary();
        }
    });

    itemsList.addEventListener('change', (event) => {
        if (event.target.matches('[data-outgoing-type]')) {
            const item = event.target.closest('[data-outgoing-item]');
            updateStock(item);
            loadRate(item);
        }
    });

    itemsList.addEventListener('click', (event) => {
        const removeButton = event.target.closest('[data-remove-outgoing-item]');
        if (!removeButton || removeButton.disabled) return;

        const item = removeButton.closest('[data-outgoing-item]');
        item.dataset.rateRequest = String(++requestSequence);
        item.remove();
        updateSummary();
    });

    addButton.addEventListener('click', () => {
        const item = itemTemplate.content.firstElementChild.cloneNode(true);
        item.innerHTML = item.innerHTML.replace(/__INDEX__/g, String(nextIndex++));
        itemsList.append(item);
        updateSummary();
        item.querySelector('[data-outgoing-type]').focus();
    });

    dateInput.addEventListener('change', () => {
        const selectedItems = Array.from(itemsList.querySelectorAll('[data-outgoing-item]'))
            .filter((item) => item.querySelector('[data-outgoing-type]').value);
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
