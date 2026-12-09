<?php

namespace App\Support;

/**
 * Daftar modul dan aksi yang ditampilkan pada matriks hak akses di layar
 * User & Role Admin. Hanya bahan tampilan: hak akses sebenarnya dijaga
 * middleware `role:` (RoleRegistry) di setiap rute.
 */
class PermissionCatalog
{
    /** @return list<string> */
    public static function modules(): array
    {
        return [
            'Portal & Ticket', 'Service Catalog', 'Verifikasi', 'Approval', 'SLA', 'Audit Trail',
            'Dashboard', 'Master Data', 'User Management', 'Role Management', 'System Configuration',
            'Notification', 'Integration',
        ];
    }

    /** @return list<string> */
    public static function actions(): array
    {
        return ['Read', 'Create', 'Update', 'Delete', 'Assign', 'Approve', 'Export', 'Import', 'Configure'];
    }
}
