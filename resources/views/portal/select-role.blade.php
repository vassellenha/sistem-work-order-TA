@extends('layouts.portal')

@section('title', 'Pilih role')

@section('content')
<div class="mx-auto max-w-6xl px-6 py-16">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900 dark:text-ink-1">Pilih role</h1>
        </div>

        @if ($user)
            {{-- Jalan keluar yang pasti ada di halaman pemilihan role. --}}
            <form method="POST" action="{{ route('logout') }}" class="flex items-center gap-3">
                @csrf
                <span class="text-right text-[13px]">
                    <span class="block font-semibold text-gray-900 dark:text-ink-1">{{ $user->name }}</span>
                    <span class="block text-gray-400 dark:text-ink-3">{{ $user->email }}</span>
                </span>
                <button type="submit" class="rounded-xl border border-gray-200 dark:border-edge-strong bg-white dark:bg-panel-2 px-4 py-2.5 text-[13px] font-semibold text-red-600 dark:text-bad-text hover:bg-red-50 dark:hover:bg-bad-soft">
                    Keluar
                </button>
            </form>
        @endif
    </div>

    <p class="mt-4 max-w-3xl text-gray-500 dark:text-ink-3">
        @if (count($roles) > 1)
            Pilih role untuk masuk. Pindah role kapan saja lewat tombol
            <span class="font-medium text-gray-700 dark:text-ink-2">Pindah role</span>
            di pojok kanan bawah.
        @elseif (count($roles) === 1)
            Anda memegang satu role. Kartu di bawah membuka layarnya.
        @else
            Akun Anda belum diberi role apa pun, jadi belum ada layar yang bisa dibuka.
            Hubungi Administrator Sistem Work Order untuk meminta akses.
        @endif
    </p>

    <div class="mt-10 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($roles as $role)
            <a href="{{ route($role['links'][0]['route']) }}" class="group relative flex flex-col rounded-2xl border border-gray-100 dark:border-edge bg-white dark:bg-panel-2 p-6 shadow-sm transition-[border-color,box-shadow,transform] duration-150 ease-out hover:border-gray-300 dark:hover:border-edge-strong hover:shadow-md active:scale-[0.98]">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 dark:bg-accent-soft text-sm font-semibold text-blue-700 dark:text-accent-text">
                    {{ $role['initials'] }}
                </span>
                {{-- Penanda klik: chevron kecil yang baru muncul saat kartu di-hover.
                     Label "Terakhir dipakai" menyingkir di saat yang sama supaya
                     keduanya tidak bertumpuk. Dekoratif, jadi aria-hidden. --}}
                @if (($lastRole ?? null) === $role['key'])
                    <span class="absolute right-5 top-6 rounded-md bg-orange-50 dark:bg-accent-soft px-2 py-0.5 text-[11px] font-medium text-orange-900 dark:text-accent-text transition-opacity duration-150 ease-out group-hover:opacity-0 group-focus-visible:opacity-0">Terakhir dipakai</span>
                @endif
                <svg class="absolute right-5 top-[30px] h-4 w-4 -translate-x-1 text-gray-400 dark:text-ink-3 opacity-0 transition-[opacity,transform] duration-150 ease-out group-hover:translate-x-0 group-hover:opacity-100 group-focus-visible:translate-x-0 group-focus-visible:opacity-100" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3.5 10.5 8 6 12.5"/></svg>
                <h2 class="mt-4 text-lg font-semibold text-gray-900 dark:text-ink-1">{{ $role['label'] }}</h2>
                <p class="mt-2 flex-1 text-sm text-gray-500 dark:text-ink-3">{{ $role['description'] }}</p>
            </a>
        @endforeach
    </div>

</div>
@endsection
