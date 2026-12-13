/**
 * Decorative three.js desk backdrop for the auth (login/register) pages.
 *
 * Floating writing things drift at the edges of the frame — feather
 * quills, a fountain pen, an ink bottle, rolled scrolls and loose
 * parchment sheets — around a deep walnut "desk" gradient on the page.
 * The form itself sits on a CSS parchment sheet (see .parchment-sheet)
 * and is always fully readable without this scene:
 *
 *   - no WebGL          -> canvas removed, static gradient remains
 *   - reduced motion    -> a single static frame, no animation loop
 */

import * as THREE from 'three';
import { webgl2Supported } from './webgl.js';

// NOTE: these constants must stay above the init guard below — the guard
// runs immediately, before anything further down the file is evaluated.
const PAPER = 0xf1dfba;
const PAPER_DARK = 0xe3c793;
const GOLD = 0xc9973f;

const canvas = document.getElementById('auth-bg-canvas');

if (canvas && webgl2Supported()) {
    try {
        initAuthScene(canvas);
    } catch (err) {
        console.error('Auth background scene failed to start:', err);
        canvas.remove();
    }
}

/** Aged-paper texture with handwriting-like strokes, drawn on a canvas. */
function makeParchmentTexture() {
    const c = document.createElement('canvas');
    c.width = 256;
    c.height = 340;
    const ctx = c.getContext('2d');

    ctx.fillStyle = '#f1dfba';
    ctx.fillRect(0, 0, c.width, c.height);

    // Mottled age stains.
    for (let i = 0; i < 26; i++) {
        const x = Math.random() * c.width;
        const y = Math.random() * c.height;
        const r = 12 + Math.random() * 42;
        const grad = ctx.createRadialGradient(x, y, 0, x, y, r);
        grad.addColorStop(0, 'rgba(180,140,80,0.16)');
        grad.addColorStop(1, 'rgba(180,140,80,0)');
        ctx.fillStyle = grad;
        ctx.beginPath();
        ctx.arc(x, y, r, 0, Math.PI * 2);
        ctx.fill();
    }

    // Wavy "script" lines.
    ctx.strokeStyle = 'rgba(90,60,30,0.78)';
    ctx.lineWidth = 2;
    ctx.lineCap = 'round';
    for (let row = 0; row < 9; row++) {
        const y = 52 + row * 30;
        const endX = c.width - 28 - (row % 3) * 26;
        ctx.beginPath();
        ctx.moveTo(28, y);
        for (let x = 28; x < endX; x += 14) {
            ctx.quadraticCurveTo(x + 7, y - 5 + Math.random() * 10, x + 14, y + (Math.random() * 4 - 2));
        }
        ctx.stroke();
    }

    // A larger flourish heading line.
    ctx.lineWidth = 3.2;
    ctx.beginPath();
    ctx.moveTo(28, 30);
    ctx.bezierCurveTo(80, 12, 130, 44, 185, 26);
    ctx.stroke();

    const texture = new THREE.CanvasTexture(c);
    texture.colorSpace = THREE.SRGBColorSpace;
    return texture;
}

function makeQuill() {
    const quill = new THREE.Group();

    // Feather vane: a flattened, wide cone (leaf-shaped, not spear-like).
    const feather = new THREE.Mesh(
        new THREE.ConeGeometry(0.34, 2.0, 14),
        new THREE.MeshStandardMaterial({ color: 0xf7efdb, roughness: 0.9, metalness: 0 })
    );
    feather.scale.set(1, 1, 0.22);
    feather.position.y = 0.5;
    quill.add(feather);

    // Second, smaller vane layer for a fuller look.
    const feather2 = feather.clone();
    feather2.scale.set(0.62, 0.78, 0.18);
    feather2.position.set(0.13, 0.32, -0.04);
    feather2.rotation.z = -0.18;
    quill.add(feather2);

    // Shaft running down into the writing tip.
    const shaft = new THREE.Mesh(
        new THREE.CylinderGeometry(0.018, 0.045, 2.9, 8),
        new THREE.MeshStandardMaterial({ color: 0xe8dcc0, roughness: 0.7 })
    );
    shaft.position.y = -0.15;
    quill.add(shaft);

    // Ink-stained tip.
    const tip = new THREE.Mesh(
        new THREE.ConeGeometry(0.045, 0.3, 8),
        new THREE.MeshStandardMaterial({ color: 0x2c2c38, roughness: 0.5 })
    );
    tip.rotation.x = Math.PI;
    tip.position.y = -1.62;
    quill.add(tip);

    return quill;
}

