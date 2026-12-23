/**
 * 3D interactive library catalog.
 *
 * Builds a data-driven 3D scene from <script id="catalog-data" ...
 * application/json> rendered server-side (Library3DCatalogController):
 *
 *   - one bookcase column per category (up to 4 tiers x 14 books per column;
 *     large categories get additional columns)
 *   - each real book is a box whose size/hue are deterministically derived
 *     from its title, so the layout is stable between visits
 *   - available books render in full colour; borrowed books are desaturated
 *     with a small red dot above them
 *
 * Interactions:
 *   - OrbitControls (drag to orbit, scroll to zoom), auto-rotates until the
 *     first interaction
 *   - hover  -> highlight + tooltip
 *   - click  -> detail side panel
 *   - search -> filters books in the scene (client-side, on the embedded
 *               collection)
 *
 * Progressive enhancement: the server-rendered book list (#fallback-list)
 * is visible while three.js boots and is kept if WebGL is unavailable, so
 * the collection is always readable.
 */

import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';
import { webgl2Supported } from './webgl.js';
import '../borrow.js';

const canvas = document.getElementById('catalog-canvas');
const dataEl = document.getElementById('catalog-data');

let catalogData = { books: [], totalCount: 0, availableCount: 0 };
try {
    catalogData = JSON.parse(dataEl ? dataEl.textContent : '{}') || catalogData;
} catch {
    catalogData = { books: [], totalCount: 0, availableCount: 0 };
}

function showFallbackNote(message) {
    const note = document.getElementById('webgl-note');
    if (!note) return;
    note.textContent = message;
    note.classList.remove('hidden');

    // The search box, shelf arrows and swipe hint only drive the 3D scene;
    // in list-fallback mode they would be dead controls covering the list.
    ['catalog-search-wrap', 'catalog-hints', 'shelf-controls'].forEach((id) => {
        document.getElementById(id)?.classList.add('hidden');
    });
}

if (canvas) {
    if (!webgl2Supported()) {
        // three.js r163+ only creates WebGL 2 contexts, so without one the
        // readable list below stays as the catalog view.
        showFallbackNote(
            'Your browser (or its graphics driver) could not create a WebGL 2 context, ' +
            'so the 3D view is unavailable here — the list below is fully functional. ' +
            'In Firefox, check about:support for “WebGL 2.0” and make sure hardware ' +
            'acceleration is enabled under Settings → General → Performance.'
        );
    } else {
        try {
            initCatalogScene(canvas, catalogData);
        } catch (err) {
            // Scene failed to start for some other reason: keep the readable
            // fallback list and surface the real error for diagnosis.
            console.error('3D catalog failed to start:', err);
            showFallbackNote(
                `The 3D view failed to start (${err.message || err}) — the list below is fully functional.`
            );
        }
    }
}

/* ------------------------------------------------------------------ */
/* Deterministic helpers: same book -> same look, every visit          */
/* ------------------------------------------------------------------ */

function hashString(str) {
    let h = 2166136261;
    for (let i = 0; i < str.length; i++) {
        h ^= str.charCodeAt(i);
        h = Math.imul(h, 16777619);
    }
    return h >>> 0;
}

