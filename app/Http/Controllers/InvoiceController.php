<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Matter;
use App\Models\Invoice;
use Inertia\Inertia;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;

class InvoiceController extends Controller
{
    /**
     * Generate an invoice for unbilled time entries belonging to a Matter.
     */
    /**
     * Generate an invoice for unbilled time entries belonging to a Matter.
     */
    public function store(Request $request, Matter $matter)
    {
        abort_unless($request->user()->role === 'Partner', 403, 'Only Partners can generate invoices.');

        $request->validate([
            'issue_date' => 'required|date',
            'due_date' => 'required|date|after_or_equal:issue_date',
            'remarks' => 'nullable|string',
            'adjustment_remarks' => 'nullable|string|max:255',
            'settlement_judgment' => 'nullable|numeric',
            'discretionary_amount' => 'nullable|numeric|min:0',
        ]);

        $billingType = strtolower($matter->billing_type);
        $status = strtolower($matter->status);

        // 1. Enforce "Ripe for Billing" rules
        if (in_array($billingType, ['fixed_rate', 'contingency']) && $status !== 'completed') {
            return back()->withErrors(['message' => 'Fixed Rate and Contingency matters can only be billed once marked as "Completed".']);
        }

        if (in_array($billingType, ['fixed_rate', 'contingency']) && $matter->invoices()->where('status', '!=', 'Superseded')->count() > 0) {
            return back()->withErrors(['message' => 'This matter has already been billed.']);
        }

        $grossFees = 0.00;
        $tierDiscountAmount = 0.00;
        $discretionaryAdjustment = 0.00;
        $subtotalFees = 0.00;
        $tierKey = 'standard';
        $billingPercentage = 100.00;

        // Default system-generated content for non-hourly matters
        $systemContent = [
            'period_start' => null,
            'period_end' => null,
            'summary_text' => 'Professional legal services rendered for the matter.',
            'services_list' => [],
        ];

        // 2. Calculate Subtotal based on Matter Billing Type
        if ($billingType === 'fixed_rate') {
            $grossFees = (float) $matter->fixed_fee_amount;
            $subtotalFees = $grossFees;

            if ($subtotalFees <= 0) {
                return back()->withErrors(['message' => 'Cannot bill: Fixed fee amount is zero or not set.']);
            }
        } elseif ($billingType === 'contingency') {
            $settlement = (float) ($request->settlement_judgment ?? $matter->settlement_judgment ?? 0);
            $percentage = (float) ($matter->contingency_percentage ?? 0);

            if ($settlement <= 0) {
                return back()->withErrors(['message' => 'Cannot bill: A Settlement or Judgment amount is required.']);
            }
            if ($percentage <= 0) {
                return back()->withErrors(['message' => 'Cannot bill: Contingency percentage is not set.']);
            }

            $grossFees = round($settlement * ($percentage / 100), 2);
            $subtotalFees = $grossFees;
        } elseif ($billingType === 'hourly') {
            $unbilledEntries = $matter->timeEntries()
                ->whereNull('invoice_id')
                ->where('is_written_off', false)
                ->get();

            if ($unbilledEntries->isEmpty()) {
                return back()->withErrors(['message' => 'Cannot bill: No unbilled time entries found.']);
            }

            if ($unbilledEntries->contains(fn ($entry) => $entry->approved_hours === null)) {
                return back()->withErrors(['message' => 'Cannot bill: All unbilled time entries must have Partner-approved hours before generating an invoice.']);
            }

            // Compute system-generated period, summary, and services list
            $systemContent = $this->buildSystemContentFromEntries($unbilledEntries);

            $tierKey = strtolower($matter->billing_tier ?? 'standard');
            $billingPercentage = (float) ($matter->billing_percentage ?? 100.00);

            $grossFees = round($unbilledEntries->sum(
                fn ($entry) => round((float) $entry->approved_hours * (float) $entry->hourly_rate, 2)
            ), 2);

            $tierAdjustedFees = round($matter->applyBillingTier($grossFees), 2);
            $inputAmount = round((float) ($request->discretionary_amount ?? 0), 2);

            if ($tierKey === 'priority') {
                // Priority: 120% rate + positive discretionary surcharge bundled into subtotal
                $tierDiscountAmount = 0.00;
                $discretionaryAdjustment = $inputAmount; // >= 0
                $subtotalFees = round($tierAdjustedFees + $discretionaryAdjustment, 2);
            } else {
                // Standard (100%), Select (80%), Preferred (70%): tier discount + optional discretionary discount
                $tierDiscountAmount = in_array($tierKey, ['select', 'preferred'])
                    ? round($grossFees - $tierAdjustedFees, 2)
                    : 0.00;

                if ($inputAmount > $tierAdjustedFees) {
                    return back()->withErrors(['message' => 'Discretionary discount cannot exceed the net professional fees.']);
                }

                // Store discount as negative adjustment
                $discretionaryAdjustment = $inputAmount > 0 ? -$inputAmount : 0.00;
                $subtotalFees = round($tierAdjustedFees + $discretionaryAdjustment, 2);
            }
        } else {
            return back()->withErrors(['message' => 'Administrative matters cannot be billed.']);
        }

        // 3. Finalize Calculations (12% VAT on Net Subtotal)
        $vatAmount = round($subtotalFees * 0.12, 2);
        $totalAmount = round($subtotalFees + $vatAmount, 2);

        $invoiceNumber = 'INV-' . date('Ymd') . '-' . rand(1000, 9999);

        // 4. Create the Invoice and Link Entries
        DB::transaction(function () use (
            $request, $matter, $grossFees, $tierDiscountAmount, $discretionaryAdjustment,
            $subtotalFees, $vatAmount, $totalAmount, $invoiceNumber, $billingType,
            $tierKey, $billingPercentage, $systemContent
        ) {
            $invoice = Invoice::create([
                'matter_id' => $matter->id,
                'invoice_number' => $invoiceNumber,
                'billing_tier' => $tierKey,
                'billing_percentage' => $billingPercentage,
                'gross_fees' => $grossFees,
                'tier_discount_amount' => $tierDiscountAmount,
                'discretionary_adjustment' => $discretionaryAdjustment,
                'subtotal_fees' => $subtotalFees,
                'vat_amount' => $vatAmount,
                'total_amount' => $totalAmount,
                'issue_date' => Carbon::parse($request->issue_date),
                'due_date' => Carbon::parse($request->due_date),
                'period_start' => $systemContent['period_start'],
                'period_end' => $systemContent['period_end'],
                'summary_text' => $systemContent['summary_text'],
                'services_list' => $systemContent['services_list'],
                'status' => 'Draft',
                'remarks' => $request->remarks,
                'adjustment_remarks' => $request->adjustment_remarks,
                'created_by' => $request->user()->id,
                'billing_contact_person' => $matter->billing_contact_person ?: $matter->client?->contact_person,
                'billing_address' => $matter->billing_address ?: $matter->client?->address,
            ]);

            $matter->timeEntries()
                ->whereNull('invoice_id')
                ->where('is_written_off', false)
                ->update([
                    'invoice_id' => $invoice->id,
                    'modified_by' => $request->user()->id,
                ]);

            if ($billingType === 'contingency' && $request->filled('settlement_judgment')) {
                $matter->update([
                    'settlement_judgment' => $request->settlement_judgment,
                ]);
            }
        });

        return back()->with('success', 'Invoice draft generated successfully.');
    }

