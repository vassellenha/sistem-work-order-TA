import { useState } from 'react';
import { Bar, BarChart, CartesianGrid, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts';
import { t as trans } from '../../lib/i18n';

const nf = new Intl.NumberFormat('id-ID');

/**
 * Grafik batang "Dibuat vs Selesai" dengan baris pembacaan nilai di atasnya,
 * sama seperti grafik tren di dashboard admin: tidak ada kotak melayang yang
 * menutupi batang. Baris itu menampilkan periode yang sedang disorot beserta
 * kedua nilainya; tanpa hover, yang tampil adalah periode terakhir. Tingginya
 * tetap, jadi grafik tidak bergeser saat kursor berpindah.
 *
 * `granularity` menyusul tab periode di dashboard — subjudulnya dulu menulis
 * "Bulanan" tanpa syarat, dan begitu tab "Minggu"/"Bulan" memecah datanya per
 * hari/minggu, kalimat itu jadi keterangan yang salah di atas grafik yang benar.
 */
export default function CreatedVsResolvedChart({ data = [], granularity = 'month' }) {
    const [hoverIndex, setHoverIndex] = useState(null);
    const granularityLabel = trans(`requester.charts.granularity.${granularity}`);
    const index = Math.min(hoverIndex ?? Math.max(0, data.length - 1), Math.max(0, data.length - 1));
    const row = data[index] ?? {};

    return (
        <div className="flex h-full flex-col gap-3">
            <div>
                <h2 className="text-[15px] font-semibold text-gray-900 dark:text-ink-1">{trans('requester.charts.created_vs_resolved')}</h2>
                <p className="text-xs text-gray-400 dark:text-ink-3">{granularityLabel} · {data[0]?.month} – {data[data.length - 1]?.month} {new Date().getFullYear()}</p>
            </div>
            <div className="flex min-h-[24px] flex-wrap items-center gap-x-4 gap-y-1 text-xs">
                <span className="font-medium text-gray-900 dark:text-ink-1">{row.month ?? ''}</span>
                <span className="flex items-center gap-1.5 text-gray-600 dark:text-ink-2">
                    <span className="h-2.5 w-2.5 rounded-full" style={{ backgroundColor: 'var(--chart-created)' }} />
                    {trans('requester.charts.created')}
                    <span className="font-semibold tabular-nums text-gray-900 dark:text-ink-1">{nf.format(Number(row.created) || 0)}</span>
                </span>
                <span className="flex items-center gap-1.5 text-gray-600 dark:text-ink-2">
                    <span className="h-2.5 w-2.5 rounded-full" style={{ backgroundColor: 'var(--chart-resolved)' }} />
                    {trans('requester.charts.resolved')}
                    <span className="font-semibold tabular-nums text-gray-900 dark:text-ink-1">{nf.format(Number(row.resolved) || 0)}</span>
                </span>
            </div>
            <div className="h-[190px]">
                <ResponsiveContainer width="100%" height="100%">
                    <BarChart
                        data={data}
                        margin={{ top: 4, right: 4, left: -20, bottom: 0 }}
                        barGap={4}
                        onMouseMove={(state) => {
                            const i = Number(state?.activeTooltipIndex);
                            if (Number.isInteger(i)) setHoverIndex(i);
                        }}
                        onMouseLeave={() => setHoverIndex(null)}
                    >
                        <CartesianGrid vertical={false} strokeDasharray="3 3" stroke="var(--chart-grid)" />
                        <XAxis dataKey="month" tick={{ fontSize: 11, fill: 'var(--chart-axis)' }} axisLine={false} tickLine={false} />
                        <YAxis tick={{ fontSize: 11, fill: 'var(--chart-axis)' }} axisLine={false} tickLine={false} allowDecimals={false} />
                        {/* Hanya sorotan kolom. Isi tooltip dimatikan, nilainya ada di baris atas. */}
                        <Tooltip content={() => null} cursor={{ fill: 'var(--chart-grid)', fillOpacity: 0.5, radius: 8 }} isAnimationActive={false} />
                        <Bar dataKey="created" name="Created" fill="var(--chart-created)" radius={[5, 5, 0, 0]} maxBarSize={18} isAnimationActive={false} />
                        <Bar dataKey="resolved" name="Resolved" fill="var(--chart-resolved)" radius={[5, 5, 0, 0]} maxBarSize={18} isAnimationActive={false} />
                    </BarChart>
                </ResponsiveContainer>
            </div>
        </div>
    );
}
