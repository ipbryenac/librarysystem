/**
 * Parchment reservation dialog.
 *
 * Any element with [data-borrow-trigger] opens the shared <x-borrow-dialog>
 * sheet, pre-filled with that book. The reader picks a 7 / 14 / 21-day loan or
 * a custom 1–90 day stay, plus a pickup date/time; the backend
 * (Student\DashboardController@requestBorrow) validates the choice and
 * creates a pending reservation.
 *
 * Used by the student portal and the 3D catalog detail panel, so it lives in
 * a standalone module imported from both app.js and the catalog entry.
 */

function initBorrowDialog() {
    const dialog = document.getElementById('borrow-dialog');
    if (!dialog) return;

    const form = dialog.querySelector('[data-borrow-form]');
    if (!form) return;

    const titleEl = dialog.querySelector('[data-borrow-book-title]');
    const bookInput = form.querySelector('input[name="book_id"]');
    const customWrap = dialog.querySelector('[data-borrow-custom]');
    const customInput = form.querySelector('input[name="custom_days"]');
    const dueEl = dialog.querySelector('[data-borrow-due]');
    const pickupDateInput = form.querySelector('input[name="pickup_at"]');
    const pickupTimeInput = form.querySelector('input[name="pickup_time"]');
    const radios = [...form.querySelectorAll('input[name="loan_length"]')];

    let lastFocused = null;

    function selectedLength() {
        const checked = form.querySelector('input[name="loan_length"]:checked');
        return checked ? checked.value : '14';
    }

    function daysForSelection() {
        const value = selectedLength();
        if (value !== 'custom') {
            const n = parseInt(value, 10);
            return Number.isFinite(n) ? n : 14;
        }

        const n = parseInt(customInput?.value ?? '', 10);
        return Number.isFinite(n) && n >= 1 && n <= 90 ? n : null;
    }

    // The due-date preview is anchored on the planned pickup date
    // (pickup + loan length). The binding due date is only stamped at
    // desk checkout — actual checkout date + loan length — so this is
    // labelled as an estimate in the dialog.
    function pickupBaseDate() {
        const value = pickupDateInput?.value ?? '';
        const parsed = value ? new Date(`${value}T12:00:00`) : null;
        return parsed && !Number.isNaN(parsed.getTime()) ? parsed : new Date();
    }

    function updateDue() {
        const days = daysForSelection();
        if (!dueEl) return;

        if (days === null) {
            dueEl.textContent = '—';
            return;
        }

        const due = new Date(pickupBaseDate().getTime() + days * 24 * 60 * 60 * 1000);
        dueEl.textContent = due.toLocaleDateString(undefined, {
            weekday: 'short',
            month: 'short',
            day: 'numeric',
            year: 'numeric',
        });
    }

    function syncCustomField() {
        const isCustom = selectedLength() === 'custom';

        if (customWrap) {
            customWrap.classList.toggle('hidden', !isCustom);
            customWrap.classList.toggle('flex', isCustom);
        }

        if (customInput) {
            customInput.disabled = !isCustom;
            if (!isCustom) customInput.value = '';
        }

        updateDue();
    }

    function setDefaultPickupDate() {
        if (pickupDateInput && !pickupDateInput.value) {
            const today = new Date();
            const yyyy = today.getFullYear();
            const mm = String(today.getMonth() + 1).padStart(2, '0');
            const dd = String(today.getDate()).padStart(2, '0');
            pickupDateInput.value = `${yyyy}-${mm}-${dd}`;
        }
    }

    function open(trigger) {
        lastFocused = document.activeElement;

        form.reset();
        if (bookInput) bookInput.value = trigger.dataset.bookId ?? '';
        if (titleEl) titleEl.textContent = trigger.dataset.bookTitle || 'this book';

        setDefaultPickupDate();
        syncCustomField();
        if (!dialog.open) {
            dialog.showModal();
        }

        const focusTarget = dialog.querySelector('[data-borrow-close]');
        focusTarget?.focus({ preventScroll: true });
    }

    function close() {
        if (dialog.open) {
            dialog.close();
        }
        lastFocused = null;
    }

    // Triggers are delegated so dynamically updated panels (3D catalog) work.
    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-borrow-trigger]');
        if (!trigger || trigger.disabled || trigger.hidden) return;

        event.preventDefault();
        open(trigger);
    });

    dialog.addEventListener('click', (event) => {
        if (event.target === dialog || event.target.closest('[data-borrow-close]')) {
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

    radios.forEach((radio) => radio.addEventListener('change', syncCustomField));
    customInput?.addEventListener('input', () => updateDue());
    pickupDateInput?.addEventListener('input', () => updateDue());
    pickupDateInput?.addEventListener('change', () => updateDue());

    // Keep focus inside the sheet while it is open.
    dialog.addEventListener('keydown', (event) => {
        if (event.key !== 'Tab') return;

        const focusable = [...dialog.querySelectorAll(
            'button, [href], input:not([disabled]), select, textarea, [tabindex]:not([tabindex="-1"])'
        )].filter((el) => el.offsetParent !== null);

        if (focusable.length === 0) return;

        const first = focusable[0];
        const last = focusable[focusable.length - 1];

        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    });

    form.addEventListener('submit', (event) => {
        if (daysForSelection() !== null) return;

        event.preventDefault();
        customInput?.focus();
        customInput?.reportValidity();
    });

    // Start in the default 14-day state so the preview reads correctly.
    syncCustomField();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initBorrowDialog, { once: true });
} else {
    initBorrowDialog();
}