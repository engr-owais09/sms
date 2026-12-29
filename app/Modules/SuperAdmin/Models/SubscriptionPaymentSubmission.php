<?php

namespace App\Modules\SuperAdmin\Models;

use App\Models\User;
use App\Modules\Institute\Models\Tenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionPaymentSubmission extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'subscription_payment_submissions';

    protected $fillable = [
        'tenant_id',
        'subscription_invoice_id',
        'submitted_by_user_id',
        'payment_method',
        'transaction_reference',
        'amount_pkr',
        'proof_path',
        'notes',
        'status',
        'reviewed_by_user_id',
        'reviewed_at',
        'rejection_reason',
    ];

    protected $casts = [
        'amount_pkr' => 'decimal:2',
        'reviewed_at' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(SubscriptionInvoice::class, 'subscription_invoice_id');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by_user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }
}
