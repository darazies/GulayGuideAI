let scheduleToDelete = null;

function openDeleteModal(scheduleId) {
    scheduleToDelete = scheduleId;
    const modal = document.getElementById('deleteModal');
    if (modal) modal.classList.remove('hidden');
}

function toggleDeleteModal(show) {
    const modal = document.getElementById('deleteModal');
    if (modal) modal.classList.toggle('hidden', !show);
}

function removeSchedule() {
    if (!scheduleToDelete) {
        console.error('No schedule selected for deletion');
        return;
    }
    const confirmButton = document.querySelector('#deleteModal #confirmDeleteBtn');
    window.ActionState?.lock(confirmButton, 'Deleting...');
    fetch(`${window.API_BASE}/schedule/${scheduleToDelete}`, {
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
            window.location.href = window.MY_SAVED_SCHEDULE_URL || '/planting-history';
        } else {
            window.ActionState?.unlock(confirmButton);
            showNotification('Unable to remove schedule.');
        }
    })
    .catch(error => {
        window.ActionState?.unlock(confirmButton);
        console.error('Error removing schedule:', error);
        showNotification('Error removing schedule.');
    });
}

window.openDeleteModal = openDeleteModal;
window.toggleDeleteModal = toggleDeleteModal;
window.removeSchedule = removeSchedule;

function updateScheduleStatus(status) {
    const scheduleId = document.getElementById('scheduleId')?.value;
    if (!scheduleId) {
        console.error('No schedule ID found for status update');
        return;
    }

    fetch(`${window.API_BASE}/schedule/saved/${scheduleId}/status`, {
        method: 'PATCH',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': window.CSRF_TOKEN,
            'Accept': 'application/json'
        },
        body: JSON.stringify({ status })
    })
    .then(response => response.json())
    .then(data => {
            if (data.success) {
            const toast = document.getElementById('toast');
            const toastMsg = document.getElementById('toastMsg');
            if (toast && toastMsg) {
                // ensure icon uses a simple checkmark and message is updated
                const iconSpan = toast.querySelector('span:first-child');
                if (iconSpan) iconSpan.textContent = '✓';
                toastMsg.textContent = `Schedule status updated to ${data.status_label}.`;
                toast.classList.add('show');
                // auto-hide
                clearTimeout(window._scheduleStatusToastTimer);
                window._scheduleStatusToastTimer = setTimeout(() => toast.classList.remove('show'), 2600);
            }
                // update task controls based on new status
                try { refreshTaskControls(data.status); } catch (e) { console.warn(e); }

                // Update any visible schedule cards and dashboard counts on this page
                try {
                    const newStatus = data.status === 'dormant' ? 'inactive' : data.status;
                    const scheduleId = document.getElementById('scheduleId')?.value;
                    // find previous status from any existing card or hidden input
                    let prevStatus = document.querySelector(`[data-schedule-id="${scheduleId}"] .cat-badge`)?.className?.split(' ').find(c => c.startsWith('status-'))?.replace('status-','') || document.getElementById('scheduleId')?.dataset?.status;
                    prevStatus = prevStatus === 'dormant' ? 'inactive' : prevStatus;

                    // update all matching cards
                    document.querySelectorAll(`[data-schedule-id="${scheduleId}"]`).forEach(card => {
                        const badge = card.querySelector('.cat-badge');
                        if (badge) {
                            // remove existing status- classes
                            badge.className = badge.className.split(' ').filter(c => !c.startsWith('status-')).join(' ');
                            badge.classList.add(`status-${newStatus}`);
                            badge.textContent = newStatus.replace('_',' ').replace(/(^|\s)\S/g, l => l.toUpperCase());
                        }
                    });

                    document.querySelectorAll('.status-select.status-pill').forEach(select => {
                        // Reapply required classes to ensure styling persists
                        const baseClasses = ['status-select','status-pill'];
                        select.className = baseClasses.concat([`status-${newStatus}`]).join(' ');
                        if (select.id === 'scheduleStatusSelect') {
                            select.value = newStatus;
                            // force repaint by toggling a data attribute
                            select.setAttribute('data-last-status', new Date().getTime());
                        }
                    });

                    const detailPill = document.querySelector('.status-pill:not(.status-select)');
                    if (detailPill) {
                        detailPill.className = detailPill.className.split(' ').filter(c => !c.startsWith('status-')).join(' ').trim();
                        detailPill.classList.add(`status-${newStatus}`);
                        detailPill.textContent = newStatus.replace('_',' ').replace(/(^|\s)\S/g, l => l.toUpperCase());
                    }

                    // update the scheduleId data-status so further interactions know the current status
                    const hid = document.getElementById('scheduleId');
                    if (hid) hid.dataset.status = newStatus;

                    // If archived, remove from saved-schedules lists and redirect detail pages to planting history
                    if (newStatus === 'archived') {
                        // remove any cards from saved schedules list
                        document.querySelectorAll(`[data-schedule-id="${scheduleId}"]`).forEach(card => card.remove());
                        // if backend provided a redirect URL (detail page), navigate there
                        if (data.redirect_url) {
                            // If we're on the detail page (status select exists), redirect to planting history
                            if (document.getElementById('scheduleStatusSelect')) {
                                window.location.href = data.redirect_url;
                                return;
                            }
                        }
                    }

                    // adjust dashboard Active plants count if present
                    const activeValueEl = document.querySelector('.summary-card.green .value');
                    if (activeValueEl) {
                        const cur = parseInt(activeValueEl.textContent || '0', 10) || 0;
                        if (prevStatus === 'active' && newStatus !== 'active') {
                            activeValueEl.textContent = Math.max(0, cur - 1);
                        } else if (prevStatus !== 'active' && newStatus === 'active') {
                            activeValueEl.textContent = (cur + 1);
                        }
                    }
                } catch (e) { console.warn('Status DOM update failed', e); }
        } else {
            showNotification(data.error || 'Unable to update schedule status.');
        }
    })
    .catch(error => {
        console.error('Error updating schedule status:', error);
        showNotification('Error updating schedule status.');
    });
}

