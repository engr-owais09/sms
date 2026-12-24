<?php

namespace App\Modules\SuperAdmin\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionPlan extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'subscription_plans';

    protected $fillable = [
        'code',
        'name',
        'description',
        'billing_cycle',
        'pricing_model',
        'duration_months',
        'price_pkr',
        'per_student_rate_pkr',
        'promo_badge',
        'promo_price_pkr',
        'discount_percentage',
        'max_branches',
        'max_students',
        'max_staff',
        'features_json',
        'included_perks_json',
        'is_active',
        'is_featured',
        'sort_order',
    ];

    protected $casts = [
        'duration_months' => 'integer',
        'price_pkr' => 'decimal:2',
        'per_student_rate_pkr' => 'decimal:2',
        'promo_price_pkr' => 'decimal:2',
        'discount_percentage' => 'decimal:2',
        'max_branches' => 'integer',
        'max_students' => 'integer',
        'max_staff' => 'integer',
        'features_json' => 'array',
        'included_perks_json' => 'array',
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function durationMonths(): int
    {
        if ((int) $this->duration_months > 0) {
            return (int) $this->duration_months;
        }

        return match ($this->billing_cycle) {
            'triennial' => 36,
            'biennial' => 24,
            'yearly' => 12,
            default => 1,
        };
    }

    public function effectiveMonthlyBasePkr(): float
    {
        return round((float) $this->price_pkr / max(1, $this->durationMonths()), 2);
    }

    public function isPerStudentRent(): bool
    {
        return $this->pricing_model === 'base_plus_student';
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(TenantSubscription::class, 'subscription_plan_id');
    }
}
