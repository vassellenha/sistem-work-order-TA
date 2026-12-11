@extends('layouts.portal')

@section('title', $isAdminPortal ? 'Masuk Administrator' : 'Masuk')

@section('content')
<main class="grid min-h-screen lg:grid-cols-[minmax(0,9fr)_minmax(0,11fr)]">
    <div class="flex items-center justify-center px-[clamp(1.5rem,8vw,7.5rem)] py-12 lg:pb-[calc(3rem+10vh)]">
        <div class="w-full max-w-[400px]">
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
        <svg class="size-full" fill="none" stroke-linecap="round" stroke-linejoin="round">
            <defs>
                <pattern id="zigzag" width="140" height="210" patternUnits="userSpaceOnUse" y="40">
                    <path d="M-70 50 L0 120 L70 50 L140 120 L210 50" stroke="#2f3841" stroke-width="2"/>
                    <path d="M-70 120 L0 190 L70 120 L140 190 L210 120" stroke="#2f3841" stroke-width="2"/>
                </pattern>
            </defs>
            <rect width="100%" height="100%" fill="url(#zigzag)"/>
            {{-- Satu garis terang saja; sisanya redup supaya form tetap jadi pusat perhatian. --}}
            <path d="M-70 50 L0 120 L70 50 L140 120 L210 50 L280 120 L350 50 L420 120 L490 50 L560 120 L630 50 L700 120 L770 50 L840 120 L910 50 L980 120 L1050 50 L1120 120 L1190 50 L1260 120 L1330 50 L1400 120 L1470 50 L1540 120 L1610 50 L1680 120 L1750 50 L1820 120 L1890 50 L1960 120 L2030 50 L2100 120 L2170 50 L2240 120 L2310 50 L2380 120 L2450 50 L2520 120 L2590 50 L2660 120 L2730 50 L2800 120 L2870 50 L2940 120" stroke="#f3f4f2" stroke-width="2" transform="translate(0 460)"/>
            <circle cx="210" cy="510" r="6" fill="#f26b21" stroke="none"/>
        </svg>
    </div>
</main>
@endsection
