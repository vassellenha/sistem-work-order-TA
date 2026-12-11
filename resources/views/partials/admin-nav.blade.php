{{--
    Menu Admin Console, dipakai dua kali dengan gaya berbeda: satu baris inline
    di sebelah logo untuk layar lebar, satu baris tersendiri di bawah header
    untuk layar sempit.

    Dijadikan partial supaya daftar menunya tidak diketik dua kali — kalau
    config('helpdesk.admin_nav') bertambah, dua-duanya ikut bertambah. Sebelum
    ini navnya hanya ada satu dan ditulis `hidden lg:flex`, jadi di bawah 1024px
    Admin sama sekali tidak punya jalan pindah halaman.

    Gaya tab ada di components/nav-tab.blade.php, dipakai bersama semua role.
    Ikon tiap menu diambil dari 'icon' di config('helpdesk.admin_nav').

    Pemakaian: @include('partials.admin-nav', ['navClass' => '...'])
--}}
<nav class="{{ $navClass }}">
    @foreach (config('helpdesk.admin_nav') as $item)
        <x-nav-tab
            :href="route($item['route'])"
            :active="request()->routeIs($item['route'])"
            :icon="$item['icon']"
            :label="__('admin.nav.'.$item['key'])"
        />
    @endforeach
</nav>
