/**
 * ISBN scanning for the Add/Edit Book forms.
 *
 * Three ways in, all optional:
 *  - type the ISBN by hand,
 *  - a USB/Bluetooth barcode scanner that types like a keyboard (press Enter
 *    in the field and the lookup runs), or
 *  - the device camera, where the browser exposes BarcodeDetector.
 *
 * The actual metadata lookup happens server-side (book.lookup) so the page
 * never has to deal with CORS and the registration group is resolved in PHP.
 */
const form = document.querySelector('[data-book-form]');
const field = document.querySelector('[data-isbn-field]');

if (form && field) {
    const input = field.querySelector('[data-isbn-input]');
    const lookupButton = field.querySelector('[data-isbn-lookup]');
    const cameraButton = field.querySelector('[data-isbn-camera]');
    const statusEl = field.querySelector('[data-isbn-status]');
    const lookupUrl = field.dataset.lookupUrl;

    const setStatus = (message, tone = 'muted') => {
        statusEl.textContent = message;
        statusEl.className = `isbn-note mt-2 isbn-note-${tone}`;
        statusEl.classList.remove('hidden');
    };

    const registrationText = (registration) => {
        if (!registration) {
            return '';
        }

        return ` Registered in ${registration.country} — ${registration.agency} (group ${registration.prefix}-${registration.group}).`;
    };

    const fillFields = (book) => {
        const map = {
            name: book.title,
            author: book.author,
            publisher: book.publisher,
            published_year: book.published_year,
            pages: book.pages,
            language: book.language,
            cover_url: book.cover_url,
        };

        let filled = 0;

        Object.entries(map).forEach(([name, value]) => {
            if (value === null || value === undefined || value === '') {
                return;
            }

            const target = form.elements.namedItem(name);

            if (!target || target.value.trim() !== '') {
                return;
            }

            target.value = value;
            filled += 1;
        });

        return filled;
    };

    const lookup = async () => {
        const isbn = input.value.trim();

        if (isbn === '') {
            setStatus('Enter or scan an ISBN first.', 'warn');
            input.focus();

            return;
        }

        const original = lookupButton.innerHTML;
        lookupButton.disabled = true;
        lookupButton.textContent = 'Looking up…';
        setStatus('Looking up the ISBN…', 'muted');

        try {
            const url = new URL(lookupUrl, window.location.origin);
            url.searchParams.set('isbn', isbn);

            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                throw new Error(`Lookup failed (${response.status})`);
            }

            const data = await response.json();

            if (data.isbn && data.isbn !== isbn) {
                input.value = data.isbn;
            }

            if (data.exists) {
                setStatus(data.message, 'warn');

                return;
            }

            if (!data.valid) {
                setStatus(`${data.message}${registrationText(data.registration)}`, 'error');

                return;
            }

            if (!data.found) {
                setStatus(`${data.message}${registrationText(data.registration)}`, 'warn');

                return;
            }

            const filled = fillFields(data.book);

            setStatus(
                filled > 0
                    ? `Filled ${filled} field${filled === 1 ? '' : 's'}.${registrationText(data.registration)} Check them before saving.`
                    : `Details found, but the form was already filled.${registrationText(data.registration)}`,
                'ok',
            );
        } catch (error) {
            setStatus(`Could not reach the lookup service — enter the details manually. (${error.message})`, 'error');
        } finally {
            lookupButton.disabled = false;
            lookupButton.innerHTML = original;
        }
    };

    lookupButton.addEventListener('click', lookup);

    // A handheld scanner sends the digits followed by Enter: look it up
    // instead of submitting the book form.
    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            lookup();
        }
    });

    input.addEventListener('blur', () => {
        input.value = input.value.trim();
    });

    (() => {
        if (!('BarcodeDetector' in window)) {
            return;
        }

        if (!window.isSecureContext) {
            return;
        }

        const overlay = document.getElementById('isbn-scanner');
        const video = overlay?.querySelector('[data-scan-video]');
        const scanStatus = overlay?.querySelector('[data-scan-status]');
        const closeButtons = overlay?.querySelectorAll('[data-scan-close]') ?? [];

        if (!overlay || !video) {
            return;
        }

        cameraButton.classList.remove('hidden');

    let stream = null;
    let timer = null;
    let detector = null;

    const scanNote = (message, tone = 'muted') => {
        scanStatus.textContent = message;
        scanStatus.className = `isbn-note mt-3 isbn-note-${tone}`;
        scanStatus.classList.remove('hidden');
    };

    const stopScanner = () => {
        if (timer !== null) {
            window.clearInterval(timer);
            timer = null;
        }

        if (stream !== null) {
            stream.getTracks().forEach((track) => track.stop());
            stream = null;
        }

        video.srcObject = null;
        overlay.hidden = true;
    };

    const startScanner = async () => {
        overlay.hidden = false;
        scanStatus.classList.add('hidden');

        try {
            stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: { ideal: 'environment' } },
                audio: false,
            });
        } catch {
            scanNote('The camera could not be opened. Allow camera access, or type the ISBN instead.', 'error');

            return;
        }

        video.srcObject = stream;
        await video.play().catch(() => {});

        let formats = ['ean_13'];

        try {
            const supported = await window.BarcodeDetector.getSupportedFormats();
            formats = formats.filter((format) => supported.includes(format));

            if (formats.length === 0) {
                formats = ['ean_13'];
            }
        } catch {
            // Older implementations do not expose getSupportedFormats.
        }

        detector = new window.BarcodeDetector({ formats });

        timer = window.setInterval(async () => {
            if (video.readyState < 2 || detector === null) {
                return;
            }

            try {
                const codes = await detector.detect(video);

                if (codes.length === 0) {
                    return;
                }

                input.value = codes[0].rawValue.replace(/[^0-9Xx]/g, '').toUpperCase();
                stopScanner();
                lookup();
            } catch {
                // A dropped frame is harmless; keep scanning.
            }
        }, 250);
    };

    cameraButton.addEventListener('click', startScanner);
    closeButtons.forEach((button) => button.addEventListener('click', stopScanner));
    overlay.addEventListener('click', (event) => {
        if (event.target === overlay) {
            stopScanner();
        }
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !overlay.hidden) {
            stopScanner();
        }
    });
    window.addEventListener('pagehide', stopScanner);
})();
}