window.openDeleteModal = openDeleteModal;
window.toggleDeleteModal = toggleDeleteModal;
window.removeSchedule = removeSchedule;

// Disable or enable task controls based on schedule status and task completion
function refreshTaskControls(scheduleStatus) {
    const disabledBySchedule = scheduleStatus !== 'active';
    document.querySelectorAll('.task-check').forEach(cb => {
        // keep existing disabled state from date-based checks if any
        const taskCompleted = cb.dataset.completed === 'true';
        cb.disabled = taskCompleted || disabledBySchedule || cb.classList.contains('date-disabled');
    });

    document.querySelectorAll('.task-image-input').forEach(input => {
        const taskItem = input.closest('.task-item');
        const isCompleted = taskItem?.dataset?.completed === 'true';
        input.disabled = isCompleted || disabledBySchedule;
    });

    document.querySelectorAll('.task-menu-toggle').forEach(button => {
        const taskItem = button.closest('.task-item');
        const isCompleted = taskItem?.dataset?.completed === 'true';
        button.disabled = isCompleted || disabledBySchedule;
    });
}

document.addEventListener('DOMContentLoaded', function () {
    initTaskContentActions();
    initDetailSearch();
    // initial refresh based on schedule status if available
    const scheduleStatus = document.getElementById('scheduleStatusSelect')?.value || document.getElementById('scheduleId')?.dataset?.status;
    if (scheduleStatus) refreshTaskControls(scheduleStatus);
});

const taskEditState = new WeakMap();

function getTaskState(taskItem) {
    if (!taskEditState.has(taskItem)) {
        taskEditState.set(taskItem, {
            originalImage: taskItem.dataset.originalImage || '',
            originalImageHref: taskItem.dataset.originalImageHref || taskItem.dataset.originalImage || '',
            selectedImage: '',
            selectedImageFile: null,
            selectedImageObjectUrl: '',
            imageEditMode: false,
            imageDirty: false,
            imageDelete: false,
            originalNote: taskItem.dataset.originalNote || '',
            editedNote: taskItem.dataset.originalNote || '',
            noteEditMode: false,
            noteDirty: false,
            noteDelete: false,
            saving: false
        });
    }

    return taskEditState.get(taskItem);
}

