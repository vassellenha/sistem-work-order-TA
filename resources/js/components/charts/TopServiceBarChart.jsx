const nf = new Intl.NumberFormat('id-ID');

/**
 * Batang horizontal untuk peringkat layanan.
 *
 * Horizontal supaya nama layanan tampil utuh (label vertikal terpotong jadi
 * "Lainnya (belum ada..."). Jumlah batang tetap lima berapa pun volume tiketnya;
 * hanya panjang batang dan angkanya yang berubah, diformat id-ID ("10.482").
 * Nama yang masih terlalu panjang dipotong dengan elipsis oleh CSS, dan nama
 * lengkapnya tetap ada di atribut title.
 *
 * Satu warna dengan intensitas menurun per peringkat. Baris "Lainnya" bukan
 * layanan katalog (tiket yang subjeknya belum ada di katalog), jadi ia
 * digambar putus-putus supaya tidak terbaca sebagai layanan nomor satu yang sah.
 */
export default function TopServiceBarChart({ data = [] }) {
    if (data.length === 0) {
        return <p className="py-10 text-center text-sm text-gray-400 dark:text-ink-3">Belum ada tiket bulan ini.</p>;
    }

    const max = Math.max(1, ...data.map((d) => d.total));
    let rank = 0;

    return (
        <ol className="space-y-2.5 py-2">
            {data.map((d) => {
                const fallback = Boolean(d.fallback);
                const strength = fallback ? 1 : Math.max(0.35, 1 - rank++ * 0.15);
                return (
                    <li key={d.label} className="grid grid-cols-[minmax(0,10rem)_minmax(0,1fr)_auto] items-center gap-3 text-sm sm:grid-cols-[minmax(0,14rem)_minmax(0,1fr)_auto]">
                        <span className="truncate text-gray-700 dark:text-ink-2" title={d.label}>{d.label}</span>
                        <span className="h-5 rounded-md bg-gray-100 dark:bg-panel-3" aria-hidden="true">
                            <span
                                className={`block h-full rounded-md ${fallback ? 'border border-dashed border-[#f26b21] bg-[#f26b21]/20 dark:border-accent dark:bg-accent/20' : 'bg-[#f26b21] dark:bg-accent'}`}
                                style={{ width: `${(d.total / max) * 100}%`, minWidth: 4, opacity: fallback ? 1 : strength }}
                            />
                        </span>
                        <span className="min-w-[3ch] text-right font-semibold tabular-nums text-gray-900 dark:text-ink-1">{nf.format(d.total)}</span>
                    </li>
                );
            })}
        </ol>
    );
}
