import { t as trans } from './i18n';

/**
 * Layar persetujuan dipakai dua desk: Verificator (tahap verifikasi) dan
 * Approver (tahap persetujuan). Layout approver menandai desk yang aktif lewat
 * atribut `data-approval-stage` pada <body>.
 */
export function approvalStage() {
    if (typeof document === 'undefined') return 'approval';

    return document.body?.dataset?.approvalStage === 'verification' ? 'verification' : 'approval';
}

/**
 * Terjemahan untuk layar persetujuan. Pada desk Verificator, kunci
 * `approver.verification.<key>` dipakai bila ada, selain itu jatuh ke
 * `approver.<key>` yang sama dengan desk Approver.
 */
export function st(key, replacements = {}) {
    const base = trans(`approver.${key}`, replacements);

    return approvalStage() === 'verification'
        ? trans(`approver.verification.${key}`, replacements, base)
        : base;
}
