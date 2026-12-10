document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-outgoing-form]');
    if (!form) return;

    const itemsList = form.querySelector('[data-outgoing-items]');
    const itemTemplate = document.querySelector('#outgoing-item-template');
    const addButton = form.querySelector('[data-add-outgoing-item]');
    const dateInput = form.querySelector('[data-outgoing-date]');
    const status = form.querySelector('[data-outgoing-status]');
    const moneyFormat = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });
    const weightFormat = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 3 });
    const invoiceLines = form.querySelector('[data-outgoing-invoice-lines]');
    const summaryCount = form.querySelector('[data-outgoing-summary-count]');
    const grandTotalDisplay = form.querySelector('[data-outgoing-grand-total]');
    let requestSequence = 0;
    const itemIndexes = Array.from(itemsList.querySelectorAll('input[name^="items["]'))
        .map((input) => input.name.match(/^items\[(\d+)\]/))
        .filter(Boolean)
        .map((match) => Number(match[1]));
    let nextIndex = itemIndexes.length ? Math.max(...itemIndexes) + 1 : 0;

    const money = (amount) => `Rp${moneyFormat.format(amount)}`;
    const formatWeight = (weight) => weight === 0 ? '0' : weightFormat.format(weight);
    const roundMoney = (amount) => Math.round((amount + Number.EPSILON) * 100) / 100;
    const rows = () => Array.from(itemsList.querySelectorAll('[data-outgoing-item]'));

    const updateStock = (item) => {
        const typeId = item.querySelector('[data-outgoing-type]').value;
        const stock = Number(window.availableStockByType[typeId] || 0);
        item.querySelector('[data-outgoing-stock-display]').textContent = `${formatWeight(stock)} kg`;
    };

    const updateLine = (item) => {
        const weight = Number(item.querySelector('[data-outgoing-weight]').value || 0);
        const unitPrice = Number(item.querySelector('[data-outgoing-price]').value || 0);
        const discountPercent = Number(item.querySelector('[data-outgoing-discount]').value || 0);
        const gross = roundMoney(weight * unitPrice);
        const discount = roundMoney(gross * discountPercent / 100);
        const net = roundMoney(gross - discount);
        item.querySelector('[data-outgoing-line-net]').textContent = money(net);

        return net;
    };

    const updateRows = () => {
        const currentRows = rows();
        const summaryFragment = document.createDocumentFragment();
        let grandTotal = 0;

        currentRows.forEach((item, index) => {
            updateStock(item);
            const net = updateLine(item);
            grandTotal = roundMoney(grandTotal + net);
            item.querySelector('[data-remove-outgoing-item]').disabled = currentRows.length <= 1;

            const typeInput = item.querySelector('[data-outgoing-type]');
            const selectedOption = typeInput.options[typeInput.selectedIndex];
            const lineName = document.createElement('dt');
            const lineAmount = document.createElement('dd');
            const line = document.createElement('div');
            lineName.textContent = typeInput.value ? selectedOption.textContent.trim() : `Item ${index + 1} (belum dipilih)`;
            lineAmount.textContent = money(net);
            line.append(lineName, lineAmount);
            summaryFragment.append(line);
        });

        invoiceLines.replaceChildren(summaryFragment);
        summaryCount.textContent = `${currentRows.length} item`;
        grandTotalDisplay.textContent = money(grandTotal);
        addButton.disabled = currentRows.length >= 25;
    };

    const setRate = (item, unitPrice, discountPercent) => {
        item.dataset.unitPrice = String(unitPrice);
        item.dataset.discountPercent = String(discountPercent);
        item.querySelector('[data-outgoing-price]').value = String(unitPrice);
        item.querySelector('[data-outgoing-discount]').value = String(discountPercent);
        updateRows();
    };

    const loadRate = async (item) => {
        const typeInput = item.querySelector('[data-outgoing-type]');
        const typeId = typeInput.value;
        const transactionDate = dateInput.value;
        const requestId = String(++requestSequence);
        const priceEditSequence = Number(item.dataset.priceEditSequence || 0);
        const discountEditSequence = Number(item.dataset.discountEditSequence || 0);
        item.dataset.rateRequest = requestId;

        updateRows();

        if (!typeId) {
            setRate(item, 0, 0);
            if (!rows().some((row) => row.querySelector('[data-outgoing-type]').value)) {
                status.textContent = '';
            }
            return;
        }

        status.textContent = 'Memuat harga acuan...';
        const url = `${window.defaultPriceUrlTemplate.replace('__TYPE__', encodeURIComponent(typeId))}?date=${encodeURIComponent(transactionDate)}`;

        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('Harga acuan tidak dapat dimuat.');
            const rate = await response.json();

            if (item.dataset.rateRequest !== requestId
                || typeInput.value !== typeId
                || dateInput.value !== transactionDate) return;

            const unitPrice = rate.unit_price === null ? 0 : Number(rate.unit_price);
            const discountPercent = rate.discount_percent === null ? 0 : Number(rate.discount_percent);
            if (Number(item.dataset.priceEditSequence || 0) === priceEditSequence) {
                item.querySelector('[data-outgoing-price]').value = String(unitPrice);
            }
            if (Number(item.dataset.discountEditSequence || 0) === discountEditSequence) {
                item.querySelector('[data-outgoing-discount]').value = String(discountPercent);
            }
            updateRows();
            status.textContent = rate.unit_price === null
                ? 'Harga acuan belum tersedia. Nilai dimulai dari 0 dan dapat diisi manual.'
                : 'Harga acuan dan potongan terisi. Keduanya masih dapat diedit.';
        } catch {
            if (item.dataset.rateRequest !== requestId) return;
            status.textContent = 'Harga acuan tidak dapat dimuat. Periksa koneksi atau isi harga secara manual.';
        }
    };

    itemsList.addEventListener('input', (event) => {
        const item = event.target.closest('[data-outgoing-item]');
        if (!item) return;

        if (event.target.matches('[data-outgoing-price]')) {
            item.dataset.priceEditSequence = String(Number(item.dataset.priceEditSequence || 0) + 1);
        }
        if (event.target.matches('[data-outgoing-discount]')) {
            item.dataset.discountEditSequence = String(Number(item.dataset.discountEditSequence || 0) + 1);
        }

        if (event.target.matches('[data-outgoing-weight], [data-outgoing-price], [data-outgoing-discount]')) {
            updateRows();
        }
    });

    itemsList.addEventListener('change', (event) => {
        if (event.target.matches('[data-outgoing-type]')) {
            loadRate(event.target.closest('[data-outgoing-item]'));
        }
    });

    itemsList.addEventListener('click', (event) => {
        const removeButton = event.target.closest('[data-remove-outgoing-item]');
        if (!removeButton || removeButton.disabled) return;

        const item = removeButton.closest('[data-outgoing-item]');
        item.dataset.rateRequest = String(++requestSequence);
        item.remove();
        updateRows();
    });

    addButton.addEventListener('click', () => {
        if (rows().length >= 25) return;

        const item = itemTemplate.content.firstElementChild.cloneNode(true);
        item.innerHTML = item.innerHTML.replace(/__INDEX__/g, String(nextIndex++));
        itemsList.append(item);
        updateRows();
        item.querySelector('[data-outgoing-type]').focus();
    });

    dateInput.addEventListener('change', () => {
        const selectedItems = rows()
            .filter((item) => item.querySelector('[data-outgoing-type]').value);
        if (!selectedItems.length) {
            status.textContent = '';
            return;
        }

        status.textContent = 'Tanggal berubah. Memuat kembali harga acuan...';
        selectedItems.forEach(loadRate);
    });

    updateRows();
});
