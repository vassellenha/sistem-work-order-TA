import CreatedVsResolvedChart from './CreatedVsResolvedChart';
import { t as trans } from '../../lib/i18n';
import SlaDistributionDonut from './SlaDistributionDonut';
import SlaLimitTable from './SlaLimitTable';
import NewTicketModal from '../NewTicketModal';
import PeriodTabs from '../PeriodTabs';
import StatStrip from '../StatStrip';
import { useState } from 'react';

// `statuses`/`label` become the `?statuses=...&label=...` query MyTicketsPage
// reads to pre-filter itself. Built here instead of matching one of
// MyTicketsPage's STATUS_PILLS because "Tiket Aktif" spans several of them at
// once (it mirrors Ticket::ACTIVE_STATUSES, which also folds in "Waiting for
// Approval" — the same overlap the dashboard counts already have).
function cardHref(ticketsUrl, statuses, label) {
    if (!ticketsUrl) return undefined;
    const params = new URLSearchParams({ statuses: statuses.join(','), label });
    return `${ticketsUrl}?${params.toString()}`;
}

export default function RequesterDashboard({ user = {}, stats, chart = [], periods = {}, slaDonut, slaRows = [], catalogUrl, verificatorsUrl, submitUrl, ticketsUrl }) {
    const [period, setPeriod] = useState('month');
    // Cadangan ke prop lama `chart`/`slaDonut` bila `periods` belum terkirim —
    // layar tetap menggambar sesuatu yang benar alih-alih kosong.
    const current = periods[period] ?? { chart, slaDonut };
    const firstName = (user.name ?? '').split(' ')[0];
    const today = new Date().toLocaleDateString('id-ID', { month: 'long', day: 'numeric', year: 'numeric' });

    const active = ['Waiting for Approval', 'Open', 'Assigned', 'In Progress', 'Waiting for Response'];
    const items = [
        {
            key: 'active',
            icon: 'list',
            color: 'blue',
            label: trans('requester.dashboard.active_tickets'),
            value: stats.active.count,
            hint: stats.active.breakdown || trans('requester.dashboard.hint_in_progress'),
            href: cardHref(ticketsUrl, active, trans('requester.dashboard.active_tickets')),
        },
        {
            key: 'awaiting',
            icon: 'clock',
            color: 'amber',
            label: trans('requester.dashboard.awaiting_approval'),
            value: stats.awaitingApproval.count,
            hint: stats.awaitingApproval.breakdown,
            href: cardHref(ticketsUrl, ['Waiting for Approval'], trans('requester.dashboard.awaiting_approval')),
        },
        {
            key: 'needs',
            icon: 'chat',
            color: 'violet',
            label: trans('requester.dashboard.needs_response'),
            value: stats.needsResponse.count,
            hint: stats.needsResponse.count > 0 ? trans('requester.dashboard.hint_waiting_response') : trans('requester.dashboard.hint_all_caught_up'),
            tone: stats.needsResponse.count > 0 ? 'accent' : undefined,
            href: cardHref(ticketsUrl, ['Waiting for Response'], trans('requester.dashboard.needs_response')),
        },
        {
            key: 'resolved',
            icon: 'check',
            color: 'green',
            label: trans('requester.dashboard.resolved'),
            value: stats.resolved.count,
            hint: trans('requester.dashboard.hint_awaiting_confirmation'),
            href: cardHref(ticketsUrl, ['Resolved'], trans('requester.dashboard.resolved')),
        },
        {
            key: 'closed',
            icon: 'archive',
            color: 'gray',
            label: trans('requester.dashboard.closed'),
            value: stats.closed.count,
            hint: trans('requester.dashboard.hint_last_6_months'),
            href: cardHref(ticketsUrl, ['Closed', 'Completed'], trans('requester.dashboard.closed')),
        },
    ];

    return (
        <div className="flex flex-col gap-6">
            <div className="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 className="text-[28px] font-bold leading-tight tracking-[-0.025em] text-gray-900 dark:text-ink-1">{trans('requester.dashboard.greeting', { name: firstName })}</h1>
                    <p className="mt-1 text-sm text-gray-500 dark:text-ink-3">{trans('requester.dashboard.subtitle', { date: today })}</p>
                </div>
                <NewTicketModal catalogUrl={catalogUrl} verificatorsUrl={verificatorsUrl} submitUrl={submitUrl} />
            </div>

            <StatStrip items={items} />

            {/* Strip statistik di atas sengaja TIDAK ikut tersaring — sama
                seperti dashboard Support. Tiket aktif yang dibuat bulan lalu
                tetap tiket aktif hari ini; menyembunyikannya karena tab
                "Minggu" sedang dipilih akan membuat angka di layar berbeda
                dengan kenyataan antrean. Periode hanya menyaring ringkasan. */}
            <section className="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-edge-strong dark:bg-panel-2">
                <div className="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 px-5 py-3 dark:border-edge-strong">
                    <h2 className="text-sm font-semibold text-gray-900 dark:text-ink-1">
                        {trans('requester.dashboard.summary', { period: trans(`requester.dashboard.periods.${period}`) })}
                    </h2>
                    <PeriodTabs value={period} onChange={setPeriod} labelPath="requester.dashboard.periods" />
                </div>
                <div className="grid grid-cols-1 divide-y divide-gray-200 dark:divide-edge-strong lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)] lg:divide-x lg:divide-y-0">
                    <div className="p-5">
                        <CreatedVsResolvedChart data={current.chart} granularity={period} />
                    </div>
                    <div className="p-5">
                        <SlaDistributionDonut donut={current.slaDonut} />
                    </div>
                </div>
            </section>

            <SlaLimitTable rows={slaRows} ticketsUrl={ticketsUrl} />
        </div>
    );
}
