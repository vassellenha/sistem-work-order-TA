/**
 * Run with: node --test resources/js/lib/richText.test.js
 */
import { test } from 'node:test';
import assert from 'node:assert/strict';

import { looksLikeHtml, toEditorHtml } from './richText.js';

test('HTML dari editor dikenali', () => {
    assert.equal(looksLikeHtml('<p>halo</p>'), true);
    assert.equal(looksLikeHtml('  <table><tbody></tbody></table>'), true);
});

test('teks polos tidak dianggap HTML', () => {
    assert.equal(looksLikeHtml('a < b'), false);
    assert.equal(looksLikeHtml('<script>x</script>'), false);
});

test('draf EVA berupa teks polos diubah jadi paragraf yang di-escape', () => {
    assert.equal(toEditorHtml('Laptop mati\nsejak pagi\n\na < b & c'), '<p>Laptop mati<br>sejak pagi</p><p>a &lt; b &amp; c</p>');
});

test('HTML yang sudah ada diteruskan apa adanya', () => {
    assert.equal(toEditorHtml('<p><strong>x</strong></p>'), '<p><strong>x</strong></p>');
});

test('kosong tetap kosong', () => {
    assert.equal(toEditorHtml(''), '');
    assert.equal(toEditorHtml(null), '');
    assert.equal(toEditorHtml('   '), '');
});
