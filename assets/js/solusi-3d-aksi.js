/**
 * Pustaka aksi 3D viewer FIXIT.
 *
 * Kontrak kecil dengan LaptopViewer:
 * - viewer.laptop, viewer.scene, viewer.hologramGroup
 * - viewer.parts (Map komponen internal), viewer.adapterGroup
 * - viewer.actionPartKey, viewer.activeKey, viewer.mode, viewer.softwareKeys
 *
 * Setiap aksi mengembalikan:
 * { key, group, parent, view, camera, duration, enter, update, finish, exit, reset }
 */

import * as THREE from 'three';

const ACCENT = 0x22d3ee;
const ACCENT_HEX = '#22d3ee';
const WARN = 0xf59e0b;
const WARN_HEX = '#f59e0b';
const GREEN = 0x34d399;
const GREEN_HEX = '#34d399';
const RED = 0xf87171;
const RED_HEX = '#f87171';
const BASE_ROT_Y = -0.3;

const ACTION_META = (() => {
    if (typeof document === 'undefined') {
        return {};
    }
    const element = document.getElementById('solusi3d-aksi-meta');
    if (!element) {
        return {};
    }
    try {
        return JSON.parse(element.textContent || '{}');
    } catch (error) {
        return {};
    }
})();

const screenCache = new Map();
const cardCache = new Map();
const monitorCache = { texture: null };
const glowCache = { texture: null };
const MAX_SCREEN_CACHE = 12;

function metaFor(key) {
    return ACTION_META[key] || ACTION_META.auto || {
        label: 'Aksi 3D',
        detail: 'Animasi langkah solusi.',
    };
}

function createCanvas(width, height) {
    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    return canvas;
}

function finishTexture(canvas) {
    const texture = new THREE.CanvasTexture(canvas);
    texture.colorSpace = THREE.SRGBColorSpace;
    texture.anisotropy = 4;
    return texture;
}

function roundRect(ctx, x, y, width, height, radius) {
    const r = Math.max(0, Math.min(radius, width / 2, height / 2));
    ctx.beginPath();
    ctx.moveTo(x + r, y);
    ctx.arcTo(x + width, y, x + width, y + height, r);
    ctx.arcTo(x + width, y + height, x, y + height, r);
    ctx.arcTo(x, y + height, x, y, r);
    ctx.arcTo(x, y, x + width, y, r);
    ctx.closePath();
}

function wrapText(ctx, text, x, y, maxWidth, lineHeight, maxLines = 2) {
    const words = String(text || '').split(/\s+/).filter(Boolean);
    let line = '';
    let lines = 0;
    for (let i = 0; i < words.length; i++) {
        const test = line ? line + ' ' + words[i] : words[i];
        if (ctx.measureText(test).width > maxWidth && line) {
            if (lines >= maxLines - 1) {
                ctx.fillText(line + '…', x, y + lines * lineHeight);
                return;
            }
            ctx.fillText(line, x, y + lines * lineHeight);
            line = words[i];
            lines += 1;
        } else {
            line = test;
        }
    }
    if (line) {
        ctx.fillText(line, x, y + lines * lineHeight);
    }
}

function clamp01(value) {
    return Math.max(0, Math.min(1, value));
}

function phase(t, start, end) {
    if (end <= start) {
        return t >= end ? 1 : 0;
    }
    return clamp01((t - start) / (end - start));
}

function easeOut(value) {
    const x = clamp01(value);
    return 1 - Math.pow(1 - x, 3);
}

function easeInOut(value) {
    const x = clamp01(value);
    return x < 0.5 ? 4 * x * x * x : 1 - Math.pow(-2 * x + 2, 3) / 2;
}

function std(color, options = {}) {
    return new THREE.MeshStandardMaterial({
        color,
        roughness: options.roughness ?? 0.52,
        metalness: options.metalness ?? 0.25,
        emissive: options.emissive ?? 0x000000,
        emissiveIntensity: options.emissiveIntensity ?? 0,
        transparent: options.transparent ?? false,
        opacity: options.opacity ?? 1,
        side: options.side ?? THREE.FrontSide,
        depthWrite: options.depthWrite ?? true,
    });
}

function basic(color, options = {}) {
    return new THREE.MeshBasicMaterial({
        color,
        transparent: options.transparent ?? true,
        opacity: options.opacity ?? 1,
        map: options.map ?? null,
        side: options.side ?? THREE.FrontSide,
        depthWrite: options.depthWrite ?? false,
        blending: options.blending ?? THREE.NormalBlending,
        toneMapped: false,
    });
}

function mesh(parent, geometry, material, position = [0, 0, 0], rotation = null) {
    const object = new THREE.Mesh(geometry, material);
    object.position.set(...position);
    if (rotation) {
        object.rotation.set(...rotation);
    }
    object.castShadow = false;
    object.receiveShadow = false;
    parent.add(object);
    return object;
}

function box(parent, width, height, depth, material, position, rotation = null) {
    return mesh(parent, new THREE.BoxGeometry(width, height, depth), material, position, rotation);
}

function cylinder(parent, radiusTop, radiusBottom, height, segments, material, position, rotation = null) {
    return mesh(
        parent,
        new THREE.CylinderGeometry(radiusTop, radiusBottom, height, segments),
        material,
        position,
        rotation
    );
}

function torus(parent, radius, tube, material, position, rotation = null) {
    return mesh(parent, new THREE.TorusGeometry(radius, tube, 8, 40), material, position, rotation);
}

function plane(parent, width, height, material, position, rotation = null) {
    return mesh(parent, new THREE.PlaneGeometry(width, height), material, position, rotation);
}

function glowTexture() {
    if (glowCache.texture) {
        return glowCache.texture;
    }
    const canvas = createCanvas(256, 256);
    const ctx = canvas.getContext('2d');
    const gradient = ctx.createRadialGradient(128, 128, 6, 128, 128, 128);
    gradient.addColorStop(0, 'rgba(255,255,255,0.95)');
    gradient.addColorStop(0.35, 'rgba(255,255,255,0.32)');
    gradient.addColorStop(1, 'rgba(255,255,255,0)');
    ctx.fillStyle = gradient;
    ctx.fillRect(0, 0, 256, 256);
    glowCache.texture = finishTexture(canvas);
    return glowCache.texture;
}

function addGlow(parent, color, position, width = 1.5, height = 0.9) {
    const material = basic(color, {
        map: glowTexture(),
        opacity: 0.3,
        blending: THREE.AdditiveBlending,
    });
    const object = plane(parent, width, height, material, position);
    object.renderOrder = 2;
    return object;
}

function cardTexture(text, symbol, color = ACCENT_HEX, subtext = '') {
    const key = [text, symbol, color, subtext].join('|');
    if (cardCache.has(key)) {
        return cardCache.get(key);
    }
    const canvas = createCanvas(560, 224);
    const ctx = canvas.getContext('2d');
    ctx.clearRect(0, 0, 560, 224);
    roundRect(ctx, 8, 8, 544, 208, 26);
    const background = ctx.createLinearGradient(0, 0, 560, 224);
    background.addColorStop(0, 'rgba(4,24,34,0.97)');
    background.addColorStop(1, 'rgba(8,47,61,0.93)');
    ctx.fillStyle = background;
    ctx.fill();
    ctx.strokeStyle = color;
    ctx.globalAlpha = 0.55;
    ctx.lineWidth = 3;
    ctx.stroke();
    ctx.globalAlpha = 1;

    ctx.beginPath();
    ctx.arc(82, 112, 42, 0, Math.PI * 2);
    ctx.fillStyle = 'rgba(34,211,238,0.13)';
    ctx.fill();
    ctx.strokeStyle = color;
    ctx.lineWidth = 2;
    ctx.stroke();

    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.fillStyle = color;
    const symbolText = String(symbol || 'OK');
    ctx.font = `800 ${symbolText.length > 3 ? 20 : 30}px "Segoe UI", Arial, sans-serif`;
    ctx.fillText(symbolText, 82, 112);

    ctx.textAlign = 'left';
    ctx.textBaseline = 'alphabetic';
    ctx.fillStyle = '#f0f9ff';
    ctx.font = '700 30px "Segoe UI", Arial, sans-serif';
    wrapText(ctx, text, 146, 86, 380, 34, 2);

    if (subtext) {
        ctx.fillStyle = 'rgba(224,242,246,0.58)';
        ctx.font = '500 18px "Segoe UI", Arial, sans-serif';
        wrapText(ctx, subtext, 146, 166, 380, 23, 1);
    }

    const texture = finishTexture(canvas);
    cardCache.set(key, texture);
    return texture;
}

function addCard(parent, text, symbol, color = ACCENT_HEX, position = [0, 0, 0], options = {}) {
    const group = new THREE.Group();
    group.position.set(...position);
    parent.add(group);

    const width = options.width ?? 1.35;
    const height = width * 0.4;
    const opacity = options.opacity ?? 1;
    const material = basic(0xffffff, {
        map: cardTexture(text, symbol, color, options.subtext || ''),
        opacity,
        side: THREE.DoubleSide,
    });
    const card = plane(group, width, height, material, [0, 0, 0]);
    card.renderOrder = 6;

    let glow = null;
    if (options.glow !== false) {
        glow = addGlow(group, color, [0, 0, -0.012], width * 1.3, height * 1.8);
    }

    return {
        group,
        card,
        material,
        glow,
        glowMaterial: glow ? glow.material : null,
        baseOpacity: opacity,
        baseScale: 1,
    };
}

function addProgressBar(parent, position, width = 1.25, color = ACCENT_HEX) {
    const group = new THREE.Group();
    group.position.set(...position);
    parent.add(group);
    const background = box(group, width, 0.075, 0.035, basic(0x0f172a, { opacity: 0.72 }), [0, 0, 0]);
    background.renderOrder = 5;
    const fill = box(group, width, 0.076, 0.04, basic(color, { opacity: 0.94 }), [-width / 2, 0, 0.012]);
    fill.renderOrder = 6;
    return {
        group,
        fill,
        width,
        set(value) {
            const p = clamp01(value);
            fill.scale.x = Math.max(0.001, p);
            fill.position.x = -width / 2 + (width * p) / 2;
        },
    };
}

function addRing(parent, color, position, radius = 0.3, rotation = null, opacity = 0.7) {
    return torus(parent, radius, 0.014, basic(color, { opacity }), position, rotation);
}

function addFile(parent, label, color, position, width = 0.72) {
    return addCard(parent, label, 'FILE', color, position, { width, subtext: 'Berkas' });
}

function makeTrashBin(parent, position) {
    const group = new THREE.Group();
    group.position.set(...position);
    parent.add(group);

    const body = mesh(
        group,
        new THREE.CylinderGeometry(0.27, 0.21, 0.56, 22, 1, true),
        basic(0x34d399, { opacity: 0.16, side: THREE.DoubleSide }),
        [0, 0.28, 0]
    );
    body.renderOrder = 4;
    cylinder(group, 0.21, 0.21, 0.02, 22, basic(0x67e8f9, { opacity: 0.6 }), [0, 0.01, 0]);
    torus(group, 0.27, 0.014, basic(0x67e8f9, { opacity: 0.7 }), [0, 0.56, 0], [Math.PI / 2, 0, 0]);
    for (let i = 0; i < 10; i++) {
        const angle = (i / 10) * Math.PI * 2;
        box(
            group,
            0.012,
            0.5,
            0.012,
            basic(0x67e8f9, { opacity: 0.36 }),
            [Math.cos(angle) * 0.235, 0.28, Math.sin(angle) * 0.235]
        );
    }
    const lid = new THREE.Group();
    lid.position.set(0, 0.6, 0);
    group.add(lid);
    cylinder(lid, 0.28, 0.28, 0.03, 22, basic(0x34d399, { opacity: 0.55 }), [0, 0, 0]);
    const label = addCard(group, 'Recycle Bin', 'BIN', GREEN_HEX, [0, 0.95, 0], {
        width: 1.2,
        subtext: 'Kosongkan berkas',
    });
    return { group, lid, label };
}

function makeCloud(parent, position) {
    const group = new THREE.Group();
    group.position.set(...position);
    parent.add(group);
    const body = basic(0x67e8f9, { opacity: 0.14 });
    const line = basic(0x67e8f9, { opacity: 0.45 });
    for (const [x, y, z, r] of [
        [-0.24, 0, 0, 0.18],
        [0, 0.1, 0, 0.25],
        [0.25, 0.02, 0, 0.17],
        [0.02, -0.06, 0, 0.2],
    ]) {
        mesh(group, new THREE.SphereGeometry(r, 18, 14), body, [x, y, z]).renderOrder = 4;
        mesh(group, new THREE.SphereGeometry(r, 12, 8), line, [x, y, z]).material.wireframe = true;
    }
    const label = addCard(group, 'Cloud', 'CLOUD', ACCENT_HEX, [0, 0.58, 0], { width: 1.1 });
    return { group, label };
}

function makeExternalDrive(parent, position, label = 'Backup drive', color = GREEN_HEX) {
    const group = new THREE.Group();
    group.position.set(...position);
    parent.add(group);
    box(group, 0.58, 0.16, 0.4, std(0x1e293b), [0, 0.1, 0]);
    box(group, 0.48, 0.025, 0.3, std(0x64748b, { metalness: 0.6, roughness: 0.3 }), [0, 0.195, 0]);
    mesh(group, new THREE.SphereGeometry(0.018, 10, 8), basic(GREEN), [0.2, 0.2, 0.13]);
    const card = addCard(group, label, 'SSD', color, [0, 0.58, 0], { width: 1.25 });
    return { group, card };
}

function makeRouter(parent, position) {
    const group = new THREE.Group();
    group.position.set(...position);
    parent.add(group);
    box(group, 0.72, 0.12, 0.44, std(0x1e293b), [0, 0.08, 0]);
    box(group, 0.58, 0.02, 0.32, std(0x334155), [0, 0.15, 0]);
    const leds = [];
    for (let i = 0; i < 3; i++) {
        leds.push(mesh(group, new THREE.SphereGeometry(0.016, 8, 6), basic(i === 0 ? GREEN : ACCENT), [-0.2 + i * 0.12, 0.165, 0.13]));
    }
    for (const x of [-0.24, 0, 0.24]) {
        cylinder(group, 0.012, 0.012, 0.42, 8, std(0x94a3b8, { metalness: 0.7 }), [x, 0.36, -0.1], [0, 0, 0.2]);
    }
    const card = addCard(group, 'Router', 'Wi-Fi', ACCENT_HEX, [0, 0.92, 0], { width: 1.2 });
    return { group, leds, card };
}

