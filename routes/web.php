<?php

use App\Http\Controllers\Admin\IntegrationController;
use App\Http\Controllers\Admin\TicketManagementController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\AuditTrailController;
use App\Http\Controllers\Auth\DevLoginController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\NotificationHistoryController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ServiceCatalogController;
use App\Http\Controllers\SlaPolicyController;
use App\Http\Controllers\SsoController;
use App\Http\Controllers\SupportController;
use App\Http\Controllers\TicketAttachmentController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\TicketDetailController;
use App\Http\Controllers\UserRoleController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PortalController::class, 'index'])->middleware('auth')->name('portal.index');

/*
| Lampiran tiket. SATU rute untuk semua peran, bukan satu per layar: berkas
| yang sama sah dibuka Requester pemiliknya, Approver-nya, dan petugas Support
| yang menanganinya. TicketAttachmentAccess yang memutuskan siapa boleh apa.
|
| Berkasnya duduk di disk privat, jadi rute ini bukan sekadar lapisan tambahan
| di atas berkas yang tetap terbuka — ia satu-satunya jalan menuju berkas itu.
*/
Route::middleware('auth')->group(function () {
    Route::get('/tickets/{ticket}/attachments/{attachment}', [TicketAttachmentController::class, 'show'])
        ->name('tickets.attachment.show');

    Route::get('/tickets/{ticket}/comments/{comment}/attachment', [TicketAttachmentController::class, 'showComment'])
        ->name('tickets.comment.attachment.show');
});

/*
| Login pengembangan (email ATAU nomor telepon, tanpa password) — dua pintu,
| satu tabel users.
|
| `login` TERDAFTAR DI SEMUA LINGKUNGAN, termasuk produksi tempat login ini
| dimatikan. Middleware `auth` bawaan Laravel mengantar tamu ke `route('login')`;
| nama yang tidak terdaftar melempar RouteNotFoundException, jadi mematikan
| fitur ini dengan cara menghapus nama rutenya akan menukar halaman masuk dengan
| error 500. Yang dimatikan adalah ISINYA — controller mengalihkan ke SSO saat
| helpdesk.dev_login bernilai false, dan rute POST di bawah menolak dengan 404.
|
| throttle:20,1 di jalur POST. Tanpa password tidak ada yang bisa ditebak, jadi
| pembatas ini bukan lagi penahan serangan tebak kredensial melainkan penahan
| penyisiran: tanpa itu, satu skrip bisa memetakan email siapa saja yang punya
| akun di sini lewat beda pesan "tidak ada akun". Angkanya dilonggarkan dari 5
| ke 20 karena berpindah identitas antar-role memang pekerjaan yang berulang.
*/
Route::get('/login', [DevLoginController::class, 'showLogin'])->name('login');
Route::get('/admin/login', [DevLoginController::class, 'showAdminLogin'])->name('admin.login');
Route::post('/login', [DevLoginController::class, 'login'])
    ->middleware('throttle:20,1')
    ->name('login.attempt');
Route::post('/admin/login', [DevLoginController::class, 'adminLogin'])
    ->middleware('throttle:20,1')
    ->name('admin.login.attempt');
Route::post('/logout', [DevLoginController::class, 'logout'])->name('logout');

// Portal SSO portal SSO — jalur masuk yang berlaku di produksi.
Route::prefix('auth/sso')->name('sso.')->group(function () {
    // GET dan POST di satu alamat. Portal SSO mendaftarkan alamat ini sebagai
    // "Login URL" dengan Auth Type REMOTE_LOGIN, yang berarti portal
    // mengirimkan identitas pegawai lewat form POST. Orang yang membukanya
    // langsung dari browser tetap datang lewat GET, dan begitu pula setiap
    // redirect kegagalan di controller — jadi keduanya harus diterima, kalau
    // tidak salah satunya selalu berakhir 405.
    Route::match(['get', 'post'], '/login', [SsoController::class, 'login'])->name('login');
    Route::get('/redirect', [SsoController::class, 'redirect'])->name('redirect');
    Route::get('/callback', [SsoController::class, 'callback'])->name('callback');
    // Portal-initiated: Portal SSO sends the employee straight here with a signed
    // identity. Off (404) unless SSO_ENTRY_DRIVER is configured.
    Route::get('/entry', [SsoController::class, 'entry'])->name('entry');
    Route::post('/logout', [SsoController::class, 'logout'])->name('logout');
});

