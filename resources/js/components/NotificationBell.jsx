import { useEffect, useRef, useState } from 'react';

export default function NotificationBell({ notifications = [], unreadCount = 0 }) {
    const [open, setOpen] = useState(false);
    const ref = useRef(null);

    useEffect(() => {
        function onClickOutside(e) {
            if (ref.current && !ref.current.contains(e.target)) {
                setOpen(false);
            }
        }
        document.addEventListener('mousedown', onClickOutside);
        return () => document.removeEventListener('mousedown', onClickOutside);
    }, []);

    return (
        <div ref={ref} className="relative">
            <button
                type="button"
                onClick={() => setOpen((v) => !v)}
                className="relative flex h-9 w-9 items-center justify-center rounded-full text-gray-500 dark:text-ink-2 hover:bg-gray-100 dark:hover:bg-panel-hover"
                aria-label={unreadCount > 0 ? `Notifikasi, ${unreadCount} belum dibaca` : 'Notifikasi'}
            >
                {/*
                    Lonceng pejal, senada cakram matahari di ThemeToggle: badan
                    terisi, pelatuknya bergaris. Tanda belum dibaca berupa titik
                    oranye, bukan angka: jumlahnya sudah ada di judul panel, dan
                    titik tidak menutupi bentuk lonceng. Ring seukuran latar
                    header memisahkan titik dari badan lonceng.
                */}
                <svg viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" strokeWidth="1.5" strokeLinejoin="round" strokeLinecap="round" className="h-5 w-5" aria-hidden="true">
                    <path d="M10 5a2 2 0 1 1 4 0a7 7 0 0 1 4 6v3a4 4 0 0 0 2 3h-16a4 4 0 0 0 2-3v-3a7 7 0 0 1 4-6" />
                    <path d="M9.5 20a2.5 2.5 0 0 0 5 0" fill="none" strokeWidth="2" />
                </svg>
                {unreadCount > 0 && (
                    <span className="absolute right-2 top-[7px] h-2 w-2 rounded-full bg-[#f26b21] ring-2 ring-white dark:bg-accent dark:ring-panel-1" aria-hidden="true" />
                )}
            </button>

            {open && (
                <div className="liquid-glass-dense absolute right-0 z-40 mt-2 w-80 overflow-hidden rounded-xl shadow-md">
                    <div className="flex items-center justify-between border-b border-gray-100 dark:border-edge px-4 py-3">
                        <p className="text-sm font-semibold text-gray-900 dark:text-ink-1">Notifikasi</p>
                        <span className="text-xs text-gray-400 dark:text-ink-3">{unreadCount} belum dibaca</span>
                    </div>
                    <ul className="max-h-80 overflow-y-auto">
                        {notifications.map((n) => (
                            <li key={n.id} className="border-b border-gray-50 dark:border-transparent px-4 py-3 last:border-0 hover:bg-gray-50 dark:hover:bg-panel-hover">
                                <div className="flex items-start gap-2">
                                    {n.unread && <span className="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-blue-600 dark:bg-blue-500" />}
                                    <div className={n.unread ? '' : 'ml-3.5'}>
                                        <p className="text-sm text-gray-800 dark:text-ink-1">{n.title}</p>
                                        <p className="mt-0.5 text-xs text-gray-400 dark:text-ink-3">{n.time}</p>
                                    </div>
                                </div>
                            </li>
                        ))}
                        {notifications.length === 0 && (
                            <li className="px-4 py-6 text-center text-sm text-gray-400 dark:text-ink-3">Tidak ada notifikasi.</li>
                        )}
                    </ul>
                </div>
            )}
        </div>
    );
}
