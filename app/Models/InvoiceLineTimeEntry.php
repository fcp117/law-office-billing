<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceLineTimeEntry extends Model
{
    protected $table = 'invoice_line_time_entries';

    protected $fillable = [
        'invoice_line_id', 'time_entry_id', 'allocated_hours', 'gross_amount',
        'tier_adjusted_amount', 'billed_amount',
    ];

    protected $casts = [
        'allocated_hours' => 'decimal:2',
        'gross_amount' => 'decimal:2',
        'tier_adjusted_amount' => 'decimal:2',
        'billed_amount' => 'decimal:2',
    ];

    public function invoiceLine(): BelongsTo
    {
        return $this->belongsTo(InvoiceLine::class);
    }

    public function timeEntry(): BelongsTo
    {
        return $this->belongsTo(TimeEntry::class);
    }
}
