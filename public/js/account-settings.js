document.addEventListener('DOMContentLoaded', () => {
    const passwordEl = document.getElementById('password');
    const confirmPasswordEl = document.getElementById('confirm_password');
    const deleteButton = document.getElementById('deleteAccountButton');
    const deleteModal = document.getElementById('deleteAccountModal');
    const deleteCancel = document.getElementById('deleteAccountCancel');

    function toggleDeleteModal(show) {
        if (!deleteModal) return;
        deleteModal.classList.toggle('hidden', !show);
    }

    if (deleteButton) {
        deleteButton.addEventListener('click', event => {
            event.preventDefault();
            toggleDeleteModal(true);
        });
    }

    if (deleteCancel) {
        deleteCancel.addEventListener('click', event => {
            event.preventDefault();
            toggleDeleteModal(false);
        });
    }

    if (passwordEl && confirmPasswordEl) {
        confirmPasswordEl.addEventListener('input', () => {
            const errorNode = document.getElementById('confirmPasswordError');
            if (!errorNode) return;

            if (confirmPasswordEl.value !== passwordEl.value) {
                errorNode.textContent = 'Passwords do not match.';
                errorNode.classList.remove('hidden');
            } else {
                errorNode.classList.add('hidden');
            }
        });
    }
});