// Satu dashboard per role, masing-masing dijaga role-nya sendiri — grup ini
// dikelompokkan menurut prefix URL, bukan menurut siapa yang boleh membukanya.
Route::prefix('dashboard')->name('dashboard.')->middleware('auth')->group(function () {
    Route::get('/requester', [DashboardController::class, 'requester'])->middleware('role:requester')->name('requester');
    Route::get('/verificator', [ApprovalController::class, 'inbox'])->middleware('role:verificator')->defaults('stage', 'verification')->name('verificator');
    Route::get('/approver', [ApprovalController::class, 'inbox'])->middleware('role:approver')->defaults('stage', 'approval')->name('approver');
    Route::get('/support', [SupportController::class, 'dashboard'])->middleware('role:support')->name('support');
});

/*
| Dua tahap persetujuan, satu daftar rute.
|
| Verificator (manajer divisi dan departemen) memutuskan lebih dulu, lalu
| Approver (manajer TI). Aksinya sama persis, yang berbeda hanya tahap yang
| ditangani, kunci role, dan orang yang boleh membukanya. ApprovalController
| membaca tahapnya dari parameter rute `stage`.
*/
foreach ([
    ['verificator', 'verification', 'verificator'],
    ['approver', 'approval', 'approver'],
] as [$deskKey, $stage, $profileAction]) {
    Route::prefix($deskKey)->name($deskKey.'.')->middleware(['auth', 'role:'.$deskKey])->group(function () use ($stage, $profileAction) {
        Route::get('/profile', [ProfileController::class, $profileAction])->name('profile');
        Route::get('/tickets', [ApprovalController::class, 'history'])->defaults('stage', $stage)->name('tickets');
        Route::get('/tickets/{ticket}', [ApprovalController::class, 'show'])->defaults('stage', $stage)->name('tickets.show');
        Route::get('/tickets/{ticket}/data', [ApprovalController::class, 'data'])->defaults('stage', $stage)->name('tickets.data');
        Route::post('/tickets/{ticket}/comments', [ApprovalController::class, 'addComment'])->defaults('stage', $stage)->name('tickets.comments.store');
        Route::post('/tickets/{ticket}/decide', [ApprovalController::class, 'decide'])->defaults('stage', $stage)->name('tickets.decide');
        Route::get('/notifications', [NotificationHistoryController::class, $profileAction])->name('notifications');
        Route::post('/notifications/{notification}/read', [ApprovalController::class, 'markNotificationRead'])->defaults('stage', $stage)->name('notifications.read');
        Route::post('/notifications/read-all', [ApprovalController::class, 'markAllNotificationsRead'])->defaults('stage', $stage)->name('notifications.read-all');
    });
}

Route::prefix('support')->name('support.')->middleware(['auth', 'role:support'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'support'])->name('profile');
    Route::get('/tickets', [SupportController::class, 'myTickets'])->name('tickets');
    Route::get('/tickets/{ticket}', [SupportController::class, 'show'])->name('tickets.show');
    Route::get('/tickets/{ticket}/data', [SupportController::class, 'data'])->name('tickets.data');
    Route::post('/tickets/{ticket}/comments', [SupportController::class, 'addComment'])->name('tickets.comments.store');
    Route::post('/tickets/{ticket}/start', [SupportController::class, 'start'])->name('tickets.start');
    Route::post('/tickets/{ticket}/resolve', [SupportController::class, 'resolve'])->name('tickets.resolve');
    Route::post('/tickets/{ticket}/return', [SupportController::class, 'returnTicket'])->name('tickets.return');
    Route::get('/notifications', [NotificationHistoryController::class, 'support'])->name('notifications');
    Route::post('/notifications/{notification}/read', [SupportController::class, 'markNotificationRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [SupportController::class, 'markAllNotificationsRead'])->name('notifications.read-all');
});

