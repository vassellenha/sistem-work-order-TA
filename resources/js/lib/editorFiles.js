/*
 | Berkas yang ditempel (Ctrl+V) atau diseret ke editor teks berformat tidak
 | disisipkan ke dalam teks — gambar dibuang penyaring HTML di server. Modul ini
 | memilah mana yang berkas, supaya editor bisa meneruskannya ke slot lampiran
 | form pemanggilnya.
 */

// Nama yang diberikan browser untuk gambar dari clipboard (screenshot, "Salin
// gambar"). Tidak bermakna, dan beberapa tempelan akan bernama sama semua.
const GENERIC_CLIPBOARD_NAME = /^image\.(png|jpe?g|gif|webp|bmp)$/i;

function pad(n) {
    return String(n).padStart(2, '0');
}

export function withReadableName(file, now = new Date()) {
    const match = GENERIC_CLIPBOARD_NAME.exec(file.name);
    if (!match) return file;

    const stamp = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}-${pad(now.getHours())}${pad(now.getMinutes())}`;

    return new File([file], `screenshot-${stamp}.${match[1].toLowerCase()}`, { type: file.type, lastModified: file.lastModified });
}

function htmlHasText(html) {
    return html.replace(/<[^>]*>/g, '').replace(/&nbsp;/g, ' ').trim() !== '';
}

/*
 | Word, Excel, dan Google Docs menaruh gambar pratinjau di clipboard di samping
 | teksnya. Kalau HTML-nya berisi teks, orang sedang menempel teks — gambar itu
 | diabaikan. "Salin gambar" dari browser juga membawa HTML, tapi isinya cuma
 | <img>, jadi tetap dianggap berkas.
 */
export function filesFromPaste(clipboard, now = new Date()) {
    const files = Array.from(clipboard?.files ?? []);
    if (files.length === 0) return [];
    if (htmlHasText(clipboard.getData('text/html') ?? '')) return [];

    return files.map((file) => withReadableName(file, now));
}

export function filesFromDrop(transfer, now = new Date()) {
    return Array.from(transfer?.files ?? []).map((file) => withReadableName(file, now));
}
