const loadingStatus = document.querySelector('[data-admin-loading]');

document.querySelectorAll('.pagination a').forEach((link) => {
    link.addEventListener('click', () => {
        if (loadingStatus) {
            loadingStatus.hidden = false;
        }
    });
});
