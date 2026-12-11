/**
 * Strip statistik: satu panel berpetak, bukan lima kartu terpisah.
 *
 * Garis pemisah dibuat dari celah 1px di atas latar abu (gap-px), jadi jumlah
 * petak berapa pun tetap rapi tanpa menghitung border per sel. Sel ganjil
 * terakhir melebar di layar sempit supaya tidak menyisakan petak kosong.
 *
 * items: [{ key, label, value, hint, tone?: 'accent', href? }]
 *   - href  → petak jadi tautan.
 *   - tone: 'accent' → hint diberi titik oranye (dipakai saat ada yang
 *     menunggu tindakan pengguna).
 */
export default function StatStrip({ items }) {
    return (
        <div className="grid grid-cols-2 gap-px overflow-hidden rounded-lg border border-gray-200 bg-gray-200 dark:border-edge-strong dark:bg-edge-strong lg:grid-cols-5">
            {items.map((item) => {
                const Tag = item.href ? 'a' : 'div';
                return (
                    <Tag
                        key={item.key}
                        {...(item.href ? { href: item.href } : {})}
                        className={`flex flex-col bg-white px-5 py-4 dark:bg-panel-2 [&:last-child:nth-child(odd)]:col-span-2 lg:[&:last-child:nth-child(odd)]:col-span-1 ${item.href ? 'hover:bg-gray-50 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-blue-600 dark:hover:bg-panel-3 dark:focus-visible:outline-accent' : ''}`}
                    >
                        <span className="text-[13px] font-medium text-gray-500 dark:text-ink-2">{item.label}</span>
                        <span className={`mt-2.5 text-[28px] font-semibold leading-none tabular-nums ${Number(item.value) === 0 ? 'text-gray-400 dark:text-ink-3' : 'text-gray-900 dark:text-ink-1'}`}>{item.value}</span>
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
