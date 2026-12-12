import { useEffect, useRef, useState } from 'react';
import ThemeToggle from '../ThemeToggle';
import { t as trans } from '../../lib/i18n';
import { apiFetch } from '../../lib/api';
import MyProfileModal from '../MyProfileModal';
import LogoutButton from '../LogoutButton';

const ICON_STYLES = {
    ticket_created: { bg: 'bg-blue-50 dark:bg-accent-soft', color: 'text-blue-700 dark:text-accent-text' },
    ticket_reopened: { bg: 'bg-rose-100', color: 'text-rose-700' },
    ticket_closed: { bg: 'bg-emerald-50 dark:bg-ok-soft', color: 'text-emerald-600 dark:text-ok-text' },
    sla_warning: { bg: 'bg-amber-50 dark:bg-warn-soft', color: 'text-amber-600 dark:text-warn-text' },
    sla_breach: { bg: 'bg-red-50 dark:bg-bad-soft', color: 'text-red-600 dark:text-bad-text' },
    ticket_approved: { bg: 'bg-emerald-50 dark:bg-ok-soft', color: 'text-emerald-600 dark:text-ok-text' },
    ticket_rejected: { bg: 'bg-red-50 dark:bg-bad-soft', color: 'text-red-600 dark:text-bad-text' },
};