function monitorTexture() {
    if (monitorCache.texture) {
        return monitorCache.texture;
    }
    const canvas = createCanvas(768, 432);
    const ctx = canvas.getContext('2d');
    const gradient = ctx.createLinearGradient(0, 0, 768, 432);
    gradient.addColorStop(0, '#071b28');
    gradient.addColorStop(0.5, '#0b3a4a');
    gradient.addColorStop(1, '#0e7490');
    ctx.fillStyle = gradient;
    ctx.fillRect(0, 0, 768, 432);
    ctx.strokeStyle = 'rgba(103,232,249,0.08)';
    for (let x = 0; x < 768; x += 42) {
        ctx.beginPath();
        ctx.moveTo(x, 0);
        ctx.lineTo(x, 432);
        ctx.stroke();
    }
    ctx.fillStyle = 'rgba(2,10,15,0.62)';
    ctx.fillRect(0, 0, 768, 44);
    ctx.fillStyle = '#f0f9ff';
    ctx.font = '700 18px "Segoe UI", Arial, sans-serif';
    ctx.fillText('FIXIT  •  Layar eksternal', 22, 29);
    roundRect(ctx, 46, 78, 676, 278, 18);
    ctx.fillStyle = 'rgba(6,24,33,0.78)';
    ctx.fill();
    ctx.strokeStyle = 'rgba(103,232,249,0.22)';
    ctx.lineWidth = 2;
    ctx.stroke();
    ctx.fillStyle = '#f0f9ff';
    ctx.font = '800 34px "Segoe UI", Arial, sans-serif';
    ctx.fillText('Sinyal layar terdeteksi', 78, 140);
    ctx.fillStyle = 'rgba(224,242,246,0.6)';
    ctx.font = '500 18px "Segoe UI", Arial, sans-serif';
    ctx.fillText('Monitor eksternal menampilkan gambar dari laptop.', 78, 176);
    ctx.fillStyle = '#34d399';
    ctx.font = '700 20px "Segoe UI", Arial, sans-serif';
    ctx.fillText('HDMI  •  OK', 78, 230);
    ctx.fillStyle = 'rgba(2,10,15,0.62)';
    ctx.fillRect(0, 390, 768, 42);
    ctx.fillStyle = 'rgba(224,242,246,0.48)';
    ctx.font = '500 14px "Segoe UI", Arial, sans-serif';
    ctx.fillText('FIXIT  •  Diagnostic viewer', 22, 417);
    monitorCache.texture = finishTexture(canvas);
    return monitorCache.texture;
}

function makeMonitor(parent, position) {
    const group = new THREE.Group();
    group.position.set(...position);
    group.rotation.y = 0.45;
    parent.add(group);
    cylinder(group, 0.035, 0.035, 0.5, 12, std(0x64748b, { metalness: 0.6 }), [0, 0.26, -0.06]);
    cylinder(group, 0.24, 0.24, 0.03, 24, std(0x475569, { metalness: 0.4 }), [0, 0.02, -0.06]);
    box(group, 1.46, 0.86, 0.06, std(0x0f172a), [0, 0.92, 0]);
    const screen = plane(
        group,
        1.34,
        0.74,
        basic(0xffffff, { map: monitorTexture(), opacity: 0.96, side: THREE.DoubleSide }),
        [0, 0.92, 0.033]
    );
    screen.renderOrder = 5;
    const frameGlow = addGlow(group, ACCENT, [0, 0.92, -0.02], 1.8, 1.1);
    frameGlow.material.opacity = 0.16;
    const card = addCard(group, 'Layar eksternal', 'HDMI', GREEN_HEX, [0, 1.55, 0.1], { width: 1.5 });
    return { group, screen, card };
}

function makePad(parent, position) {
    const group = new THREE.Group();
    group.position.set(...position);
    parent.add(group);
    box(group, 3.72, 0.05, 2.82, std(0x0f172a, { roughness: 0.8 }), [0, 0, 0]);
    for (const x of [-1.1, 1.1]) {
        torus(group, 0.42, 0.026, basic(ACCENT, { opacity: 0.55 }), [x, 0.035, 0], [Math.PI / 2, 0, 0]);
        for (let i = 0; i < 6; i++) {
            const angle = (i / 6) * Math.PI * 2;
            const blade = box(
                group,
                0.3,
                0.01,
                0.1,
                basic(ACCENT, { opacity: 0.3 }),
                [x + Math.cos(angle) * 0.22, 0.04, Math.sin(angle) * 0.22]
            );
            blade.rotation.y = -angle;
        }
    }
    const card = addCard(group, 'Cooling pad', 'FAN', ACCENT_HEX, [0, 0.5, 0.9], { width: 1.3 });
    return { group, card };
}

function makeUsb(parent, color = ACCENT) {
    const group = new THREE.Group();
    parent.add(group);
    box(group, 0.32, 0.09, 0.14, std(0x1e293b), [0, 0, 0]);
    box(group, 0.14, 0.06, 0.1, std(0x94a3b8, { metalness: 0.85, roughness: 0.2 }), [-0.21, 0, 0]);
    mesh(group, new THREE.SphereGeometry(0.012, 8, 6), basic(color), [0.12, 0.02, 0.07]);
    return group;
}

function makeParticles(parent, count, color, origin, spread, speed = 0.5) {
    const positions = new Float32Array(count * 3);
    const velocities = [];
    for (let i = 0; i < count; i++) {
        positions[i * 3] = origin[0] + (Math.random() - 0.5) * spread[0];
        positions[i * 3 + 1] = origin[1] + (Math.random() - 0.5) * spread[1];
        positions[i * 3 + 2] = origin[2] + (Math.random() - 0.5) * spread[2];
        velocities.push([
            (Math.random() - 0.5) * speed,
            (Math.random() - 0.2) * speed,
            (Math.random() - 0.5) * speed,
        ]);
    }
    const geometry = new THREE.BufferGeometry();
    geometry.setAttribute('position', new THREE.BufferAttribute(positions, 3));
    const material = new THREE.PointsMaterial({
        color,
        size: 0.035,
        transparent: true,
        opacity: 0.8,
        depthWrite: false,
        sizeAttenuation: true,
    });
    const points = new THREE.Points(geometry, material);
    parent.add(points);
    return {
        points,
        material,
        geometry,
        positions,
        velocities,
        origin,
        reset() {
            for (let i = 0; i < count; i++) {
                positions[i * 3] = origin[0] + (Math.random() - 0.5) * spread[0];
                positions[i * 3 + 1] = origin[1] + (Math.random() - 0.5) * spread[1];
                positions[i * 3 + 2] = origin[2] + (Math.random() - 0.5) * spread[2];
            }
            geometry.attributes.position.needsUpdate = true;
            material.opacity = 0.8;
        },
        update(dt) {
            for (let i = 0; i < count; i++) {
                positions[i * 3] += velocities[i][0] * dt;
                positions[i * 3 + 1] += velocities[i][1] * dt;
                positions[i * 3 + 2] += velocities[i][2] * dt;
            }
            geometry.attributes.position.needsUpdate = true;
        },
    };
}

const THEME_DATA = {
    tabs: { title: 'Peramban', symbol: 'TAB', rows: [['Tab aktif', '8', '2', 0.75, 0.18], ['Memori terpakai', '92%', '48%', 0.92, 0.48]] },
    bin: { title: 'Recycle Bin', symbol: 'BIN', rows: [['Berkas', '1.248', '0', 1, 0.02], ['Ruang dibebaskan', '0 GB', '12,4 GB', 0.02, 1]] },
    storage: { title: 'Penyimpanan', symbol: 'SSD', rows: [['Disk terpakai', '96%', '68%', 0.96, 0.68], ['Ruang kosong', '4%', '32%', 0.04, 0.32]] },
    security: { title: 'Keamanan', symbol: 'AV', rows: [['Ancaman aktif', '3', '0', 0.72, 0.02], ['Pemindaian', '32%', '100%', 0.32, 1]] },
    extensions: { title: 'Ekstensi peramban', symbol: 'EXT', rows: [['Ekstensi berisiko', '3', '0', 0.75, 0.02], ['Ekstensi aktif', '9', '6', 0.9, 0.55]] },
    update: { title: 'Pembaruan sistem', symbol: 'UPD', rows: [['Versi', 'Lama', 'Terbaru', 0.35, 1], ['Progres', '0%', '100%', 0.02, 1]] },
    network: { title: 'Jaringan', symbol: 'Wi-Fi', rows: [['Koneksi', 'Terputus', 'Terhubung', 0.08, 1], ['Kekuatan sinyal', '1/4', '4/4', 0.25, 1]] },
    driver: { title: 'Driver perangkat', symbol: 'DRV', rows: [['Status driver', 'Bermasalah', 'Terpasang', 0.18, 1], ['Instalasi', '0%', '100%', 0.02, 1]] },
    usb: { title: 'Port USB', symbol: 'USB', rows: [['Port', 'Tidak dikenal', 'Port 2 aktif', 0.15, 1], ['Perangkat', '0', '1', 0.02, 1]] },
    recovery: { title: 'Pemulihan sistem', symbol: 'REC', rows: [['Mode', 'Normal', 'Safe Mode', 0.2, 1], ['Pemulihan', '0%', '100%', 0.02, 1]] },
    install: { title: 'Instalasi sistem', symbol: 'OS', rows: [['Status', 'Bermasalah', 'Selesai', 0.15, 1], ['Progres', '0%', '100%', 0.02, 1]] },
    startup: { title: 'Aplikasi startup', symbol: 'APP', rows: [['Aplikasi aktif', '7', '2', 0.85, 0.25], ['Waktu boot', '48 detik', '14 detik', 0.9, 0.3]] },
    save: { title: 'Simpan pekerjaan', symbol: 'SAVE', rows: [['Dokumen', 'Belum disimpan', 'Tersimpan', 0.25, 1], ['Progres', '0%', '100%', 0.02, 1]] },
    display: { title: 'Layar eksternal', symbol: 'HDMI', rows: [['Layar internal', 'Bermasalah', 'Sinyal keluar', 0.2, 1], ['Monitor eksternal', 'Tidak terdeteksi', 'Terhubung', 0.1, 1]] },
    power: { title: 'Adaptor daya', symbol: 'AC', rows: [['Charger', 'Terhubung', 'Diperiksa', 0.9, 0.55], ['Tegangan', '19V', 'Stabil', 0.75, 1]] },
    battery: { title: 'Baterai', symbol: 'BAT', rows: [['Kapasitas', '72%', '100%', 0.72, 1], ['Kesehatan', '68%', '100%', 0.68, 1]] },
    ram: { title: 'Memori RAM', symbol: 'RAM', rows: [['Kapasitas', '8 GB', '16 GB', 0.35, 1], ['Penggunaan', '92%', '48%', 0.92, 0.48]] },
    cooling: { title: 'Suhu & pendingin', symbol: 'FAN', rows: [['Suhu CPU', '92°C', '64°C', 0.92, 0.55], ['Kipas', '100%', '48%', 1, 0.48]] },
    keyboard: { title: 'Keyboard', symbol: 'KEY', rows: [['Respons tombol', 'Tidak stabil', 'Normal', 0.2, 1], ['Input', '0%', '100%', 0.02, 1]] },
    warning: { title: 'Peringatan', symbol: '!', rows: [['Tindakan', 'Berisiko', 'Dihentikan', 0.9, 1], ['Keselamatan', 'Belum dibaca', 'Terbaca', 0.15, 1]] },
};

function themeFor(key) {
    if (key === 'tutup_tab') return 'tabs';
    if (key === 'kosongkan_recycle_bin' || key === 'hapus_file_besar') return 'bin';
    if (key === 'ruang_kosong' || key === 'pindah_data' || key === 'backup_data' || key === 'ganti_drive') return 'storage';
    if (key === 'scan_antivirus') return 'security';
    if (key === 'hapus_ekstensi') return 'extensions';
    if (key === 'update_sistem') return 'update';
    if (key === 'mode_pesawat' || key === 'restart_router' || key === 'cek_modul_wifi') return 'network';
    if (key === 'driver_wifi' || key === 'driver_usb') return 'driver';
    if (key === 'usb_port_lain' || key === 'uji_perangkat_lain' || key === 'media_instalasi') return 'usb';
    if (key === 'safe_mode' || key === 'pulihkan_sistem') return 'recovery';
    if (key === 'instal_ulang' || key === 'backup_instal_ulang') return 'install';
    if (key === 'startup') return 'startup';
    if (key === 'simpan_kerja') return 'save';
    if (key === 'layar_eksternal') return 'display';
    if (key.startsWith('lepas_charger') || key.startsWith('cek_charger') || key.startsWith('ganti_charger') || key === 'cek_port_daya' || key === 'power_drain' || key === 'charger_resmi') return 'power';
    if (key === 'baterai_kembung' || key === 'ganti_baterai' || key === 'kalibrasi_baterai') return 'battery';
    if (key === 'pasang_ram' || key === 'uji_ram' || key === 'tambah_ram') return 'ram';
    if (key === 'ventilasi' || key === 'bersihkan_debu' || key === 'cooling_pad' || key === 'thermal_paste') return 'cooling';
    if (key === 'bersihkan_keyboard' || key === 'keyboard_eksternal' || key === 'cek_konektor_keyboard' || key === 'ganti_keyboard') return 'keyboard';
    if (key === 'peringatan' || key === 'serah_teknisi' || key === 'hentikan_pemakaian' || key === 'jangan_jatuhkan' || key === 'pola_beep') return 'warning';
    return 'warning';
}

export function actionScreenTextureFor(key, phaseName) {
    const cacheKey = key + ':' + phaseName;
    if (screenCache.has(cacheKey)) {
        const texture = screenCache.get(cacheKey);
        screenCache.delete(cacheKey);
        screenCache.set(cacheKey, texture);
        return texture;
    }
    const canvas = createCanvas(896, 560);
    drawActionScreen(canvas.getContext('2d'), 896, 560, key, phaseName);
    const texture = finishTexture(canvas);
    screenCache.set(cacheKey, texture);
    if (screenCache.size > MAX_SCREEN_CACHE) {
        const oldest = screenCache.keys().next().value;
        const oldTexture = screenCache.get(oldest);
        screenCache.delete(oldest);
        oldTexture.dispose();
    }
    return texture;
}

