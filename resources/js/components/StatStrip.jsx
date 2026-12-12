import StatIcon from './StatIcon';

/*
 | Warna ikon per nada. Semuanya memakai token yang sudah ada di aplikasi
 | (ok-soft, warn-soft, violet-soft, panel-3), jadi tema gelap dan terang tidak berubah.
 */
const TONES = {
    blue: 'bg-blue-50 text-blue-600 dark:bg-blue-500/15 dark:text-blue-300',
    amber: 'bg-amber-50 text-amber-600 dark:bg-warn-soft dark:text-warn-text',
    violet: 'bg-violet-50 text-violet-600 dark:bg-violet-soft dark:text-violet-text',
    green: 'bg-emerald-50 text-emerald-600 dark:bg-ok-soft dark:text-ok-text',
    gray: 'bg-gray-100 text-gray-500 dark:bg-panel-3 dark:text-ink-3',
};

/**
 * Deretan kartu statistik: satu kartu per angka, ikon bulat di pojok kanan atas.
 *
 * items: [{ key, label, value, hint, icon?, color?, tone?: 'accent', href? }]
 *   - icon  → nama ikon StatIcon; color → kunci TONES.
 *   - href  → kartu jadi tautan.
 *   - tone: 'accent' → hint diberi titik oranye (dipakai saat ada yang
 *     menunggu tindakan pengguna).
 * Kartu ganjil terakhir melebar di layar sempit supaya tidak menyisakan petak kosong.
 */
export default function StatStrip({ items }) {
    return (
        <div className="grid grid-cols-2 gap-3 lg:grid-cols-5">
            {items.map((item) => {
                const Tag = item.href ? 'a' : 'div';
                return (
                    <Tag
                        key={item.key}
                        {...(item.href ? { href: item.href } : {})}
                        className={`relative flex flex-col rounded-2xl border border-gray-200 bg-white p-5 shadow-sm transition-[transform,border-color] duration-150 ease-out dark:border-edge-strong dark:bg-panel-2 [&:last-child:nth-child(odd)]:col-span-2 lg:[&:last-child:nth-child(odd)]:col-span-1 ${item.href ? 'hover:border-gray-300 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#f26b21] active:scale-[0.98] dark:hover:border-ink-3' : ''}`}
                    >
                        {item.icon && (
                            <span aria-hidden="true" className={`absolute right-4 top-4 flex size-9 items-center justify-center rounded-full ${TONES[item.color] ?? TONES.gray}`}>
                                <StatIcon name={item.icon} className="size-[18px]" />
                            </span>
                        )}
                        <span className="pr-11 text-[13px] font-medium text-gray-700 dark:text-ink-1">{item.label}</span>
                        <span className={`mt-3 text-[28px] font-semibold leading-none tabular-nums ${Number(item.value) === 0 ? 'text-gray-400 dark:text-ink-3' : 'text-gray-900 dark:text-ink-1'}`}>{item.value}</span>
                        {item.hint && (
                            <span className={`mt-2.5 flex items-center gap-1.5 text-xs ${item.tone === 'accent' ? 'font-medium text-gray-800 dark:text-ink-1' : 'text-gray-500 dark:text-ink-3'}`}>
                                {item.tone === 'accent' && <span aria-hidden="true" className="size-1.5 shrink-0 rounded-full bg-[#f26b21]" />}
                                {item.hint}
                            </span>
                        )}
                    </Tag>
                );
            })}
        </div>
    );
}