function initTaskContentActions() {
    document.querySelectorAll('.task-item').forEach(taskItem => {
        const fileInput = taskItem.querySelector('.task-image-input');
        const saveButton = taskItem.querySelector('.task-save-btn');
        const cancelButton = taskItem.querySelector('.task-cancel-btn');

        taskItem.querySelectorAll('.task-menu-toggle').forEach(toggle => {
            const menuWrapper = toggle.closest('.task-actions-menu');
            const menu = menuWrapper?.querySelector('.task-menu');
            if (!menuWrapper || !menu) return;

            toggle.addEventListener('click', event => {
                event.stopPropagation();
                toggleTaskMenu(menuWrapper);
            });

            toggle.addEventListener('keydown', event => {
                if (event.key === 'ArrowDown') {
                    event.preventDefault();
                    openTaskMenu(menuWrapper);
                    menu.querySelector('.task-menu-item:not(:disabled)')?.focus();
                }
            });
        });

        taskItem.querySelectorAll('[data-task-action]').forEach(action => {
            action.addEventListener('click', () => handleTaskMenuAction(taskItem, action.dataset.taskAction));
        });

        fileInput?.addEventListener('change', () => handleImageSelected(taskItem));
        saveButton?.addEventListener('click', () => saveTaskEdits(taskItem));
        cancelButton?.addEventListener('click', () => cancelTaskEdits(taskItem));
        updateTaskMenuState(taskItem);
    });

    document.addEventListener('click', closeAllTaskMenus);
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            closeAllTaskMenus();
            document.querySelectorAll('.task-item').forEach(taskItem => {
                const state = getTaskState(taskItem);
                if (state.imageDirty || state.noteDirty) cancelTaskEdits(taskItem);
            });
        }
    });
}

function toggleTaskMenu(menuWrapper) {
    const menu = menuWrapper.querySelector('.task-menu');
    const toggle = menuWrapper.querySelector('.task-menu-toggle');
    if (!menu || toggle?.disabled) return;
    menu.hidden ? openTaskMenu(menuWrapper) : closeTaskMenu(menuWrapper);
}

function openTaskMenu(menuWrapper) {
    closeAllTaskMenus(menuWrapper);
    const taskItem = menuWrapper.closest('.task-item');
    const menu = menuWrapper.querySelector('.task-menu');
    const toggle = menuWrapper.querySelector('.task-menu-toggle');
    if (!menu || !toggle) return;
    if (taskItem) updateTaskMenuState(taskItem);
    menu.classList.remove('open-left', 'open-up');
    menu.hidden = false;
    positionTaskMenu(menuWrapper);
    menuWrapper.classList.add('is-open');
    taskItem?.classList.add('is-menu-open');
    toggle.setAttribute('aria-expanded', 'true');
}

function closeTaskMenu(menuWrapper) {
    const taskItem = menuWrapper.closest('.task-item');
    const menu = menuWrapper.querySelector('.task-menu');
    const toggle = menuWrapper.querySelector('.task-menu-toggle');
    if (!menu || !toggle) return;
    menu.hidden = true;
    menu.classList.remove('open-left', 'open-up');
    menuWrapper.classList.remove('is-open');
    taskItem?.classList.remove('is-menu-open');
    toggle.setAttribute('aria-expanded', 'false');
}

function closeAllTaskMenus(exceptMenuWrapper = null) {
    document.querySelectorAll('.task-actions-menu').forEach(menuWrapper => {
        if (menuWrapper !== exceptMenuWrapper) closeTaskMenu(menuWrapper);
    });
}

function positionTaskMenu(menuWrapper) {
    const menu = menuWrapper.querySelector('.task-menu');
    const toggle = menuWrapper.querySelector('.task-menu-toggle');
    if (!menu || !toggle) return;

    const margin = 12;
    const menuRect = menu.getBoundingClientRect();
    const toggleRect = toggle.getBoundingClientRect();

    if (toggleRect.right - menuRect.width < margin) {
        menu.classList.add('open-left');
    }

    if (toggleRect.bottom + 8 + menuRect.height > window.innerHeight - margin) {
        menu.classList.add('open-up');
    }
}

function handleTaskMenuAction(taskItem, action) {
    closeAllTaskMenus();

    if (action === 'reupload-image') {
        taskItem.querySelector('.task-image-input')?.click();
    } else if (action === 'delete-image') {
        markImageForDeletion(taskItem);
    } else if (action === 'edit-note') {
        beginNoteEdit(taskItem);
    } else if (action === 'delete-note') {
        markNoteForDeletion(taskItem);
    }
}

