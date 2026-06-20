<?php

namespace App\Models\HRM;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdvanceRequest extends Model
{
    protected $fillable = [
        'organization_id',
        'employee_id',
        'requested_by',
        'requested_by_signature',
        'requested_signed_at',
        'supervisor_reviewed_by',
        'supervisor_signature',
        'supervisor_signed_at',
        'approved_by',
        'finance_reviewed_by',
        'returned_by',
        'approved_by_signature',
        'approved_signed_at',
        'payment_proof_document_id',
        'refund_receipt_document_id',
        'reimbursement_document_id',
        'retirement_closed_by',
        'request_number',
        'purpose',
        'category',
        'project',
        'funding_source',
        'activity',
        'budget_line',
        'activity_location',
        'start_date',
        'end_date',
        'participants',
        'amount_requested',
        'budget_available',
        'amount_approved',
        'amount_retired',
        'unused_balance',
        'amount_overspent',
        'refund_amount',
        'reimbursement_amount',
        'currency',
        'requested_date',
        'needed_by',
        'retirement_due_date',
        'status',
        'submitted_at',
        'supervisor_reviewed_at',
        'finance_reviewed_at',
        'returned_at',
        'supervisor_signed_at',
        'approved_at',
        'approved_signed_at',
        'paid_at',
        'payment_date',
        'payment_method',
        'payment_reference',
        'retired_at',
        'retirement_closed_at',
        'refund_received_at',
        'refund_reference',
        'reimbursement_paid_at',
        'reimbursement_reference',
        'notes',
        'supervisor_comment',
        'finance_comment',
        'return_comment',
        'retirement_notes',
    ];

    protected $casts = [
        'amount_requested' => 'decimal:2',
        'budget_available' => 'decimal:2',
        'amount_approved' => 'decimal:2',
        'amount_retired' => 'decimal:2',
        'unused_balance' => 'decimal:2',
        'amount_overspent' => 'decimal:2',
        'refund_amount' => 'decimal:2',
        'reimbursement_amount' => 'decimal:2',
        'start_date' => 'date',
        'end_date' => 'date',
        'requested_date' => 'date',
        'needed_by' => 'date',
        'retirement_due_date' => 'date',
        'submitted_at' => 'datetime',
        'requested_signed_at' => 'datetime',
        'supervisor_reviewed_at' => 'datetime',
        'finance_reviewed_at' => 'datetime',
        'returned_at' => 'datetime',
        'supervisor_signed_at' => 'datetime',
        'approved_at' => 'datetime',
        'approved_signed_at' => 'datetime',
        'paid_at' => 'datetime',
        'payment_date' => 'date',
        'retired_at' => 'datetime',
        'retirement_closed_at' => 'datetime',
        'refund_received_at' => 'date',
        'reimbursement_paid_at' => 'date',
    ];

    public function scopeForOrganization(Builder $query, int $organizationId): Builder
    {
        return $query->where('organization_id', $organizationId);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function supervisorReviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_reviewed_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function financeReviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finance_reviewed_by');
    }

    public function returner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'returned_by');
    }

    public function paymentProof(): BelongsTo
    {
        return $this->belongsTo(AdvanceRequestDocument::class, 'payment_proof_document_id');
    }

    public function refundReceipt(): BelongsTo
    {
        return $this->belongsTo(AdvanceRequestDocument::class, 'refund_receipt_document_id');
    }

    public function reimbursementDocument(): BelongsTo
    {
        return $this->belongsTo(AdvanceRequestDocument::class, 'reimbursement_document_id');
    }

    public function retirementCloser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'retirement_closed_by');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(AdvanceRequestDocument::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(AdvanceRequestItem::class);
    }

    public function retirementItems(): HasMany
    {
        return $this->hasMany(AdvanceRetirementItem::class);
    }

    public function balanceDue(): float
    {
        return max((float) $this->amount_approved - (float) $this->amount_retired, 0);
    }

    public function refundDue(): float
    {
        return max((float) $this->unused_balance - (float) $this->refund_amount, 0);
    }

    public function reimbursementDue(): float
    {
        return max((float) $this->amount_overspent - (float) $this->reimbursement_amount, 0);
    }
}
