import '../css/reader.css';

/**
 * Reading room behaviour.
 *
 * The chapter text is plain UTF-8. Each chapter is laid out into CSS
 * columns that overflow to the right; changing page only translates the
 * text flow, so no DOM is rebuilt while reading. A chapter is fetched the
 * first time it is visited and then kept in memory (and in the browser
 * cache), with the next chapter prefetched while the reader is idle.
 */

const cfg = JSON.parse(document.getElementById('reader-data').textContent);

const flow = document.getElementById('reader-flow');
const viewport = document.getElementById('reader-viewport');
const book = document.getElementById('reader-book');
const progress = document.getElementById('reader-progress');
const prevButton = document.getElementById('reader-prev');
const nextButton = document.getElementById('reader-next');
const chapterSelect = document.getElementById('reader-chapter');
const smallerButton = document.getElementById('reader-smaller');
const largerButton = document.getElementById('reader-larger');
const candle = document.getElementById('candle');
const candleHint = document.getElementById('candle-hint');
const loading = document.getElementById('reader-loading');
const errorPanel = document.getElementById('reader-error');
const errorMessage = document.getElementById('reader-error-message');
const retryButton = document.getElementById('reader-retry');
const backLink = document.querySelector('.reader-back');

const POSITION_KEY = `reader:position:${cfg.bookId}`;
const LIGHT_KEY = 'reader:light';
const FONT_KEY = 'reader:font';
const HINT_KEY = 'reader:candle-hint';

const FONT_SIZES = [16, 17, 18, 19, 20, 21, 23];
const LIGHTS = ['dim', 'warm', 'bright'];

let manifest = null;
let chapterIndex = 0;
let spread = 0;
let spreads = 1;
let columns = 1;
let step = 0;
let visiblePages = 1;
let busy = false;
let turnTimer = null;
let resizeTimer = null;

const chapterCache = new Map();

const clamp = (value, min, max) => Math.min(max, Math.max(min, value));

const prefersReducedMotion = () =>
    window.matchMedia('(prefers-reduced-motion: reduce)').matches ||
    document.documentElement.dataset.motion === 'reduced';

const nextFrame = () =>
    new Promise((resolve) => requestAnimationFrame(() => requestAnimationFrame(resolve)));

/* --------------------------------------------------------------- start-up */

function init() {
    restorePreferences();
    bindEvents();
    openBook().catch(showError);
}

function restorePreferences() {
    const light = localStorage.getItem(LIGHT_KEY);
    applyLight(LIGHTS.includes(light) ? light : 'warm');

    const size = Number(localStorage.getItem(FONT_KEY));
    applyFont(FONT_SIZES.includes(size) ? size : 19, false);

    if (localStorage.getItem(HINT_KEY) === '1') {
        candleHint.classList.add('is-hidden');
    } else {
        window.setTimeout(() => candleHint.classList.add('is-hidden'), 9000);
    }
}

async function openBook() {
    setLoading(true);
    if (errorPanel.open) {
        errorPanel.close();
    }

    let response;
    try {
        response = await fetch(cfg.manifestUrl, { headers: { Accept: 'application/json' }, cache: 'no-store' });
    } catch {
        throw new Error('The book could not be downloaded from the library. Check your connection and try again.');
    }

    if (!response.ok) {
        throw new Error(`The book manifest could not be loaded (${response.status}).`);
    }

    manifest = await response.json();
    if (!Array.isArray(manifest.chapters) || manifest.chapters.length === 0) {
        throw new Error('This book has no chapters yet.');
    }

    buildChapterList();

    const saved = readPosition();
    await openChapter(saved.chapter, saved.spread, { initial: true });

    hideLoadingNow();
    viewport.focus({ preventScroll: true });
}

function buildChapterList() {
    chapterSelect.replaceChildren();

    manifest.chapters.forEach((chapter, index) => {
        const option = document.createElement('option');
        option.value = String(index);
        option.textContent = chapter.title || `Chapter ${index + 1}`;
        chapterSelect.append(option);
    });
}

function readPosition() {
    try {
        const saved = JSON.parse(localStorage.getItem(POSITION_KEY) || 'null');

        return {
            chapter: clamp(Number(saved?.chapter) || 0, 0, manifest.chapters.length - 1),
            spread: Math.max(0, Number(saved?.spread) || 0),
        };
    } catch {
        return { chapter: 0, spread: 0 };
    }
}

function savePosition() {
    try {
        localStorage.setItem(POSITION_KEY, JSON.stringify({ chapter: chapterIndex, spread }));
    } catch {
        /* storage unavailable — reading still works */
    }
}

