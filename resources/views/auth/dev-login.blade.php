@extends('layouts.portal')

@section('title', $isAdminPortal ? 'Masuk Administrator' : 'Masuk')

@section('content')
<main class="grid min-h-screen lg:grid-cols-2">
    <div class="flex items-center px-6 py-12 sm:px-12 lg:px-16 xl:pl-24">
        <div class="w-full max-w-[320px]">
            @include('partials.brand-lockup', ['size' => 'lg'])

            <h1 class="mt-7 text-[32px] font-medium leading-tight tracking-tight text-gray-900 dark:text-ink-1">
                {{ $isAdminPortal ? 'Masuk sebagai Administrator' : 'Masuk' }}
            </h1>
            <p class="mt-1.5 text-sm text-gray-600 dark:text-ink-2">Gunakan email korporat Anda.</p>

            <form method="POST" action="{{ $action }}" class="mt-6">
                @csrf

                <label for="email" class="block text-[13px] font-medium text-gray-700 dark:text-ink-2">Email</label>
                <input
                    id="email"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    autocomplete="username"
                    class="login-field mb-3.5 mt-1.5 block w-full"
                >

                <label for="password" class="block text-[13px] font-medium text-gray-700 dark:text-ink-2">Password</label>
                <input
                    id="password"
                    type="password"
                    name="password"
                    autocomplete="current-password"
                    @if (config('helpdesk.demo_password')) required @endif
                    class="login-field mt-1.5 block w-full"
                >

                {{-- Slot galat dipesan tetap, supaya form tidak melompat saat pesan muncul. --}}
                <p role="alert" class="my-2 min-h-5 text-[13px] text-red-700 dark:text-bad-text">{{ $errors->first() }}</p>

                <label class="mb-4 flex items-center gap-2 text-sm text-gray-600 dark:text-ink-2">
                    <input type="checkbox" name="remember" value="1" class="size-4 rounded border-gray-300 text-blue-600 dark:border-edge-strong">
                    Ingat saya
                </label>

                <button type="submit" class="login-btn">Masuk</button>
            </form>

            <p class="mt-5 text-xs text-gray-600 dark:text-ink-2">Rangka kerja layanan TI yang tepat waktu.</p>
        </div>
    </div>

    {{-- Seni: pola berukuran tetap (tidak ikut membesar di layar lebar). --}}
    <div class="hidden bg-[#20262c] lg:block" aria-hidden="true">
        <svg class="size-full" fill="none">
            <defs>
                <pattern id="zigzag" width="140" height="210" patternUnits="userSpaceOnUse" y="40">
                    <path d="M-70 50 L0 120 L70 50 L140 120 L210 50" stroke="#f3f4f2" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M-70 120 L0 190 L70 120 L140 190 L210 120" stroke="#38424b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </pattern>
            </defs>
            <rect width="100%" height="100%" fill="url(#zigzag)"/>
            <circle cx="210" cy="90" r="6" fill="#f26b21"/>
        </svg>
    </div>
</main>
@endsection