function makeFountainPen() {
    const pen = new THREE.Group();

    const body = new THREE.Mesh(
        new THREE.CylinderGeometry(0.09, 0.09, 1.7, 16),
        new THREE.MeshStandardMaterial({ color: 0x1e3a5f, roughness: 0.32, metalness: 0.35 })
    );
    pen.add(body);

    // Gold bands.
    const bandMat = new THREE.MeshStandardMaterial({ color: GOLD, roughness: 0.3, metalness: 0.8 });
    for (const y of [-0.55, 0.78]) {
        const band = new THREE.Mesh(new THREE.TorusGeometry(0.092, 0.022, 10, 24), bandMat);
        band.rotation.x = Math.PI / 2;
        band.position.y = y;
        pen.add(band);
    }

    // Cap top.
    const capTop = new THREE.Mesh(new THREE.SphereGeometry(0.09, 16, 12), bandMat);
    capTop.position.y = 0.85;
    pen.add(capTop);

    // Nib: flattened gold cone with a dark tip point.
    const nib = new THREE.Mesh(
        new THREE.ConeGeometry(0.1, 0.42, 14),
        bandMat
    );
    nib.scale.set(1, 1, 0.35);
    nib.rotation.x = Math.PI;
    nib.position.y = -1.05;
    pen.add(nib);

    const point = new THREE.Mesh(
        new THREE.SphereGeometry(0.028, 10, 8),
        new THREE.MeshStandardMaterial({ color: 0x22242e, roughness: 0.4 })
    );
    point.position.y = -1.26;
    pen.add(point);

    return pen;
}

function makeInkBottle() {
    const bottle = new THREE.Group();

    const glass = new THREE.Mesh(
        new THREE.CylinderGeometry(0.34, 0.38, 0.55, 20),
        new THREE.MeshStandardMaterial({ color: 0x232c4a, roughness: 0.15, metalness: 0.1 })
    );
    bottle.add(glass);

    const neck = new THREE.Mesh(
        new THREE.CylinderGeometry(0.17, 0.24, 0.22, 20),
        new THREE.MeshStandardMaterial({ color: 0x1a2138, roughness: 0.2, metalness: 0.1 })
    );
    neck.position.y = 0.38;
    bottle.add(neck);

    const rim = new THREE.Mesh(
        new THREE.TorusGeometry(0.17, 0.035, 10, 24),
        new THREE.MeshStandardMaterial({ color: GOLD, roughness: 0.3, metalness: 0.8 })
    );
    rim.rotation.x = Math.PI / 2;
    rim.position.y = 0.49;
    bottle.add(rim);

    // Dark ink surface just inside the neck.
    const ink = new THREE.Mesh(
        new THREE.CircleGeometry(0.15, 20),
        new THREE.MeshStandardMaterial({ color: 0x0a0d1c, roughness: 0.1 })
    );
    ink.rotation.x = -Math.PI / 2;
    ink.position.y = 0.47;
    bottle.add(ink);

    return bottle;
}

function makeScroll() {
    const scroll = new THREE.Group();
    const mat = new THREE.MeshStandardMaterial({ color: PAPER, roughness: 0.9 });

    // The roll itself.
    const roll = new THREE.Mesh(new THREE.CylinderGeometry(0.16, 0.16, 1.9, 18), mat);
    roll.rotation.z = Math.PI / 2;
    scroll.add(roll);

    // Rolled ends (rings) at both tips.
    const endMat = new THREE.MeshStandardMaterial({ color: PAPER_DARK, roughness: 0.95 });
    for (const x of [-0.96, 0.96]) {
        const end = new THREE.Mesh(new THREE.TorusGeometry(0.09, 0.07, 10, 20), endMat);
        end.rotation.y = Math.PI / 2;
        end.position.x = x;
        scroll.add(end);
    }

    // Ribbon tied around the middle.
    const ribbon = new THREE.Mesh(
        new THREE.TorusGeometry(0.175, 0.035, 10, 24),
        new THREE.MeshStandardMaterial({ color: 0x8a2f2b, roughness: 0.6 })
    );
    ribbon.rotation.y = Math.PI / 2;
    scroll.add(ribbon);

    return scroll;
}

function makeParchmentSheet(texture) {
    const sheet = new THREE.Mesh(
        new THREE.BoxGeometry(1.35, 1.8, 0.025),
        new THREE.MeshStandardMaterial({ map: texture, roughness: 0.95 })
    );
    return sheet;
}