Route::prefix('requester')->name('requester.')->middleware(['auth', 'role:requester'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'requester'])->name('profile');
    Route::get('/tickets', [DashboardController::class, 'myTickets'])->name('tickets');
    Route::get('/tickets/{ticket}', [TicketDetailController::class, 'show'])->name('tickets.show');
    Route::get('/tickets/{ticket}/data', [TicketDetailController::class, 'data'])->name('tickets.data');
    Route::put('/tickets/{ticket}', [TicketController::class, 'update'])->name('tickets.update');
    Route::delete('/tickets/{ticket}', [TicketController::class, 'destroy'])->name('tickets.destroy');
    Route::post('/tickets/{ticket}/comments', [TicketDetailController::class, 'addComment'])->name('tickets.comments.store');
    Route::post('/tickets/{ticket}/reopen', [TicketDetailController::class, 'reopen'])->name('tickets.reopen');
    Route::post('/tickets/{ticket}/close', [TicketDetailController::class, 'close'])->name('tickets.close');
    Route::post('/tickets/{ticket}/attachment', [TicketDetailController::class, 'uploadAttachment'])->name('tickets.attachment');
    Route::delete('/tickets/{ticket}/attachment/{attachment}', [TicketDetailController::class, 'destroyAttachment'])->name('tickets.attachment.destroy');
    Route::get('/notifications', [NotificationHistoryController::class, 'requester'])->name('notifications');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'admin'])->name('profile');
    Route::get('/users', [UserRoleController::class, 'index'])->name('users');
    Route::get('/sla', [SlaPolicyController::class, 'index'])->name('sla');
    Route::get('/audit-trail', [AuditTrailController::class, 'index'])->name('audit-trail');
    Route::get('/audit-trail/list', [AuditTrailController::class, 'list'])->name('audit-trail.list');

    Route::prefix('integrations')->name('integrations.')->group(function () {
        Route::post('/test', [IntegrationController::class, 'test'])->name('test');
        Route::post('/sync', [IntegrationController::class, 'sync'])->name('sync');
    });
    Route::get('/integrations', [IntegrationController::class, 'index'])->name('integrations');
    Route::get('/service-catalog', [ServiceCatalogController::class, 'index'])->name('service-catalog');
    Route::get('/ticket-management', [TicketManagementController::class, 'index'])->name('ticket-management');
    Route::get('/ticket-management/export', [TicketManagementController::class, 'export'])->name('ticket-management.export');
    Route::patch('/ticket-management/{ticket}/rating-toggle', [TicketManagementController::class, 'toggleRating'])->name('ticket-management.rating-toggle');

    Route::prefix('sla-policies')->name('sla-policies.')->group(function () {
        Route::get('/', [SlaPolicyController::class, 'list'])->name('list');
        Route::post('/', [SlaPolicyController::class, 'store'])->name('store');
        Route::put('/{slaPolicy}', [SlaPolicyController::class, 'update'])->name('update');
        Route::post('/{slaPolicy}/toggle', [SlaPolicyController::class, 'toggle'])->name('toggle');
        Route::delete('/{slaPolicy}', [SlaPolicyController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('service-catalog/subjects')->name('service-catalog.subjects.')->group(function () {
        Route::post('/', [ServiceCatalogController::class, 'store'])->name('store');
        Route::put('/{subject}', [ServiceCatalogController::class, 'update'])->name('update');
        Route::patch('/{subject}/support', [ServiceCatalogController::class, 'updateSupport'])->name('support');
        Route::post('/{subject}/toggle', [ServiceCatalogController::class, 'toggleStatus'])->name('toggle');
        Route::delete('/{subject}', [ServiceCatalogController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('users')->name('users.')->group(function () {
        // Declared before the /{user} routes so "sync"/"list"/"export" is never read as an id.
        Route::post('/sync', [UserRoleController::class, 'syncEmployees'])->name('sync');
        Route::post('/import', [UserRoleController::class, 'importCsv'])->name('import');
        Route::get('/list', [UserRoleController::class, 'list'])->name('list');
        Route::get('/export', [UserRoleController::class, 'export'])->name('export');
        Route::get('/filter-options', [UserRoleController::class, 'filterOptions'])->name('filter-options');
        Route::post('/', [UserRoleController::class, 'storeUser'])->name('store');
        Route::put('/{user}', [UserRoleController::class, 'updateUser'])->name('update');
        Route::post('/{user}/toggle', [UserRoleController::class, 'toggleUserStatus'])->name('toggle');
        Route::patch('/{user}/roles', [UserRoleController::class, 'updateUserRoles'])->name('roles');
    });

    Route::prefix('roles')->name('roles.')->group(function () {
        Route::post('/', [UserRoleController::class, 'storeRole'])->name('store');
        Route::put('/{role}', [UserRoleController::class, 'updateRole'])->name('update');
        Route::post('/{role}/toggle', [UserRoleController::class, 'toggleRoleStatus'])->name('toggle');
    });
});

/*
| Permukaan pembuatan tiket — dipakai NewTicketModal di layar Requester.
|
| Dijaga `role:requester`, bukan `auth` saja: /api/tickets MENULIS tiket atas
| nama pemanggilnya, dan katalog beserta daftar verificator adalah bahan formulir
| yang sama. Karena hampir semua orang di sini juga memegang role Requester,
| gerbang ini jarang terasa — yang dijaganya adalah akun yang memang sengaja
| dibuat tanpa role itu.
*/
Route::middleware(['auth', 'role:requester'])->group(function () {
    // Read by any workspace that needs live SLA data (Requester new-ticket form).
    Route::get('/api/sla-policies/active', [SlaPolicyController::class, 'activeForRequester'])->name('sla-policies.active');
    Route::post('/api/tickets', [TicketController::class, 'store'])->name('tickets.store');
    Route::get('/api/catalog', [CatalogController::class, 'tree'])->name('catalog.tree');
    Route::get('/api/verificators', [CatalogController::class, 'verificators'])->name('verificators.index');
});
