<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class InvoiceLine extends Model
{
    protected $fillable = [
        'invoice_id', 'line_type', 'description', 'hours', 'hourly_rate',
        'gross_amount', 'tier_adjusted_amount', 'amount', 'sort_order',
    ];

    protected $casts = [
        'hours' => 'decimal:2',
        'hourly_rate' => 'decimal:2',
        'gross_amount' => 'decimal:2',
        'tier_adjusted_amount' => 'decimal:2',
        'amount' => 'decimal:2',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function timeEntries(): BelongsToMany
    {
        return $this->belongsToMany(TimeEntry::class, 'invoice_line_time_entries')
            ->withPivot(['allocated_hours', 'gross_amount', 'tier_adjusted_amount', 'billed_amount'])
            ->withTimestamps();
    }
}
