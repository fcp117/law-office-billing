<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Matter extends Model
{
    public const CURRENCIES = ['PHP', 'USD'];

    public const BILLING_TIERS = [
        'priority'  => ['label' => 'Priority (120%)', 'percentage' => 120.00],
        'standard'  => ['label' => 'Standard (100%)', 'percentage' => 100.00],
        'select'    => ['label' => 'Select (80%)', 'percentage' => 80.00],
        'preferred' => ['label' => 'Preferred (70%)', 'percentage' => 70.00],
    ];

    public const PRACTICE_AREAS = [
        'Corporate & Commercial'   => 'CORP',
        'Litigation & Dispute Resolution - Criminal' => 'LIT-CR',
        'Litigation & Dispute Resolution - Civil' => 'LIT-CV',
        'Labor & Employment'       => 'LAB',
        'Intellectual Property'    => 'IP',
        'Intellecual Property Litigation' => 'IPLIT',
        'Maritime & Admiralty'     => 'MAR',
        'Taxation'                 => 'TAX',
        'Real Estate & Property'   => 'RE',
        'Immigration'              => 'IMM',
        'Administrative & Regulatory' => 'ADM',
        'Special Projects'         => 'SP',
        'Estate'                   => 'EST',
    ];

    protected $fillable = [
        'name',
        'description',
        'practice_area',
        'type',
        'client_id',
        'authority',
        'party_represented',
        'party_represented_role',
        'party_adverse',
        'party_adverse_role',
        'status',
        'start_date',
        'closing_date',
        'remarks',
        'billing_type',
        'billing_tier',
        'billing_percentage',
        'currency',
        'contingency_percentage',
        'settlement_judgment',
        'fixed_fee_amount',
        'fee_cap_amount',
        'invoice_format',
        'created_by',
        'modified_by',
        'billing_contact_person',
        'billing_address',
        'case_number',
        'ouref',
        'yref',
    ];

    protected $appends = [
        'currency_symbol',
        'billing_tier_label',
    ];

    protected $casts = [
        'start_date' => 'date',
        'closing_date' => 'date',
        'billing_percentage' => 'decimal:2',
        'contingency_percentage' => 'decimal:2',
        'settlement_judgment' => 'decimal:2',
        'fixed_fee_amount' => 'decimal:2',
        'fee_cap_amount' => 'decimal:2',
    ];

    public function getCurrencySymbolAttribute(): string
    {
        return ($this->currency ?? 'PHP') === 'PHP' ? '₱' : '$';
    }

    public function getBillingTierLabelAttribute(): string
    {
        $tier = $this->billing_tier ?? 'standard';
        return self::BILLING_TIERS[$tier]['label']
            ?? ('Custom (' . number_format((float) ($this->billing_percentage ?? 100), 0) . '%)');
    }

    public function getBillingTierNameAttribute(): string
    {
        $tier = $this->billing_tier ?? 'standard';
        return match ($tier) {
            'priority'  => 'Priority',
            'select'    => 'Select',
            'preferred' => 'Preferred',
            default     => 'Standard',
        };
    }
    
    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function modifier()
    {
        return $this->belongsTo(User::class, 'modified_by');
    }

    public function users()
    {
        return $this->belongsToMany(User::class)
                    ->withPivot('assignment_role')
                    ->withTimestamps();
    }

    public function events()
    {
        return $this->hasMany(Event::class);
    }

    public function tasks()
    {
        return $this->hasMany(Task::class);
    }

    public function timeEntries()
    {
        return $this->hasMany(TimeEntry::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function milestones()
    {
        return $this->hasMany(MatterMilestone::class)->orderBy('sequence');
    }

    public function lawyerRates()
    {
        return $this->hasMany(LawyerRate::class);
    }

    public function getTotalUnpaidAmountAttribute(): float
    {
        return (float) $this->invoices
            ->where('status', '!=', 'Superseded')
            ->sum(function ($invoice) {
                $paid = $invoice->relationLoaded('payments')
                    ? $invoice->payments->sum('amount')
                    : $invoice->payments()->sum('amount');

                return max(0, (float) $invoice->total_amount - (float) $paid);
            });
    }

    public function applyBillingTier(float $amount): float
    {
        if (strtolower($this->billing_type ?? '') !== 'hourly') {
            return round($amount, 2);
        }

        $percentage = (float) ($this->billing_percentage ?? 100.00);
        return round($amount * ($percentage / 100), 2);
    }

    protected static function booted(): void
    {
        static::created(function (Matter $matter) {
            if (empty($matter->ouref)) {
                $matter->updateQuietly([
                    'ouref' => $matter->generateOuref(),
                ]);
            }
        });
    }

    public function generateOuref(): string
    {
        $abbr = self::PRACTICE_AREAS[$this->practice_area] ?? 'GEN';
        $year = ($this->start_date ?? $this->created_at ?? now())->format('Y');
        $clientPart = str_pad((string) $this->client_id, 3, '0', STR_PAD_LEFT);
        $matterPart = str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);

        return "{$abbr}-{$year}-{$clientPart}-{$matterPart}";
    }
}