function drawActionScreen(ctx, width, height, key, phaseName) {
    const meta = metaFor(key);
    const after = phaseName === 'after';
    const theme = themeFor(key);
    const data = THEME_DATA[theme] || THEME_DATA.warning;
    const accent = after ? GREEN_HEX : ACCENT_HEX;

    const background = ctx.createLinearGradient(0, 0, width, height);
    background.addColorStop(0, '#04131c');
    background.addColorStop(0.52, '#082634');
    background.addColorStop(1, '#0b3a4a');
    ctx.fillStyle = background;
    ctx.fillRect(0, 0, width, height);

    ctx.strokeStyle = 'rgba(103,232,249,0.055)';
    ctx.lineWidth = 1;
    for (let x = 0; x < width; x += 42) {
        ctx.beginPath();
        ctx.moveTo(x, 0);
        ctx.lineTo(x, height);
        ctx.stroke();
    }
    for (let y = 0; y < height; y += 42) {
        ctx.beginPath();
        ctx.moveTo(0, y);
        ctx.lineTo(width, y);
        ctx.stroke();
    }

    ctx.fillStyle = 'rgba(2,10,15,0.68)';
    ctx.fillRect(0, 0, width, 62);
    ctx.fillStyle = '#f0f9ff';
    ctx.font = '800 26px "Segoe UI", Arial, sans-serif';
    ctx.fillText('FIXIT', 26, 41);
    ctx.fillStyle = 'rgba(103,232,249,0.8)';
    ctx.font = '600 12px "Segoe UI", Arial, sans-serif';
    ctx.fillText('AKSI 3D', 112, 40);
    ctx.textAlign = 'right';
    ctx.fillStyle = accent;
    ctx.font = '700 13px "Segoe UI", Arial, sans-serif';
    ctx.fillText(after ? 'SESUDAH' : 'SEBELUM', width - 28, 39);
    ctx.textAlign = 'left';

    ctx.fillStyle = '#f0f9ff';
    ctx.font = '700 34px "Segoe UI", Arial, sans-serif';
    ctx.fillText(meta.label, 34, 118);
    ctx.fillStyle = 'rgba(224,242,246,0.58)';
    ctx.font = '500 16px "Segoe UI", Arial, sans-serif';
    wrapText(ctx, meta.detail, 34, 148, width - 68, 22, 2);

    const panelX = 34;
    const panelY = 196;
    const panelW = width - 68;
    const panelH = 300;
    roundRect(ctx, panelX, panelY, panelW, panelH, 20);
    ctx.fillStyle = 'rgba(6,24,33,0.78)';
    ctx.fill();
    ctx.strokeStyle = 'rgba(103,232,249,0.16)';
    ctx.lineWidth = 2;
    ctx.stroke();

    drawThemeIcon(ctx, theme, panelX + 78, panelY + 126, 92, after, accent);

    ctx.fillStyle = '#e0f2fe';
    ctx.font = '700 22px "Segoe UI", Arial, sans-serif';
    ctx.fillText(data.title, panelX + 150, panelY + 52);

    const rowX = panelX + 150;
    const rowW = panelW - 184;
    data.rows.forEach((row, index) => {
        const y = panelY + 86 + index * 92;
        const value = after ? row[2] : row[1];
        const pct = after ? row[4] : row[3];
        ctx.fillStyle = 'rgba(224,242,246,0.62)';
        ctx.font = '600 14px "Segoe UI", Arial, sans-serif';
        ctx.fillText(row[0], rowX, y);
        ctx.textAlign = 'right';
        ctx.fillStyle = after ? GREEN_HEX : '#f0f9ff';
        ctx.font = '700 16px "Segoe UI", Arial, sans-serif';
        ctx.fillText(value, rowX + rowW, y);
        ctx.textAlign = 'left';
        roundRect(ctx, rowX, y + 12, rowW, 10, 5);
        ctx.fillStyle = 'rgba(224,242,246,0.1)';
        ctx.fill();
        roundRect(ctx, rowX, y + 12, Math.max(10, rowW * clamp01(pct)), 10, 5);
        ctx.fillStyle = after ? GREEN_HEX : accent;
        ctx.fill();
    });

    ctx.fillStyle = 'rgba(2,10,15,0.58)';
    ctx.fillRect(0, height - 44, width, 44);
    ctx.fillStyle = 'rgba(224,242,246,0.42)';
    ctx.font = '500 13px "Segoe UI", Arial, sans-serif';
    ctx.fillText('FIXIT  •  Animasi langkah solusi  •  Data lokal', 26, height - 17);
    ctx.textAlign = 'right';
    ctx.fillStyle = accent;
    ctx.fillText(after ? 'SELESAI' : 'BERJALAN', width - 26, height - 17);
    ctx.textAlign = 'left';
}

function drawThemeIcon(ctx, theme, cx, cy, size, after, accent) {
    const s = size / 2;
    ctx.save();
    ctx.translate(cx, cy);
    ctx.strokeStyle = accent;
    ctx.fillStyle = accent;
    ctx.lineWidth = 4;
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';

    if (theme === 'tabs') {
        for (let i = 0; i < 3; i++) {
            roundRect(ctx, -s + i * 12, -s + i * 14, s * 1.5, s * 0.55, 8);
            ctx.fillStyle = i === (after ? 1 : 0) ? accent : 'rgba(224,242,246,0.16)';
            ctx.fill();
            ctx.strokeStyle = 'rgba(224,242,246,0.35)';
            ctx.stroke();
        }
    } else if (theme === 'bin') {
        ctx.beginPath();
        ctx.moveTo(-s * 0.65, -s * 0.5);
        ctx.lineTo(s * 0.65, -s * 0.5);
        ctx.lineTo(s * 0.48, s * 0.7);
        ctx.lineTo(-s * 0.48, s * 0.7);
        ctx.closePath();
        ctx.stroke();
        ctx.fillStyle = 'rgba(103,232,249,0.12)';
        ctx.fill();
        ctx.beginPath();
        ctx.moveTo(-s * 0.8, -s * 0.62);
        ctx.lineTo(s * 0.8, -s * 0.62);
        ctx.stroke();
        ctx.strokeRect(-s * 0.25, -s * 0.85, s * 0.5, s * 0.16);
        if (!after) {
            for (let i = 0; i < 4; i++) {
                ctx.fillStyle = 'rgba(224,242,246,0.35)';
                ctx.fillRect(-s * 0.35 + i * 18, -s * 0.35, 13, 22);
            }
        }
    } else if (theme === 'storage') {
        ctx.beginPath();
        ctx.ellipse(0, -s * 0.45, s * 0.75, s * 0.24, 0, 0, Math.PI * 2);
        ctx.stroke();
        ctx.beginPath();
        ctx.moveTo(-s * 0.75, -s * 0.45);
        ctx.lineTo(-s * 0.75, s * 0.45);
        ctx.ellipse(0, s * 0.45, s * 0.75, s * 0.24, 0, Math.PI, 0, true);
        ctx.lineTo(s * 0.75, -s * 0.45);
        ctx.stroke();
        ctx.fillStyle = after ? 'rgba(52,211,153,0.28)' : 'rgba(245,158,11,0.28)';
        ctx.fillRect(-s * 0.55, -s * 0.2, s * 1.1, s * 0.22);
    } else if (theme === 'security') {
        ctx.beginPath();
        ctx.moveTo(0, -s * 0.85);
        ctx.lineTo(s * 0.72, -s * 0.48);
        ctx.lineTo(s * 0.55, s * 0.35);
        ctx.lineTo(0, s * 0.82);
        ctx.lineTo(-s * 0.55, s * 0.35);
        ctx.lineTo(-s * 0.72, -s * 0.48);
        ctx.closePath();
        ctx.stroke();
        ctx.fillStyle = after ? 'rgba(52,211,153,0.2)' : 'rgba(245,158,11,0.16)';
        ctx.fill();
        if (after) {
            ctx.beginPath();
            ctx.moveTo(-s * 0.25, 0);
            ctx.lineTo(-s * 0.02, s * 0.24);
            ctx.lineTo(s * 0.34, -s * 0.22);
            ctx.stroke();
        }
    } else if (theme === 'extensions') {
        for (let i = 0; i < 3; i++) {
            roundRect(ctx, -s * 0.8 + i * 22, -s * 0.35 + i * 16, s * 0.62, s * 0.62, 8);
            ctx.fillStyle = i < (after ? 1 : 3) && !after ? 'rgba(245,158,11,0.2)' : 'rgba(224,242,246,0.08)';
            ctx.fill();
            ctx.strokeStyle = after ? 'rgba(224,242,246,0.2)' : accent;
            ctx.stroke();
        }
    } else if (theme === 'network') {
        for (let i = 0; i < 3; i++) {
            ctx.beginPath();
            ctx.arc(0, s * 0.55, s * (0.32 + i * 0.24), Math.PI * 1.22, Math.PI * 1.78);
            ctx.strokeStyle = i < (after ? 3 : 1) ? accent : 'rgba(224,242,246,0.18)';
            ctx.stroke();
        }
        ctx.beginPath();
        ctx.arc(0, s * 0.55, 5, 0, Math.PI * 2);
        ctx.fill();
    } else if (theme === 'driver' || theme === 'update') {
        ctx.beginPath();
        ctx.arc(0, 0, s * 0.42, 0, Math.PI * 2);
        ctx.stroke();
        for (let i = 0; i < 8; i++) {
            const angle = (i / 8) * Math.PI * 2;
            ctx.beginPath();
            ctx.moveTo(Math.cos(angle) * s * 0.5, Math.sin(angle) * s * 0.5);
            ctx.lineTo(Math.cos(angle) * s * 0.7, Math.sin(angle) * s * 0.7);
            ctx.stroke();
        }
        ctx.beginPath();
        ctx.arc(0, 0, s * 0.18, 0, Math.PI * 2);
        ctx.fillStyle = after ? GREEN_HEX : accent;
        ctx.fill();
    } else if (theme === 'usb') {
        roundRect(ctx, -s * 0.7, -s * 0.25, s * 1.05, s * 0.5, 8);
        ctx.fillStyle = 'rgba(103,232,249,0.16)';
        ctx.fill();
        ctx.stroke();
        ctx.strokeRect(s * 0.35, -s * 0.16, s * 0.35, s * 0.32);
        ctx.beginPath();
        ctx.moveTo(-s * 0.4, 0);
        ctx.lineTo(s * 0.05, 0);
        ctx.stroke();
    } else if (theme === 'recovery' || theme === 'install') {
        ctx.beginPath();
        ctx.arc(0, 0, s * 0.72, -Math.PI / 2, -Math.PI / 2 + Math.PI * 2 * (after ? 1 : 0.35));
        ctx.stroke();
        ctx.fillStyle = after ? GREEN_HEX : 'rgba(224,242,246,0.7)';
        ctx.font = '800 28px "Segoe UI", Arial, sans-serif';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(after ? 'OK' : '…', 0, 2);
    } else if (theme === 'startup') {
        for (let i = 0; i < 3; i++) {
            roundRect(ctx, -s * 0.75, -s * 0.55 + i * 30, s * 1.5, s * 0.26, 9);
            ctx.fillStyle = 'rgba(224,242,246,0.09)';
            ctx.fill();
            ctx.strokeStyle = 'rgba(224,242,246,0.22)';
            ctx.stroke();
            const on = i < (after ? 1 : 3);
            ctx.beginPath();
            ctx.arc(on ? s * 0.45 : -s * 0.45, -s * 0.42 + i * 30, 7, 0, Math.PI * 2);
            ctx.fillStyle = on ? GREEN_HEX : 'rgba(224,242,246,0.25)';
            ctx.fill();
        }
    } else if (theme === 'save') {
        roundRect(ctx, -s * 0.55, -s * 0.72, s * 1.1, s * 1.44, 8);
        ctx.fillStyle = 'rgba(103,232,249,0.1)';
        ctx.fill();
        ctx.stroke();
        ctx.fillStyle = 'rgba(224,242,246,0.25)';
        ctx.fillRect(-s * 0.32, -s * 0.5, s * 0.64, s * 0.2);
        ctx.fillRect(-s * 0.32, 0, s * 0.64, s * 0.16);
        if (after) {
            ctx.beginPath();
            ctx.moveTo(-s * 0.2, s * 0.42);
            ctx.lineTo(0, s * 0.6);
            ctx.lineTo(s * 0.3, s * 0.28);
            ctx.strokeStyle = GREEN_HEX;
            ctx.lineWidth = 6;
            ctx.stroke();
        }
    } else if (theme === 'display') {
        roundRect(ctx, -s * 0.8, -s * 0.62, s * 1.6, s * 1.02, 8);
        ctx.stroke();
        ctx.fillStyle = 'rgba(103,232,249,0.12)';
        ctx.fill();
        ctx.beginPath();
        ctx.moveTo(-s * 0.2, s * 0.4);
        ctx.lineTo(s * 0.2, s * 0.4);
        ctx.moveTo(0, s * 0.4);
        ctx.lineTo(0, s * 0.62);
        ctx.moveTo(-s * 0.4, s * 0.68);
        ctx.lineTo(s * 0.4, s * 0.68);
        ctx.stroke();
    } else if (theme === 'power' || theme === 'battery') {
        roundRect(ctx, -s * 0.7, -s * 0.38, s * 1.35, s * 0.76, 8);
        ctx.stroke();
        ctx.fillStyle = after ? 'rgba(52,211,153,0.32)' : 'rgba(103,232,249,0.2)';
        ctx.fillRect(-s * 0.55, -s * 0.22, s * 1.05 * (after ? 1 : 0.7), s * 0.44);
        ctx.fillStyle = accent;
        ctx.fillRect(s * 0.68, -s * 0.16, s * 0.14, s * 0.32);
    } else if (theme === 'ram') {
        roundRect(ctx, -s * 0.85, -s * 0.24, s * 1.5, s * 0.48, 6);
        ctx.fillStyle = 'rgba(52,211,153,0.22)';
        ctx.fill();
        ctx.stroke();
        ctx.fillStyle = 'rgba(199,162,75,0.9)';
        ctx.fillRect(-s * 0.85, -s * 0.12, s * 0.16, s * 0.24);
        for (let i = 0; i < 5; i++) {
            ctx.fillStyle = 'rgba(7,11,15,0.8)';
            ctx.fillRect(-s * 0.48 + i * 22, -s * 0.1, 14, 22);
        }
    } else if (theme === 'cooling') {
        ctx.beginPath();
        ctx.arc(0, 0, s * 0.72, 0, Math.PI * 2);
        ctx.stroke();
        for (let i = 0; i < 6; i++) {
            const angle = (i / 6) * Math.PI * 2;
            ctx.save();
            ctx.rotate(angle);
            ctx.beginPath();
            ctx.ellipse(s * 0.34, 0, s * 0.24, s * 0.1, 0, 0, Math.PI * 2);
            ctx.fillStyle = 'rgba(103,232,249,0.22)';
            ctx.fill();
            ctx.stroke();
            ctx.restore();
        }
        ctx.beginPath();
        ctx.arc(0, 0, s * 0.14, 0, Math.PI * 2);
        ctx.fill();
    } else if (theme === 'keyboard') {
        roundRect(ctx, -s * 0.85, -s * 0.45, s * 1.7, s * 0.9, 8);
        ctx.stroke();
        for (let row = 0; row < 3; row++) {
            for (let col = 0; col < 6; col++) {
                ctx.fillStyle = 'rgba(224,242,246,0.16)';
                ctx.fillRect(-s * 0.68 + col * 22, -s * 0.32 + row * 22, 16, 16);
            }
        }
    } else {
        ctx.beginPath();
        ctx.moveTo(0, -s * 0.78);
        ctx.lineTo(s * 0.72, s * 0.58);
        ctx.lineTo(-s * 0.72, s * 0.58);
        ctx.closePath();
        ctx.fillStyle = 'rgba(245,158,11,0.18)';
        ctx.fill();
        ctx.stroke();
        ctx.fillStyle = WARN_HEX;
        ctx.font = '800 44px "Segoe UI", Arial, sans-serif';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText('!', 0, s * 0.12);
    }

    ctx.restore();
}

function baseAction(viewer, key, config) {
    const group = config.group || new THREE.Group();
    group.visible = false;
    return {
        key,
        group,
        parent: config.parent || 'laptop',
        view: config.view || null,
        camera: config.camera || null,
        partKey: config.partKey || null,
        duration: config.duration || 2.1,
        enter: config.enter || (() => {}),
        update: config.update || (() => {}),
        exit: config.exit || (() => {}),
        finish: () => {
            if (config.update) {
                config.update(1, 0.016);
            }
            if (config.finish) {
                config.finish();
            }
        },
        reset: () => {
            if (config.enter) {
                config.enter();
            }
        },
    };
}

function controlPart(viewer, key) {
    const group = viewer.parts ? viewer.parts.get(key) : null;
    if (!group) {
        return null;
    }
    viewer.actionPartKey = key;
    const base = viewer.mode === 'internal' && viewer.activeKey === key
        ? group.userData.explode.clone()
        : group.userData.home.clone();
    return {
        group,
        base,
        start: group.position.clone(),
        scale: group.scale.clone(),
        rotation: group.rotation.clone(),
    };
}

function restorePart(viewer, control, key, base = true) {
    if (control) {
        if (base) {
            control.group.position.copy(control.base);
        }
        control.group.scale.copy(control.scale);
        control.group.rotation.copy(control.rotation);
    }
    if (viewer.actionPartKey === key) {
        viewer.actionPartKey = null;
    }
}

