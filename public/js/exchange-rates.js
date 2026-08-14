(() => {
    const fetchButton = document.querySelector('#fetch-rates-button');
    const notification = document.querySelector('#notification');
    const tableBody = document.querySelector('#exchange-rates-table');

    if (!fetchButton || !notification || !tableBody) {
        return;
    }

    const showNotification = (message, type) => {
        notification.textContent = message;
        notification.className = `notification notification-${type}`;
        notification.hidden = false;
    };

    const setLoading = (isLoading) => {
        fetchButton.disabled = isLoading;
        fetchButton.classList.toggle('is-loading', isLoading);
        fetchButton.querySelector('.button-label').textContent = isLoading ? 'Retrieving rates…' : 'Get Latest Rate';
    };

    const formatRate = (rate) => new Intl.NumberFormat('id-ID', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(Number(rate));

    const formatDate = (date) => date.split('-').reverse().join('-');

    const renderRates = (rates) => {
        tableBody.replaceChildren(...rates.map((rate) => {
            const row = document.createElement('tr');
            const status = String(rate.erp_status).replaceAll('_', ' ');
            const statusClass = String(rate.erp_status).toLowerCase().replaceAll('_', '-');

            row.innerHTML = `
                <td><strong>${rate.currency}</strong></td>
                <td class="align-right">${formatRate(rate.rate)}</td>
                <td>${formatDate(rate.rate_date)}</td>
                <td><span class="status status-${statusClass}">${status}</span></td>
                <td><span class="muted">Sync available in the next phase</span></td>
            `;

            return row;
        }));
    };

    fetchButton.addEventListener('click', async () => {
        setLoading(true);
        notification.hidden = true;

        try {
            const response = await fetch(fetchButton.dataset.url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
            });
            const payload = await response.json();

            if (!response.ok || !payload.success) {
                throw new Error(payload.message || 'Failed to retrieve exchange rate. Please try again.');
            }

            renderRates(payload.data);
            showNotification(payload.message, 'success');
        } catch (error) {
            showNotification(error.message || 'Failed to retrieve exchange rate. Please try again.', 'error');
        } finally {
            setLoading(false);
        }
    });
})();