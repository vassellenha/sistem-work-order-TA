/*
 | Pasangan sisi browser untuk App\Support\RichText.
 |
 | Server selalu mengirim HTML yang sudah tersaring untuk Deskripsi Detail dan
 | pesan diskusi. Yang masih bisa datang sebagai teks polos hanyalah draf
 | tersimpan — ia harus diubah dulu sebelum masuk editor, karena editor membaca
 | string apa pun sebagai HTML: baris baru akan lenyap dan "a < b" akan rusak.
 */

// Harus sama dengan RichText::HTML_PREFIX di server.
const HTML_PREFIX = /^\s*<(p|h[1-6]|ul|ol|table|blockquote|pre|hr)\b[^>]*>/i;

const ESCAPES = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };

function escapeHtml(text) {
    return text.replace(/[&<>"']/g, (ch) => ESCAPES[ch]);
}

export function looksLikeHtml(value) {
    return HTML_PREFIX.test(value ?? '');
}

/** Nilai apa pun (HTML, teks polos, null) → HTML yang siap dimuat editor. */
export function toEditorHtml(value) {
    const text = (value ?? '').trim();
    if (text === '') return '';
    if (looksLikeHtml(text)) return text;

    return text
        .replace(/\r\n?/g, '\n')
        .split(/\n\s*\n/)
        .map((p) => `<p>${escapeHtml(p.trim()).replace(/\n/g, '<br>')}</p>`)
        .join('');
}