function statusCard(parent, key, symbol, position, options = {}) {
    const meta = metaFor(key);
    return addCard(parent, meta.label, symbol, options.color || ACCENT_HEX, position, {
        width: options.width || 1.45,
        subtext: options.subtext || meta.detail.slice(0, 46),
    });
}

function chargerBuilder(viewer, key) {
    const group = new THREE.Group();
    const adapter = viewer.adapterGroup || null;
    const adapterBase = adapter ? adapter.position.clone() : null;
    const adapterRotation = adapter ? adapter.rotation.clone() : null;
    const battery = viewer.parts ? viewer.parts.get('baterai') : null;
    const batteryControl = key === 'lepas_charger_baterai' ? controlPart(viewer, 'baterai') : null;
    const isInternal = key === 'lepas_charger_baterai' || key === 'charger_resmi';
    const isPort = key === 'cek_port_daya';
    const isCek = key === 'cek_charger';
    const isGanti = key === 'ganti_charger';
    const isDrain = key === 'power_drain';
    const isLepas = key === 'lepas_charger' || key === 'lepas_charger_baterai';
    const isResmi = key === 'charger_resmi';

    const card = statusCard(group, key, isPort ? 'PORT' : isDrain ? 'PWR' : 'AC',
        isInternal ? [0.9, -0.88, 0.55] : isPort ? [-1.5, 0.62, 0.5] : [-2.5, 0.8, 0.85],
        { color: isPort || isDrain ? WARN_HEX : ACCENT_HEX });

    const ringPosition = viewer.parts && viewer.parts.get('daya')
        ? viewer.parts.get('daya').userData.anchorOverride || new THREE.Vector3(-1.72, 0.04, -0.65)
        : new THREE.Vector3(-1.72, 0.04, -0.65);
    const ring = addRing(group, isPort ? WARN : ACCENT, [ringPosition.x, ringPosition.y + 0.08, ringPosition.z], 0.22, [0, Math.PI / 2, 0], 0.55);

    let replacement = null;
    if (isGanti) {
        replacement = new THREE.Group();
        group.add(replacement);
        box(replacement, 0.75, 0.24, 0.45, std(0x1e293b), [0, 0, 0]);
        box(replacement, 0.6, 0.035, 0.34, std(0x94a3b8, { metalness: 0.6, roughness: 0.35 }), [0, 0.13, 0]);
        mesh(replacement, new THREE.SphereGeometry(0.022, 12, 10), basic(GREEN), [0, 0.15, 0.21]);
        const curve = new THREE.CatmullRomCurve3([
            new THREE.Vector3(0, 0.07, -0.1),
            new THREE.Vector3(0.35, -0.02, -0.45),
            new THREE.Vector3(0.85, -0.02, -0.65),
            new THREE.Vector3(1.1, 0.03, -0.65),
        ]);
        mesh(replacement, new THREE.TubeGeometry(curve, 20, 0.022, 8, false), std(0x0f172a, { roughness: 0.82 }), [0, 0, 0]);
        statusCard(replacement, key, 'AC', [0, 0.55, 0.55], { color: GREEN_HEX, subtext: 'Unit pengganti normal' });
    }

    let official = null;
    if (isResmi) {
        official = new THREE.Group();
        official.position.set(0.9, -0.55, 0.7);
        group.add(official);
        box(official, 0.5, 0.18, 0.3, std(0x1e293b), [0, 0, 0]);
        box(official, 0.4, 0.03, 0.2, std(0x94a3b8, { metalness: 0.7, roughness: 0.3 }), [0, 0.11, 0]);
        mesh(official, new THREE.SphereGeometry(0.02, 10, 8), basic(GREEN), [0.15, 0.12, 0.08]);
        cylinder(official, 0.035, 0.035, 0.16, 10, std(0x94a3b8, { metalness: 0.8 }), [0.34, 0, 0], [0, 0, Math.PI / 2]);
        statusCard(official, key, '19V', [0, 0.5, 0], { color: GREEN_HEX, subtext: 'Tegangan sesuai spesifikasi' });
    }

    const enter = () => {
        if (adapter) {
            adapter.position.copy(adapterBase);
            adapter.rotation.copy(adapterRotation);
            adapter.visible = !isResmi && !isPort;
            if (isLepas || isCek || isGanti || isDrain) {
                adapter.visible = true;
            }
        }
        if (batteryControl) {
            batteryControl.group.position.copy(batteryControl.start);
            batteryControl.group.scale.copy(batteryControl.scale);
        }
        if (replacement) {
            replacement.visible = false;
            replacement.position.set(-3.7, -0.69, 0.95);
        }
        if (official) {
            official.visible = true;
            official.position.set(0.9, -0.55, 0.7);
        }
        ring.material.opacity = 0.55;
    };

    const update = (t, dt) => {
        if (adapter) {
            const pull = isGanti ? 1.05 : 0.62;
            if (isLepas || isCek || isDrain || isGanti) {
                const p = easeOut(phase(t, 0.08, 0.72));
                adapter.position.x = adapterBase.x - pull * p;
                adapter.position.y = adapterBase.y + 0.06 * Math.sin(Math.PI * p);
                adapter.rotation.z = adapterRotation.z + 0.08 * p;
            }
            if (isCek) {
                adapter.position.x += Math.sin(t * Math.PI * 8) * 0.035 * (1 - phase(t, 0.78, 1));
            }
            if (isDrain && t > 0.55) {
                adapter.position.x = adapterBase.x - 0.62 - 0.2 * easeOut(phase(t, 0.55, 0.9));
            }
        }
        if (batteryControl) {
            const p = easeOut(phase(t, 0.28, 0.82));
            batteryControl.group.position.copy(batteryControl.base);
            batteryControl.group.position.y -= 0.48 * p;
            batteryControl.group.position.z += 0.18 * p;
        }
        if (replacement) {
            replacement.visible = t > 0.52;
            replacement.position.x = -3.7 + 1.05 * easeOut(phase(t, 0.52, 1));
        }
        if (official) {
            official.position.y = -0.55 + 0.04 * Math.sin(t * Math.PI * 2);
            official.rotation.y = 0.16 * Math.sin(t * Math.PI * 2);
        }
        const pulse = 0.5 + 0.5 * Math.sin(t * Math.PI * 8);
        ring.material.opacity = 0.25 + 0.45 * pulse;
        ring.scale.setScalar(0.9 + 0.12 * pulse);
        if (isDrain) {
            ring.position.x = 1.54;
            ring.position.y = 0.2;
            ring.position.z = -0.86;
            ring.rotation.set(Math.PI / 2, 0, 0);
        } else {
            ring.position.set(ringPosition.x, ringPosition.y + 0.08, ringPosition.z);
            ring.rotation.set(0, Math.PI / 2, 0);
        }
        card.group.position.y = card.group.position.y + 0.0;
        card.group.scale.setScalar(1 + 0.02 * Math.sin(t * Math.PI * 2));
    };

    const exit = () => {
        if (adapter) {
            adapter.position.copy(adapterBase);
            adapter.rotation.copy(adapterRotation);
            adapter.visible = viewer.mode !== 'internal';
            if (isPort) {
                adapter.visible = viewer.mode !== 'internal';
            }
        }
        restorePart(viewer, batteryControl, 'baterai');
    };

    return baseAction(viewer, key, {
        group,
        parent: 'laptop',
        view: key === 'lepas_charger_baterai' ? 'internal' : null,
        camera: key === 'lepas_charger_baterai'
            ? { pos: [4.6, -2.2, 5.4], target: [0, 0.8, 0.15] }
            : isPort
                ? { pos: [-5.2, 2.1, 3.6], target: [-1.3, 0.85, 0.0] }
                : null,
        duration: key === 'lepas_charger_baterai' ? 2.5 : 2.15,
        partKey: batteryControl ? 'baterai' : null,
        enter,
        update,
        exit,
    });
}

function batteryBuilder(viewer, key) {
    const group = new THREE.Group();
    const control = controlPart(viewer, 'baterai');
    const isSwell = key === 'baterai_kembung';
    const isReplace = key === 'ganti_baterai';
    const isCal = key === 'kalibrasi_baterai';
    const card = statusCard(group, key, isSwell ? '!' : isReplace ? 'BAT' : 'CAL',
        [0.95, -0.86, 0.55],
        { color: isSwell ? WARN_HEX : GREEN_HEX });
    const ring = isSwell && control
        ? addRing(group, RED, [0, 0.1, 0.6], 0.55, [Math.PI / 2, 0, 0], 0.7)
        : null;
    const bar = isCal ? addProgressBar(group, [0.85, -1.08, 0.6], 1.2, ACCENT_HEX) : null;
    const barCard = isCal ? addCard(group, 'Kalibrasi 100%', 'BAT', ACCENT_HEX, [0.85, -0.9, 0.6], { width: 1.15 }) : null;

    const enter = () => {
        if (control) {
            control.group.position.copy(control.start);
            control.group.scale.copy(control.scale);
        }
        if (bar) {
            bar.set(1);
        }
    };

    const update = (t, dt) => {
        if (control) {
            if (isSwell) {
                const s = 1 + 0.055 * Math.sin(Math.PI * phase(t, 0.18, 0.78));
                control.group.scale.set(control.scale.x * s, control.scale.y * (1 + 0.03 * Math.sin(Math.PI * t)), control.scale.z * s);
            } else if (isReplace) {
                const out = easeOut(phase(t, 0.08, 0.52));
                const back = easeOut(phase(t, 0.62, 1));
                control.group.position.copy(control.base);
                control.group.position.y -= 0.5 * out;
                control.group.position.z += 0.22 * out;
                control.group.position.y += 0.5 * back;
                control.group.position.z -= 0.22 * back;
            }
        }
        if (ring) {
            if (control) {
                ring.position.set(control.group.position.x, control.group.position.y + 0.3, control.group.position.z + 0.25);
            }
            const pulse = 0.5 + 0.5 * Math.sin(t * Math.PI * 7);
            ring.material.opacity = 0.3 + 0.45 * pulse;
            ring.scale.setScalar(1 + 0.1 * pulse);
        }
        if (bar) {
            const p = t < 0.5
                ? 1 - easeInOut(phase(t, 0.12, 0.5))
                : easeInOut(phase(t, 0.55, 0.95));
            bar.set(p);
            bar.fill.material.color.setHex(p < 0.2 ? WARN : ACCENT);
        }
        if (barCard) {
            barCard.group.scale.setScalar(1 + 0.02 * Math.sin(t * Math.PI * 2));
        }
    };

    const exit = () => {
        restorePart(viewer, control, 'baterai');
    };

    return baseAction(viewer, key, {
        group,
        parent: 'laptop',
        duration: isReplace ? 2.4 : 2.25,
        partKey: control ? 'baterai' : null,
        enter,
        update,
        exit,
    });
}

function ramBuilder(viewer, key) {
    const group = new THREE.Group();
    const control = controlPart(viewer, 'ram');
    const isTest = key === 'uji_ram';
    const isAdd = key === 'pasang_ram' || key === 'tambah_ram';
    const card = statusCard(group, key, isTest ? 'TEST' : 'RAM',
        [1.15, -0.86, 0.5],
        { color: isTest ? WARN_HEX : ACCENT_HEX });
    let newStick = null;
    if (isAdd) {
        newStick = new THREE.Group();
        group.add(newStick);
        box(newStick, 1.3, 0.03, 0.13, std(0x1f5a3e, { roughness: 0.66, metalness: 0.18 }), [0, 0, 0]);
        box(newStick, 0.06, 0.02, 0.11, std(0xc7a24b, { metalness: 0.9, roughness: 0.25 }), [-0.62, 0, 0]);
        for (let i = 0; i < 5; i++) {
            box(newStick, 0.12, 0.012, 0.085, std(0x070b0f), [-0.25 + i * 0.18, 0.02, 0]);
        }
    }
    const labels = isTest
        ? [
            addCard(group, 'Modul A', 'A', GREEN_HEX, [0.15, -0.95, 0.9], { width: 0.85 }),
            addCard(group, 'Modul B', 'B', WARN_HEX, [1.15, -0.95, 0.9], { width: 0.85 }),
        ]
        : [];

    const enter = () => {
        if (control) {
            control.group.position.copy(control.start);
            control.group.scale.copy(control.scale);
        }
        if (newStick) {
            newStick.visible = false;
            newStick.position.set(1.95, -0.12, -0.12);
        }
        labels.forEach((label) => {
            label.material.opacity = 1;
        });
    };

    const update = (t, dt) => {
        if (control) {
            const out = 0.34 * easeOut(phase(t, 0.08, 0.45));
            const back = 0.34 * easeOut(phase(t, 0.58, 0.94));
            control.group.position.copy(control.base);
            control.group.position.y -= out;
            control.group.position.y += back;
        }
        if (newStick) {
            const p = easeOut(phase(t, 0.42, 0.9));
            newStick.visible = p > 0;
            newStick.position.set(1.95 - 1.4 * p, -0.12, -0.12);
        }
        labels.forEach((label, index) => {
            const pulse = 0.45 + 0.55 * Math.pow(Math.sin(t * Math.PI * 4 + index * Math.PI / 2), 2);
            label.material.opacity = pulse;
        });
        card.group.scale.setScalar(1 + 0.02 * Math.sin(t * Math.PI * 2));
    };

    const exit = () => {
        restorePart(viewer, control, 'ram');
    };

    return baseAction(viewer, key, {
        group,
        parent: 'laptop',
        camera: { pos: [4.4, -2.2, 4.2], target: [0.5, 0.78, -0.35] },
        duration: 2.25,
        partKey: control ? 'ram' : null,
        enter,
        update,
        exit,
    });
}

