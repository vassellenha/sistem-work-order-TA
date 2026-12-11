{{--
    Menu Admin Console, dipakai dua kali dengan gaya berbeda: satu baris inline
    di sebelah logo untuk layar lebar, satu baris tersendiri di bawah header
    untuk layar sempit.

    Dijadikan partial supaya daftar menunya tidak diketik dua kali — kalau
    config('helpdesk.admin_nav') bertambah, dua-duanya ikut bertambah. Sebelum
    ini navnya hanya ada satu dan ditulis `hidden lg:flex`, jadi di bawah 1024px
    Admin sama sekali tidak punya jalan pindah halaman.

    Gaya: teks polos, tab aktif bergaris bawah oranye setinggi baris header.
    `linkClass` mengatur tinggi tab (default h-14; baris layar sempit h-11).

    Pemakaian: @include('partials.admin-nav', ['navClass' => '...', 'linkClass' => '...'])
--}}
<nav class="{{ $navClass }}">
    @foreach (config('helpdesk.admin_nav') as $item)
        <a
            href="{{ route($item['route']) }}"
            @if (request()->routeIs($item['route'])) aria-current="page" @endif
            class="relative inline-flex shrink-0 items-center whitespace-nowrap px-2.5 text-sm transition-colors duration-150 ease-out active:scale-[0.98] {{ $linkClass ?? 'h-14' }} {{ request()->routeIs($item['route']) ? 'font-medium text-gray-900 dark:text-ink-1 after:absolute after:inset-x-2.5 after:bottom-0 after:h-0.5 after:rounded-t-full after:bg-[#f26b21] dark:after:bg-accent' : 'text-gray-500 dark:text-ink-2 hover:text-gray-900 dark:hover:text-ink-1' }}"
        >
            {{ __('admin.nav.'.$item['key']) }}
        </a>
    @endforeach
</nav>
