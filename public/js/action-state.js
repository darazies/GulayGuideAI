/* Reusable action gating for authenticated/non-authentication pages. */
(function () {
    'use strict';
    const snapshots = new WeakMap();
    const managedButtons = new WeakSet();
    let refreshing = false;

    const passwordIsStrong = value => value.length >= 8 && /[a-z]/.test(value) &&
        /[A-Z]/.test(value) && /\d/.test(value) && /[^A-Za-z0-9]/.test(value);

    function controls(form) {
        return Array.from(form.elements || []).filter(el => el.name && el.type !== 'hidden' &&
            !['submit', 'button', 'reset'].includes(el.type));
    }

    function serialize(form) {
        return controls(form).map(el => {
            if (el.type === 'checkbox' || el.type === 'radio') return `${el.name}:${el.checked ? el.value : ''}`;
            if (el.type === 'file') return `${el.name}:${el.files?.[0]?.name || ''}`;
            return `${el.name}:${String(el.value || '').trim()}`;
        }).join('|');
    }

    function nativeRequirementsMet(form) {
        const fields = controls(form);
        const requiredValid = fields.filter(el => el.required).every(el => {
            if (el.disabled) return true;
            if (el.type === 'radio') return !!form.querySelector(`input[type="radio"][name="${CSS.escape(el.name)}"]:checked`);
            if (el.type === 'checkbox') return el.checked;
            if (el.type === 'file') return !!el.files?.length;
            return String(el.value || '').trim() !== '' && el.checkValidity();
        });
        return requiredValid && fields.filter(el => !el.disabled && String(el.value || '').trim() !== '')
            .every(el => el.checkValidity());
    }

    function formReadiness(form) {
        if (!nativeRequirementsMet(form)) return { ready: false, reason: 'Complete all required fields correctly.' };
        if (form.id === 'securityForm') {
            const password = form.querySelector('#new_password')?.value || '';
            const confirmation = form.querySelector('#new_password_confirmation')?.value || '';
            if (!passwordIsStrong(password)) return { ready: false, reason: 'Enter a password that meets every requirement.' };
            if (password !== confirmation) return { ready: false, reason: 'The password confirmation must match.' };
        }
        if (form.id === 'profileForm' && snapshots.get(form) === serialize(form)) {
            return { ready: false, reason: 'Make a valid change before saving.' };
        }
        const requiredFile = form.querySelector('input[type="file"][required], input[type="file"][data-required-file]');
        if (requiredFile && !requiredFile.files?.length) return { ready: false, reason: 'Select a valid file first.' };
        return { ready: true, reason: '' };
    }

    function setButton(button, enabled, reason) {
        if (!button || button.dataset.actionStateIgnore === 'true') return;
        if (button.dataset.serverDisabled === 'true') enabled = false;
        if (button.getAttribute('aria-busy') === 'true' || button.classList.contains('is-loading')) enabled = false;
        button.disabled = !enabled;
        button.setAttribute('aria-disabled', String(!enabled));
        button.classList.toggle('is-action-disabled', !enabled);
        if (!enabled && reason) {
            button.dataset.disabledReason = reason;
            button.title = reason;
        } else if (button.dataset.actionManagedTitle === 'true') {
            delete button.dataset.disabledReason;
            button.removeAttribute('title');
        }
        button.dataset.actionManagedTitle = 'true';
        managedButtons.add(button);
    }

    function updateForm(form) {
        if (!form || form.dataset.actionStateIgnore === 'true') return;
        const submitters = form.querySelectorAll('button[type="submit"], input[type="submit"]');
        if (!submitters.length) return;
        const state = formReadiness(form);
        submitters.forEach(button => setButton(button, state.ready && form.dataset.submitting !== 'true', state.reason || 'Please wait.'));
    }

    function modalIsOpen(modal) {
        return !!modal && !modal.hidden && !modal.classList.contains('hidden') && modal.style.display !== 'none';
    }

    function updateSpecialActions() {
        document.querySelectorAll('[id^="confirm"]').forEach(button => {
            if (['confirmDeleteBtn', 'confirmBulkDeleteBtn', 'confirmPlantDateBtn'].includes(button.id)) return;
            const modal = button.closest('.modal-overlay, .modal');
            if (modal) setButton(button, modalIsOpen(modal), 'Open and review this confirmation first.');
        });

        const accountConfirm = document.querySelector('#deleteModal #confirmDeleteBtn');
        if (accountConfirm) {
            const modal = accountConfirm.closest('.modal-overlay');
            const password = modal?.querySelector('#confirmPassword');
            const checkbox = modal?.querySelector('#confirmCheckbox');
            const confirmed = password ? !!password.value.trim() : checkbox ? checkbox.checked : true;
            setButton(accountConfirm, modalIsOpen(modal) && confirmed,
                password ? 'Enter your password to confirm.' : 'Confirm that you understand this action.');
        }
        const dateButton = document.getElementById('confirmPlantDateBtn') ||
            document.querySelector('#plantDatePickerModal button[onclick*="confirmPlantDate"]');
        const dateInput = document.getElementById('plantedDateInput');
        if (dateButton && dateInput) setButton(dateButton, !!dateInput.value && dateInput.checkValidity(), 'Select a valid planting date first.');

        const selected = document.querySelectorAll('.plant-select-checkbox:checked').length;
        const bulkButton = document.getElementById('bulkDeleteBtn');
        const bulkConfirm = document.getElementById('confirmBulkDeleteBtn');
        if (bulkButton) setButton(bulkButton, selected > 0, 'Select at least one plant first.');
        if (bulkConfirm) setButton(bulkConfirm, selected > 0, 'No plants are selected.');
    }

    function surveyStepReady(step) {
        const requirements = { 1: ['exp_years', 'goal_main'], 2: ['setup', 'sunlight', 'watering'], 3: ['plants'], 4: ['challenges'] };
        return (requirements[step] || []).every(name => document.querySelector(`input[name="${name}"]:checked`));
    }

    function updateSurveyActions() {
        document.querySelectorAll('.survey-step').forEach((panel, index) => {
            const next = panel.querySelector('.btn-next');
            if (next) setButton(next, surveyStepReady(index + 1), 'Complete the required selections for this step.');
        });
    }

    function refresh(root = document) {
        if (refreshing) return;
        refreshing = true;
        root.querySelectorAll?.('form').forEach(form => {
            if (!snapshots.has(form)) snapshots.set(form, serialize(form));
            form.querySelectorAll('button:disabled, input[type="submit"]:disabled').forEach(button => {
                if (!managedButtons.has(button)) button.dataset.serverDisabled = 'true';
            });
            updateForm(form);
        });
        updateSpecialActions();
        updateSurveyActions();
        refreshing = false;
    }

    function lock(button, label) {
        if (!button) return;
        if (!button.dataset.originalLabel) button.dataset.originalLabel = button.textContent.trim();
        if (label) button.textContent = label;
        button.classList.add('is-loading');
        button.setAttribute('aria-busy', 'true');
        setButton(button, false, 'This action is processing.');
    }

    function unlock(button) {
        if (!button) return;
        if (button.dataset.originalLabel) button.textContent = button.dataset.originalLabel;
        button.classList.remove('is-loading');
        button.removeAttribute('aria-busy');
        delete button.dataset.originalLabel;
        refresh(button.closest('form') || document);
    }

    function init() {
        refresh();
        ['input', 'change'].forEach(type => document.addEventListener(type, event => {
            updateForm(event.target.closest?.('form'));
            updateSpecialActions();
            updateSurveyActions();
        }));
        document.addEventListener('submit', event => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement) || form.dataset.actionStateIgnore === 'true') return;
            const state = formReadiness(form);
            if (!state.ready || form.dataset.submitting === 'true') {
                event.preventDefault();
                event.stopImmediatePropagation();
                return;
            }
            queueMicrotask(() => {
                if (event.defaultPrevented) return;
                form.dataset.submitting = 'true';
                form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(button => lock(button, 'Processing…'));
            });
        });
        const observer = new MutationObserver(() => requestAnimationFrame(() => refresh()));
        observer.observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['class', 'style'] });
    }

    window.ActionState = { refresh, lock, unlock, setButton };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
}());