function storageBuilder(viewer, key) {
    const group = new THREE.Group();
    const isReplace = key === 'ganti_drive';
    const isBackup = key === 'backup_data';
    const isMove = key === 'pindah_data';
    const isBin = key === 'kosongkan_recycle_bin' || key === 'hapus_file_besar';
    const isFree = key === 'ruang_kosong';
    const control = isReplace ? controlPart(viewer, 'penyimpanan') : null;

    let newDrive = null;
    if (isReplace) {
        newDrive = new THREE.Group();
        group.add(newDrive);
        box(newDrive, 1.18, 0.03, 0.16, std(0x1f5a3e, { roughness: 0.66, metalness: 0.18 }), [0, 0, 0]);
        box(newDrive, 0.06, 0.02, 0.14, std(0xc7a24b, { metalness: 0.9, roughness: 0.25 }), [-0.6, 0, 0]);
        for (let i = 0; i < 4; i++) {
            box(newDrive, 0.18, 0.012, 0.11, std(0x070b0f), [-0.25 + i * 0.24, 0.02, 0]);
        }
    }

    let bin = null;
    let files = [];
    let card = null;
    let bar = null;
    let cloud = null;
    let drive = null;

    if (isReplace) {
        card = statusCard(group, key, 'SSD', [-1.05, -0.9, 0.2], { color: ACCENT_HEX, subtext: 'Drive baru terpasang' });
    } else if (isBackup) {
        drive = makeExternalDrive(group, [2.5, 0, 0.5], 'Backup drive', GREEN_HEX);
        card = statusCard(group, key, 'SSD', [1.45, 1.9, 0.8], { color: ACCENT_HEX, subtext: 'Salin data ke media eksternal' });
        bar = addProgressBar(group, [1.45, 1.58, 0.8], 1.3, ACCENT_HEX);
        for (let i = 0; i < 6; i++) {
            const file = addFile(group, `Data ${i + 1}`, ACCENT_HEX, [0.1 + (i % 3) * 0.28, 1.5 - Math.floor(i / 3) * 0.25, 0.2]);
            files.push({ item: file, start: file.group.position.clone(), target: new THREE.Vector3(2.5, 0.62, 0.5), delay: i * 0.06 });
        }
    } else if (isMove) {
        cloud = makeCloud(group, [1.85, 0.85, 1.0]);
        card = statusCard(group, key, '↑', [0, 1.78, 1.0], { color: ACCENT_HEX, subtext: 'Pindahkan ke cloud atau drive eksternal' });
        bar = addProgressBar(group, [0.2, 1.45, 1.0], 1.25, ACCENT_HEX);
        for (let i = 0; i < 5; i++) {
            const file = addFile(group, `Data ${i + 1}`, ACCENT_HEX, [-1.35 + i * 0.18, 1.15 + (i % 2) * 0.12, 1.0]);
            files.push({ item: file, start: file.group.position.clone(), target: new THREE.Vector3(1.85, 1.05, 1.0), delay: i * 0.07 });
        }
    } else if (isBin) {
        bin = makeTrashBin(group, [1.55, 0.12, 1.0]);
        card = statusCard(group, key, 'BIN', [-0.95, 1.58, 1.0], { color: GREEN_HEX, subtext: isBin ? 'Berkas tidak diperlukan' : 'Bebaskan ruang penyimpanan' });
        const count = key === 'hapus_file_besar' ? 3 : 5;
        for (let i = 0; i < count; i++) {
            const file = addFile(group, key === 'hapus_file_besar' ? `File besar ${i + 1}` : `Berkas ${i + 1}`, i % 2 ? WARN_HEX : ACCENT_HEX, [0.05 + i * 0.18, 1.25 + (i % 2) * 0.12, 1.0], key === 'hapus_file_besar' ? 0.86 : 0.7);
            files.push({ item: file, start: file.group.position.clone(), target: new THREE.Vector3(1.55, 0.58, 1.0), delay: i * 0.09 });
        }
        if (key === 'hapus_file_besar') {
            bar = addProgressBar(group, [-1.2, 0.75, 1.0], 1.25, WARN_HEX);
        }
    } else if (isFree) {
        card = statusCard(group, key, '15%', [0, 1.55, 1.0], { color: GREEN_HEX, subtext: 'Sisakan minimal 15 persen ruang kosong' });
        bar = addProgressBar(group, [0, 1.12, 1.0], 1.8, ACCENT_HEX);
        addCard(group, 'Ruang kosong', 'SSD', GREEN_HEX, [0, 0.78, 1.0], { width: 1.3, subtext: 'Target 15%' });
    }

    const enter = () => {
        if (control) {
            control.group.position.copy(control.start);
            control.group.scale.copy(control.scale);
        }
        if (newDrive) {
            newDrive.visible = false;
            newDrive.position.set(-2.2, -0.15, -0.5);
        }
        if (bin) {
            bin.lid.rotation.x = 0;
        }
        files.forEach((file) => {
            file.item.group.position.copy(file.start);
            file.item.group.scale.setScalar(1);
            file.item.material.opacity = 1;
            if (file.item.glowMaterial) {
                file.item.glowMaterial.opacity = 0.3;
            }
        });
        if (bar) {
            bar.set(isFree ? 0.04 : isBin && key === 'hapus_file_besar' ? 0.96 : 0.04);
        }
    };

    const update = (t, dt) => {
        if (control) {
            const out = 0.42 * easeOut(phase(t, 0.08, 0.5));
            const back = 0.42 * easeOut(phase(t, 0.58, 0.95));
            control.group.position.copy(control.base);
            control.group.position.y -= out;
            control.group.position.z += 0.12 * out;
            control.group.position.y += back;
            control.group.position.z -= 0.12 * back;
        }
        if (newDrive) {
            const p = easeOut(phase(t, 0.38, 0.9));
            newDrive.visible = p > 0;
            newDrive.position.set(-2.2 + 1.45 * p, -0.15, -0.5);
        }
        if (bin) {
            bin.lid.rotation.x = -0.9 * Math.sin(Math.PI * phase(t, 0.05, 0.95));
        }
        files.forEach((file, index) => {
            const p = easeInOut(phase(t, 0.18 + file.delay, 0.78 + file.delay));
            file.item.group.position.lerpVectors(file.start, file.target, p);
            const scale = p > 0.82 ? 1 - (p - 0.82) / 0.18 : 1;
            file.item.group.scale.setScalar(Math.max(0.02, scale));
            file.item.material.opacity = Math.max(0, scale);
            if (file.item.glowMaterial) {
                file.item.glowMaterial.opacity = 0.3 * Math.max(0, scale);
            }
        });
        if (bar) {
            if (isFree) {
                bar.set(0.04 + 0.28 * easeOut(phase(t, 0.2, 0.9)));
            } else if (isBin && key === 'hapus_file_besar') {
                bar.set(0.96 - 0.28 * easeOut(phase(t, 0.25, 0.9)));
            } else {
                bar.set(easeOut(phase(t, 0.2, 0.9)));
            }
        }
        if (card) {
            card.group.scale.setScalar(1 + 0.02 * Math.sin(t * Math.PI * 2));
        }
    };

    const exit = () => {
        if (control) {
            restorePart(viewer, control, 'penyimpanan');
        }
    };

    return baseAction(viewer, key, {
        group,
        parent: isBackup ? 'scene' : isMove || isBin || isFree ? 'hologram' : 'laptop',
        view: isBackup ? 'device' : null,
        camera: isBackup ? { pos: [5.0, 3.4, 6.6], target: [0.5, 1.2, 0.2] } : null,
        duration: isReplace ? 2.3 : isFree ? 2.1 : 2.5,
        partKey: control ? 'penyimpanan' : null,
        enter,
        update,
        exit,
    });
}

function addArrow(parent, position, direction, color, length = 0.34) {
    const group = new THREE.Group();
    group.position.set(...position);
    group.rotation.y = direction;
    parent.add(group);
    box(group, 0.018, 0.018, length, basic(color, { opacity: 0.55 }), [0, 0, length / 2]);
    mesh(group, new THREE.ConeGeometry(0.045, 0.1, 8), basic(color, { opacity: 0.72 }), [0, 0, length + 0.05], [Math.PI / 2, 0, 0]);
    return group;
}

function coolingBuilder(viewer, key) {
    const group = new THREE.Group();
    const isVent = key === 'ventilasi';
    const isDust = key === 'bersihkan_debu';
    const isPad = key === 'cooling_pad';
    const isPaste = key === 'thermal_paste';

    let card = null;
    let dust = null;
    let brush = null;
    let pad = null;
    let bar = null;
    let tempCard = null;
    let syringe = null;
    let paste = null;
    const arrows = [];

    if (isVent) {
        const desk = plane(group, 4.4, 3.4, basic(0x0f172a, { opacity: 0.22 }), [0, -0.79, 0], [-Math.PI / 2, 0, 0]);
        desk.renderOrder = 0;
        for (const [x, z, dir] of [
            [-1.95, 0.8, -Math.PI / 2], [1.95, 0.8, Math.PI / 2],
            [-1.95, -0.8, -Math.PI / 2], [1.95, -0.8, Math.PI / 2],
            [-0.6, -1.5, 0], [0.6, -1.5, 0],
        ]) {
            arrows.push(addArrow(group, [x, -0.73, z], dir, ACCENT));
        }
        card = statusCard(group, key, 'AIR', [0.7, 1.55, 1.05], { color: ACCENT_HEX, subtext: 'Permukaan keras, ventilasi terbuka' });
    } else if (isDust) {
        dust = makeParticles(group, 90, 0x67e8f9, [1.23, -0.5, -0.88], [0.45, 0.22, 0.45], 0.55);
        brush = new THREE.Group();
        brush.position.set(1.25, -0.92, -0.75);
        group.add(brush);
        cylinder(brush, 0.026, 0.026, 0.4, 10, std(0x64748b, { metalness: 0.5 }), [0, 0.22, 0]);
        mesh(brush, new THREE.ConeGeometry(0.14, 0.2, 12), basic(0x67e8f9, { opacity: 0.55 }), [0, 0.02, 0]);
        card = statusCard(group, key, 'AIR', [1.15, -1.12, -0.72], { color: ACCENT_HEX, subtext: 'Udara bertekanan, kipas bersih' });
    } else if (isPad) {
        pad = makePad(group, [0, -0.16, 0]);
        card = statusCard(group, key, 'FAN', [0, 1.58, 1.12], { color: ACCENT_HEX, subtext: 'Aliran udara lebih stabil' });
        bar = addProgressBar(group, [1.95, 0.42, 0.9], 1.15, WARN_HEX);
        tempCard = addCard(group, 'Suhu 64°C', '°C', GREEN_HEX, [1.95, 0.7, 0.9], { width: 1.1 });
    } else if (isPaste) {
        syringe = new THREE.Group();
        syringe.position.set(0.12, -0.98, -0.52);
        group.add(syringe);
        cylinder(syringe, 0.055, 0.055, 0.46, 12, std(0x94a3b8, { metalness: 0.6, roughness: 0.3 }), [0, 0.23, 0]);
        cylinder(syringe, 0.02, 0.02, 0.2, 8, std(0xcbd5e1), [0, 0.56, 0]);
        mesh(syringe, new THREE.ConeGeometry(0.045, 0.12, 10), std(0x64748b), [0, -0.04, 0], [Math.PI, 0, 0]);
        paste = mesh(group, new THREE.SphereGeometry(0.08, 16, 10), basic(0xcbd5e1, { opacity: 0.85 }), [0.12, -0.07, -0.52]);
        paste.scale.y = 0.35;
        paste.visible = false;
        card = statusCard(group, key, 'TP', [0.85, -1.0, -0.5], { color: ACCENT_HEX, subtext: 'Pasta tipis dan merata' });
    }

    const enter = () => {
        if (dust) {
            dust.reset();
        }
        if (brush) {
            brush.position.set(1.25, -0.92, -0.75);
        }
        if (bar) {
            bar.set(0.92);
        }
        if (paste) {
            paste.visible = false;
        }
        if (syringe) {
            syringe.position.y = -0.98;
        }
        arrows.forEach((arrow, index) => {
            arrow.scale.setScalar(1);
            arrow.visible = true;
        });
    };

    const update = (t, dt) => {
        if (dust) {
            dust.update(dt);
            dust.material.opacity = 0.8 * (1 - 0.7 * phase(t, 0.3, 1));
            brush.position.x = 1.25 + Math.sin(t * Math.PI * 4) * 0.18;
            brush.position.z = -0.75 + Math.cos(t * Math.PI * 4) * 0.14;
        }
        arrows.forEach((arrow, index) => {
            const p = 0.5 + 0.5 * Math.sin(t * Math.PI * 4 + index);
            arrow.position.y = -0.73 + 0.03 * p;
            arrow.scale.setScalar(0.85 + 0.2 * p);
        });
        if (bar) {
            bar.set(0.92 - 0.37 * easeOut(phase(t, 0.2, 0.9)));
            bar.fill.material.color.setHex(GREEN);
        }
        if (tempCard) {
            tempCard.group.scale.setScalar(1 + 0.02 * Math.sin(t * Math.PI * 2));
        }
        if (syringe) {
            const p = easeInOut(phase(t, 0.1, 0.55));
            syringe.position.y = -0.98 + 0.8 * p;
            if (t > 0.55) {
                syringe.position.y = -0.18 - 0.12 * easeOut(phase(t, 0.55, 0.9));
            }
        }
        if (paste) {
            paste.visible = t > 0.58;
            paste.scale.set(
                0.8 + 0.2 * easeOut(phase(t, 0.58, 0.9)),
                0.35 + 0.1 * easeOut(phase(t, 0.58, 0.9)),
                0.8 + 0.2 * easeOut(phase(t, 0.58, 0.9))
            );
        }
    };

    return baseAction(viewer, key, {
        group,
        parent: 'laptop',
        view: isVent || isPad ? 'device' : null,
        camera: isVent
            ? { pos: [5.0, 3.4, 6.4], target: [0, 1.2, 0] }
            : isPad
                ? { pos: [4.8, 3.2, 6.4], target: [0, 1.15, 0] }
                : isPaste
                    ? { pos: [4.0, -2.2, 4.0], target: [0.4, 0.78, -0.5] }
                    : null,
        duration: 2.35,
        enter,
        update,
    });
}

const keyboardCache = { texture: null };

function keyboardTexture() {
    if (keyboardCache.texture) {
        return keyboardCache.texture;
    }
    const canvas = createCanvas(720, 280);
    const ctx = canvas.getContext('2d');
    ctx.fillStyle = '#0b1016';
    ctx.fillRect(0, 0, 720, 280);
    ctx.fillStyle = 'rgba(103,232,249,0.08)';
    ctx.fillRect(0, 0, 720, 44);
    const rows = [14, 14, 13, 12, 8];
    let y = 54;
    for (let r = 0; r < rows.length; r++) {
        const count = rows[r];
        const gap = 5;
        const keyW = (700 - gap * (count - 1)) / count;
        for (let c = 0; c < count; c++) {
            const x = 10 + c * (keyW + gap);
            const h = r === 4 ? 28 : 34;
            roundRect(ctx, x, y, keyW, h, 5);
            ctx.fillStyle = 'rgba(15,23,42,0.96)';
            ctx.fill();
            ctx.strokeStyle = 'rgba(103,232,249,0.16)';
            ctx.lineWidth = 1;
            ctx.stroke();
            if (r === 4 && c === 3) {
                ctx.fillStyle = 'rgba(103,232,249,0.18)';
                ctx.fillRect(x, y, keyW, h);
            }
        }
        y += (r === 4 ? 28 : 34) + 7;
    }
    keyboardCache.texture = finishTexture(canvas);
    return keyboardCache.texture;
}

function makeExternalKeyboard(parent, position) {
    const group = new THREE.Group();
    group.position.set(...position);
    group.rotation.y = -0.3;
    parent.add(group);
    box(group, 1.94, 0.06, 0.74, std(0x0f172a, { roughness: 0.82 }), [0, 0.03, 0]);
    plane(
        group,
        1.84,
        0.64,
        basic(0xffffff, { map: keyboardTexture(), opacity: 0.98 }),
        [0, 0.066, 0],
        [-Math.PI / 2, 0, 0]
    );
    mesh(group, new THREE.SphereGeometry(0.015, 8, 6), basic(GREEN), [0.84, 0.07, 0.28]);
    const card = addCard(group, 'Keyboard eksternal', 'USB', GREEN_HEX, [0, 0.5, 0], { width: 1.4 });
    return { group, card };
}

