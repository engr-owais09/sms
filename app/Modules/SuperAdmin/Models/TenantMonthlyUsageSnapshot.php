<?php

namespace App\Modules\SuperAdmin\Models;

use App\Modules\Institute\Models\Tenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantMonthlyUsageSnapshot extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'tenant_monthly_usage_snapshots';

    protected $fillable = [
        'tenant_id',
        'billing_month',
        'peak_active_students',
        'peak_active_campuses',
        'last_recorded_students',
        'last_recorded_campuses',
        'recorded_at',
    ];

    protected $casts = [
        'peak_active_students' => 'integer',
        'peak_active_campuses' => 'integer',
        'last_recorded_students' => 'integer',
        'last_recorded_campuses' => 'integer',
        'recorded_at' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }
}
