<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    @include('partials.theme-boot')
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('partials.favicon')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · {{ config('helpdesk.product') }}</title>
    @viteReactRefresh
    @include('partials.translations', ['groups' => ['approver']])
    @vite(['resources/css/app.css', 'resources/js/app.jsx'])
    @include('partials.priority-registry')
    @php
        // Layout ini dipakai dua desk persetujuan: Verificator (tahap 1) dan
        // Approver (tahap 2). $role dari controller menentukan rute mana yang dipakai.
        $desk = in_array($role ?? 'approver', ['verificator', 'approver'], true) ? ($role ?? 'approver') : 'approver';
        $inboxLabel = $desk === 'verificator' ? 'Kotak Verifikasi' : 'Kotak Persetujuan';
    @endphp
</head>
<body data-approval-stage="{{ $desk === 'verificator' ? 'verification' : 'approval' }}" class="app-backdrop min-h-screen bg-gray-50 dark:bg-panel-0 font-sans text-gray-900 dark:text-ink-1 antialiased">
    <div class="flex min-h-screen flex-col">
        <header class="sticky top-0 z-20 flex min-h-[56px] items-center gap-3 sm:gap-6 border-b border-gray-200 dark:border-edge-strong app-header px-3 sm:px-6">
            @include('partials.brand-lockup')

            <nav class="flex min-w-0 items-center gap-1 overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                <x-nav-tab :href="route('dashboard.'.$desk)" :active="request()->routeIs('dashboard.'.$desk)" icon="inbox" :label="$inboxLabel" collapse />
                <x-nav-tab :href="route($desk.'.tickets')" :active="request()->routeIs($desk.'.tickets*')" icon="ticket" label="Tiket Saya" collapse />
            </nav>

            <div class="flex-1"></div>

            <div
                data-react="ApproverTopNav"
                data-props="{{ json_encode(['notifications' => $notifications['items'] ?? [], 'unreadCount' => $notifications['unreadCount'] ?? 0, 'user' => $currentUser ?? [], 'inboxUrl' => route('dashboard.'.$desk), 'ticketsUrl' => route($desk.'.tickets'), 'allNotificationsUrl' => route($desk.'.notifications'), 'markAllReadUrl' => route($desk.'.notifications.read-all'), 'profileUrl' => route($desk.'.profile')]) }}"
            ></div>
        </header>

        <main class="mx-auto flex w-full max-w-[1440px] flex-1 flex-col gap-6 px-4 pb-24 pt-5 sm:px-8 sm:pb-24 sm:pt-6">
            @yield('content')
        </main>
    </div>

    @include('partials.role-switcher')
</body>
</html>
