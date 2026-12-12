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
    return (
        <div className="flex gap-0.5 rounded-full border border-gray-200 bg-gray-50 p-0.5 dark:border-edge-strong dark:bg-panel-1">
            {PERIOD_KEYS.map((p) => (
                <button
                    key={p}
                    type="button"
                    onClick={() => onChange(p)}
                    aria-pressed={value === p}
                    className={`rounded-full px-3.5 py-1 text-[13px] font-medium ${value === p
                        ? 'bg-white text-gray-900 shadow-sm dark:bg-panel-hover dark:text-ink-1'
                        : 'text-gray-500 hover:text-gray-900 dark:text-ink-2 dark:hover:text-ink-1'}`}
                >
                    {trans(`${labelPath}.${p}`)}
                </button>
            ))}
        </div>
    );
}

export { PERIOD_KEYS };
