<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice - {{ $invoice->invoice_number }}</title>
    <style>
        @page {
            margin: 32px 36px;
        }
        body {
            font-family: DejaVu Sans, Helvetica, Arial, sans-serif;
            font-size: 10px;
            color: #1e293b;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-table td {
            vertical-align: top;
        }
        .firm-name {
            font-size: 14px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #0f172a;
        }
        .firm-address {
            font-size: 9px;
            color: #64748b;
            margin-top: 3px;
            line-height: 1.45;
        }
        .doc-title {
            font-size: 16px;
            font-weight: bold;
            text-transform: uppercase;
            color: #0f172a;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }
        .status-badge {
            display: inline-block;
            padding: 2px 8px;
            font-size: 8.5px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            border-radius: 3px;
            margin-bottom: 6px;
            border: 1px solid #cbd5e1;
        }
        .status-draft { background-color: #e2e8f0; color: #1e293b; border-color: #94a3b8; }
        .status-for-sending { background-color: #fef3c7; color: #92400e; border-color: #fcd34d; }
        .status-sent { background-color: #dbeafe; color: #1e40af; border-color: #93c5fd; }
        .status-partially-paid { background-color: #cffafe; color: #155e75; border-color: #67e8f9; }
        .status-paid { background-color: #d1fae5; color: #065f46; border-color: #6ee7b7; }
        .status-disputed { background-color: #ffe4e6; color: #9f1239; border-color: #fda4af; }
        .status-superseded { background-color: #cbd5e1; color: #334155; border-color: #64748b; }

        .meta-text {
            font-size: 9px;
            color: #475569;
            line-height: 1.5;
        }
        .box {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 10px 12px;
            margin-top: 14px;
        }
        .box td {
            font-size: 9px;
            padding: 2px 4px;
            vertical-align: top;
        }
        .label {
            font-weight: bold;
            color: #334155;
        }
        .section-title {
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #475569;
            margin: 16px 0 6px 0;
        }
        .data-table {
            border: 1px solid #e2e8f0;
        }
        .data-table th {
            background-color: #0f172a;
            color: #ffffff;
            font-size: 8.5px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            padding: 6px 7px;
            text-align: left;
        }
        .data-table td {
            font-size: 9px;
            padding: 6px 7px;
            border-top: 1px solid #e2e8f0;
            vertical-align: top;
            color: #334155;
        }
        .data-table tr:nth-child(even) td {
            background-color: #fcfcfd;
        }
        .text-right { text-align: right !important; }
        .text-center { text-align: center !important; }
        .font-bold { font-weight: bold; }
        .font-mono { font-family: DejaVu Sans Mono, monospace; }
        .text-emerald { color: #047857; }
        .text-muted { color: #64748b; }

        .summary-box {
            border: 1px solid #e2e8f0;
            background-color: #ffffff;
            padding: 10px 12px;
            border-radius: 4px;
            font-size: 9.5px;
            color: #334155;
            white-space: pre-line;
        }
        .services-list {
            margin: 0;
            padding-left: 16px;
            font-size: 9.5px;
            color: #334155;
        }
        .services-list li {
            margin-bottom: 4px;
        }

        .totals-wrapper {
            margin-top: 16px;
            width: 100%;
        }
        .totals-table {
            width: 300px;
            margin-left: auto;
            border: 1px solid #e2e8f0;
        }
        .totals-table td {
            font-size: 9.5px;
            padding: 6px 9px;
            border-bottom: 1px solid #e2e8f0;
        }
        .totals-table tr.total-row td {
            background-color: #f1f5f9;
            font-weight: bold;
            font-size: 10.5px;
            color: #0f172a;
            border-bottom: none;
        }

        .remarks-block {
            margin-top: 18px;
            padding-top: 10px;
            border-top: 1px solid #e2e8f0;
            font-size: 9px;
            color: #475569;
        }
        .footer {
            margin-top: 28px;
            padding-top: 10px;
            border-top: 1px solid #e2e8f0;
            text-align: center;
            font-size: 8px;
            color: #94a3b8;
        }
        .watermark-superseded {
            position: fixed;
            top: 40%;
            left: 18%;
            font-size: 56px;
            font-weight: bold;
            color: rgba(100, 116, 139, 0.14);
            transform: rotate(-30deg);
            text-transform: uppercase;
            z-index: -1;
        }
    </style>
</head>
<body>
    @php
        $isSpecialBilling = ($invoice->billing_source ?? null) === 'special_billing';
        $currency = $invoice->currency ?? $invoice->matter?->currency ?? 'PHP';
        $symbol = $currency === 'PHP' ? '₱' : '$';

        $clientName = $invoice->client?->name
            ?? $invoice->matter?->client?->name
            ?? 'Valued Client';

        $billingContact = $invoice->billing_contact_person
            ?: $invoice->matter?->billing_contact_person
            ?: $invoice->client?->contact_person
            ?: $invoice->matter?->client?->contact_person
            ?: 'Client Billing Department';

        $billingAddress = $invoice->billing_address
            ?: $invoice->matter?->billing_address
            ?: $invoice->client?->address
            ?: $invoice->matter?->client?->address
            ?: '';

        $matterTitle = $invoice->matter?->name
            ?? ($isSpecialBilling
                ? ($invoice->period_key
                    ? "Special Retainer / Recurring Billing ({$invoice->period_key})"
                    : 'Special Retainer / Recurring Billing')
                : 'N/A');

        $billingType = strtolower($invoice->matter?->billing_type ?? 'hourly');
        $isHourly = !$isSpecialBilling && $billingType === 'hourly';
        $isFixedRate = !$isSpecialBilling && $billingType === 'fixed_rate';
        $isContingency = !$isSpecialBilling && $billingType === 'contingency';

        $tierKey = strtolower($invoice->billing_tier ?? 'standard');
        $billingPercentage = (float) ($invoice->billing_percentage ?? 100);
        $isPriority = $isHourly && $tierKey === 'priority';

        $tierNames = [
            'priority' => 'Priority',
            'select' => 'Select',
            'preferred' => 'Preferred',
            'standard' => 'Standard',
        ];
        $tierName = $tierNames[$tierKey] ?? 'Standard';
        $tierDiscountPercent = (int) round(100 - $billingPercentage);

        // Totals calculation (matching Show.vue snapshot fallback logic)
        $specialBaseFees = $invoice->items->sum(fn ($i) => (float) ($i->amount ?? 0));
        $specialVatAmount = $invoice->items->sum(fn ($i) => (float) ($i->vat_amount ?? 0));

        $computedRawHourlyGross = $invoice->timeEntries->sum(function ($entry) {
            $hrs = (float) ($entry->approved_hours ?? $entry->hours ?? 0);
            return round($hrs * (float) ($entry->hourly_rate ?? 0), 2);
        });

        if ($isSpecialBilling) {
            $grossFees = $specialBaseFees;
            $netFees = $specialBaseFees;
            $vatAmount = $specialVatAmount;
        } else {
            $grossFees = (float) ($invoice->gross_fees ?? 0) > 0
                ? (float) $invoice->gross_fees
                : ($isHourly ? $computedRawHourlyGross : ((float) ($invoice->subtotal_fees ?? 0) ?: ((float) $invoice->total_amount / 1.12)));

            $netFees = (float) ($invoice->subtotal_fees ?? 0) > 0
                ? (float) $invoice->subtotal_fees
                : ((float) $invoice->total_amount / 1.12);

            $vatAmount = (float) ($invoice->vat_amount ?? 0) > 0
                ? (float) $invoice->vat_amount
                : ($netFees * 0.12);
        }

        $tierDiscountAmount = 0.0;
        if ($isHourly && in_array($tierKey, ['select', 'preferred'])) {
            $tierDiscountAmount = (float) ($invoice->tier_discount_amount ?? 0) > 0
                ? (float) $invoice->tier_discount_amount
                : max(0, $grossFees - ($grossFees * ($billingPercentage / 100)));
        }

        $discretionaryAdjustment = (float) ($invoice->discretionary_adjustment ?? 0);
        $hasTierDiscount = $isHourly && $tierDiscountAmount > 0;
        $hasDiscretionaryDiscount = !$isPriority && $discretionaryAdjustment < 0;

        // Format flags with safe defaults
        $showSummary = $format['show_summary'] ?? true;
        $showPeriod = $format['show_period'] ?? true;
        $showServices = $format['show_services'] ?? false;
        $showTimeEntries = $format['show_time_entries'] ?? true;
        $showHoursRates = ($format['show_hours_rates'] ?? true) && !$isPriority;

        $statusRaw = $invoice->status ?? 'Draft';
        $statusClass = 'status-' . \Illuminate\Support\Str::slug($statusRaw);
        $fmtMoney = fn ($v) => $symbol . number_format((float) $v, 2);
    @endphp

    @if($statusRaw === 'Superseded')
        <div class="watermark-superseded">SUPERSEDED</div>
    @endif

    <!-- Letterhead & Invoice Header -->
    <table class="header-table">
        <tr>
            <td style="width: 55%;">
                <div class="firm-name">Ortega, Bacorro, Odulio &amp; Calma</div>
                <div class="firm-address">
                    Attorneys-at-Law<br>
                    5th and 6th Floors ALPAP 1 Bldg.<br>
                    140 L.P. Leviste St., Salcedo Village<br>
                    Makati City<br>
                    Email: law@ocbocc.com
                </div>
            </td>
            <td class="text-right" style="width: 45%;">
                <div class="doc-title">{{ $isSpecialBilling ? 'STATEMENT OF ACCOUNT' : 'INVOICE' }}</div>
                <div class="status-badge {{ $statusClass }}">
                    STATUS: {{ strtoupper($statusRaw) }}
                </div>
                <div class="meta-text">
                    <strong>Invoice No:</strong> {{ $invoice->invoice_number }}<br>
                    @if($invoice->parentInvoice)
                        <span style="color: #0f172a;">
                            <strong>Note:</strong> Supersedes Invoice No. {{ $invoice->parentInvoice->invoice_number }}
                            ({{ \Carbon\Carbon::parse($invoice->parentInvoice->issue_date)->format('F j, Y') }})
                        </span><br>
                    @endif
                    <strong>Date:</strong> {{ $invoice->issue_date ? \Carbon\Carbon::parse($invoice->issue_date)->format('F j, Y') : 'N/A' }}<br>
                    <strong>Due Date:</strong> {{ $invoice->due_date ? \Carbon\Carbon::parse($invoice->due_date)->format('F j, Y') : 'N/A' }}<br>
                    <strong>Currency:</strong> {{ $currency }}
                </div>
            </td>
        </tr>
    </table>

    <!-- Client & Matter Details -->
    <div class="box">
        <table>
            <tr>
                <td class="label" style="width: 15%;">FOR:</td>
                <td style="width: 35%;">
                    <div class="font-bold">{{ $clientName }}</div>
                    @if($billingAddress)
                        <div class="text-muted" style="white-space: pre-line; margin-top: 2px;">{{ $billingAddress }}</div>
                    @endif
                </td>
                <td class="label" style="width: 16%;">{{ $isSpecialBilling ? 'ACCOUNT / FILE:' : 'MATTER FILE:' }}</td>
                <td style="width: 34%;">{{ $matterTitle }}</td>
            </tr>
            <tr>
                <td class="label">ATTENTION:</td>
                <td>{{ $billingContact }}</td>
                <td class="label">{{ $isSpecialBilling ? 'BILLING PERIOD:' : 'AUTHORITY:' }}</td>
                <td>{{ $isSpecialBilling ? ($invoice->period_key ?? 'Recurring') : ($invoice->matter?->authority ?? 'N/A') }}</td>
            </tr>
            @if($invoice->matter?->case_number || $invoice->matter?->ouref || $invoice->matter?->yref)
                <tr>
                    <td class="label">YOUR REF:</td>
                    <td class="font-mono">{{ $invoice->matter?->yref ?? 'N/A' }}</td>
                    <td class="label">OUR REF / CASE:</td>
                    <td>
                        @if($invoice->matter?->ouref)
                            <span class="font-mono">{{ $invoice->matter->ouref }}</span>
                        @endif
                        @if($invoice->matter?->ouref && $invoice->matter?->case_number)
                            |
                        @endif
                        @if($invoice->matter?->case_number)
                            {{ $invoice->matter->case_number }}
                        @endif
                    </td>
                </tr>
            @endif
            @if($showPeriod && ($invoice->period_start || $invoice->period_end))
                <tr>
                    <td class="label">PERIOD COVERED:</td>
                    <td colspan="3" class="font-bold">
                        {{ $invoice->period_start ? \Carbon\Carbon::parse($invoice->period_start)->format('F j, Y') : 'N/A' }}
                        &ndash;
                        {{ $invoice->period_end ? \Carbon\Carbon::parse($invoice->period_end)->format('F j, Y') : 'N/A' }}
                    </td>
                </tr>
            @endif
        </table>
    </div>

    <!-- Fixed Rate / Contingency Billing Terms -->
    @if($isFixedRate || $isContingency)
        <div class="box" style="margin-top: 10px;">
            <div style="font-size: 8px; font-weight: bold; text-transform: uppercase; color: #64748b; margin-bottom: 4px;">
                Billing Terms
            </div>
            <table>
                @if($isFixedRate)
                    <tr>
                        <td class="label" style="width: 22%;">BILLING TYPE:</td>
                        <td style="width: 28%;">Fixed Rate</td>
                        <td class="label" style="width: 22%;">FIXED FEE AMOUNT:</td>
                        <td style="width: 28%;">{{ $fmtMoney($invoice->matter?->fixed_fee_amount ?? 0) }}</td>
                    </tr>
                @endif
                @if($isContingency)
                    <tr>
                        <td class="label" style="width: 22%;">BILLING TYPE:</td>
                        <td style="width: 28%;">Contingency</td>
                        <td class="label" style="width: 22%;">CONTINGENCY RATE:</td>
                        <td style="width: 28%;">{{ $invoice->matter?->contingency_percentage ?? 0 }}%</td>
                    </tr>
                    <tr>
                        <td class="label">SETTLEMENT / JUDGMENT:</td>
                        <td colspan="3">{{ $fmtMoney($invoice->matter?->settlement_judgment ?? 0) }}</td>
                    </tr>
                @endif
            </table>
        </div>
    @endif

    <!-- Format A: Summary of Work Done -->
    @if($showSummary && !empty($invoice->summary_text))
        <div class="section-title">Summary of Services Rendered</div>
        <div class="summary-box">{{ $invoice->summary_text }}</div>
    @endif

    <!-- Format C: Services Done (Without Time Entries) -->
    @if($showServices && !empty($invoice->services_list))
        <div class="section-title">Services Rendered</div>
        <div class="summary-box">
            <ul class="services-list">
                @foreach($invoice->services_list as $service)
                    <li>{{ $service }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Special Billing Items Table -->
    @if($isSpecialBilling)
        <div class="section-title">Schedule of Fees ({{ $currency }})</div>
        <table class="data-table">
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
                        <td class="font-bold">{{ $item->description }}</td>
                        <td class="text-center">{{ (float) ($item->vat_amount ?? 0) > 0 ? 'VATable' : 'Non-VAT' }}</td>
                        <td class="text-right font-bold">{{ $fmtMoney($item->amount ?? 0) }}</td>
                        <td class="text-right">{{ $fmtMoney($item->vat_amount ?? 0) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @elseif($showTimeEntries && $invoice->timeEntries->isNotEmpty())
        <!-- Format B: Detailed Time Entries (with optional Hours, Rate & Amount) -->
        <div class="section-title">Detailed Time Entries ({{ $currency }})</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 12%;">Date</th>
                    <th style="width: 16%;">Timekeeper</th>
                    <th style="width: {{ $showHoursRates ? '42%' : '72%' }};">Description of Services</th>
                    @if($showHoursRates)
                        <th class="text-center" style="width: 8%;">Hours</th>
                        <th class="text-right" style="width: 11%;">Rate</th>
                        <th class="text-right" style="width: 11%;">Amount</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach($invoice->timeEntries as $entry)
                    @php
                        $hrs = (float) ($entry->approved_hours ?? $entry->hours ?? 0);
                        $rate = (float) ($entry->hourly_rate ?? 0);
                        $lineAmount = round($hrs * $rate, 2);
                        $entryDate = $entry->start_time ?? $entry->date;
                    @endphp
                    <tr>
                        <td>{{ $entryDate ? \Carbon\Carbon::parse($entryDate)->format('m/d/Y') : 'N/A' }}</td>
                        <td class="font-bold">{{ $entry->user?->name ?? 'Lawyer' }}</td>
                        <td>{{ $entry->formatted_description ?: $entry->description }}</td>
                        @if($showHoursRates)
                            <td class="text-center">{{ number_format($hrs, 2) }}</td>
                            <td class="text-right">{{ $fmtMoney($rate) }}</td>
                            <td class="text-right font-bold">{{ $fmtMoney($lineAmount) }}</td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <!-- Totals Calculation Block -->
    <div class="totals-wrapper">
        <table class="totals-table">
            @if($isPriority)
                <tr>
                    <td><strong>Professional Fees:</strong></td>
                    <td class="text-right font-bold">{{ $fmtMoney($netFees) }}</td>
                </tr>
            @elseif($isHourly)
                <tr>
                    <td><strong>Gross Professional Fees:</strong></td>
                    <td class="text-right">{{ $fmtMoney($grossFees) }}</td>
                </tr>
                @if($hasTierDiscount)
                    <tr>
                        <td class="text-emerald">
                            <strong>Less: {{ $tierName }} Client Tier Discount ({{ $tierDiscountPercent }}%):</strong>
                        </td>
                        <td class="text-right text-emerald">({{ $fmtMoney($tierDiscountAmount) }})</td>
                    </tr>
                @endif
                @if($hasDiscretionaryDiscount)
                    <tr>
                        <td class="text-emerald">
                            <strong>Less: Discretionary Fee Discount:</strong>
                            @if($invoice->adjustment_remarks)
                                <div style="font-size: 8px; font-style: italic;">{{ $invoice->adjustment_remarks }}</div>
                            @endif
                        </td>
                        <td class="text-right text-emerald">({{ $fmtMoney(abs($discretionaryAdjustment)) }})</td>
                    </tr>
                @endif
                @if($hasTierDiscount || $hasDiscretionaryDiscount)
                    <tr>
                        <td><strong>Net Professional Fees:</strong></td>
                        <td class="text-right font-bold">{{ $fmtMoney($netFees) }}</td>
                    </tr>
                @endif
            @else
                <tr>
                    <td><strong>{{ $hasDiscretionaryDiscount ? 'Gross Professional Fees:' : 'Our Fees:' }}</strong></td>
                    <td class="text-right font-bold">{{ $fmtMoney($grossFees) }}</td>
                </tr>
                @if($hasDiscretionaryDiscount)
                    <tr>
                        <td class="text-emerald">
                            <strong>Less: Discretionary Fee Discount:</strong>
                            @if($invoice->adjustment_remarks)
                                <div style="font-size: 8px; font-style: italic;">{{ $invoice->adjustment_remarks }}</div>
                            @endif
                        </td>
                        <td class="text-right text-emerald">({{ $fmtMoney(abs($discretionaryAdjustment)) }})</td>
                    </tr>
                    <tr>
                        <td><strong>Net Professional Fees:</strong></td>
                        <td class="text-right font-bold">{{ $fmtMoney($netFees) }}</td>
                    </tr>
                @endif
            @endif

            <tr>
                <td><strong>+ 12% VAT:</strong></td>
                <td class="text-right font-bold">{{ $fmtMoney($vatAmount) }}</td>
            </tr>
            <tr class="total-row">
                <td>Total ({{ $currency }}):</td>
                <td class="text-right">{{ $fmtMoney($invoice->total_amount) }}</td>
            </tr>
        </table>
    </div>

    <!-- Remarks / Payment Instructions -->
    @if($invoice->remarks)
        <div class="remarks-block">
            <strong style="color: #0f172a;">Remarks / Payment Instructions:</strong><br>
            <div style="margin-top: 3px; white-space: pre-line;">{{ $invoice->remarks }}</div>
        </div>
    @endif

    <!-- Footer -->
    <div class="footer">
        Please make checks payable to <strong>Ortega, Bacorro, Odulio, Calma &amp; Carbonell</strong>.
        Thank you for your continued confidence and patronage.
    </div>
</body>
</html>
