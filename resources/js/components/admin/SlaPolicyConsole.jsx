import { useMemo, useState } from 'react';
import SlaPolicyModal from './SlaPolicyModal';
import StatCard from './StatCard';
import RowActionMenu from '../RowActionMenu';
import ConfirmDialog from '../ConfirmDialog';
import { PriorityBadge } from '../StatusBadge';
import { apiFetch } from '../../lib/api';
import { t as trans } from '../../lib/i18n';
import useLockBodyScroll from '../../lib/useLockBodyScroll';
import { CloseIcon } from '../Icons';

// Always "Jam" — switching between Menit/Jam/Hari depending on how evenly a
// value divides is exactly the inconsistency admins found confusing.
function formatMinutes(minutes) {
    const hours = minutes / 60;
    return `${Number.isInteger(hours) ? hours : hours.toFixed(1)} Jam`;
}

const ICON_VIEW = 'M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12Z M12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6Z';
const ICON_EDIT = 'M12 20h9 M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z';
const ICON_DUPLICATE = 'M9 9h11v11H9z M5 15H4V4h11v1';
const ICON_DEACTIVATE = 'M12 2v10 M18.4 5.6a8 8 0 1 1-12.8 0';
const ICON_ACTIVATE = 'M9 12l2 2 4-5 M21 12a9 9 0 1 1-9-9';
const ICON_DELETE = 'M3 6h18M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2m3 0-1 14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2L4 6';

