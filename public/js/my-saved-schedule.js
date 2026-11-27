let scheduleToDeleteId = null;

function openDeleteModal(scheduleId) {
    scheduleToDeleteId = scheduleId;
    const modal = document.getElementById('deleteModal');
    if (!modal) return;
    modal.classList.remove('hidden');
}

function toggleDeleteModal(show) {
    const modal = document.getElementById('deleteModal');
    if (!modal) return;
    modal.classList.toggle('hidden', !show);
}

function removeSchedule() {
    if (!scheduleToDeleteId) {
        console.error('No schedule id selected for deletion');
        return;
    }

    const confirmButton = document.querySelector('#deleteModal #confirmDeleteBtn');
    window.ActionState?.lock(confirmButton, 'Deleting...');
    fetch(`${window.API_BASE}/schedule/${scheduleToDeleteId}`, {
        method: 'DELETE',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': window.CSRF_TOKEN,
            'Accept': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            toggleDeleteModal(false);
            window.ActionState?.unlock(confirmButton);
            showNotification('Saved schedule removed successfully.');
            const row = document.querySelector(`[data-schedule-id="${scheduleToDeleteId}"]`);
            if (row) row.remove();
        } else {
            window.ActionState?.unlock(confirmButton);
            showNotification('Unable to remove schedule.');
        }
    })
    .catch(error => {
        window.ActionState?.unlock(confirmButton);
        console.error('Remove schedule error:', error);
        showNotification('Error removing schedule.');
    });
}

function showNotification(message) {
    const notice = document.getElementById('scheduleNotice');
    if (!notice) return;
    notice.textContent = message;
    notice.classList.remove('hidden');
    setTimeout(() => {
        notice.classList.add('hidden');
    }, 3000);
}

window.openDeleteModal = openDeleteModal;
window.toggleDeleteModal = toggleDeleteModal;
window.removeSchedule = removeSchedule;

// --- Search/filter UI ---
function applyScheduleFilter() {
    const q = (document.getElementById('scheduleSearchInput')?.value || '').toLowerCase().trim();
    const statusFilter = (document.getElementById('scheduleStatusFilter')?.value || '').toLowerCase();
    document.querySelectorAll('.plant-card.schedule-card').forEach(card => {
        const name = (card.querySelector('.plant-name')?.textContent || '').toLowerCase();
        const badge = (card.querySelector('.cat-badge')?.textContent || '').toLowerCase();
        const status = (card.querySelector('.cat-badge')?.className || '').split(' ').find(c => c.startsWith('status-'))?.replace('status-','') || '';
        let matches = true;
        if (q) {
            matches = name.includes(q) || badge.includes(q);
        }
        if (matches && statusFilter) {
            matches = status === statusFilter;
        }
        card.style.display = matches ? '' : 'none';
    });
}

function initSearchUI() {
    const input = document.getElementById('scheduleSearchInput');
    const select = document.getElementById('scheduleStatusFilter');
    if (input) input.addEventListener('input', applyScheduleFilter);
    if (select) select.addEventListener('change', applyScheduleFilter);
}

// --- Polling to refresh statuses on this page so other tabs/changes reflect automatically ---
let _schedulePollTimer = null;
function pollScheduleStatuses() {
    fetch(`${window.API_BASE}/schedule/saved`, { headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': window.CSRF_TOKEN } })
        .then(r => r.json())
        .then(json => {
            if (!json.success || !Array.isArray(json.data)) return;
            json.data.forEach(s => {
                const card = document.querySelector(`.plant-card.schedule-card[data-schedule-id="${s.id}"]`);
                if (!card) return;
                const badge = card.querySelector('.cat-badge');
                if (!badge) return;
                const newStatus = (s.status === 'dormant') ? 'inactive' : s.status;
                // update classes
                badge.className = badge.className.split(' ').filter(c => !c.startsWith('status-')).join(' ').trim() + ` status-${newStatus}`;
                badge.textContent = newStatus.replace('_',' ').replace(/(^|\s)\S/g, l => l.toUpperCase());
                // update progress indicator if present
                const percent = typeof s.completion_percentage !== 'undefined' ? Number(s.completion_percentage) : null;
                if (percent !== null) {
                    const bar = card.querySelector('.progress-container div[style*="height: 100%"]');
                    if (bar) bar.style.width = percent + '%';
                    const pctLabel = card.querySelector('.progress-container div[style*="background: #e8f5e9;"] + div') || card.querySelector('.progress-container div[style*="font-size: 11px;"]');
                    // leave label as-is; not crucial
                }
            });
        }).catch(err => console.warn('Schedule poll failed', err));
}

function startSchedulePolling(intervalMs = 8000) {
    stopSchedulePolling();
    _schedulePollTimer = setInterval(pollScheduleStatuses, intervalMs);
    // also run immediately
    pollScheduleStatuses();
}

function stopSchedulePolling() {
    if (_schedulePollTimer) clearInterval(_schedulePollTimer);
    _schedulePollTimer = null;
}

document.addEventListener('DOMContentLoaded', function () {
    initSearchUI();
    startSchedulePolling();
});
