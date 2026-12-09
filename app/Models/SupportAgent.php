<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $name
 * @property string|null $email
 * @property string $type
 * @property bool $is_active
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property-read User|null $user
 */
class SupportAgent extends Model
{
    protected $fillable = ['name', 'email', 'type', 'is_active', 'user_id'];

    protected $casts = ['is_active' => 'boolean'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * ID Layanan tempat agent ini jadi PIC Support IT di salah satu Subject
     * aktifnya. Dipakai SupportController untuk menampilkan tiket "Lainnya"
     * yang belum diklaim PIC mana pun (lihat ServiceCatalogService::activeItAgents()).
     *
     * @return \Illuminate\Support\Collection<int,int>
     */
    public function itServiceIds()
    {
        return $this->serviceIdsFor('it_agent_id');
    }

    /**
     * Dicocokkan ke SEMUA baris SupportAgent milik orang yang sama, bukan cuma
     * baris $this: sebagian orang punya lebih dari satu baris untuk satu
     * user_id (baris lama yang tidak dibereskan saat namanya diperbarui).
     *
     * @return \Illuminate\Support\Collection<int,int>
     */
    private function serviceIdsFor(string $column)
    {
        $myRowIds = $this->user_id
            ? static::where('user_id', $this->user_id)->pluck('id')
            : collect([$this->id]);

        return ServiceCatalogSubject::whereIn($column, $myRowIds)
            ->where('is_active', true)
            ->distinct()
            ->pluck('service_id');
    }
}