export default function SlaPolicyConsole({ policies: initialPolicies, ticketSlaBreakdown }) {
    const [policies, setPolicies] = useState(initialPolicies);
    const [modal, setModal] = useState(null); // 'add' | { type: 'edit', policy } | { type: 'detail', policy }
    const [menu, setMenu] = useState(null); // { policy, anchorEl }
    const [confirmDelete, setConfirmDelete] = useState(null);
    const [error, setError] = useState('');
    const [onlyActive, setOnlyActive] = useState(false);

    const activeCount = useMemo(() => policies.filter((p) => p.status === 'active').length, [policies]);

    function openMenu(e, policy) {
        if (menu?.policy.id === policy.id) {
            setMenu(null);
            return;
        }
        setMenu({ policy, anchorEl: e.currentTarget });
    }

    function upsertPolicy(saved) {
        setPolicies((prev) => {
            const exists = prev.some((p) => p.id === saved.id);
            return exists ? prev.map((p) => (p.id === saved.id ? saved : p)) : [...prev, saved];
        });
        setModal(null);
    }

    async function toggleStatus(policy) {
        setMenu(null);
        setError('');
        try {
            const updated = await apiFetch(`/admin/sla-policies/${policy.id}/toggle`, { method: 'POST' });
            setPolicies((prev) => prev.map((p) => (p.id === updated.id ? updated : p)));
        } catch (e) {
            setError(e.message || trans('admin.sla.status_failed'));
        }
    }

    /**
     * Menghapus SLA Policy.
     *
     * Server yang memutuskan boleh atau tidak — kalau masih ada tiket yang
     * memakainya, permintaannya ditolak beserta jumlah tiketnya, dan pesan itu
     * ditampilkan apa adanya. Menghitungnya di sini akan menebak: layar ini
     * hanya memegang daftar policy, bukan tiket.
     */
    async function removePolicy(policy) {
        setMenu(null);
        setError('');
        try {
            await apiFetch(`/admin/sla-policies/${policy.id}`, { method: 'DELETE' });
            setPolicies((prev) => prev.filter((p) => p.id !== policy.id));
        } catch (e) {
            setError(e.message || trans('admin.sla.delete_failed'));
        }
    }

    return (
        <div>
            <div className="mb-6 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h1 className="text-3xl font-bold tracking-[-0.025em] text-gray-900 dark:text-ink-1">{trans('admin.sla.title')}</h1>
                    <p className="mt-1 text-sm text-gray-500 dark:text-ink-2">{trans('admin.sla.subtitle')}</p>
                </div>
                <button onClick={() => setModal('add')} className="shrink-0 rounded-lg bg-blue-700 dark:bg-blue-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-blue-800 dark:hover:bg-blue-400">
                    {trans('admin.sla.add_policy')}
                </button>
            </div>

            {error && <p className="mb-4 rounded-lg bg-red-50 dark:bg-bad-soft p-3 text-sm text-red-700 dark:text-bad-text">{error}</p>}

            <div className="mb-6 grid grid-cols-1 sm:grid-cols-2 gap-4 lg:grid-cols-4">
                <StatCard icon="clock" label={trans('admin.sla.stat_policy_active')} value={activeCount} bg="bg-blue-50 dark:bg-accent-soft" color="text-blue-600 dark:text-accent-text"
                    pressed={onlyActive} onClick={() => setOnlyActive((v) => !v)} />
                <StatCard icon="check" label={trans('admin.sla.stat_within')} value={`${ticketSlaBreakdown[0]?.percent ?? 0}%`} bg="bg-emerald-50 dark:bg-ok-soft" color="text-emerald-600 dark:text-ok-text" href="/admin/ticket-management?sla=ontrack" />
                <StatCard icon="alert" label={trans('admin.sla.stat_warning')} value={`${ticketSlaBreakdown[1]?.percent ?? 0}%`} bg="bg-amber-50 dark:bg-warn-soft" color="text-amber-600 dark:text-warn-text" href="/admin/ticket-management?sla=warning" />
                <StatCard icon="xcircle" label={trans('admin.sla.stat_breach')} value={`${ticketSlaBreakdown[2]?.percent ?? 0}%`} bg="bg-red-50 dark:bg-bad-soft" color="text-red-600 dark:text-bad-text" href="/admin/ticket-management?sla=breach" />
            </div>

            <div className="overflow-hidden rounded-2xl border border-gray-200 dark:border-edge-strong bg-white dark:bg-panel-2 shadow-sm">
                <div className="overflow-x-auto">
                    <table className="min-w-full divide-y divide-gray-100 dark:divide-transparent text-sm">
                        <thead>
                            <tr className="bg-gray-50 dark:bg-panel-3 text-left text-xs font-medium text-gray-400 dark:text-ink-3">
                                <th className="px-5 py-3">{trans('admin.sla.col_name')}</th>
                                <th className="px-5 py-3">{trans('admin.sla.col_priority')}</th>
                                <th className="px-5 py-3">{trans('admin.sla.col_response')}</th>
                                <th className="px-5 py-3">{trans('admin.sla.col_resolution')}</th>
                                <th className="px-5 py-3">{trans('admin.sla.col_warning')}</th>
                                <th className="px-5 py-3">{trans('admin.common.status')}</th>
                                <th className="px-5 py-3 text-right">{trans('admin.common.action')}</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-gray-50 dark:divide-transparent">
                            {(onlyActive ? policies.filter((p) => p.status === 'active') : policies).map((p) => (
                                <tr key={p.id} className="hover:bg-gray-50 dark:hover:bg-panel-hover dark:even:bg-white/[0.03]">
                                    <td className="px-5 py-3 font-semibold text-gray-900 dark:text-ink-1">{p.policy_name}</td>
                                    <td className="px-5 py-3">
                                        <PriorityBadge priority={p.priority} />
                                    </td>
                                    <td className="px-5 py-3 text-gray-600 dark:text-ink-2">{formatMinutes(p.response_time_minutes)}</td>
                                    <td className="px-5 py-3 text-gray-600 dark:text-ink-2">{formatMinutes(p.resolution_time_minutes)}</td>
                                    <td className="px-5 py-3 text-gray-600 dark:text-ink-2">{p.warning_threshold_percent}%</td>
                                    <td className="px-5 py-3">
                                        <span className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium ${p.status === 'active' ? 'bg-emerald-50 dark:bg-ok-soft text-emerald-700 dark:text-ok-text' : 'bg-gray-100 dark:bg-panel-3 text-gray-500 dark:text-ink-2'}`}>
                                            <span className={`h-1.5 w-1.5 rounded-full ${p.status === 'active' ? 'bg-emerald-500' : 'bg-gray-400'}`} />
                                            {p.status === 'active' ? trans('admin.common.active') : trans('admin.common.inactive')}
                                        </span>
                                    </td>
                                    <td className="px-5 py-3 text-right">
                                        <button onClick={(e) => openMenu(e, p)} className="rounded-full border border-gray-200 dark:border-edge-strong px-2.5 py-1 text-gray-500 dark:text-ink-2 hover:bg-gray-100 dark:hover:bg-panel-hover">
                                            •••
                                        </button>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>

            {menu && (
                <RowActionMenu
                    anchorEl={menu.anchorEl}
                    onClose={() => setMenu(null)}
                    width={176}
                    items={[
                        { label: 'Lihat detail', icon: ICON_VIEW, onClick: () => setModal({ type: 'detail', policy: menu.policy }) },
                        { label: 'Edit', icon: ICON_EDIT, onClick: () => setModal({ type: 'edit', policy: menu.policy }) },
                        {
                            label: menu.policy.status === 'active' ? trans('admin.common.deactivate') : trans('admin.common.activate'),
                            icon: menu.policy.status === 'active' ? ICON_DEACTIVATE : ICON_ACTIVATE,
                            onClick: () => toggleStatus(menu.policy),
                        },
                        { label: trans('admin.sla.delete'), icon: ICON_DELETE, tone: 'danger', divider: true, onClick: () => setConfirmDelete(menu.policy) },
                    ]}
                />
            )}
            {confirmDelete && (
                <ConfirmDialog
                    title={`Hapus SLA policy ${confirmDelete.policy_name}?`}
                    body="Policy ini akan dihapus permanen."
                    confirmLabel="Hapus policy"
                    onCancel={() => setConfirmDelete(null)}
                    onConfirm={() => { const p = confirmDelete; setConfirmDelete(null); removePolicy(p); }}
                />
            )}

            <div className="mt-6 flex items-start gap-2 rounded-lg bg-blue-50 dark:bg-accent-soft p-4 text-sm text-blue-900 dark:text-accent-text">
                <span className="mt-0.5 h-full w-1 shrink-0 rounded bg-blue-600 dark:bg-blue-500" />
                <p>
                    <strong className="block">{trans('admin.sla.how_calculated')}</strong>
                    {trans('admin.sla.how_body')}
                </p>
            </div>

            {(modal === 'add' || modal?.type === 'edit') && (
                <SlaPolicyModal
                    policy={modal?.policy}
                    onClose={() => setModal(null)}
                    onSaved={upsertPolicy}
                    existingPriorities={Array.from(new Set(policies.map((p) => p.priority).filter(Boolean)))}
                />
            )}
            {modal?.type === 'detail' && (
                <PolicyDetailModal policy={modal.policy} onClose={() => setModal(null)} />
            )}
        </div>
    );
}



function PolicyDetailModal({ policy, onClose }) {
    useLockBodyScroll();
    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/40 p-4" onClick={onClose}>
            <div className="liquid-glass-dense w-full max-w-md overflow-hidden rounded-lg shadow-md" onClick={(e) => e.stopPropagation()}>
                <div className="flex items-start justify-between border-b border-gray-100 dark:border-edge px-6 py-4">
                    <div>
                        <h2 className="text-lg font-semibold text-gray-900 dark:text-ink-1">{trans('admin.sla.detail_title')}</h2>
                        <p className="mt-0.5 text-sm text-gray-500 dark:text-ink-2">{policy.policy_name}</p>
                    </div>
                    <button onClick={onClose} className="rounded-full p-1.5 text-gray-400 dark:text-ink-3 hover:bg-gray-100 dark:hover:bg-panel-hover hover:text-gray-600" aria-label="Tutup"><CloseIcon /></button>
                </div>
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4 px-6 py-5 text-sm">
                    <Detail label={trans('admin.sla.col_priority')} value={policy.priority} />
                    <Detail label={trans('admin.sla.col_response')} value={formatMinutes(policy.response_time_minutes)} />
                    <Detail label={trans('admin.sla.col_resolution')} value={formatMinutes(policy.resolution_time_minutes)} />
                    <Detail label={trans('admin.sla.warning_threshold')} value={`${policy.warning_threshold_percent}%`} />
                    <Detail label={trans('admin.common.status')} value={policy.status === 'active' ? trans('admin.common.active') : trans('admin.common.inactive')} />
                </div>
                <div className="flex justify-end border-t border-gray-100 dark:border-edge px-6 py-4">
                    <button onClick={onClose} className="rounded-lg bg-blue-700 dark:bg-blue-500 px-5 py-2 text-sm font-medium text-white hover:bg-blue-800 dark:hover:bg-blue-400">{trans('admin.common.close')}</button>
                </div>
            </div>
        </div>
    );
}

function Detail({ label, value }) {
    return (
        <div className="rounded-lg bg-gray-50 dark:bg-panel-3 p-3">
            <p className="text-xs font-medium text-gray-400 dark:text-ink-3">{label}</p>
            <p className="mt-1 text-sm font-medium text-gray-900 dark:text-ink-1">{value}</p>
        </div>
    );
}