/* --------------------------------------------------------------- chapters */

async function getChapter(index) {
    if (chapterCache.has(index)) {
        return chapterCache.get(index);
    }

    const chapter = manifest.chapters[index];
    if (!chapter) {
        throw new Error('That chapter does not exist.');
    }

    const url = new URL(chapter.file, cfg.manifestUrl).toString();
    let response;

    try {
        response = await fetch(url, { headers: { Accept: 'text/plain' }, cache: 'no-store' });
    } catch {
        throw new Error(`Chapter ${index + 1} could not be downloaded. Check your connection and try again.`);
    }

    if (!response.ok) {
        throw new Error(`Chapter ${index + 1} could not be loaded (${response.status}).`);
    }

    const text = await response.text();
    chapterCache.set(index, text);

    return text;
}

async function openChapter(index, targetSpread = 0, { initial = false } = {}) {
    chapterIndex = clamp(index, 0, manifest.chapters.length - 1);

    const text = await getChapter(chapterIndex);
    renderChapter(text, manifest.chapters[chapterIndex]);

    await measure();
    spread = targetSpread === Infinity ? spreads - 1 : clamp(targetSpread, 0, spreads - 1);

    paintSpread(false);
    updateChrome();
    savePosition();
    prefetch(chapterIndex + 1);

    if (!initial) {
        viewport.focus({ preventScroll: true });
    }
}

function appendInlineText(parent, text) {
    // Gutenberg plain text marks italics with underscores.
    for (const part of text.split(/(_[^_\n]+_)/g)) {
        if (!part) continue;

        if (part.length > 2 && part.startsWith('_') && part.endsWith('_')) {
            const em = document.createElement('em');
            em.textContent = part.slice(1, -1);
            parent.append(em);
        } else {
            parent.append(document.createTextNode(part));
        }
    }
}

function isLabel(text) {
    // Short all-capitals lines ("ARGUMENT.", "ON THE UPPER DECK") read as
    // headings, not prose — centre them instead of justifying a stub line.
    const letters = text.replace(/[^A-Za-z]/g, '');

    return letters.length > 0 && letters === letters.toUpperCase() && text.length < 120;
}

function renderChapter(text, chapter) {
    flow.style.transition = 'none';
    flow.style.transform = 'translate3d(0, 0, 0)';
    flow.replaceChildren();

    const header = document.createElement('header');
    header.className = 'chapter-opening';

    const kicker = document.createElement('p');
    kicker.className = 'chapter-kicker';
    kicker.textContent = cfg.format === 'verse' && manifest.chapters.length === 1
        ? 'A Poem'
        : `Chapter ${chapterIndex + 1} of ${manifest.chapters.length}`;

    const title = document.createElement('h1');
    title.textContent = chapter.title || `Chapter ${chapterIndex + 1}`;

    const rule = document.createElement('div');
    rule.className = 'chapter-rule';

    header.append(kicker, title, rule);
    flow.append(header);

    const body = document.createElement('div');
    body.className = cfg.format === 'verse' ? 'reader-text reader-text--verse' : 'reader-text';

    const blocks = text.replace(/\r/g, '').split(/\n{2,}/);

    for (const block of blocks) {
        const trimmed = block.trim();
        if (!trimmed) {
            continue;
        }

        const paragraph = document.createElement('p');
        appendInlineText(
            paragraph,
            cfg.format === 'verse' ? trimmed : trimmed.replace(/\s*\n\s*/g, ' ')
        );

        if (cfg.format !== 'verse' && isLabel(paragraph.textContent)) {
            paragraph.classList.add('is-label');
        }

        body.append(paragraph);
    }

    const opening = body.querySelector('p');
    if (opening && (opening.textContent.length < 120 || !/\p{L}/u.test(opening.textContent.trimStart().charAt(0)))) {
        body.classList.add('reader-text--plain');
    }

    flow.append(body);

    const end = document.createElement('span');
    end.className = 'reader-end';
    end.setAttribute('aria-hidden', 'true');
    flow.append(end);
}

function prefetch(index) {
    if (index >= manifest.chapters.length || chapterCache.has(index)) {
        return;
    }

    const run = () => getChapter(index).catch(() => {});
    const idle = window.requestIdleCallback || ((callback) => window.setTimeout(callback, 700));
    idle(run);
}

/* -------------------------------------------------------------- pagination */

