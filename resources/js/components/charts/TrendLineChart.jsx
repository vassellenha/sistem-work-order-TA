import { useMemo, useState } from 'react';
import { CartesianGrid, Line, LineChart, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts';

const nf = new Intl.NumberFormat('id-ID');

/**
 * Grafik garis tren dengan legenda yang sekaligus menjadi pembacaan nilai.
 *
 * Tidak ada tooltip melayang. Kotak melayang selalu menutupi sesuatu: garis
 * yang tinggi di kiri, titik di ujung kanan, atau keduanya setelah datanya
 * ribuan tiket. Sebagai gantinya, baris di atas grafik menampilkan bulan yang
 * sedang disorot beserta nilai tiap seri. Tanpa hover, yang tampil adalah bulan
 * terakhir. Baris itu tidak ikut menggeser grafik karena tingginya tetap.
 */
export default function TrendLineChart({ data = [], series = [] }) {
    const [hoverIndex, setHoverIndex] = useState(null);
    const last = Math.max(0, data.length - 1);
    const index = hoverIndex ?? last;
    const row = data[index] ?? {};

    const peak = useMemo(() => Math.max(0, ...data.flatMap((d) => series.map((s) => Number(d[s.key]) || 0))), [data, series]);
    // Lebar sumbu Y mengikuti angka terbesar ("10.482" butuh lebih dari "5").
    const yWidth = 16 + nf.format(peak).length * 6;

    return (
        <div>
            <div className="mb-3 flex min-h-[28px] flex-wrap items-center gap-x-4 gap-y-1 text-xs">
                <span className="font-medium text-gray-900 dark:text-ink-1">{row.month ?? ''}</span>
                {series.map((s) => (
                    <span key={s.key} className="flex items-center gap-1.5 text-gray-600 dark:text-ink-2">
                        <span className="h-2.5 w-2.5 rounded-full" style={{ backgroundColor: s.color }} />
                        {s.key}
                        <span className="font-semibold tabular-nums text-gray-900 dark:text-ink-1">{nf.format(Number(row[s.key]) || 0)}</span>
                    </span>
                ))}
            </div>
            <div className="h-56">
                <ResponsiveContainer width="100%" height="100%">
                    <LineChart
                        data={data}
                        margin={{ top: 5, right: 12, left: 0, bottom: 0 }}
                        onMouseMove={(state) => {
                            const i = Number(state?.activeTooltipIndex);
                            if (Number.isInteger(i)) setHoverIndex(i);
                        }}
                        onMouseLeave={() => setHoverIndex(null)}
                    >
                        <CartesianGrid strokeDasharray="3 3" stroke="var(--chart-grid)" />
                        <XAxis dataKey="month" tick={{ fontSize: 12, fill: 'var(--chart-axis)' }} axisLine={false} tickLine={false} />
                        <YAxis width={yWidth} allowDecimals={false} tickFormatter={(v) => nf.format(v)} tick={{ fontSize: 12, fill: 'var(--chart-axis)' }} axisLine={false} tickLine={false} />
                        {/* Hanya garis penunjuk bulan. Isi tooltip dimatikan, nilainya ada di baris atas. */}
                        <Tooltip content={() => null} cursor={{ stroke: 'var(--chart-axis)', strokeWidth: 1 }} isAnimationActive={false} />
                        {series.map((s) => (
                            <Line key={s.key} type="linear" dataKey={s.key} stroke={s.color} strokeWidth={2.5} dot={{ r: 3 }} activeDot={{ r: 5 }} isAnimationActive={false} />
                        ))}
                    </LineChart>
                </ResponsiveContainer>
            </div>
        </div>
    );
}
