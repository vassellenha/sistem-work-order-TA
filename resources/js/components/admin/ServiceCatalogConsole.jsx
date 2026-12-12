import { useMemo, useState } from 'react';
import ServiceCatalogFormModal from './ServiceCatalogFormModal';
import StatCard from './StatCard';
import ServiceCatalogDetailModal from './ServiceCatalogDetailModal';
import { ALL, Select, SearchableSelect } from './CatalogFilterSelect';
import RowActionMenu from '../RowActionMenu';
import ConfirmDialog from '../ConfirmDialog';
import { apiFetch } from '../../lib/api';
import { t as trans } from '../../lib/i18n';

const ICON_VIEW = 'M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12Z M12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6Z';
const ICON_EDIT = 'M12 20h9 M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z';
const ICON_DUPLICATE = 'M9 9h11v11H9z M5 15H4V4h11v1';
const ICON_DEACTIVATE = 'M12 2v10 M18.4 5.6a8 8 0 1 1-12.8 0';
const ICON_ACTIVATE = 'M9 12l2 2 4-5 M21 12a9 9 0 1 1-9-9';
const ICON_DELETE = 'M3 6h18M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2m3 0-1 14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2L4 6';

export default function ServiceCatalogConsole({ subjects: initialSubjects, issueCategories, services: initialServices, subcategories: initialSubcategories, supportAgents }) {
    const [subjects, setSubjects] = useState(initialSubjects);
    const [services, setServices] = useState(initialServices);
    const [subcategories, setSubcategories] = useState(initialSubcategories);

    const [search, setSearch] = useState('');
    const [layananFilter, setLayananFilter] = useState(ALL);
    const [subcategoryFilter, setSubcategoryFilter] = useState(ALL);
    const [issueFilter, setIssueFilter] = useState(ALL);
    const [approvalFilter, setApprovalFilter] = useState(ALL);
    const [statusFilter, setStatusFilter] = useState(ALL);


    const [modal, setModal] = useState(null); // 'add' | { type: 'edit'|'detail'|'duplicate', subject }
    const [menu, setMenu] = useState(null); // { subject, anchorEl }
    const [confirmDelete, setConfirmDelete] = useState(null);
    const [error, setError] = useState('');
    const layananOptions = useMemo(() => Array.from(new Set(subjects.map((s) => s.layanan))).sort(), [subjects]);
    const subcategoryOptions = useMemo(() => Array.from(new Set(subjects.map((s) => s.subcategory))).sort(), [subjects]);

    const filtered = useMemo(() => {
        const q = search.toLowerCase();
        return subjects.filter((s) => {
            const matchesSearch = q === '' || s.layanan.toLowerCase().includes(q) || s.subcategory.toLowerCase().includes(q) || s.subject.toLowerCase().includes(q);
            const matchesLayanan = layananFilter === ALL || s.layanan === layananFilter;
            const matchesSubcategory = subcategoryFilter === ALL || s.subcategory === subcategoryFilter;
            const matchesIssue = issueFilter === ALL || s.issue_category === issueFilter;
            const matchesApproval = approvalFilter === ALL || (approvalFilter === 'Yes' ? s.requires_approval : !s.requires_approval);
            const matchesStatus = statusFilter === ALL || s.status === statusFilter;
            return matchesSearch && matchesLayanan && matchesSubcategory && matchesIssue && matchesApproval && matchesStatus;
        });
    }, [subjects, search, layananFilter, subcategoryFilter, issueFilter, approvalFilter, statusFilter]);

    function resetFilters() {
        setSearch('');
        setLayananFilter(ALL);
        setSubcategoryFilter(ALL);
        setIssueFilter(ALL);
        setApprovalFilter(ALL);
        setStatusFilter(ALL);
    }

    function upsert(saved) {
        setSubjects((prev) => (prev.some((s) => s.id === saved.id) ? prev.map((s) => (s.id === saved.id ? saved : s)) : [saved, ...prev]));
        if (!services.some((sv) => sv.name === saved.layanan)) {
            setServices((prev) => [...prev, { id: `tmp-${saved.layanan}`, name: saved.layanan }]);
        }
        if (!subcategories.some((sc) => sc.name === saved.subcategory)) {
            setSubcategories((prev) => [...prev, { id: `tmp-${saved.subcategory}`, name: saved.subcategory }]);
        }
        setModal(null);
    }

    function openMenu(e, subject) {
        if (menu?.subject.id === subject.id) {
            setMenu(null);
            return;
        }
        setMenu({ subject, anchorEl: e.currentTarget });
    }

    async function toggleStatus(subject) {
        setMenu(null);
        setError('');
        try {
            const updated = await apiFetch(`/admin/service-catalog/subjects/${subject.id}/toggle`, { method: 'POST' });
            setSubjects((prev) => prev.map((s) => (s.id === updated.id ? updated : s)));
        } catch (e) {
            setError(e.message || trans('admin.catalog.status_failed'));
        }
    }

    async function remove(subject) {
        setMenu(null);
        setError('');
        try {
            await apiFetch(`/admin/service-catalog/subjects/${subject.id}`, { method: 'DELETE' });
            setSubjects((prev) => prev.filter((s) => s.id !== subject.id));
        } catch (e) {
            setError(e.message || trans('admin.catalog.delete_failed'));
        }
    }

    const activeCount = subjects.filter((s) => s.status === 'active').length;
    const approvalCount = subjects.filter((s) => s.requires_approval).length;

    return (
        <div>
            <div className="mb-6 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h1 className="text-3xl font-bold tracking-[-0.025em] text-gray-900 dark:text-ink-1">{trans('admin.catalog.title')}</h1>
                    <p className="mt-1 text-sm text-gray-500 dark:text-ink-2">{trans('admin.catalog.subtitle')}</p>
                </div>
                {(
                    <button onClick={() => setModal('add')} className="shrink-0 rounded-lg bg-blue-700 dark:bg-blue-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-blue-800 dark:hover:bg-blue-400">
                        {trans('admin.catalog.add_service')}
                    </button>
                )}
            </div>

            {error && <p className="mb-4 rounded-lg bg-red-50 dark:bg-bad-soft p-3 text-sm text-red-700 dark:text-bad-text">{error}</p>}

            <div className="mb-6 grid grid-cols-1 sm:grid-cols-2 gap-4 lg:grid-cols-4">
                <StatCard icon="list" label={trans('admin.catalog.stat_total_subject')} value={subjects.length} bg="bg-blue-50 dark:bg-accent-soft" color="text-blue-600 dark:text-accent-text"
                    pressed={statusFilter === ALL && approvalFilter === ALL}
                    onClick={() => { setStatusFilter(ALL); setApprovalFilter(ALL); }} />
                <StatCard icon="check" label={trans('admin.catalog.stat_active')} value={activeCount} bg="bg-emerald-50 dark:bg-ok-soft" color="text-emerald-600 dark:text-ok-text"
                    pressed={statusFilter === 'active'}
                    onClick={() => setStatusFilter(statusFilter === 'active' ? ALL : 'active')} />
                <StatCard icon="shield" label={trans('admin.catalog.stat_needs_approval')} value={approvalCount} bg="bg-amber-50 dark:bg-warn-soft" color="text-amber-600 dark:text-warn-text"
                    pressed={approvalFilter === 'Yes'}
                    onClick={() => setApprovalFilter(approvalFilter === 'Yes' ? ALL : 'Yes')} />
                <StatCard icon="layers" label={trans('admin.catalog.stat_total_service')} value={layananOptions.length} bg="bg-gray-100 dark:bg-panel-3" color="text-gray-600 dark:text-ink-2"
                    onClick={() => document.getElementById('catalog-layanan-filter')?.querySelector('button')?.click()} />
            </div>

            <div className="rounded-2xl border border-gray-200 dark:border-edge-strong bg-white dark:bg-panel-2 shadow-sm">
                <div className="flex flex-col gap-3 border-b border-gray-100 dark:border-edge p-4 lg:flex-row lg:items-center lg:justify-between">
                    <input
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder={trans('admin.catalog.search')}
                        className="w-full max-w-sm rounded-lg border border-gray-200 dark:border-edge-strong px-3 py-2 text-sm focus:border-blue-400 focus:outline-none"
                    />
                    <div className="flex flex-wrap items-center gap-2">
                        <div id="catalog-layanan-filter"><SearchableSelect value={layananFilter} onChange={setLayananFilter} label={trans('admin.catalog.all_service')} options={layananOptions} searchPlaceholder={trans('admin.catalog.search_service')} /></div>
                        <SearchableSelect value={subcategoryFilter} onChange={setSubcategoryFilter} label={trans('admin.catalog.all_subcategory')} options={subcategoryOptions} searchPlaceholder={trans('admin.catalog.search_subcategory')} />
                        <SearchableSelect value={issueFilter} onChange={setIssueFilter} label={trans('admin.catalog.all_issue')} options={issueCategories} searchPlaceholder={trans('admin.catalog.search_issue')} />
                        <Select value={approvalFilter} onChange={setApprovalFilter} label={trans('admin.catalog.all_approval')} options={[['Yes', trans('admin.integration.yes')], ['No', trans('admin.integration.no')]]} />
                        <Select value={statusFilter} onChange={setStatusFilter} label={trans('admin.catalog.all_status')} options={[['active', trans('admin.common.active')], ['inactive', trans('admin.common.inactive')]]} />
                        <button onClick={resetFilters} className="text-sm font-medium text-blue-700 dark:text-accent-text hover:text-blue-800 dark:hover:text-blue-300">{trans('admin.common.reset_filter')}</button>
                    </div>
                </div>
                <p className="px-4 pt-3 text-sm text-gray-400 dark:text-ink-3">{trans('admin.catalog.showing', { shown: filtered.length, total: subjects.length })}</p>

                <div className="overflow-x-auto">
                    <table className="min-w-full divide-y divide-gray-100 dark:divide-transparent text-sm">
                        <thead>
                            <tr className="text-left text-xs font-medium text-gray-400 dark:text-ink-3">
                                <th className="px-4 py-3">{trans('admin.catalog.col_issue')}</th>
                                <th className="px-4 py-3">{trans('admin.catalog.col_service')}</th>
                                <th className="px-4 py-3">{trans('admin.catalog.col_subcategory')}</th>
                                <th className="px-4 py-3">{trans('admin.catalog.col_subject')}</th>
                                <th className="px-4 py-3">{trans('admin.catalog.col_support')}</th>
                                <th className="px-4 py-3">{trans('admin.catalog.col_approval')}</th>
                                <th className="px-4 py-3">{trans('admin.common.status')}</th>
                                <th className="px-4 py-3 text-right">{trans('admin.common.action')}</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-gray-50 dark:divide-transparent">
                            {filtered.map((s) => (
                                <tr key={s.id} className="hover:bg-gray-50 dark:hover:bg-panel-hover dark:even:bg-white/[0.03]">
                                    <td className="px-4 py-3">
                                        <span className="rounded-full bg-gray-100 dark:bg-panel-3 px-2.5 py-1 text-xs font-medium text-gray-600 dark:text-ink-2">{s.issue_category}</span>
                                    </td>
                                    <td className="px-4 py-3 text-gray-700 dark:text-ink-2">{s.layanan}</td>
                                    <td className="px-4 py-3 text-gray-600 dark:text-ink-2">{s.subcategory}</td>
                                    <td className="px-4 py-3 font-medium text-gray-900 dark:text-ink-1">{s.subject}</td>
                                    <td className="whitespace-nowrap px-4 py-3 text-gray-700 dark:text-ink-2">
                                        {s.it_name ?? '—'}
                                    </td>
                                    <td className="px-4 py-3 text-gray-600 dark:text-ink-2">{s.requires_approval ? trans('admin.integration.yes') : trans('admin.integration.no')}</td>
                                    <td className="px-4 py-3">
                                        <span className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium ${s.status === 'active' ? 'bg-emerald-50 dark:bg-ok-soft text-emerald-700 dark:text-ok-text' : 'bg-gray-100 dark:bg-panel-3 text-gray-500 dark:text-ink-2'}`}>
                                            <span className={`h-1.5 w-1.5 rounded-full ${s.status === 'active' ? 'bg-emerald-500' : 'bg-gray-400'}`} />
                                            {s.status === 'active' ? trans('admin.common.active') : trans('admin.common.inactive')}
                                        </span>
                                    </td>
                                    <td className="px-4 py-3 text-right">
                                        <button onClick={(e) => openMenu(e, s)} className="rounded-full border border-gray-200 dark:border-edge-strong px-2.5 py-1 text-gray-500 dark:text-ink-2 hover:bg-gray-100 dark:hover:bg-panel-hover">
                                            •••
                                        </button>
                                    </td>
                                </tr>
                            ))}
                            {filtered.length === 0 && (
                                <tr>
                                    <td colSpan={8} className="px-4 py-10 text-center text-sm text-gray-400 dark:text-ink-3">{trans('admin.catalog.empty')}</td>
                                </tr>
                            )}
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
                        { label: 'Lihat detail', icon: ICON_VIEW, onClick: () => setModal({ type: 'detail', subject: menu.subject }) },
                        { label: 'Edit', icon: ICON_EDIT, onClick: () => setModal({ type: 'edit', subject: menu.subject }) },
                        { label: 'Duplikat', icon: ICON_DUPLICATE, onClick: () => setModal({ type: 'edit', subject: { ...menu.subject, id: undefined, __duplicate: true } }) },
                        {
                            label: menu.subject.status === 'active' ? trans('admin.common.deactivate') : trans('admin.common.activate'),
                            icon: menu.subject.status === 'active' ? ICON_DEACTIVATE : ICON_ACTIVATE,
                            onClick: () => toggleStatus(menu.subject),
                        },
                        { label: 'Hapus', icon: ICON_DELETE, tone: 'danger', divider: true, onClick: () => setConfirmDelete(menu.subject) },
                    ]}
                />
            )}
            {confirmDelete && (
                <ConfirmDialog
                    title={`Hapus subject ${confirmDelete.subject}?`}
                    body="Subject ini akan dihapus permanen dari katalog."
                    confirmLabel="Hapus subject"
                    onCancel={() => setConfirmDelete(null)}
                    onConfirm={() => { const x = confirmDelete; setConfirmDelete(null); remove(x); }}
                />
            )}

            {(modal === 'add' || modal?.type === 'edit') && (
                <ServiceCatalogFormModal
                    subject={modal?.subject}
                    services={services}
                    subcategories={subcategories}
                    supportAgents={supportAgents}
                    onClose={() => setModal(null)}
                    onSaved={upsert}
                />
            )}
            {modal?.type === 'detail' && (
                <ServiceCatalogDetailModal subject={modal.subject} onClose={() => setModal(null)} />
            )}
        </div>
    );
}


