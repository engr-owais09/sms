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
        'student_slabs_json',
        'included_campuses',
        'extra_campus_rate_pkr',
        'promo_badge',
        'promo_price_pkr',
        'discount_percentage',
        'max_branches',
        'unlimited_campuses',
        'max_students',
        'unlimited_students',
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
        'student_slabs_json' => 'array',
        'included_campuses' => 'integer',
        'extra_campus_rate_pkr' => 'decimal:2',
        'promo_price_pkr' => 'decimal:2',
        'discount_percentage' => 'decimal:2',
        'max_branches' => 'integer',
        'unlimited_campuses' => 'boolean',
        'max_students' => 'integer',
        'unlimited_students' => 'boolean',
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

    /**
     * @return array<int, array{from: int, to: int|null, rate_pkr: float}>
     */
    public function resolvedStudentSlabs(): array
    {
        if (!$this->isPerStudentRent()) {
            return [];
        }

        $metering = app(\App\Modules\SuperAdmin\Services\UsageMeteringService::class);
        $configured = $metering->normalizeSlabs(is_array($this->student_slabs_json) ? $this->student_slabs_json : null);

        return !empty($configured) ? $configured : \App\Modules\SuperAdmin\Services\UsageMeteringService::DEFAULT_STUDENT_SLABS;
    }

    public function hasProgressiveSlabs(): bool
    {
        return $this->isPerStudentRent() && count($this->resolvedStudentSlabs()) > 0;
    }

    public function startingStudentRatePkr(): float
    {
        $slabs = $this->resolvedStudentSlabs();
        if (!empty($slabs)) {
            return (float) $slabs[0]['rate_pkr'];
        }

        return (float) $this->per_student_rate_pkr;
    }

    public function lowestStudentRatePkr(): float
    {
        $slabs = $this->resolvedStudentSlabs();
        if (!empty($slabs)) {
            return (float) $slabs[count($slabs) - 1]['rate_pkr'];
        }

        return (float) $this->per_student_rate_pkr;
    }

    public function billingCycleLabel(): string
    {
        return match ($this->billing_cycle) {
            'monthly' => 'Monthly',
            'yearly' => '1 Year',
            'biennial' => '2 Years',
            'triennial' => '3 Years',
            default => ucfirst((string) $this->billing_cycle),
        };
    }

    public function pricingModelLabel(): string
    {
        if ($this->hasProgressiveSlabs()) {
            return 'Split: Base + Progressive Slabs';
        }

        return $this->isPerStudentRent() ? 'Base + Per-Student Rent' : 'Fixed Package';
    }

    public function formattedSummary(): string
    {
        $shortCycle = match ($this->billing_cycle) {
            'monthly' => 'mo',
            'yearly' => 'yr',
            'biennial' => '2 yrs',
            'triennial' => '3 yrs',
            default => strtolower($this->billingCycleLabel()),
        };

        $base = 'PKR ' . number_format((float) $this->price_pkr, 0) . '/' . $shortCycle;
        if ($this->isPerStudentRent()) {
            $startRate = number_format($this->startingStudentRatePkr(), 0);
            $lowRate = number_format($this->lowestStudentRatePkr(), 0);
            $ratePart = $startRate !== $lowRate
                ? "PKR {$startRate}→{$lowRate}/stu/mo"
                : "PKR {$startRate}/stu/mo";

            $summary = "{$this->name} — {$base} + {$ratePart}";
            if ((float) $this->extra_campus_rate_pkr > 0) {
                $summary .= ' (+PKR ' . number_format((float) $this->extra_campus_rate_pkr, 0) . '/extra campus)';
            }
            if ($this->promo_price_pkr !== null) {
                $summary .= ' (Rs. ' . number_format((float) $this->promo_price_pkr, 0) . ' 1st mo)';
            }

            return $summary;
        }

        return "{$this->name} — {$base}";
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(TenantSubscription::class, 'subscription_plan_id');
    }
}
