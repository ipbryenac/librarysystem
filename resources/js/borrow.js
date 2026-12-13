/**
 * Parchment borrow dialog.
 *
 * Any element with [data-borrow-trigger] opens the shared <x-borrow-dialog>
 * sheet, pre-filled with that book. The reader picks a 7 / 14 / 21-day loan or
 * a custom 1–90 day stay; the backend (Student\DashboardController@borrowBook)
 * validates the choice and stamps the due date.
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

    function updateDue(date) {
        const days = daysForSelection();
        if (!dueEl) return;

        if (days === null) {
            dueEl.textContent = '—';
            return;
        }

        const due = new Date((date ?? Date.now()) + days * 24 * 60 * 60 * 1000);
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

    function open(trigger) {
        lastFocused = document.activeElement;

        form.reset();
        if (bookInput) bookInput.value = trigger.dataset.bookId ?? '';
        if (titleEl) titleEl.textContent = trigger.dataset.bookTitle || 'this book';

        syncCustomField();
        dialog.hidden = false;
        document.body.style.overflow = 'hidden';

        const focusTarget = form.querySelector('input[name="loan_length"]:checked') ?? dialog.querySelector('[data-borrow-close]');
        focusTarget?.focus({ preventScroll: true });
    }

    function close() {
        dialog.hidden = true;
        document.body.style.overflow = '';

        if (lastFocused instanceof HTMLElement) {
            lastFocused.focus({ preventScroll: true });
        }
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

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !dialog.hidden) {
            close();
        }
    });

    radios.forEach((radio) => radio.addEventListener('change', syncCustomField));
    customInput?.addEventListener('input', () => updateDue());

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
