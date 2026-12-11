/**
 * Ikon garis kecil yang dipakai tombol tutup dan penanda langkah selesai.
 *
 * Sebelumnya tombol-tombol ini memakai karakter teks (✕ dan ✓). Bentuk dan
 * ketebalan karakter itu mengikuti font mesin masing-masing, jadi ikon yang
 * sama tampil berbeda di tiap perangkat dan tidak pernah tepat di tengah
 * tombolnya. SVG dengan stroke yang sama di semua tempat menutup masalah itu.
 *
 * Dekoratif: tombol pemakainya yang wajib membawa aria-label.
 */
export function CloseIcon({ className = 'h-4 w-4' }) {
    return (
        <svg className={className} viewBox="0 0 16 16" fill="none" stroke="currentColor" strokeWidth="1.6" strokeLinecap="round" aria-hidden="true">
            <path d="M4 4l8 8M12 4l-8 8" />
        </svg>
    );
}

export function CheckIcon({ className = 'h-3.5 w-3.5' }) {
    return (
        <svg className={className} viewBox="0 0 16 16" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
            <path d="M3.5 8.5l3 3 6-7" />
        </svg>
    );
}
