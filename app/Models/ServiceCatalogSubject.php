<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * The leaf node of Issue Category → Layanan → Sub Category → Subject.
 * PIC Support IT dan kewajiban approval diatur per Subject (baris ini), tidak
 * diwarisi dari Layanan atau Sub Category. Lihat ServiceCatalogController::updateSupport().
 */
class ServiceCatalogSubject extends Model
{
    protected $table = 'service_catalog_subjects';

    protected $fillable = [
        'issue_category_id', 'service_id', 'subcategory_id', 'name',
        'requires_approval', 'it_agent_id', 'is_active',
    ];

    protected $casts = [
        'requires_approval' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function issueCategory()
    {
        return $this->belongsTo(IssueCategory::class);
    }

    public function service()
    {
        return $this->belongsTo(ServiceCatalogService::class, 'service_id');
    }

    public function subcategory()
    {
        return $this->belongsTo(ServiceCatalogSubcategory::class, 'subcategory_id');
    }

    /** PIC Support IT yang menerima tiket Subject ini. */
    public function itAgent()
    {
        return $this->belongsTo(SupportAgent::class, 'it_agent_id');
    }
}
