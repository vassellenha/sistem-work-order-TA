/**
 * Run with: node --test resources/js/lib/api.test.js
 */
import { test } from 'node:test';
import assert from 'node:assert/strict';

import { toAppUrl } from './api.js';

const PORTAL = {
    pageOrigin: 'https://portal-sso.example.com',
    base: 'https://portal-sso.example.com/index.php/remote/new_remote/72/',
};

test('alamat IP server dari balasan JSON diarahkan ke basis portal', () => {
    assert.equal(
        toAppUrl('http://192.168.11.56/tickets/INC-1/comments/7/attachment', PORTAL),
        'https://portal-sso.example.com/index.php/remote/new_remote/72/tickets/INC-1/comments/7/attachment',
    );
});

test('query string ikut terbawa', () => {
    assert.equal(
        toAppUrl('http://192.168.11.56/files/3?download=1', PORTAL),
        'https://portal-sso.example.com/index.php/remote/new_remote/72/files/3?download=1',
    );
});

test('alamat yang sudah ditulis ulang portal dibiarkan', () => {
    const rewritten = 'https://portal-sso.example.com/index.php/remote/new_remote/72/tickets/INC-1/attachment/2';

    assert.equal(toAppUrl(rewritten, PORTAL), rewritten);
});

test('akses langsung tanpa portal tidak berubah', () => {
    const direct = { pageOrigin: 'http://192.168.11.56', base: 'http://192.168.11.56/' };

    assert.equal(toAppUrl('http://192.168.11.56/tickets/INC-1/attachment/2', direct), 'http://192.168.11.56/tickets/INC-1/attachment/2');
});

test('alamat relatif disambung ke basis', () => {
    assert.equal(toAppUrl('/tickets/INC-1/attachment/2', PORTAL), 'https://portal-sso.example.com/index.php/remote/new_remote/72/tickets/INC-1/attachment/2');
});

test('blob: dan nilai kosong dibiarkan', () => {
    assert.equal(toAppUrl('blob:https://portal-sso.example.com/abc', PORTAL), 'blob:https://portal-sso.example.com/abc');
    assert.equal(toAppUrl('', PORTAL), '');
    assert.equal(toAppUrl(null, PORTAL), null);
});