async function measure() {
    await document.fonts.ready;
    await nextFrame();

    const styles = window.getComputedStyle(flow);
    const pad = parseFloat(styles.paddingLeft) || 0;
    const gap = parseFloat(styles.columnGap) || 0;
    visiblePages = parseInt(styles.columnCount, 10) || 1;

    const contentWidth = (flow.clientWidth - pad * 2 - gap * (visiblePages - 1)) / visiblePages;
    const end = flow.querySelector('.reader-end');

    if (!end || contentWidth <= 0) {
        columns = 1;
        spreads = 1;
        step = flow.clientWidth;
        return;
    }

    const flowLeft = flow.getBoundingClientRect().left;
    const endLeft = end.getBoundingClientRect().left - flowLeft;
    const columnIndex = Math.max(0, Math.round((endLeft - pad) / (contentWidth + gap)));

    columns = columnIndex + 1;
    spreads = Math.max(1, Math.ceil(columns / visiblePages));
    step = visiblePages * (contentWidth + gap);
}

function paintSpread(animate) {
    if (animate && !prefersReducedMotion()) {
        book.classList.add('is-turning');
        window.clearTimeout(turnTimer);
        turnTimer = window.setTimeout(() => book.classList.remove('is-turning'), 360);
    }

    flow.style.transition = animate ? '' : 'none';
    flow.style.transform = `translate3d(${-spread * step}px, 0, 0)`;

    if (!animate) {
        requestAnimationFrame(() => {
            flow.style.transition = '';
        });
    }
}

function updateChrome() {
    const total = manifest.chapters.length;
    const page = spread * visiblePages + 1;
    const pageTotal = Math.max(1, columns);
    const sheet = visiblePages > 1 && page < pageTotal ? `${page}–${page + 1}` : String(page);

    progress.textContent = `Chapter ${chapterIndex + 1}/${total} · Page ${sheet}/${pageTotal}`;
    chapterSelect.value = String(chapterIndex);

    prevButton.disabled = chapterIndex === 0 && spread === 0;
    nextButton.disabled = chapterIndex === total - 1 && spread === spreads - 1;

    updateFolios();
}

function updateFolios() {
    const left = document.querySelector('[data-folio="left"]');
    const right = document.querySelector('[data-folio="right"]');

    if (visiblePages > 1) {
        left.textContent = String(spread * 2 + 1);
        const second = spread * 2 + 2;
        right.textContent = second <= columns ? String(second) : '';
    } else {
        left.textContent = '';
        right.textContent = String(spread + 1);
    }
}

async function turnPage(delta) {
    if (!manifest || busy) {
        return;
    }

    if (errorPanel.open) {
        errorPanel.close();
    }

    const target = spread + delta;

    if (target >= 0 && target < spreads) {
        spread = target;
        paintSpread(true);
        updateChrome();
        savePosition();
        return;
    }

    if (delta > 0 && chapterIndex < manifest.chapters.length - 1) {
        busy = true;
        const nextIndex = chapterIndex + 1;
        try {
            await openChapter(nextIndex, 0);
        } catch (error) {
            await openChapter(chapterIndex, spread).catch(() => {});
            showError(error);
        } finally {
            busy = false;
        }
        return;
    }

    if (delta < 0 && chapterIndex > 0) {
        busy = true;
        const previousIndex = chapterIndex - 1;
        try {
            await openChapter(previousIndex, Infinity);
        } catch (error) {
            await openChapter(chapterIndex, spread).catch(() => {});
            showError(error);
        } finally {
            busy = false;
        }
    }
}

async function repaginate() {
    if (!manifest) {
        return;
    }

    const ratio = spreads > 1 ? spread / (spreads - 1) : 0;
    await measure();
    spread = clamp(Math.round(ratio * (spreads - 1)), 0, spreads - 1);
    paintSpread(false);
    updateChrome();
    savePosition();
}

/* --------------------------------------------------------------- controls */

function applyLight(level) {
    document.documentElement.dataset.light = level;
    candle.setAttribute('aria-label', `Candlelight: ${level}. Tap to change.`);

    try {
        localStorage.setItem(LIGHT_KEY, level);
    } catch {
        /* ignore */
    }
}

function cycleLight() {
    const current = document.documentElement.dataset.light || 'warm';
    const next = LIGHTS[(LIGHTS.indexOf(current) + 1) % LIGHTS.length];
    applyLight(next);
    hideHint();
}

function hideHint() {
    candleHint.classList.add('is-hidden');
    try {
        localStorage.setItem(HINT_KEY, '1');
    } catch {
        /* ignore */
    }
}