    /**
     * Apply a post-generation discretionary discount or surcharge on an unpaid, non-superseded bill.
     */
    public function adjust(Request $request, Invoice $invoice)
    {
        abort_unless($request->user()->role === 'Partner', 403, 'Only Partners can adjust invoices.');

        if (in_array($invoice->status, ['Paid', 'Superseded'])) {
            return back()->withErrors(['message' => 'Paid or superseded invoices cannot be adjusted directly.']);
        }

        $request->validate([
            'discretionary_amount' => 'required|numeric|min:0',
            'adjustment_remarks' => 'nullable|string|max:255',
        ]);

        $tierKey = strtolower($invoice->billing_tier ?? 'standard');
        $grossFees = (float) $invoice->gross_fees;
        $tierDiscount = (float) $invoice->tier_discount_amount;
        $inputAmount = round((float) $request->discretionary_amount, 2);

        if ($tierKey === 'priority') {
            $tierBase = round($grossFees * ((float) $invoice->billing_percentage / 100), 2);
            $discretionaryAdjustment = $inputAmount;
            $subtotalFees = round($tierBase + $discretionaryAdjustment, 2);
        } else {
            $netAfterTier = round($grossFees - $tierDiscount, 2);
            if ($inputAmount > $netAfterTier) {
                return back()->withErrors(['message' => 'Discretionary discount cannot exceed net professional fees.']);
            }
            $discretionaryAdjustment = $inputAmount > 0 ? -$inputAmount : 0.00;
            $subtotalFees = round($netAfterTier + $discretionaryAdjustment, 2);
        }

        $vatAmount = round($subtotalFees * 0.12, 2);
        $totalAmount = round($subtotalFees + $vatAmount, 2);

        $invoice->update([
            'discretionary_adjustment' => $discretionaryAdjustment,
            'subtotal_fees' => $subtotalFees,
            'vat_amount' => $vatAmount,
            'total_amount' => $totalAmount,
            'adjustment_remarks' => $request->adjustment_remarks,
        ]);

        return back()->with('success', 'Invoice adjustment applied.');
    }

