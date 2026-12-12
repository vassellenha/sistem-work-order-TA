@extends('layouts.admin')

@section('title', __('admin.dashboard.title'))

@php
    $statIcons = [
        'users' => 'M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z',
        'check' => 'M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z',
        'catalog' => 'M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z',
        'clock' => 'M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
        'doc' => 'M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z',
    ];
    $stats = [
        ['label' => 'Total user', 'value' => $totalUsers, 'icon' => 'users', 'bg' => 'bg-blue-50 dark:bg-accent-soft', 'color' => 'text-blue-600 dark:text-accent-text', 'href' => route('admin.users')],
        ['label' => 'Role aktif', 'value' => $activeRoles, 'icon' => 'check', 'bg' => 'bg-emerald-50 dark:bg-ok-soft', 'color' => 'text-emerald-600 dark:text-ok-text', 'href' => route('admin.users')],
        ['label' => 'Service catalog', 'value' => $serviceCatalogCount, 'icon' => 'catalog', 'bg' => 'bg-amber-50 dark:bg-warn-soft', 'color' => 'text-amber-600 dark:text-warn-text', 'href' => route('admin.service-catalog')],
        ['label' => 'SLA policy aktif', 'value' => $slaPolicyActiveCount, 'icon' => 'clock', 'bg' => 'bg-red-50 dark:bg-bad-soft', 'color' => 'text-red-600 dark:text-bad-text', 'href' => route('admin.sla')],
        ['label' => 'Audit log hari ini', 'value' => $auditLogToday, 'icon' => 'doc', 'bg' => 'bg-gray-100 dark:bg-panel-3', 'color' => 'text-gray-600 dark:text-ink-2', 'href' => route('admin.audit-trail')],
    ];
@endphp

@section('content')
<h1 class="text-3xl font-bold tracking-[-0.025em] text-gray-900 dark:text-ink-1">@lang('admin.dashboard.title')</h1>

{{-- Jumlah kolom mengikuti jumlah kartu (lima). Sebelumnya enam, jadi kolom
     terakhir selalu kosong dan barisnya berhenti sebelum tepi kanan.
     Kalau kartunya bertambah/berkurang, angka di sini ikut disesuaikan. --}}
<div class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
    @foreach ($stats as $s)
        <a href="{{ $s['href'] }}" class="rounded-2xl border border-gray-200 dark:border-edge-strong bg-white dark:bg-panel-2 p-5 shadow-sm transition-shadow hover:shadow-md hover:border-blue-200 dark:hover:border-accent-text">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl {{ $s['bg'] }} {{ $s['color'] }}">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $statIcons[$s['icon']] }}" /></svg>
            </span>
            <p class="mt-3 text-2xl font-semibold tabular-nums text-gray-900 dark:text-ink-1">{{ number_format($s['value'], 0, ',', '.') }}</p>
            <p class="text-xs font-medium text-gray-400 dark:text-ink-3">{{ $s['label'] }}</p>
        </a>
    @endforeach
</div>

<div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="rounded-2xl border border-gray-200 dark:border-edge-strong bg-white dark:bg-panel-2 shadow-sm lg:col-span-2">
        <div class="border-b border-gray-100 dark:border-edge p-5">
            <h2 class="text-base font-semibold text-gray-900 dark:text-ink-1">@lang('admin.dashboard.recent_audit')</h2>
            <p class="text-sm text-gray-400 dark:text-ink-3">@lang('admin.dashboard.recent_audit_hint')</p>
        </div>
        <div class="w-full overflow-x-auto"><table class="min-w-full divide-y divide-gray-100 dark:divide-transparent text-sm">
            <thead>
                <tr class="text-left text-xs font-medium text-gray-400 dark:text-ink-3">
                    <th class="px-5 py-3">@lang('admin.common.time')</th>
                    <th class="px-5 py-3">@lang('admin.common.user')</th>
                    <th class="px-5 py-3">@lang('admin.common.activity')</th>
                    <th class="px-5 py-3">@lang('admin.common.module')</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50 dark:divide-transparent">
                @foreach ($auditTrail as $log)
                    <tr class="dark:even:bg-white/[0.03]">
                        <td class="px-5 py-3 text-gray-500 dark:text-ink-2">{{ $log['waktu'] }}</td>
                        <td class="px-5 py-3 font-medium text-gray-900 dark:text-ink-1">{{ $log['pengguna'] }}</td>
                        <td class="px-5 py-3 text-gray-600 dark:text-ink-2">{{ $log['aktivitas'] }}</td>
                        <td class="px-5 py-3">
                            <span class="rounded-full bg-gray-100 dark:bg-panel-3 px-2.5 py-1 text-xs font-medium text-gray-600 dark:text-ink-2">{{ $log['modul'] }}</span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
        <div class="border-t border-gray-100 dark:border-edge p-4 text-center">
            <a href="{{ route('admin.audit-trail') }}" class="text-sm font-semibold text-blue-700 dark:text-accent-text hover:text-blue-800">@lang('admin.dashboard.view_all_audit')</a>
        </div>
    </div>

    <div class="space-y-6">
        <div class="rounded-2xl border border-gray-200 dark:border-edge-strong bg-white dark:bg-panel-2 p-5 shadow-sm">
            <h2 class="text-base font-semibold text-gray-900 dark:text-ink-1">@lang('admin.dashboard.category_distribution')</h2>
            <div class="mt-4" data-react="TicketCategoryDonut" data-props="{{ json_encode(['data' => $categoryDistribution, 'total' => $totalTicketCount, 'ticketsUrl' => route('admin.ticket-management')]) }}"></div>
        </div>

        <div class="rounded-2xl border border-gray-200 dark:border-edge-strong bg-white dark:bg-panel-2 p-5 shadow-sm">
            <h2 class="text-base font-semibold text-gray-900 dark:text-ink-1">@lang('admin.dashboard.sla_status')</h2>
            <div class="mt-4 flex h-3 overflow-hidden rounded-full bg-gray-100 dark:bg-panel-3">
                @foreach ($slaStatus as $s)
                    <div style="width: {{ $s['percent'] }}%; background-color: {{ $s['color'] }}"></div>
                @endforeach
            </div>
            <ul class="mt-4 space-y-2 text-sm">
                @foreach ($slaStatus as $s)
                    <li class="flex items-center justify-between">
                        <span class="flex items-center gap-2 text-gray-700 dark:text-ink-2">
                            <span class="h-2.5 w-2.5 rounded-full" style="background-color: {{ $s['color'] }}"></span>
                            {{ $s['label'] }}
                        </span>
                        <span class="font-semibold" style="color: {{ $s['color'] }}">{{ $s['percent'] }}%</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</div>

