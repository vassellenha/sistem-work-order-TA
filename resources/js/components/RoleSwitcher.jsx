import { useEffect, useRef, useState } from 'react';

export default function RoleSwitcher({ roles = [], current = null, portalUrl = '/' }) {
    const [open, setOpen] = useState(false);
    // Tersembunyi saat halaman digulir ke bawah (konten sedang dibaca dan baris
    // tabel lewat di bawahnya), muncul lagi saat digulir ke atas atau berhenti.
    const [away, setAway] = useState(false);
    const ref = useRef(null);

    useEffect(() => {
        let lastY = window.scrollY;
        let timer = null;
        function onScroll() {
            const y = window.scrollY;
            if (y > lastY + 4 && y > 120) setAway(true);
            else if (y < lastY - 4) setAway(false);
            lastY = y;
            clearTimeout(timer);
            timer = setTimeout(() => setAway(false), 700);
        }
        window.addEventListener('scroll', onScroll, { passive: true });
        return () => { window.removeEventListener('scroll', onScroll); clearTimeout(timer); };
    }, []);

    useEffect(() => {
        function onClickOutside(e) {
            if (ref.current && !ref.current.contains(e.target)) {
                setOpen(false);
            }
        }
        document.addEventListener('mousedown', onClickOutside);
        return () => document.removeEventListener('mousedown', onClickOutside);
    }, []);

    return (
        // `group` menyalakan varian group-hover/group-focus-within di bawah:
        // tombolnya menciut jadi ikon yang menyempil di tepi kanan, dan baru
        // memanjang ke kiri saat disentuh kursor. Sebelumnya ia selalu tampil
        // penuh dan menutupi apa pun yang kebetulan ada di pojok kanan bawah —
        // paling sering tombol "berikutnya" pada daftar berhalaman.
        <div ref={ref} className={`group fixed bottom-6 right-6 z-50 flex flex-col items-end transition-[opacity,transform] duration-200 ease-out ${away && !open ? 'pointer-events-none translate-y-2 opacity-0' : ''}`}>
            {open && (
                /* Muncul dari pojok kanan bawah, tempat tombolnya berada: skala
                   0.96 ke 1 dan pudar masuk ~180ms (enter-pop). */
                <div className="enter-pop mb-2 w-72 origin-bottom-right overflow-hidden rounded-2xl border border-gray-200 dark:border-edge-strong bg-white dark:bg-panel-2 shadow-lg">
                    <p className="px-4 pb-1.5 pt-3 text-[11px] font-medium text-gray-400 dark:text-ink-3">Pilih role</p>
                    <ul className="max-h-80 overflow-y-auto pb-1.5">
                        {roles.map((role) => {
                            const isCurrent = role.key === current;
                            return (
                                <li key={role.key}>
                                    <a
                                        href={role.url}
                                        aria-current={isCurrent ? 'true' : undefined}
                                        className={`mx-1.5 flex h-[38px] items-center gap-2.5 rounded-lg px-2 text-[13px] transition-colors duration-150 ease-out active:scale-[0.99] ${
                                            isCurrent
                                                ? 'bg-orange-50 text-orange-900 dark:bg-accent-soft dark:text-accent-text'
                                                : 'text-gray-900 hover:bg-gray-100 dark:text-ink-1 dark:hover:bg-panel-hover'
                                        }`}
                                    >
                                        <span className={`flex size-6 shrink-0 items-center justify-center rounded-md text-[10px] font-semibold ${
                                            isCurrent ? 'bg-[#f26b21] text-white' : 'bg-gray-100 text-gray-600 dark:bg-panel-3 dark:text-ink-2'
                                        }`}>
                                            {role.initials}
                                        </span>
                                        <span className="flex-1 truncate font-medium">{role.label}</span>
                                        {isCurrent && (
                                            <svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.4" strokeLinecap="round" strokeLinejoin="round"><path d="m5 12 5 5 9-10" /></svg>
                                        )}
                                    </a>
                                </li>
                            );
                        })}
                    </ul>
                    <a
                        href={portalUrl}
                        className="flex items-center border-t border-gray-100 px-4 py-2.5 text-xs font-medium text-gray-500 transition-colors duration-150 ease-out hover:bg-gray-50 dark:border-edge dark:text-ink-2 dark:hover:bg-panel-hover"
                    >
                        Kembali ke portal
                    </a>
                </div>
            )}
            <button
                type="button"
                onClick={() => setOpen((v) => !v)}
                aria-expanded={open}
                title="Pindah role"
                /*
                    Kaca bertint biru.

                    MEKANIKA kacanya diambil apa adanya dari navbar (lihat
                    header di layouts/*.blade.php): backdrop-blur-lg +
                    saturate-150, border tipis, dan bayangan lebar yang sama
                    persis. Yang berbeda hanya TINT-nya — navbar netral
                    (bg-white/65), tombol ini biru — supaya ia tetap terbaca
                    sebagai tombol aksi, bukan sepotong panel yang mengambang.

                    Biru dipakai sebagai lapisan semi-transparan, BUKAN warna
                    padat: latar yang pekat akan menutup backdrop-blur di
                    belakangnya dan kacanya hilang sama sekali — yang tersisa
                    cuma tombol biru biasa dengan bayangan mahal.
                */
                className={`flex items-center rounded-lg border border-blue-700 dark:border-edge-strong bg-blue-600 dark:bg-panel-3 py-2.5 pl-3.5 pr-3.5 text-sm font-semibold text-white dark:text-ink-1 shadow-md transition-[background-color,border-color,color] duration-200 ease-out hover:bg-blue-700 dark:hover:bg-panel-hover ${
                    // Saat panelnya terbuka tombolnya WAJIB tetap penuh: ia jadi
                    // sandaran panel di atasnya, dan menciut di tengah interaksi
                    // membuat panel tampak menggantung tanpa asal.
                    open
                        ? 'translate-x-0 opacity-100'
                        // 80%, bukan 60% seperti saat tombolnya masih biru
                        // pekat: kaca sudah tembus pandang dengan sendirinya,
                        // jadi meredupkannya sekuat dulu membuatnya nyaris
                        // hilang di atas latar terang.
                        : 'translate-x-3 opacity-80 group-hover:translate-x-0 group-hover:opacity-100 group-focus-within:translate-x-0 group-focus-within:opacity-100'
                }`}
            >
                <svg className="h-4 w-4 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" strokeWidth="1.6" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
                    <path d="M3 5.5h9.5M10 3l2.5 2.5L10 8" />
                    <path d="M13 10.5H3.5M6 8l-2.5 2.5L6 13" />
                </svg>
                {/*
                    Labelnya diciutkan lewat max-width + overflow-hidden, BUKAN
                    dilepas dari DOM: teksnya tetap terbaca pembaca layar dalam
                    keadaan menciut, dan lebarnya bisa dianimasikan — `w-auto`
                    tidak bisa. Padding kirinya ikut terpotong saat max-w-0,
                    jadi tidak ada celah menganga di sebelah ikon.
                */}
                <span
                    className={`overflow-hidden whitespace-nowrap transition-[max-width,opacity] duration-200 ease-out ${
                        open
                            ? 'max-w-[8rem] pl-2'
                            : 'max-w-0 pl-0 group-hover:max-w-[8rem] group-hover:pl-2 group-focus-within:max-w-[8rem] group-focus-within:pl-2'
                    }`}
                >
                    Pindah role
                </span>
            </button>
        </div>
    );
}
