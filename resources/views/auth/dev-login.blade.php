@extends('layouts.portal')

@section('title', $isAdminPortal ? 'Masuk Administrator' : 'Masuk')

@php
    // Akun demo hasil seeder (database/seeders/UserRoleSeeder.php). Semuanya
    // data karangan; daftar ini ada supaya penguji tahu email mana yang
    // membuka layar role mana, tanpa menebak.
    $demoAccounts = $isAdminPortal
        ? [
            ['name' => 'Hana Pertiwi', 'role' => 'Administrator', 'does' => 'Mengatur pengguna, SLA, katalog layanan, dan audit trail.', 'email' => 'hana.pertiwi@example.com'],
        ]
        : [
            ['name' => 'Andika Saputra', 'role' => 'Requester', 'does' => 'Mengajukan tiket dan memantau statusnya.', 'email' => 'andika.saputra@example.com'],
            ['name' => 'Dimas Haryanto', 'role' => 'Verificator', 'does' => 'Memeriksa tiket yang butuh persetujuan.', 'email' => 'dimas.haryanto@example.com'],
            ['name' => 'Gilang Ramadhan', 'role' => 'Approver', 'does' => 'Memberi persetujuan akhir.', 'email' => 'gilang.ramadhan@example.com'],
            ['name' => 'Indra Wijaya', 'role' => 'Support IT', 'does' => 'Mengerjakan tiket sampai selesai.', 'email' => 'indra.wijaya@example.com'],
        ];
@endphp

@section('content')
<div class="grid min-h-screen lg:grid-cols-2">

    {{-- Kolom form. Rata kiri, satu kolom sempit; tidak ada kartu di sekelilingnya. --}}
    <main class="flex items-center px-6 py-12 sm:px-12 lg:px-20">
        <div class="w-full max-w-sm">
            @include('partials.brand-lockup')

            <h1 class="mt-10 text-2xl font-semibold tracking-tight text-gray-900 dark:text-ink-1">
                {{ $isAdminPortal ? 'Masuk sebagai Administrator' : 'Masuk' }}
            </h1>
            <p class="mt-1.5 text-sm text-gray-600 dark:text-ink-2">
                {{ $isAdminPortal
                    ? 'Hanya akun dengan role Administrator yang diterima di sini.'
                    : 'Gunakan email akun demo dan password demo.' }}
            </p>

            {{-- Semua penolakan dikirim lewat bag `email` atau `password`:
                 akun tidak ketemu, nonaktif, role tidak memenuhi, password
                 salah. Ditampilkan sebagai satu pesan di atas form. --}}
            @if ($errors->any())
                <p role="alert" class="mt-6 border-l-2 border-red-600 pl-3 text-sm text-red-700 dark:border-bad dark:text-bad-text">
                    {{ $errors->first() }}
                </p>
            @endif

            <form method="POST" action="{{ $action }}" class="mt-8 space-y-5">
                @csrf

                <div>
                    <label for="email" class="block text-sm font-medium text-gray-800 dark:text-ink-1">Email</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        autocomplete="username"
                        placeholder="nama@example.com"
                        class="mt-1.5 block h-10 w-full rounded-md border border-gray-300 bg-white px-3 text-sm text-gray-900 placeholder:text-gray-400 focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600 dark:border-edge-strong dark:bg-panel-2 dark:text-ink-1 dark:placeholder:text-ink-3 dark:focus:border-accent dark:focus:ring-accent"
                    >
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-gray-800 dark:text-ink-1">Password</label>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        autocomplete="current-password"
                        @if (config('helpdesk.demo_password')) required @endif
                        class="mt-1.5 block h-10 w-full rounded-md border border-gray-300 bg-white px-3 text-sm text-gray-900 focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600 dark:border-edge-strong dark:bg-panel-2 dark:text-ink-1 dark:focus:border-accent dark:focus:ring-accent"
                    >
                </div>

                <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-ink-2">
                    <input type="checkbox" name="remember" value="1" class="size-4 rounded border-gray-300 text-blue-600 dark:border-edge-strong">
                    Ingat saya di perangkat ini
                </label>

                <button
                    type="submit"
                    class="h-10 w-full rounded-md bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700 dark:bg-accent dark:text-panel-0 dark:hover:bg-accent-icon"
                >
                    Masuk
                </button>
            </form>

            {{-- SENGAJA tidak ada tautan ke pintu lain di sini: konsol admin
                 dicapai dengan mengetik /admin/login langsung. --}}
        </div>
    </main>

    {{-- Kolom akun demo. Bukan hiasan: setiap baris mengisi kolom email. --}}
    <aside class="border-t border-gray-200 bg-white px-6 py-12 sm:px-12 lg:flex lg:items-center lg:border-l lg:border-t-0 lg:px-20 dark:border-edge dark:bg-panel-1">
        <div class="w-full max-w-md">
            <h2 class="text-base font-semibold text-gray-900 dark:text-ink-1">Akun demo</h2>
            <p class="mt-1 text-sm text-gray-600 dark:text-ink-2">
                Seluruh data di aplikasi ini karangan untuk Tugas Akhir. Pilih satu akun untuk mengisi email;
                password demo dibagikan terpisah oleh pemilik aplikasi.
            </p>

            <ul class="mt-6 divide-y divide-gray-200 border-y border-gray-200 dark:divide-edge dark:border-edge">
                @foreach ($demoAccounts as $acc)
                    <li>
                        <button
                            type="button"
                            data-fill-email="{{ $acc['email'] }}"
                            class="flex w-full items-start justify-between gap-4 px-1 py-3.5 text-left hover:bg-gray-50 dark:hover:bg-panel-hover"
                        >
                            <span class="min-w-0">
                                <span class="block text-sm font-medium text-gray-900 dark:text-ink-1">{{ $acc['name'] }}</span>
                                <span class="mt-0.5 block text-[13px] text-gray-600 dark:text-ink-2">{{ $acc['does'] }}</span>
                                <span class="mt-1 block truncate text-xs text-gray-500 dark:text-ink-3">{{ $acc['email'] }}</span>
                            </span>
                            <span class="shrink-0 rounded-md bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-700 dark:bg-panel-3 dark:text-ink-2">{{ $acc['role'] }}</span>
                        </button>
                    </li>
                @endforeach
            </ul>
        </div>
    </aside>
</div>

<script>
    document.querySelectorAll('[data-fill-email]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var email = document.getElementById('email');
            email.value = btn.getAttribute('data-fill-email');
            document.getElementById('password').focus();
        });
    });
</script>
@endsection