    /**
     * Flag a sent invoice as Disputed by the client.
     */
    public function markDisputed(Request $request, Invoice $invoice)
    {
        abort_unless($request->user()->role === 'Partner', 403, 'Only Partners can mark invoices as disputed.');

        $request->validate([
            'dispute_reason' => 'required|string|max:1000',
        ]);

        $invoice->update([
            'status' => 'Disputed',
            'dispute_reason' => $request->dispute_reason,
        ]);

        return back()->with('success', 'Invoice marked as Disputed.');
    }

    /**
     * Supersede a Disputed/Sent invoice and issue a revised invoice (-R1, -R2, etc.).
     */
    public function revise(Request $request, Invoice $invoice)
    {
        abort_unless($request->user()->role === 'Partner', 403, 'Only Partners can revise invoices.');

        if (in_array($invoice->status, ['Paid', 'Superseded'])) {
            return back()->withErrors(['message' => 'Cannot revise a Paid or already Superseded invoice.']);
        }

        $request->validate([
            'revision_reason' => 'required|string|max:1000',
            'written_off_entry_ids' => 'nullable|array',
            'written_off_entry_ids.*' => 'integer|exists:time_entries,id',
            'discretionary_amount' => 'nullable|numeric|min:0',
            'adjustment_remarks' => 'nullable|string|max:255',
            'issue_date' => 'required|date',
            'due_date' => 'required|date|after_or_equal:issue_date',
        ]);

        $writtenOffIds = $request->written_off_entry_ids ?? [];
        $tierKey = strtolower($invoice->billing_tier ?? 'standard');
        $billingPercentage = (float) ($invoice->billing_percentage ?? 100.00);

        // Compute remaining active time entries
        $activeEntries = $invoice->timeEntries()->whereNotIn('id', $writtenOffIds)->get();

        // Recompute system content from surviving entries (or carry over for non-hourly)
        if ($invoice->matter && strtolower($invoice->matter->billing_type) === 'hourly') {
            $systemContent = $this->buildSystemContentFromEntries($activeEntries);
            $grossFees = round($activeEntries->sum(
                fn ($entry) => round((float) $entry->approved_hours * (float) $entry->hourly_rate, 2)
            ), 2);
            $tierAdjustedFees = round($grossFees * ($billingPercentage / 100), 2);
        } else {
            $systemContent = [
                'period_start' => $invoice->period_start,
                'period_end' => $invoice->period_end,
                'summary_text' => $invoice->summary_text,
                'services_list' => $invoice->services_list ?? [],
            ];
            $grossFees = (float) $invoice->gross_fees;
            $tierAdjustedFees = $grossFees;
        }

        $inputAmount = round((float) ($request->discretionary_amount ?? 0), 2);

        if ($tierKey === 'priority') {
            $tierDiscountAmount = 0.00;
            $discretionaryAdjustment = $inputAmount;
            $subtotalFees = round($tierAdjustedFees + $discretionaryAdjustment, 2);
        } else {
            $tierDiscountAmount = in_array($tierKey, ['select', 'preferred'])
                ? round($grossFees - $tierAdjustedFees, 2)
                : 0.00;

            if ($inputAmount > $tierAdjustedFees) {
                return back()->withErrors(['message' => 'Discretionary discount cannot exceed net professional fees.']);
            }
            $discretionaryAdjustment = $inputAmount > 0 ? -$inputAmount : 0.00;
            $subtotalFees = round($tierAdjustedFees + $discretionaryAdjustment, 2);
        }

        $vatAmount = round($subtotalFees * 0.12, 2);
        $totalAmount = round($subtotalFees + $vatAmount, 2);

        // Generate -R1 / -R2 revision number cleanly
        $baseNumber = preg_replace('/-R\d+$/', '', $invoice->invoice_number);
        $revisionCount = Invoice::where('invoice_number', 'like', $baseNumber . '-R%')->count() + 1;
        $newInvoiceNumber = $baseNumber . '-R' . $revisionCount;

        DB::transaction(function () use (
            $request, $invoice, $writtenOffIds, $grossFees, $tierDiscountAmount,
            $discretionaryAdjustment, $subtotalFees, $vatAmount, $totalAmount,
            $newInvoiceNumber, $systemContent
        ) {
            // 1. Mark old invoice Superseded so it drops out of active AR
            $invoice->update(['status' => 'Superseded']);

            // 2. Create revised invoice starting in Draft
            $revisedInvoice = Invoice::create([
                'matter_id' => $invoice->matter_id,
                'parent_invoice_id' => $invoice->id,
                'invoice_number' => $newInvoiceNumber,
                'billing_tier' => $invoice->billing_tier,
                'billing_percentage' => $invoice->billing_percentage,
                'gross_fees' => $grossFees,
                'tier_discount_amount' => $tierDiscountAmount,
                'discretionary_adjustment' => $discretionaryAdjustment,
                'subtotal_fees' => $subtotalFees,
                'vat_amount' => $vatAmount,
                'total_amount' => $totalAmount,
                'status' => 'Draft',
                'period_start' => $systemContent['period_start'],
                'period_end' => $systemContent['period_end'],
                'summary_text' => $systemContent['summary_text'],
                'services_list' => $systemContent['services_list'],
                'remarks' => $invoice->remarks,
                'adjustment_remarks' => $request->adjustment_remarks,
                'revision_reason' => $request->revision_reason,
                'created_by' => $request->user()->id,
                'billing_contact_person' => $invoice->billing_contact_person,
                'billing_address' => $invoice->billing_address,
                'issue_date' => Carbon::parse($request->issue_date),
                'due_date' => Carbon::parse($request->due_date),
            ]);

            // 3. Flag disputed entries as written off (keeps them linked to old invoice for audit, never re-billed)
            if (!empty($writtenOffIds)) {
                $invoice->timeEntries()->whereIn('id', $writtenOffIds)->update([
                    'is_written_off' => true,
                    'modified_by' => $request->user()->id,
                ]);
            }

            // 4. Re-assign surviving entries to the revised invoice
            $invoice->timeEntries()->whereNotIn('id', $writtenOffIds)->update([
                'invoice_id' => $revisedInvoice->id,
                'modified_by' => $request->user()->id,
            ]);
        });

        return back()->with('success', "Revised invoice {$newInvoiceNumber} created as Draft.");
    }

