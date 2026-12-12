document.querySelectorAll('[data-submit-once]').forEach((form) => {
    form.addEventListener('submit', () => {
        if (form.dataset.submitting === 'true') {
            return;
        }

        form.dataset.submitting = 'true';
        form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((button) => {
            button.disabled = true;
        });

        const status = form.querySelector('[data-submit-status]');

        if (status) {
            status.textContent = 'Mengirim data...';
        }
    });
});
