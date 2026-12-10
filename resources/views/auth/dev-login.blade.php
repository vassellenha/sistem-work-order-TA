@extends('layouts.portal')

@section('title', $isAdminPortal ? 'Masuk Administrator' : 'Masuk')

@section('content')
<main class="grid min-h-screen lg:grid-cols-2">
    <div class="flex flex-col px-6 py-8 sm:px-12 lg:px-16">
        <div>
            @include('partials.brand-lockup')
        </div>

        <div class="my-auto w-full max-w-[340px] py-12">
            <h1 class="text-3xl font-medium tracking-tight text-gray-900 dark:text-ink-1">
                {{ $isAdminPortal ? 'Masuk sebagai Administrator' : 'Masuk' }}
            </h1>
            <p class="mt-1.5 text-sm text-gray-500 dark:text-ink-2">Gunakan email korporat Anda.</p>

            @if ($errors->any())
                <p role="alert" class="mt-4 text-sm text-red-700 dark:text-bad-text">
                    {{ $errors->first() }}
                </p>
            @endif

            <form method="POST" action="{{ $action }}" class="mt-6 space-y-4">
                @csrf

                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700 dark:text-ink-2">Email</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        autocomplete="username"
                        class="mt-1.5 block h-10 w-full rounded-md border border-gray-300 bg-white px-3 text-sm text-gray-900 focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600 dark:border-edge-strong dark:bg-panel-2 dark:text-ink-1 dark:focus:border-accent dark:focus:ring-accent"
                    >
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700 dark:text-ink-2">Password</label>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        autocomplete="current-password"
                        @if (config('helpdesk.demo_password')) required @endif
                        class="mt-1.5 block h-10 w-full rounded-md border border-gray-300 bg-white px-3 text-sm text-gray-900 focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600 dark:border-edge-strong dark:bg-panel-2 dark:text-ink-1 dark:focus:border-accent dark:focus:ring-accent"
                    >
                </div>

                <label class="flex items-center gap-2 text-sm text-gray-600 dark:text-ink-2">
                    <input type="checkbox" name="remember" value="1" class="size-4 rounded border-gray-300 text-blue-600 dark:border-edge-strong">
                    Ingat saya
                </label>

                <button
                    type="submit"
                    class="h-10 w-full rounded-md bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700 dark:bg-accent dark:text-panel-0 dark:hover:bg-accent-icon"
                >
                    Masuk
                </button>
            </form>
        </div>

        <p class="text-xs text-gray-400 dark:text-ink-3">Rangka kerja layanan TI yang tepat waktu.</p>
    </div>

    <div class="relative hidden overflow-hidden bg-[#20262c] lg:block" aria-hidden="true">
        <svg class="absolute inset-0 size-full" viewBox="0 0 340 420" preserveAspectRatio="xMidYMid slice" fill="none" stroke-linecap="round" stroke-linejoin="round">
            <g stroke-width="3">
                <path d="M-70 150 L0 220 L70 150 L140 220 L210 150 L280 220 L350 150 L420 220" stroke="#f3f4f2" transform="translate(0 20)"/>
                <path d="M-70 150 L0 220 L70 150 L140 220 L210 150 L280 220 L350 150 L420 220" stroke="#38424b" transform="translate(0 90)"/>
                <path d="M-70 150 L0 220 L70 150 L140 220 L210 150 L280 220 L350 150 L420 220" stroke="#38424b" transform="translate(0 160)"/>
            </g>
            <circle cx="210" cy="170" r="6" fill="#f26b21" stroke="none"/>
        </svg>
    </div>
</main>
@endsection
