(function () {
    'use strict';

    let activeResolve = null;
    let lastFocusedElement = null;

    function ensureModal() {
        let backdrop = document.getElementById('confirmationModalBackdrop');
        if (backdrop) return backdrop;

        backdrop = document.createElement('div');
        backdrop.id = 'confirmationModalBackdrop';
        backdrop.className = 'modal-overlay confirmation-modal-backdrop hidden';
        backdrop.innerHTML = `
            <div class="modal-content confirmation-modal-content" role="dialog" aria-modal="true" aria-labelledby="confirmationModalTitle" aria-describedby="confirmationModalMessage" tabindex="-1">
                <div class="modal-header">
                    <h2 id="confirmationModalTitle"></h2>
                    <button class="modal-close" type="button" data-modal-action="close" aria-label="Close confirmation dialog">×</button>
                </div>
                <div class="modal-body">
                    <p class="modal-message-heading" id="confirmationModalMessage"></p>
                    <p class="modal-message-text" id="confirmationModalDescription"></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" data-modal-action="cancel">Cancel</button>
                    <button type="button" class="btn-danger" data-modal-action="confirm">Delete</button>
                </div>
            </div>
        `;
        document.body.appendChild(backdrop);

        backdrop.addEventListener('click', event => {
            if (event.target === backdrop) closeModal(false);
        });

        backdrop.querySelector('[data-modal-action="cancel"]').addEventListener('click', () => closeModal(false));
        backdrop.querySelector('[data-modal-action="confirm"]').addEventListener('click', () => closeModal(true));
        backdrop.querySelector('[data-modal-action="close"]').addEventListener('click', () => closeModal(false));

        document.addEventListener('keydown', event => {
            if (!backdrop.classList.contains('is-open')) return;
            if (event.key === 'Escape') {
                event.preventDefault();
                closeModal(false);
            } else if (event.key === 'Tab') {
                trapFocus(event, backdrop);
            }
        });

        return backdrop;
    }

    function trapFocus(event, backdrop) {
        const focusable = Array.from(backdrop.querySelectorAll('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])'))
            .filter(element => !element.disabled && element.offsetParent !== null);
        if (!focusable.length) return;

        const first = focusable[0];
        const last = focusable[focusable.length - 1];

        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    }

    function openModal(options) {
        const backdrop = ensureModal();
        const title = backdrop.querySelector('#confirmationModalTitle');
        const message = backdrop.querySelector('#confirmationModalMessage');
        const description = backdrop.querySelector('#confirmationModalDescription');
        const cancel = backdrop.querySelector('[data-modal-action="cancel"]');
        const confirm = backdrop.querySelector('[data-modal-action="confirm"]');

        title.textContent = options.title || 'Confirm Action';
        message.textContent = options.message || '';
        description.textContent = options.description || '';
        description.hidden = !options.description;
        cancel.textContent = options.cancelLabel || 'Cancel';
        confirm.textContent = options.confirmButtonText || options.confirmLabel || 'Delete';
        cancel.textContent = options.cancelButtonText || options.cancelLabel || 'Cancel';
        confirm.style.display = options.alertOnly ? 'none' : '';
        confirm.className = options.confirmButtonVariant === 'primary' ? 'btn-primary' : 'btn-danger';

        lastFocusedElement = document.activeElement;
        document.body.classList.add('confirmation-modal-open');
        backdrop.hidden = false;
        backdrop.classList.remove('hidden');

        requestAnimationFrame(() => {
            backdrop.classList.add('is-open');
            (options.alertOnly ? cancel : confirm).focus();
        });

        return new Promise(resolve => {
            activeResolve = resolve;
        });
    }

    function closeModal(result) {
        const backdrop = document.getElementById('confirmationModalBackdrop');
        if (!backdrop || !backdrop.classList.contains('is-open')) return;

        backdrop.classList.remove('is-open');
        document.body.classList.remove('confirmation-modal-open');

        window.setTimeout(() => {
            backdrop.hidden = true;
            backdrop.classList.add('hidden');
            if (lastFocusedElement && typeof lastFocusedElement.focus === 'function') {
                lastFocusedElement.focus();
            }
            if (result && typeof backdrop._onConfirm === 'function') backdrop._onConfirm();
            if (!result && typeof backdrop._onCancel === 'function') backdrop._onCancel();
            if (activeResolve) activeResolve(result);
            activeResolve = null;
            backdrop._onConfirm = null;
            backdrop._onCancel = null;
        }, 180);
    }

    window.ConfirmationModal = {
        confirm(options = {}) {
            if (options.isOpen === false) return Promise.resolve(false);
            const backdrop = ensureModal();
            backdrop._onConfirm = options.onConfirm || null;
            backdrop._onCancel = options.onCancel || null;
            return openModal(options);
        },
        alert(options = {}) {
            return openModal({
                title: options.title || 'Notice',
                message: options.message || '',
                description: options.description || '',
                cancelButtonText: options.confirmButtonText || options.confirmLabel || options.cancelLabel || 'OK',
                alertOnly: true
            });
        }
    };

    window.appAlert = function appAlert(message, title = 'Notice') {
        return window.ConfirmationModal.alert({ title, message: String(message || '') });
    };

    document.addEventListener('submit', async event => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.dataset.confirmModal) return;
        if (form.dataset.confirmed === 'true') {
            delete form.dataset.confirmed;
            return;
        }

        event.preventDefault();
        const confirmed = await window.ConfirmationModal.confirm({
            title: form.dataset.confirmTitle || 'Delete Item?',
            message: form.dataset.confirmMessage || 'Are you sure you want to delete this item?',
            confirmLabel: form.dataset.confirmLabel || 'Delete',
            cancelLabel: form.dataset.cancelLabel || 'Cancel'
        });

        if (confirmed) {
            form.dataset.confirmed = 'true';
            form.requestSubmit();
        }
    });
}());
