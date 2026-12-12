import { useMemo, useState } from 'react';
import DonutChart from './DonutChart';

const nf = new Intl.NumberFormat('id-ID');

// `ticketsUrl` hanya dikirim dashboard Admin; tanpanya rincian tampil tanpa tautan.
export default function TicketCategoryDonut({ data = [], total = 0, ticketsUrl = null }) {
    // `hover` sementara (kursor), `pinned` terkunci oleh klik. Yang tampil adalah
    // hover bila ada, kalau tidak yang terkunci.
    const [hover, setHover] = useState(null);
    const [pinned, setPinned] = useState(null);
    const active = hover ?? pinned;

    // Irisan digambar dari jumlah tiket (`count`) bila ada, bukan dari persen
    // yang sudah dibulatkan: kategori kecil dari ribuan tiket tidak hilang jadi 0.
    const slices = useMemo(
        () => data.map((d) => ({ ...d, key: d.label, value: d.count ?? d.value, percent: d.value })),
        [data],
    );
    const activeItem = slices.find((d) => d.label === active) ?? null;
    const shown = (d) => (d.count > 0 && d.percent === 0 ? '<1' : d.percent);
    const totalText = nf.format(total);

    function toggle(label) {
        setPinned((p) => (p === label ? null : label));
    }

    return (
        <div className="flex flex-col items-center gap-6 sm:flex-row">
            <DonutChart
                data={slices}
                size={188}
                thickness={25}
                emptyLabel="Belum ada tiket"
                activeKey={active}
                onActiveChange={setHover}
                onSliceClick={toggle}
                // Rincian tampil di bawah legenda, bukan melayang di atas cincin
                // sehingga angka total di tengah tidak pernah tertutup.
                tooltip={false}
                center={
                    <>
                        <span className={`${totalText.length > 6 ? 'text-xl' : 'text-2xl'} font-semibold tabular-nums text-gray-900 dark:text-ink-1`}>
                            {activeItem ? nf.format(activeItem.count ?? activeItem.value) : totalText}
                        </span>
                        <span className="max-w-[96px] truncate text-xs text-gray-400 dark:text-ink-3">{activeItem ? activeItem.label : 'Total tiket'}</span>
                    </>
                }
            />
            <div className="w-full">
                <ul className="space-y-0.5" onMouseLeave={() => setHover(null)}>
                    {slices.map((d) => {
                        const isActive = active === d.label;
                        const isDim = active !== null && !isActive;
                        return (
                            <li key={d.label}>
                                <button
                                    type="button"
                                    aria-pressed={pinned === d.label}
                                    onMouseEnter={() => setHover(d.label)}
                                    onFocus={() => setHover(d.label)}
                                    onBlur={() => setHover(null)}
                                    onClick={() => toggle(d.label)}
                                    className={`flex w-full items-center justify-between rounded-lg px-2.5 py-1.5 text-left text-sm transition-[background-color,opacity,transform] duration-150 ease-out active:scale-[0.98] ${
                                        isActive ? 'bg-gray-100 dark:bg-panel-hover' : ''
                                    } ${isDim ? 'opacity-55' : ''}`}
                                >
                                    <span className="flex items-center gap-2 text-gray-700 dark:text-ink-2">
                                        <span className="h-2.5 w-2.5 rounded-full" style={{ backgroundColor: d.color }} />
                                        {d.label}
                                    </span>
                                    <span className="font-semibold tabular-nums text-gray-900 dark:text-ink-1">{shown(d)}%</span>
                                </button>
                            </li>
                        );
                    })}
                </ul>
                {/* Tinggi dipesan tetap supaya tata letak tidak bergeser saat rincian muncul. */}
                <div className="mt-2 min-h-[64px] px-2.5" aria-live="polite">
                    {activeItem ? (
                        <div className="rounded-lg border border-gray-200 px-3 py-2 text-xs dark:border-edge-strong">
                            <span className="flex items-center gap-2 text-sm font-semibold text-gray-900 dark:text-ink-1">
                                <span className="h-2 w-2 rounded-full" style={{ backgroundColor: activeItem.color }} />
                                {activeItem.label}
                            </span>
                            <span className="mt-0.5 block text-gray-500 dark:text-ink-3">
                                {nf.format(activeItem.count ?? activeItem.value)} tiket, {shown(activeItem)}% dari total
                            </span>
                            {pinned === activeItem.label && ticketsUrl && (
                                <a
                                    href={`${ticketsUrl}?category=${encodeURIComponent(activeItem.label)}`}
                                    className="mt-1 inline-block font-medium text-blue-700 hover:underline dark:text-accent-text"
                                >
                                    Lihat tiket
                                </a>
                            )}
                        </div>
                    ) : (
                        <p className="text-xs text-gray-400 dark:text-ink-3">Klik kategori untuk melihat rinciannya.</p>
                    )}
                </div>
            </div>
        </div>
    );
}
