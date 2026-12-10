{{--
    Lockup brand Sistem Work Order: tanda + wordmark, untuk kiri atas tiap
    header role.

    Logonya file statis di public/images/adhi-karya-logo.svg — sudah berwarna
    dan berdiri sendiri (bola merah + wordmark putih di dalamnya), jadi cukup
    di-<img>, tidak perlu digambar ulang lewat gradien/mask seperti ikon tiket
    versi sebelumnya.

    Definisi kelas .brand-lockup* ada di resources/css/app.css.
    Kembarannya untuk React: resources/js/components/BrandLockup.jsx — ubah
    keduanya kalau salah satu berubah.
--}}
<span class="brand-lockup">
    <svg class="brand-lockup__icon" viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect width="24" height="24" rx="6" fill="currentColor"/><path d="M7 8.5h10M7 12h10M7 15.5h6" stroke="#fff" stroke-width="1.8" stroke-linecap="round"/></svg>
    <span class="brand-lockup__word">Work Order</span>
</span>