function handleImageSelected(taskItem) {
    const input = taskItem.querySelector('.task-image-input');
    const file = input?.files?.[0];
    if (!file) return;

    if (!['image/jpeg', 'image/png'].includes(file.type)) {
        showNotification('Only JPG or PNG images are allowed.');
        input.value = '';
        return;
    }

    const state = getTaskState(taskItem);
    if (state.selectedImageObjectUrl) URL.revokeObjectURL(state.selectedImageObjectUrl);
    state.selectedImageFile = file;
    state.selectedImageObjectUrl = URL.createObjectURL(file);
    state.selectedImage = state.selectedImageObjectUrl;
    state.imageEditMode = true;
    state.imageDirty = true;
    state.imageDelete = false;

    renderTaskImage(taskItem, state.selectedImage, state.selectedImage, 'Selected image preview');
    updateInlineActions(taskItem);
}

async function markImageForDeletion(taskItem) {
    const state = getTaskState(taskItem);
    if (!taskItem.dataset.hasImage || taskItem.dataset.hasImage === 'false') return;
    const confirmed = await window.ConfirmationModal.confirm({
        title: 'Delete Image',
        message: 'Are you sure you want to remove this image?',
        description: 'This change will only be saved after clicking Save.',
        confirmButtonText: 'Delete',
        cancelButtonText: 'Cancel',
        confirmButtonVariant: 'danger'
    });
    if (!confirmed) return;

    state.selectedImageFile = null;
    state.selectedImage = '';
    state.imageEditMode = true;
    state.imageDirty = true;
    state.imageDelete = true;

    renderTaskImage(taskItem, '', '', 'Image marked for deletion.');
    updateInlineActions(taskItem);
}

function beginNoteEdit(taskItem) {
    const state = getTaskState(taskItem);
    const display = taskItem.querySelector('.task-note-display');
    const textarea = taskItem.querySelector('.task-note');
    if (!display || !textarea) return;

    state.noteEditMode = true;
    state.editedNote = state.originalNote;
    state.noteDelete = false;
    textarea.value = state.originalNote;
    textarea.hidden = false;
    display.hidden = true;
    textarea.focus();

    textarea.oninput = () => {
        state.editedNote = textarea.value;
        state.noteDirty = state.editedNote !== state.originalNote;
        updateInlineActions(taskItem);
    };

    updateInlineActions(taskItem);
}

async function markNoteForDeletion(taskItem) {
    const state = getTaskState(taskItem);
    if (!state.originalNote.trim()) return;
    const confirmed = await window.ConfirmationModal.confirm({
        title: 'Delete Note?',
        message: 'Are you sure you want to remove this note?\nThis change will only be saved after clicking Save.',
        confirmLabel: 'Delete',
        cancelLabel: 'Cancel'
    });
    if (!confirmed) return;

    const display = taskItem.querySelector('.task-note-display');
    const textarea = taskItem.querySelector('.task-note');
    state.noteEditMode = true;
    state.noteDirty = true;
    state.noteDelete = true;
    state.editedNote = '';

    if (textarea) {
        textarea.value = '';
        textarea.hidden = true;
    }
    if (display) {
        display.hidden = false;
        display.textContent = 'Note marked for deletion.';
        display.classList.add('is-empty', 'is-pending-delete');
    }

    updateInlineActions(taskItem);
}

function updateInlineActions(taskItem) {
    const state = getTaskState(taskItem);
    const actionBar = taskItem.querySelector('.task-inline-actions');
    if (!actionBar) return;
    actionBar.hidden = !(state.imageDirty || state.noteDirty || state.imageEditMode || state.noteEditMode);
    updateTaskMenuState(taskItem);
}

function updateTaskMenuState(taskItem) {
    const state = getTaskState(taskItem);
    const hasImage = taskItem.dataset.hasImage === 'true';
    const hasNote = Boolean(state.originalNote.trim());
    const editing = state.imageDirty || state.noteDirty || state.imageEditMode || state.noteEditMode || state.saving;
    const reupload = taskItem.querySelector('[data-task-action="reupload-image"]');
    const deleteImage = taskItem.querySelector('[data-task-action="delete-image"]');
    const editNote = taskItem.querySelector('[data-task-action="edit-note"]');
    const deleteNote = taskItem.querySelector('[data-task-action="delete-note"]');

    if (reupload) {
        reupload.textContent = hasImage ? 'Reupload Image' : 'Upload Image';
        reupload.hidden = false;
        reupload.disabled = editing;
    }
    if (deleteImage) {
        deleteImage.hidden = !hasImage;
        deleteImage.disabled = !hasImage || editing;
    }
    if (editNote) {
        editNote.textContent = 'Add Note';
        editNote.disabled = editing;
    }
    if (deleteNote) deleteNote.disabled = !hasNote || editing;
}