/** Small seeded PRNG for per-book size variation. */
function mulberry32(seed) {
    let a = seed >>> 0;
    return function () {
        a |= 0;
        a = (a + 0x6d2b79f5) | 0;
        let t = Math.imul(a ^ (a >>> 15), 1 | a);
        t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
        return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
}

/* ------------------------------------------------------------------ */
/* Scene setup                                                         */
/* ------------------------------------------------------------------ */

function initCatalogScene(canvas, data) {
    const books = data.books;
    const fallback = document.getElementById('fallback-list');
    const tooltip = document.getElementById('book-tooltip');
    const panel = document.getElementById('detail-panel');
    const resultCount = document.getElementById('result-count');
    const searchInput = document.getElementById('catalog-search');
    const appearance = (() => {
        try {
            return JSON.parse(localStorage.getItem('appearance') || '{}');
        } catch {
            return {};
        }
    })();
    const reducedMotion =
        window.matchMedia('(prefers-reduced-motion: reduce)').matches || appearance.motion === 'reduced';

    const scene = new THREE.Scene();
    scene.background = new THREE.Color(0x140d08);
    scene.fog = new THREE.FogExp2(0x140d08, 0.014);

    const camera = new THREE.PerspectiveCamera(50, 1, 0.1, 400);

    const renderer = new THREE.WebGLRenderer({ canvas, antialias: true });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;

    /* ---------------- Floor ---------------- */

    const floor = new THREE.Mesh(
        new THREE.CircleGeometry(45, 64),
        new THREE.MeshStandardMaterial({ color: 0x241811, roughness: 0.95 })
    );
    floor.rotation.x = -Math.PI / 2;
    floor.receiveShadow = true;
    scene.add(floor);

    const grid = new THREE.PolarGridHelper(45, 16, 8, 64, 0x4b3324, 0x33241a);
    grid.position.y = 0.001;
    // The grid's material is typed as Material | Material[]; r187 ships a single one.
    const gridMat = Array.isArray(grid.material) ? grid.material[0] : grid.material;
    gridMat.transparent = true;
    gridMat.opacity = 0.4;
    scene.add(grid);

    /* ---------------- Lighting ---------------- */

    scene.add(new THREE.HemisphereLight(0xf3e3c3, 0x1b110b, 0.7));

    const keyLight = new THREE.DirectionalLight(0xfff2dc, 2.6);
    keyLight.position.set(14, 22, 10);
    keyLight.castShadow = true;
    keyLight.shadow.mapSize.set(2048, 2048);
    keyLight.shadow.bias = -0.0005;
    scene.add(keyLight);

    const fillLight = new THREE.PointLight(0xc08a2e, 55, 60);
    fillLight.position.set(-12, 6, -8);
    scene.add(fillLight);

    /* ---------------- Book geometry ---------------- */

    const TIER_HEIGHT = 1.05;
    const MAX_BOOKS_PER_TIER = 14;
    const TIER_DEPTH = 0.9;
    const MAX_TIERS = 4;

    const bookGeo = new THREE.BoxGeometry(1, 1, 1);
    const dotGeo = new THREE.SphereGeometry(0.05, 12, 12);
    const dotMat = new THREE.MeshBasicMaterial({ color: 0xef4444 });
    const reservedDotMat = new THREE.MeshBasicMaterial({ color: 0xf59e0b });
    const woodMat = new THREE.MeshStandardMaterial({ color: 0x7c5a3a, roughness: 0.7, metalness: 0.05 });
    const woodDarkMat = new THREE.MeshStandardMaterial({ color: 0x4a3524, roughness: 0.75 });

    const bookGroups = [];    // one THREE.Group per book (box + optional dot)
    const pickableMeshes = []; // meshes used for raycast picking

    /**
     * Shelf state for a book, from the server payload counts:
     *  - 'loan'     every copy is physically checked out
     *  - 'reserved' copies remain (or would remain) but all are held by
     *               pending requests awaiting pickup — not yet on loan
     *  - 'available'/'mine' at least one copy can still be requested
     */
    function shelfState(book) {
        const copies = book.copies ?? 1;
        const activeLoans = book.activeLoans ?? 0;
        if (book.hasMyHold) return 'mine';
        if ((book.availableForReservation ?? (book.available ? 1 : 0)) > 0) return 'available';
        if (activeLoans >= copies) return 'loan';
        return 'reserved';
    }

    /** Deterministic box per book (size + colour from its title). */
    function makeBookMesh(book) {
        const rand = mulberry32(hashString(`${book.id}:${book.title}`));
        const w = 0.22 + rand() * 0.18;
        const h = 0.6 + rand() * 0.32;
        const d = 0.55 + rand() * 0.2;
        const hue = (hashString(book.title) % 360) / 360;
        const jitter = (hashString(book.title + ':shade') % 100) / 100;

        const state = shelfState(book);

        const material = new THREE.MeshStandardMaterial({
            // Only fully checked-out titles are greyed out; a reserved copy
            // is still physically on the shelf, so it keeps its colour.
            color: state !== 'loan'
                ? new THREE.Color().setHSL(hue, 0.42 + jitter * 0.28, 0.4 + jitter * 0.16)
                : new THREE.Color().setHSL(hue, 0.1, 0.32), // on loan: greyed-out
            roughness: 0.55,
            metalness: 0.05,
        });

        const box = new THREE.Mesh(bookGeo, material);
        box.scale.set(w, h, d);
        box.castShadow = true;
        box.userData.isBook = true;

        const group = new THREE.Group();
        group.add(box);
        group.userData.book = book;

        if (state === 'loan' || state === 'reserved') {
            const dot = new THREE.Mesh(dotGeo, state === 'loan' ? dotMat : reservedDotMat);
            dot.position.y = h / 2 + 0.09;
            dot.userData.isDot = true;
            dot.userData.group = group; // clicking the dot behaves like clicking the book
            group.add(dot);
            pickableMeshes.push(dot);
        }

        pickableMeshes.push(box);
        box.userData.group = group;
        return { group, halfWidth: w / 2, height: h };
    }

    /** Build one bookcase column from a slice of <= 56 books. */
    function buildColumn(categoryName, slice, columnNumber, originX) {
        const col = new THREE.Group();
        const cols = slice.length;
        const totalW = cols * 0.36 + 0.4; // approx width from book sizes
        const colW = Math.max(3.4, totalW);
        const colH = TIER_HEIGHT * MAX_TIERS + 0.35;

        // Back panel
        const back = new THREE.Mesh(new THREE.BoxGeometry(colW, colH, 0.08), woodDarkMat);
        back.position.set(0, colH / 2, -TIER_DEPTH / 2 - 0.04);
        back.castShadow = true;
        back.receiveShadow = true;
        col.add(back);

        // Side panels
        for (const side of [-1, 1]) {
            const panelMesh = new THREE.Mesh(new THREE.BoxGeometry(0.1, colH + 0.3, TIER_DEPTH + 0.05), woodMat);
            panelMesh.position.set(side * (colW / 2 + 0.05), (colH + 0.3) / 2, 0);
            panelMesh.castShadow = true;
            col.add(panelMesh);
        }

        // Planks (bottom + 3 inner + top)
        for (let t = 0; t <= MAX_TIERS; t++) {
            const plank = new THREE.Mesh(new THREE.BoxGeometry(colW, 0.08, TIER_DEPTH), woodMat);
            plank.position.set(0, t * TIER_HEIGHT, 0);
            plank.castShadow = true;
            plank.receiveShadow = true;
            col.add(plank);
        }
        const topCap = new THREE.Mesh(new THREE.BoxGeometry(colW + 0.24, 0.12, TIER_DEPTH + 0.12), woodMat);
        topCap.position.set(0, colH + 0.06, 0);
        topCap.castShadow = true;
        col.add(topCap);

        // Category label (canvas sprite, always faces the camera)
        const label = makeLabelSprite(categoryName + (columnNumber > 1 ? ` · ${columnNumber}` : ''));
        label.position.set(0, colH + 1.0, 0);
        col.add(label);

        // Place books tier by tier, left to right, wrapping upward
        let tier = 0;
        let cursor = -colW / 2 + 0.25;
        for (const book of slice) {
            const { group, halfWidth, height } = makeBookMesh(book);

            if (cursor + halfWidth * 2 > colW / 2 - 0.15 && tier < MAX_TIERS - 1) {
                tier++;
                cursor = -colW / 2 + 0.25;
            }

            group.position.set(
                cursor + halfWidth,
                tier * TIER_HEIGHT + 0.04 + height / 2,
                (Math.random() - 0.5) * 0.06
            );
            group.rotation.y = (Math.random() - 0.5) * 0.06;

            cursor += halfWidth * 2 + 0.02;
            col.add(group);
            bookGroups.push(group);
        }

        col.position.set(originX, 0, 0);
        return col;
    }

    /** Canvas-texture sprite with a rounded, bordered label. */
    function makeLabelSprite(text) {
        const pad = 28;
        const font = '600 44px "Inter", "Instrument Sans", system-ui, sans-serif';

        const measure = document.createElement('canvas').getContext('2d');
        measure.font = font;
        const textW = Math.ceil(measure.measureText(text).width);
        const w = Math.min(1024, Math.max(256, textW + pad * 2));
        const h = 96;

        const canvas2d = document.createElement('canvas');
        canvas2d.width = w;
        canvas2d.height = h;
        const ctx = canvas2d.getContext('2d');

        ctx.font = font;
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';

        // Rounded background + border (warm walnut plaque, brass edge)
        const r = 22;
        ctx.beginPath();
        ctx.moveTo(r, 2);
        ctx.arcTo(w - 2, 2, w - 2, h - 2, r);
        ctx.arcTo(w - 2, h - 2, 2, h - 2, r);
        ctx.arcTo(2, h - 2, 2, 2, r);
        ctx.arcTo(2, 2, w - 2, 2, r);
        ctx.closePath();
        ctx.fillStyle = 'rgba(40, 26, 18, 0.94)';
        ctx.fill();
        ctx.strokeStyle = 'rgba(201, 151, 63, 0.65)';
        ctx.lineWidth = 3;
        ctx.stroke();

        ctx.fillStyle = '#f9f2e3';
        ctx.fillText(text, w / 2, h / 2 + 2, w - pad * 2);

        const texture = new THREE.CanvasTexture(canvas2d);
        texture.anisotropy = 4;
        const sprite = new THREE.Sprite(new THREE.SpriteMaterial({ map: texture, transparent: true }));
        sprite.scale.set(0.95 * (w / h), 0.95, 1);
        return sprite;
    }

    /* ---------------- Layout: columns by category ---------------- */

    const world = new THREE.Group();
    scene.add(world);

    const byCategory = new Map();
    for (const book of books) {
        if (!byCategory.has(book.category)) byCategory.set(book.category, []);
        byCategory.get(book.category).push(book);
    }

    // Pre-compute column widths to center the whole row
    const perColumnCap = MAX_BOOKS_PER_TIER * MAX_TIERS;
    const categoryBlocks = [...byCategory.entries()].map(([category, list]) => {
        const columns = Math.ceil(list.length / perColumnCap);
        const colWidths = Array.from({ length: columns }, (_, ci) => {
            const sliceLen = Math.min(perColumnCap, list.length - ci * perColumnCap);
            return Math.max(3.4, sliceLen * 0.36 + 0.4);
        });
        return { category, list, columns, colWidths };
    });

    const GAP = 1.4;
    const totalWidth = categoryBlocks.reduce(
        (sum, block) => sum + block.colWidths.reduce((a, b) => a + b, 0) + (block.columns - 1) * GAP + GAP,
        0
    );

    let x = -totalWidth / 2;
    for (const block of categoryBlocks) {
        for (let ci = 0; ci < block.columns; ci++) {
            const slice = block.list.slice(ci * perColumnCap, (ci + 1) * perColumnCap);
            const col = buildColumn(block.category, slice, ci + 1, x + block.colWidths[ci] / 2);
            world.add(col);
            x += block.colWidths[ci] + GAP;
        }
    }

    // Shadow frustum + camera framing around the whole row
    const half = totalWidth / 2 + 4;
    keyLight.shadow.camera.left = -half;
    keyLight.shadow.camera.right = half;
    keyLight.shadow.camera.top = half * 0.5 + 10;
    keyLight.shadow.camera.bottom = -half * 0.5;
    keyLight.shadow.camera.far = 120;
    keyLight.shadow.camera.updateProjectionMatrix();

    /**
     * Distance that keeps the full shelf row inside the horizontal field of
     * view for the current aspect ratio (portrait screens pull further back).
     */
    const sceneWidth = totalWidth;
    function fitDistance() {
        const aspect = Math.max(0.35, window.innerWidth / Math.max(1, window.innerHeight));
        const hFov = 2 * Math.atan(Math.tan(THREE.MathUtils.degToRad(camera.fov) / 2) * aspect);
        return Math.max(16, (sceneWidth / 2) / Math.tan(hFov / 2) * 1.12);
    }

    let framedDistance = fitDistance();
    camera.position.set(0, framedDistance * 0.34, framedDistance);

    /* ---------------- Controls ---------------- */

    const controls = new OrbitControls(camera, canvas);
    controls.target.set(0, 2.2, 0);
    controls.enableDamping = true;
    controls.dampingFactor = 0.08;
    controls.minDistance = 4;
    controls.maxDistance = Math.max(40, framedDistance * 1.6);
    controls.maxPolarAngle = Math.PI / 2 - 0.04;
    controls.autoRotate = !reducedMotion;
    controls.autoRotateSpeed = 0.4;

    // Phones/tablets: one finger slides along the shelf row (instead of
    // orbiting), which is the natural way to browse a long wall of shelves.
    const touchFirst = window.matchMedia('(pointer: coarse)').matches;
    if (touchFirst) {
        controls.touches.ONE = THREE.TOUCH.PAN;
        controls.touches.TWO = THREE.TOUCH.DOLLY_ROTATE;
        controls.enablePan = true;
        controls.panSpeed = 1.25;
        controls.autoRotate = false;
    }

    const panLimit = Math.max(4, totalWidth / 2);
    const panStep = Math.max(3, sceneWidth * 0.28);

    /** Slide the camera sideways along the shelves, clamped to the row. */
    function panShelves(direction) {
        const nextX = THREE.MathUtils.clamp(
            controls.target.x + direction * panStep,
            -panLimit,
            panLimit
        );
        const dx = nextX - controls.target.x;
        controls.target.x = nextX;
        camera.position.x += dx;
    }

    document.getElementById('shelf-prev')?.addEventListener('click', () => panShelves(-1));
    document.getElementById('shelf-next')?.addEventListener('click', () => panShelves(1));

    let userFramed = false;
    controls.addEventListener('start', () => {
        controls.autoRotate = false;
        userFramed = true;
    });

    /* ---------------- Picking, tooltip, detail panel ---------------- */

    const raycaster = new THREE.Raycaster();
    const pointer = new THREE.Vector2();
    let hoveredGroup = null;
    let pointerDownAt = null;
    let selectedBook = null;
    let detailReturnFocus = null;

    function setPointerFromEvent(event) {
        pointer.x = (event.clientX / window.innerWidth) * 2 - 1;
        pointer.y = -(event.clientY / window.innerHeight) * 2 + 1;
    }

    function setHovered(group, event) {
        if (hoveredGroup === group) return;

        if (hoveredGroup) clearHighlight(hoveredGroup);
        hoveredGroup = group;

        if (hoveredGroup) {
            highlight(hoveredGroup);
            showTooltip(hoveredGroup.userData.book, event);
            canvas.style.cursor = 'pointer';
        } else {
            hideTooltip();
            canvas.style.cursor = '';
        }
    }

    function highlight(group) {
        group.traverse((o) => {
            if (o.isMesh && o.material && o.material.emissive && !o.userData.isDot) {
                o.material.emissive.setHex(0xa56f22);
            }
        });
    }

    function clearHighlight(group) {
        group.traverse((o) => {
            if (o.isMesh && o.material && o.material.emissive && !o.userData.isDot) {
                o.material.emissive.setHex(0x000000);
            }
        });
    }

    function showTooltip(book, event) {
        if (!tooltip) return;
        tooltip.innerHTML = '';
        const title = document.createElement('div');
        title.className = 'font-semibold text-parchment-100';
        title.textContent = book.title;
        const sub = document.createElement('div');
        sub.className = 'text-xs text-parchment-200/60';
        const copies = book.copies ?? 1;
        const availableForRequest = book.availableForReservation ?? (book.available ? 1 : 0);
        const state = shelfState(book);
        let statusText;
        if (state === 'mine') {
            statusText = 'your request is pending';
        } else if (state === 'loan') {
            statusText = 'all copies on loan';
        } else if (state === 'reserved') {
            const holds = book.pendingHolds ?? 1;
            statusText = `${holds} ${holds === 1 ? 'copy' : 'copies'} reserved — awaiting pickup`;
        } else {
            statusText = `${availableForRequest} of ${copies} on shelf`;
        }
        sub.textContent = `${book.author} · ${statusText}`;
        tooltip.append(title, sub);
        tooltip.classList.remove('hidden');
        tooltip.style.left = `${Math.min(event.clientX + 16, window.innerWidth - 260)}px`;
        tooltip.style.top = `${Math.min(event.clientY + 16, window.innerHeight - 90)}px`;
    }

    function hideTooltip() {
        if (tooltip) tooltip.classList.add('hidden');
    }

    function openPanel(book) {
        if (!panel) return;
        detailReturnFocus = document.activeElement instanceof HTMLElement
            ? document.activeElement
            : canvas;
        selectedBook = book;
        set('detail-title', book.title);
        set('detail-author', book.author);
        set('detail-isbn', book.isbn ? `ISBN: ${book.isbn}` : 'No ISBN');
        set('detail-category', book.category);

        const state = shelfState(book);

        const badge = document.getElementById('detail-badge');
        if (badge) {
            if (state === 'mine') {
                badge.textContent = 'Your request pending';
                badge.className = 'px-2.5 py-1 rounded-full text-xs font-semibold bg-brass-500/20 text-brass-400 border border-brass-500/30';
            } else if (state === 'available') {
                badge.textContent = 'Available';
                badge.className = 'px-2.5 py-1 rounded-full text-xs font-semibold bg-moss-500/20 text-moss-400 border border-moss-500/30';
            } else if (state === 'reserved') {
                badge.textContent = 'Reserved';
                badge.className = 'px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-500/20 text-amber-400 border border-amber-500/30';
            } else {
                badge.textContent = 'On loan';
                badge.className = 'px-2.5 py-1 rounded-full text-xs font-semibold bg-burgundy-500/20 text-burgundy-400 border border-burgundy-500/30';
            }
        }

        const copies = book.copies ?? 1;
        const activeLoans = book.activeLoans ?? 0;
        const pendingHolds = book.pendingHolds ?? 0;
        const availableForReservation = book.availableForReservation ?? (book.available ? 1 : 0);
        set('detail-copies', `${availableForReservation} of ${copies} available`);

        const note = document.getElementById('detail-note');
        if (note) {
            const copyWord = (n) => (n === 1 ? 'copy' : 'copies');
            if (state === 'mine') {
                note.textContent = `You have a pending request for this book. Check your claim slip.`;
            } else if (state === 'available') {
                note.textContent = `This title has ${availableForReservation} of ${copies} ${copyWord(copies)} ready to request today.`;
            } else if (state === 'reserved') {
                note.textContent = activeLoans > 0
                    ? `${activeLoans} of ${copies} ${copyWord(copies)} on loan and ${pendingHolds} reserved awaiting pickup.`
                    : `${pendingHolds} ${copyWord(pendingHolds)} reserved and awaiting pickup at the desk — not yet checked out.`;
            } else {
                note.textContent = pendingHolds > 0
                    ? `All ${copies} ${copyWord(copies)} are out: ${activeLoans} on loan and ${pendingHolds} reserved awaiting pickup.`
                    : `All ${copies} ${copies === 1 ? 'copy is' : 'copies are'} currently checked out.`;
            }
        }

        // Students get a self-service borrow action on the panel; it only
        // appears for books that are actually on the shelf and not already held by them.
        const borrowBtn = document.getElementById('detail-borrow');
        if (borrowBtn) {
            borrowBtn.dataset.bookId = book.id;
            borrowBtn.dataset.bookTitle = book.title;
            borrowBtn.classList.toggle('hidden', !book.available || book.hasMyHold);
        }

        const slipBtn = document.getElementById('detail-slip');
        if (slipBtn) {
            const showSlip = book.hasMyHold && book.myReservationId;
            slipBtn.classList.toggle('hidden', !showSlip);
            if (showSlip) {
                slipBtn.href = `/student/reservation/${book.myReservationId}/slip`;
            }
        }

        // Online reading is independent of the physical copies on the shelf.
        const readLink = document.getElementById('detail-read');
        if (readLink) {
            readLink.classList.toggle('hidden', !book.readUrl);
            if (book.readUrl) readLink.href = book.readUrl;
        }

        panel.classList.remove('translate-x-full');
        window.requestAnimationFrame(() => {
            document.getElementById('detail-close')?.focus({ preventScroll: true });
        });
    }

    function closePanel() {
        if (!panel) return;
        selectedBook = null;
        panel.classList.add('translate-x-full');

        if (detailReturnFocus instanceof HTMLElement && detailReturnFocus.isConnected) {
            detailReturnFocus.focus({ preventScroll: true });
        } else if (canvas instanceof HTMLElement) {
            canvas.focus({ preventScroll: true });
        }
        detailReturnFocus = null;
    }

    function set(id, text) {
        const el = document.getElementById(id);
        if (el) el.textContent = text;
    }

    canvas.addEventListener('pointermove', (e) => {
        setPointerFromEvent(e);
        raycaster.setFromCamera(pointer, camera);
        const hits = raycaster.intersectObjects(pickableMeshes, false);
        const hit = hits.find((h) => (h.object.userData.group || h.object).visible !== false);
        const group = hit ? hit.object.userData.group || hit.object : null;
        setHovered(group, e);
    });

    canvas.addEventListener('pointerdown', (e) => {
        pointerDownAt = { x: e.clientX, y: e.clientY };
    });

    canvas.addEventListener('pointerup', (e) => {
        if (!pointerDownAt) return;
        const moved = Math.hypot(e.clientX - pointerDownAt.x, e.clientY - pointerDownAt.y);
        pointerDownAt = null;
        if (moved > 6) return; // was an orbit drag, not a click

        setPointerFromEvent(e);
        raycaster.setFromCamera(pointer, camera);
        const hits = raycaster.intersectObjects(pickableMeshes, false);
        const hit = hits.find((h) => (h.object.userData.group || h.object).visible !== false);
        const group = hit ? (hit.object.userData.group || hit.object) : null;
        if (group && group.userData.book) openPanel(group.userData.book);
    });

    const closeBtn = document.getElementById('detail-close');
    if (closeBtn) closeBtn.addEventListener('click', closePanel);

    const indexPanel = document.getElementById('catalog-index');
    const indexToggle = document.getElementById('catalog-index-toggle');
    const indexClose = document.getElementById('catalog-index-close');
    const indexSearch = document.getElementById('catalog-index-search');
    let indexReturnFocus = null;

    function openIndex() {
        if (!indexPanel) return;
        indexReturnFocus = document.activeElement instanceof HTMLElement
            ? document.activeElement
            : indexToggle;
        indexPanel.classList.remove('hidden');
        indexToggle?.setAttribute('aria-expanded', 'true');
        window.requestAnimationFrame(() => {
            indexSearch?.focus({ preventScroll: true });
        });
    }

    function closeIndex() {
        if (!indexPanel) return;
        indexPanel.classList.add('hidden');
        indexToggle?.setAttribute('aria-expanded', 'false');
        if (indexReturnFocus instanceof HTMLElement && indexReturnFocus.isConnected) {
            indexReturnFocus.focus({ preventScroll: true });
        }
        indexReturnFocus = null;
    }

    indexToggle?.addEventListener('click', openIndex);
    indexClose?.addEventListener('click', closeIndex);
    indexSearch?.addEventListener('input', () => {
        const query = indexSearch.value.trim().toLowerCase();
        document.querySelectorAll('[data-index-row]').forEach((row) => {
            row.hidden = query !== '' && !row.dataset.indexText.includes(query);
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && indexPanel && !indexPanel.classList.contains('hidden')) {
            event.preventDefault();
            closeIndex();
        } else if (event.key === 'Escape' && !panel?.classList.contains('translate-x-full')) {
            event.preventDefault();
            closePanel();
        }
    });

    /* ---------------- Search / filter ---------------- */

    function applyFilter() {
        const q = (searchInput instanceof HTMLInputElement ? searchInput.value : '').trim().toLowerCase();
        let visible = 0;

        for (const group of bookGroups) {
            const b = group.userData.book;
            const match =
                q === '' ||
                b.title.toLowerCase().includes(q) ||
                b.author.toLowerCase().includes(q) ||
                (b.isbn || '').toLowerCase().includes(q) ||
                b.category.toLowerCase().includes(q);
            group.visible = match;
            if (match) visible++;
        }

        if (resultCount) {
            resultCount.textContent = q
                ? `Showing ${visible} of ${bookGroups.length} books`
                : `${data.totalCount} books · ${data.availableCount} available`;
        }

        // Keep ?q= in step with what the reader has typed so the "flip to
        // cards/list" link carries the same search across views.
        try {
            const url = new URL(window.location.href);
            if (q) {
                url.searchParams.set('q', searchInput.value.trim());
            } else {
                url.searchParams.delete('q');
            }
            window.history.replaceState(null, '', url);

            const flipLink = document.getElementById('flip-view');
            if (flipLink && flipLink.dataset.flipTarget) {
                const target = new URL(flipLink.dataset.flipTarget);
                if (q) target.searchParams.set('search', searchInput.value.trim());
                flipLink.href = target.toString();
            }
        } catch {
            /* history unavailable — the flip link simply uses the last load */
        }

        if (selectedBook && !bookGroups.find((g) => g.userData.book.id === selectedBook.id)?.visible) {
            closePanel();
        }
    }

    if (searchInput) {
        let timer;
        searchInput.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(applyFilter, 150);
        });
    }
    applyFilter();

    /* ---------------- Sizing + render loop ---------------- */

    function setSize() {
        renderer.setSize(window.innerWidth, window.innerHeight, false);
        camera.aspect = window.innerWidth / window.innerHeight;
        if (!userFramed) {
            framedDistance = fitDistance();

            // A portrait phone can only show a sliver of the shelf row, so
            // frame a few bookcases up close and let the reader swipe the
            // rest (rather than shrinking the whole wall into a thin strip).
            if (window.innerWidth < 640 && window.innerHeight > window.innerWidth) {
                framedDistance *= 0.56;
            }

            camera.position.set(0, framedDistance * 0.34, framedDistance);
            controls.target.set(0, 2.2, 0);
        }
        camera.updateProjectionMatrix();
    }
    window.addEventListener('resize', setSize);
    setSize();

    renderer.setAnimationLoop(() => {
        controls.update();

        // Keep touch-panning inside the shelf row.
        const clampedX = THREE.MathUtils.clamp(controls.target.x, -panLimit, panLimit);
        if (clampedX !== controls.target.x) {
            camera.position.x += clampedX - controls.target.x;
            controls.target.x = clampedX;
        }

        if (touchFirst) {
            const clampedY = THREE.MathUtils.clamp(controls.target.y, 1.2, 4);
            if (clampedY !== controls.target.y) {
                camera.position.y += clampedY - controls.target.y;
                controls.target.y = clampedY;
            }
        }

        renderer.render(scene, camera);
    });

    // Scene is live: the WebGL view takes over from the fallback list.
    if (fallback) {
        fallback.classList.add('opacity-0', 'pointer-events-none');
        setTimeout(() => fallback.classList.add('hidden'), 600);
    }
}