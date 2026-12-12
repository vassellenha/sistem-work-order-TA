import { t as trans } from '../lib/i18n';

/**
 * Tab "Minggu / Bulan / Tahun" di atas blok ringkasan dashboard.
 *
 * Markup-nya diangkat dari SupportDashboard supaya keempat dashboard yang
 * memakainya benar-benar identik. Menyalinnya ke tiap dashboard (Requester,
 * Verificator, Approver, Support IT) berarti beberapa salinan yang harus diubah berbarengan setiap kali
 * gayanya disentuh — dan yang terlewat baru ketahuan saat ada yang
 * membandingkan dua layar berdampingan.
 *
 * Kunci periode ('week' | 'month' | 'year') sengaja dipakai apa adanya, bukan
 * labelnya: label ikut bahasa yang sedang aktif, kunci tidak.
 *
 * @param {string}   value      Kunci periode yang sedang aktif.
 * @param {Function} onChange   Dipanggil dengan kunci periode yang dipilih.
 * @param {string}   labelPath  Awalan kunci terjemahan, mis. 'requester.dashboard.periods'.
 */
const PERIOD_KEYS = ['week', 'month', 'year'];

export default function PeriodTabs({ value, onChange, labelPath }) {
    const index = Math.max(0, PERIOD_KEYS.indexOf(value));

    return (
        <div className="relative grid grid-cols-3 rounded-full border border-gray-200 bg-gray-50 p-0.5 dark:border-edge-strong dark:bg-panel-1">
            {/* Thumb meluncur: hanya transform, kurva ease-out kuat, 220ms. */}
            <span
                aria-hidden="true"
                className="absolute inset-y-0.5 left-0.5 w-[calc((100%-4px)/3)] rounded-full bg-white shadow-sm transition-transform duration-[220ms] ease-[cubic-bezier(0.23,1,0.32,1)] motion-reduce:transition-none dark:bg-panel-hover"
                style={{ transform: `translateX(${index * 100}%)` }}
            />
            {PERIOD_KEYS.map((p) => (
                <button
                    key={p}
                    type="button"
                    onClick={() => onChange(p)}
                    aria-pressed={value === p}
                    className={`relative rounded-full px-3.5 py-1 text-[13px] font-medium transition-colors duration-150 ease-out ${value === p
                        ? 'text-gray-900 dark:text-ink-1'
                        : 'text-gray-500 hover:text-gray-900 dark:text-ink-2 dark:hover:text-ink-1'}`}
                >
                    {trans(`${labelPath}.${p}`)}
                </button>
            ))}
        </div>
    );
}

export { PERIOD_KEYS };
