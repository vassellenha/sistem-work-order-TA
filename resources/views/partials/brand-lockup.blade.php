{{--
    Lockup brand Sistem Work Order: tanda rangka batang berbentuk W + wordmark,
    untuk kiri atas tiap header role dan halaman login.

    Tandanya SVG inline yang diwarnai lewat custom property (--brand-tile,
    --brand-line, --brand-dot di resources/css/app.css), jadi terang dan gelap
    ditangani CSS. Kelas .brand-lockup* ada di berkas yang sama.

    $size: 'md' (bawaan) atau 'lg' (login).
    Kembarannya untuk React: resources/js/components/BrandLockup.jsx — ubah
    keduanya kalau salah satu berubah.
--}}
<span class="brand-lockup{{ ($size ?? 'md') === 'lg' ? ' brand-lockup--lg' : '' }}">
    <svg class="brand-lockup__icon" viewBox="0 0 96 96" aria-hidden="true">
                <rect class="brand-mark__tile" width="96" height="96" rx="22"/>
                <path class="brand-mark__chord" d="M20 28 L76 28 M34 68 L62 68"/>
                <path class="brand-mark__web" d="M20 28 L34 68 L48 28 L62 68 L76 28"/>
                <circle class="brand-mark__node" cx="20" cy="28" r="5.5"/>
                <circle class="brand-mark__node" cx="34" cy="68" r="5.5"/>
                <circle class="brand-mark__node" cx="48" cy="28" r="5.5"/>
                <circle class="brand-mark__node" cx="62" cy="68" r="5.5"/>
                <circle class="brand-mark__dot" cx="76" cy="28" r="8"/>
            </svg>
    <span class="brand-lockup__word">Work Order</span>
</span>