function initAuthScene(canvas) {
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const scene = new THREE.Scene();

    const camera = new THREE.PerspectiveCamera(45, 1, 0.1, 100);
    camera.position.set(0, 0.4, 9);

    const renderer = new THREE.WebGLRenderer({ canvas, alpha: true, antialias: true });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));

    scene.add(new THREE.HemisphereLight(0xf3e3c3, 0x2a1a10, 1.0));

    const key = new THREE.DirectionalLight(0xfff1d6, 2.4);
    key.position.set(5, 7, 6);
    scene.add(key);

    const warm = new THREE.PointLight(0xc08a2e, 26, 30);
    warm.position.set(-5, 2, 3);
    scene.add(warm);

    const texture = makeParchmentTexture();

    // Floating desk items, clustered at the frame edges so the centered
    // parchment form stays clear. [factory, x, y, z, rotationZ]
    const placements = [
        [makeQuill, -4.3, 1.2, -1, 0.55],
        [makeQuill, 4.5, -0.9, -2, -0.7],
        [makeFountainPen, 3.9, 1.6, -1, 0.9],
        [makeFountainPen, -3.7, -1.9, -2.5, -1.9],
        [makeInkBottle, -3.9, -0.7, -1.5, 0],
        [() => makeParchmentSheet(texture), 4.4, 0.4, -3, 0.35],
        [() => makeParchmentSheet(texture), -4.6, 2.1, -3.5, -0.3],
        [makeScroll, 3.6, -2.1, -2, 0.15],
        [makeScroll, -3.4, 2.5, -3, -0.4],
    ];

    const items = new THREE.Group();
    placements.forEach(([make, x, y, z, rz], i) => {
        const obj = make();
        obj.position.set(x, y, z);
        obj.rotation.z = rz;
        obj.rotation.y = (i % 3 - 1) * 0.35;
        obj.userData = {
            baseY: y,
            phase: i * 1.37,
            speed: 0.45 + (i % 4) * 0.13,
            sway: 0.05 + (i % 3) * 0.02,
            baseRz: rz,
        };
        items.add(obj);
    });
    scene.add(items);

    // Golden dust motes drifting through the lamplight.
    const moteCount = 170;
    const positions = new Float32Array(moteCount * 3);
    for (let i = 0; i < moteCount; i++) {
        positions[i * 3] = (Math.random() - 0.5) * 18;
        positions[i * 3 + 1] = (Math.random() - 0.5) * 10;
        positions[i * 3 + 2] = -Math.random() * 7 + 1;
    }
    const moteGeo = new THREE.BufferGeometry();
    moteGeo.setAttribute('position', new THREE.BufferAttribute(positions, 3));
    const motes = new THREE.Points(
        moteGeo,
        new THREE.PointsMaterial({
            color: 0xe8c878,
            size: 0.045,
            transparent: true,
            opacity: 0.75,
            depthWrite: false,
        })
    );
    scene.add(motes);

    function setSize() {
        const w = window.innerWidth;
        const h = window.innerHeight;
        renderer.setSize(w, h, false);
        camera.aspect = w / h;
        // Pull back on portrait screens so the edge items stay in frame.
        camera.position.z = camera.aspect < 1 ? 15 : 9;
        camera.updateProjectionMatrix();
    }

    const mouse = { x: 0, y: 0 };
    window.addEventListener('pointermove', (e) => {
        mouse.x = (e.clientX / window.innerWidth) * 2 - 1;
        mouse.y = (e.clientY / window.innerHeight) * 2 - 1;
    });
    window.addEventListener('resize', setSize);
    setSize();

    if (reducedMotion) {
        renderer.render(scene, camera);
        return;
    }

    const clock = new THREE.Clock();
    renderer.setAnimationLoop(() => {
        const t = clock.getElapsedTime();

        for (const obj of items.children) {
            const u = obj.userData;
            obj.position.y = u.baseY + Math.sin(t * u.speed + u.phase) * 0.17;
            obj.rotation.z = u.baseRz + Math.sin(t * u.speed * 0.7 + u.phase) * u.sway;
            obj.rotation.x = Math.sin(t * u.speed * 0.5 + u.phase) * 0.08;
        }

        motes.rotation.y = t * 0.014;
        items.rotation.y = Math.sin(t * 0.07) * 0.06;

        const targetZ = camera.aspect < 1 ? 15 : 9;
        camera.position.x += (mouse.x * 0.55 - camera.position.x) * 0.03;
        camera.position.y += (0.4 - mouse.y * 0.35 - camera.position.y) * 0.03;
        camera.position.z = targetZ;
        camera.lookAt(0, 0.1, -1);

        renderer.render(scene, camera);
    });
}
