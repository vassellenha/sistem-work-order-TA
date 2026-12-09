const STAR_PATH = 'm12 2 3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2Z';

/*
 | Lima bintang dengan isian pecahan: baris abu-abu di bawah, baris amber di
 | atasnya dipotong selebar rating/5.
 |
 | Baris atas WAJIB `w-max` dan tiap bintangnya `shrink-0`. Tanpa itu, flexbox
 | memampatkan kelima bintang ke dalam lebar potongan alih-alih memotongnya:
 | rating 3 tampil sebagai lima bintang amber mini di atas lima bintang
 | abu-abu utuh — terbaca seperti bintang lima.
 */
export default function StarRating({ rating = 0, size = 16, emptyClassName = 'text-gray-200' }) {
    const pct = Math.max(0, Math.min(100, (rating / 5) * 100));
    const row = (
        <div className="flex w-max items-center gap-0.5">
            {[1, 2, 3, 4, 5].map((n) => (
                <svg key={n} width={size} height={size} viewBox="0 0 24 24" fill="currentColor" className="shrink-0">
                    <path d={STAR_PATH} />
                </svg>
            ))}
        </div>
    );

    return (
        <div className={`relative inline-flex ${emptyClassName}`} role="img" aria-label={`Rating ${Number(rating).toFixed(1)} dari 5`}>
            {row}
            <div className="absolute inset-y-0 left-0 overflow-hidden text-amber-500" style={{ width: `${pct}%` }} aria-hidden="true">
                {row}
            </div>
        </div>
    );
}