function displayBuilder(viewer, key) {
    const group = new THREE.Group();
    if (key === 'simpan_kerja') {
        const card = statusCard(group, key, 'SAVE', [1.5, 1.2, 0.55], {
            color: ACCENT_HEX,
            subtext: 'Simpan sebelum layar bermasalah',
        });
        const bar = addProgressBar(group, [1.5, 0.92, 0.55], 1.15, ACCENT_HEX);
        const check = addCard(group, 'Tersimpan', 'OK', GREEN_HEX, [1.5, 1.62, 0.55], { width: 0.95 });
        const enter = () => {
            bar.set(0);
            check.material.opacity = 0;
            if (check.glowMaterial) {
                check.glowMaterial.opacity = 0;
            }
        };
        const update = (t, dt) => {
            bar.set(easeOut(phase(t, 0.12, 0.86)));
            card.group.scale.setScalar(1 + 0.02 * Math.sin(t * Math.PI * 2));
            const appear = easeOut(phase(t, 0.78, 0.95));
            check.material.opacity = appear;
            if (check.glowMaterial) {
                check.glowMaterial.opacity = 0.3 * appear;
            }
            check.group.scale.setScalar(0.9 + 0.1 * appear);
        };
        return baseAction(viewer, key, {
            group,
            parent: 'laptop',
            duration: 2.05,
            enter,
            update,
        });
    }

    const monitor = makeMonitor(group, [2.4, 0, 0.2]);
    const cable = new THREE.CatmullRomCurve3([
        new THREE.Vector3(2.0, 0.1, 0.3),
        new THREE.Vector3(1.75, 0.42, 0.6),
        new THREE.Vector3(1.55, 0.82, 1.02),
    ]);
    const cableMesh = mesh(group, new THREE.TubeGeometry(cable, 24, 0.016, 8, false), std(0x0f172a, { roughness: 0.85 }), [0, 0, 0]);
    const card = statusCard(group, key, 'HDMI', [0.55, 2.25, 0.75], {
        color: ACCENT_HEX,
        subtext: 'Monitor eksternal menampilkan gambar',
    });
    const enter = () => {
        monitor.group.position.set(3.25, 0, 0.2);
        monitor.screen.material.opacity = 0.05;
        cableMesh.material.opacity = 0.25;
        cableMesh.material.transparent = true;
    };
    const update = (t, dt) => {
        const p = easeOut(phase(t, 0.08, 0.55));
        monitor.group.position.x = 3.25 - 0.85 * p;
        monitor.screen.material.opacity = 0.05 + 0.91 * easeOut(phase(t, 0.3, 0.88));
        monitor.card.group.scale.setScalar(1 + 0.02 * Math.sin(t * Math.PI * 2));
        cableMesh.material.opacity = 0.25 + 0.7 * easeOut(phase(t, 0.18, 0.6));
        card.group.scale.setScalar(1 + 0.02 * Math.sin(t * Math.PI * 2));
    };
    return baseAction(viewer, key, {
        group,
        parent: 'scene',
        duration: 2.25,
        enter,
        update,
    });
}

function keyboardBuilder(viewer, key) {
    const group = new THREE.Group();
    if (key === 'bersihkan_keyboard') {
        const dust = makeParticles(group, 70, 0x67e8f9, [0, 0.24, 0.25], [1.5, 0.08, 0.65], 0.4);
        const brush = new THREE.Group();
        brush.position.set(0, 0.34, 0.25);
        group.add(brush);
        cylinder(brush, 0.026, 0.026, 0.4, 10, std(0x64748b, { metalness: 0.5 }), [0, 0.22, 0]);
        mesh(brush, new THREE.ConeGeometry(0.13, 0.19, 12), basic(0x67e8f9, { opacity: 0.58 }), [0, 0.02, 0]);
        const card = statusCard(group, key, 'AIR', [0.1, 0.95, 0.95], {
            color: ACCENT_HEX,
            subtext: 'Bersihkan debu di sela tombol',
        });
        const enter = () => {
            dust.reset();
            brush.position.set(0, 0.34, 0.25);
        };
        const update = (t, dt) => {
            dust.update(dt);
            dust.material.opacity = 0.75 * (1 - 0.8 * phase(t, 0.35, 1));
            brush.position.x = Math.sin(t * Math.PI * 4) * 1.15;
            brush.position.z = 0.25 + Math.cos(t * Math.PI * 2) * 0.34;
            brush.position.y = 0.34 + 0.02 * Math.sin(t * Math.PI * 8);
            card.group.scale.setScalar(1 + 0.02 * Math.sin(t * Math.PI * 2));
        };
        return baseAction(viewer, key, {
            group,
            parent: 'laptop',
            duration: 2.35,
            enter,
            update,
        });
    }

    if (key === 'keyboard_eksternal') {
        const keyboard = makeExternalKeyboard(group, [0.5, 0.02, 1.9]);
        const cable = new THREE.CatmullRomCurve3([
            new THREE.Vector3(1.42, 0.07, 1.9),
            new THREE.Vector3(1.78, 0.16, 1.55),
            new THREE.Vector3(1.58, 0.82, 1.04),
        ]);
        const cableMesh = mesh(group, new THREE.TubeGeometry(cable, 22, 0.014, 8, false), std(0x0f172a, { roughness: 0.85 }), [0, 0, 0]);
        const enter = () => {
            keyboard.group.position.set(0.5, 0.02, 2.55);
            cableMesh.material.opacity = 0.2;
            cableMesh.material.transparent = true;
        };
        const update = (t, dt) => {
            const p = easeOut(phase(t, 0.08, 0.62));
            keyboard.group.position.z = 2.55 - 0.65 * p;
            cableMesh.material.opacity = 0.2 + 0.75 * easeOut(phase(t, 0.3, 0.82));
            keyboard.card.group.scale.setScalar(1 + 0.02 * Math.sin(t * Math.PI * 2));
        };
        return baseAction(viewer, key, {
            group,
            parent: 'scene',
            duration: 2.2,
            enter,
            update,
        });
    }

    if (key === 'cek_konektor_keyboard') {
        const ribbon = new THREE.Group();
        ribbon.position.set(0, -0.56, 0.12);
        group.add(ribbon);
        box(ribbon, 0.72, 0.02, 0.12, basic(0xf59e0b, { opacity: 0.7 }), [0, 0, 0]);
        box(ribbon, 0.08, 0.03, 0.14, std(0x94a3b8, { metalness: 0.7 }), [0.36, 0, 0]);
        const magnifier = torus(group, 0.2, 0.014, basic(WARN, { opacity: 0.8 }), [0, -0.52, 0.12], [Math.PI / 2, 0, 0]);
        const card = statusCard(group, key, 'KEY', [0.9, -0.98, 0.3], {
            color: WARN_HEX,
            subtext: 'Periksa konektor pita keyboard',
        });
        const update = (t, dt) => {
            magnifier.position.x = -0.35 + 0.7 * easeInOut(phase(t, 0.15, 0.85));
            magnifier.scale.setScalar(0.9 + 0.1 * Math.sin(t * Math.PI * 6));
            magnifier.material.opacity = 0.45 + 0.35 * Math.sin(t * Math.PI * 4) ** 2;
            card.group.scale.setScalar(1 + 0.02 * Math.sin(t * Math.PI * 2));
        };
        return baseAction(viewer, key, {
            group,
            parent: 'laptop',
            view: 'internal',
            camera: { pos: [4.2, -2.4, 4.8], target: [0, 0.8, 0.2] },
            duration: 2.2,
            update,
        });
    }

    const control = controlPart(viewer, 'keyboard');
    const card = statusCard(group, key, 'KEY', [0.2, 0.95, 0.75], {
        color: ACCENT_HEX,
        subtext: 'Ganti keyboard yang tidak merespons',
    });
    const check = addCard(group, 'Keyboard baru', 'OK', GREEN_HEX, [0.2, 1.48, 0.75], { width: 1.15 });
    const enter = () => {
        if (control) {
            control.group.position.copy(control.start);
            control.group.rotation.copy(control.rotation);
        }
        check.material.opacity = 0;
        if (check.glowMaterial) {
            check.glowMaterial.opacity = 0;
        }
    };
    const update = (t, dt) => {
        if (control) {
            const lift = 0.3 * Math.sin(Math.PI * phase(t, 0.1, 0.85));
            control.group.position.copy(control.base);
            control.group.position.y += lift;
            control.group.position.z += 0.07 * lift / 0.3;
            control.group.rotation.x = control.rotation.x + 0.12 * Math.sin(Math.PI * phase(t, 0.1, 0.85));
        }
        const appear = easeOut(phase(t, 0.62, 0.9));
        check.material.opacity = appear;
        if (check.glowMaterial) {
            check.glowMaterial.opacity = 0.3 * appear;
        }
        check.group.scale.setScalar(0.9 + 0.1 * appear);
        card.group.scale.setScalar(1 + 0.02 * Math.sin(t * Math.PI * 2));
    };
    const exit = () => {
        if (control) {
            restorePart(viewer, control, 'keyboard');
        }
    };
    return baseAction(viewer, key, {
        group,
        parent: 'laptop',
        duration: 2.35,
        partKey: control ? 'keyboard' : null,
        enter,
        update,
        exit,
    });
}

function portBuilder(viewer, key) {
    const group = new THREE.Group();
    if (key === 'driver_usb') {
        const card = statusCard(group, key, 'DRV', [0, 1.62, 1.0], {
            color: ACCENT_HEX,
            subtext: 'Pasang ulang driver USB resmi',
        });
        const bar = addProgressBar(group, [0, 1.28, 1.0], 1.4, ACCENT_HEX);
        const usb = makeUsb(group, ACCENT);
        usb.position.set(1.3, 1.05, 1.0);
        usb.rotation.y = 0.3;
        const enter = () => {
            bar.set(0);
            usb.position.set(1.3, 1.05, 1.0);
            usb.rotation.y = 0.3;
        };
        const update = (t, dt) => {
            bar.set(easeOut(phase(t, 0.1, 0.9)));
            usb.rotation.y = 0.3 + t * Math.PI * 1.6;
            usb.position.y = 1.05 + 0.06 * Math.sin(Math.PI * t);
            card.group.scale.setScalar(1 + 0.02 * Math.sin(t * Math.PI * 2));
        };
        return baseAction(viewer, key, { group, parent: 'hologram', duration: 2.3, enter, update });
    }
    const isOther = key === 'usb_port_lain';
    const usb = makeUsb(group, isOther ? ACCENT : WARN);
    const portOne = new THREE.Vector3(1.95, 0.03, 0.55);
    const portTwo = new THREE.Vector3(1.95, 0.03, 0.18);
    const ring = addRing(group, isOther ? ACCENT : WARN, [1.75, 0.03, 0.55], 0.13, [0, Math.PI / 2, 0], 0.7);
    const card = statusCard(group, key, 'USB', [1.55, 0.72, 0.3], {
        color: isOther ? ACCENT_HEX : WARN_HEX,
        subtext: isOther ? 'Pindahkan ke port USB lain' : 'Uji perangkat pada port yang sama',
    });
    const check = addCard(group, 'Perangkat terdeteksi', 'OK', GREEN_HEX, [1.65, 0.28, 0.3], { width: 1.2 });
    const enter = () => {
        usb.position.copy(portOne).add(new THREE.Vector3(0.4, 0, 0));
        check.material.opacity = 0;
        if (check.glowMaterial) {
            check.glowMaterial.opacity = 0;
        }
        ring.material.opacity = 0.7;
    };
    const update = (t, dt) => {
        if (isOther) {
            const insert = easeOut(phase(t, 0.08, 0.32));
            const pull = easeOut(phase(t, 0.42, 0.58));
            const move = easeOut(phase(t, 0.58, 0.76));
            const insertTwo = easeOut(phase(t, 0.76, 0.94));
            usb.position.x = 2.35 - 0.4 * insert + 0.4 * pull;
            usb.position.z = 0.55 - 0.37 * move;
            usb.position.x -= 0.0;
            usb.position.x = Math.min(usb.position.x, 2.35 - 0.4 * insertTwo);
            if (t > 0.76) {
                usb.position.x = 2.35 - 0.4 * insertTwo;
            }
            ring.position.z = t > 0.76 ? 0.18 : 0.55;
        } else {
            const insert = easeOut(phase(t, 0.1, 0.7));
            usb.position.x = 2.35 - 0.4 * insert;
            usb.position.z = 0.55;
        }
        const pulse = 0.5 + 0.5 * Math.sin(t * Math.PI * 8);
        ring.material.opacity = 0.25 + 0.45 * pulse;
        ring.scale.setScalar(0.9 + 0.15 * pulse);
        const appear = easeOut(phase(t, 0.72, 0.95));
        check.material.opacity = appear;
        if (check.glowMaterial) {
            check.glowMaterial.opacity = 0.3 * appear;
        }
        check.group.scale.setScalar(0.9 + 0.1 * appear);
        card.group.scale.setScalar(1 + 0.02 * Math.sin(t * Math.PI * 2));
    };
    return baseAction(viewer, key, {
        group,
        parent: 'laptop',
        camera: { pos: [6.0, 2.5, 3.7], target: [1.2, 0.95, 0.3] },
        duration: 2.3,
        enter,
        update,
    });
}

