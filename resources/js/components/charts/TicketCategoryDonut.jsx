import { useState } from 'react';
import DonutChart from './DonutChart';

export default function TicketCategoryDonut({ data = [], total = 0 }) {
    // Label kategori yang sedang disorot, dari donat maupun dari legenda.
    const [active, setActive] = useState(null);
    const activeItem = data.find((d) => d.label === active) ?? null;

    return (
        <div className="flex flex-col items-center gap-6 sm:flex-row">
            <DonutChart
                data={data.map((d) => ({ ...d, key: d.label }))}
                size={188}
                thickness={25}
                emptyLabel="Belum ada tiket"
                activeKey={active}
                onActiveChange={setActive}
                // Infonya tampil di bawah legenda, bukan melayang di atas cincin
                // sehingga angka total di tengah tidak pernah tertutup.
                tooltip={false}
                center={
                    <>
                        <span className="text-2xl font-semibold text-gray-900 dark:text-ink-1">{total.toLocaleString('id-ID')}</span>
                        <span className="text-xs text-gray-400 dark:text-ink-3">TOTAL TIKET</span>
                    </>
                }
            />
            <div className="w-full">
                <ul className="space-y-0.5">
                    {data.map((d) => {
                        const isActive = active === d.label;
                        const isDim = active !== null && !isActive;
                        return (
                            <li
                                key={d.label}
                                onMouseEnter={() => setActive(d.label)}
                                onMouseLeave={() => setActive(null)}
                                className={`flex items-center justify-between rounded-lg px-2.5 py-1.5 text-sm transition-[background-color,opacity] duration-150 ease-out ${
                                    isActive ? 'bg-gray-100 dark:bg-panel-hover' : ''
                                } ${isDim ? 'opacity-40' : ''}`}
                            >
                                <span className="flex items-center gap-2 text-gray-700 dark:text-ink-2">
                                    <span className="h-2.5 w-2.5 rounded-full" style={{ backgroundColor: d.color }} />
                                    {d.label}
                                </span>
                                <span className="font-semibold tabular-nums text-gray-900 dark:text-ink-1">{d.value}%</span>
                            </li>
                        );
                    })}
                </ul>
                {/* Tinggi dipesan tetap supaya tata letak tidak bergeser saat info muncul. */}
                <div className="mt-2 min-h-[34px] px-2.5" aria-live="polite">
                    {activeItem && (
                        <span className="inline-flex items-center gap-2 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs shadow-sm dark:border-edge-strong dark:bg-panel-3">
                            <span className="h-2 w-2 rounded-full" style={{ backgroundColor: activeItem.color }} />
                            <span className="font-semibold text-gray-900 dark:text-ink-1">{activeItem.label}</span>
                            <span className="text-gray-500 dark:text-ink-3">{activeItem.value}% dari total tiket</span>
                        </span>
                    )}
                </div>
            </div>
        </div>
    );
}
