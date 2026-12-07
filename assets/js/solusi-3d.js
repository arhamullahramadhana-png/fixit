/**
 * Viewer 3D "detail komponen" untuk langkah solusi FIXIT.
 *
 * Satu viewer per kartu penyebab. Laptop dibangun secara prosedural dari
 * primitif Three.js. Mode tampilan:
 *  - device    : perangkat utuh, layar terbuka.
 *  - exterior  : komponen luar (layar, keyboard, port, daya).
 *  - internal  : bottom cover dilepas, kamera melihat dari bawah.
 *  - software  : layar terbuka + panel hologram + UI di layar.
 */

import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';
import { createAction, actionScreenTextureFor } from './solusi-3d-aksi.js';

const ACCENT = 0x22d3ee;
const WARN = 0xf59e0b;
const SOFTWARE = new Set(['sistem', 'driver', 'aplikasi', 'keamanan', 'jaringan', 'berkas']);
const INTERNAL = new Set(['baterai', 'ram', 'penyimpanan', 'kipas', 'motherboard']);
const EXTERIOR = new Set(['layar', 'keyboard', 'port', 'daya']);
const MAX_SCENES = 3;

const LID_OPEN = -1.75;
const LID_CLOSED = -0.08;
const BASE_ROT_Y = -0.3;

const PRESETS = {
    umum: { pos: [5.2, 3.8, 7.0], target: [0, 1.0, 0] },
    layar: { pos: [0.8, 3.4, 7.6], target: [0, 1.7, -0.2] },
    keyboard: { pos: [0.8, 6.6, 4.6], target: [0, 1.0, 0.2] },
    port: { pos: [6.4, 2.6, 3.8], target: [1.2, 1.0, 0.2] },
    daya: { pos: [-6.0, 2.8, 4.8], target: [-1.0, 0.9, 0.2] },
    software: { pos: [5.0, 3.9, 7.8], target: [0, 1.45, 0.1] },
};

const INTERNAL_PRESETS = {
    default: { pos: [4.6, -2.6, 5.2], target: [0, 0.78, 0] },
    baterai: { pos: [3.2, -2.4, 5.0], target: [0, 0.78, 0.45] },
    ram: { pos: [4.4, -2.2, 4.2], target: [0.5, 0.78, -0.35] },
    penyimpanan: { pos: [-4.0, -2.2, 4.4], target: [-0.6, 0.78, -0.4] },
    kipas: { pos: [4.6, -2.2, 4.0], target: [1.0, 0.78, -0.6] },
    motherboard: { pos: [3.8, -2.6, 4.8], target: [0, 0.78, -0.2] },
};

let sceneCount = 0;
let textureAnisotropy = 4;

let META = {};
const metaEl = document.getElementById('solusi3d-meta');
if (metaEl) {
    try {
        META = JSON.parse(metaEl.textContent || '{}');
    } catch (error) {
        META = {};
    }
}

function metaFor(key) {
    return META[key] || META.umum || {
        label: 'Perangkat utuh',
        detail: '',
        safety: '',
        mode: 'hardware',
    };
}

let AKSI_META = {};
const aksiMetaEl = document.getElementById('solusi3d-aksi-meta');
if (aksiMetaEl) {
    try {
        AKSI_META = JSON.parse(aksiMetaEl.textContent || '{}');
    } catch (error) {
        AKSI_META = {};
    }
}

function aksiMetaFor(key) {
    return AKSI_META[key] || AKSI_META.auto || {
        label: 'Otomatis',
        detail: '',
    };
}

const cardTextureCache = new Map();
const screenTextureCache = new Map();
const shadowTextureCache = { texture: null };
const floorTextureCache = { texture: null };
const cardGlowTextureCache = { texture: null };
const ventTextureCache = { texture: null };
const labelTextureCache = { texture: null };
const logoTextureCache = { texture: null };
const pcbTextureCache = { texture: null };

let webglCache = null;