function networkBuilder(viewer, key) {
    const group = new THREE.Group();
    if (key === 'mode_pesawat') {
        const card = statusCard(group, key, 'AIR', [0, 1.6, 1.0], {
            color: ACCENT_HEX,
            subtext: 'Uji gangguan dari koneksi nirkabel',
        });
        const waves = [];
        for (let i = 0; i < 3; i++) {
            const arc = mesh(
                group,
                new THREE.TorusGeometry(0.24 + i * 0.16, 0.012, 8, 28, Math.PI * 0.85),
                basic(ACCENT, { opacity: 0.6 }),
                [0, 0.82, 1.0],
                [0, 0, Math.PI * 0.08]
            );
            waves.push(arc);
        }
        const enter = () => {
            waves.forEach((wave) => {
                wave.material.opacity = 0.6;
            });
        };
        const update = (t, dt) => {
            const off = easeOut(phase(t, 0.35, 0.9));
            waves.forEach((wave, index) => {
                wave.material.opacity = 0.6 * (1 - off) + 0.08;
                wave.scale.setScalar(1 + 0.12 * off + 0.03 * Math.sin(t * Math.PI * 4 + index));
            });
            card.group.scale.setScalar(1 + 0.02 * Math.sin(t * Math.PI * 2));
        };
        return baseAction(viewer, key, { group, parent: 'hologram', duration: 2.15, enter, update });
    }

    if (key === 'restart_router') {
        const router = makeRouter(group, [2.6, 0, 0.4]);
        const card = statusCard(group, key, 'Wi-Fi', [2.6, 1.65, 0.4], {
            color: ACCENT_HEX,
            subtext: 'Restart router, tunggu koneksi kembali',
        });
        const waves = [];
        for (let i = 0; i < 3; i++) {
            waves.push(addRing(group, ACCENT, [2.6, 0.58, 0.4], 0.35 + i * 0.18, [Math.PI / 2, 0, 0], 0.5));
        }
        const enter = () => {
            router.group.position.set(3.15, 0, 0.4);
            waves.forEach((wave) => {
                wave.material.opacity = 0.5;
            });
        };
        const update = (t, dt) => {
            router.group.position.x = 3.15 - 0.55 * easeOut(phase(t, 0.08, 0.45));
            router.leds.forEach((led, index) => {
                const blink = 0.35 + 0.65 * (Math.sin(t * Math.PI * 8 + index) > 0 ? 1 : 0.25);
                led.material.opacity = blink;
                led.scale.setScalar(0.9 + 0.2 * blink);
            });
            waves.forEach((wave, index) => {
                const p = (t * 1.2 + index * 0.28) % 1;
                wave.scale.setScalar(0.55 + p * 1.1);
                wave.material.opacity = 0.45 * (1 - p);
            });
            card.group.scale.setScalar(1 + 0.02 * Math.sin(t * Math.PI * 2));
        };
        return baseAction(viewer, key, { group, parent: 'scene', duration: 2.4, enter, update });
    }

    if (key === 'driver_wifi') {
        const card = statusCard(group, key, 'DRV', [0, 1.62, 1.0], {
            color: ACCENT_HEX,
            subtext: 'Pasang ulang driver dari situs resmi',
        });
        const bar = addProgressBar(group, [0, 1.26, 1.0], 1.35, ACCENT_HEX);
        const gear = torus(group, 0.2, 0.024, basic(ACCENT, { opacity: 0.65 }), [1.35, 1.1, 1.0]);
        for (let i = 0; i < 8; i++) {
            const angle = (i / 8) * Math.PI * 2;
            const tooth = box(group, 0.045, 0.045, 0.03, basic(ACCENT, { opacity: 0.5 }), [1.35 + Math.cos(angle) * 0.24, 1.1 + Math.sin(angle) * 0.24, 1.0]);
            tooth.rotation.z = angle;
        }
        const enter = () => {
            bar.set(0);
        };
        const update = (t, dt) => {
            bar.set(easeOut(phase(t, 0.12, 0.9)));
            gear.rotation.z = t * Math.PI * 4;
            card.group.scale.setScalar(1 + 0.02 * Math.sin(t * Math.PI * 2));
        };
        return baseAction(viewer, key, { group, parent: 'hologram', duration: 2.3, enter, update });
    }

    const ring = addRing(group, WARN, [-1.25, -0.2, -0.85], 0.2, [Math.PI / 2, 0, 0], 0.7);
    const waves = [];
    for (let i = 0; i < 3; i++) {
        waves.push(addRing(group, ACCENT, [-1.25, -0.34 - i * 0.08, -0.85], 0.23 + i * 0.1, [Math.PI / 2, 0, 0], 0.5));
    }
    const card = statusCard(group, key, 'Wi-Fi', [-0.55, -0.98, -0.5], {
        color: WARN_HEX,
        subtext: 'Periksa modul Wi-Fi dan antena',
    });
    const enter = () => {
        waves.forEach((wave) => {
            wave.material.opacity = 0.5;
        });
    };
    const update = (t, dt) => {
        ring.scale.setScalar(0.95 + 0.1 * Math.sin(t * Math.PI * 6));
        ring.material.opacity = 0.35 + 0.35 * Math.sin(t * Math.PI * 4) ** 2;
        waves.forEach((wave, index) => {
            const p = (t * 1.1 + index * 0.3) % 1;
            wave.scale.setScalar(0.6 + p * 1.05);
            wave.material.opacity = 0.4 * (1 - p);
        });
        card.group.scale.setScalar(1 + 0.02 * Math.sin(t * Math.PI * 2));
    };
    return baseAction(viewer, key, {
        group,
        parent: 'laptop',
        view: 'internal',
        camera: { pos: [4.6, -2.4, 4.6], target: [-0.6, 0.8, -0.5] },
        duration: 2.25,
        enter,
        update,
    });
}

function securityBuilder(viewer, key) {
    const group = new THREE.Group();
    if (key === 'scan_antivirus') {
        const card = statusCard(group, key, 'AV', [0, 1.62, 1.0], {
            color: ACCENT_HEX,
            subtext: 'Pindai penuh dan karantina ancaman',
        });
        const bar = addProgressBar(group, [0, 1.28, 1.0], 1.5, ACCENT_HEX);
        const scan = box(group, 1.75, 0.016, 0.02, basic(ACCENT, { opacity: 0.75 }), [0, 1.05, 1.0]);
        const dots = [];
        for (let i = 0; i < 7; i++) {
            const dot = mesh(group, new THREE.SphereGeometry(0.026, 8, 6), basic(i % 2 ? WARN : RED, { opacity: 0.85 }), [-0.8 + (i % 4) * 0.5, 0.65 + Math.floor(i / 4) * 0.45, 1.02]);
            dots.push(dot);
        }
        const enter = () => {
            bar.set(0);
            dots.forEach((dot) => {
                dot.visible = true;
                dot.material.opacity = 0.85;
                dot.scale.setScalar(1);
            });
        };
        const update = (t, dt) => {
            const p = easeOut(phase(t, 0.1, 0.9));
            bar.set(p);
            scan.position.y = 0.5 + 1.2 * p;
            scan.material.opacity = 0.75 * (1 - phase(t, 0.9, 1));
            dots.forEach((dot, index) => {
                const gone = phase(t, 0.45 + index * 0.045, 0.6 + index * 0.045);
                dot.material.opacity = 0.85 * (1 - gone);
                dot.scale.setScalar(1 - 0.8 * gone);
                dot.visible = gone < 1;
            });
            card.group.scale.setScalar(1 + 0.02 * Math.sin(t * Math.PI * 2));
        };
        return baseAction(viewer, key, { group, parent: 'hologram', duration: 2.5, enter, update });
    }

    if (key === 'hapus_ekstensi') {
        const items = [];
        const names = ['Adware', 'Toolbar', 'Tracker', 'Popup'];
        names.forEach((name, index) => {
            const card = addCard(group, name, 'EXT', index < 3 ? WARN_HEX : ACCENT_HEX, [-1.65 + index * 1.1, 1.5 + (index % 2) * 0.08, 1.0], { width: 0.96, subtext: 'Ekstensi peramban' });
            items.push(card);
        });
        const check = addCard(group, 'Ekstensi aman', 'OK', GREEN_HEX, [0, 1.98, 1.0], { width: 1.2 });
        const enter = () => {
            items.forEach((item) => {
                item.group.scale.setScalar(1);
                item.material.opacity = 1;
                if (item.glowMaterial) {
                    item.glowMaterial.opacity = 0.3;
                }
            });
            check.material.opacity = 0;
            if (check.glowMaterial) {
                check.glowMaterial.opacity = 0;
            }
        };
        const update = (t, dt) => {
            items.forEach((item, index) => {
                const p = easeInOut(phase(t, 0.12 + index * 0.11, 0.58 + index * 0.11));
                const s = 1 - p;
                item.group.scale.setScalar(Math.max(0.02, s));
                item.material.opacity = Math.max(0, s);
                if (item.glowMaterial) {
                    item.glowMaterial.opacity = 0.3 * Math.max(0, s);
                }
            });
            const appear = easeOut(phase(t, 0.78, 0.95));
            check.material.opacity = appear;
            if (check.glowMaterial) {
                check.glowMaterial.opacity = 0.3 * appear;
            }
            check.group.scale.setScalar(0.9 + 0.1 * appear);
        };
        return baseAction(viewer, key, { group, parent: 'hologram', duration: 2.35, enter, update });
    }

    const card = statusCard(group, key, 'UPD', [0, 1.62, 1.0], {
        color: ACCENT_HEX,
        subtext: 'Perbarui sistem dan antivirus',
    });
    const bar = addProgressBar(group, [0, 1.28, 1.0], 1.45, ACCENT_HEX);
    const ring = torus(group, 0.22, 0.024, basic(ACCENT, { opacity: 0.65 }), [1.35, 1.1, 1.0]);
    const enter = () => {
        bar.set(0);
    };
    const update = (t, dt) => {
        bar.set(easeOut(phase(t, 0.1, 0.9)));
        ring.rotation.z = t * Math.PI * 5;
        ring.scale.setScalar(0.95 + 0.08 * Math.sin(t * Math.PI * 6));
        card.group.scale.setScalar(1 + 0.02 * Math.sin(t * Math.PI * 2));
    };
    return baseAction(viewer, key, { group, parent: 'hologram', duration: 2.4, enter, update });
}

function recoveryBuilder(viewer, key) {
    const group = new THREE.Group();
    if (key === 'safe_mode') {
        const labels = ['Safe Mode', 'Startup Repair', 'System Restore', 'Command Prompt'];
        const menu = labels.map((label, index) => addCard(
            group,
            label,
            index === 0 ? 'SAFE' : 'OS',
            index === 0 ? GREEN_HEX : ACCENT_HEX,
            [0, 1.82 - index * 0.38, 1.0],
            { width: 1.7, subtext: index === 0 ? 'Pilih mode aman' : 'Opsi pemulihan' }
        ));
        const check = addCard(group, 'Mode aman aktif', 'OK', GREEN_HEX, [1.55, 1.82, 1.0], { width: 0.9 });
        const enter = () => {
            menu.forEach((item, index) => {
                item.group.scale.setScalar(1);
                item.material.opacity = index === 0 ? 1 : 0.5;
            });
            check.material.opacity = 0;
            if (check.glowMaterial) {
                check.glowMaterial.opacity = 0;
            }
        };
        const update = (t, dt) => {
            menu.forEach((item, index) => {
                const focus = index === 0 ? 1 : 0.5;
                const pulse = index === 0 ? 0.04 * Math.sin(t * Math.PI * 4) : 0;
                item.group.scale.setScalar(focus + pulse);
                item.material.opacity = index === 0 ? 1 : 0.5;
            });
            const appear = easeOut(phase(t, 0.55, 0.9));
            check.material.opacity = appear;
            if (check.glowMaterial) {
                check.glowMaterial.opacity = 0.3 * appear;
            }
            check.group.scale.setScalar(0.9 + 0.1 * appear);
        };
        return baseAction(viewer, key, { group, parent: 'hologram', duration: 2.25, enter, update });
    }

    if (key === 'pulihkan_sistem') {
        const card = statusCard(group, key, 'REC', [0, 1.7, 1.0], {
            color: ACCENT_HEX,
            subtext: 'Pulihkan ke titik sebelum masalah',
        });
        const bar = addProgressBar(group, [0, 1.34, 1.0], 1.5, ACCENT_HEX);
        const dots = [-0.7, 0, 0.7].map((x) => mesh(group, new THREE.SphereGeometry(0.045, 10, 8), basic(ACCENT, { opacity: 0.7 }), [x, 0.92, 1.0]));
        const marker = mesh(group, new THREE.SphereGeometry(0.075, 12, 10), basic(GREEN, { opacity: 0.9 }), [-0.7, 0.92, 1.04]);
        const enter = () => {
            bar.set(0);
            marker.position.x = -0.7;
        };
        const update = (t, dt) => {
            const p = easeOut(phase(t, 0.12, 0.9));
            bar.set(p);
            marker.position.x = -0.7 + 1.4 * p;
            marker.scale.setScalar(0.9 + 0.15 * Math.sin(t * Math.PI * 8));
            dots.forEach((dot, index) => {
                dot.material.opacity = 0.4 + 0.4 * Math.sin(t * Math.PI * 4 + index);
            });
            card.group.scale.setScalar(1 + 0.02 * Math.sin(t * Math.PI * 2));
        };
        return baseAction(viewer, key, { group, parent: 'hologram', duration: 2.4, enter, update });
    }

    if (key === 'media_instalasi') {
        const card = statusCard(group, key, 'USB', [0, 1.72, 1.0], {
            color: ACCENT_HEX,
            subtext: 'Siapkan media instalasi resmi',
        });
        const usb = makeUsb(group, ACCENT);
        usb.position.set(1.25, 1.1, 1.05);
        const boot = addCard(group, 'Boot from USB', 'OS', GREEN_HEX, [0, 1.28, 1.0], { width: 1.55 });
        const enter = () => {
            usb.position.set(1.6, 1.0, 1.05);
            usb.rotation.set(0, 0, 0);
        };
        const update = (t, dt) => {
            const p = easeOut(phase(t, 0.1, 0.7));
            usb.position.set(1.25, 1.0 + 0.16 * Math.sin(Math.PI * p), 1.05);
            usb.rotation.y = t * Math.PI * 2;
            usb.rotation.z = 0.1 * Math.sin(t * Math.PI * 2);
            boot.group.scale.setScalar(0.98 + 0.02 * Math.sin(t * Math.PI * 4));
            card.group.scale.setScalar(1 + 0.02 * Math.sin(t * Math.PI * 2));
        };
        return baseAction(viewer, key, { group, parent: 'hologram', duration: 2.3, enter, update });
    }

    if (key === 'instal_ulang') {
        const card = statusCard(group, key, 'OS', [0, 1.72, 1.0], {
            color: ACCENT_HEX,
            subtext: 'Instal ulang setelah data dicadangkan',
        });
        const bar = addProgressBar(group, [0, 1.36, 1.0], 1.5, ACCENT_HEX);
        const ring = torus(group, 0.24, 0.024, basic(ACCENT, { opacity: 0.6 }), [1.3, 1.1, 1.0]);
        const fresh = addCard(group, 'Sistem siap', 'OK', GREEN_HEX, [0, 0.95, 1.0], { width: 1.15 });
        const enter = () => {
            bar.set(0);
            fresh.material.opacity = 0;
            if (fresh.glowMaterial) {
                fresh.glowMaterial.opacity = 0;
            }
        };
        const update = (t, dt) => {
            bar.set(easeOut(phase(t, 0.12, 0.9)));
            ring.rotation.z = t * Math.PI * 5;
            const appear = easeOut(phase(t, 0.72, 0.95));
            fresh.material.opacity = appear;
            if (fresh.glowMaterial) {
                fresh.glowMaterial.opacity = 0.3 * appear;
            }
            fresh.group.scale.setScalar(0.9 + 0.1 * appear);
            card.group.scale.setScalar(1 + 0.02 * Math.sin(t * Math.PI * 2));
        };
        return baseAction(viewer, key, { group, parent: 'hologram', duration: 2.6, enter, update });
    }

    const cloud = makeCloud(group, [1.8, 0.8, 1.0]);
    const files = [];
    for (let i = 0; i < 4; i++) {
        const file = addFile(group, `Data ${i + 1}`, i % 2 ? ACCENT_HEX : WARN_HEX, [-1.35 + i * 0.2, 1.2 + (i % 2) * 0.1, 1.0]);
        files.push({ item: file, start: file.group.position.clone(), target: new THREE.Vector3(1.8, 1.0, 1.0), delay: i * 0.06 });
    }
    const card = statusCard(group, key, 'OS', [0, 1.85, 1.0], {
        color: ACCENT_HEX,
        subtext: 'Cadangkan data lalu instal ulang',
    });
    const bar = addProgressBar(group, [0, 1.5, 1.0], 1.5, ACCENT_HEX);
    const check = addCard(group, 'Instalasi selesai', 'OK', GREEN_HEX, [0, 0.95, 1.0], { width: 1.25 });
    const enter = () => {
        files.forEach((file) => {
            file.item.group.position.copy(file.start);
            file.item.group.scale.setScalar(1);
            file.item.material.opacity = 1;
            if (file.item.glowMaterial) {
                file.item.glowMaterial.opacity = 0.3;
            }
        });
        bar.set(0);
        check.material.opacity = 0;
        if (check.glowMaterial) {
            check.glowMaterial.opacity = 0;
        }
    };
    const update = (t, dt) => {
        files.forEach((file, index) => {
            const p = easeInOut(phase(t, 0.08 + file.delay, 0.42 + file.delay));
            file.item.group.position.lerpVectors(file.start, file.target, p);
            const scale = 1 - easeOut(phase(t, 0.34 + file.delay, 0.48 + file.delay));
            file.item.group.scale.setScalar(Math.max(0.02, scale));
            file.item.material.opacity = Math.max(0, scale);
            if (file.item.glowMaterial) {
                file.item.glowMaterial.opacity = 0.3 * Math.max(0, scale);
            }
        });
        bar.set(easeOut(phase(t, 0.42, 0.9)));
        const appear = easeOut(phase(t, 0.78, 0.96));
        check.material.opacity = appear;
        if (check.glowMaterial) {
            check.glowMaterial.opacity = 0.3 * appear;
        }
        check.group.scale.setScalar(0.9 + 0.1 * appear);
        card.group.scale.setScalar(1 + 0.02 * Math.sin(t * Math.PI * 2));
    };
    return baseAction(viewer, key, { group, parent: 'hologram', duration: 2.9, enter, update });
}

