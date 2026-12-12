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
    @include('partials.translations', ['groups' => ['support']])
    @vite(['resources/css/app.css', 'resources/js/app.jsx'])
    @include('partials.priority-registry')
</head>
<body class="app-backdrop min-h-screen bg-gray-50 dark:bg-panel-0 font-sans text-gray-900 dark:text-ink-1 antialiased">
    <div class="flex min-h-screen flex-col">
        <header class="sticky top-0 z-20 flex min-h-[56px] items-center gap-3 sm:gap-6 border-b border-gray-200 dark:border-edge-strong app-header px-3 sm:px-6">
            @include('partials.brand-lockup')

            <nav class="flex min-w-0 items-center gap-1 overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                <x-nav-tab :href="route('dashboard.support')" :active="request()->routeIs('dashboard.support')" icon="inbox" :label="__('support.nav.dashboard')" collapse />
                <x-nav-tab :href="route('support.tickets')" :active="request()->routeIs('support.tickets*')" icon="ticket" label="Tiket Saya" collapse />
            </nav>

            <div class="flex-1"></div>

            <div
                data-react="ApproverTopNav"
                data-props="{{ json_encode(['notifications' => $notifications['items'] ?? [], 'unreadCount' => $notifications['unreadCount'] ?? 0, 'user' => $currentUser ?? [], 'inboxUrl' => route('dashboard.support'), 'ticketsUrl' => route('support.tickets'), 'allNotificationsUrl' => route('support.notifications'), 'markAllReadUrl' => route('support.notifications.read-all'), 'profileUrl' => route('support.profile')]) }}"
            ></div>
        </header>

        <main class="mx-auto flex w-full max-w-[1440px] flex-1 flex-col gap-6 px-4 pb-24 pt-5 sm:px-8 sm:pb-24 sm:pt-6">
            @yield('content')
        </main>
    </div>

    @include('partials.role-switcher')
</body>
</html>
