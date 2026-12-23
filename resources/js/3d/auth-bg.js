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

/** Feather vane texture: cream barbs sweeping out from a central rachis. */
function makeFeatherTexture() {
    const c = document.createElement('canvas');
    c.width = 256;
    c.height = 512;
    const ctx = c.getContext('2d');
    const cx = c.width / 2;

    const grad = ctx.createLinearGradient(0, c.height, 0, 0);
    grad.addColorStop(0, '#efe2c4');
    grad.addColorStop(0.55, '#f7efdb');
    grad.addColorStop(1, '#faf3e3');
    ctx.fillStyle = grad;
    ctx.fillRect(0, 0, c.width, c.height);

    // Soft mottling so the vane is not a flat fill.
    for (let i = 0; i < 18; i++) {
        const x = Math.random() * c.width;
        const y = Math.random() * c.height;
        const r = 14 + Math.random() * 40;
        const blob = ctx.createRadialGradient(x, y, 0, x, y, r);
        blob.addColorStop(0, 'rgba(185,150,90,0.13)');
        blob.addColorStop(1, 'rgba(185,150,90,0)');
        ctx.fillStyle = blob;
        ctx.beginPath();
        ctx.arc(x, y, r, 0, Math.PI * 2);
        ctx.fill();
    }

    // Barbs: fine diagonal strokes running from the rachis out toward the
    // tip — the angled lines are what read as "feather" rather than a leaf
    // or a spearhead. Stroke length follows the vane's leaf envelope.
    ctx.lineCap = 'round';
    for (let y = c.height - 6; y > 8; y -= 6) {
        const v = 1 - y / c.height;
        const envelope = Math.pow(Math.sin(Math.PI * Math.pow(v, 0.78)), 0.85);
        const len = Math.max(envelope * (cx - 6), 4);

        for (const dir of [-1, 1]) {
            ctx.strokeStyle = `rgba(168,137,82,${0.22 + Math.random() * 0.18})`;
            ctx.lineWidth = 1.7;
            ctx.beginPath();
            ctx.moveTo(cx + dir * 3, y);
            ctx.quadraticCurveTo(
                cx + dir * len * 0.55,
                y - len * 0.34,
                cx + dir * len,
                y - len * 0.52,
            );
            ctx.stroke();
        }
    }

    // A few wider separations between barb groups, mostly toward the base.
    ctx.strokeStyle = 'rgba(240,226,196,0.85)';
    ctx.lineWidth = 3;
    for (let i = 0; i < 5; i++) {
        const y = c.height - 40 - Math.random() * 210;
        const dir = Math.random() > 0.5 ? 1 : -1;
        const len = 50 + Math.random() * 62;
        ctx.beginPath();
        ctx.moveTo(cx + dir * 4, y);
        ctx.lineTo(cx + dir * len, y - len * 0.52);
        ctx.stroke();
    }

    // Rachis: a tapering pale spine down the centre of the vane.
    ctx.fillStyle = '#e9d8ae';
    ctx.beginPath();
    ctx.moveTo(cx - 6, c.height);
    ctx.lineTo(cx - 2.5, 4);
    ctx.lineTo(cx + 2.5, 4);
    ctx.lineTo(cx + 6, c.height);
    ctx.closePath();
    ctx.fill();
    ctx.strokeStyle = 'rgba(150,118,66,0.55)';
    ctx.lineWidth = 1.4;
    ctx.beginPath();
    ctx.moveTo(cx - 5, c.height);
    ctx.lineTo(cx - 2.2, 6);
    ctx.moveTo(cx + 5, c.height);
    ctx.lineTo(cx + 2.2, 6);
    ctx.stroke();

    const texture = new THREE.CanvasTexture(c);
    texture.colorSpace = THREE.SRGBColorSpace;
    texture.anisotropy = 4;
    return texture;
}

/**
 * Feather vane geometry: a plane squeezed into a leaf envelope (wide on one
 * side of the rachis, narrower on the other, rounded at the tip), cupped
 * along the shaft and swept slightly backwards. A cone gives a triangle —
 * this gives a feather.
 */
function makeFeatherGeometry() {
    const height = 2.2;
    const geometry = new THREE.PlaneGeometry(1, height, 16, 30);
    const position = geometry.attributes.position;

    for (let i = 0; i < position.count; i++) {
        const u = Math.min(1, Math.max(0, position.getX(i) + 0.5));
        const v = Math.min(1, Math.max(0, position.getY(i) / height + 0.5));
        const side = u - 0.5;

        const envelope = Math.max(Math.pow(Math.sin(Math.PI * Math.pow(v, 0.78)), 0.85), 0.015);
        const spine = 0.05 * Math.sin(v * Math.PI) - 0.02 * v;
        const left = 0.3 * envelope;
        const right = 0.48 * envelope;

        const x = spine + (side < 0 ? side * 2 * left : side * 2 * right);
        const z = -0.12 * v * v * v
            - Math.abs(side) * 0.16 * envelope
            + Math.sin(v * 12 - Math.abs(side) * 7) * 0.008 * envelope;

        position.setXYZ(i, x, position.getY(i), z);
    }

    return geometry;
}

function makeQuill() {
    const quill = new THREE.Group();

    const featherMaterial = new THREE.MeshStandardMaterial({
        map: makeFeatherTexture(),
        roughness: 0.9,
        metalness: 0,
        // Derivative (flat) normals: the vane's squeezed end rows have
        // degenerate vertex normals that shade as black bands at the tip
        // and base under smooth shading.
        flatShading: true,
        side: THREE.DoubleSide,
    });
    const featherGeometry = makeFeatherGeometry();

    const feather = new THREE.Mesh(featherGeometry, featherMaterial);
    feather.position.y = 0.55;
    quill.add(feather);

    // Shaft running down into the writing tip, standing proud of the vane
    // like a real rachis. It ends inside the vane — the printed rachis in
    // the texture carries the line to the tip.
    const shaft = new THREE.Mesh(
        new THREE.CylinderGeometry(0.02, 0.048, 2.8, 8),
        new THREE.MeshStandardMaterial({ color: 0xe8dcc0, roughness: 0.7 })
    );
    shaft.position.y = -0.2;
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
