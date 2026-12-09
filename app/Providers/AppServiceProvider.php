<?php

namespace App\Providers;

use App\Support\CurrentActor;
use App\Support\ProfilePresenter;
use App\Support\RoleRegistry;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        /*
        | Daftar role untuk tombol switch role, dibagikan ke SEMUA layout.
        |
        | MENGGANTIKAN tiga komposer "bertindak sebagai" yang dulu ada di sini
        | (agentSwitcher untuk support, approverSwitcher untuk
        | approver). Ketiganya membiarkan satu sesi menjadi ORANG LAIN, dan itu
        | tidak bisa hidup berdampingan dengan pengujian hak akses: selama siapa
        | pun bisa berpindah menjadi agent mana pun, "user ini tidak boleh
        | melihat itu" tidak pernah benar-benar terbukti.
        |
        | Yang menggantikannya berpindah antar ROLE MILIK SENDIRI, bukan antar
        | orang. Isinya dihitung dari user yang sedang masuk, jadi orang dengan
        | satu role menerima daftar berisi satu — dan partial-nya tidak merender
        | apa pun (lihat partials/role-switcher.blade.php).
        |
        | Satu komposer untuk semua layout, bukan blok @php yang disalin di
        | masing-masing seperti sebelumnya. Salinan kedelapan itu yang paling
        | mungkin ketinggalan saat aturannya berubah.
        */
        View::composer([
            'layouts.admin',
            'layouts.approver',
            'layouts.requester',
            'layouts.support',
        ], function ($view) {
            $user = CurrentActor::user();

            $view->with(
                'roleSwitcherEntries',
                $user ? RoleRegistry::switcherEntriesFor($user) : collect(),
            );
        });

        /*
        | Identitas pemakai untuk bilah atas konsol Admin.
        |
        | MENGGANTIKAN persona admin tetap yang dipanggil delapan
        | controller — persona tetap dari masa mockup yang mengembalikan
        | "Hana Pertiwi" apa pun yang terjadi. Topbar menyebut satu nama,
        | modal "My Profile" di layar yang sama menyebut nama lain, dan tidak
        | ada error apa pun yang menandainya.
        |
        | Di layout, bukan di delapan controller: kedelapan layarnya memakai
        | layouts.admin, jadi satu tempat cukup — dan layar admin berikutnya
        | tidak perlu ingat menambahkannya.
        */
        View::composer('layouts.admin', function ($view) {
            $user = CurrentActor::user();

            $view->with('currentUser', $user ? ProfilePresenter::topbar($user, 'Administrator') : null);
        });
    }
}
