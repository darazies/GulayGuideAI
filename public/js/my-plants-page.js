let activePlantRemoveForm = null;

function confirmRemovePlant(form, event) {
    if (event) {
        event.preventDefault();
        event.stopPropagation();
    }
    if (!form) {
        console.error('Remove form not found');
        return;
    }

    activePlantRemoveForm = form;
    const modal = document.getElementById('removePlantModal');
    if (modal) {
        modal.classList.remove('hidden');
    }
}

function closeRemovePlantModal() {
    const modal = document.getElementById('removePlantModal');
    if (modal) modal.classList.add('hidden');
    activePlantRemoveForm = null;
}

function removePlant() {
    if (!activePlantRemoveForm) {
        console.error('No plant remove form selected');
        return;
    }
    activePlantRemoveForm.submit();
}

window.confirmRemovePlant = confirmRemovePlant;
window.closeRemovePlantModal = closeRemovePlantModal;
window.removePlant = removePlant;