    public function show(Invoice $invoice)
    {
        $invoice->load([
            'matter.client',
            'timeEntries.user',
            'timeEntries.billable',
            'creator',
            'client',
            'items.beneficiary',
            'parentInvoice',
            'revisions',
        ]);

        return Inertia::render('Invoices/Show', [
            'invoice' => $invoice,
        ]);
    }

    public function downloadPdf(Request $request, Invoice $invoice)
    {
        $invoice->load([
            'matter.client',
            'timeEntries.user',
            'timeEntries.billable',
            'creator',
            'client',
            'items.beneficiary',
            'parentInvoice',
        ]);

        $format = [
            'show_summary' => $request->boolean('show_summary', true),
            'show_period' => $request->boolean('show_period', true),
            'show_services' => $request->boolean('show_services', false),
            'show_time_entries' => $request->boolean('show_time_entries', true),
            'show_hours_rates' => $request->boolean('show_hours_rates', true),
        ];

        $pdf = Pdf::loadView('invoices.pdf', compact('invoice', 'format'));

        return $pdf->download('Invoice-' . $invoice->invoice_number . '.pdf');
    }

    protected function buildSystemContentFromEntries($entries): array
    {
        if ($entries->isEmpty()) {
            return [
                'period_start' => null,
                'period_end' => null,
                'summary_text' => 'Professional legal services rendered for the matter.',
                'services_list' => [],
            ];
        }

        $dates = $entries->map(fn ($e) => Carbon::parse($e->start_time ?? $e->date))->sort();
        $periodStart = $dates->first()->toDateString();
        $periodEnd = $dates->last()->toDateString();

        $services = $entries->map(fn ($e) => trim($e->formatted_description ?: $e->description))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $summary = sprintf(
            'Professional legal services rendered from %s to %s covering %d recorded task(s), including %s%s.',
            Carbon::parse($periodStart)->format('F j, Y'),
            Carbon::parse($periodEnd)->format('F j, Y'),
            count($services),
            implode('; ', array_slice($services, 0, 3)),
            count($services) > 3 ? '; and related matters' : ''
        );

        return [
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
            'summary_text' => $summary,
            'services_list' => $services,
        ];
    }

