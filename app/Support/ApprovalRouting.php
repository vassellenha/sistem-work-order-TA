<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\ServiceCatalogSubject;
use App\Models\User;

/**
 * Aturan persetujuan dua tahap pada Sistem Work Order.
 *
 * Tahap pertama dipegang Verificator, yaitu manajer divisi atau departemen
 * yang dipilih Requester saat mengirim tiket. Tahap kedua dipegang Approver,
 * yaitu manajer TI. Approver tidak dipilih Requester: sistem menunjuk pemegang
 * role Approver yang aktif, sehingga persetujuan tahap kedua selalu berada di
 * tangan manajer TI.
 *
 * Kewajiban persetujuan ditentukan per layanan pada Service Catalog oleh
 * Administrator (`requires_approval` pada Subject), bukan oleh kategori tiket.
 */
final class ApprovalRouting
{
    public const STAGE_VERIFICATION = 'verification';

    public const STAGE_APPROVAL = 'approval';

    /**
     * Apakah tiket ini wajib melewati persetujuan.
     *
     * Kalau Requester memilih Subject katalog, nilai di katalog yang berlaku,
     * apa pun yang dikirim formulir. Tiket "Lainnya" (tanpa Subject) memakai
     * nilai dari formulir.
     */
    public static function requiresApproval(?int $catalogSubjectId, bool $fromForm): bool
    {
        if ($catalogSubjectId !== null) {
            $subject = ServiceCatalogSubject::find($catalogSubjectId);

            if ($subject !== null) {
                return (bool) $subject->requires_approval;
            }
        }

        return $fromForm;
    }

    /** Manajer TI yang memegang persetujuan tahap kedua, atau null kalau belum ada. */
    public static function itManager(): ?User
    {
        return User::query()
            ->active()
            ->whereHas('roles', fn ($q) => $q->where('name', RoleRegistry::roleNameFor('approver')))
            ->orderBy('id')
            ->first();
    }

    /** Apakah user ini boleh dipilih sebagai Verificator. */
    public static function isVerificator(?int $userId): bool
    {
        if ($userId === null) {
            return false;
        }

        return User::query()
            ->whereKey($userId)
            ->active()
            ->whereHas('roles', fn ($q) => $q->where('name', RoleRegistry::roleNameFor('verificator')))
            ->exists();
    }
}