export default function RequesterTopNav({ notifications = [], unreadCount: unreadFromServer = 0, allNotificationsUrl, user = {}, ticketsUrl = '/', markAllReadUrl, profileUrl }) {
    const [items, setItems] = useState(notifications);
    const [notifOpen, setNotifOpen] = useState(false);
    const [profileOpen, setProfileOpen] = useState(false);
    const [profileModalOpen, setProfileModalOpen] = useState(false);
    const ref = useRef(null);

    useEffect(() => {
        function onClickOutside(e) {
            if (ref.current && !ref.current.contains(e.target)) {
                setNotifOpen(false);
                setProfileOpen(false);
            }
        }
        document.addEventListener('mousedown', onClickOutside);
        return () => document.removeEventListener('mousedown', onClickOutside);
    }, []);

    // Dihitung server dari SELURUH notifikasi, bukan dari `items` yang
    // dibatasi 20 terbaru — daftar boleh pendek, angkanya tidak boleh ikut terpotong.
    const [unreadCount, setUnreadCount] = useState(unreadFromServer);

    async function markAllRead() {
        setItems((prev) => prev.map((n) => ({ ...n, unread: false })));
        setUnreadCount(0);
        try {
            await apiFetch(markAllReadUrl, { method: 'POST', body: JSON.stringify({}) });
        } catch {
            // Best-effort — the bell already reflects "read" locally.
        }
    }

    async function openNotification(n) {
        setItems((prev) => prev.map((it) => (it.id === n.id ? { ...it, unread: false } : it)));
        if (n.unread) {
            setUnreadCount((c) => Math.max(0, c - 1));
        }
        if (n.unread && n.markReadUrl) {
            apiFetch(n.markReadUrl, { method: 'POST', body: JSON.stringify({}) }).catch(() => {});
        }
        window.location.href = n.href ?? ticketsUrl;
    }

    return (
        <div ref={ref} className="flex items-center gap-2">
            <ThemeToggle />
            <div className="relative">
                <button
                    type="button"
                    onClick={() => {
                        setNotifOpen((v) => !v);
                        setProfileOpen(false);
                    }}
                    aria-label={unreadCount > 0 ? `${trans('common.notifications.title')}, ${unreadCount}` : trans('common.notifications.title')}
                    className={`relative flex h-9 w-9 items-center justify-center rounded-full text-gray-500 dark:text-ink-2 hover:bg-gray-100 dark:hover:bg-panel-hover ${notifOpen ? 'bg-gray-100 dark:bg-panel-3' : ''}`}
                >
                    {/* Lonceng pejal, senada cakram matahari di ThemeToggle. Tanda belum
                        dibaca berupa titik oranye (jumlahnya ada di judul panel); ring
                        seukuran latar header memisahkannya dari badan lonceng. */}
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" strokeWidth="1.5" strokeLinejoin="round" strokeLinecap="round" aria-hidden="true">
                        <path d="M10 5a2 2 0 1 1 4 0a7 7 0 0 1 4 6v3a4 4 0 0 0 2 3h-16a4 4 0 0 0 2-3v-3a7 7 0 0 1 4-6" />
                        <path d="M9.5 20a2.5 2.5 0 0 0 5 0" fill="none" strokeWidth="2" />
                    </svg>
                    {unreadCount > 0 && (
                        <span className="absolute right-2 top-[7px] h-2 w-2 rounded-full bg-[#f26b21] ring-2 ring-white dark:bg-accent dark:ring-panel-1" aria-hidden="true" />
                    )}
                </button>

                {notifOpen && (
                    <div className="absolute right-0 top-12 z-50 w-[366px] overflow-hidden rounded-lg border border-gray-200 dark:border-edge-strong bg-white dark:bg-panel-2 shadow-md">
                        <div className="flex items-center justify-between border-b border-gray-100 dark:border-edge px-4 py-3.5">
                            <span className="text-sm font-semibold text-gray-900 dark:text-ink-1">{trans('common.notifications.title')}</span>
                            <button onClick={markAllRead} className="text-[11px] font-semibold text-blue-600 dark:text-accent-text hover:text-blue-800 dark:hover:text-blue-300">
                                {trans('common.notifications.mark_all')}
                            </button>
                        </div>
                        <div className="max-h-[348px] overflow-y-auto">
                            {items.map((n) => {
                                const style = ICON_STYLES[n.type] ?? ICON_STYLES.ticket_created;
                                return (
                                    <button
                                        key={n.id}
                                        onClick={() => openNotification(n)}
                                        className={`flex w-full items-start gap-2.5 border-b border-gray-50 dark:border-transparent px-4 py-3 text-left last:border-0 hover:bg-blue-50/60 dark:hover:bg-panel-hover ${n.unread ? 'bg-blue-50/50 dark:bg-accent-soft' : 'bg-white dark:bg-panel-2'}`}
                                    >
                                        <span className={`flex h-8 w-8 shrink-0 items-center justify-center rounded-md ${style.bg} ${style.color}`}>
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"><path d={n.icon} /></svg>
                                        </span>
                                        <span className="min-w-0 flex-1 space-y-0.5">
                                            <span className="block text-[12.5px] leading-snug text-gray-800 dark:text-ink-1">{n.text}</span>
                                            <span className="block text-[11px] text-gray-400 dark:text-ink-3">{n.time}</span>
                                        </span>
                                        {n.unread && <span className="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-blue-600 dark:bg-blue-500" />}
                                    </button>
                                );
                            })}
                            {items.length === 0 && <p className="px-4 py-8 text-center text-sm text-gray-400 dark:text-ink-3">{trans('common.notifications.empty')}</p>}
                        </div>
                        {allNotificationsUrl && (
                            <a
                                href={allNotificationsUrl}
                                className="block border-t border-gray-100 dark:border-edge px-4 py-2.5 text-center text-[12.5px] font-semibold text-blue-700 dark:text-accent-text hover:bg-blue-50 dark:hover:bg-panel-hover"
                            >
                                {trans('common.notifications.see_all')}
                            </a>
                        )}
                    </div>
                )}
            </div>

            <div className="relative">
                <button
                    type="button"
                    onClick={() => {
                        setProfileOpen((v) => !v);
                        setNotifOpen(false);
                    }}
                    className={`flex items-center gap-2.5 rounded-md px-1.5 py-1 hover:bg-gray-100 dark:hover:bg-panel-hover ${profileOpen ? 'bg-gray-100 dark:bg-panel-3' : ''}`}
                >
                    <span className="flex h-[34px] w-[34px] shrink-0 items-center justify-center rounded-full bg-blue-100 dark:bg-accent-soft text-xs font-semibold text-blue-700 dark:text-accent-text">
                        {user.initials ?? 'U'}
                    </span>
                    <span className="hidden text-left leading-tight sm:block">
                        <span className="block text-[13px] font-semibold text-gray-900 dark:text-ink-1">{user.name ?? 'User'}</span>
                        <span className="block text-[11px] text-gray-400 dark:text-ink-3">{user.title ?? ''}</span>
                    </span>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" className={`text-gray-400 dark:text-ink-3 transition-transform duration-200 ease-out ${profileOpen ? 'rotate-180' : ''}`}><path d="m6 9 6 6 6-6"/></svg>
                </button>

                {profileOpen && (
                    <div className="enter-pop absolute right-0 top-[54px] z-50 w-[290px] origin-top-right overflow-hidden rounded-2xl border border-gray-200 dark:border-edge-strong bg-white dark:bg-panel-2 p-1.5 shadow-md">
                        <div className="mb-1.5 flex items-center gap-2.5 border-b border-gray-50 dark:border-edge px-3 py-2.5">
                            <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-blue-100 dark:bg-accent-soft text-sm font-semibold text-blue-700 dark:text-accent-text">
                                {user.initials ?? 'U'}
                            </span>
                            <span className="min-w-0">
                                <span className="block truncate text-[13px] font-semibold text-gray-900 dark:text-ink-1">{user.name ?? 'User'}</span>
                                <span className="block truncate text-[11px] text-gray-400 dark:text-ink-3">{user.title ?? ''}</span>
                            </span>
                        </div>
                        <button
                            type="button"
                            onClick={() => {
                                setProfileModalOpen(true);
                                setProfileOpen(false);
                            }}
                            className="flex w-full items-center gap-2.5 rounded-md px-3 py-2.5 text-left text-[13px] font-medium text-gray-700 dark:text-ink-2 hover:bg-gray-50 dark:hover:bg-panel-hover dark:even:bg-white/[0.03] hover:text-gray-900 dark:hover:text-ink-1"
                        >
                            Profil Saya
                        </button>
                        <a href={ticketsUrl} className="flex items-center gap-2.5 rounded-md px-3 py-2.5 text-[13px] font-medium text-gray-700 dark:text-ink-2 hover:bg-gray-50 dark:hover:bg-panel-hover dark:even:bg-white/[0.03] hover:text-gray-900 dark:hover:text-ink-1">
                            Tiket Saya
                        </a>
                        <div className="mt-1.5 border-t border-gray-50 dark:border-edge pt-1.5">
                            <LogoutButton />
                        </div>
                    </div>
                )}
            </div>

            {profileModalOpen && <MyProfileModal profileUrl={profileUrl} onClose={() => setProfileModalOpen(false)} />}
        </div>
    );
}
