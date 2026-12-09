/*
 | Menampilkan Deskripsi Detail atau pesan diskusi yang berformat.
 |
 | dangerouslySetInnerHTML di sini AMAN hanya karena satu hal: nilai ini selalu
 | datang dari server, yang menyaringnya lewat App\Casts\RichTextCast baik saat
 | disimpan maupun saat dibaca. Jangan pernah memberi komponen ini HTML yang
 | dirakit di browser dari ketikan pengguna.
 |
 | `inverted` untuk gelembung milik pembaca yang berlatar biru: tautan dan
 | garis tabel ikut putih supaya tetap terbaca.
 */
export default function RichTextView({ html, className = '', inverted = false }) {
    if (!html) return null;

    return (
        <div
            className={`rich-text ${inverted ? 'rich-text-inverted' : ''} ${className}`}
            dangerouslySetInnerHTML={{ __html: html }}
        />
    );
}
