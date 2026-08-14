(() => {
    const fetchButton = document.querySelector('#fetch-rates-button');
    const notification = document.querySelector('#notification');

    if (!fetchButton || !notification) {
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

            showNotification(payload.message, 'success');
            window.setTimeout(() => window.location.reload(), 450);
        } catch (error) {
            showNotification(error.message || 'Failed to retrieve exchange rate. Please try again.', 'error');
        } finally {
            setLoading(false);
        }
    });
})();
