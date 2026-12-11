import { useEffect, useState } from 'react';
import { apiFetch } from '../lib/api';
import useLockBodyScroll from '../lib/useLockBodyScroll';
import { SkeletonBar } from './Spinner';
import Portal from './Portal';
import { CloseIcon } from './Icons';

/**
 * Read-only "My Profile" popup, reused by every role's top nav. Mirrors the
 * "Detail Pengguna" tab from Admin's Kelola Pengguna modal, minus the
 * Edit/Role tabs — lazy-fetches from that role's own /profile endpoint so no
 * page controller needs to embed the full profile shape up front.
 *
 * Tata letak: kepala identitas, lalu tiga kelompok (Akun, Kontak, Organisasi)
 * berupa daftar label-nilai bergaris tipis — bukan lagi satu kotak per isian.
 * Nama dan status tidak diulang di daftar karena sudah ada di kepala; username
 * hanya tampil kalau memang berbeda dari email.
 */
export default function MyProfileModal({ profileUrl, onClose }) {
    useLockBodyScroll();
    const [profile, setProfile] = useState(null);
    const [error, setError] = useState('');

    useEffect(() => {
        apiFetch(profileUrl)
            .then(setProfile)
            .catch((e) => setError(e.message || 'Gagal memuat profil.'));
    }, [profileUrl]);

    return (
        <Portal>
            <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/40 p-4" onClick={onClose}>
                <div
                    className="liquid-glass-dense flex max-h-[90vh] w-full max-w-xl flex-col overflow-hidden rounded-lg shadow-md"
                    onClick={(e) => e.stopPropagation()}
                >
                    <div className="flex items-center justify-between border-b border-gray-200 dark:border-edge px-6 py-3.5">
                        <h2 className="text-base font-semibold text-gray-900 dark:text-ink-1">Profil Saya</h2>
                        <button onClick={onClose} className="rounded-md p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-600 dark:text-ink-3 dark:hover:bg-panel-hover dark:hover:text-ink-1" aria-label="Tutup">
                            <CloseIcon />
                        </button>
                    </div>

                    <div className="overflow-y-auto px-6 py-5">
                        {error && <p className="rounded-md bg-red-50 p-3 text-sm text-red-700 dark:bg-bad-soft dark:text-bad-text">{error}</p>}

                        {!profile && !error && (
                            <div>
                                <div className="flex items-center gap-4">
                                    <SkeletonBar className="h-14 w-14 shrink-0 rounded-full" />
                                    <div className="flex-1">
                                        <SkeletonBar className="h-4 w-40" />
                                        <SkeletonBar className="mt-2 h-3 w-28" />
                                    </div>
                                </div>
                                <div className="mt-6 grid grid-cols-1 gap-x-8 sm:grid-cols-2">
                                    {Array.from({ length: 8 }).map((_, i) => (
                                        <div key={i} className="border-b border-gray-100 py-3 dark:border-edge">
                                            <SkeletonBar className="h-2.5 w-20" />
                                            <SkeletonBar className="mt-2 h-3.5 w-32" />
                                        </div>
                                    ))}
                                </div>
                            </div>
                        )}

                        {profile && (
                            <div>
                                <div className="flex items-center gap-4">
                                    <span className="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-blue-600 text-base font-semibold text-white dark:bg-accent dark:text-panel-0">
                                        {profile.initials}
                                    </span>
                                    <div className="min-w-0 flex-1">
                                        <p className="truncate text-base font-semibold text-gray-900 dark:text-ink-1">{profile.name}</p>
                                        <p className="mt-0.5 truncate text-sm text-gray-500 dark:text-ink-2">{profile.jabatan}</p>
                                    </div>
                                    <span className="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 dark:bg-ok-soft dark:text-ok-text">
                                        <span className="h-1.5 w-1.5 rounded-full bg-emerald-500" />
                                        {profile.status}
                                    </span>
                                </div>
                                {profile.statusReason && (
                                    <p className="mt-3 text-xs text-gray-500 dark:text-ink-3">{profile.statusReason}</p>
                                )}

                                <Group title="Akun">
                                    <Row label="Email korporat" value={profile.email} wide />
                                    {profile.username && profile.username !== profile.email && (
                                        <Row label="Username" value={profile.username} />
                                    )}
                                    <Row label="NPP" value={profile.nip} />
                                    <Row label="Terakhir login" value={profile.lastLogin} />
                                </Group>

                                <Group title="Kontak">
                                    <Row label="Nomor telepon" value={profile.phone} />
                                    <Row label="Alamat" value={profile.address} wide />
                                </Group>

                                <Group title="Organisasi">
                                    <Row label="Departemen" value={profile.departemen} />
                                    <Row label="Divisi" value={profile.divisi} />
                                    <Row label="Proyek" value={profile.proyek} />
                                </Group>

                                <div className="mt-6">
                                    <p className="mb-2 text-xs font-medium text-gray-500 dark:text-ink-3">Role aktif</p>
                                    <div className="flex flex-wrap gap-2">
                                        {profile.roles.map((r) => (
                                            <span key={r} className="rounded-md border border-gray-200 bg-gray-50 px-2.5 py-1 text-xs font-medium text-gray-700 dark:border-edge-strong dark:bg-panel-3 dark:text-ink-1">{r}</span>
                                        ))}
                                        {profile.roles.length === 0 && <span className="text-sm text-gray-500 dark:text-ink-3">Belum ada role.</span>}
                                    </div>
                                </div>
                            </div>
                        )}
                    </div>

                    <div className="flex justify-end border-t border-gray-200 dark:border-edge px-6 py-3">
                        <button onClick={onClose} className="rounded-md border border-gray-300 bg-white px-4 py-1.5 text-sm font-medium text-gray-800 hover:bg-gray-50 dark:border-edge-strong dark:bg-panel-3 dark:text-ink-1 dark:hover:bg-panel-hover">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </Portal>
    );
}

function Group({ title, children }) {
    return (
        <section className="mt-6">
            <h3 className="mb-1 text-xs font-medium text-gray-500 dark:text-ink-3">{title}</h3>
            <dl className="grid grid-cols-1 gap-x-8 sm:grid-cols-2">{children}</dl>
        </section>
    );
}

function Row({ label, value, wide }) {
    return (
        <div className={`min-w-0 border-b border-gray-100 py-2.5 dark:border-edge ${wide ? 'sm:col-span-2' : ''}`}>
            <dt className="text-xs text-gray-500 dark:text-ink-3">{label}</dt>
            <dd className="mt-0.5 break-words text-sm font-medium text-gray-900 dark:text-ink-1">{value || '-'}</dd>
        </div>
    );
}
