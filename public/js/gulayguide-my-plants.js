const root = document.getElementById('dashboardApp');
const sidebar = document.getElementById('sidebar');
const toggle = document.getElementById('sidebarToggle');
const searchInput = document.getElementById('plantSearchInput');

function legacyMyPlantsSidebarToggle() {
    if (window.toggleSidebar) {
        window.toggleSidebar();
    }
}

function filterPlantCards() {
    if (!searchInput) return;
    const query = searchInput.value.trim().toLowerCase();
    const cards = document.querySelectorAll('.plant-card');

    cards.forEach(card => {
        const name = card.querySelector('.plant-name')?.textContent.trim().toLowerCase() || '';
        const local = card.querySelector('.plant-local')?.textContent.trim().toLowerCase() || '';
        const category = card.querySelector('.cat-badge')?.textContent.trim().toLowerCase() || '';
        const queryMatch = [name, local, category].some(field => field.includes(query));
        card.style.display = queryMatch ? '' : 'none';
    });
}

// Toggle on button click - handled by global sidebar.js
// if (toggle) {
//     toggle.addEventListener('click', (e) => {
//         e.stopPropagation();
//         toggleSidebar();
//     });
// }

if (searchInput) {
    searchInput.addEventListener('input', filterPlantCards);
}

// Close sidebar when clicking the overlay - handled by global sidebar.js
// if (root) {
//     root.addEventListener('click', (e) => {
//         if (!sidebar || !toggle) return;

//         const isClickInsideSidebar = sidebar.contains(e.target);
//         const isClickOnToggle = toggle.contains(e.target);
//         const isSidebarOpen = sidebar.classList.contains('visible');
        
//         if (!isClickInsideSidebar && !isClickOnToggle && isSidebarOpen) {
//             toggleSidebar();
//         }
//     });
// }

// Close sidebar when clicking nav links - handled by global sidebar.js
// if (sidebar) {
//     sidebar.querySelectorAll('.nav-link').forEach(link => {
//         link.addEventListener('click', () => {
//             if (sidebar.classList.contains('visible')) {
//                 toggleSidebar();
//             }
//         });
//     });
// }
