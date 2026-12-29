<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MatterMilestone extends Model
{
    protected $fillable = [
        'matter_id', 'name', 'description', 'sequence', 'fee_amount', 'status',
        'target_date', 'completed_at', 'completed_by', 'created_by',
    ];

    protected $casts = [
        'fee_amount' => 'decimal:2',
        'target_date' => 'date',
        'completed_at' => 'date',
    ];

    public function matter(): BelongsTo
    {
        return $this->belongsTo(Matter::class);
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class, 'milestone_id');
    }

    public function completer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }
}
