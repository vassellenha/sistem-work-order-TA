import { useState } from 'react';
import Modal, { ModalFooter, ModalHeader } from './Modal';
import SelectMenu from '../SelectMenu';
import { apiFetch } from '../../lib/api';
import { t as trans } from '../../lib/i18n';

const ISSUE_CATEGORIES = ['Incident', 'Service Request', 'Access Request'];

export default function ServiceCatalogFormModal({ subject, supportAgents, onClose, onSaved }) {
    const isEdit = !!subject && !subject.__duplicate;
    const [form, setForm] = useState({
        issue_category: subject?.issue_category ?? 'Incident',
        layanan: subject?.layanan ?? '',
        subcategory: subject?.subcategory ?? '',
        subject: subject?.subject ?? '',
        requires_approval: subject ? String(subject.requires_approval) : 'false',
        it_agent_id: subject?.it_agent_id ?? '',
        status: subject?.status ?? 'active',
    });
    const [error, setError] = useState('');
    const [saving, setSaving] = useState(false);

    function set(key, value) {
        setForm((prev) => ({ ...prev, [key]: value }));
    }

    // PIC Support IT yang menerima tiket Subject ini. Wajib diisi.
    const itAgents = supportAgents.filter((a) => a.type === 'it');

    async function save() {
        setError('');
        setSaving(true);
        try {
            const basePayload = {
                issue_category: form.issue_category,
                layanan: form.layanan,
                subcategory: form.subcategory,
                subject: form.subject,
                requires_approval: form.requires_approval === 'true',
                it_agent_id: form.it_agent_id ? Number(form.it_agent_id) : null,
                status: form.status,
            };

            let saved;
            if (isEdit) {
                saved = await apiFetch(`/admin/service-catalog/subjects/${subject.id}`, { method: 'PUT', body: JSON.stringify(basePayload) });
                if (saved.it_agent_id !== basePayload.it_agent_id) {
                    saved = await apiFetch(`/admin/service-catalog/subjects/${subject.id}/support`, {
                        method: 'PATCH',
                        body: JSON.stringify({ it_agent_id: basePayload.it_agent_id }),
                    });
                }
            } else {
                saved = await apiFetch('/admin/service-catalog/subjects', { method: 'POST', body: JSON.stringify(basePayload) });
            }
            onSaved(saved);
        } catch (e) {
            setError(e.message || trans('admin.catalog.save_failed'));
        } finally {
            setSaving(false);
        }
    }

    return (
        <Modal onClose={onClose} maxWidth="max-w-lg">
            <ModalHeader
                title={isEdit ? trans('admin.catalog.edit_title') : trans('admin.catalog.add_title')}
                subtitle={trans('admin.catalog.form_subtitle')}
                onClose={onClose}
            />

            <div className="space-y-4 overflow-y-auto px-6 py-5">
                {error && <p className="rounded-lg bg-red-50 dark:bg-bad-soft p-3 text-sm text-red-700 dark:text-bad-text">{error}</p>}

                <Field label={trans('admin.catalog.col_issue')}>
                    <SelectMenu value={form.issue_category} onChange={(v) => set('issue_category', v)} options={ISSUE_CATEGORIES.map((c) => ({ value: c, label: c }))} />
                </Field>

                <Field label={trans('admin.catalog.col_service')}>
                    <input value={form.layanan} onChange={(e) => set('layanan', e.target.value)} placeholder={trans('admin.catalog.service_hint')} className="w-full rounded-lg border border-gray-200 dark:border-edge-strong bg-gray-50 dark:bg-panel-3 px-3 py-2.5 text-sm focus:border-blue-400 focus:bg-white dark:focus:bg-panel-hover focus:outline-none" />
                </Field>

                <Field label={trans('admin.catalog.col_subcategory')}>
                    <input value={form.subcategory} onChange={(e) => set('subcategory', e.target.value)} placeholder={trans('admin.catalog.subject_hint')} className="w-full rounded-lg border border-gray-200 dark:border-edge-strong bg-gray-50 dark:bg-panel-3 px-3 py-2.5 text-sm focus:border-blue-400 focus:bg-white dark:focus:bg-panel-hover focus:outline-none" />
                </Field>

                <Field label={trans('admin.catalog.col_subject')}>
                    <input value={form.subject} onChange={(e) => set('subject', e.target.value)} placeholder={trans('admin.catalog.subcategory_hint')} className="w-full rounded-lg border border-gray-200 dark:border-edge-strong bg-gray-50 dark:bg-panel-3 px-3 py-2.5 text-sm focus:border-blue-400 focus:bg-white dark:focus:bg-panel-hover focus:outline-none" />
                </Field>

                <Field label={trans('admin.catalog.requires_approval')}>
                    <SelectMenu
                        value={form.requires_approval}
                        onChange={(v) => set('requires_approval', v)}
                        options={[{ value: 'false', label: trans('admin.integration.no') }, { value: 'true', label: trans('admin.integration.yes') }]}
                    />
                </Field>

                <Field label={trans('admin.catalog.support_it')}>
                    <SelectMenu
                        searchable
                        value={String(form.it_agent_id ?? '')}
                        onChange={(v) => set('it_agent_id', v)}
                        options={[{ value: '', label: 'Pilih...' }, ...itAgents.map((a) => ({ value: String(a.id), label: a.name }))]}
                    />
                </Field>

                <Field label={trans('admin.common.status')}>
                    <SelectMenu
                        value={form.status}
                        onChange={(v) => set('status', v)}
                        options={[{ value: 'active', label: trans('admin.common.active') }, { value: 'inactive', label: trans('admin.common.inactive') }]}
                    />
                </Field>
            </div>

            <ModalFooter>
                <button onClick={onClose} className="rounded-lg border border-gray-200 dark:border-edge-strong px-5 py-2 text-sm font-medium text-blue-700 dark:text-accent-text hover:bg-white dark:hover:bg-panel-hover">{trans('admin.common.cancel')}</button>
                <button onClick={save} disabled={saving || !form.layanan || !form.subcategory || !form.subject || !form.it_agent_id} className="rounded-lg bg-blue-700 dark:bg-blue-500 px-5 py-2 text-sm font-medium text-white hover:bg-blue-800 dark:hover:bg-blue-400 disabled:cursor-not-allowed disabled:opacity-50">
                    {saving ? trans('admin.common.saving') : trans('admin.common.save_changes')}
                </button>
            </ModalFooter>
        </Modal>
    );
}

function Field({ label, children }) {
    return (
        <div>
            <label className="mb-1.5 block text-sm font-medium text-gray-700 dark:text-ink-2">{label}</label>
            {children}
        </div>
    );
}