function browserBuilder(viewer, key) {
    const group = new THREE.Group();
    const tabs = [];
    for (let i = 0; i < 5; i++) {
        const card = addCard(group, `Tab ${i + 1}`, 'TAB', i < 2 ? ACCENT_HEX : WARN_HEX,
            [-1.8 + i * 0.9, 1.48 + (i % 2) * 0.06, 1.0],
            { width: 0.86, subtext: 'Peramban' });
        tabs.push(card);
    }
    const card = statusCard(group, key, 'TAB', [0, 2.0, 1.0], {
        color: ACCENT_HEX,
        subtext: 'Tutup tab yang tidak dipakai',
    });
    const enter = () => {
        tabs.forEach((tab) => {
            tab.group.scale.setScalar(1);
            tab.material.opacity = 1;
            if (tab.glowMaterial) {
                tab.glowMaterial.opacity = 0.3;
            }
        });
    };
    const update = (t, dt) => {
        tabs.forEach((tab, index) => {
            const order = 4 - index;
            const p = order >= 2 ? easeInOut(phase(t, 0.1 + order * 0.12, 0.36 + order * 0.12)) : 0;
            const s = 1 - p;
            tab.group.scale.setScalar(Math.max(0.02, s));
            tab.material.opacity = Math.max(0, s);
            if (tab.glowMaterial) {
                tab.glowMaterial.opacity = 0.3 * Math.max(0, s);
            }
            tab.group.position.y = 1.48 + (index % 2) * 0.06 + 0.12 * (1 - s);
        });
        card.group.scale.setScalar(1 + 0.02 * Math.sin(t * Math.PI * 2));
    };
    return baseAction(viewer, key, { group, parent: 'hologram', duration: 2.35, enter, update });
}

function startupBuilder(viewer, key) {
    const group = new THREE.Group();
    const apps = ['Chat', 'Game', 'Cloud', 'Update'];
    const rows = apps.map((name, index) => {
        const card = addCard(group, name, 'APP', index < 2 ? WARN_HEX : ACCENT_HEX,
            [-1.5 + index * 1.0, 1.45 + (index % 2) * 0.06, 1.0],
            { width: 0.9, subtext: 'Aplikasi startup' });
        const track = box(card.group, 0.2, 0.06, 0.02, basic(0x64748b, { opacity: 0.7 }), [0.28, 0.11, 0.03]);
        const knob = box(card.group, 0.07, 0.07, 0.03, basic(GREEN, { opacity: 0.9 }), [0.34, 0.11, 0.045]);
        return { card, track, knob, baseY: card.group.position.y };
    });
    const check = addCard(group, 'Boot lebih cepat', 'OK', GREEN_HEX, [0, 1.98, 1.0], { width: 1.3 });
    const enter = () => {
        rows.forEach((row) => {
            row.card.group.scale.setScalar(1);
            row.card.material.opacity = 1;
            if (row.card.glowMaterial) {
                row.card.glowMaterial.opacity = 0.3;
            }
            row.knob.position.x = 0.34;
            row.knob.material.color.setHex(GREEN);
        });
        check.material.opacity = 0;
        if (check.glowMaterial) {
            check.glowMaterial.opacity = 0;
        }
    };
    const update = (t, dt) => {
        rows.forEach((row, index) => {
            const p = easeInOut(phase(t, 0.1 + index * 0.1, 0.5 + index * 0.1));
            row.knob.position.x = 0.34 - 0.18 * p;
            row.knob.material.color.setHex(p > 0.55 ? 0x64748b : GREEN);
            row.card.material.opacity = 1 - 0.4 * p;
            if (row.card.glowMaterial) {
                row.card.glowMaterial.opacity = 0.3 * (1 - 0.4 * p);
            }
            row.card.group.scale.setScalar(1 - 0.04 * p);
            row.card.group.position.y = row.baseY + 0.03 * p;
        });
        const appear = easeOut(phase(t, 0.72, 0.95));
        check.material.opacity = appear;
        if (check.glowMaterial) {
            check.glowMaterial.opacity = 0.3 * appear;
        }
        check.group.scale.setScalar(0.9 + 0.1 * appear);
    };
    return baseAction(viewer, key, { group, parent: 'hologram', duration: 2.45, enter, update });
}

function activeAnchor(viewer) {
    const group = viewer.parts ? viewer.parts.get(viewer.activeKey) : null;
    if (!group) {
        return new THREE.Vector3(0, 0.8, 0);
    }
    if (group.userData.anchorOverride) {
        return group.userData.anchorOverride.clone();
    }
    if (group.userData.anchor) {
        return group.userData.anchor.clone();
    }
    return new THREE.Vector3(0, 0.8, 0);
}

function makeToolbox(parent, position) {
    const group = new THREE.Group();
    group.position.set(...position);
    parent.add(group);
    box(group, 0.62, 0.3, 0.36, std(0xb45309, { roughness: 0.7 }), [0, 0.18, 0]);
    box(group, 0.54, 0.03, 0.3, std(0xf59e0b, { metalness: 0.35, roughness: 0.4 }), [0, 0.34, 0]);
    torus(group, 0.15, 0.02, std(0x78350f, { metalness: 0.5 }), [0, 0.42, 0], [Math.PI / 2, 0, 0]);
    const card = addCard(group, 'Teknisi', 'FIX', WARN_HEX, [0, 0.78, 0], {
        width: 1.05,
        subtext: 'Pemeriksaan lanjutan',
    });
    return { group, card };
}

function advisoryBuilder(viewer, key) {
    const group = new THREE.Group();
    const software = Array.isArray(viewer.softwareKeys) && viewer.softwareKeys.includes(viewer.activeKey);
    if (key === 'jangan_jatuhkan') {
        const card = statusCard(group, key, '!', [0, 1.55, 1.05], {
            color: WARN_HEX,
            subtext: 'Jangan menjatuhkan atau mengguncang laptop',
        });
        const rings = [];
        for (let i = 0; i < 2; i++) {
            rings.push(addRing(group, WARN, [0, -0.72, 0], 0.9 + i * 0.32, [Math.PI / 2, 0, 0], 0.45));
        }
        const laptopY = viewer.laptop ? viewer.laptop.position.y : 0.8;
        const update = (t, dt) => {
            const drop = Math.sin(Math.PI * phase(t, 0.2, 0.7));
            if (viewer.laptop) {
                viewer.laptop.position.y = laptopY + 0.045 * drop;
            }
            rings.forEach((ring, index) => {
                const pulse = 0.5 + 0.5 * Math.sin(t * Math.PI * 5 + index);
                ring.material.opacity = 0.2 + 0.35 * pulse;
                ring.scale.setScalar(0.9 + 0.12 * pulse);
            });
            card.group.scale.setScalar(1 + 0.02 * Math.sin(t * Math.PI * 2));
        };
        const exit = () => {
            if (viewer.laptop) {
                viewer.laptop.position.y = laptopY;
            }
        };
        return baseAction(viewer, key, {
            group,
            parent: 'laptop',
            view: 'device',
            camera: { pos: [4.8, 3.6, 6.4], target: [0, 1.2, 0] },
            duration: 2.25,
            update,
            exit,
        });
    }

    if (key === 'pola_beep') {
        const card = statusCard(group, key, 'BEEP', [0, -0.98, 0.9], {
            color: WARN_HEX,
            subtext: 'Catat pola bunyi beep',
        });
        const waves = [];
        for (let i = 0; i < 3; i++) {
            waves.push(addRing(group, WARN, [1.25, -0.18, 1.0], 0.24, null, 0.55));
        }
        const enter = () => {
            waves.forEach((wave) => {
                wave.material.opacity = 0.55;
            });
        };
        const update = (t, dt) => {
            waves.forEach((wave, index) => {
                const p = (t * 1.4 + index * 0.3) % 1;
                wave.scale.setScalar(0.6 + p * 1.3);
                wave.material.opacity = 0.55 * (1 - p);
            });
            card.group.scale.setScalar(1 + 0.02 * Math.sin(t * Math.PI * 2));
        };
        return baseAction(viewer, key, {
            group,
            parent: 'laptop',
            duration: 2.15,
            enter,
            update,
        });
    }

    if (key === 'hentikan_pemakaian') {
        const card = statusCard(group, key, '!', [-0.9, -0.98, -0.3], {
            color: WARN_HEX,
            subtext: 'Hentikan pemakaian, drive berisiko gagal',
        });
        const waves = [];
        for (let i = 0; i < 3; i++) {
            waves.push(addRing(group, WARN, [-0.95, -0.48 - i * 0.05, -0.35], 0.4 + i * 0.16, [Math.PI / 2, 0, 0], 0.5));
        }
        const enter = () => {
            waves.forEach((wave) => {
                wave.material.opacity = 0.5;
            });
        };
        const update = (t, dt) => {
            waves.forEach((wave, index) => {
                const p = (t * 1.2 + index * 0.3) % 1;
                wave.scale.setScalar(0.7 + p * 1.2);
                wave.material.opacity = 0.45 * (1 - p);
            });
            card.group.scale.setScalar(1 + 0.02 * Math.sin(t * Math.PI * 2));
        };
        return baseAction(viewer, key, {
            group,
            parent: 'laptop',
            duration: 2.2,
            enter,
            update,
        });
    }

    const anchor = activeAnchor(viewer);
    const cardPosition = software ? [0, 1.6, 1.0] : viewer.mode === 'internal' ? [0.9, -0.95, 0.5] : [0, 1.4, 0.9];
    const ringPosition = software ? [0, 0.8, 1.0] : [anchor.x, anchor.y, anchor.z];
    const ring = addRing(group, WARN, ringPosition, software ? 0.42 : 0.4, software ? null : [Math.PI / 2, 0, 0], 0.6);
    const card = statusCard(group, key, key === 'serah_teknisi' ? 'FIX' : '!', cardPosition, {
        color: WARN_HEX,
        subtext: key === 'serah_teknisi' ? 'Pemeriksaan lanjutan oleh teknisi' : 'Baca peringatan keselamatan',
    });
    let toolbox = null;
    if (key === 'serah_teknisi') {
        toolbox = makeToolbox(group, software ? [0.9, 0.5, 1.0] : viewer.mode === 'internal' ? [1.2, -0.75, 0.8] : [1.2, 0.0, 0.9]);
    }
    const enter = () => {
        ring.material.opacity = 0.6;
        if (toolbox) {
            toolbox.group.position.y = software ? 0.5 : viewer.mode === 'internal' ? -0.75 : 0.0;
        }
    };
    const update = (t, dt) => {
        const pulse = 0.5 + 0.5 * Math.sin(t * Math.PI * 5);
        ring.material.opacity = 0.25 + 0.4 * pulse;
        ring.scale.setScalar(0.9 + 0.14 * pulse);
        card.group.scale.setScalar(1 + 0.02 * Math.sin(t * Math.PI * 2));
        if (toolbox) {
            toolbox.group.position.y += 0.0;
            toolbox.card.group.scale.setScalar(1 + 0.02 * Math.sin(t * Math.PI * 2));
        }
    };
    return baseAction(viewer, key, {
        group,
        parent: software ? 'hologram' : 'laptop',
        duration: 2.2,
        enter,
        update,
    });
}

function fallbackBuilder(viewer, key) {
    const group = new THREE.Group();
    const software = Array.isArray(viewer.softwareKeys) && viewer.softwareKeys.includes(viewer.activeKey);
    const card = statusCard(group, key, 'OK', software ? [0, 1.6, 1.0] : [0, 1.4, 0.9], {
        color: ACCENT_HEX,
        subtext: 'Langkah solusi dipilih',
    });
    const ring = addRing(group, ACCENT, software ? [0, 0.8, 1.0] : [0, 0.8, 0.6], 0.38, software ? null : [Math.PI / 2, 0, 0], 0.55);
    const update = (t, dt) => {
        const pulse = 0.5 + 0.5 * Math.sin(t * Math.PI * 4);
        ring.material.opacity = 0.25 + 0.35 * pulse;
        ring.scale.setScalar(0.9 + 0.12 * pulse);
        card.group.scale.setScalar(1 + 0.02 * Math.sin(t * Math.PI * 2));
    };
    return baseAction(viewer, key, {
        group,
        parent: software ? 'hologram' : 'laptop',
        duration: 2.0,
        update,
    });
}

const BUILDERS = {
    lepas_charger: chargerBuilder,
    lepas_charger_baterai: chargerBuilder,
    cek_charger: chargerBuilder,
    ganti_charger: chargerBuilder,
    cek_port_daya: chargerBuilder,
    power_drain: chargerBuilder,
    charger_resmi: chargerBuilder,
    baterai_kembung: batteryBuilder,
    ganti_baterai: batteryBuilder,
    kalibrasi_baterai: batteryBuilder,
    pasang_ram: ramBuilder,
    uji_ram: ramBuilder,
    tambah_ram: ramBuilder,
    ganti_drive: storageBuilder,
    backup_data: storageBuilder,
    pindah_data: storageBuilder,
    kosongkan_recycle_bin: storageBuilder,
    hapus_file_besar: storageBuilder,
    ruang_kosong: storageBuilder,
    ventilasi: coolingBuilder,
    bersihkan_debu: coolingBuilder,
    cooling_pad: coolingBuilder,
    thermal_paste: coolingBuilder,
    simpan_kerja: displayBuilder,
    layar_eksternal: displayBuilder,
    bersihkan_keyboard: keyboardBuilder,
    keyboard_eksternal: keyboardBuilder,
    cek_konektor_keyboard: keyboardBuilder,
    ganti_keyboard: keyboardBuilder,
    usb_port_lain: portBuilder,
    uji_perangkat_lain: portBuilder,
    driver_usb: portBuilder,
    mode_pesawat: networkBuilder,
    restart_router: networkBuilder,
    driver_wifi: networkBuilder,
    cek_modul_wifi: networkBuilder,
    scan_antivirus: securityBuilder,
    hapus_ekstensi: securityBuilder,
    update_sistem: securityBuilder,
    safe_mode: recoveryBuilder,
    pulihkan_sistem: recoveryBuilder,
    media_instalasi: recoveryBuilder,
    instal_ulang: recoveryBuilder,
    backup_instal_ulang: recoveryBuilder,
    tutup_tab: browserBuilder,
    startup: startupBuilder,
    serah_teknisi: advisoryBuilder,
    peringatan: advisoryBuilder,
    hentikan_pemakaian: advisoryBuilder,
    jangan_jatuhkan: advisoryBuilder,
    pola_beep: advisoryBuilder,
    auto: () => null,
};

export function createAction(key, viewer, options = {}) {
    const builder = BUILDERS[key];
    if (!builder) {
        return fallbackBuilder(viewer, key);
    }
    try {
        return builder(viewer, key, options);
    } catch (error) {
        console.warn('FIXIT: aksi 3D gagal dibuat', key, error);
        return fallbackBuilder(viewer, key);
    }
}

