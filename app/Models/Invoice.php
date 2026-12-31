<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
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
        'period_start',
        'period_end',
        'summary_text',
        'services_list',
        'default_print_options',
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
        'period_start' => 'date',
        'period_end' => 'date',
        // 'summary_text' does not need a cast (it's already a plain text/string column)
        'services_list' => 'array',
        'default_print_options' => 'array',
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
        return $this->hasMany(InvoiceItem::class);
    }

    public function timeEntries()
    {
        return $this->hasMany(TimeEntry::class);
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