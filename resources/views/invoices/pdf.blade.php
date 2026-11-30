<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ ($invoice->billing_source ?? 'matter') === 'special_billing' ? 'Statement of Account' : 'Invoice' }} - {{ $invoice->invoice_number }}</title>
    <style>
        body { font-family: 'DejaVu Sans', Helvetica, Arial, sans-serif; color: #333; font-size: 12px; line-height: 1.4; margin: 0; padding: 0; }
        .header-table, .details-table, .items-table { width: 100%; border-collapse: collapse; }
        .header-table td { vertical-align: top; }
        .firm-name { font-size: 18px; font-weight: bold; text-transform: uppercase; color: #1e293b; }
        .firm-address, .invoice-meta { font-size: 11px; color: #64748b; }
        .invoice-title { font-size: 20px; font-weight: bold; text-align: right; color: #0f172a; text-transform: uppercase; margin-bottom: 5px; }

        .box { background-color: #f8fafc; border: 1px solid #e2e8f0; padding: 10px; margin-top: 20px; }
        .details-table td { padding: 4px 8px; font-size: 11px; }

        .items-table { margin-top: 10px; }
        .items-table th { background-color: #0f172a; color: #fff; text-transform: uppercase; font-size: 10px; padding: 8px; text-align: left; }
        .items-table td { padding: 8px; border-bottom: 1px solid #e2e8f0; font-size: 11px; vertical-align: top; }

        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .bold { font-weight: bold; }
        .text-discount { color: #047857; }

        .totals-section { margin-top: 20px; width: 48%; float: right; }
        .totals-table { width: 100%; border-collapse: collapse; }
        .totals-table td { padding: 6px 8px; font-size: 11px; border-bottom: 1px solid #e2e8f0; }

        .footer { position: fixed; bottom: 0; left: 0; right: 0; text-align: center; font-size: 9px; color: #94a3b8; border-top: 1px solid #e2e8f0; padding-top: 8px; }
    </style>
</head>
<body>

    @php
        $isSpecialBilling = ($invoice->billing_source ?? 'matter') === 'special_billing';

        $clientName = $invoice->client->name
            ?? $invoice->matter?->client?->name
            ?? 'Valued Client';

        $billingContact = $invoice->billing_contact_person
            ?? $invoice->matter?->billing_contact_person
            ?? $invoice->client?->contact_person
            ?? $invoice->matter?->client?->contact_person
            ?? 'Client Billing Department';

        $billingAddress = $invoice->billing_address
            ?? $invoice->matter?->billing_address
            ?? $invoice->client?->address
            ?? $invoice->matter?->client?->address
            ?? '';

        $matterTitle = $invoice->matter?->name
            ?? ($isSpecialBilling
                ? 'Special Retainer / Recurring Billing' . ($invoice->period_key ? " ({$invoice->period_key})" : '')
                : 'N/A');

        $currency = $invoice->currency ?? $invoice->matter?->currency ?? 'PHP';
        $symbol = $currency === 'PHP' ? '₱' : '$';

        // Matter Billing Type Flags
        $billingType = strtolower($invoice->matter?->billing_type ?? 'hourly');
        $isHourly = ! $isSpecialBilling && $billingType === 'hourly';
        $isFixedRate = ! $isSpecialBilling && $billingType === 'fixed_rate';
        $isContingency = ! $isSpecialBilling && $billingType === 'contingency';

        // Tier & Adjustment Flags
        $tier = strtolower($invoice->billing_tier ?? 'standard');
        $billingPercentage = (float) ($invoice->billing_percentage ?? 100.00);
        $isPriority = $isHourly && $tier === 'priority';
        $showRatesAndAmounts = $isHourly && ! $isPriority;

        $tierDiscountPercent = (int) round(100 - $billingPercentage);
        $tierLabel = ucfirst($tier) . " Client Tier Discount ({$tierDiscountPercent}%)";

        // Fee Totals (using stored snapshot fields with legacy fallback)
        if ($isSpecialBilling) {
            $grossFees = (float) $invoice->items->sum('amount');
            $tierDiscountAmount = 0.0;
            $discretionaryAdjustment = 0.0;
            $netFees = $grossFees;
            $vat = (float) $invoice->items->sum('vat_amount');
        } else {
            $netFees = (float) $invoice->subtotal_fees > 0
                ? (float) $invoice->subtotal_fees
                : round((float) $invoice->total_amount / 1.12, 2);

            $vat = (float) $invoice->vat_amount > 0
                ? (float) $invoice->vat_amount
                : round($netFees * 0.12, 2);

            $grossFees = (float) $invoice->gross_fees > 0
                ? (float) $invoice->gross_fees
                : ($isHourly
                    ? $invoice->timeEntries->sum(fn ($e) => round((float) ($e->approved_hours ?? $e->hours) * (float) $e->hourly_rate, 2))
                    : $netFees);

            $tierDiscountAmount = ($isHourly && in_array($tier, ['select', 'preferred']))
                ? ((float) $invoice->tier_discount_amount > 0
                    ? (float) $invoice->tier_discount_amount
                    : max(0, round($grossFees - ($grossFees * ($billingPercentage / 100)), 2)))
                : 0.0;

            $discretionaryAdjustment = (float) ($invoice->discretionary_adjustment ?? 0);
        }

        $hasTierDiscount = $isHourly && $tierDiscountAmount > 0;
        $hasDiscretionaryDiscount = ! $isSpecialBilling && ! $isPriority && $discretionaryAdjustment < 0;
    @endphp

    <!-- Firm Letterhead & Invoice Header -->
    <table class="header-table">
        <tr>
            <td>
                <div class="firm-name">Ortega, Bacorro, Odulio &amp; Calma</div>
                <div class="firm-address">
                    Attorneys-at-Law<br>
                    5th and 6th Floors ALPAP 1 Bldg.<br>
                    140 L.P. Leviste St., Salcedo Village<br>
                    Makati City<br>
                    Email: law@ocbocc.com
                </div>
            </td>
            <td>
                <div class="invoice-title">{{ $isSpecialBilling ? 'STATEMENT OF ACCOUNT' : 'INVOICE' }}</div>
                <div class="invoice-meta text-right">
                    <strong>Invoice No:</strong> {{ $invoice->invoice_number }}<br>
                    @if($invoice->parentInvoice)
                        <span style="color: #0f172a;">
                            <strong>Note:</strong> This supersedes Invoice No. {{ $invoice->parentInvoice->invoice_number }}
                            ({{ $invoice->parentInvoice->issue_date->format('M d, Y') }})
                        </span><br>
                    @endif
                    <strong>Date:</strong> {{ $invoice->issue_date->format('F d, Y') }}<br>
                    <strong>Due Date:</strong> {{ $invoice->due_date->format('F d, Y') }}<br>
                    <strong>Currency:</strong> {{ $currency }}
                </div>
            </td>
        </tr>
    </table>

    <!-- Client and Matter Particulars Box -->
    <div class="box">
        <table class="details-table">
            <tr>
                <td class="bold" style="width: 15%; vertical-align: top;">FOR:</td>
                <td style="width: 35%; vertical-align: top;">
                    <div class="bold">{{ $clientName }}</div>
                    @if($billingAddress)
                        <div style="color: #475569; margin-top: 2px;">{!! nl2br(e($billingAddress)) !!}</div>
                    @endif
                </td>
                <td class="bold" style="width: 15%; vertical-align: top;">{{ $isSpecialBilling ? 'ACCOUNT / FILE:' : 'MATTER FILE:' }}</td>
                <td style="width: 35%; vertical-align: top;">{{ $matterTitle }}</td>
            </tr>
            <tr>
                <td class="bold">ATTENTION:</td>
                <td>{{ $billingContact }}</td>
                <td class="bold">{{ $isSpecialBilling ? 'BILLING PERIOD:' : 'AUTHORITY:' }}</td>
                <td>{{ $isSpecialBilling ? ($invoice->period_key ?? 'Recurring') : ($invoice->matter?->authority ?? 'N/A') }}</td>
            </tr>
            @if($invoice->matter?->case_number || $invoice->matter?->ouref || $invoice->matter?->yref)
                <tr>
                    <td class="bold">YOUR REF:</td>
                    <td>{{ $invoice->matter?->yref ?? 'N/A' }}</td>
                    <td class="bold">OUR REF / CASE NO.:</td>
                    <td>
                        {{ collect([$invoice->matter?->ouref, $invoice->matter?->case_number])->filter()->implode(' | ') ?: 'N/A' }}
                    </td>
                </tr>
            @endif
        </table>
    </div>

    <!-- Billing Terms Summary (For Fixed Rate & Contingency) -->
    @if($isFixedRate || $isContingency)
        <div class="box">
            <h4 style="margin-top: 0; margin-bottom: 5px; text-transform: uppercase; font-size: 11px; color: #475569;">Billing Terms</h4>
            <table class="details-table">
                @if($isFixedRate)
                    <tr>
                        <td class="bold" style="width: 20%;">BILLING TYPE:</td>
                        <td style="width: 30%;">Fixed Rate</td>
                        <td class="bold" style="width: 20%;">FIXED FEE AMOUNT:</td>
                        <td style="width: 30%;">{{ $symbol }}{{ number_format($invoice->matter->fixed_fee_amount, 2) }}</td>
                    </tr>
                @endif

                @if($isContingency)
                    <tr>
                        <td class="bold" style="width: 20%;">BILLING TYPE:</td>
                        <td style="width: 30%;">Contingency</td>
                        <td class="bold" style="width: 20%;">CONTINGENCY RATE:</td>
                        <td style="width: 30%;">{{ $invoice->matter->contingency_percentage }}%</td>
                    </tr>
                    <tr>
                        <td class="bold">SETTLEMENT / JUDGMENT:</td>
                        <td colspan="3">{{ $symbol }}{{ number_format($invoice->matter->settlement_judgment, 2) }}</td>
                    </tr>
                @endif
            </table>
        </div>
    @endif

    @if($isSpecialBilling)
        <!-- Special Billing Schedule of Fees -->
        <h4 style="margin-top: 25px; margin-bottom: 5px; text-transform: uppercase; font-size: 11px; color: #475569;">
            Schedule of Fees ({{ $currency }})
        </h4>
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 55%;">Particulars / Description</th>
                    <th class="text-center" style="width: 15%;">Tax Status</th>
                    <th class="text-right" style="width: 15%;">Fee Amount</th>
                    <th class="text-right" style="width: 15%;">12% VAT</th>
                </tr>
            </thead>
            <tbody>
                @foreach($invoice->items as $item)
                    <tr>
                        <td class="bold">{{ $item->description }}</td>
                        <td class="text-center">{{ (float) $item->vat_amount > 0 ? 'VATable' : 'Non-VAT' }}</td>
                        <td class="text-right bold">{{ $symbol }}{{ number_format($item->amount, 2) }}</td>
                        <td class="text-right">{{ $symbol }}{{ number_format($item->vat_amount, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <!-- Regular Matter Professional Services Itemized Breakdown -->
        <h4 style="margin-top: 25px; margin-bottom: 5px; text-transform: uppercase; font-size: 11px; color: #475569;">
            Professional Services Rendered ({{ $currency }})
        </h4>

        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 12%;">Date</th>
                    <th style="width: 16%;">Timekeeper</th>
                    <th style="width: {{ $showRatesAndAmounts ? '42%' : '62%' }};">Description of Services</th>
                    <th class="text-center" style="width: 10%;">Hours</th>
                    @if($showRatesAndAmounts)
                        <th class="text-right" style="width: 10%;">Rate</th>
                        <th class="text-right" style="width: 10%;">Amount</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach($invoice->timeEntries as $entry)
                    @php
                        $entryDate = $entry->start_time ?? $entry->date;
                        $hours = (float) ($entry->approved_hours ?? $entry->hours ?? 0);
                        $lineAmount = round($hours * (float) $entry->hourly_rate, 2);
                    @endphp
                    <tr>
                        <td>{{ $entryDate ? \Carbon\Carbon::parse($entryDate)->format('m/d/Y') : 'N/A' }}</td>
                        <td class="bold">{{ $entry->user?->name ?? 'Lawyer' }}</td>
                        <td>{{ $entry->formatted_description ?? $entry->description }}</td>
                        <td class="text-center">{{ number_format($hours, 2) }}</td>
                        @if($showRatesAndAmounts)
                            <td class="text-right">{{ $symbol }}{{ number_format($entry->hourly_rate, 2) }}</td>
                            <td class="text-right bold">{{ $symbol }}{{ number_format($lineAmount, 2) }}</td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <!-- Totals Calculation Block -->
    <div class="totals-section">
        <table class="totals-table">
            @if($isPriority)
                {{-- Priority Hourly: Single bundled Professional Fees line (hours × 120% + surcharge) --}}
                <tr>
                    <td class="bold">Professional Fees:</td>
                    <td class="text-right bold">{{ $symbol }}{{ number_format($netFees, 2) }}</td>
                </tr>
            @elseif($isHourly)
                {{-- Standard / Select / Preferred Hourly --}}
                <tr>
                    <td class="bold">Gross Professional Fees:</td>
                    <td class="text-right">{{ $symbol }}{{ number_format($grossFees, 2) }}</td>
                </tr>

                @if($hasTierDiscount)
                    <tr class="text-discount">
                        <td class="bold">Less: {{ $tierLabel }}:</td>
                        <td class="text-right">({{ $symbol }}{{ number_format($tierDiscountAmount, 2) }})</td>
                    </tr>
                @endif

                @if($hasDiscretionaryDiscount)
                    <tr class="text-discount">
                        <td>
                            <strong>Less: Discretionary Fee Discount:</strong>
                            @if($invoice->adjustment_remarks)
                                <div style="font-size: 10px; font-style: italic;">{{ $invoice->adjustment_remarks }}</div>
                            @endif
                        </td>
                        <td class="text-right">({{ $symbol }}{{ number_format(abs($discretionaryAdjustment), 2) }})</td>
                    </tr>
                @endif

                @if($hasTierDiscount || $hasDiscretionaryDiscount)
                    <tr>
                        <td class="bold">Net Professional Fees:</td>
                        <td class="text-right bold">{{ $symbol }}{{ number_format($netFees, 2) }}</td>
                    </tr>
                @endif
            @else
                {{-- Fixed Rate / Contingency / Special Billing --}}
                <tr>
                    <td class="bold">{{ $hasDiscretionaryDiscount ? 'Gross Professional Fees:' : 'Our Fees:' }}</td>
                    <td class="text-right {{ $hasDiscretionaryDiscount ? '' : 'bold' }}">{{ $symbol }}{{ number_format($grossFees, 2) }}</td>
                </tr>

                @if($hasDiscretionaryDiscount)
                    <tr class="text-discount">
                        <td>
                            <strong>Less: Discretionary Fee Discount:</strong>
                            @if($invoice->adjustment_remarks)
                                <div style="font-size: 10px; font-style: italic;">{{ $invoice->adjustment_remarks }}</div>
                            @endif
                        </td>
                        <td class="text-right">({{ $symbol }}{{ number_format(abs($discretionaryAdjustment), 2) }})</td>
                    </tr>

                    <tr>
                        <td class="bold">Net Professional Fees:</td>
                        <td class="text-right bold">{{ $symbol }}{{ number_format($netFees, 2) }}</td>
                    </tr>
                @endif
            @endif

            <tr>
                <td class="bold">+ 12% VAT:</td>
                <td class="text-right bold">{{ $symbol }}{{ number_format($vat, 2) }}</td>
            </tr>
            <tr style="background-color: #f1f5f9;">
                <td class="bold" style="font-size: 12px;">Total ({{ $currency }}):</td>
                <td class="text-right bold" style="font-size: 13px;">{{ $symbol }}{{ number_format($invoice->total_amount, 2) }}</td>
            </tr>
        </table>
    </div>

    <!-- Remarks / Payment Advice -->
    @if($invoice->remarks)
        <div style="clear: both; margin-top: 40px; font-size: 11px;">
            <strong>Remarks / Payment Instructions:</strong><br>
            {{ $invoice->remarks }}
        </div>
    @endif

    <div class="footer">
        Please make checks payable to <strong>Ortega, Bacorro, Odulio, Calma &amp; Carbonell</strong>. Thank you for your continued confidence and patronage.
    </div>

</body>
</html>