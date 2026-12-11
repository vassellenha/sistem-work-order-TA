import { Cell, Pie, PieChart, ResponsiveContainer, Tooltip } from 'recharts';

/**
 * Donat bersama untuk seluruh dashboard.
 *
 * Sebelumnya ada empat donat terpisah dengan blok Recharts yang nyaris identik
 * dan sama-sama tanpa tooltip: warna rata, tanpa kedalaman, dan tidak memberi
 * reaksi apa pun saat disentuh kursor. Menyatukannya di sini berarti perbaikan
 * tampilan cukup ditulis sekali dan tidak ada donat yang tertinggal.
 *
 * Yang membuatnya tidak lagi terlihat rata:
 * - warna datar per segmen (gradien dibuang agar tampil rapi dan korporat);
 * - sudut segmen dibulatkan dan diberi jarak, jadi tiap potongan terbaca sebagai
 *   objek terpisah, bukan satu cakram yang dipotong-potong;
 * - bayangan halus di bawah cincin;
 * - segmen yang disentuh kursor membesar dan sisanya meredup (lihat aturan
 *   .donut-chart di app.css).
 *
 * Prop Recharts-nya sengaja dijaga sama dengan grafik lain yang sudah jalan di
 * aplikasi ini. API "activeShape"/"inactiveShape" sempat dicoba untuk efek
 * hover, tapi statusnya sudah deprecated di Recharts 3 dan tidak terpakai di
 * mana pun di repo ini; efek yang sama bisa didapat dari CSS biasa yang menempel
 * pada kelas .recharts-pie-sector, jadi tidak ada alasan memakainya.
 */
export default function DonutChart({
    data,
    size = 128,
    thickness = 18,
    center = null,
    emptyLabel = '—',
    formatValue = null,
    // Dipakai bila legenda di luar donat ikut bereaksi: `activeKey` menyorot satu
    // segmen (sisanya meredup), `onActiveChange` melaporkan segmen yang disentuh
    // kursor, dan `tooltip={false}` mematikan tooltip Recharts karena infonya
    // sudah ditampilkan di luar cincin.
    activeKey = null,
    onActiveChange = null,
    tooltip = true,
}) {
    const total = data.reduce((sum, d) => sum + (d.value ?? 0), 0);
    const isEmpty = total <= 0;
    const slices = isEmpty
        ? [{ key: '__empty', label: emptyLabel, color: 'var(--chart-empty)', value: 1 }]
        : data.filter((d) => (d.value ?? 0) > 0);

    // Menyisakan ruang untuk pembesaran saat hover dan bayangannya — tanpa ini
    // segmen yang membesar terpotong tepi SVG.
    const outerRadius = size / 2 - 8;
    const innerRadius = Math.max(outerRadius - thickness, 0);

    const describe = (slice) => {
        if (formatValue) return formatValue(slice, Math.round((slice.value / total) * 100));

        return `${slice.value} · ${Math.round((slice.value / total) * 100)}%`;
    };

    return (
        <div className="relative shrink-0" style={{ width: size, height: size }}>
            {/* Bayangannya dipasang lewat CSS pada .recharts-surface saja (lihat
                app.css). Sebelumnya filter drop-shadow ada di div ini, dan karena
                tooltip Recharts juga tinggal di dalamnya, tooltipnya ikut kena
                bayangan tebal dua lapis. */}
            <div className="donut-chart h-full w-full">
                <ResponsiveContainer width="100%" height="100%">
                    <PieChart>
                        {!isEmpty && tooltip && (
                            <Tooltip
                                cursor={false}
                                /*
                                 | Kotak donatnya cuma selebar `size`. Tanpa ini
                                 | Recharts menjaga tooltip tetap di dalam kotak,
                                 | jadi ia dibalik ke arah dalam dan menimpa angka
                                 | di tengah donat — persis titik yang paling
                                 | ingin dibaca orang. Dibiarkan keluar kotak,
                                 | plus jarak dari kursor, tooltipnya mengambang
                                 | di luar cincin.
                                 */
                                allowEscapeViewBox={{ x: true, y: true }}
                                offset={16}
                                wrapperStyle={{ zIndex: 40, outline: 'none' }}
                                content={({ payload }) => {
                                    const slice = payload?.[0]?.payload;
                                    if (!slice) return null;

                                    return (
                                        <div
                                            className="rounded-lg border px-2.5 py-1.5 text-[12px] shadow-md"
                                            style={{
                                                backgroundColor: 'var(--chart-tooltip-bg)',
                                                borderColor: 'var(--chart-tooltip-border)',
                                                color: 'var(--chart-tooltip-text)',
                                            }}
                                        >
                                            <span className="flex items-center gap-1.5 font-semibold">
                                                <span className="h-2 w-2 shrink-0 rounded-full" style={{ backgroundColor: slice.color }} />
                                                {slice.label}
                                            </span>
                                            <span className="mt-0.5 block opacity-70">{describe(slice)}</span>
                                        </div>
                                    );
                                }}
                            />
                        )}

                        <Pie
                            data={slices}
                            dataKey="value"
                            nameKey="label"
                            innerRadius={innerRadius}
                            outerRadius={outerRadius}
                            paddingAngle={slices.length > 1 ? 3 : 0}
                            cornerRadius={slices.length > 1 ? 5 : 0}
                            strokeWidth={0}
                            onMouseEnter={(_, i) => onActiveChange?.(slices[i]?.key ?? slices[i]?.label ?? null)}
                            onMouseLeave={() => onActiveChange?.(null)}
                        >
                            {/* Warna datar: gradien per segmen dibuang supaya cincin
                                tampil rapi dan korporat, bukan mengilap. */}
                            {slices.map((d) => {
                                const k = d.key ?? d.label;
                                return <Cell key={k} fill={d.color} fillOpacity={activeKey && activeKey !== k ? 0.35 : 1} />;
                            })}
                        </Pie>
                    </PieChart>
                </ResponsiveContainer>
            </div>

            {center && (
                <div className="pointer-events-none absolute inset-0 flex flex-col items-center justify-center">{center}</div>
            )}
        </div>
    );
}
