/**
 * Lockup brand Sistem Work Order: wordmark dengan huruf W berupa tanda rangka batang.
 *
 * Kembaran React dari resources/views/partials/brand-lockup.blade.php — header
 * Team Lead dirender React, bukan Blade, jadi partial itu tidak bisa dipakai
 * dari sana. Kalau salah satunya diubah, ubah keduanya.
 *
 * Tandanya SVG inline yang diwarnai lewat custom property (--brand-word,
 * --brand-node, --brand-dot di resources/css/app.css), jadi terang dan gelap
 * ditangani CSS, tanpa berkas gambar dan tanpa masalah alamat relatif.
 *
 * size: 'md' (header) atau 'lg' (halaman login).
 */
export default function BrandLockup({ size = 'md' }) {
    return (
        <span
            className={size === 'lg' ? 'brand-lockup brand-lockup--lg' : 'brand-lockup'}
            role="img"
            aria-label="Work Order"
        >
            <svg className="brand-lockup__w" viewBox="12 19 73 57" aria-hidden="true">
                <path className="brand-mark__chord" d="M20 28 L76 28 M34 68 L62 68" />
                <path className="brand-mark__web" d="M20 28 L34 68 L48 28 L62 68 L76 28" />
                <circle className="brand-mark__node" cx="20" cy="28" r="5.5" />
                <circle className="brand-mark__node" cx="34" cy="68" r="5.5" />
                <circle className="brand-mark__node" cx="48" cy="28" r="5.5" />
                <circle className="brand-mark__node" cx="62" cy="68" r="5.5" />
                <circle className="brand-mark__dot" cx="76" cy="28" r="8" />
            </svg>
            <span className="brand-lockup__word" aria-hidden="true">ork Order</span>
        </span>
    );
}
