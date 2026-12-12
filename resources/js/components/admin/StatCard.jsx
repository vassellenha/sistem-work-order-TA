import StatIcon from '../StatIcon';

/**
 * Kartu statistik admin yang bisa diklik. Bentuknya satu: ikon di atas, angka
 * besar, lalu label (dipakai Pengguna dan Role, Katalog Layanan, Konfigurasi SLA).
 *
 * Tiga perilaku, ditentukan props:
 * - `onClick` + `pressed`: kartu adalah filter. Saat aktif, border oranye dan
 *   lencana centang di pojok kanan atas (tidak bergantung pada warna saja).
 * - `onClick` tanpa `pressed`: aksi biasa (buka modal, dropdown). Panah muncul saat hover.
 * - `href`: pindah halaman. Panah diagonal muncul saat hover.
 */
export default function StatCard({ label, value, bg, color, icon, onClick, pressed, href, hint }) {
    const interactive = Boolean(onClick || href);
    const isFilter = pressed !== undefined;

    const base = 'group relative block w-full rounded-2xl border p-5 text-left shadow-sm';
    const motion = 'transition-[transform,border-color,background-color] duration-150 ease-out';
    const tone = pressed
        ? 'border-[#f26b21] bg-orange-50/60 dark:border-accent dark:bg-accent-soft'
        : 'border-gray-200 bg-white dark:border-edge-strong dark:bg-panel-2';
    const hover = interactive && !pressed ? 'hover:border-gray-300 dark:hover:border-ink-3' : '';
    const press = interactive ? 'cursor-pointer active:scale-[0.98] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#f26b21]' : '';
    const cls = `${base} ${motion} ${tone} ${hover} ${press}`;

    const body = (
        <>
            <span className={`flex h-11 w-11 items-center justify-center rounded-xl ${bg} ${color}`}>
                {typeof icon === 'string' ? <StatIcon name={icon} /> : icon}
            </span>
            <span className="mt-3 block text-2xl font-semibold tabular-nums text-gray-900 dark:text-ink-1">{value}</span>
            <span className="block text-xs font-medium text-gray-400 dark:text-ink-3">{label}</span>
            {hint && <span className="mt-0.5 block text-[11px] text-gray-400 dark:text-ink-3">{hint}</span>}

            {pressed && (
                <span className="absolute right-3 top-3 flex h-5 w-5 items-center justify-center rounded-full bg-[#f26b21] text-white dark:bg-accent dark:text-panel-0" aria-hidden="true">
                    <svg viewBox="0 0 24 24" className="h-3 w-3" fill="none" stroke="currentColor" strokeWidth="3" strokeLinecap="round" strokeLinejoin="round"><path d="m5 12 5 5L20 7" /></svg>
                </span>
            )}
            {interactive && !isFilter && (
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" className="absolute right-3 top-3 h-4 w-4 text-gray-400 opacity-0 transition-opacity duration-150 ease-out group-hover:opacity-100 group-focus-visible:opacity-100 dark:text-ink-3" aria-hidden="true">
                    <path d={href ? 'M7 17 17 7M8 7h9v9' : 'm9 6 6 6-6 6'} />
                </svg>
            )}
        </>
    );

    if (href) return <a href={href} className={cls}>{body}</a>;
    if (onClick) return <button type="button" onClick={onClick} aria-pressed={isFilter ? pressed : undefined} className={cls}>{body}</button>;
    return <div className={cls}>{body}</div>;
}