    public function update(Request $request, Invoice $invoice)
    {
        abort_unless($request->user()->role === 'Partner', 403, 'Only Partners can edit invoices.');

        if (!in_array($invoice->status, ['Draft', 'For Sending'])) {
            return back()->withErrors([
                'message' => 'This invoice has already been sent. Use "Revise Bill" to create a revised version.'
            ]);
        }

        $validated = $request->validate([
            'issue_date' => 'required|date',
            'due_date' => 'required|date|after_or_equal:issue_date',
            'billing_contact_person' => 'nullable|string|max:255',
            'billing_address' => 'nullable|string|max:1000',
            'summary_text' => 'nullable|string',
            'services_list' => 'nullable|array',
            'services_list.*' => 'string|max:1000',
            'remarks' => 'nullable|string',
        ]);

        // Clean empty service lines
        if (isset($validated['services_list'])) {
            $validated['services_list'] = array_values(array_filter(
                array_map('trim', $validated['services_list']),
                fn ($line) => $line !== ''
            ));
        }

        // Notice: period_start, period_end, and timeEntries are intentionally NOT updated here.
        $invoice->update($validated);

        return back()->with('success', 'Invoice updated successfully.');
    }

    public function updateStatus(Request $request, Invoice $invoice)
    {
        $allowedTransitions = [
            'Draft' => ['For Sending', 'Sent'],
            'For Sending' => ['Draft', 'Sent'],
            'Sent' => ['Disputed'],
            'Partially Paid' => ['Disputed'],
            'Disputed' => ['Sent'],
            'Paid' => [],
            'Superseded' => [],
        ];

        $next = $request->status;
        $current = $invoice->status;
    
        abort_unless($request->user()->role === 'Partner', 403, 'Only Partners can change invoice status.');

        if ($invoice->status === 'Superseded') {
            return back()->withErrors(['message' => 'Superseded invoices cannot change status.']);
        }

        if ($next !== $current && !in_array($next, $allowedTransitions[$current] ?? [], true)) {
            return back()->withErrors([
                'message' => "Cannot change status from {$current} to {$next}.",
            ]);
        }

        $request->validate([
            'status' => 'required|in:Draft,For Sending,Sent,Partially Paid,Paid,Disputed',
        ]);

        $invoice->update(['status' => $request->status]);

        return back()->with('success', "Invoice status updated to {$request->status}.");
    }
    
    public function destroy(Invoice $invoice)
    {
        $this->authorize('delete', $invoice);

        $invoice->delete();

        return back()->with('success', 'Invoice deleted successfully.');
    }
}