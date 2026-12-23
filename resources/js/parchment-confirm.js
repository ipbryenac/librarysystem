/**
 * Parchment confirmation dialog.
 *
 * Forms carrying [data-confirm] (message) and optional [data-confirm-ok]
 * (button label) are intercepted here instead of using the browser's native
 * confirm() box. The pending form is only submitted once the reader presses
 * the confirm button in the parchment dialog.
 *
 * Loaded with app.js on both the admin and student layouts, which render
 * <x-parchment-confirm /> once near the end of <body>.
 */

function initParchmentConfirm() {
    const dialog = document.getElementById('parchment-confirm');
    if (!dialog) return;

    const messageEl = dialog.querySelector('[data-confirm-message]');
    const okBtn = dialog.querySelector('[data-confirm-ok]');
    const cancelBtn = dialog.querySelector('[data-confirm-cancel]');

    let pendingForm = null;
    let pendingButton = null;
    let lastFocused = null;

    function open(target, message, okLabel) {
        pendingForm = target instanceof HTMLFormElement ? target : null;
        pendingButton = target instanceof HTMLButtonElement ? target : null;
        lastFocused = document.activeElement;

        if (messageEl) {
            messageEl.textContent = message || 'Are you sure?';
        }
        if (okBtn) {
            okBtn.textContent = okLabel || 'Confirm';
        }

        if (!dialog.open) {
            dialog.showModal();
        }
        (cancelBtn ?? okBtn)?.focus({ preventScroll: true });
    }

    function close() {
        if (dialog.open) {
            dialog.close();
        }
        pendingForm = null;
        pendingButton = null;
        lastFocused = null;
    }

    // ...intercept submits from any parchment-confirmable form...
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (!form.hasAttribute('data-confirm')) return;
        if (form.dataset.confirmed === 'true') return; // already confirmed below

        event.preventDefault();
        open(form, form.dataset.confirm, form.dataset.confirmOk);
    }, true);

    // ...and clicks on individual confirm buttons inside a shared form
    // (e.g. Reject vs Approve on the registration review page).
    document.addEventListener('click', (event) => {
        const button = event.target.closest?.('[data-confirm]');
        if (!(button instanceof HTMLButtonElement)) return;
        if (button.dataset.confirmed === 'true') return; // already confirmed below

        event.preventDefault();
        open(button, button.dataset.confirm, button.dataset.confirmOk);
    }, true);

    okBtn?.addEventListener('click', () => {
        const form = pendingForm;
        const button = pendingButton;

        if (button) {
            button.dataset.confirmed = 'true';
            close();
            button.click();
            return;
        }

        if (!form) {
            close();
            return;
        }

        form.dataset.confirmed = 'true';
        close();
        form.requestSubmit ? form.requestSubmit() : form.submit();
    });

    dialog.addEventListener('click', (event) => {
        if (event.target === dialog || event.target.closest('[data-confirm-close], [data-confirm-cancel]')) {
            close();
        }
    });

    if (!('closedBy' in HTMLDialogElement.prototype)) {
        let pressedOutside = false;
        dialog.addEventListener('pointerdown', (event) => {
            const rect = dialog.getBoundingClientRect();
            pressedOutside = event.clientX < rect.left || event.clientX > rect.right
                || event.clientY < rect.top || event.clientY > rect.bottom;
        });
        dialog.addEventListener('pointerup', (event) => {
            const rect = dialog.getBoundingClientRect();
            const releasedOutside = event.clientX < rect.left || event.clientX > rect.right
                || event.clientY < rect.top || event.clientY > rect.bottom;
            if (pressedOutside && releasedOutside) close();
        });
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initParchmentConfirm, { once: true });
} else {
    initParchmentConfirm();
}
