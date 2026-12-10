document.addEventListener('DOMContentLoaded', () => {
    const summary = document.querySelector('[data-dashboard-summary]');
    if (!summary) return;

    const weightDisplay = summary.querySelector('[data-dashboard-total-weight]');
    const salesDisplay = summary.querySelector('[data-dashboard-total-sales]');
    const status = document.querySelector('[data-dashboard-summary-status]');
    const weightFormat = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 3 });
    const moneyFormat = new Intl.NumberFormat('id-ID', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
    let requestInProgress = false;

    const refreshSummary = async () => {
        if (requestInProgress) return;
        requestInProgress = true;

        try {
            const response = await fetch(summary.dataset.summaryUrl, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
            });
            if (!response.ok) throw new Error('Ringkasan dashboard tidak dapat diperbarui.');
            const totals = await response.json();
            const totalWeight = Number(totals.total_weight);
            const totalSales = Number(totals.total_sales);

            if (!Number.isFinite(totalWeight) || !Number.isFinite(totalSales)) {
                throw new Error('Data ringkasan dashboard tidak valid.');
            }

            weightDisplay.textContent = weightFormat.format(totalWeight);
            salesDisplay.textContent = moneyFormat.format(totalSales);
            status.textContent = '';
        } catch {
            status.textContent = 'Ringkasan belum berhasil diperbarui. Nilai terakhir tetap ditampilkan.';
        } finally {
            requestInProgress = false;
        }
    };

    refreshSummary();
    window.setInterval(refreshSummary, 15000);
    window.addEventListener('focus', refreshSummary);
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') refreshSummary();
    });
});
