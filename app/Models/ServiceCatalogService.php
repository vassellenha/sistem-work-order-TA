<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * "Layanan" — covers both applications (SAP, aplikasi internal) and non-application
 * services (VPN, Network, Printer). Deliberately not named "Application".
 */
class ServiceCatalogService extends Model
{
    protected $table = 'service_catalog_services';

    protected $fillable = ['name'];

    public function subcategories()
    {
        return $this->hasMany(ServiceCatalogSubcategory::class, 'service_id');
    }

    public function subjects()
    {
        return $this->hasMany(ServiceCatalogSubject::class, 'service_id');
    }

    /**
     * PIC Support IT unik yang tertaut ke Subject aktif Layanan ini, untuk
     * broadcast tiket "Lainnya" (App\Support\TicketBroadcast). Sengaja tidak
     * punya daftar PIC terpisah: PIC broadcast selalu sama dengan PIC yang
     * terlihat di tabel Service Catalog. Akun tanpa role Support IT tidak
     * ikut, karena orangnya tidak akan bisa membuka layar Support.
     */
    public function activeItAgents()
    {
        return $this->activeAgentsFor('it_agent_id', 'Support IT');
    }

    private function activeAgentsFor(string $column, string $roleName)
    {
        $agentIds = $this->subjects()->where('is_active', true)->whereNotNull($column)->pluck($column);

        return SupportAgent::where('is_active', true)
            ->whereIn('id', $agentIds)
            ->whereHas('user.roles', fn ($q) => $q->where('name', $roleName));
    }
}