<div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
    <div class="rounded-2xl border border-gray-200 dark:border-edge-strong bg-white dark:bg-panel-2 p-5 shadow-sm">
        <h2 class="text-base font-semibold text-gray-900 dark:text-ink-1">@lang('admin.dashboard.sla_trend')</h2>
        <p class="mb-3 text-sm text-gray-400 dark:text-ink-3">Analisis pelanggaran SLA berdasarkan prioritas tiket dalam 6 bulan terakhir.</p>
        <div data-react="SlaTrendChart" data-props="{{ json_encode(['data' => $slaTrend]) }}"></div>
        <p class="mt-4 rounded-lg bg-amber-50 dark:bg-warn-soft p-3 text-xs text-amber-800 dark:text-warn-text">
            {{ $slaTrendInsight }}
        </p>
    </div>

    <div class="rounded-2xl border border-gray-200 dark:border-edge-strong bg-white dark:bg-panel-2 p-5 shadow-sm">
        <h2 class="text-base font-semibold text-gray-900 dark:text-ink-1">@lang('admin.dashboard.avg_resolution')</h2>
        <p class="mb-3 text-sm text-gray-400 dark:text-ink-3">Membandingkan rata-rata waktu penyelesaian untuk melihat kategori layanan yang paling lambat ditangani.</p>
        <div data-react="AvgResolutionBar" data-props="{{ json_encode(['data' => $avgResolution]) }}"></div>
    </div>
</div>

<div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
    <div class="rounded-2xl border border-gray-200 dark:border-edge-strong bg-white dark:bg-panel-2 p-5 shadow-sm">
        <h2 class="text-base font-semibold text-gray-900 dark:text-ink-1">@lang('admin.dashboard.ticket_trend')</h2>
        <p class="mb-3 text-sm text-gray-400 dark:text-ink-3">Perbandingan jumlah tiket Incident, Service Request, dan Access Request dalam 6 bulan terakhir.</p>
        <div data-react="TicketTrendChart" data-props="{{ json_encode(['data' => $ticketTrend]) }}"></div>
        <p class="mt-4 rounded-lg bg-amber-50 dark:bg-warn-soft p-3 text-xs text-amber-800 dark:text-warn-text">
            {{ $ticketTrendInsight }}
        </p>
    </div>

    <div class="rounded-2xl border border-gray-200 dark:border-edge-strong bg-white dark:bg-panel-2 p-5 shadow-sm">
        <h2 class="text-base font-semibold text-gray-900 dark:text-ink-1">@lang('admin.dashboard.top_catalog')</h2>
        <p class="mb-3 text-sm text-gray-400 dark:text-ink-3">Analisis layanan yang paling sering diajukan pengguna pada bulan berjalan.</p>
        <div data-react="TopServiceBarChart" data-props="{{ json_encode(['data' => $topServiceCatalog]) }}"></div>
        <p class="mt-4 rounded-lg bg-amber-50 dark:bg-warn-soft p-3 text-xs text-amber-800 dark:text-warn-text">
            {!! $topServiceInsight !!}
        </p>
    </div>
</div>
@endsection
