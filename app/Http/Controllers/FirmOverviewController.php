<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Invoice;
use App\Models\Matter;
use App\Models\Payment;
use App\Models\Task;
use App\Models\TimeEntry;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;

class FirmOverviewController extends Controller
{
    public function index(Request $request)
    {
        if ($request->user()->role !== 'Partner') {
            abort(403, 'CONFIDENTIAL: This dashboard is restricted to Partners only.');
        }

        $today = Carbon::today();
        $startOfMonth = Carbon::now()->startOfMonth();
        $startOfYear = Carbon::now()->startOfYear();

        // Preload matters, non-superseded invoices, and payments once
        $matters = Matter::with([
            'client:id,name',
            'timeEntries' => fn ($q) => $q->whereNull('invoice_id')
                ->where('is_written_off', false)
                ->select('id', 'matter_id', 'hours', 'approved_hours', 'hourly_rate'),
        ])
            ->withCount(['invoices' => fn ($q) => $q->where('status', '!=', 'Superseded')])
            ->get();

        $invoices = Invoice::with([
            'matter:id,currency',
            'payments:id,invoice_id,amount,payment_date',
        ])
            ->where('status', '!=', 'Superseded')
            ->get();

        $kpis = [
            'PHP' => $this->buildCurrencySummary('PHP', $matters, $invoices, $today, $startOfMonth, $startOfYear),
            'USD' => $this->buildCurrencySummary('USD', $matters, $invoices, $today, $startOfMonth, $startOfYear),
        ];

        // Action Items & Active Matters
        $events = Event::query()
            ->with('matter:id,name')
            ->where('scheduled_at', '>=', now())
            ->orderBy('scheduled_at', 'asc')
            ->get();

        $tasks = Task::query()
            ->with('matter:id,name')
            ->where('status', 'Pending')
            ->orderBy('deadline', 'asc')
            ->get();

        $activeMatters = Matter::query()
            ->with('client:id,name')
            ->where('status', 'Active')
            ->orderBy('created_at', 'desc')
            ->get();

        return Inertia::render('FirmOverview', [
            'kpis'    => $kpis,
            'events'  => $events,
            'tasks'   => $tasks,
            'matters' => $activeMatters,
        ]);
    }

    private function buildCurrencySummary(
        string $currency,
        $matters,
        $invoices,
        Carbon $today,
        Carbon $startOfMonth,
        Carbon $startOfYear
    ): array {
        // 1. Unbilled Work In Progress (Hourly + Completed Unbilled Fixed/Contingency)
        $unbilledTotal = 0.0;
        $unbilledReady = 0.0;
        $unapprovedCount = 0;

        foreach ($matters as $matter) {
            if (($matter->currency ?? 'PHP') !== $currency) {
                continue;
            }

            $type = strtolower($matter->billing_type ?? 'hourly');
            $status = strtolower($matter->status ?? '');

            if ($type === 'hourly') {
                $tierMult = ((float) ($matter->billing_percentage ?? 100.00)) / 100;
                $matterUnbilled = 0.0;
                $hasUnapproved = false;

                foreach ($matter->timeEntries as $entry) {
                    $hrs = $entry->approved_hours !== null ? (float) $entry->approved_hours : (float) $entry->hours;
                    $amt = round($hrs * (float) $entry->hourly_rate * $tierMult, 2);
                    $matterUnbilled += $amt;

                    if ($entry->approved_hours === null) {
                        $hasUnapproved = true;
                        $unapprovedCount++;
                    }
                }

                $unbilledTotal += $matterUnbilled;
                if (! $hasUnapproved && $matterUnbilled > 0) {
                    $unbilledReady += $matterUnbilled;
                }
            } elseif ($type === 'fixed_rate' && $status === 'completed' && $matter->invoices_count === 0) {
                $amt = (float) ($matter->fixed_fee_amount ?? 0);
                $unbilledTotal += $amt;
                $unbilledReady += $amt;
            } elseif ($type === 'contingency' && $status === 'completed' && $matter->invoices_count === 0) {
                $amt = round((float) ($matter->settlement_judgment ?? 0) * ((float) ($matter->contingency_percentage ?? 0) / 100), 2);
                $unbilledTotal += $amt;
                $unbilledReady += $amt;
            }
        }

        // 2. Billed (MTD/YTD), Collected (MTD/YTD), Open A/R, & Queued Special Bills
        $billedMtd = 0.0;
        $billedYtd = 0.0;
        $paidMtd = 0.0;
        $paidYtd = 0.0;
        $unpaidAr = 0.0;
        $overdueAr = 0.0;
        $queuedSpecialTotal = 0.0;
        $queuedSpecialCount = 0;

        foreach ($invoices as $inv) {
            $invCurrency = $inv->currency ?? $inv->matter?->currency ?? 'PHP';
            if ($invCurrency !== $currency) {
                continue;
            }

            $total = (float) $inv->total_amount;

            // Queued Special Billing drafts are excluded from A/R and Billed totals
            if ($inv->status === 'Queued') {
                $queuedSpecialTotal += $total;
                $queuedSpecialCount++;
                continue;
            }

            if ($inv->issue_date) {
                if ($inv->issue_date->gte($startOfMonth)) {
                    $billedMtd += $total;
                }
                if ($inv->issue_date->gte($startOfYear)) {
                    $billedYtd += $total;
                }
            }

            $paidOnInvoice = 0.0;
            foreach ($inv->payments as $payment) {
                $amt = (float) $payment->amount;
                $paidOnInvoice += $amt;

                $pDate = Carbon::parse($payment->payment_date);
                if ($pDate->gte($startOfMonth)) {
                    $paidMtd += $amt;
                }
                if ($pDate->gte($startOfYear)) {
                    $paidYtd += $amt;
                }
            }

            $balance = max(0, round($total - $paidOnInvoice, 2));
            if ($balance > 0) {
                $unpaidAr += $balance;
                if ($inv->due_date && $inv->due_date->lt($today)) {
                    $overdueAr += $balance;
                }
            }
        }

        return [
            'unbilled_total'       => round($unbilledTotal, 2),
            'unbilled_ready'       => round($unbilledReady, 2),
            'unapproved_count'     => $unapprovedCount,
            'billed_mtd'           => round($billedMtd, 2),
            'paid_mtd'             => round($paidMtd, 2),
            'billed_ytd'           => round($billedYtd, 2),
            'paid_ytd'             => round($paidYtd, 2),
            'unpaid_ar'            => round($unpaidAr, 2),
            'overdue_ar'           => round($overdueAr, 2),
            'queued_special_total' => round($queuedSpecialTotal, 2),
            'queued_special_count' => $queuedSpecialCount,
        ];
    }
}