function applyFont(size, persist = true) {
    const value = clamp(size, FONT_SIZES[0], FONT_SIZES[FONT_SIZES.length - 1]);
    // The variable lives on body (.reading-room), so set it there to win
    // over the stylesheet default.
    document.body.style.setProperty('--reader-font-size', `${value}px`);

    smallerButton.disabled = value <= FONT_SIZES[0];
    largerButton.disabled = value >= FONT_SIZES[FONT_SIZES.length - 1];

    if (persist) {
        try {
            localStorage.setItem(FONT_KEY, String(value));
        } catch {
            /* ignore */
        }
    }
}

function stepFont(direction) {
    const current = Number.parseFloat(
        getComputedStyle(document.body).getPropertyValue('--reader-font-size')
    ) || 19;
    const index = FONT_SIZES.reduce(
        (best, size, i) => (Math.abs(size - current) < Math.abs(FONT_SIZES[best] - current) ? i : best),
        0
    );
    const next = clamp(index + direction, 0, FONT_SIZES.length - 1);

    if (FONT_SIZES[next] !== current) {
        applyFont(FONT_SIZES[next]);
        repaginate().catch(showError);
    }
}

function bindEvents() {
    prevButton.addEventListener('click', () => turnPage(-1));
    nextButton.addEventListener('click', () => turnPage(1));

    chapterSelect.addEventListener('change', () => {
        if (busy) {
            return;
        }

        busy = true;
        openChapter(Number(chapterSelect.value), 0)
            .catch(showError)
            .finally(() => {
                busy = false;
            });
    });

    smallerButton.addEventListener('click', () => stepFont(-1));
    largerButton.addEventListener('click', () => stepFont(1));
    candle.addEventListener('click', cycleLight);
    retryButton.addEventListener('click', () => {
        if (errorPanel.open) {
            errorPanel.close();
        }
        chapterCache.clear();
        openBook().catch(showError);
    });

    window.addEventListener('keydown', (event) => {
        if (event.metaKey || event.ctrlKey || event.altKey) {
            return;
        }

        if (event.target.closest('select, input, textarea, button, a')) {
            return;
        }

        if (event.key === 'ArrowRight' || event.key === 'PageDown') {
            event.preventDefault();
            turnPage(1);
        } else if (event.key === 'ArrowLeft' || event.key === 'PageUp') {
            event.preventDefault();
            turnPage(-1);
        } else if (event.key === 'Escape') {
            backLink.click();
        }
    });

    let startX = 0;
    let startY = 0;
    let tracking = false;

    viewport.addEventListener('pointerdown', (event) => {
        if (event.pointerType === 'mouse' && event.button !== 0) {
            return;
        }

        startX = event.clientX;
        startY = event.clientY;
        tracking = true;
    });

    viewport.addEventListener('pointercancel', () => {
        tracking = false;
    });

    viewport.addEventListener('pointerup', (event) => {
        if (!tracking) {
            return;
        }

        tracking = false;
        const dx = event.clientX - startX;
        const dy = event.clientY - startY;

        if (Math.abs(dx) > 52 && Math.abs(dx) > Math.abs(dy) * 1.35) {
            turnPage(dx < 0 ? 1 : -1);
            return;
        }

        if (Math.abs(dx) < 9 && Math.abs(dy) < 9) {
            const rect = viewport.getBoundingClientRect();
            const x = (event.clientX - rect.left) / rect.width;

            if (x < 0.14) {
                turnPage(-1);
            } else if (x > 0.86) {
                turnPage(1);
            }
        }
    });

    window.addEventListener('resize', () => {
        window.clearTimeout(resizeTimer);
        resizeTimer = window.setTimeout(() => repaginate().catch(showError), 180);
    });
}

/* ---------------------------------------------------------------- overlays */

let loadingTimer = null;

function setLoading(visible) {
    window.clearTimeout(loadingTimer);

    if (visible) {
        loading.classList.remove('is-hiding');
        if (!loading.open) {
            loading.showModal();
        }
        return;
    }

    loading.classList.add('is-hiding');
    loadingTimer = window.setTimeout(() => {
        if (loading.open) {
            loading.close();
        }
        loading.classList.remove('is-hiding');
    }, 320);
}

function hideLoadingNow() {
    window.clearTimeout(loadingTimer);
    if (loading.open) {
        loading.close();
    }
    loading.classList.remove('is-hiding');
}

function showError(error) {
    hideLoadingNow();
    errorMessage.textContent = error?.message || 'This book could not be opened just now.';
    if (!errorPanel.open) {
        errorPanel.showModal();
    }
}

init();
