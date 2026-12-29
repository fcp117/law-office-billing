<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    public const STATUSES = [
        'Draft', 'For Sending', 'Sent', 'Partially Paid', 'Paid', 'Disputed', 'Void', 'Superseded',
    ];

    public const FORMATS = [
        'period_summary', 'itemized_entries', 'narrative_summary',
    ];

    protected $fillable = [
        'matter_id',
        'client_id',
        'parent_invoice_id',
        'invoice_number',
        'billing_tier',
        'billing_percentage',
        'gross_fees',
        'tier_discount_amount',
        'discretionary_adjustment',
        'subtotal_fees',
        'vat_amount',
        'issue_date',
        'due_date',
        'total_amount',
        'status',
        'remarks',
        'adjustment_remarks',
        'dispute_reason',
        'revision_reason',
        'created_by',
        'billing_contact_person',
        'billing_address',
        'currency',
        'billing_source',
        'period_key',
        'invoice_format',
        'billing_period_start',
        'billing_period_end',
        'summary_description',
        'fee_cap_amount',
        'fee_cap_consumed_before',
        'fee_cap_consumed_this_invoice',
        'milestone_id',
        'submitted_for_sending_at',
        'sent_at',
        'sent_by',
        'delivery_method',
        'sent_to',
    ];

    protected $casts = [
        'issue_date' => 'date',
        'due_date' => 'date',
        'gross_fees' => 'decimal:2',
        'tier_discount_amount' => 'decimal:2',
        'discretionary_adjustment' => 'decimal:2',
        'subtotal_fees' => 'decimal:2',
        'vat_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'fee_cap_amount' => 'decimal:2',
        'fee_cap_consumed_before' => 'decimal:2',
        'fee_cap_consumed_this_invoice' => 'decimal:2',
        'billing_period_start' => 'date',
        'billing_period_end' => 'date',
        'submitted_for_sending_at' => 'datetime',
        'sent_at' => 'datetime',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function matter()
    {
        return $this->belongsTo(Matter::class);
    }

    public function items()
    {
        // Special Billing items (retainers, secondments, directors' fees).
        return $this->hasMany(InvoiceItem::class);
    }

    public function lines()
    {
        // Ordinary matter-billing presentation lines. Kept separate from special billing items.
        return $this->hasMany(InvoiceLine::class)->orderBy('sort_order');
    }

    public function milestone()
    {
        return $this->belongsTo(MatterMilestone::class);
    }

    public function timeEntries()
    {
        return $this->hasMany(TimeEntry::class);
    }

    public function sentBy()
    {
        return $this->belongsTo(User::class, 'sent_by');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getEffectiveBillingContactAttribute(): string
    {
        return $this->billing_contact_person
            ?: $this->client?->contact_person
            ?: 'Client Billing Department';
    }

    public function getEffectiveBillingAddressAttribute(): ?string
    {
        return $this->billing_address ?: $this->client?->address;
    }

    public function parentInvoice()
    {
        return $this->belongsTo(Invoice::class, 'parent_invoice_id');
    }

    public function revisions()
    {
        return $this->hasMany(Invoice::class, 'parent_invoice_id');
    }
}