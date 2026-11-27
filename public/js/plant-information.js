document.addEventListener('DOMContentLoaded', () => {
    const urlParams = new URLSearchParams(window.location.search);
    window.initialPlantId = urlParams.get('plant');
    window.referrerPage = urlParams.get('from') || 'catalog';
});
