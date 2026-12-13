/**
 * 3D hero background for the public landing page.
 *
 * A decorative, atmospheric scene (floating bookshelves + drifting particles)
 * whose SCALE is data-driven from the real collection:
 *
 *   - shelf count        -> number of categories
 *   - books per shelf    -> total active books
 *
 * The numbers come from <script id="hero-stats" type="application/json">,
 * rendered server-side by HomeController. The scene degrades gracefully:
 *   - no WebGL          -> the canvas is removed, static background remains
 *   - reduced motion    -> a single static frame, no animation loop
 */

import * as THREE from 'three';
import { webgl2Supported } from './webgl.js';

const canvas = document.getElementById('three-hero');
const statsEl = document.getElementById('hero-stats');

if (canvas && statsEl && webgl2Supported()) {
    try {
        const stats = JSON.parse(statsEl.textContent || '{}');
        initHeroScene(canvas, {
            totalBooks: Number(stats.totalBooks) || 0,
            categories: Number(stats.categories) || 0,
        });
    } catch (err) {
        // Scene failed: the static gradient background remains the hero.
        console.error('3D hero failed to start:', err);
        canvas.remove();
    }
}

/** Deterministic PRNG so the same collection stats always build the same hero. */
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

function initHeroScene(canvas, stats) {
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Seed from the stats: the layout is stable per collection, and changes
    // when the collection changes.
    const rand = mulberry32((stats.totalBooks * 31 + stats.categories * 7) % 2 ** 31);

    const scene = new THREE.Scene();
    scene.fog = new THREE.FogExp2(0x1b110b, 0.05);

    const camera = new THREE.PerspectiveCamera(45, 1, 0.1, 100);
    camera.position.set(0, 1.2, 9);

    const renderer = new THREE.WebGLRenderer({ canvas, alpha: true, antialias: true });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));

    // ------------------------------------------------------------------
    // Lighting: cool ambient fill + warm key light + indigo mood light
    // ------------------------------------------------------------------
    scene.add(new THREE.HemisphereLight(0xf3e3c3, 0x281a12, 0.9));

    const key = new THREE.DirectionalLight(0xfff4e0, 2.2);
    key.position.set(5, 7, 4);
    scene.add(key);

    const glow = new THREE.PointLight(0xc08a2e, 30, 30);
    glow.position.set(-4, 3, -2);
    scene.add(glow);

    // ------------------------------------------------------------------
    // Floating shelves, populated with procedural books scaled to the
    // real collection (clamped so a huge library does not fill the sky)
    // ------------------------------------------------------------------
    const shelves = new THREE.Group();
    scene.add(shelves);

    const shelfCount = THREE.MathUtils.clamp(stats.categories || 3, 2, 4);
    const booksPerShelf = THREE.MathUtils.clamp(
        Math.round((stats.totalBooks || 30) / shelfCount)
    , 6, 26);

    const plankGeo = new THREE.BoxGeometry(7, 0.14, 1.5);
    const plankMat = new THREE.MeshStandardMaterial({
        color: 0x6b4a2f,
        roughness: 0.75,
        metalness: 0.05,
    });
    const bookGeo = new THREE.BoxGeometry(1, 1, 1);

    // Warm "old library" spine palette.
    const baseHues = [10, 28, 38, 95, 150];

    for (let i = 0; i < shelfCount; i++) {
        const shelf = new THREE.Group();

        const plank = new THREE.Mesh(plankGeo, plankMat);
        shelf.add(plank);

        let x = -3.15;
        for (let b = 0; b < booksPerShelf; b++) {
            const w = 0.12 + rand() * 0.14;   // spine width
            const h = 0.95 + rand() * 0.55;   // height
            const d = 1.0 + rand() * 0.4;     // depth

            if (x + w > 3.15) break;

            const hue = (baseHues[Math.floor(rand() * baseHues.length)] + rand() * 24 - 12 + 360) % 360;
            const book = new THREE.Mesh(
                bookGeo,
                new THREE.MeshStandardMaterial({
                    color: new THREE.Color().setHSL(hue / 360, 0.38 + rand() * 0.2, 0.3 + rand() * 0.18),
                    roughness: 0.6,
                    metalness: 0.05,
                })
            );
            book.scale.set(w, h, d);
            book.position.set(x + w / 2, 0.07 + h / 2, (rand() - 0.5) * 0.16);
            book.rotation.z = (rand() - 0.5) * 0.05;
            book.rotation.y = (rand() - 0.5) * 0.1;
            shelf.add(book);

            x += w + 0.015;
        }

        // Fan the shelves into a floating staircase.
        const baseY = (i - (shelfCount - 1) / 2) * 1.7;
        shelf.position.set((i % 2 === 0 ? -1 : 1) * 1.2, baseY, (i - (shelfCount - 1) / 2) * -0.5);
        shelf.rotation.y = 0.27 - i * 0.18;
        shelf.userData.baseY = baseY;
        shelves.add(shelf);
    }

    // ------------------------------------------------------------------
    // Drifting particle field (floating dust / "book magic")
    // ------------------------------------------------------------------
    const particleCount = 240;
    const positions = new Float32Array(particleCount * 3);
    for (let i = 0; i < particleCount; i++) {
        positions[i * 3] = (rand() - 0.5) * 26;
        positions[i * 3 + 1] = (rand() - 0.5) * 13 + 0.5;
        positions[i * 3 + 2] = (rand() - 0.5) * 20 - 1;
    }
    const particleGeo = new THREE.BufferGeometry();
    particleGeo.setAttribute('position', new THREE.BufferAttribute(positions, 3));
    const particles = new THREE.Points(
        particleGeo,
        new THREE.PointsMaterial({
            color: 0xdfb961,
            size: 0.05,
            transparent: true,
            opacity: 0.7,
            depthWrite: false,
        })
    );
    scene.add(particles);

    // ------------------------------------------------------------------
    // Sizing, parallax and animation
    // ------------------------------------------------------------------
    function setSize() {
        renderer.setSize(window.innerWidth, window.innerHeight, false);
        camera.aspect = window.innerWidth / window.innerHeight;
        camera.updateProjectionMatrix();
    }

    const mouse = { x: 0, y: 0 };
    window.addEventListener('pointermove', (e) => {
        mouse.x = (e.clientX / window.innerWidth) * 2 - 1;
        mouse.y = (e.clientY / window.innerHeight) * 2 - 1;
    });

    window.addEventListener('resize', setSize);
    setSize();

    // Reduced motion: render one framed, static image and stop.
    if (reducedMotion) {
        shelves.rotation.y = -0.1;
        renderer.render(scene, camera);

        return;
    }

    const clock = new THREE.Clock();

    renderer.setAnimationLoop(() => {
        const t = clock.getElapsedTime();

        // Slow sway + per-shelf floating bob.
        shelves.rotation.y = Math.sin(t * 0.08) * 0.28 - 0.1;
        for (const shelf of shelves.children) {
            shelf.position.y = shelf.userData.baseY + Math.sin(t * 0.5 + shelves.children.indexOf(shelf) * 1.7) * 0.08;
        }
        particles.rotation.y = t * 0.012;

        // Gentle mouse parallax.
        camera.position.x += (mouse.x * 0.9 - camera.position.x) * 0.03;
        camera.position.y += (1.2 - mouse.y * 0.5 - camera.position.y) * 0.03;
        camera.lookAt(0, 0.2, 0);

        renderer.render(scene, camera);
    });
}