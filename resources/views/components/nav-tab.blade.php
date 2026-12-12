{{--
    Satu tab navigasi atas: ikon garis + label, dipakai semua role (Admin,
    Requester, Verificator, Approver, Support) supaya bentuknya sama persis.

    Tab aktif: fill translusen (alpha, jadi ikut warna latar), label tebal, ikon oranye (oranye hanya di sini,
    jadi mata langsung menemukan posisi sekarang). Tab lain: ikon dan label
    redup, naik ke warna penuh saat di-hover.

    Props:
      href, label, icon  (lihat @switch di bawah untuk daftar ikon)
      active    tab halaman yang sedang dibuka
      collapse  sembunyikan label di bawah sm (layar HP), ikon tetap tampil;
                aria-label menjaga namanya tetap terbaca pembaca layar
--}}
@props(['href', 'label', 'icon', 'active' => false, 'collapse' => false])
<a
    href="{{ $href }}"
    aria-label="{{ $label }}"
    @if ($active) aria-current="page" @endif
    class="inline-flex shrink-0 items-center gap-2 whitespace-nowrap rounded-xl px-2.5 py-2 text-sm transition-[background-color,color,transform] duration-150 ease-out active:scale-[0.98] sm:px-3 {{ $active ? 'bg-[rgba(80,55,20,0.09)] dark:bg-white/[0.12] font-medium text-gray-900 dark:text-ink-1' : 'text-gray-500 dark:text-ink-2 hover:bg-[rgba(80,55,20,0.05)] dark:hover:bg-white/[0.06] hover:text-gray-900 dark:hover:text-ink-1' }}"
>
    <svg class="h-4 w-4 shrink-0 {{ $active ? 'text-[#f26b21] dark:text-accent' : '' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        @switch($icon)
            @case('dashboard')
                <rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>
                @break
            @case('inbox')
                <rect x="4" y="4" width="16" height="18" rx="2"/><path d="M9 9h6M9 13h6M9 17h3"/>
                @break
            @case('ticket')
                <path d="M4 7a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v3a2 2 0 0 0 0 4v3a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-3a2 2 0 0 0 0-4Z"/><path d="M14 5v14"/>
                @break
            @case('users')
                <circle cx="9" cy="7" r="4"/><path d="M3 21v-2a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v2"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/><path d="M21 21v-2a4 4 0 0 0-3-3.85"/>
                @break
            @case('sla')
                <circle cx="12" cy="13" r="8"/><path d="M12 9v4l2 2"/><path d="M9 2h6"/>
                @break
            @case('audit')
                <path d="M12 8v4l2 2"/><path d="M3.05 11a9 9 0 1 1 .5 4m-.5 5v-5h5"/>
                @break
            @case('catalog')
                <rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><rect x="14" y="14" width="6" height="6" rx="1"/>
                @break
        @endswitch
    </svg>
    <span class="{{ $collapse ? 'hidden sm:inline' : '' }}">{{ $label }}</span>
</a>