async function saveTaskEdits(taskItem) {
    const state = getTaskState(taskItem);
    if (state.saving || !(state.imageDirty || state.noteDirty || state.imageEditMode || state.noteEditMode)) return;

    const saveButton = taskItem.querySelector('.task-save-btn');
    const cancelButton = taskItem.querySelector('.task-cancel-btn');
    state.saving = true;
    window.ActionState?.lock(saveButton, 'Saving...');
    if (cancelButton) cancelButton.disabled = true;

    try {
        let savedAnyChange = false;

        if (state.imageDirty) {
            if (state.imageDelete) {
                await deleteTaskImage(taskItem);
                state.originalImage = '';
                state.originalImageHref = '';
                taskItem.dataset.hasImage = 'false';
            } else if (state.selectedImageFile) {
                const imageData = await uploadTaskImage(taskItem, state.selectedImageFile);
                state.originalImage = imageData.task_image_src || imageData.task_image_url || '';
                state.originalImageHref = imageData.task_image_url || state.originalImage;
                taskItem.dataset.hasImage = state.originalImage ? 'true' : 'false';
            }

            taskItem.dataset.originalImage = state.originalImage;
            taskItem.dataset.originalImageHref = state.originalImageHref;
            renderTaskImage(taskItem, state.originalImage, state.originalImageHref, 'No image uploaded');
            clearImageDraft(state);
            savedAnyChange = true;
        }

        if (state.noteDirty) {
            const savedNote = await saveTaskNote(taskItem, state.noteDelete ? '' : state.editedNote);
            state.originalNote = savedNote;
            taskItem.dataset.originalNote = savedNote;
            renderTaskNote(taskItem, savedNote);
            state.noteDirty = false;
            state.noteEditMode = false;
            state.noteDelete = false;
            savedAnyChange = true;
        } else if (state.noteEditMode) {
            renderTaskNote(taskItem, state.originalNote);
            state.editedNote = state.originalNote;
            state.noteEditMode = false;
            state.noteDelete = false;
        }

        showNotification(savedAnyChange ? 'Task changes saved.' : 'No changes made.');
    } catch (error) {
        console.error('Task edit save failed:', error);
        showNotification(error.message || 'Unable to save task changes.');
    } finally {
        state.saving = false;
        window.ActionState?.unlock(saveButton);
        if (saveButton) {
            saveButton.disabled = false;
            saveButton.removeAttribute('aria-disabled');
            saveButton.classList.remove('is-action-disabled');
        }
        if (cancelButton) cancelButton.disabled = false;
        updateInlineActions(taskItem);
    }
}

function cancelTaskEdits(taskItem) {
    const state = getTaskState(taskItem);
    renderTaskImage(taskItem, state.originalImage, state.originalImageHref, 'No image uploaded');
    renderTaskNote(taskItem, state.originalNote);
    clearImageDraft(state);
    state.imageEditMode = false;
    state.imageDirty = false;
    state.imageDelete = false;
    state.editedNote = state.originalNote;
    state.noteEditMode = false;
    state.noteDirty = false;
    state.noteDelete = false;

    const input = taskItem.querySelector('.task-image-input');
    if (input) input.value = '';
    updateInlineActions(taskItem);
}

async function uploadTaskImage(taskItem, file) {
    const formData = new FormData();
    formData.append('task_image', file);

    const response = await fetch(taskItem.dataset.uploadUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'X-CSRF-TOKEN': window.CSRF_TOKEN,
            'Accept': 'application/json'
        },
        body: formData
    });

    return parseTaskEditResponse(response);
}

async function deleteTaskImage(taskItem) {
    const response = await fetch(taskItem.dataset.removeImageUrl, {
        method: 'DELETE',
        credentials: 'same-origin',
        headers: {
            'X-CSRF-TOKEN': window.CSRF_TOKEN,
            'Accept': 'application/json'
        }
    });

    return parseTaskEditResponse(response);
}

