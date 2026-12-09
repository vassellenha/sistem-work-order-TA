/**
 * Run with: node --test resources/js/lib/editorFiles.test.js
 */
import { test } from 'node:test';
import assert from 'node:assert/strict';

import { filesFromDrop, filesFromPaste, withReadableName } from './editorFiles.js';

const NOW = new Date(2026, 8, 28, 14, 30);

function transfer({ files = [], data = {} } = {}) {
    return { files, getData: (type) => data[type] ?? '' };
}

function png(name = 'image.png') {
    return new File(['x'], name, { type: 'image/png' });
}

test('screenshot dari clipboard ikut sebagai berkas', () => {
    const files = filesFromPaste(transfer({ files: [png()] }), NOW);

    assert.equal(files.length, 1);
    assert.equal(files[0].type, 'image/png');
});

test('"Salin gambar" dari browser (HTML hanya berisi <img>) tetap dianggap berkas', () => {
    const files = filesFromPaste(transfer({ files: [png()], data: { 'text/html': '<meta charset="utf-8"><img src="https://x/y.png">' } }), NOW);

    assert.equal(files.length, 1);
});

test('tempel dari Word/Excel yang membawa gambar pratinjau tetap ditempel sebagai teks', () => {
    const files = filesFromPaste(transfer({ files: [png()], data: { 'text/html': '<table><tr><td>Laptop</td></tr></table>', 'text/plain': 'Laptop' } }), NOW);

    assert.deepEqual(files, []);
});

test('tempel teks biasa tidak menghasilkan berkas', () => {
    assert.deepEqual(filesFromPaste(transfer({ data: { 'text/plain': 'halo' } }), NOW), []);
});

test('clipboard kosong atau tidak ada aman', () => {
    assert.deepEqual(filesFromPaste(null, NOW), []);
    assert.deepEqual(filesFromDrop(undefined, NOW), []);
});

test('berkas yang diseret selalu diteruskan, semuanya', () => {
    const pdf = new File(['x'], 'laporan.pdf', { type: 'application/pdf' });
    const files = filesFromDrop(transfer({ files: [pdf, png('foto.png')] }), NOW);

    assert.deepEqual(files.map((f) => f.name), ['laporan.pdf', 'foto.png']);
});

test('nama bawaan clipboard diganti nama bertanggal', () => {
    const renamed = withReadableName(png('image.png'), NOW);

    assert.equal(renamed.name, 'screenshot-2026-09-28-1430.png');
    assert.equal(renamed.type, 'image/png');
});

test('nama berkas asli dipertahankan', () => {
    const original = png('error-login.png');

    assert.equal(withReadableName(original, NOW), original);
});
