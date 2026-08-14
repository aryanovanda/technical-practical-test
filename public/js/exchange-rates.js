(() => {
    const fetchButton = document.querySelector('#fetch-rates-button');
    const notification = document.querySelector('#notification');
    const tableBody = document.querySelector('#exchange-rates-table');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

    if (!fetchButton || !notification || !tableBody || !csrfToken) {
        return;
    }

    const showNotification = (message, type) => {
        notification.textContent = message;
        notification.className = `notification notification-${type}`;
        notification.hidden = false;
    };

    const setLoading = (button, isLoading, loadingLabel) => {
        button.disabled = isLoading;
        button.classList.toggle('is-loading', isLoading);
        const label = button.querySelector('.button-label');
        if (label) {
            label.textContent = isLoading ? loadingLabel : 'Get Latest Rate';
        }
    };

    const formatRate = (rate) => new Intl.NumberFormat('id-ID', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(Number(rate));

    const formatDate = (date) => date.split('-').reverse().join('-');

    const createRateRow = (rate) => {
        const row = document.createElement('tr');
        const erpStatus = String(rate.erp_status);
        const status = erpStatus.replaceAll('_', ' ');
        const statusClass = erpStatus.toLowerCase().replaceAll('_', '-');
        const action = erpStatus === 'SYNCED'
            ? '<span class="muted">—</span>'
            : `<button class="sync-button" type="button" data-sync-rate data-rate-id="${rate.id}"><span class="sync-label">Sync to ERP</span><span class="sync-loader" aria-hidden="true"></span></button>`;

        row.innerHTML = `
            <td><strong>${rate.currency}</strong></td>
            <td class="align-right">${formatRate(rate.rate)}</td>
            <td>${formatDate(rate.rate_date)}</td>
            <td><span class="status status-${statusClass}">${status}</span></td>
            <td>${action}</td>
        `;

        return row;
    };

    const renderRates = (rates) => tableBody.replaceChildren(...rates.map(createRateRow));

    const requestJson = async (url, body = undefined) => {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: body ? JSON.stringify(body) : undefined,
        });
        const payload = await response.json();

        if (!response.ok || !payload.success) {
            throw new Error(payload.message || 'The request could not be completed.');
        }

        return payload;
    };

    fetchButton.addEventListener('click', async () => {
        setLoading(fetchButton, true, 'Retrieving rates…');
        notification.hidden = true;
        tableBody.setAttribute('aria-busy', 'true');

        try {
            const payload = await requestJson(fetchButton.dataset.url);
            renderRates(payload.data);
            tableBody.setAttribute('aria-busy', 'false');
            showNotification(payload.message, 'success');
        } catch (error) {
            tableBody.setAttribute('aria-busy', 'false');
            showNotification(error.message || 'Failed to retrieve exchange rate. Please try again.', 'error');
        } finally {
            setLoading(fetchButton, false);
        }
    });

    tableBody.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-sync-rate]');
        if (!button || !window.confirm('Synchronize this exchange rate to ERP?')) {
            return;
        }
        const label = button.querySelector('.sync-label');
        const loader = button.querySelector('.sync-loader');
        button.disabled = true;
        if (label) label.textContent = 'Syncing…';
        if (loader) loader.classList.add('is-active');
        notification.hidden = true;

        try {
            const url = tableBody.dataset.syncUrlTemplate.replace('__RATE_ID__', button.dataset.rateId);
            const payload = await requestJson(url);
            button.closest('tr').replaceWith(createRateRow(payload.data));
            showNotification(payload.message, 'success');
        } catch (error) {
            button.disabled = false;
            if (label) label.textContent = 'Sync to ERP';
            if (loader) loader.classList.remove('is-active');
            showNotification(error.message || 'Failed to synchronize rate to ERP.', 'error');
        }
    });
})();