async function saveTaskNote(taskItem, note) {
    const response = await fetch(taskItem.dataset.noteUrl, {
        method: 'PATCH',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': window.CSRF_TOKEN,
            'Accept': 'application/json'
        },
        body: JSON.stringify({ task_note: note })
    });

    const data = await parseTaskEditResponse(response);
    return data.task_note || '';
}

async function parseTaskEditResponse(response) {
    const data = await response.json().catch(() => ({}));
    if (!response.ok || data.success === false) {
        const error = typeof data.error === 'string' ? data.error : 'The task update could not be saved.';
        throw new Error(error);
    }

    return data;
}

function renderTaskImage(taskItem, src, href, emptyLabel) {
    const slot = taskItem.querySelector('.task-image-preview-slot');
    if (!slot) return;

    if (src) {
        slot.innerHTML = `
            <a href="${escapeAttribute(href || src)}" target="_blank" rel="noopener" class="task-image-preview task-image-thumb" aria-label="Open full task image">
                <img src="${escapeAttribute(src)}" alt="Task image" loading="lazy" decoding="async">
            </a>
        `;
    } else {
        slot.innerHTML = `
            <div class="task-image-placeholder task-image-thumb" role="img" aria-label="${escapeAttribute(emptyLabel)}">
                <span>${escapeHtml(emptyLabel)}</span>
            </div>
        `;
    }
}

function renderTaskNote(taskItem, note) {
    const display = taskItem.querySelector('.task-note-display');
    const textarea = taskItem.querySelector('.task-note');
    if (!display || !textarea) return;

    textarea.hidden = true;
    textarea.value = note;
    display.hidden = false;
    display.textContent = note.trim() ? note : 'No note added yet.';
    display.classList.toggle('is-empty', !note.trim());
    display.classList.remove('is-pending-delete');
}

function clearImageDraft(state) {
    if (state.selectedImageObjectUrl) URL.revokeObjectURL(state.selectedImageObjectUrl);
    state.selectedImage = '';
    state.selectedImageFile = null;
    state.selectedImageObjectUrl = '';
    state.imageEditMode = false;
    state.imageDirty = false;
    state.imageDelete = false;
}

function showNotification(message) {
    const toast = document.getElementById('toast');
    const toastMsg = document.getElementById('toastMsg');
    if (!toast || !toastMsg) {
        window.ConfirmationModal?.alert({ title: 'Notice', message });
        return;
    }
    toastMsg.textContent = message;
    toast.classList.add('show');
    clearTimeout(window._scheduleDetailToastTimer);
    window._scheduleDetailToastTimer = setTimeout(() => toast.classList.remove('show'), 2600);
}

function escapeHtml(value) {
    return String(value || '').replace(/[&<>"']/g, char => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    }[char]));
}

function escapeAttribute(value) {
    return escapeHtml(value).replace(/`/g, '&#096;');
}

window.submitTaskImageUpload = function(input) {
    input?.closest('form')?.submit();
};

function applyDetailSearchFilter() {
    const query = (document.getElementById('detailSearchInput')?.value || '').toLowerCase().trim();
    const tasks = Array.from(document.querySelectorAll('.task-item'));
    let visibleCount = 0;

    tasks.forEach(task => {
        const name = (task.querySelector('.task-name')?.textContent || '').toLowerCase();
        const description = (task.querySelector('.task-description')?.textContent || '').toLowerCase();
        const type = (task.querySelector('.task-type')?.textContent || '').toLowerCase();
        const matches = query === '' || name.includes(query) || description.includes(query) || type.includes(query);
        task.style.display = matches ? '' : 'none';
        if (matches) visibleCount += 1;
    });

    document.querySelectorAll('.timeline-day').forEach(day => {
        const hasVisibleTask = Array.from(day.querySelectorAll('.task-item')).some(task => task.style.display !== 'none');
        day.style.display = hasVisibleTask ? '' : 'none';
    });

    const emptyMessage = document.getElementById('detailSearchEmpty');
    if (emptyMessage) {
        emptyMessage.style.display = (query !== '' && visibleCount === 0) ? 'block' : 'none';
    }
}

function initDetailSearch() {
    const input = document.getElementById('detailSearchInput');
    if (!input) return;
    input.addEventListener('input', applyDetailSearchFilter);
}