function webglTersedia() {
    if (webglCache !== null) {
        return webglCache;
    }
    try {
        const canvas = document.createElement('canvas');
        webglCache = !!(window.WebGLRenderingContext
            && (canvas.getContext('webgl2') || canvas.getContext('webgl')));
    } catch (error) {
        webglCache = false;
    }
    return webglCache;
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
    texture.anisotropy = textureAnisotropy;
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

function drawIcon(ctx, key, cx, cy, size, color) {
    const s = size / 2;
    ctx.save();
    ctx.translate(cx, cy);
    ctx.strokeStyle = color;
    ctx.fillStyle = color;
    ctx.lineWidth = Math.max(2, size * 0.085);
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';

    switch (key) {
        case 'sistem': {
            roundRect(ctx, -s * 0.82, -s * 0.68, s * 1.64, s * 1.36, s * 0.14);
            ctx.stroke();
            ctx.beginPath();
            ctx.arc(s * 0.42, s * 0.32, s * 0.3, 0, Math.PI * 2);
            ctx.stroke();
            ctx.beginPath();
            ctx.moveTo(-s * 0.62, -s * 0.18);
            ctx.lineTo(s * 0.28, -s * 0.18);
            ctx.stroke();
            break;
        }
        case 'driver': {
            roundRect(ctx, -s * 0.62, -s * 0.62, s * 1.24, s * 1.24, s * 0.12);
            ctx.stroke();
            for (let i = -1; i <= 1; i++) {
                ctx.beginPath();
                ctx.moveTo(i * s * 0.36, -s * 0.62);
                ctx.lineTo(i * s * 0.36, -s * 0.92);
                ctx.stroke();
                ctx.beginPath();
                ctx.moveTo(i * s * 0.36, s * 0.62);
                ctx.lineTo(i * s * 0.36, s * 0.92);
                ctx.stroke();
                ctx.beginPath();
                ctx.moveTo(-s * 0.62, i * s * 0.36);
                ctx.lineTo(-s * 0.92, i * s * 0.36);
                ctx.stroke();
                ctx.beginPath();
                ctx.moveTo(s * 0.62, i * s * 0.36);
                ctx.lineTo(s * 0.92, i * s * 0.36);
                ctx.stroke();
            }
            ctx.fillRect(-s * 0.25, -s * 0.25, s * 0.5, s * 0.5);
            break;
        }
        case 'aplikasi': {
            const gap = s * 0.16;
            const box = s * 0.62;
            for (let row = 0; row < 2; row++) {
                for (let col = 0; col < 2; col++) {
                    roundRect(ctx, -box - gap / 2 + col * (box + gap), -box - gap / 2 + row * (box + gap), box, box, s * 0.12);
                    ctx.stroke();
                }
            }
            break;
        }
        case 'keamanan': {
            ctx.beginPath();
            ctx.moveTo(0, -s * 0.95);
            ctx.lineTo(s * 0.8, -s * 0.52);
            ctx.lineTo(s * 0.64, s * 0.36);
            ctx.quadraticCurveTo(0, s * 1.0, -s * 0.64, s * 0.36);
            ctx.lineTo(-s * 0.8, -s * 0.52);
            ctx.closePath();
            ctx.stroke();
            ctx.beginPath();
            ctx.moveTo(-s * 0.26, -s * 0.02);
            ctx.lineTo(-s * 0.04, s * 0.24);
            ctx.lineTo(s * 0.34, -s * 0.24);
            ctx.stroke();
            break;
        }
        case 'jaringan': {
            ctx.beginPath();
            ctx.arc(0, s * 0.62, s * 0.18, 0, Math.PI * 2);
            ctx.fill();
            for (let i = 1; i <= 3; i++) {
                ctx.beginPath();
                ctx.arc(0, s * 0.62, s * 0.28 * i, -Math.PI * 0.84, -Math.PI * 0.16);
                ctx.stroke();
            }
            break;
        }
        case 'berkas': {
            ctx.beginPath();
            ctx.ellipse(0, -s * 0.42, s * 0.72, s * 0.26, 0, 0, Math.PI * 2);
            ctx.stroke();
            ctx.beginPath();
            ctx.moveTo(-s * 0.72, -s * 0.42);
            ctx.lineTo(-s * 0.72, s * 0.5);
            ctx.quadraticCurveTo(0, s * 0.94, s * 0.72, s * 0.5);
            ctx.lineTo(s * 0.72, -s * 0.42);
            ctx.stroke();
            ctx.beginPath();
            ctx.moveTo(-s * 0.72, s * 0.12);
            ctx.quadraticCurveTo(0, s * 0.52, s * 0.72, s * 0.12);
            ctx.stroke();
            break;
        }
        default: {
            roundRect(ctx, -s * 0.8, -s * 0.62, s * 1.6, s * 1.02, s * 0.1);
            ctx.stroke();
            ctx.beginPath();
            ctx.moveTo(-s * 1.04, s * 0.62);
            ctx.lineTo(s * 1.04, s * 0.62);
            ctx.stroke();
            ctx.beginPath();
            ctx.moveTo(-s * 0.7, -s * 0.2);
            ctx.lineTo(s * 0.7, -s * 0.2);
            ctx.stroke();
        }
    }
    ctx.restore();
}

function cardTextureFor(key) {
    if (cardTextureCache.has(key)) {
        return cardTextureCache.get(key);
    }

    const canvas = createCanvas(512, 288);
    const ctx = canvas.getContext('2d');
    const meta = metaFor(key);

    ctx.clearRect(0, 0, 512, 288);
    roundRect(ctx, 18, 16, 476, 256, 28);
    ctx.fillStyle = 'rgba(5, 18, 27, 0.94)';
    ctx.fill();
    ctx.strokeStyle = 'rgba(34, 211, 238, 0.72)';
    ctx.lineWidth = 3;
    ctx.stroke();

    const gradient = ctx.createLinearGradient(18, 16, 494, 60);
    gradient.addColorStop(0, 'rgba(34, 211, 238, 0.5)');
    gradient.addColorStop(1, 'rgba(34, 211, 238, 0)');
    ctx.fillStyle = gradient;
    roundRect(ctx, 18, 16, 476, 10, 6);
    ctx.fill();

    ctx.beginPath();
    ctx.arc(92, 108, 42, 0, Math.PI * 2);
    ctx.fillStyle = 'rgba(34, 211, 238, 0.13)';
    ctx.fill();
    ctx.strokeStyle = 'rgba(103, 232, 249, 0.55)';
    ctx.lineWidth = 2;
    ctx.stroke();
    drawIcon(ctx, key, 92, 108, 42, '#67e8f9');

    const titleSize = meta.label.length > 18 ? 28 : 34;
    ctx.fillStyle = '#f0f9ff';
    ctx.font = `700 ${titleSize}px "Segoe UI", Arial, sans-serif`;
    ctx.fillText(meta.label, 154, 96);

    ctx.fillStyle = 'rgba(224, 242, 246, 0.62)';
    ctx.font = '500 18px "Segoe UI", Arial, sans-serif';
    wrapText(ctx, meta.detail || 'Lapisan perangkat lunak', 154, 130, 310, 24, 2);

    ctx.strokeStyle = 'rgba(103, 232, 249, 0.18)';
    ctx.lineWidth = 1.5;
    ctx.beginPath();
    ctx.moveTo(46, 186);
    ctx.lineTo(466, 186);
    ctx.stroke();

    ctx.fillStyle = 'rgba(103, 232, 249, 0.85)';
    ctx.font = '700 16px "Segoe UI", Arial, sans-serif';
    ctx.fillText('FIXIT  •  SOFTWARE LAYER', 48, 220);

    ctx.fillStyle = 'rgba(224, 242, 246, 0.48)';
    ctx.font = '500 15px "Segoe UI", Arial, sans-serif';
    ctx.fillText('Klik untuk melihat langkah', 48, 248);

    ctx.strokeStyle = 'rgba(103, 232, 249, 0.8)';
    ctx.lineWidth = 3;
    ctx.beginPath();
    ctx.moveTo(438, 214);
    ctx.lineTo(454, 230);
    ctx.lineTo(438, 246);
    ctx.stroke();

    const texture = finishTexture(canvas);
    cardTextureCache.set(key, texture);
    return texture;
}

function cardGlowTexture() {
    if (cardGlowTextureCache.texture) {
        return cardGlowTextureCache.texture;
    }
    const canvas = createCanvas(256, 256);
    const ctx = canvas.getContext('2d');
    const gradient = ctx.createRadialGradient(128, 128, 8, 128, 128, 126);
    gradient.addColorStop(0, 'rgba(255, 255, 255, 0.95)');
    gradient.addColorStop(0.45, 'rgba(255, 255, 255, 0.28)');
    gradient.addColorStop(1, 'rgba(255, 255, 255, 0)');
    ctx.fillStyle = gradient;
    ctx.fillRect(0, 0, 256, 256);
    cardGlowTextureCache.texture = finishTexture(canvas);
    return cardGlowTextureCache.texture;
}

function screenTextureFor(key, mode) {
    const cacheKey = mode + ':' + key;
    if (screenTextureCache.has(cacheKey)) {
        return screenTextureCache.get(cacheKey);
    }
    const canvas = createCanvas(1024, 640);
    drawScreen(canvas.getContext('2d'), 1024, 640, key, mode);
    const texture = finishTexture(canvas);
    screenTextureCache.set(cacheKey, texture);
    return texture;
}

function drawScreen(ctx, w, h, key, mode) {
    const meta = metaFor(key);
    const isSoftware = mode === 'software';

    const background = ctx.createLinearGradient(0, 0, w, h);
    background.addColorStop(0, '#04131c');
    background.addColorStop(0.52, '#082634');
    background.addColorStop(1, '#0b3a4a');
    ctx.fillStyle = background;
    ctx.fillRect(0, 0, w, h);

    ctx.strokeStyle = 'rgba(103, 232, 249, 0.055)';
    ctx.lineWidth = 1;
    for (let x = 0; x < w; x += 48) {
        ctx.beginPath();
        ctx.moveTo(x, 0);
        ctx.lineTo(x, h);
        ctx.stroke();
    }
    for (let y = 0; y < h; y += 48) {
        ctx.beginPath();
        ctx.moveTo(0, y);
        ctx.lineTo(w, y);
        ctx.stroke();
    }

    ctx.fillStyle = 'rgba(2, 10, 15, 0.66)';
    ctx.fillRect(0, 0, w, 70);
    ctx.fillStyle = '#f0f9ff';
    ctx.font = '800 30px "Segoe UI", Arial, sans-serif';
    ctx.fillText('FIXIT', 28, 47);
    ctx.fillStyle = 'rgba(103, 232, 249, 0.8)';
    ctx.font = '600 13px "Segoe UI", Arial, sans-serif';
    ctx.fillText('DIAGNOSTIC OS', 128, 45);

    ctx.textAlign = 'right';
    ctx.fillStyle = 'rgba(224, 242, 246, 0.5)';
    ctx.font = '500 13px "Segoe UI", Arial, sans-serif';
    ctx.fillText(isSoftware ? 'SOFTWARE VIEW' : 'HARDWARE VIEW', w - 32, 44);
    ctx.textAlign = 'left';

    ctx.beginPath();
    ctx.arc(w - 30, 24, 7, 0, Math.PI * 2);
    ctx.fillStyle = '#34d399';
    ctx.fill();

    ctx.fillStyle = 'rgba(3, 12, 18, 0.46)';
    ctx.fillRect(0, 70, 80, h - 70);
    for (let i = 0; i < 5; i++) {
        roundRect(ctx, 24, 98 + i * 56, 32, 32, 9);
        ctx.fillStyle = i === 0 ? 'rgba(34, 211, 238, 0.3)' : 'rgba(224, 242, 246, 0.06)';
        ctx.fill();
        ctx.strokeStyle = i === 0 ? 'rgba(103, 232, 249, 0.75)' : 'rgba(224, 242, 246, 0.12)';
        ctx.lineWidth = 1.5;
        ctx.stroke();
        ctx.beginPath();
        ctx.arc(40, 114 + i * 56, 5, 0, Math.PI * 2);
        ctx.fillStyle = i === 0 ? '#67e8f9' : 'rgba(224, 242, 246, 0.3)';
        ctx.fill();
    }

    ctx.fillStyle = '#f0f9ff';
    ctx.font = '700 38px "Segoe UI", Arial, sans-serif';
    ctx.fillText(meta.label, 112, 124);

    ctx.fillStyle = 'rgba(224, 242, 246, 0.58)';
    ctx.font = '500 17px "Segoe UI", Arial, sans-serif';
    ctx.fillText(isSoftware ? 'Visualisasi lapisan perangkat lunak pada perangkat' : 'Pemeriksaan komponen perangkat keras', 112, 154);

    if (isSoftware) {
        drawSoftwareScreen(ctx, 112, 186, 880, 372, key);
    } else {
        drawHardwareScreen(ctx, 112, 186, 880, 372, key);
    }

    ctx.fillStyle = 'rgba(2, 10, 15, 0.52)';
    ctx.fillRect(0, h - 52, w, 52);
    ctx.fillStyle = 'rgba(224, 242, 246, 0.42)';
    ctx.font = '500 14px "Segoe UI", Arial, sans-serif';
    ctx.fillText('FIXIT  •  Diagnostic viewer  •  Data lokal', 28, h - 21);
    ctx.textAlign = 'right';
    ctx.fillStyle = 'rgba(103, 232, 249, 0.6)';
    ctx.fillText(isSoftware ? 'SOFTWARE' : 'HARDWARE', w - 28, h - 21);
    ctx.textAlign = 'left';
}

function screenPanel(ctx, x, y, w, h, title, accent = '#22d3ee') {
    roundRect(ctx, x, y, w, h, 18);
    ctx.fillStyle = 'rgba(6, 24, 33, 0.78)';
    ctx.fill();
    ctx.strokeStyle = 'rgba(103, 232, 249, 0.14)';
    ctx.lineWidth = 2;
    ctx.stroke();
    if (title) {
        ctx.fillStyle = '#e0f2fe';
        ctx.font = '700 21px "Segoe UI", Arial, sans-serif';
        ctx.fillText(title, x + 22, y + 35);
        ctx.fillStyle = accent;
        ctx.fillRect(x + 22, y + 46, 34, 3);
    }
    return { x: x + 22, y: y + 62, w: w - 44, h: h - 82 };
}

function drawBar(ctx, x, y, w, h, pct, color = '#22d3ee') {
    roundRect(ctx, x, y, w, h, h / 2);
    ctx.fillStyle = 'rgba(224, 242, 246, 0.1)';
    ctx.fill();
    const fill = Math.max(0, Math.min(100, pct)) / 100;
    if (fill > 0) {
        roundRect(ctx, x, y, Math.max(h, w * fill), h, h / 2);
        ctx.fillStyle = color;
        ctx.fill();
    }
}

function drawStat(ctx, x, y, w, h, label, value, accent = '#67e8f9') {
    roundRect(ctx, x, y, w, h, 16);
    ctx.fillStyle = 'rgba(6, 24, 33, 0.8)';
    ctx.fill();
    ctx.strokeStyle = 'rgba(103, 232, 249, 0.12)';
    ctx.lineWidth = 1.5;
    ctx.stroke();
    ctx.fillStyle = 'rgba(224, 242, 246, 0.5)';
    ctx.font = '600 14px "Segoe UI", Arial, sans-serif';
    ctx.fillText(label, x + 18, y + 28);
    ctx.fillStyle = accent;
    ctx.font = '700 30px "Segoe UI", Arial, sans-serif';
    ctx.fillText(value, x + 18, y + 68);
}

function drawChip(ctx, x, y, text, color = '#67e8f9') {
    ctx.font = '700 13px "Segoe UI", Arial, sans-serif';
    const width = ctx.measureText(text).width + 28;
    roundRect(ctx, x, y, width, 28, 14);
    ctx.fillStyle = 'rgba(34, 211, 238, 0.12)';
    ctx.fill();
    ctx.strokeStyle = 'rgba(103, 232, 249, 0.3)';
    ctx.lineWidth = 1;
    ctx.stroke();
    ctx.fillStyle = color;
    ctx.fillText(text, x + 14, y + 19);
    return width;
}
function screenRow(ctx, x, y, w, label, value, pct, color = '#22d3ee') {
    ctx.fillStyle = 'rgba(224, 242, 246, 0.72)';
    ctx.font = '600 15px "Segoe UI", Arial, sans-serif';
    ctx.fillText(label, x, y);
    ctx.textAlign = 'right';
    ctx.fillStyle = 'rgba(224, 242, 246, 0.5)';
    ctx.font = '500 14px "Segoe UI", Arial, sans-serif';
    ctx.fillText(value, x + w, y);
    ctx.textAlign = 'left';
    drawBar(ctx, x, y + 10, w, 7, pct, color);
}

function drawSoftwareScreen(ctx, x, y, w, h, key) {
    const gap = 16;

    if (key === 'sistem') {
        const cardW = (w - gap * 2) / 3;
        const cards = [
            ['Startup Repair', 'Perbaiki berkas boot yang rusak.'],
            ['System Restore', 'Kembalikan sistem ke titik pulih.'],
            ['Reset this PC', 'Pasang ulang tanpa menghapus data.'],
        ];
        cards.forEach((item, index) => {
            const cx = x + index * (cardW + gap);
            const body = screenPanel(ctx, cx, y, cardW, 116, '');
            ctx.fillStyle = '#e0f2fe';
            ctx.font = '700 18px "Segoe UI", Arial, sans-serif';
            ctx.fillText(item[0], body.x, body.y + 8);
            ctx.fillStyle = 'rgba(224, 242, 246, 0.5)';
            ctx.font = '500 13px "Segoe UI", Arial, sans-serif';
            wrapText(ctx, item[1], body.x, body.y + 32, body.w, 18, 2);
        });
        const body = screenPanel(ctx, x, y + 132, w, h - 132, 'Status pemulihan');
        ctx.fillStyle = 'rgba(224, 242, 246, 0.72)';
        ctx.font = '600 16px "Segoe UI", Arial, sans-serif';
        ctx.fillText('Memindai komponen sistem dan berkas boot', body.x, body.y + 12);
        drawBar(ctx, body.x, body.y + 28, body.w, 12, 64, '#22d3ee');
        ctx.fillStyle = 'rgba(224, 242, 246, 0.42)';
        ctx.font = '500 14px "Segoe UI", Arial, sans-serif';
        ctx.fillText('64%  •  Perkiraan 4 menit', body.x, body.y + 62);
        screenRow(ctx, body.x, body.y + 100, body.w, 'Windows Recovery Environment', 'Siap', 100, '#34d399');
        screenRow(ctx, body.x, body.y + 140, body.w, 'Titik pemulihan terakhir', 'Hari ini, 09:14', 100, '#67e8f9');
        return;
    }

    if (key === 'driver') {
        const leftW = 540;
        const rightW = w - leftW - gap;
        const body = screenPanel(ctx, x, y, leftW, 230, 'Device Manager');
        const devices = [
            ['Display adapters', 'Driver generik terdeteksi', false],
            ['Network adapters', 'Perlu pembaruan driver', true],
            ['Audio inputs and outputs', 'Berfungsi normal', false],
            ['Universal Serial Bus controllers', 'Berfungsi normal', false],
        ];
        devices.forEach((item, index) => {
            const rowY = body.y + 14 + index * 40;
            ctx.fillStyle = item[2] ? 'rgba(245, 158, 11, 0.14)' : 'rgba(224, 242, 246, 0.04)';
            roundRect(ctx, body.x, rowY, body.w, 32, 8);
            ctx.fill();
            ctx.beginPath();
            ctx.arc(body.x + 16, rowY + 16, 5, 0, Math.PI * 2);
            ctx.fillStyle = item[2] ? '#f59e0b' : '#34d399';
            ctx.fill();
            ctx.fillStyle = 'rgba(224, 242, 246, 0.78)';
            ctx.font = '600 14px "Segoe UI", Arial, sans-serif';
            ctx.fillText(item[0], body.x + 30, rowY + 21);
            ctx.textAlign = 'right';
            ctx.fillStyle = 'rgba(224, 242, 246, 0.4)';
            ctx.font = '500 12px "Segoe UI", Arial, sans-serif';
            ctx.fillText(item[1], body.x + body.w - 12, rowY + 21);
            ctx.textAlign = 'left';
        });

        const side = screenPanel(ctx, x + leftW + gap, y, rightW, 230, 'Update driver');
        ctx.fillStyle = 'rgba(224, 242, 246, 0.62)';
        ctx.font = '500 14px "Segoe UI", Arial, sans-serif';
        wrapText(ctx, 'Unduh driver resmi dari situs produsen perangkat. Cadangkan pengaturan sebelum memperbarui.', side.x, side.y + 8, side.w, 20, 3);
        roundRect(ctx, side.x, side.y + 92, side.w, 42, 10);
        ctx.fillStyle = 'rgba(34, 211, 238, 0.16)';
        ctx.fill();
        ctx.strokeStyle = 'rgba(103, 232, 249, 0.45)';
        ctx.lineWidth = 1.5;
        ctx.stroke();
        ctx.fillStyle = '#67e8f9';
        ctx.font = '700 15px "Segoe UI", Arial, sans-serif';
        ctx.textAlign = 'center';
        ctx.fillText('Cari pembaruan', side.x + side.w / 2, side.y + 119);
        ctx.textAlign = 'left';

        const bottom = screenPanel(ctx, x, y + 246, w, h - 246, '');
        ctx.fillStyle = 'rgba(224, 242, 246, 0.6)';
        ctx.font = '600 15px "Segoe UI", Arial, sans-serif';
        ctx.fillText('Versi driver terpasang', bottom.x, bottom.y + 6);
        ctx.fillStyle = '#67e8f9';
        ctx.font = '700 24px "Segoe UI", Arial, sans-serif';
        ctx.fillText('31.0.101.4502', bottom.x, bottom.y + 42);
        drawChip(ctx, bottom.x + 230, bottom.y - 18, 'ROLLBACK TERSEDIA');
        drawChip(ctx, bottom.x + 400, bottom.y - 18, 'SIGNED BY VENDOR', '#34d399');
        return;
    }

    if (key === 'aplikasi') {
        const cardW = (w - gap * 2) / 3;
        drawStat(ctx, x, y, cardW, 96, 'CPU', '42%');
        drawStat(ctx, x + cardW + gap, y, cardW, 96, 'MEMORI', '68%', '#a78bfa');
        drawStat(ctx, x + (cardW + gap) * 2, y, cardW, 96, 'DISK', '24%', '#34d399');

        const body = screenPanel(ctx, x, y + 112, w, h - 112, 'Proses aktif');
        const processes = [
            ['chrome.exe', '8 tab peramban', 34],
            ['explorer.exe', 'Windows Explorer', 12],
            ['MsMpEng.exe', 'Antivirus scan', 8],
            ['OneDrive.exe', 'Sinkronisasi berkas', 5],
            ['Cursor.exe', 'Editor kode', 4],
        ];
        processes.forEach((item, index) => {
            const rowY = body.y + 8 + index * 34;
            ctx.fillStyle = 'rgba(224, 242, 246, 0.72)';
            ctx.font = '600 14px "Segoe UI", Arial, sans-serif';
            ctx.fillText(item[0], body.x, rowY);
            ctx.fillStyle = 'rgba(224, 242, 246, 0.4)';
            ctx.font = '500 12px "Segoe UI", Arial, sans-serif';
            ctx.fillText(item[1], body.x + 130, rowY);
            drawBar(ctx, body.x + 330, rowY - 8, 300, 8, item[2] * 2, index === 0 ? '#f59e0b' : '#22d3ee');
            ctx.textAlign = 'right';
            ctx.fillStyle = 'rgba(224, 242, 246, 0.55)';
            ctx.font = '500 12px "Segoe UI", Arial, sans-serif';
            ctx.fillText(item[2] + '%', body.x + body.w, rowY);
            ctx.textAlign = 'left';
        });
        drawChip(ctx, body.x, body.y + 180, 'STARTUP APPS: 6 AKTIF');
        drawChip(ctx, body.x + 220, body.y + 180, 'BOOT TIME: 38 DETIK', '#a78bfa');
        return;
    }

    if (key === 'keamanan') {
        const leftW = 540;
        const rightW = w - leftW - gap;
        const body = screenPanel(ctx, x, y, leftW, 230, 'Virus & threat protection');
        drawIcon(ctx, 'keamanan', body.x + 46, body.y + 52, 58, '#34d399');
        ctx.fillStyle = '#34d399';
        ctx.font = '700 24px "Segoe UI", Arial, sans-serif';
        ctx.fillText('Tidak ada ancaman', body.x + 92, body.y + 46);
        ctx.fillStyle = 'rgba(224, 242, 246, 0.52)';
        ctx.font = '500 14px "Segoe UI", Arial, sans-serif';
        ctx.fillText('Pemindaian terakhir: hari ini, 10:26', body.x + 92, body.y + 70);
        drawBar(ctx, body.x, body.y + 100, body.w, 12, 82, '#34d399');
        ctx.fillStyle = 'rgba(224, 242, 246, 0.42)';
        ctx.font = '500 13px "Segoe UI", Arial, sans-serif';
        ctx.fillText('Memindai 82%  •  1.284 berkas diperiksa', body.x, body.y + 132);
        drawChip(ctx, body.x, body.y + 160, 'REAL-TIME: AKTIF', '#34d399');
        drawChip(ctx, body.x + 190, body.y + 160, 'CLOUD: AKTIF', '#67e8f9');

        const side = screenPanel(ctx, x + leftW + gap, y, rightW, 230, 'Karantina');
        const items = [
            ['tracker.js', 'Ekstensi peramban'],
            ['setup_tool.exe', 'Berkas mencurigakan'],
        ];
        items.forEach((item, index) => {
            const rowY = side.y + 9 + index * 52;
            roundRect(ctx, side.x, rowY, side.w, 42, 9);
            ctx.fillStyle = 'rgba(245, 158, 11, 0.1)';
            ctx.fill();
            ctx.fillStyle = 'rgba(224, 242, 246, 0.75)';
            ctx.font = '600 13px "Segoe UI", Arial, sans-serif';
            ctx.fillText(item[0], side.x + 12, rowY + 18);
            ctx.fillStyle = 'rgba(224, 242, 246, 0.4)';
            ctx.font = '500 11px "Segoe UI", Arial, sans-serif';
            ctx.fillText(item[1], side.x + 12, rowY + 34);
        });

        const bottom = screenPanel(ctx, x, y + 246, w, h - 246, '');
        ctx.fillStyle = 'rgba(224, 242, 246, 0.6)';
        ctx.font = '600 15px "Segoe UI", Arial, sans-serif';
        ctx.fillText('Perlindungan aktif untuk berkas, peramban, dan akun.', bottom.x, bottom.y + 10);
        drawChip(ctx, bottom.x + 420, bottom.y - 16, 'FIREWALL: AKTIF', '#34d399');
        drawChip(ctx, bottom.x + 600, bottom.y - 16, 'UPDATE: TERBARU');
        return;
    }

    if (key === 'jaringan') {
        const leftW = 540;
        const rightW = w - leftW - gap;
        const body = screenPanel(ctx, x, y, leftW, 230, 'Wi-Fi');
        const networks = [
            ['FIXIT-HOME', 'Terhubung', 4, true],
            ['Kos_Melati_5G', 'Sinyal kuat', 3, false],
            ['Tenda_2.4G', 'Sinyal sedang', 2, false],
            ['Guest-WiFi', 'Terkunci', 1, false],
        ];
        networks.forEach((item, index) => {
            const rowY = body.y + 8 + index * 38;
            roundRect(ctx, body.x, rowY, body.w, 30, 8);
            ctx.fillStyle = item[3] ? 'rgba(34, 211, 238, 0.12)' : 'rgba(224, 242, 246, 0.03)';
            ctx.fill();
            ctx.fillStyle = item[3] ? '#67e8f9' : 'rgba(224, 242, 246, 0.72)';
            ctx.font = '600 13px "Segoe UI", Arial, sans-serif';
            ctx.fillText(item[0], body.x + 12, rowY + 20);
            ctx.textAlign = 'right';
            ctx.fillStyle = 'rgba(224, 242, 246, 0.42)';
            ctx.font = '500 11px "Segoe UI", Arial, sans-serif';
            ctx.fillText(item[1], body.x + body.w - 52, rowY + 20);
            ctx.textAlign = 'left';
            for (let b = 0; b < 4; b++) {
                ctx.fillStyle = b < item[2] ? '#67e8f9' : 'rgba(224, 242, 246, 0.16)';
                ctx.fillRect(body.x + body.w - 40 + b * 7, rowY + 20 - b * 3, 4, 5 + b * 3);
            }
        });

        const side = screenPanel(ctx, x + leftW + gap, y, rightW, 230, 'Adapter');
        const rows = [
            ['IP address', '192.168.1.24'],
            ['Gateway', '192.168.1.1'],
            ['DNS', '1.1.1.1'],
            ['Kecepatan', '866 Mbps'],
        ];
        rows.forEach((item, index) => {
            ctx.fillStyle = 'rgba(224, 242, 246, 0.45)';
            ctx.font = '500 13px "Segoe UI", Arial, sans-serif';
            ctx.fillText(item[0], side.x, side.y + 14 + index * 34);
            ctx.textAlign = 'right';
            ctx.fillStyle = 'rgba(224, 242, 246, 0.78)';
            ctx.font = '600 13px "Segoe UI", Arial, sans-serif';
            ctx.fillText(item[1], side.x + side.w, side.y + 14 + index * 34);
            ctx.textAlign = 'left';
        });

        const bottom = screenPanel(ctx, x, y + 246, w, h - 246, '');
        ctx.fillStyle = 'rgba(224, 242, 246, 0.62)';
        ctx.font = '600 15px "Segoe UI", Arial, sans-serif';
        ctx.fillText('Koneksi stabil • 5 GHz • Latensi 12 ms', bottom.x, bottom.y + 12);
        drawChip(ctx, bottom.x + 380, bottom.y - 16, 'PING: 12 MS', '#34d399');
        drawChip(ctx, bottom.x + 520, bottom.y - 16, 'DOWNLOAD: 94 MBPS');
        return;
    }

    // berkas
    const leftW = 400;
    const rightW = w - leftW - gap;
    const left = screenPanel(ctx, x, y, leftW, 230, 'Kapasitas disk');
    const cx = left.x + left.w / 2;
    const cy = left.y + 96;
    ctx.beginPath();
    ctx.arc(cx, cy, 72, 0, Math.PI * 2);
    ctx.strokeStyle = 'rgba(224, 242, 246, 0.1)';
    ctx.lineWidth = 18;
    ctx.stroke();
    ctx.beginPath();
    ctx.arc(cx, cy, 72, -Math.PI / 2, -Math.PI / 2 + Math.PI * 2 * 0.82);
    ctx.strokeStyle = '#22d3ee';
    ctx.lineWidth = 18;
    ctx.lineCap = 'round';
    ctx.stroke();
    ctx.textAlign = 'center';
    ctx.fillStyle = '#f0f9ff';
    ctx.font = '800 36px "Segoe UI", Arial, sans-serif';
    ctx.fillText('82%', cx, cy + 8);
    ctx.fillStyle = 'rgba(224, 242, 246, 0.45)';
    ctx.font = '500 13px "Segoe UI", Arial, sans-serif';
    ctx.fillText('TERPAKAI', cx, cy + 30);
    ctx.textAlign = 'left';
    ctx.fillStyle = 'rgba(224, 242, 246, 0.55)';
    ctx.font = '500 13px "Segoe UI", Arial, sans-serif';
    ctx.fillText('476 GB dari 512 GB', left.x, left.y + left.h - 12);

    const right = screenPanel(ctx, x + leftW + gap, y, rightW, 230, 'Rincian penyimpanan');
    const categories = [
        ['Aplikasi', 96, '#22d3ee'],
        ['Dokumen', 74, '#a78bfa'],
        ['Unduhan', 42, '#f59e0b'],
        ['Sistem', 38, '#34d399'],
    ];
    categories.forEach((item, index) => {
        screenRow(ctx, right.x, right.y + 12 + index * 36, right.w, item[0], item[1] + ' GB', (item[1] / 120) * 100, item[2]);
    });

    const bottom = screenPanel(ctx, x, y + 246, w, h - 246, '');
    ctx.fillStyle = 'rgba(224, 242, 246, 0.62)';
    ctx.font = '600 15px "Segoe UI", Arial, sans-serif';
    ctx.fillText('Rekomendasi pembersihan: 12,4 GB dapat dibebaskan.', bottom.x, bottom.y + 12);
    drawChip(ctx, bottom.x + 470, bottom.y - 16, 'BERSIHKAN SEKARANG', '#34d399');
}

function drawColorBars(ctx, x, y, w, h) {
    const colors = ['#e2e8f0', '#facc15', '#22d3ee', '#34d399', '#a78bfa', '#fb7185', '#1e293b'];
    const barW = w / colors.length;
    colors.forEach((color, index) => {
        ctx.fillStyle = color;
        ctx.fillRect(x + index * barW, y, barW, h);
    });
    ctx.fillStyle = 'rgba(2, 10, 15, 0.7)';
    ctx.fillRect(x, y + h - 46, w, 46);
    ctx.fillStyle = 'rgba(240, 249, 255, 0.85)';
    ctx.font = '600 16px "Segoe UI", Arial, sans-serif';
    ctx.fillText('Display test  •  1920 × 1080  •  60 Hz', x + 18, y + h - 17);
}

function drawBatteryIcon(ctx, x, y, w, h, pct) {
    roundRect(ctx, x, y, w, h, 12);
    ctx.strokeStyle = '#67e8f9';
    ctx.lineWidth = 4;
    ctx.stroke();
    ctx.fillStyle = 'rgba(103, 232, 249, 0.75)';
    ctx.fillRect(x + w + 4, y + h * 0.28, 8, h * 0.44);
    const fillW = Math.max(0, Math.min(1, pct / 100)) * (w - 16);
    roundRect(ctx, x + 8, y + 8, fillW, h - 16, 6);
    ctx.fillStyle = pct > 30 ? '#34d399' : '#f59e0b';
    ctx.fill();
}

function drawHardwareScreen(ctx, x, y, w, h, key) {
    const gap = 16;

    if (key === 'umum') {
        const cardW = (w - gap * 3) / 4;
        drawStat(ctx, x, y, cardW, 92, 'CPU', '42%');
        drawStat(ctx, x + (cardW + gap), y, cardW, 92, 'RAM', '68%', '#a78bfa');
        drawStat(ctx, x + (cardW + gap) * 2, y, cardW, 92, 'DISK', '82%', '#f59e0b');
        drawStat(ctx, x + (cardW + gap) * 3, y, cardW, 92, 'BATERAI', '78%', '#34d399');
        const body = screenPanel(ctx, x, y + 108, w, h - 108, 'Status perangkat');
        roundRect(ctx, body.x, body.y + 16, 380, 170, 18);
        ctx.fillStyle = 'rgba(34, 211, 238, 0.06)';
        ctx.fill();
        ctx.strokeStyle = 'rgba(103, 232, 249, 0.2)';
        ctx.lineWidth = 2;
        ctx.stroke();
        roundRect(ctx, body.x + 70, body.y + 48, 240, 110, 10);
        ctx.strokeStyle = '#67e8f9';
        ctx.lineWidth = 3;
        ctx.stroke();
        ctx.beginPath();
        ctx.moveTo(body.x + 52, body.y + 166);
        ctx.lineTo(body.x + 328, body.y + 166);
        ctx.stroke();
        ctx.fillStyle = 'rgba(224, 242, 246, 0.55)';
        ctx.font = '500 13px "Segoe UI", Arial, sans-serif';
        ctx.fillText('FIXIT X13', body.x + 140, body.y + 184);
        ctx.fillStyle = '#e0f2fe';
        ctx.font = '700 20px "Segoe UI", Arial, sans-serif';
        ctx.fillText('Perangkat siap diperiksa', body.x + 420, body.y + 48);
        ctx.fillStyle = 'rgba(224, 242, 246, 0.52)';
        ctx.font = '500 14px "Segoe UI", Arial, sans-serif';
        wrapText(ctx, 'Pilih langkah solusi untuk melihat komponen yang disorot dan informasi keselamatan.', body.x + 420, body.y + 78, 380, 20, 3);
        drawChip(ctx, body.x + 420, body.y + 144, 'SISTEM STABIL', '#34d399');
        return;
    }

    if (key === 'layar') {
        const body = screenPanel(ctx, x, y, w, 250, 'Display test');
        drawColorBars(ctx, body.x, body.y + 4, body.w, 170);
        ctx.fillStyle = 'rgba(224, 242, 246, 0.55)';
        ctx.font = '500 14px "Segoe UI", Arial, sans-serif';
        ctx.fillText('Panel: IPS  •  Refresh: 60 Hz  •  Skala: 100%', body.x, body.y + 200);
        drawStat(ctx, x, y + 266, (w - gap * 2) / 3, 86, 'RESOLUSI', '1920×1080');
        drawStat(ctx, x + (w - gap * 2) / 3 + gap, y + 266, (w - gap * 2) / 3, 86, 'KECERAHAN', '72%', '#f59e0b');
        drawStat(ctx, x + ((w - gap * 2) / 3 + gap) * 2, y + 266, (w - gap * 2) / 3, 86, 'KONDISI', 'BAIK', '#34d399');
        return;
    }

    if (key === 'baterai') {
        const body = screenPanel(ctx, x, y, w, 220, 'Battery health');
        drawBatteryIcon(ctx, body.x, body.y + 24, 300, 110, 78);
        ctx.fillStyle = '#f0f9ff';
        ctx.font = '800 48px "Segoe UI", Arial, sans-serif';
        ctx.fillText('78%', body.x + 340, body.y + 92);
        ctx.fillStyle = 'rgba(224, 242, 246, 0.5)';
        ctx.font = '500 14px "Segoe UI", Arial, sans-serif';
        ctx.fillText('Sisa waktu ± 4 jam 12 menit', body.x + 340, body.y + 120);
        drawChip(ctx, body.x + 340, body.y + 136, 'MODE HEMAT DAYA', '#34d399');
        drawStat(ctx, x, y + 236, (w - gap * 2) / 3, 100, 'KESEHATAN', '91%', '#34d399');
        drawStat(ctx, x + (w - gap * 2) / 3 + gap, y + 236, (w - gap * 2) / 3, 100, 'SIKLUS', '214', '#67e8f9');
        drawStat(ctx, x + ((w - gap * 2) / 3 + gap) * 2, y + 236, (w - gap * 2) / 3, 100, 'SUHU', '31°C', '#f59e0b');
        return;
    }

    if (key === 'daya') {
        const body = screenPanel(ctx, x, y, w, 240, 'Power delivery');
        ctx.strokeStyle = '#67e8f9';
        ctx.lineWidth = 5;
        ctx.beginPath();
        ctx.moveTo(body.x + 40, body.y + 84);
        ctx.lineTo(body.x + 116, body.y + 84);
        ctx.stroke();
        roundRect(ctx, body.x + 116, body.y + 56, 54, 56, 10);
        ctx.stroke();
        ctx.beginPath();
        ctx.moveTo(body.x + 170, body.y + 84);
        ctx.lineTo(body.x + 230, body.y + 84);
        ctx.stroke();
        ctx.fillStyle = 'rgba(224, 242, 246, 0.55)';
        ctx.font = '600 15px "Segoe UI", Arial, sans-serif';
        ctx.fillText('Adaptor terhubung', body.x + 270, body.y + 66);
        ctx.fillStyle = '#34d399';
        ctx.font = '800 44px "Segoe UI", Arial, sans-serif';
        ctx.fillText('65 W', body.x + 270, body.y + 116);
        drawChip(ctx, body.x + 270, body.y + 134, 'CHARGING', '#34d399');
        drawStat(ctx, x, y + 256, (w - gap * 2) / 3, 86, 'TEGANGAN', '19.5 V');
        drawStat(ctx, x + (w - gap * 2) / 3 + gap, y + 256, (w - gap * 2) / 3, 86, 'ARUS', '3.3 A', '#a78bfa');
        drawStat(ctx, x + ((w - gap * 2) / 3 + gap) * 2, y + 256, (w - gap * 2) / 3, 86, 'ADAPTOR', '65 W', '#34d399');
        return;
    }

    if (key === 'ram') {
        const body = screenPanel(ctx, x, y, w, 220, 'Memory');
        for (let i = 0; i < 2; i++) {
            const stickY = body.y + 18 + i * 58;
            roundRect(ctx, body.x, stickY, 320, 42, 8);
            ctx.fillStyle = 'rgba(34, 211, 238, 0.12)';
            ctx.fill();
            ctx.strokeStyle = 'rgba(103, 232, 249, 0.35)';
            ctx.lineWidth = 1.5;
            ctx.stroke();
            for (let c = 0; c < 6; c++) {
                ctx.fillStyle = 'rgba(2, 10, 15, 0.65)';
                ctx.fillRect(body.x + 18 + c * 48, stickY + 9, 30, 24);
            }
            ctx.fillStyle = 'rgba(224, 242, 246, 0.5)';
            ctx.font = '600 13px "Segoe UI", Arial, sans-serif';
            ctx.fillText('SO-DIMM ' + (i + 1), body.x + 338, stickY + 26);
        }
        drawBar(ctx, body.x, body.y + 148, body.w, 12, 68, '#a78bfa');
        ctx.fillStyle = 'rgba(224, 242, 246, 0.5)';
        ctx.font = '500 13px "Segoe UI", Arial, sans-serif';
        ctx.fillText('10,9 GB terpakai dari 16 GB', body.x, body.y + 182);
        drawStat(ctx, x, y + 236, (w - gap * 2) / 3, 100, 'SLOT', '2 / 2', '#34d399');
        drawStat(ctx, x + (w - gap * 2) / 3 + gap, y + 236, (w - gap * 2) / 3, 100, 'KAPASITAS', '16 GB');
        drawStat(ctx, x + ((w - gap * 2) / 3 + gap) * 2, y + 236, (w - gap * 2) / 3, 100, 'KECEPATAN', '3200 MHz', '#a78bfa');
        return;
    }

    if (key === 'penyimpanan') {
        const body = screenPanel(ctx, x, y, w, 220, 'Storage health');
        roundRect(ctx, body.x, body.y + 24, 300, 110, 14);
        ctx.fillStyle = 'rgba(34, 211, 238, 0.08)';
        ctx.fill();
        ctx.strokeStyle = 'rgba(103, 232, 249, 0.4)';
        ctx.lineWidth = 2;
        ctx.stroke();
        for (let i = 0; i < 4; i++) {
            ctx.fillStyle = 'rgba(2, 10, 15, 0.6)';
            ctx.fillRect(body.x + 30 + i * 60, body.y + 46, 38, 42);
        }
        ctx.fillStyle = 'rgba(224, 242, 246, 0.45)';
        ctx.font = '600 13px "Segoe UI", Arial, sans-serif';
        ctx.fillText('NVMe SSD 512 GB', body.x + 30, body.y + 116);
        ctx.fillStyle = '#34d399';
        ctx.font = '800 44px "Segoe UI", Arial, sans-serif';
        ctx.fillText('92%', body.x + 340, body.y + 90);
        ctx.fillStyle = 'rgba(224, 242, 246, 0.5)';
        ctx.font = '500 14px "Segoe UI", Arial, sans-serif';
        ctx.fillText('Kesehatan media', body.x + 340, body.y + 116);
        drawChip(ctx, body.x + 340, body.y + 132, 'SMART: OK', '#34d399');
        drawStat(ctx, x, y + 236, (w - gap * 2) / 3, 100, 'TERPAKAI', '82%', '#f59e0b');
        drawStat(ctx, x + (w - gap * 2) / 3 + gap, y + 236, (w - gap * 2) / 3, 100, 'SUHU', '41°C', '#67e8f9');
        drawStat(ctx, x + ((w - gap * 2) / 3 + gap) * 2, y + 236, (w - gap * 2) / 3, 100, 'TBW', '12,4 TB', '#a78bfa');
        return;
    }

    if (key === 'kipas') {
        const body = screenPanel(ctx, x, y, w, 230, 'Thermal');
        const cx = body.x + 90;
        const cy = body.y + 86;
        ctx.beginPath();
        ctx.arc(cx, cy, 58, 0, Math.PI * 2);
        ctx.strokeStyle = 'rgba(103, 232, 249, 0.55)';
        ctx.lineWidth = 6;
        ctx.stroke();
        for (let i = 0; i < 9; i++) {
            const angle = (i / 9) * Math.PI * 2;
            ctx.beginPath();
            ctx.moveTo(cx, cy);
            ctx.lineTo(cx + Math.cos(angle) * 48, cy + Math.sin(angle) * 48);
            ctx.strokeStyle = 'rgba(103, 232, 249, 0.35)';
            ctx.lineWidth = 8;
            ctx.stroke();
        }
        ctx.beginPath();
        ctx.arc(cx, cy, 12, 0, Math.PI * 2);
        ctx.fillStyle = '#67e8f9';
        ctx.fill();
        ctx.fillStyle = '#f0f9ff';
        ctx.font = '800 40px "Segoe UI", Arial, sans-serif';
        ctx.fillText('3.200 RPM', body.x + 200, body.y + 76);
        ctx.fillStyle = 'rgba(224, 242, 246, 0.5)';
        ctx.font = '500 14px "Segoe UI", Arial, sans-serif';
        ctx.fillText('Kecepatan kipas saat ini', body.x + 200, body.y + 102);
        drawChip(ctx, body.x + 200, body.y + 118, 'MODE SENYAP', '#34d399');
        drawBar(ctx, body.x, body.y + 156, body.w, 12, 62, '#f59e0b');
        ctx.fillStyle = 'rgba(224, 242, 246, 0.5)';
        ctx.font = '500 13px "Segoe UI", Arial, sans-serif';
        ctx.fillText('CPU 68°C  •  GPU 61°C  •  Batas 95°C', body.x, body.y + 190);
        drawStat(ctx, x, y + 246, (w - gap * 2) / 3, 90, 'CPU', '68°C', '#f59e0b');
        drawStat(ctx, x + (w - gap * 2) / 3 + gap, y + 246, (w - gap * 2) / 3, 90, 'GPU', '61°C', '#67e8f9');
        drawStat(ctx, x + ((w - gap * 2) / 3 + gap) * 2, y + 246, (w - gap * 2) / 3, 90, 'STATUS', 'NORMAL', '#34d399');
        return;
    }

    if (key === 'port') {
        const body = screenPanel(ctx, x, y, w, 260, 'Port & konektor');
        const ports = [
            ['USB-C', 'Power delivery + data', 'OK'],
            ['USB-A 3.0', 'Perangkat eksternal', 'OK'],
            ['HDMI', 'Output display', 'OK'],
            ['Audio 3.5 mm', 'Headset', 'OK'],
        ];
        ports.forEach((item, index) => {
            const rowY = body.y + 8 + index * 42;
            roundRect(ctx, body.x, rowY, body.w, 34, 8);
            ctx.fillStyle = 'rgba(224, 242, 246, 0.04)';
            ctx.fill();
            ctx.fillStyle = 'rgba(224, 242, 246, 0.78)';
            ctx.font = '600 14px "Segoe UI", Arial, sans-serif';
            ctx.fillText(item[0], body.x + 14, rowY + 22);
            ctx.fillStyle = 'rgba(224, 242, 246, 0.42)';
            ctx.font = '500 12px "Segoe UI", Arial, sans-serif';
            ctx.fillText(item[1], body.x + 160, rowY + 22);
            ctx.textAlign = 'right';
            ctx.fillStyle = '#34d399';
            ctx.font = '700 13px "Segoe UI", Arial, sans-serif';
            ctx.fillText(item[2], body.x + body.w - 14, rowY + 22);
            ctx.textAlign = 'left';
        });
        drawStat(ctx, x, y + 276, (w - gap) / 2, 60, 'PORT TERDETEKSI', '6', '#67e8f9');
        drawStat(ctx, x + (w - gap) / 2 + gap, y + 276, (w - gap) / 2, 60, 'KONDISI', 'BAIK', '#34d399');
        return;
    }

    if (key === 'keyboard') {
        const body = screenPanel(ctx, x, y, w, 260, 'Keyboard test');
        const keyW = 44;
        const keyH = 30;
        const startX = body.x + 10;
        const startY = body.y + 18;
        for (let row = 0; row < 5; row++) {
            const cols = row === 0 ? 14 : 13;
            for (let col = 0; col < cols; col++) {
                const active = (row === 2 && col === 4) || (row === 3 && col === 8);
                roundRect(ctx, startX + col * (keyW + 5) + (row > 0 ? 10 : 0), startY + row * (keyH + 6), keyW, keyH, 6);
                ctx.fillStyle = active ? 'rgba(34, 211, 238, 0.35)' : 'rgba(224, 242, 246, 0.08)';
                ctx.fill();
                ctx.strokeStyle = active ? '#67e8f9' : 'rgba(224, 242, 246, 0.16)';
                ctx.lineWidth = 1;
                ctx.stroke();
            }
        }
        drawChip(ctx, body.x + 10, body.y + 198, 'SEMUA TOMBOL NORMAL', '#34d399');
        ctx.fillStyle = 'rgba(224, 242, 246, 0.45)';
        ctx.font = '500 13px "Segoe UI", Arial, sans-serif';
        ctx.fillText('Touchpad: presisi  •  Backlight: aktif', body.x + 280, body.y + 216);
        return;
    }

    if (key === 'motherboard') {
        const body = screenPanel(ctx, x, y, w, 260, 'System information');
        const rows = [
            ['BIOS', 'FIXIT 1.42', '#67e8f9'],
            ['Chipset', 'Intel HM770', '#67e8f9'],
            ['Serial', 'FX13-2026-0042', '#a78bfa'],
            ['Uptime', '2 hari 06:41', '#34d399'],
            ['Suhu VRM', '54°C', '#f59e0b'],
        ];
        rows.forEach((item, index) => {
            const rowY = body.y + 8 + index * 34;
            ctx.fillStyle = 'rgba(224, 242, 246, 0.45)';
            ctx.font = '500 13px "Segoe UI", Arial, sans-serif';
            ctx.fillText(item[0], body.x, rowY + 20);
            ctx.textAlign = 'right';
            ctx.fillStyle = item[2];
            ctx.font = '600 13px "Segoe UI", Arial, sans-serif';
            ctx.fillText(item[1], body.x + body.w, rowY + 20);
            ctx.textAlign = 'left';
        });
        drawChip(ctx, body.x, body.y + 190, 'POST: LULUS', '#34d399');
        return;
    }

    const body = screenPanel(ctx, x, y, w, h - 20, 'Diagnostik komponen');
    drawIcon(ctx, key, body.x + 60, body.y + 70, 70, '#67e8f9');
    ctx.fillStyle = '#e0f2fe';
    ctx.font = '700 20px "Segoe UI", Arial, sans-serif';
    ctx.fillText(metaFor(key).label, body.x + 130, body.y + 58);
    ctx.fillStyle = 'rgba(224, 242, 246, 0.5)';
    ctx.font = '500 14px "Segoe UI", Arial, sans-serif';
    wrapText(ctx, metaFor(key).detail, body.x + 130, body.y + 86, 600, 20, 3);
}

function shadowTexture() {
    if (shadowTextureCache.texture) {
        return shadowTextureCache.texture;
    }
    const canvas = createCanvas(256, 256);
    const ctx = canvas.getContext('2d');
    const gradient = ctx.createRadialGradient(128, 128, 10, 128, 128, 124);
    gradient.addColorStop(0, 'rgba(8, 51, 68, 0.42)');
    gradient.addColorStop(0.55, 'rgba(8, 51, 68, 0.16)');
    gradient.addColorStop(1, 'rgba(8, 51, 68, 0)');
    ctx.fillStyle = gradient;
    ctx.fillRect(0, 0, 256, 256);
    shadowTextureCache.texture = finishTexture(canvas);
    return shadowTextureCache.texture;
}

function floorTexture() {
    if (floorTextureCache.texture) {
        return floorTextureCache.texture;
    }
    const canvas = createCanvas(512, 512);
    const ctx = canvas.getContext('2d');
    ctx.clearRect(0, 0, 512, 512);
    const gradient = ctx.createRadialGradient(256, 256, 30, 256, 256, 250);
    gradient.addColorStop(0, 'rgba(14, 116, 144, 0.22)');
    gradient.addColorStop(0.62, 'rgba(14, 116, 144, 0.08)');
    gradient.addColorStop(1, 'rgba(14, 116, 144, 0)');
    ctx.fillStyle = gradient;
    ctx.fillRect(0, 0, 512, 512);
    ctx.strokeStyle = 'rgba(34, 211, 238, 0.13)';
    ctx.lineWidth = 1;
    for (let i = 1; i <= 4; i++) {
        ctx.beginPath();
        ctx.arc(256, 256, 60 + i * 45, 0, Math.PI * 2);
        ctx.stroke();
    }
    for (let i = 0; i < 12; i++) {
        const angle = (i / 12) * Math.PI * 2;
        ctx.beginPath();
        ctx.moveTo(256 + Math.cos(angle) * 60, 256 + Math.sin(angle) * 60);
        ctx.lineTo(256 + Math.cos(angle) * 244, 256 + Math.sin(angle) * 244);
        ctx.strokeStyle = 'rgba(34, 211, 238, 0.08)';
        ctx.stroke();
    }
    floorTextureCache.texture = finishTexture(canvas);
    return floorTextureCache.texture;
}

function ventTexture() {
    if (ventTextureCache.texture) {
        return ventTextureCache.texture;
    }
    const canvas = createCanvas(512, 128);
    const ctx = canvas.getContext('2d');
    ctx.clearRect(0, 0, 512, 128);
    roundRect(ctx, 4, 4, 504, 120, 18);
    ctx.fillStyle = 'rgba(10, 15, 20, 0.85)';
    ctx.fill();
    ctx.strokeStyle = 'rgba(148, 163, 184, 0.25)';
    ctx.lineWidth = 2;
    ctx.stroke();
    for (let i = 0; i < 18; i++) {
        roundRect(ctx, 22 + i * 26, 22, 12, 84, 6);
        ctx.fillStyle = 'rgba(2, 8, 12, 0.92)';
        ctx.fill();
    }
    ventTextureCache.texture = finishTexture(canvas);
    return ventTextureCache.texture;
}

function labelTexture() {
    if (labelTextureCache.texture) {
        return labelTextureCache.texture;
    }
    const canvas = createCanvas(512, 256);
    const ctx = canvas.getContext('2d');
    ctx.clearRect(0, 0, 512, 256);
    roundRect(ctx, 8, 8, 496, 240, 18);
    ctx.fillStyle = 'rgba(226, 232, 240, 0.92)';
    ctx.fill();
    ctx.strokeStyle = 'rgba(100, 116, 139, 0.5)';
    ctx.lineWidth = 2;
    ctx.stroke();
    ctx.fillStyle = '#0f172a';
    ctx.font = '800 38px "Segoe UI", Arial, sans-serif';
    ctx.fillText('FIXIT X13', 34, 70);
    ctx.fillStyle = '#334155';
    ctx.font = '600 18px "Segoe UI", Arial, sans-serif';
    ctx.fillText('Ultrabook • Model 2026', 34, 102);
    ctx.fillStyle = '#475569';
    ctx.font = '500 14px "Segoe UI", Arial, sans-serif';
    ctx.fillText('Input: 20V ⎓ 3.25A     Li-ion 56Wh', 34, 146);
    ctx.fillText('SN: FX13-2026-0042', 34, 172);
    ctx.fillStyle = 'rgba(15, 23, 42, 0.08)';
    for (let i = 0; i < 12; i++) {
        ctx.fillRect(34 + i * 18, 196, 8, 28);
    }
    labelTextureCache.texture = finishTexture(canvas);
    return labelTextureCache.texture;
}

function logoTexture() {
    if (logoTextureCache.texture) {
        return logoTextureCache.texture;
    }
    const canvas = createCanvas(512, 128);
    const ctx = canvas.getContext('2d');
    ctx.clearRect(0, 0, 512, 128);
    ctx.fillStyle = 'rgba(15, 23, 42, 0.55)';
    ctx.font = '800 64px "Segoe UI", Arial, sans-serif';
    ctx.textAlign = 'center';
    ctx.fillText('FIXIT', 256, 86);
    ctx.textAlign = 'left';
    logoTextureCache.texture = finishTexture(canvas);
    return logoTextureCache.texture;
}

function pcbTexture() {
    if (pcbTextureCache.texture) {
        return pcbTextureCache.texture;
    }
    const canvas = createCanvas(512, 256);
    const ctx = canvas.getContext('2d');
    ctx.fillStyle = '#0d3b2e';
    ctx.fillRect(0, 0, 512, 256);
    ctx.strokeStyle = 'rgba(52, 211, 153, 0.28)';
    ctx.lineWidth = 2;
    for (let i = 0; i < 34; i++) {
        const x = (i * 73) % 500;
        const y = (i * 37) % 240;
        ctx.beginPath();
        ctx.moveTo(x, y);
        ctx.lineTo(x + 40, y);
        ctx.lineTo(x + 60, y + 20);
        ctx.lineTo(x + 110, y + 20);
        ctx.stroke();
    }
    ctx.fillStyle = 'rgba(250, 204, 21, 0.35)';
    for (let i = 0; i < 40; i++) {
        ctx.beginPath();
        ctx.arc((i * 97) % 512, (i * 53) % 256, 2, 0, Math.PI * 2);
        ctx.fill();
    }
    ctx.fillStyle = 'rgba(226, 232, 240, 0.22)';
    ctx.font = '600 11px "Segoe UI", Arial, sans-serif';
    ctx.fillText('FIXIT MAINBOARD  •  REV 1.4', 18, 24);
    ctx.fillText('MADE IN INDONESIA', 18, 240);
    pcbTextureCache.texture = finishTexture(canvas);
    return pcbTextureCache.texture;
}
class LaptopViewer {
    constructor(root) {
        this.root = root;
        if (window.__FIXIT_DEBUG) {
            window.__fixitViewers = (window.__fixitViewers || []).concat(this);
        }
        this.stage = root.querySelector('[data-solusi3d-stage]');
        this.mount = root.querySelector('[data-solusi3d-canvas]');
        this.chip = root.querySelector('[data-solusi3d-chip]');
        this.modeEl = root.querySelector('[data-solusi3d-mode]');
        this.labelEl = root.querySelector('[data-solusi3d-label]');
        this.detailEl = root.querySelector('[data-solusi3d-detail]');
        this.safetyEl = root.querySelector('[data-solusi3d-safety]');
        this.badgeEl = root.querySelector('[data-solusi3d-badge]');
        this.calloutEl = root.querySelector('[data-solusi3d-callout]');
        this.calloutLabelEl = root.querySelector('[data-solusi3d-callout-label]');
        this.calloutModeEl = root.querySelector('[data-solusi3d-callout-mode]');
        this.fullscreenButton = root.querySelector('[data-solusi3d-fullscreen]');
        this.replayButton = root.querySelector('[data-solusi3d-replay]');
        this.calloutActionEl = root.querySelector('[data-solusi3d-callout-aksi]');
        this.actionWrapEl = root.querySelector('[data-solusi3d-action]');
        this.actionLabelEl = root.querySelector('[data-solusi3d-action-label]');
        this.actionDetailEl = root.querySelector('[data-solusi3d-action-detail]');
        this.steps = Array.from(root.querySelectorAll('[data-solusi3d-step]'));
        this.softwareKeys = String(root.dataset.kategoriSoftware || '')
            .split(',')
            .map((item) => item.trim())
            .filter((item) => SOFTWARE.has(item));
        this.reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        this.scene = null;
        this.camera = null;
        this.renderer = null;
        this.controls = null;
        this.laptop = null;
        this.parts = new Map();
        this.partPickables = new Map();
        this.cardPickables = [];
        this.internalPickables = [];
        this.exteriorPickables = [];
        this.coverMats = [];
        this.floorMats = [];
        this.activeGroup = null;
        this.activeMats = [];
        this.activeStep = null;
        this.activeKey = 'umum';
        this.warn = false;
        this.mode = 'device';
        this.goal = null;
        this.goalDeadline = 0;
        this.autoRotate = false;
        this.inView = false;
        this.frame = 0;
        this.lastTime = 0;
        this.pointerDown = null;
        this.quality = 'high';
        this.hologramOpacity = 0;
        this.floorOpacity = 1;
        this.coverOpacity = 1;
        this.sceneFailed = false;
        this.tmpVec = new THREE.Vector3();
        this.tmpVec2 = new THREE.Vector3();
        this.raycaster = new THREE.Raycaster();
        this.pointer = new THREE.Vector2();
        this.coverHome = new THREE.Vector3(0, 0, 0);
        this.coverRemoved = new THREE.Vector3(-1.15, -0.62, 0.45);
        this.coverRotation = { x: 0, y: 0, z: 0 };
        this.targets = {
            lid: LID_OPEN,
            coverOpacity: 1,
            hologram: 0,
            floor: 1,
            bottomLight: 0,
            laptopRotY: BASE_ROT_Y,
        };

        this.actionCache = new Map();
        this.activeAction = null;
        this.actionPartKey = null;
        this.activeAksi = root.dataset.aksiAwal || 'auto';
        this.actionState = 'idle';
        this.actionTime = 0;
        this.actionDuration = 0;
        this.actionStartedAt = 0;
        this.actionAppear = 1;
        this.actionPreset = null;

        this.bindSteps();
        this.bindFullscreen();
        this.selectStep(this.defaultStep(), { immediate: true });

        this.observer = new IntersectionObserver((entries) => {
            for (const entry of entries) {
                this.inView = entry.isIntersecting;
                if (this.inView) {
                    this.ensureScene();
                    this.start();
                } else {
                    this.stop();
                }
            }
        }, { rootMargin: '200px 0px', threshold: 0.01 });
        this.observer.observe(root);

        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                this.stop();
            } else if (this.inView) {
                this.start();
            }
        });

        const resetButton = root.querySelector('[data-solusi3d-reset]');
        if (resetButton) {
            resetButton.addEventListener('click', () => this.resetView());
        }

        const rotateButton = root.querySelector('[data-solusi3d-rotate]');
        if (rotateButton) {
            this.rotateButton = rotateButton;
            rotateButton.addEventListener('click', () => this.toggleAutoRotate());
        }

        if (this.replayButton) {
            this.replayButton.addEventListener('click', () => this.replayAction());
        }
    }

    defaultStep() {
        const key = this.root.dataset.komponenAwal || 'umum';
        return this.steps.find((step) => step.dataset.komponen === key) || this.steps[0] || null;
    }

    modeForKey(key) {
        if (SOFTWARE.has(key)) {
            return 'software';
        }
        if (INTERNAL.has(key)) {
            return 'internal';
        }
        if (EXTERIOR.has(key)) {
            return 'exterior';
        }
        return 'device';
    }

    modeLabel(mode) {
        if (mode === 'software') {
            return 'Software';
        }
        if (mode === 'internal' || mode === 'exterior') {
            return 'Hardware';
        }
        return 'Perangkat';
    }

    setModeLabel(mode) {
        this.mode = mode;
        this.root.dataset.mode = mode;
        if (this.modeEl) {
            this.modeEl.textContent = this.modeLabel(mode);
            this.modeEl.dataset.mode = mode;
        }
        if (this.calloutModeEl) {
            this.calloutModeEl.textContent = this.modeLabel(mode);
        }
    }

    bindSteps() {
        this.steps.forEach((step) => {
            step.addEventListener('click', () => this.selectStep(step));
        });

        const list = this.root.querySelector('[data-solusi3d-steps]');
        if (!list) {
            return;
        }
        list.addEventListener('keydown', (event) => {
            if (!['ArrowDown', 'ArrowUp', 'ArrowLeft', 'ArrowRight'].includes(event.key)) {
                return;
            }
            const current = document.activeElement;
            const index = this.steps.indexOf(current);
            if (index === -1) {
                return;
            }
            event.preventDefault();
            const next = event.key === 'ArrowDown' || event.key === 'ArrowRight' ? 1 : -1;
            const target = this.steps[(index + next + this.steps.length) % this.steps.length];
            target.focus();
            this.selectStep(target);
        });
    }

    selectStep(step, options = {}) {
        if (!step) {
            return;
        }
        this.activeStep = step;
        this.steps.forEach((item) => {
            item.setAttribute('aria-pressed', item === step ? 'true' : 'false');
        });

        this.clearAction();

        const key = step.dataset.komponen || 'umum';
        const warn = step.dataset.butuhTeknisi === '1';
        const aksiKey = step.dataset.aksi || 'auto';
        const aksi = aksiMetaFor(aksiKey);
        const meta = metaFor(key);
        const mode = this.modeForKey(key);

        this.activeKey = key;
        this.warn = warn;
        this.activeAksi = aksiKey;
        this.root.dataset.aksiAktif = aksiKey;
        this.setModeLabel(mode);

        if (this.chip) {
            this.chip.textContent = meta.label;
        }
        if (this.labelEl) {
            this.labelEl.textContent = meta.label;
        }
        if (this.detailEl) {
            this.detailEl.textContent = meta.detail || '';
        }
        if (this.safetyEl) {
            this.safetyEl.textContent = meta.safety || '';
            this.safetyEl.hidden = !meta.safety;
        }
        if (this.badgeEl) {
            this.badgeEl.hidden = !warn;
        }
        if (this.calloutActionEl) {
            this.calloutActionEl.textContent = aksiKey === 'auto' ? '' : aksi.label;
            this.calloutActionEl.hidden = aksiKey === 'auto';
        }
        if (this.actionWrapEl) {
            this.actionWrapEl.hidden = aksiKey === 'auto';
            if (aksiKey !== 'auto') {
                if (this.actionLabelEl) {
                    this.actionLabelEl.textContent = aksi.label;
                }
                if (this.actionDetailEl) {
                    this.actionDetailEl.textContent = aksi.detail || '';
                }
            }
        }
        if (this.replayButton) {
            this.replayButton.hidden = aksiKey === 'auto';
            this.replayButton.disabled = aksiKey === 'auto';
        }
        this.root.classList.toggle('is-teknisi', warn);

        if (this.scene) {
            this.applyComponent(key, warn, options.immediate === true);
            this.playAction(aksiKey, { warn, immediate: options.immediate === true });
        } else {
            this.pendingComponent = { key, warn, aksi: aksiKey, immediate: options.immediate === true };
            if (!options.immediate) {
                this.ensureScene();
            }
        }
    }

    ensureScene() {
        if (this.scene || this.sceneFailed) {
            return;
        }
        if (!webglTersedia()) {
            this.sceneFailed = true;
            this.root.classList.add('is-fallback');
            return;
        }
        if (sceneCount >= MAX_SCENES) {
            this.sceneFailed = true;
            this.root.classList.add('is-fallback');
            this.root.classList.add('is-deferred');
            return;
        }
        try {
            this.buildScene();
            sceneCount += 1;
            this.root.classList.add('is-ready');
            if (this.pendingComponent) {
                const pending = this.pendingComponent;
                this.pendingComponent = null;
                this.applyComponent(pending.key, pending.warn, true);
                this.playAction(pending.aksi || 'auto', { warn: pending.warn, immediate: true });
            }
        } catch (error) {
            this.sceneFailed = true;
            this.root.classList.add('is-fallback');
            if (window.console && console.warn) {
                console.warn('Viewer 3D tidak dapat dimulai:', error);
            }
        }
    }

    buildScene() {
        const rect = this.stage.getBoundingClientRect();
        const width = Math.max(240, Math.round(rect.width || 320));
        const height = Math.max(200, Math.round(rect.height || 240));
        const mobile = window.matchMedia('(max-width: 860px)').matches;
        const cores = navigator.hardwareConcurrency || 8;
        this.quality = mobile || cores <= 4 ? 'medium' : 'high';

        this.scene = new THREE.Scene();
        this.camera = new THREE.PerspectiveCamera(38, width / height, 0.1, 100);
        this.renderer = new THREE.WebGLRenderer({
            antialias: this.quality === 'high',
            alpha: true,
            powerPreference: 'high-performance',
        });
        this.renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, this.quality === 'high' ? 1.75 : 1.5));
        this.renderer.setSize(width, height, false);
        this.renderer.toneMapping = THREE.ACESFilmicToneMapping;
        this.renderer.toneMappingExposure = 1.08;
        this.renderer.shadowMap.enabled = this.quality === 'high';
        this.renderer.shadowMap.type = THREE.PCFSoftShadowMap;
        textureAnisotropy = Math.min(8, this.renderer.capabilities.getMaxAnisotropy());

        const canvas = this.renderer.domElement;
        canvas.style.width = '100%';
        canvas.style.height = '100%';
        canvas.style.display = 'block';
        canvas.setAttribute('aria-hidden', 'true');
        this.mount.appendChild(canvas);

        this.environmentTarget = this.createEnvironmentTexture();
        this.scene.environment = this.environmentTarget.texture;
        this.scene.environmentIntensity = 0.85;

        this.controls = new OrbitControls(this.camera, canvas);
        this.controls.enableDamping = true;
        this.controls.dampingFactor = 0.08;
        this.controls.enablePan = false;
        this.controls.minDistance = 3.2;
        this.controls.maxDistance = 12;
        this.controls.minPolarAngle = 0.32;
        this.controls.maxPolarAngle = Math.PI * 0.49;
        this.controls.autoRotateSpeed = 0.85;
        this.controls.target.set(0, 0.9, 0);
        this.controls.addEventListener('start', () => {
            this.goal = null;
        });

        this.addLights();
        this.buildFloor();
        this.buildLaptop();
        this.buildInternals();
        this.buildHologram();
        this.computeAnchors();

        const preset = PRESETS.umum;
        this.camera.position.set(...preset.pos);
        this.controls.target.set(...preset.target);
        this.controls.update();

        this.resizeObserver = new ResizeObserver(() => this.resize());
        this.resizeObserver.observe(this.stage);

        this.bindPointer(canvas);
    }

    createEnvironmentTexture() {
        const canvas = createCanvas(1024, 512);
        const ctx = canvas.getContext('2d');
        const gradient = ctx.createLinearGradient(0, 0, 0, 512);
        gradient.addColorStop(0, '#f8fbff');
        gradient.addColorStop(0.42, '#dbeafe');
        gradient.addColorStop(0.54, '#94a3b8');
        gradient.addColorStop(1, '#0f172a');
        ctx.fillStyle = gradient;
        ctx.fillRect(0, 0, 1024, 512);

        const blobs = [
            [190, 110, 170, 'rgba(255, 255, 255, 0.95)'],
            [740, 90, 150, 'rgba(103, 232, 249, 0.7)'],
            [910, 300, 210, 'rgba(56, 189, 248, 0.35)'],
            [110, 340, 190, 'rgba(255, 255, 255, 0.28)'],
        ];
        for (const [x, y, radius, color] of blobs) {
            const glow = ctx.createRadialGradient(x, y, 4, x, y, radius);
            glow.addColorStop(0, color);
            glow.addColorStop(1, 'rgba(255, 255, 255, 0)');
            ctx.fillStyle = glow;
            ctx.fillRect(x - radius, y - radius, radius * 2, radius * 2);
        }

        const texture = new THREE.CanvasTexture(canvas);
        texture.mapping = THREE.EquirectangularReflectionMapping;
        texture.colorSpace = THREE.SRGBColorSpace;
        const pmrem = new THREE.PMREMGenerator(this.renderer);
        const target = pmrem.fromEquirectangular(texture);
        texture.dispose();
        pmrem.dispose();
        return target;
    }

    addLights() {
        this.scene.add(new THREE.HemisphereLight(0xffffff, 0x334155, 1.05));

        const key = new THREE.DirectionalLight(0xffffff, 2.25);
        key.position.set(5, 9, 6);
        if (this.quality === 'high') {
            key.castShadow = true;
            key.shadow.mapSize.set(1024, 1024);
            key.shadow.camera.left = -6;
            key.shadow.camera.right = 6;
            key.shadow.camera.top = 6;
            key.shadow.camera.bottom = -6;
            key.shadow.camera.near = 1;
            key.shadow.camera.far = 26;
            key.shadow.bias = -0.0004;
        }
        this.scene.add(key);
        this.keyLight = key;

        const rim = new THREE.DirectionalLight(0x67e8f9, 1.05);
        rim.position.set(-6, 4, -5);
        this.scene.add(rim);

        const fill = new THREE.DirectionalLight(0xdbeafe, 0.62);
        fill.position.set(-3, 3, 6);
        this.scene.add(fill);

        this.bottomLight = new THREE.DirectionalLight(0x67e8f9, 0);
        this.bottomLight.position.set(2, -5, 3);
        this.bottomLight.target.position.set(0, 0.8, 0);
        this.scene.add(this.bottomLight);
        this.scene.add(this.bottomLight.target);
    }
    buildFloor() {
        this.floorGroup = new THREE.Group();
        this.scene.add(this.floorGroup);

        const floorMat = new THREE.MeshBasicMaterial({
            map: floorTexture(),
            transparent: true,
            opacity: 0.95,
            depthWrite: false,
            toneMapped: false,
        });
        floorMat.userData.baseOpacity = 0.95;
        const floor = new THREE.Mesh(new THREE.PlaneGeometry(9.5, 9.5), floorMat);
        floor.rotation.x = -Math.PI / 2;
        floor.position.y = 0;
        this.floorGroup.add(floor);
        this.floorMats.push(floorMat);

        const ringMat = new THREE.MeshBasicMaterial({
            color: ACCENT,
            transparent: true,
            opacity: 0.22,
            side: THREE.DoubleSide,
            depthWrite: false,
            toneMapped: false,
        });
        ringMat.userData.baseOpacity = 0.22;
        const ring = new THREE.Mesh(new THREE.RingGeometry(2.82, 2.88, 96), ringMat);
        ring.rotation.x = -Math.PI / 2;
        ring.position.y = 0.004;
        this.floorGroup.add(ring);
        this.floorMats.push(ringMat);

        const ring2Mat = new THREE.MeshBasicMaterial({
            color: ACCENT,
            transparent: true,
            opacity: 0.09,
            side: THREE.DoubleSide,
            depthWrite: false,
            toneMapped: false,
        });
        ring2Mat.userData.baseOpacity = 0.09;
        const ring2 = new THREE.Mesh(new THREE.RingGeometry(1.55, 1.58, 96), ring2Mat);
        ring2.rotation.x = -Math.PI / 2;
        ring2.position.y = 0.005;
        this.floorGroup.add(ring2);
        this.floorMats.push(ring2Mat);

        this.shadowMaterial = new THREE.MeshBasicMaterial({
            map: shadowTexture(),
            transparent: true,
            opacity: 0.55,
            depthWrite: false,
            toneMapped: false,
        });
        this.shadowMaterial.userData.baseOpacity = 0.55;
        const shadow = new THREE.Mesh(new THREE.PlaneGeometry(5.2, 4.4), this.shadowMaterial);
        shadow.rotation.x = -Math.PI / 2;
        shadow.position.y = 0.008;
        this.floorGroup.add(shadow);
    }

    part(key) {
        if (!this.parts.has(key)) {
            const group = new THREE.Group();
            group.userData.home = new THREE.Vector3();
            group.userData.explode = new THREE.Vector3();
            if (key === 'baterai') {
                group.userData.explode.set(0, -0.45, 0.25);
            } else if (key === 'ram') {
                group.userData.explode.set(0.22, -0.4, 0.1);
            } else if (key === 'penyimpanan') {
                group.userData.explode.set(-0.22, -0.4, 0.15);
            } else if (key === 'kipas') {
                group.userData.explode.set(0.18, -0.42, -0.1);
            } else if (key === 'motherboard') {
                group.userData.explode.set(0, -0.22, 0);
            }
            this.laptop.add(group);
            this.parts.set(key, group);
        }
        return this.parts.get(key);
    }

    addMesh(parent, geometry, material, position = [0, 0, 0], komponen = null, options = {}) {
        const mesh = new THREE.Mesh(geometry, material);
        mesh.position.set(...position);
        parent.add(mesh);
        if (material.emissive && material.userData.baseEmissive === undefined) {
            material.userData.baseEmissive = material.emissive.getHex();
            material.userData.baseEmissiveIntensity = material.emissiveIntensity ?? 0;
        }
        mesh.castShadow = options.castShadow ?? (this.quality === 'high' && !material.transparent);
        mesh.receiveShadow = options.receiveShadow ?? true;
        if (komponen) {
            mesh.userData.komponen = komponen;
            if (!this.partPickables.has(komponen)) {
                this.partPickables.set(komponen, []);
            }
            this.partPickables.get(komponen).push(mesh);
        }
        return mesh;
    }

    box(parent, w, h, d, color, options = {}, position = [0, 0, 0], komponen = null) {
        const material = options.material || new THREE.MeshStandardMaterial({
            color,
            roughness: options.roughness ?? 0.52,
            metalness: options.metalness ?? 0.22,
            transparent: options.transparent ?? false,
            opacity: options.opacity ?? 1,
            emissive: options.emissive ?? 0x000000,
            emissiveIntensity: options.emissiveIntensity ?? 0,
        });
        const mesh = this.addMesh(parent, new THREE.BoxGeometry(w, h, d), material, position, komponen, options);
        if (options.rotation) {
            mesh.rotation.set(...options.rotation);
        }
        return mesh;
    }

    addInstanced(parent, geometry, material, count, komponen = null) {
        const instanced = new THREE.InstancedMesh(geometry, material, count);
        instanced.instanceMatrix.needsUpdate = true;
        instanced.castShadow = this.quality === 'high';
        instanced.receiveShadow = true;
        parent.add(instanced);
        if (komponen) {
            instanced.userData.komponen = komponen;
            if (!this.partPickables.has(komponen)) {
                this.partPickables.set(komponen, []);
            }
            this.partPickables.get(komponen).push(instanced);
        }
        return instanced;
    }

    roundedPlateGeometry(width, depth, thickness, radius) {
        const shape = new THREE.Shape();
        const x = -width / 2;
        const y = -depth / 2;
        const r = Math.min(radius, width / 2, depth / 2);
        shape.moveTo(x + r, y);
        shape.lineTo(x + width - r, y);
        shape.quadraticCurveTo(x + width, y, x + width, y + r);
        shape.lineTo(x + width, y + depth - r);
        shape.quadraticCurveTo(x + width, y + depth, x + width - r, y + depth);
        shape.lineTo(x + r, y + depth);
        shape.quadraticCurveTo(x, y + depth, x, y + depth - r);
        shape.lineTo(x, y + r);
        shape.quadraticCurveTo(x, y, x + r, y);

        const geometry = new THREE.ExtrudeGeometry(shape, {
            depth: thickness,
            bevelEnabled: true,
            bevelSegments: 2,
            steps: 1,
            bevelSize: Math.min(0.018, thickness * 0.32),
            bevelThickness: Math.min(0.018, thickness * 0.32),
            curveSegments: 8,
        });
        geometry.rotateX(-Math.PI / 2);
        geometry.computeBoundingBox();
        const box = geometry.boundingBox;
        geometry.translate(0, -(box.min.y + box.max.y) / 2, 0);
        geometry.computeVertexNormals();
        return geometry;
    }

    roundedPlate(parent, width, depth, thickness, radius, material, position, komponen = null) {
        const geometry = this.roundedPlateGeometry(width, depth, thickness, radius);
        const mesh = this.addMesh(parent, geometry, material, position, komponen);
        return mesh;
    }

    buildLaptop() {
        this.laptop = new THREE.Group();
        this.laptop.position.set(0, 0.8, 0);
        this.laptop.rotation.y = BASE_ROT_Y;
        this.scene.add(this.laptop);

        const silver = new THREE.MeshStandardMaterial({
            color: 0xc9d3db,
            metalness: 0.72,
            roughness: 0.3,
            envMapIntensity: 1.05,
        });
        const silverDark = new THREE.MeshStandardMaterial({
            color: 0x98a6b3,
            metalness: 0.65,
            roughness: 0.38,
        });
        const dark = new THREE.MeshStandardMaterial({
            color: 0x17212b,
            metalness: 0.4,
            roughness: 0.55,
        });
        const rubber = new THREE.MeshStandardMaterial({
            color: 0x0b1016,
            roughness: 0.95,
            metalness: 0.05,
        });

        // Casing utama dengan bagian bawah terbuka.
        this.roundedPlate(this.laptop, 3.52, 2.52, 0.07, 0.12, silver, [0, 0.09, 0]);
        this.box(this.laptop, 3.52, 0.18, 0.07, 0, { material: silverDark }, [0, 0.01, 1.23]);
        this.box(this.laptop, 3.52, 0.18, 0.07, 0, { material: silverDark }, [0, 0.01, -1.23]);
        this.box(this.laptop, 0.07, 0.18, 2.46, 0, { material: silverDark }, [-1.72, 0.01, 0]);
        this.box(this.laptop, 0.07, 0.18, 2.46, 0, { material: silverDark }, [1.72, 0.01, 0]);

        const ceiling = this.addMesh(
            this.laptop,
            new THREE.PlaneGeometry(3.36, 2.36),
            new THREE.MeshStandardMaterial({
                color: 0x090f14,
                roughness: 0.82,
                metalness: 0.2,
                side: THREE.DoubleSide,
            }),
            [0, 0.048, 0],
            null,
            { castShadow: false }
        );
        ceiling.rotation.x = Math.PI / 2;

        this.box(this.laptop, 3.42, 0.04, 0.055, 0x0b1117, { roughness: 0.8 }, [0, -0.072, 1.2]);
        this.box(this.laptop, 3.42, 0.04, 0.055, 0x0b1117, { roughness: 0.8 }, [0, -0.072, -1.2]);
        this.box(this.laptop, 0.055, 0.04, 2.36, 0x0b1117, { roughness: 0.8 }, [-1.69, -0.072, 0]);
        this.box(this.laptop, 0.055, 0.04, 2.36, 0x0b1117, { roughness: 0.8 }, [1.69, -0.072, 0]);

        // Bottom cover terpisah agar bisa dilepas.
        this.coverGroup = new THREE.Group();
        this.laptop.add(this.coverGroup);

        const coverPlateMat = new THREE.MeshStandardMaterial({
            color: 0x74808d,
            metalness: 0.6,
            roughness: 0.42,
            transparent: true,
            opacity: 1,
        });
        const coverRubberMat = new THREE.MeshStandardMaterial({
            color: 0x0b1016,
            roughness: 0.95,
            metalness: 0.05,
            transparent: true,
            opacity: 1,
        });
        const coverScrewMat = new THREE.MeshStandardMaterial({
            color: 0xbfc9d1,
            metalness: 0.8,
            roughness: 0.25,
            transparent: true,
            opacity: 1,
        });
        const coverVentMat = new THREE.MeshBasicMaterial({
            map: ventTexture(),
            transparent: true,
            opacity: 1,
            depthWrite: false,
            toneMapped: false,
        });
        const coverLabelMat = new THREE.MeshBasicMaterial({
            map: labelTexture(),
            transparent: true,
            opacity: 1,
            depthWrite: false,
            toneMapped: false,
        });
        this.coverMats = [coverPlateMat, coverRubberMat, coverScrewMat, coverVentMat, coverLabelMat];
        for (const material of this.coverMats) {
            material.userData.baseOpacity = 1;
        }

        this.roundedPlate(this.coverGroup, 3.46, 2.46, 0.055, 0.1, coverPlateMat, [0, -0.105, 0]);
        const footPositions = [[-1.45, -1.02], [1.45, -1.02], [-1.45, 1.02], [1.45, 1.02]];
        for (const [x, z] of footPositions) {
            this.addMesh(
                this.coverGroup,
                new THREE.CylinderGeometry(0.12, 0.13, 0.045, 18),
                coverRubberMat,
                [x, -0.158, z],
                null
            );
        }
        const screwPositions = [[-1.58, -1.1], [1.58, -1.1], [-1.58, 1.1], [1.58, 1.1], [0, -1.1], [0, 1.1]];
        for (const [x, z] of screwPositions) {
            this.addMesh(
                this.coverGroup,
                new THREE.CylinderGeometry(0.028, 0.028, 0.012, 14),
                coverScrewMat,
                [x, -0.138, z],
                null
            );
        }
        const vent = this.addMesh(
            this.coverGroup,
            new THREE.PlaneGeometry(1.25, 0.34),
            coverVentMat,
            [0.2, -0.136, -0.75],
            null
        );
        vent.rotation.x = Math.PI / 2;
        const label = this.addMesh(
            this.coverGroup,
            new THREE.PlaneGeometry(0.86, 0.4),
            coverLabelMat,
            [-0.8, -0.136, 0.72],
            null
        );
        label.rotation.x = Math.PI / 2;

        // Keyboard, touchpad, dan power button.
        const keyboard = this.part('keyboard');
        const keyboardRecessMat = new THREE.MeshStandardMaterial({
            color: 0x0d141b,
            roughness: 0.65,
            metalness: 0.35,
        });
        this.roundedPlate(keyboard, 3.0, 1.42, 0.025, 0.08, keyboardRecessMat, [0, 0.125, 0.18], 'keyboard');

        const keyMaterial = new THREE.MeshStandardMaterial({
            color: 0x2b3642,
            metalness: 0.28,
            roughness: 0.52,
        });
        const keyPositions = [];
        for (let row = 0; row < 5; row++) {
            const cols = row === 0 ? 14 : 13;
            const offset = row === 0 ? 0 : 0.095;
            for (let col = 0; col < cols; col++) {
                keyPositions.push([
                    -1.26 + offset + col * 0.188,
                    0.148,
                    -0.38 + row * 0.17,
                ]);
            }
        }
        const keycaps = this.addInstanced(keyboard, new THREE.BoxGeometry(0.17, 0.034, 0.145), keyMaterial, keyPositions.length, 'keyboard');
        const dummy = new THREE.Object3D();
        keyPositions.forEach((position, index) => {
            dummy.position.set(...position);
            dummy.updateMatrix();
            keycaps.setMatrixAt(index, dummy.matrix);
        });
        keycaps.instanceMatrix.needsUpdate = true;

        this.box(keyboard, 0.92, 0.034, 0.145, 0x2b3642, { material: keyMaterial }, [0, 0.148, 0.62], 'keyboard');

        const power = this.addMesh(
            keyboard,
            new THREE.CylinderGeometry(0.055, 0.055, 0.02, 24),
            new THREE.MeshStandardMaterial({
                color: 0x1e293b,
                metalness: 0.5,
                roughness: 0.4,
                emissive: 0x0e7490,
                emissiveIntensity: 0.35,
            }),
            [1.54, 0.148, -0.86],
            'keyboard'
        );
        power.rotation.x = Math.PI / 2;

        const trackpadMat = new THREE.MeshStandardMaterial({
            color: 0x4a5663,
            metalness: 0.32,
            roughness: 0.3,
        });
        this.roundedPlate(keyboard, 1.0, 0.52, 0.012, 0.08, trackpadMat, [0, 0.128, 0.97], 'keyboard');
        this.roundedPlate(keyboard, 1.06, 0.58, 0.008, 0.09, keyboardRecessMat, [0, 0.122, 0.97], 'keyboard');

        // Lid dan layar.
        const layar = this.part('layar');
        const lidSilver = silver.clone();
        this.lid = new THREE.Group();
        this.lid.position.set(0, 0.12, -1.23);
        this.lid.rotation.x = LID_OPEN;
        layar.add(this.lid);

        this.roundedPlate(this.lid, 3.52, 2.45, 0.06, 0.12, lidSilver, [0, 0, 1.22], 'layar');
        const logo = this.addMesh(
            this.lid,
            new THREE.PlaneGeometry(0.8, 0.2),
            new THREE.MeshBasicMaterial({
                map: logoTexture(),
                transparent: true,
                opacity: 0.85,
                depthWrite: false,
                toneMapped: false,
            }),
            [0, 0.032, 1.28],
            'layar',
            { castShadow: false }
        );
        logo.rotation.x = -Math.PI / 2;

        const bezelMat = new THREE.MeshStandardMaterial({
            color: 0x080d12,
            roughness: 0.55,
            metalness: 0.35,
        });
        this.roundedPlate(this.lid, 3.36, 2.3, 0.02, 0.08, bezelMat, [0, -0.045, 1.22], 'layar');

        this.screenMaterial = new THREE.MeshStandardMaterial({
            map: screenTextureFor('umum', 'hardware'),
            emissiveMap: screenTextureFor('umum', 'hardware'),
            emissive: 0xffffff,
            emissiveIntensity: 0.48,
            roughness: 0.28,
            metalness: 0.05,
        });
        this.screenMaterial.userData.noHighlight = true;
        this.screenMesh = this.addMesh(
            this.lid,
            new THREE.PlaneGeometry(3.16, 2.06),
            this.screenMaterial,
            [0, -0.062, 1.22],
            'layar',
            { castShadow: false }
        );
        this.screenMesh.rotation.x = Math.PI / 2;

        const webcam = this.addMesh(
            this.lid,
            new THREE.SphereGeometry(0.018, 12, 10),
            new THREE.MeshStandardMaterial({ color: 0x05080b, roughness: 0.3, metalness: 0.5 }),
            [0, -0.064, 2.33],
            'layar',
            { castShadow: false }
        );
        webcam.scale.z = 0.4;

        for (const x of [-0.9, 0.9]) {
            const hingeMat = silverDark.clone();
            const hinge = this.addMesh(
                layar,
                new THREE.CylinderGeometry(0.045, 0.045, 0.72, 18),
                hingeMat,
                [x, 0.115, -1.23],
                'layar'
            );
            hinge.rotation.z = Math.PI / 2;
        }

        // Port samping.
        const port = this.part('port');
        const addPort = (x, z, height, depth, side) => {
            this.box(port, 0.05, height + 0.035, depth + 0.035, 0x8d9aa6, { metalness: 0.7, roughness: 0.32 }, [x, 0.03, z], 'port');
            this.box(port, 0.035, height, depth, 0x070b0f, { metalness: 0.45, roughness: 0.6 }, [x + side * 0.012, 0.03, z], 'port');
            this.box(port, 0.02, height * 0.35, depth * 0.6, 0x1f2937, { metalness: 0.5 }, [x + side * 0.024, 0.03, z], 'port');
        };
        addPort(1.75, 0.55, 0.07, 0.16, 1);
        addPort(1.75, 0.18, 0.09, 0.2, 1);
        addPort(1.75, -0.5, 0.09, 0.24, 1);
        addPort(-1.75, 0.55, 0.09, 0.2, -1);
        addPort(-1.75, 0.9, 0.06, 0.08, -1);
        addPort(-1.75, -0.35, 0.06, 0.18, -1);

        // Port daya, adaptor, dan kabel.
        const daya = this.part('daya');
        this.box(daya, 0.05, 0.12, 0.18, 0x8d9aa6, { metalness: 0.7, roughness: 0.32 }, [-1.75, 0.03, -0.65], 'daya');
        this.box(daya, 0.035, 0.09, 0.14, 0x070b0f, { metalness: 0.45, roughness: 0.6 }, [-1.762, 0.03, -0.65], 'daya');

        this.adapterGroup = new THREE.Group();
        daya.add(this.adapterGroup);
        const adapterMat = new THREE.MeshStandardMaterial({
            color: 0x1e293b,
            metalness: 0.35,
            roughness: 0.52,
        });
        this.box(this.adapterGroup, 0.75, 0.24, 0.45, 0, { material: adapterMat }, [-2.65, -0.69, 0.95], 'daya');
        this.box(this.adapterGroup, 0.6, 0.035, 0.34, 0x94a3b8, { metalness: 0.6, roughness: 0.35 }, [-2.65, -0.56, 0.95], 'daya');
        const led = this.addMesh(
            this.adapterGroup,
            new THREE.SphereGeometry(0.022, 12, 10),
            new THREE.MeshStandardMaterial({
                color: 0x34d399,
                emissive: 0x34d399,
                emissiveIntensity: 1.4,
                roughness: 0.3,
            }),
            [-2.65, -0.555, 1.16],
            'daya',
            { castShadow: false }
        );
        led.scale.z = 0.5;

        const cableCurve = new THREE.CatmullRomCurve3([
            new THREE.Vector3(-2.65, -0.62, 0.73),
            new THREE.Vector3(-2.2, -0.75, 0.2),
            new THREE.Vector3(-2.0, -0.75, -0.35),
            new THREE.Vector3(-1.86, -0.7, -0.65),
        ]);
        this.addMesh(
            this.adapterGroup,
            new THREE.TubeGeometry(cableCurve, 32, 0.022, 8, false),
            new THREE.MeshStandardMaterial({ color: 0x0f172a, roughness: 0.82, metalness: 0.1 }),
            [0, 0, 0],
            'daya'
        );

        this.laptop.rotation.y = BASE_ROT_Y;
    }
    buildInternals() {
        this.buildMotherboard();
        this.buildRam();
        this.buildStorage();
        this.buildBattery();
        this.buildCooling();

        const speakerMat = new THREE.MeshStandardMaterial({
            color: 0x111827,
            roughness: 0.8,
            metalness: 0.2,
        });
        for (const x of [-1.25, 1.25]) {
            this.box(this.laptop, 0.48, 0.045, 0.22, 0, { material: speakerMat }, [x, -0.035, 0.99]);
        }
    }

    buildMotherboard() {
        const mb = this.part('motherboard');
        const pcbMat = new THREE.MeshStandardMaterial({
            map: pcbTexture(),
            roughness: 0.72,
            metalness: 0.16,
        });
        this.box(mb, 2.55, 0.025, 1.15, 0, { material: pcbMat }, [0.05, -0.01, -0.35], 'motherboard');

        const cpuMat = new THREE.MeshStandardMaterial({
            color: 0x9aa8b4,
            metalness: 0.8,
            roughness: 0.25,
        });
        const dieMat = new THREE.MeshStandardMaterial({
            color: 0x111827,
            metalness: 0.4,
            roughness: 0.45,
        });
        this.box(mb, 0.3, 0.035, 0.3, 0, { material: cpuMat }, [0.12, -0.035, -0.52], 'motherboard');
        this.box(mb, 0.18, 0.01, 0.18, 0, { material: dieMat }, [0.12, -0.057, -0.52], 'motherboard');
        this.box(mb, 0.38, 0.035, 0.38, 0, { material: cpuMat }, [0.72, -0.035, -0.52], 'motherboard');
        this.box(mb, 0.22, 0.01, 0.22, 0, { material: dieMat }, [0.72, -0.057, -0.52], 'motherboard');
        this.box(mb, 0.2, 0.025, 0.2, 0, { material: dieMat }, [-0.32, -0.03, -0.7], 'motherboard');

        const capMat = new THREE.MeshStandardMaterial({
            color: 0x1f2937,
            metalness: 0.55,
            roughness: 0.4,
        });
        const capPositions = [
            [-0.04, -0.62], [0.32, -0.62], [-0.04, -0.4], [0.32, -0.4],
            [0.56, -0.62], [0.92, -0.62], [0.56, -0.4], [0.92, -0.4],
            [-0.52, -0.18], [-0.52, -0.36], [-0.52, -0.54], [-0.52, -0.72],
        ];
        const caps = this.addInstanced(
            mb,
            new THREE.CylinderGeometry(0.026, 0.026, 0.032, 10),
            capMat,
            capPositions.length,
            'motherboard'
        );
        const dummy = new THREE.Object3D();
        capPositions.forEach(([x, z], index) => {
            dummy.position.set(x, -0.033, z);
            dummy.updateMatrix();
            caps.setMatrixAt(index, dummy.matrix);
        });
        caps.instanceMatrix.needsUpdate = true;

        // Kartu Wi-Fi dan antena.
        const wifiMat = new THREE.MeshStandardMaterial({
            color: 0x1f5a3e,
            roughness: 0.7,
            metalness: 0.15,
        });
        this.box(mb, 0.42, 0.02, 0.28, 0, { material: wifiMat }, [-1.25, -0.035, -0.85], 'motherboard');
        this.box(mb, 0.24, 0.012, 0.16, 0x9aa8b4, { metalness: 0.75, roughness: 0.28 }, [-1.25, -0.05, -0.85], 'motherboard');
        for (const endX of [-1.05, -1.42]) {
            const curve = new THREE.CatmullRomCurve3([
                new THREE.Vector3(-1.16, -0.04, -0.95),
                new THREE.Vector3(-1.0, -0.04, -1.1),
                new THREE.Vector3(endX, -0.04, -1.22),
            ]);
            this.addMesh(
                mb,
                new THREE.TubeGeometry(curve, 16, 0.009, 6, false),
                new THREE.MeshStandardMaterial({ color: 0x0f172a, roughness: 0.8 }),
                [0, 0, 0],
                'motherboard'
            );
        }

        const coin = this.addMesh(
            mb,
            new THREE.CylinderGeometry(0.09, 0.09, 0.018, 24),
            new THREE.MeshStandardMaterial({ color: 0xbfc9d1, metalness: 0.85, roughness: 0.22 }),
            [-1.08, -0.052, -0.52],
            'motherboard'
        );
        coin.rotation.x = Math.PI / 2;

        for (const [x, z] of [[-1.2, -0.85], [1.22, -0.85], [-1.2, 0.12], [1.22, 0.12]]) {
            this.addMesh(
                mb,
                new THREE.CylinderGeometry(0.035, 0.035, 0.02, 14),
                new THREE.MeshStandardMaterial({ color: 0xbfc9d1, metalness: 0.8, roughness: 0.25 }),
                [x, -0.03, z],
                'motherboard'
            );
        }
    }

    buildRam() {
        const ram = this.part('ram');
        const slotMat = new THREE.MeshStandardMaterial({
            color: 0x0b1117,
            metalness: 0.35,
            roughness: 0.6,
        });
        const stickMat = new THREE.MeshStandardMaterial({
            color: 0x1f5a3e,
            roughness: 0.7,
            metalness: 0.16,
        });
        const chipMat = new THREE.MeshStandardMaterial({
            color: 0x070b0f,
            roughness: 0.5,
            metalness: 0.4,
        });
        const goldMat = new THREE.MeshStandardMaterial({
            color: 0xc7a24b,
            metalness: 0.9,
            roughness: 0.25,
        });

        for (const z of [-0.32, -0.12]) {
            this.box(ram, 1.45, 0.016, 0.18, 0, { material: slotMat }, [0.55, -0.02, z], 'ram');
            this.box(ram, 1.3, 0.028, 0.13, 0, { material: stickMat }, [0.55, -0.045, z], 'ram');
            this.box(ram, 0.06, 0.02, 0.11, 0, { material: goldMat }, [-0.08, -0.045, z], 'ram');
            for (let i = 0; i < 6; i++) {
                this.box(ram, 0.12, 0.012, 0.085, 0, { material: chipMat }, [0.04 + i * 0.19, -0.063, z], 'ram');
            }
        }
    }

    buildStorage() {
        const storage = this.part('penyimpanan');
        const slotMat = new THREE.MeshStandardMaterial({
            color: 0x0b1117,
            metalness: 0.35,
            roughness: 0.6,
        });
        const pcbMat = new THREE.MeshStandardMaterial({
            color: 0x1f5a3e,
            roughness: 0.7,
            metalness: 0.16,
        });
        const chipMat = new THREE.MeshStandardMaterial({
            color: 0x070b0f,
            roughness: 0.5,
            metalness: 0.4,
        });
        const goldMat = new THREE.MeshStandardMaterial({
            color: 0xc7a24b,
            metalness: 0.9,
            roughness: 0.25,
        });

        this.box(storage, 1.2, 0.016, 0.22, 0, { material: slotMat }, [-0.75, -0.02, -0.5], 'penyimpanan');
        this.box(storage, 1.1, 0.028, 0.16, 0, { material: pcbMat }, [-0.75, -0.042, -0.5], 'penyimpanan');
        this.box(storage, 0.06, 0.02, 0.14, 0, { material: goldMat }, [-1.28, -0.042, -0.5], 'penyimpanan');
        for (let i = 0; i < 4; i++) {
            this.box(storage, 0.18, 0.012, 0.11, 0, { material: chipMat }, [-0.4 + i * 0.24, -0.06, -0.5], 'penyimpanan');
        }

        const screw = this.addMesh(
            storage,
            new THREE.CylinderGeometry(0.035, 0.035, 0.018, 14),
            new THREE.MeshStandardMaterial({ color: 0xbfc9d1, metalness: 0.8, roughness: 0.25 }),
            [-1.24, -0.03, -0.63],
            'penyimpanan'
        );
        screw.rotation.x = Math.PI / 2;
    }

    buildBattery() {
        const battery = this.part('baterai');
        const packMat = new THREE.MeshStandardMaterial({
            color: 0x1d2b38,
            roughness: 0.62,
            metalness: 0.24,
        });
        const cellMat = new THREE.MeshStandardMaterial({
            color: 0x324455,
            roughness: 0.58,
            metalness: 0.2,
        });
        const bmsMat = new THREE.MeshStandardMaterial({
            color: 0x1f5a3e,
            roughness: 0.7,
            metalness: 0.16,
        });

        this.box(battery, 2.45, 0.06, 0.78, 0, { material: packMat }, [0, -0.035, 0.62], 'baterai');
        for (const x of [-0.82, 0, 0.82]) {
            this.box(battery, 0.055, 0.062, 0.74, 0, { material: cellMat }, [x, -0.035, 0.62], 'baterai');
        }
        this.box(battery, 0.2, 0.022, 0.3, 0, { material: bmsMat }, [-1.25, -0.032, 0.62], 'baterai');

        const batteryCanvas = createCanvas(512, 256);
        const bctx = batteryCanvas.getContext('2d');
        bctx.clearRect(0, 0, 512, 256);
        roundRect(bctx, 6, 6, 500, 244, 14);
        bctx.fillStyle = 'rgba(12, 26, 38, 0.92)';
        bctx.fill();
        bctx.strokeStyle = 'rgba(103, 232, 249, 0.32)';
        bctx.lineWidth = 2;
        bctx.stroke();
        bctx.fillStyle = '#e0f2fe';
        bctx.font = '800 34px "Segoe UI", Arial, sans-serif';
        bctx.fillText('Li-ion 56Wh', 26, 62);
        bctx.fillStyle = 'rgba(224, 242, 246, 0.55)';
        bctx.font = '600 18px "Segoe UI", Arial, sans-serif';
        bctx.fillText('15.4V  •  3630mAh  •  4 cells', 26, 96);
        bctx.fillStyle = 'rgba(103, 232, 249, 0.6)';
        bctx.font = '600 14px "Segoe UI", Arial, sans-serif';
        bctx.fillText('FIXIT BATTERY PACK  •  REV 2', 26, 134);
        bctx.fillStyle = 'rgba(224, 242, 246, 0.2)';
        for (let i = 0; i < 34; i++) {
            const bar = i % 3 === 0 ? 18 : i % 2 === 0 ? 10 : 6;
            bctx.fillRect(26 + i * 13, 164, bar, 46);
        }
        const batteryTexture = finishTexture(batteryCanvas);
        const batteryLabel = this.addMesh(
            battery,
            new THREE.PlaneGeometry(1.3, 0.52),
            new THREE.MeshBasicMaterial({
                map: batteryTexture,
                transparent: true,
                opacity: 0.94,
                depthWrite: false,
                toneMapped: false,
            }),
            [0.2, -0.067, 0.62],
            'baterai',
            { castShadow: false }
        );
        batteryLabel.rotation.x = Math.PI / 2;

        const batteryCable = new THREE.CatmullRomCurve3([
            new THREE.Vector3(-1.16, -0.035, 0.42),
            new THREE.Vector3(-1.02, -0.05, 0.18),
            new THREE.Vector3(-0.9, -0.05, -0.1),
            new THREE.Vector3(-0.7, -0.035, -0.3),
        ]);
        this.addMesh(
            battery,
            new THREE.TubeGeometry(batteryCable, 20, 0.018, 6, false),
            new THREE.MeshStandardMaterial({ color: 0x0f172a, roughness: 0.82 }),
            [0, 0, 0],
            'baterai'
        );
    }

    buildCooling() {
        const cooling = this.part('kipas');
        const housingMat = new THREE.MeshStandardMaterial({
            color: 0x1b2530,
            metalness: 0.4,
            roughness: 0.55,
        });
        const ringMat = new THREE.MeshStandardMaterial({
            color: 0x64748b,
            metalness: 0.6,
            roughness: 0.35,
        });
        const bladeMat = new THREE.MeshStandardMaterial({
            color: 0xa9b6c2,
            metalness: 0.45,
            roughness: 0.4,
        });
        const copperMat = new THREE.MeshStandardMaterial({
            color: 0xb87333,
            metalness: 0.9,
            roughness: 0.28,
        });
        const guardMat = new THREE.MeshStandardMaterial({
            color: 0x9aa8b4,
            metalness: 0.7,
            roughness: 0.3,
        });

        this.box(cooling, 0.72, 0.08, 0.72, 0, { material: housingMat }, [1.05, -0.02, -0.78], 'kipas');

        const fanRing = this.addMesh(
            cooling,
            new THREE.TorusGeometry(0.28, 0.035, 12, 40),
            ringMat,
            [1.05, -0.066, -0.78],
            'kipas'
        );
        fanRing.rotation.x = Math.PI / 2;

        const hub = this.addMesh(
            cooling,
            new THREE.CylinderGeometry(0.09, 0.09, 0.04, 20),
            ringMat,
            [1.05, -0.07, -0.78],
            'kipas'
        );
        hub.rotation.x = Math.PI / 2;

        for (let i = 0; i < 9; i++) {
            const angle = (i / 9) * Math.PI * 2;
            const blade = this.box(
                cooling,
                0.2,
                0.01,
                0.07,
                0,
                { material: bladeMat },
                [1.05 + Math.cos(angle) * 0.15, -0.072, -0.78 + Math.sin(angle) * 0.15],
                'kipas'
            );
            blade.rotation.y = -angle;
        }

        for (const radius of [0.12, 0.19, 0.26]) {
            const guard = this.addMesh(
                cooling,
                new THREE.TorusGeometry(radius, 0.006, 8, 48),
                guardMat,
                [1.05, -0.09, -0.78],
                'kipas'
            );
            guard.rotation.x = Math.PI / 2;
        }
        for (let i = 0; i < 4; i++) {
            const angle = (i / 4) * Math.PI * 2;
            const spoke = this.box(
                cooling,
                0.52,
                0.008,
                0.014,
                0,
                { material: guardMat },
                [1.05, -0.09, -0.78],
                'kipas'
            );
            spoke.rotation.y = angle;
        }

        const pipeCurves = [
            [
                new THREE.Vector3(0.12, -0.06, -0.52),
                new THREE.Vector3(0.34, -0.06, -0.62),
                new THREE.Vector3(0.7, -0.06, -0.72),
                new THREE.Vector3(1.0, -0.06, -0.78),
            ],
            [
                new THREE.Vector3(0.25, -0.06, -0.42),
                new THREE.Vector3(0.5, -0.06, -0.54),
                new THREE.Vector3(0.8, -0.06, -0.7),
                new THREE.Vector3(1.0, -0.06, -0.78),
            ],
        ];
        for (const points of pipeCurves) {
            const curve = new THREE.CatmullRomCurve3(points);
            this.addMesh(
                cooling,
                new THREE.TubeGeometry(curve, 28, 0.027, 8, false),
                copperMat,
                [0, 0, 0],
                'kipas'
            );
        }

        for (let i = 0; i < 8; i++) {
            this.box(cooling, 0.022, 0.085, 0.13, 0, { material: copperMat }, [0.52 + i * 0.038, -0.025, -0.82], 'kipas');
        }
    }

    computeAnchors() {
        this.scene.updateMatrixWorld(true);

        const keyboard = this.parts.get('keyboard');
        if (keyboard) {
            keyboard.userData.anchorOverride = new THREE.Vector3(0, 0.16, 0.2);
        }
        const port = this.parts.get('port');
        if (port) {
            port.userData.anchorOverride = new THREE.Vector3(1.72, 0.04, 0.25);
        }
        const daya = this.parts.get('daya');
        if (daya) {
            daya.userData.anchorOverride = new THREE.Vector3(-1.72, 0.04, -0.65);
        }
        const layar = this.parts.get('layar');
        if (layar) {
            layar.userData.anchorOverride = new THREE.Vector3(0, 1.3, -1.4);
        }

        for (const [, group] of this.parts) {
            if (group.userData.anchor) {
                continue;
            }
            const box = new THREE.Box3().setFromObject(group);
            if (box.isEmpty()) {
                continue;
            }
            const centerWorld = box.getCenter(new THREE.Vector3());
            const centerLocal = group.worldToLocal(centerWorld.clone());
            if (group.userData.anchorOverride) {
                centerLocal.copy(group.userData.anchorOverride);
            }
            const anchor = new THREE.Object3D();
            anchor.position.copy(centerLocal);
            group.add(anchor);
            group.userData.anchor = anchor;
        }

        this.internalPickables = [];
        for (const key of INTERNAL) {
            this.internalPickables.push(...(this.partPickables.get(key) || []));
        }
        this.exteriorPickables = [];
        for (const key of EXTERIOR) {
            this.exteriorPickables.push(...(this.partPickables.get(key) || []));
        }
    }

    buildHologram() {
        this.hologramGroup = new THREE.Group();
        this.hologramGroup.rotation.y = -BASE_ROT_Y;
        this.hologramGroup.visible = false;
        this.laptop.add(this.hologramGroup);
        this.softwareCards = new Map();

        const keys = this.softwareKeys;
        if (keys.length === 0) {
            return;
        }

        const total = keys.length;
        const glowTexture = cardGlowTexture();

        keys.forEach((key, index) => {
            const angle = total === 1 ? 0 : (-0.42 + (index / (total - 1)) * 0.84) * Math.PI;
            const radius = 2.25;
            const x = Math.sin(angle) * radius;
            const z = 0.35 + Math.cos(angle) * 0.95;
            const y = 0.72 + Math.cos(angle) * 0.12;

            const group = new THREE.Group();
            group.position.set(x, y, z);
            group.rotation.y = -angle * 0.65;
            group.userData.basePosition = new THREE.Vector3(x, y, z);
            group.userData.baseRotationY = group.rotation.y;
            group.userData.baseScale = 0.92;
            this.hologramGroup.add(group);

            const glowMaterial = new THREE.MeshBasicMaterial({
                map: glowTexture,
                color: ACCENT,
                transparent: true,
                opacity: 0,
                depthWrite: false,
                blending: THREE.AdditiveBlending,
                toneMapped: false,
            });
            const glow = new THREE.Mesh(new THREE.PlaneGeometry(1.15, 0.72), glowMaterial);
            glow.position.z = -0.012;
            glow.renderOrder = 2;
            group.add(glow);

            const cardMaterial = new THREE.MeshBasicMaterial({
                map: cardTextureFor(key),
                transparent: true,
                opacity: 0,
                side: THREE.DoubleSide,
                depthWrite: false,
                toneMapped: false,
            });
            const card = new THREE.Mesh(new THREE.PlaneGeometry(0.9, 0.5), cardMaterial);
            card.renderOrder = 3;
            card.userData.komponen = key;
            group.add(card);
            this.cardPickables.push(card);

            const anchor = new THREE.Object3D();
            anchor.position.set(0, 0.33, 0);
            group.add(anchor);

            const beamHeight = Math.max(0.12, y - 0.25 - 0.18);
            const beamMaterial = new THREE.MeshBasicMaterial({
                color: ACCENT,
                transparent: true,
                opacity: 0,
                depthWrite: false,
                blending: THREE.AdditiveBlending,
                toneMapped: false,
            });
            const beam = new THREE.Mesh(
                new THREE.CylinderGeometry(0.006, 0.014, beamHeight, 6),
                beamMaterial
            );
            beam.position.set(x, 0.18 + beamHeight / 2, z);
            beam.renderOrder = 1;
            this.hologramGroup.add(beam);

            this.softwareCards.set(key, {
                key,
                group,
                material: cardMaterial,
                glowMaterial,
                beamMaterial,
                anchor,
                basePosition: group.userData.basePosition,
                baseRotationY: group.userData.baseRotationY,
                baseScale: group.userData.baseScale,
            });
        });
    }
    cameraPreset(key, mode) {
        if (mode === 'internal') {
            return INTERNAL_PRESETS[key] || INTERNAL_PRESETS.default;
        }
        if (mode === 'software') {
            return PRESETS.software;
        }
        return PRESETS[key] || PRESETS.umum;
    }

    applyComponent(key, warn, immediate = false) {
        if (!this.scene) {
            return;
        }

        this.activeKey = key;
        this.warn = warn;
        const mode = this.modeForKey(key);
        this.setModeLabel(mode);
        const isInternal = mode === 'internal';

        this.targets.lid = isInternal ? LID_CLOSED : LID_OPEN;
        this.targets.coverOpacity = isInternal ? 0.38 : 1;
        this.targets.hologram = mode === 'software' ? 1 : 0;
        this.targets.floor = isInternal ? 0 : 1;
        this.targets.bottomLight = isInternal ? 1.65 : 0;
        this.targets.laptopRotY = BASE_ROT_Y;
        this.coverRemovedMode = isInternal;

        if (this.adapterGroup) {
            this.adapterGroup.visible = !isInternal;
        }

        for (const material of this.activeMats) {
            material.emissive.setHex(material.userData.baseEmissive ?? 0);
            material.emissiveIntensity = material.userData.baseEmissiveIntensity ?? 0;
        }
        this.activeMats = [];
        this.activeGroup = (mode === 'software' || key === 'umum') ? null : (this.parts.get(key) || null);

        const color = warn ? WARN : ACCENT;
        if (this.activeGroup) {
            this.activeGroup.traverse((child) => {
                if (!child.isMesh || !child.material) {
                    return;
                }
                const materials = Array.isArray(child.material) ? child.material : [child.material];
                for (const material of materials) {
                    if (!material.emissive || material.userData.noHighlight) {
                        continue;
                    }
                    material.emissive.setHex(color);
                    material.emissiveIntensity = 0.72;
                    this.activeMats.push(material);
                }
            });
        }

        this.setScreenTexture(key, mode === 'software' ? 'software' : 'hardware');
        this.activeCardKey = mode === 'software' ? key : null;

        const preset = this.cameraPreset(key, mode);
        const goalPos = new THREE.Vector3(...preset.pos);
        const goalTarget = new THREE.Vector3(...preset.target);

        if (immediate || this.reducedMotion) {
            this.snapModeState();
            this.snapCamera(preset);
        } else {
            this.goal = { pos: goalPos, target: goalTarget };
            this.goalDeadline = performance.now() + 1200;
        }
    }

    setScreenTexture(key, mode) {
        if (!this.screenMaterial) {
            return;
        }
        const texture = screenTextureFor(key, mode);
        if (this.screenMaterial.map !== texture) {
            this.screenMaterial.map = texture;
            this.screenMaterial.emissiveMap = texture;
            this.screenMaterial.needsUpdate = true;
        }
        this.screenMaterial.emissiveIntensity = mode === 'software' ? 0.52 : 0.42;
    }

    getAction(key) {
        if (!this.scene || key === 'auto') {
            return null;
        }
        if (this.actionCache.has(key)) {
            return this.actionCache.get(key);
        }
        let action = null;
        try {
            action = createAction(key, this);
        } catch (error) {
            if (window.console && console.warn) {
                console.warn('Aksi 3D tidak dapat dibuat:', key, error);
            }
            return null;
        }
        if (!action || !action.group) {
            return null;
        }
        const parent = action.parent === 'scene'
            ? this.scene
            : action.parent === 'hologram'
                ? (this.hologramGroup || this.laptop)
                : this.laptop;
        if (parent && action.group.parent !== parent) {
            parent.add(action.group);
        }
        action.group.visible = false;
        action.group.scale.setScalar(1);
        this.actionCache.set(key, action);

        if (this.actionCache.size > 8) {
            for (const [oldKey, oldAction] of this.actionCache) {
                if (oldKey === key || oldAction === this.activeAction) {
                    continue;
                }
                if (oldAction.group && oldAction.group.parent) {
                    oldAction.group.parent.remove(oldAction.group);
                }
                this.actionCache.delete(oldKey);
                break;
            }
        }
        return action;
    }

    clearAction() {
        if (this.activeAction) {
            try {
                this.activeAction.exit();
            } catch (error) {
                if (window.console && console.warn) {
                    console.warn('Aksi 3D gagal dihentikan:', error);
                }
            }
            if (this.activeAction.group) {
                this.activeAction.group.visible = false;
            }
        }
        this.activeAction = null;
        this.actionPartKey = null;
        this.actionState = 'idle';
        this.actionTime = 0;
        this.actionDuration = 0;
        this.actionStartedAt = 0;
        this.actionAppear = 1;
        this.actionPreset = null;
        this.root.dataset.aksiState = 'idle';
    }

    applyViewOverride(mode) {
        const previous = this.mode;
        this.setModeLabel(mode);
        const isInternal = mode === 'internal';
        this.targets.lid = isInternal ? LID_CLOSED : LID_OPEN;
        this.targets.coverOpacity = isInternal ? 0.38 : 1;
        this.targets.hologram = mode === 'software' ? 1 : 0;
        this.targets.floor = isInternal ? 0 : 1;
        this.targets.bottomLight = isInternal ? 1.65 : 0;
        this.targets.laptopRotY = BASE_ROT_Y;
        this.coverRemovedMode = isInternal;
        if (this.adapterGroup) {
            this.adapterGroup.visible = !isInternal;
        }
        if (mode === 'software') {
            this.activeCardKey = SOFTWARE.has(this.activeKey) ? this.activeKey : null;
        } else if (previous === 'software') {
            this.activeCardKey = null;
        }
    }

    applyActionCamera(preset, immediate) {
        if (!preset) {
            return;
        }
        if (immediate || this.reducedMotion) {
            this.snapCamera(preset);
            return;
        }
        this.goal = {
            pos: new THREE.Vector3(...preset.pos),
            target: new THREE.Vector3(...preset.target),
        };
        this.goalDeadline = performance.now() + 1200;
    }

    setActionScreenTexture(key, phaseName) {
        if (!this.screenMaterial) {
            return;
        }
        const texture = actionScreenTextureFor(key, phaseName);
        if (this.screenMaterial.map !== texture) {
            this.screenMaterial.map = texture;
            this.screenMaterial.emissiveMap = texture;
            this.screenMaterial.needsUpdate = true;
        }
        this.screenMaterial.emissiveIntensity = 0.5;
    }

    playAction(key, options = {}) {
        if (!this.scene || this.sceneFailed) {
            return;
        }
        if (!key || key === 'auto') {
            this.clearAction();
            return;
        }
        const replay = options.replay === true;
        const immediate = options.immediate === true;
        const keepCamera = options.keepCamera === true;
        if (!replay) {
            this.clearAction();
        }
        const action = this.getAction(key);
        if (!action) {
            this.clearAction();
            return;
        }

        this.activeAction = action;
        this.activeAksi = key;
        this.actionPartKey = action.partKey || null;
        this.root.dataset.aksiAktif = key;

        if (action.view) {
            this.applyViewOverride(action.view);
        }

        const preset = action.camera || (action.view ? this.cameraPreset(this.activeKey, action.view) : null);
        this.actionPreset = preset;
        if (!keepCamera && preset) {
            this.applyActionCamera(preset, immediate);
        }

        this.setActionScreenTexture(key, 'before');

        action.group.visible = true;
        action.group.scale.setScalar(replay || immediate ? 1 : 0.9);
        this.actionAppear = replay || immediate ? 1 : 0;
        this.actionTime = 0;
        this.actionDuration = action.duration || 2.0;
        this.actionStartedAt = performance.now();
        this.actionState = 'playing';
        this.root.dataset.aksiState = 'playing';

        if (replay) {
            action.reset();
        } else {
            action.enter();
        }

        if (immediate || this.reducedMotion) {
            this.finishAction();
        }
        if (this.replayButton) {
            this.replayButton.hidden = false;
            this.replayButton.disabled = false;
        }
    }

    finishAction() {
        if (!this.activeAction) {
            return;
        }
        try {
            this.activeAction.finish();
        } catch (error) {
            if (window.console && console.warn) {
                console.warn('Aksi 3D gagal diselesaikan:', error);
            }
        }
        this.actionState = 'selesai';
        this.root.dataset.aksiState = 'selesai';
        this.actionTime = this.actionDuration;
        this.actionAppear = 1;
        if (this.activeAction.group) {
            this.activeAction.group.scale.setScalar(1);
        }
        this.setActionScreenTexture(this.activeAction.key, 'after');
        if (this.replayButton) {
            this.replayButton.disabled = false;
        }
    }

    replayAction() {
        if (!this.activeAction || this.activeAksi === 'auto') {
            return;
        }
        this.playAction(this.activeAksi, {
            warn: this.warn,
            keepCamera: true,
            replay: true,
        });
    }

    snapModeState() {
        if (this.lid) {
            this.lid.rotation.x = this.targets.lid;
        }

        this.coverOpacity = this.targets.coverOpacity;
        if (this.coverGroup) {
            this.coverGroup.position.copy(this.coverRemovedMode ? this.coverRemoved : this.coverHome);
            this.coverGroup.rotation.set(
                this.coverRemovedMode ? 0.16 : 0,
                this.coverRemovedMode ? 0.14 : 0,
                this.coverRemovedMode ? -0.28 : 0
            );
        }
        for (const material of this.coverMats) {
            material.opacity = this.coverOpacity * (material.userData.baseOpacity ?? 1);
            material.depthWrite = this.coverOpacity > 0.75;
        }

        this.hologramOpacity = this.targets.hologram;
        if (this.hologramGroup) {
            this.hologramGroup.visible = this.hologramOpacity > 0.01;
        }
        this.updateCards(0, true);

        this.floorOpacity = this.targets.floor;
        if (this.floorGroup) {
            this.floorGroup.visible = this.floorOpacity > 0.01;
        }
        for (const material of this.floorMats) {
            material.opacity = this.floorOpacity * (material.userData.baseOpacity ?? 1);
        }
        if (this.shadowMaterial) {
            this.shadowMaterial.opacity = this.floorOpacity * (this.shadowMaterial.userData.baseOpacity ?? 0.55);
        }
        if (this.bottomLight) {
            this.bottomLight.intensity = this.targets.bottomLight;
        }
        if (this.laptop) {
            this.laptop.rotation.y = this.targets.laptopRotY;
        }

        for (const [partKey, group] of this.parts) {
            if (!INTERNAL.has(partKey)) {
                continue;
            }
            const active = this.mode === 'internal' && partKey === this.activeKey;
            group.position.copy(active ? group.userData.explode : group.userData.home);
        }

        this.updatePolarLimit();
        if (this.controls) {
            this.controls.update();
        }
    }

    snapCamera(preset) {
        if (!this.camera || !this.controls) {
            return;
        }
        this.camera.position.set(...preset.pos);
        this.controls.target.set(...preset.target);
        this.goal = null;
        this.controls.autoRotate = false;
        this.updatePolarLimit();
        this.controls.update();
        this.updateCallout();
    }

    updatePolarLimit() {
        if (!this.controls || !this.camera) {
            return;
        }
        const below = this.mode === 'internal' || this.camera.position.y < this.controls.target.y + 0.08;
        this.controls.maxPolarAngle = below ? Math.PI - 0.12 : Math.PI * 0.49;
    }

    updateCards(dt, immediate = false) {
        if (!this.softwareCards || this.softwareCards.size === 0) {
            return;
        }
        const factor = immediate ? 1 : 1 - Math.exp(-dt * 6);
        for (const card of this.softwareCards.values()) {
            const active = this.activeCardKey === card.key;
            const targetPosition = this.tmpVec.copy(card.basePosition);
            if (active) {
                targetPosition.y += 0.08;
                targetPosition.z += 0.22;
            }
            const targetScale = active ? 1.13 : (this.mode === 'software' ? 0.92 : 0.88);
            const targetRotation = card.baseRotationY + (active ? -0.08 : 0);

            card.group.position.lerp(targetPosition, factor);
            if (immediate) {
                card.group.position.copy(targetPosition);
            }
            const scale = card.group.scale.x + (targetScale - card.group.scale.x) * factor;
            card.group.scale.setScalar(immediate ? targetScale : scale);
            card.group.rotation.y = card.group.rotation.y + (targetRotation - card.group.rotation.y) * factor;
            if (immediate) {
                card.group.rotation.y = targetRotation;
            }

            const cardOpacity = this.hologramOpacity * (active ? 1 : 0.55);
            const glowOpacity = this.hologramOpacity * (active ? 0.6 : 0.24);
            const beamOpacity = this.hologramOpacity * (active ? 0.35 : 0.16);
            card.material.opacity = immediate ? cardOpacity : card.material.opacity + (cardOpacity - card.material.opacity) * factor;
            card.glowMaterial.opacity = immediate ? glowOpacity : card.glowMaterial.opacity + (glowOpacity - card.glowMaterial.opacity) * factor;
            card.beamMaterial.opacity = immediate ? beamOpacity : card.beamMaterial.opacity + (beamOpacity - card.beamMaterial.opacity) * factor;
            const color = active && this.warn ? WARN : ACCENT;
            card.glowMaterial.color.setHex(color);
            card.beamMaterial.color.setHex(color);
        }
    }

    updateCallout() {
        if (!this.calloutEl || !this.camera || !this.scene) {
            return;
        }

        let anchor = null;
        if (this.mode === 'software') {
            const card = this.softwareCards ? this.softwareCards.get(this.activeCardKey) : null;
            anchor = card ? card.anchor : null;
        } else if (this.activeKey !== 'umum') {
            const group = this.parts.get(this.activeKey);
            anchor = group ? group.userData.anchor : null;
        }

        if (!anchor) {
            this.calloutEl.hidden = true;
            return;
        }

        anchor.getWorldPosition(this.tmpVec);
        this.tmpVec2.copy(this.tmpVec).project(this.camera);
        if (this.tmpVec2.z < -1 || this.tmpVec2.z > 1) {
            this.calloutEl.hidden = true;
            return;
        }

        const width = this.stage.clientWidth;
        const height = this.stage.clientHeight;
        if (width < 1 || height < 1) {
            this.calloutEl.hidden = true;
            return;
        }

        const x = (this.tmpVec2.x * 0.5 + 0.5) * width;
        const y = (-this.tmpVec2.y * 0.5 + 0.5) * height;
        if (x < 34 || x > width - 34 || y < 54 || y > height - 8) {
            this.calloutEl.hidden = true;
            return;
        }

        this.calloutEl.style.left = x + 'px';
        this.calloutEl.style.top = y + 'px';
        this.calloutEl.hidden = false;
        const calloutThreshold = Math.max(108, this.calloutEl.offsetHeight + 26);
        this.calloutEl.classList.toggle('is-below', y < calloutThreshold);
        this.calloutEl.classList.toggle('is-teknisi', this.warn);
        if (this.calloutLabelEl) {
            this.calloutLabelEl.textContent = metaFor(this.activeKey).label;
        }
        if (this.calloutModeEl) {
            this.calloutModeEl.textContent = this.mode === 'software' ? 'Software' : 'Hardware';
        }
    }

    resetView() {
        if (!this.scene) {
            this.ensureScene();
            return;
        }
        const preset = this.activeAction && this.actionPreset
            ? this.actionPreset
            : this.cameraPreset(this.activeKey, this.mode);
        if (this.reducedMotion) {
            this.snapCamera(preset);
            return;
        }
        this.goal = {
            pos: new THREE.Vector3(...preset.pos),
            target: new THREE.Vector3(...preset.target),
        };
        this.goalDeadline = performance.now() + 1200;
    }

    toggleAutoRotate() {
        this.autoRotate = !this.autoRotate;
        if (this.autoRotate && this.reducedMotion) {
            this.autoRotate = false;
        }
        if (this.controls) {
            this.controls.autoRotate = this.autoRotate && !this.reducedMotion;
        }
        if (this.rotateButton) {
            this.rotateButton.setAttribute('aria-pressed', this.autoRotate ? 'true' : 'false');
        }
    }

    bindPointer(canvas) {
        const cast = (event) => {
            const rect = canvas.getBoundingClientRect();
            this.pointer.x = ((event.clientX - rect.left) / rect.width) * 2 - 1;
            this.pointer.y = -((event.clientY - rect.top) / rect.height) * 2 + 1;
            this.raycaster.setFromCamera(this.pointer, this.camera);
            const list = this.mode === 'software'
                ? this.cardPickables
                : (this.mode === 'internal' ? this.internalPickables : this.exteriorPickables);
            return this.raycaster.intersectObjects(list, false)[0] || null;
        };

        const canSelect = (hit) => {
            if (!hit) {
                return false;
            }
            const key = hit.object.userData.komponen;
            return this.steps.some((step) => step.dataset.komponen === key);
        };

        canvas.addEventListener('pointermove', (event) => {
            const hit = cast(event);
            canvas.style.cursor = canSelect(hit) ? 'pointer' : 'grab';
        });

        canvas.addEventListener('pointerdown', (event) => {
            this.pointerDown = { x: event.clientX, y: event.clientY };
        });

        canvas.addEventListener('pointerup', (event) => {
            if (!this.pointerDown) {
                return;
            }
            const moved = Math.abs(event.clientX - this.pointerDown.x) + Math.abs(event.clientY - this.pointerDown.y);
            this.pointerDown = null;
            if (moved > 6) {
                return;
            }
            const hit = cast(event);
            if (!canSelect(hit)) {
                return;
            }
            const key = hit.object.userData.komponen;
            const step = this.steps.find((item) => item.dataset.komponen === key);
            if (step) {
                step.focus({ preventScroll: true });
                this.selectStep(step);
            }
        });
    }
    resize() {
        if (!this.renderer || !this.camera || !this.stage) {
            return;
        }
        const width = Math.max(240, this.stage.clientWidth);
        const height = Math.max(200, this.stage.clientHeight);
        this.renderer.setSize(width, height, false);
        this.camera.aspect = width / height;
        this.camera.updateProjectionMatrix();
        this.updateCallout();
    }

    bindFullscreen() {
        if (!this.fullscreenButton || !this.stage) {
            return;
        }
        const supported = !!(this.stage.requestFullscreen || this.stage.webkitRequestFullscreen);
        this.fullscreenButton.hidden = !supported;
        if (!supported) {
            return;
        }
        this.fullscreenButton.addEventListener('click', () => this.toggleFullscreen());
        this.fullscreenHandler = () => this.onFullscreenChange();
        document.addEventListener('fullscreenchange', this.fullscreenHandler);
        document.addEventListener('webkitfullscreenchange', this.fullscreenHandler);
    }

    toggleFullscreen() {
        const current = document.fullscreenElement || document.webkitFullscreenElement;
        if (current === this.stage) {
            const exit = document.exitFullscreen || document.webkitExitFullscreen;
            if (exit) {
                Promise.resolve(exit.call(document)).catch(() => {});
            }
            return;
        }
        const request = this.stage.requestFullscreen || this.stage.webkitRequestFullscreen;
        if (request) {
            Promise.resolve(request.call(this.stage)).catch(() => {});
        }
    }

    onFullscreenChange() {
        const current = document.fullscreenElement || document.webkitFullscreenElement;
        const active = current === this.stage;
        if (this.fullscreenButton) {
            this.fullscreenButton.setAttribute('aria-pressed', active ? 'true' : 'false');
        }
        this.root.classList.toggle('is-fullscreen', active);
        window.setTimeout(() => this.resize(), 80);
    }

    start() {
        if (this.frame || !this.renderer) {
            return;
        }
        this.lastTime = performance.now();
        const loop = (time) => {
            this.frame = requestAnimationFrame(loop);
            this.tick(time);
        };
        this.frame = requestAnimationFrame(loop);
    }

    stop() {
        if (this.frame) {
            cancelAnimationFrame(this.frame);
            this.frame = 0;
        }
    }

    tick(time) {
        if (!this.renderer || !this.camera || !this.controls) {
            return;
        }
        const dt = Math.min((time - this.lastTime) / 1000, 0.05);
        this.lastTime = time;

        if (this.goal) {
            const factor = 1 - Math.exp(-dt * 5.2);
            this.camera.position.lerp(this.goal.pos, factor);
            this.controls.target.lerp(this.goal.target, factor);
            const done = this.camera.position.distanceTo(this.goal.pos) < 0.025
                && this.controls.target.distanceTo(this.goal.target) < 0.02;
            if (done || performance.now() >= this.goalDeadline) {
                this.camera.position.copy(this.goal.pos);
                this.controls.target.copy(this.goal.target);
                this.goal = null;
            }
            this.controls.autoRotate = false;
        } else if (this.autoRotate && !this.reducedMotion) {
            this.controls.autoRotate = true;
        } else {
            this.controls.autoRotate = false;
        }

        const factor = this.reducedMotion ? 1 : 1 - Math.exp(-dt * 6);

        if (this.lid) {
            this.lid.rotation.x += (this.targets.lid - this.lid.rotation.x) * factor;
        }

        this.coverOpacity += (this.targets.coverOpacity - this.coverOpacity) * factor;
        if (this.coverGroup) {
            const targetPosition = this.coverRemovedMode ? this.coverRemoved : this.coverHome;
            const targetX = this.coverRemovedMode ? 0.16 : 0;
            const targetY = this.coverRemovedMode ? 0.14 : 0;
            const targetZ = this.coverRemovedMode ? -0.28 : 0;
            this.coverGroup.position.lerp(targetPosition, factor);
            this.coverGroup.rotation.x += (targetX - this.coverGroup.rotation.x) * factor;
            this.coverGroup.rotation.y += (targetY - this.coverGroup.rotation.y) * factor;
            this.coverGroup.rotation.z += (targetZ - this.coverGroup.rotation.z) * factor;
        }
        for (const material of this.coverMats) {
            material.opacity = this.coverOpacity * (material.userData.baseOpacity ?? 1);
            material.depthWrite = this.coverOpacity > 0.75;
        }

        this.hologramOpacity += (this.targets.hologram - this.hologramOpacity) * factor;
        if (this.hologramGroup) {
            this.hologramGroup.visible = this.hologramOpacity > 0.01;
        }
        this.updateCards(dt, false);

        this.floorOpacity += (this.targets.floor - this.floorOpacity) * factor;
        if (this.floorGroup) {
            this.floorGroup.visible = this.floorOpacity > 0.01;
        }
        for (const material of this.floorMats) {
            material.opacity = this.floorOpacity * (material.userData.baseOpacity ?? 1);
        }
        if (this.shadowMaterial) {
            this.shadowMaterial.opacity = this.floorOpacity * (this.shadowMaterial.userData.baseOpacity ?? 0.55);
        }

        if (this.bottomLight) {
            this.bottomLight.intensity += (this.targets.bottomLight - this.bottomLight.intensity) * factor;
        }
        if (this.laptop) {
            this.laptop.rotation.y += (this.targets.laptopRotY - this.laptop.rotation.y) * factor;
        }

        for (const [partKey, group] of this.parts) {
            if (!INTERNAL.has(partKey)) {
                continue;
            }
            if (this.actionPartKey === partKey) {
                continue;
            }
            const active = this.mode === 'internal' && partKey === this.activeKey;
            const target = active ? group.userData.explode : group.userData.home;
            group.position.lerp(target, factor);
        }

        if (this.activeAction) {
            if (this.actionAppear < 1) {
                this.actionAppear = Math.min(1, this.actionAppear + dt * 7);
                const eased = 1 - Math.pow(1 - this.actionAppear, 3);
                this.activeAction.group.scale.setScalar(0.9 + 0.1 * eased);
            }
            if (this.actionState === 'playing') {
                const elapsed = Math.max(0, (performance.now() - this.actionStartedAt) / 1000);
                this.actionTime = elapsed;
                const progress = this.actionDuration > 0
                    ? Math.min(1, elapsed / this.actionDuration)
                    : 1;
                this.activeAction.update(progress, dt);
                if (progress >= 1) {
                    this.finishAction();
                }
            }
        }

        if (this.activeMats.length) {
            const pulse = this.reducedMotion ? 0.8 : 0.62 + Math.sin(time * 0.0034) * 0.2;
            for (const material of this.activeMats) {
                material.emissiveIntensity = pulse * (material.userData.highlightScale ?? 1);
            }
        }

        this.updatePolarLimit();
        this.controls.update();
        this.updateCallout();
        this.renderer.render(this.scene, this.camera);
    }
}

function boot() {
    const roots = Array.from(document.querySelectorAll('[data-solusi3d]'));
    for (const root of roots) {
        try {
            new LaptopViewer(root);
        } catch (error) {
            root.classList.add('is-fallback');
            if (window.console && console.warn) {
                console.warn('Viewer 3D gagal dimuat:', error);
            }
        }
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
} else {
    boot();
}
