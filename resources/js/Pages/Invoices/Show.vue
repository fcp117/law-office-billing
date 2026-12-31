<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, usePage, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    invoice: {
        type: Object,
        required: true,
    },
});

const page = usePage();
const isPartner = computed(() => page.props.auth?.user?.role === 'Partner');

const isSpecialBilling = computed(() => props.invoice.billing_source === 'special_billing');

const clientName = computed(
    () => props.invoice.client?.name || props.invoice.matter?.client?.name || 'Valued Client'
);

const matterTitle = computed(() => {
    if (props.invoice.matter?.name) return props.invoice.matter.name;
    if (isSpecialBilling.value) {
        return props.invoice.period_key
            ? `Special Retainer / Recurring Billing (${props.invoice.period_key})`
            : 'Special Retainer / Recurring Billing';
    }
    return 'N/A';
});

const currency = computed(() => props.invoice.currency || props.invoice.matter?.currency || 'PHP');
const currencySymbol = computed(() => (currency.value === 'PHP' ? '₱' : '$'));

// Matter Billing Type Flags (ignored for Special Billing)
const billingType = computed(() => props.invoice.matter?.billing_type?.toLowerCase() || 'hourly');
const isHourly = computed(() => !isSpecialBilling.value && billingType.value === 'hourly');
const isFixedRate = computed(() => !isSpecialBilling.value && billingType.value === 'fixed_rate');
const isContingency = computed(() => !isSpecialBilling.value && billingType.value === 'contingency');

// Tier & Adjustment Flags (for Hourly Matter Invoices)
const tierKey = computed(() => (props.invoice.billing_tier || 'standard').toLowerCase());
const billingPercentage = computed(() => Number(props.invoice.billing_percentage ?? 100));
const isPriority = computed(() => isHourly.value && tierKey.value === 'priority');

const tierName = computed(() => {
    const map = { priority: 'Priority', select: 'Select', preferred: 'Preferred', standard: 'Standard' };
    return map[tierKey.value] || 'Standard';
});

const tierDiscountPercent = computed(() => Math.round(100 - billingPercentage.value));

// Totals Calculations (using persisted snapshot columns with fallback for legacy records)
const specialBaseFees = computed(() =>
    (props.invoice.items || []).reduce((sum, item) => sum + Number(item.amount || 0), 0)
);

const specialVatAmount = computed(() =>
    (props.invoice.items || []).reduce((sum, item) => sum + Number(item.vat_amount || 0), 0)
);

const computedRawHourlyGross = computed(() =>
    (props.invoice.time_entries || []).reduce((sum, entry) => {
        const hrs = Number(entry.approved_hours ?? entry.hours ?? 0);
        return sum + Math.round(hrs * Number(entry.hourly_rate || 0) * 100) / 100;
    }, 0)
);

const grossFees = computed(() => {
    if (isSpecialBilling.value) return specialBaseFees.value;
    if (Number(props.invoice.gross_fees || 0) > 0) return Number(props.invoice.gross_fees);
    if (isHourly.value) return computedRawHourlyGross.value;
    return Number(props.invoice.subtotal_fees || 0) || Number(props.invoice.total_amount || 0) / 1.12;
});

const tierDiscountAmount = computed(() => {
    if (!isHourly.value || !['select', 'preferred'].includes(tierKey.value)) return 0;
    if (Number(props.invoice.tier_discount_amount || 0) > 0) {
        return Number(props.invoice.tier_discount_amount);
    }
    return Math.max(0, grossFees.value - grossFees.value * (billingPercentage.value / 100));
});

const discretionaryAdjustment = computed(() => Number(props.invoice.discretionary_adjustment || 0));

const hasTierDiscount = computed(() => isHourly.value && tierDiscountAmount.value > 0);
const hasDiscretionaryDiscount = computed(
    () => !isPriority.value && discretionaryAdjustment.value < 0
);

const netFees = computed(() => {
    if (isSpecialBilling.value) return specialBaseFees.value;
    if (Number(props.invoice.subtotal_fees || 0) > 0) return Number(props.invoice.subtotal_fees);
    return Number(props.invoice.total_amount || 0) / 1.12;
});

const vatAmount = computed(() => {
    if (isSpecialBilling.value) return specialVatAmount.value;
    if (Number(props.invoice.vat_amount || 0) > 0) return Number(props.invoice.vat_amount);
    return netFees.value * 0.12;
});

const entryLineAmount = (entry) => {
    const hrs = Number(entry.approved_hours ?? entry.hours ?? 0);
    return Math.round(hrs * Number(entry.hourly_rate || 0) * 100) / 100;
};

const formatLongDate = (dateString) => {
    if (!dateString) return 'N/A';
    return new Date(dateString).toLocaleDateString('en-US', {
        month: 'long',
        day: 'numeric',
        year: 'numeric',
    });
};

const formatShortDate = (dateString) => {
    if (!dateString) return 'N/A';
    return new Date(dateString).toLocaleDateString('en-US', {
        month: '2-digit',
        day: '2-digit',
        year: 'numeric',
    });
};

const formatCurrency = (amount) => {
    return (
        currencySymbol.value +
        Number(amount || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        })
    );
};

const billingContact = computed(
    () =>
        props.invoice.billing_contact_person ||
        props.invoice.matter?.billing_contact_person ||
        props.invoice.client?.contact_person ||
        props.invoice.matter?.client?.contact_person ||
        'Client Billing Department'
);

const billingAddress = computed(
    () =>
        props.invoice.billing_address ||
        props.invoice.matter?.billing_address ||
        props.invoice.client?.address ||
        props.invoice.matter?.client?.address ||
        ''
);

const canModifyInvoice = computed(
    () =>
        isPartner.value &&
        !isSpecialBilling.value &&
        !['Paid', 'Superseded'].includes(props.invoice.status)
);

const canDirectEdit = computed(
    () =>
        isPartner.value &&
        !isSpecialBilling.value &&
        ['Draft', 'For Sending'].includes(props.invoice.status)
);

const canRevise = computed(
    () =>
        isPartner.value &&
        !isSpecialBilling.value &&
        ['Sent', 'Partially Paid', 'Disputed'].includes(props.invoice.status)
);

// Expanded status badges
const statusBadgeClass = computed(() => {
    const map = {
        Queued: 'bg-amber-100 text-amber-800',
        Draft: 'bg-slate-200 text-slate-800',
        'For Sending': 'bg-amber-100 text-amber-800',
        Sent: 'bg-blue-100 text-blue-800',
        'Partially Paid': 'bg-cyan-100 text-cyan-800',
        Paid: 'bg-emerald-100 text-emerald-800',
        Disputed: 'bg-rose-100 text-rose-800',
        Superseded: 'bg-slate-300 text-slate-700',
    };
    return map[props.invoice.status] || 'bg-slate-100 text-slate-800';
});

// Dynamic Print Format Checkboxes (real-time preview + PDF query params)
const printOptions = ref({
    show_summary: true,
    show_period: true,
    show_services: false,
    show_time_entries: true,
    show_hours_rates: !isPriority.value,
});

const showHoursRatesColumns = computed(
    () => isHourly.value && !isPriority.value && printOptions.value.show_hours_rates
);

const pdfDownloadUrl = computed(() => {
    const params = new URLSearchParams({
        show_summary: printOptions.value.show_summary ? '1' : '0',
        show_period: printOptions.value.show_period ? '1' : '0',
        show_services: printOptions.value.show_services ? '1' : '0',
        show_time_entries: printOptions.value.show_time_entries ? '1' : '0',
        show_hours_rates:
            printOptions.value.show_hours_rates && !isPriority.value ? '1' : '0',
    });
    return `${route('invoices.download', props.invoice.id)}?${params.toString()}`;
});

/* // Status update helper
const statusForm = useForm({ status: props.invoice.status });
const changeStatus = (newStatus) => {
    statusForm.status = newStatus;
    statusForm.patch(route('invoices.status', props.invoice.id), {
        preserveScroll: true,
    });
}; */

// --- Modals & Forms ---
const showAdjustModal = ref(false);
const showDisputeModal = ref(false);
const showReviseModal = ref(false);
const showEditModal = ref(false);

const adjustForm = useForm({
    discretionary_amount: Math.abs(Number(props.invoice.discretionary_adjustment || 0)) || '',
    adjustment_remarks: props.invoice.adjustment_remarks || '',
});

const submitAdjust = () => {
    adjustForm.patch(route('invoices.adjust', props.invoice.id), {
        preserveScroll: true,
        onSuccess: () => {
            showAdjustModal.value = false;
        },
    });
};

const disputeForm = useForm({
    dispute_reason: props.invoice.dispute_reason || '',
});

const submitDispute = () => {
    disputeForm.post(route('invoices.dispute', props.invoice.id), {
        preserveScroll: true,
        onSuccess: () => {
            showDisputeModal.value = false;
        },
    });
};

const todayIso = new Date().toISOString().slice(0, 10);
const defaultDueIso = new Date(Date.now() + 15 * 86400000).toISOString().slice(0, 10);

const reviseForm = useForm({
    revision_reason: '',
    written_off_entry_ids: [],
    discretionary_amount: Math.abs(Number(props.invoice.discretionary_adjustment || 0)) || '',
    adjustment_remarks: props.invoice.adjustment_remarks || '',
    issue_date: todayIso,
    due_date: defaultDueIso,
});

const toggleWriteOffEntry = (entryId) => {
    const idx = reviseForm.written_off_entry_ids.indexOf(entryId);
    if (idx === -1) {
        reviseForm.written_off_entry_ids.push(entryId);
    } else {
        reviseForm.written_off_entry_ids.splice(idx, 1);
    }
};

const submitRevise = () => {
    reviseForm.post(route('invoices.revise', props.invoice.id), {
        preserveScroll: true,
        onSuccess: () => {
            showReviseModal.value = false;
        },
    });
};

// Direct Edit Modal Form (Draft / For Sending only)
const editForm = useForm({
    issue_date: props.invoice.issue_date?.slice(0, 10) || '',
    due_date: props.invoice.due_date?.slice(0, 10) || '',
    billing_contact_person: props.invoice.billing_contact_person || '',
    billing_address: props.invoice.billing_address || '',
    summary_text: props.invoice.summary_text || '',
    services_list: [...(props.invoice.services_list || [])],
    remarks: props.invoice.remarks || '',
});

const addServiceLine = () => editForm.services_list.push('');
const removeServiceLine = (index) => editForm.services_list.splice(index, 1);

const submitEdit = () => {
    editForm.patch(route('invoices.update', props.invoice.id), {
        preserveScroll: true,
        onSuccess: () => {
            showEditModal.value = false;
        },
    });
};
</script>

<template>
    <Head :title="`Invoice - ${invoice.invoice_number}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-wrap justify-between items-center gap-3 print:hidden">
                <div class="flex items-center gap-3">
                    <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                        Invoice: {{ invoice.invoice_number }}
                    </h2>
                    <span
                        v-if="invoice.status"
                        :class="statusBadgeClass"
                        class="px-2.5 py-0.5 text-xs font-bold rounded-full"
                    >
                        {{ invoice.status === 'Queued' ? 'Queued (Draft Review)' : invoice.status }}
                    </span>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <!-- // Status Dropdown (Partners only, locked when Superseded) 
                    <select
                        v-if="isPartner && invoice.status !== 'Superseded'"
                        :value="invoice.status"
                        @change="changeStatus($event.target.value)"
                        class="rounded border-slate-300 text-xs font-semibold text-slate-700 py-2 pr-7 shadow-sm">
                        <option value="Draft">Draft</option>
                        <option value="For Sending">For Sending</option>
                        <option value="Sent">Sent</option>
                        <option value="Partially Paid">Partially Paid</option>
                        <option value="Paid">Paid</option>
                        <option value="Disputed">Disputed</option>
                    </select> -->

                    <!-- Direct Edit Button (Draft / For Sending only) -->
                    <button
                        v-if="canDirectEdit"
                        type="button"
                        @click="showEditModal = true"
                        class="inline-flex items-center bg-indigo-600 text-white px-3.5 py-2 rounded text-sm font-semibold hover:bg-indigo-700 transition shadow-sm"
                    >
                        Edit Bill
                    </button>

                    <button
                        v-if="canModifyInvoice"
                        type="button"
                        @click="showAdjustModal = true"
                        class="inline-flex items-center bg-white border border-slate-300 text-slate-700 px-3.5 py-2 rounded text-sm font-semibold hover:bg-slate-50 transition shadow-sm"
                    >
                        {{ isPriority ? 'Surcharge' : 'Discretionary Discount' }}
                    </button>
                    <button
                        v-if="canModifyInvoice && invoice.status !== 'Disputed'"
                        type="button"
                        @click="showDisputeModal = true"
                        class="inline-flex items-center bg-amber-600 text-white px-3.5 py-2 rounded text-sm font-semibold hover:bg-amber-700 transition shadow-sm"
                    >
                        Mark Disputed
                    </button>
                    <button
                        v-if="canRevise"
                        type="button"
                        @click="showReviseModal = true"
                        class="inline-flex items-center bg-rose-600 text-white px-3.5 py-2 rounded text-sm font-semibold hover:bg-rose-700 transition shadow-sm"
                    >
                        Revise Bill
                    </button>
                    <a
                        :href="pdfDownloadUrl"
                        class="inline-flex items-center bg-slate-800 text-white px-4 py-2 rounded text-sm font-semibold hover:bg-slate-700 transition shadow-sm"
                    >
                        Download PDF
                    </a>
                    <a
                        v-if="!isSpecialBilling"
                        :href="route('invoices.ledes', invoice.id)"
                        class="inline-flex items-center bg-indigo-600 text-white px-4 py-2 rounded text-sm font-semibold hover:bg-indigo-700 transition shadow-sm"
                    >
                        Download LEDES
                    </a>
                </div>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-4xl mx-auto space-y-4">
                <!-- Internal Audit / Dispute / Revision Banners (Hidden on Print) -->
                <div
                    v-if="invoice.status === 'Superseded'"
                    class="print:hidden bg-slate-100 border-l-4 border-slate-500 p-4 rounded text-xs text-slate-700"
                >
                    <p class="font-bold uppercase text-slate-900">Superseded Invoice</p>
                    <p class="mt-1">
                        This invoice has been superseded by a revised billing statement and is excluded from active receivables.
                    </p>
                </div>

                <div
                    v-if="invoice.status === 'Disputed'"
                    class="print:hidden bg-rose-50 border-l-4 border-rose-500 p-4 rounded text-xs text-rose-800"
                >
                    <p class="font-bold uppercase">Client Dispute Logged</p>
                    <p class="mt-1">{{ invoice.dispute_reason }}</p>
                </div>

                <div
                    v-if="invoice.parent_invoice"
                    class="print:hidden bg-indigo-50 border-l-4 border-indigo-500 p-4 rounded text-xs text-indigo-900"
                >
                    <p class="font-bold">
                        Revised Statement — Supersedes
                        <Link
                            :href="route('invoices.show', invoice.parent_invoice.id)"
                            class="underline hover:text-indigo-700"
                        >
                            {{ invoice.parent_invoice.invoice_number }}
                        </Link>
                    </p>
                    <p v-if="invoice.revision_reason" class="mt-1 text-indigo-800">
                        Revision Note: {{ invoice.revision_reason }}
                    </p>
                </div>

                <!-- Internal Partner Breakdown Bar for Priority Bills (Hidden on Print) -->
                <div
                    v-if="isPartner && isPriority"
                    class="print:hidden bg-amber-50 border border-amber-200 p-3 rounded-md text-xs text-amber-900 flex flex-wrap justify-between gap-4"
                >
                    <div>
                        <span class="font-bold uppercase">Partner Internal View (Priority 120%):</span>
                        Base Hourly: <strong>{{ formatCurrency(grossFees) }}</strong> |
                        Priority Rate (120%): <strong>{{ formatCurrency(grossFees * (billingPercentage / 100)) }}</strong> |
                        Partner Surcharge: <strong>{{ formatCurrency(discretionaryAdjustment) }}</strong>
                    </div>
                    <div class="italic text-amber-700">
                        Line-item rates &amp; surcharge are hidden on client view/PDF.
                    </div>
                </div>

                <!-- Print Format Selector Bar (Hidden on Print) -->
                <div class="print:hidden bg-white border border-slate-200 rounded-lg p-4 shadow-sm flex flex-wrap items-center justify-between gap-4 text-xs">
                    <div class="flex flex-wrap items-center gap-4">
                        <span class="font-bold text-slate-700 uppercase tracking-wider">Print Format:</span>
                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                            <input type="checkbox" v-model="printOptions.show_summary" class="rounded border-slate-300" />
                            <span>Summary</span>
                        </label>
                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                            <input type="checkbox" v-model="printOptions.show_period" class="rounded border-slate-300" />
                            <span>Period Covered</span>
                        </label>
                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                            <input type="checkbox" v-model="printOptions.show_services" class="rounded border-slate-300" />
                            <span>Services List</span>
                        </label>
                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                            <input type="checkbox" v-model="printOptions.show_time_entries" class="rounded border-slate-300" />
                            <span>Time Entries</span>
                        </label>
                        <label
                            v-if="printOptions.show_time_entries && !isPriority"
                            class="inline-flex items-center gap-1.5 cursor-pointer text-slate-600"
                        >
                            <input type="checkbox" v-model="printOptions.show_hours_rates" class="rounded border-slate-300" />
                            <span>Show Hours, Rate &amp; Amount</span>
                        </label>
                    </div>

                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            onclick="window.print()"
                            class="bg-white border border-slate-300 text-slate-700 px-3 py-1.5 rounded font-semibold hover:bg-slate-50"
                        >
                            Print
                        </button>
                        <a
                            :href="pdfDownloadUrl"
                            class="bg-slate-800 text-white px-3 py-1.5 rounded font-semibold hover:bg-slate-700"
                        >
                            Download PDF
                        </a>
                    </div>
                </div>

                <!-- Printable Invoice Document (Live Preview) -->
                <div class="bg-white p-10 shadow-sm rounded-lg border border-slate-200 space-y-8 print:shadow-none print:border-none print:p-0">
                    <!-- Firm Letterhead & Invoice Header Table -->
                    <table class="w-full border-collapse">
                        <tr>
                            <td class="align-top">
                                <div class="text-lg font-bold uppercase tracking-wide text-slate-900">
                                    Ortega, Bacorro, Odulio &amp; Calma
                                </div>
                                <div class="text-xs text-slate-500 mt-1 leading-relaxed">
                                    Attorneys-at-Law<br>
                                    5th and 6th Floors ALPAP 1 Bldg.<br>
                                    140 L.P. Leviste St., Salcedo Village<br>
                                    Makati City<br>
                                    Email: law@ocbocc.com
                                </div>
                            </td>
                            <td class="align-top text-right">
                                <div class="text-xl font-bold uppercase text-slate-900 tracking-wide mb-1">
                                    {{ isSpecialBilling ? 'STATEMENT OF ACCOUNT' : 'INVOICE' }}
                                </div>
                                <div
                                    v-if="invoice.status"
                                    :class="statusBadgeClass"
                                    class="inline-block px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider rounded mb-2 border border-current/20"
                                >
                                    STATUS: {{ invoice.status }}
                                </div>
                                <div class="text-xs text-slate-500 leading-relaxed">
                                    <strong>Invoice No:</strong> {{ invoice.invoice_number }}<br>
                                    <template v-if="invoice.parent_invoice">
                                        <span class="text-slate-800">
                                            <strong>Note:</strong> This supersedes Invoice No. {{ invoice.parent_invoice.invoice_number }}
                                            ({{ formatLongDate(invoice.parent_invoice.issue_date) }})
                                        </span><br>
                                    </template>
                                    <strong>Date:</strong> {{ formatLongDate(invoice.issue_date) }}<br>
                                    <strong>Due Date:</strong> {{ formatLongDate(invoice.due_date) }}<br>
                                    <strong>Currency:</strong> {{ currency }}
                                </div>
                            </td>
                        </tr>
                    </table>

                    <!-- Client and Matter Particulars Box -->
                    <div class="bg-slate-50 border border-slate-200 p-4 rounded-md">
                        <table class="w-full border-collapse text-xs">
                            <tr>
                                <td class="font-bold text-slate-700 py-1 align-top" style="width: 15%;">FOR:</td>
                                <td class="text-slate-800 py-1 align-top" style="width: 35%;">
                                    <div class="font-semibold">{{ clientName }}</div>
                                    <div v-if="billingAddress" class="text-slate-600 whitespace-pre-line mt-0.5">
                                        {{ billingAddress }}
                                    </div>
                                </td>
                                <td class="font-bold text-slate-700 py-1 align-top" style="width: 15%;">
                                    {{ isSpecialBilling ? 'ACCOUNT / FILE:' : 'MATTER FILE:' }}
                                </td>
                                <td class="text-slate-800 py-1 align-top" style="width: 35%;">{{ matterTitle }}</td>
                            </tr>
                            <tr>
                                <td class="font-bold text-slate-700 py-1">ATTENTION:</td>
                                <td class="text-slate-800 py-1">{{ billingContact }}</td>
                                <td class="font-bold text-slate-700 py-1">
                                    {{ isSpecialBilling ? 'BILLING PERIOD:' : 'AUTHORITY:' }}
                                </td>
                                <td class="text-slate-800 py-1">
                                    {{ isSpecialBilling ? (invoice.period_key || 'Recurring') : (invoice.matter?.authority || 'N/A') }}
                                </td>
                            </tr>
                            <tr v-if="invoice.matter?.case_number || invoice.matter?.ouref || invoice.matter?.yref">
                                <td class="font-bold text-slate-700 py-1">YOUR REF:</td>
                                <td class="text-slate-800 py-1 font-mono">{{ invoice.matter?.yref || 'N/A' }}</td>
                                <td class="font-bold text-slate-700 py-1">OUR REF / CASE NO.:</td>
                                <td class="text-slate-800 py-1">
                                    <span v-if="invoice.matter?.ouref" class="font-mono">{{ invoice.matter.ouref }}</span>
                                    <span v-if="invoice.matter?.ouref && invoice.matter?.case_number"> | </span>
                                    <span v-if="invoice.matter?.case_number">{{ invoice.matter.case_number }}</span>
                                </td>
                            </tr>
                            <!-- Period Covered (Live Preview Toggle) -->
                            <tr v-if="printOptions.show_period && (invoice.period_start || invoice.period_end)">
                                <td class="font-bold text-slate-700 py-1">PERIOD COVERED:</td>
                                <td class="text-slate-800 py-1 font-semibold" colspan="3">
                                    {{ formatLongDate(invoice.period_start) }} &ndash; {{ formatLongDate(invoice.period_end) }}
                                </td>
                            </tr>
                        </table>
                    </div>

                    <!-- Billing Terms Summary (For Fixed Rate & Contingency) -->
                    <div v-if="isFixedRate || isContingency" class="bg-slate-50 border border-slate-200 p-4 rounded-md">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">Billing Terms</h4>
                        <table class="w-full border-collapse text-xs">
                            <tr v-if="isFixedRate">
                                <td class="font-bold text-slate-700 py-1" style="width: 20%;">BILLING TYPE:</td>
                                <td class="text-slate-800 py-1" style="width: 30%;">Fixed Rate</td>
                                <td class="font-bold text-slate-700 py-1" style="width: 20%;">FIXED FEE AMOUNT:</td>
                                <td class="text-slate-800 py-1" style="width: 30%;">{{ formatCurrency(invoice.matter?.fixed_fee_amount) }}</td>
                            </tr>
                            <tr v-if="isContingency">
                                <td class="font-bold text-slate-700 py-1" style="width: 20%;">BILLING TYPE:</td>
                                <td class="text-slate-800 py-1" style="width: 30%;">Contingency</td>
                                <td class="font-bold text-slate-700 py-1" style="width: 20%;">CONTINGENCY RATE:</td>
                                <td class="text-slate-800 py-1" style="width: 30%;">{{ invoice.matter?.contingency_percentage }}%</td>
                            </tr>
                            <tr v-if="isContingency">
                                <td class="font-bold text-slate-700 py-1">SETTLEMENT / JUDGMENT:</td>
                                <td class="text-slate-800 py-1" colspan="3">{{ formatCurrency(invoice.matter?.settlement_judgment) }}</td>
                            </tr>
                        </table>
                    </div>

                    <!-- Format A: Summary of Services Rendered (Live Preview Toggle) -->
                    <div v-if="printOptions.show_summary && invoice.summary_text">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                            Summary of Services Rendered
                        </h4>
                        <div class="bg-slate-50 border border-slate-200 p-4 rounded-md text-xs text-slate-700 whitespace-pre-line">
                            {{ invoice.summary_text }}
                        </div>
                    </div>

                    <!-- Format C: Services Rendered List without Time Entries (Live Preview Toggle) -->
                    <div v-if="printOptions.show_services && invoice.services_list?.length">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                            Services Rendered
                        </h4>
                        <ul class="list-disc list-inside bg-slate-50 border border-slate-200 p-4 rounded-md text-xs text-slate-700 space-y-1">
                            <li v-for="(service, idx) in invoice.services_list" :key="idx">
                                {{ service }}
                            </li>
                        </ul>
                    </div>

                    <!-- SPECIAL BILLING ITEMS TABLE -->
                    <div v-if="isSpecialBilling">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-600 mb-3">
                            Schedule of Fees ({{ currency }})
                        </h4>

                        <div class="overflow-x-auto border border-slate-200 rounded-md">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead>
                                    <tr class="bg-slate-900 text-white uppercase tracking-wider">
                                        <th class="py-2.5 px-3" style="width: 55%;">Particulars / Description</th>
                                        <th class="py-2.5 px-3 text-center" style="width: 15%;">Tax Status</th>
                                        <th class="py-2.5 px-3 text-right" style="width: 15%;">Fee Amount</th>
                                        <th class="py-2.5 px-3 text-right" style="width: 15%;">12% VAT</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200">
                                    <tr v-for="item in invoice.items" :key="item.id" class="hover:bg-slate-50">
                                        <td class="py-2.5 px-3 text-slate-800 font-medium">
                                            {{ item.description }}
                                        </td>
                                        <td class="py-2.5 px-3 text-center text-slate-600">
                                            {{ Number(item.vat_amount || 0) > 0 ? 'VATable' : 'Non-VAT' }}
                                        </td>
                                        <td class="py-2.5 px-3 text-right font-bold text-slate-900">
                                            {{ formatCurrency(item.amount) }}
                                        </td>
                                        <td class="py-2.5 px-3 text-right text-slate-600">
                                            {{ formatCurrency(item.vat_amount) }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Format B: REGULAR MATTER TIME ENTRIES TABLE (Live Preview Toggle) -->
                    <div v-else-if="printOptions.show_time_entries && invoice.time_entries?.length">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-600 mb-3">
                            Detailed Time Entries ({{ currency }})
                        </h4>

                        <div class="overflow-x-auto border border-slate-200 rounded-md">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead>
                                    <tr class="bg-slate-900 text-white uppercase tracking-wider">
                                        <th class="py-2.5 px-3" style="width: 12%;">Date</th>
                                        <th class="py-2.5 px-3" style="width: 16%;">Timekeeper</th>
                                        <th class="py-2.5 px-3" :style="{ width: showHoursRatesColumns ? '42%' : '72%' }">
                                            Description of Services
                                        </th>
                                        <th v-if="showHoursRatesColumns" class="py-2.5 px-3 text-center" style="width: 8%;">Hours</th>
                                        <th v-if="showHoursRatesColumns" class="py-2.5 px-3 text-right" style="width: 11%;">Rate</th>
                                        <th v-if="showHoursRatesColumns" class="py-2.5 px-3 text-right" style="width: 11%;">Amount</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200">
                                    <tr v-for="entry in invoice.time_entries" :key="entry.id" class="hover:bg-slate-50">
                                        <td class="py-2.5 px-3 text-slate-600">{{ formatShortDate(entry.start_time || entry.date) }}</td>
                                        <td class="py-2.5 px-3 font-bold text-slate-800">{{ entry.user?.name || 'Lawyer' }}</td>
                                        <td class="py-2.5 px-3 text-slate-600">{{ entry.formatted_description || entry.description }}</td>
                                        <td v-if="showHoursRatesColumns" class="py-2.5 px-3 text-center text-slate-600">
                                            {{ Number(entry.approved_hours ?? entry.hours).toFixed(2) }}
                                        </td>
                                        <td v-if="showHoursRatesColumns" class="py-2.5 px-3 text-right text-slate-600">
                                            {{ formatCurrency(entry.hourly_rate) }}
                                        </td>
                                        <td v-if="showHoursRatesColumns" class="py-2.5 px-3 text-right font-bold text-slate-900">
                                            {{ formatCurrency(entryLineAmount(entry)) }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Totals Calculation Block -->
                    <div class="flex justify-end pt-2">
                        <div class="w-96 border border-slate-200 rounded-md overflow-hidden text-xs">
                            <table class="w-full border-collapse">
                                <!-- Priority Hourly: Single Bundled Professional Fees Line -->
                                <template v-if="isPriority">
                                    <tr>
                                        <td class="p-2.5 text-slate-600 border-b border-slate-200">
                                            <strong>Professional Fees:</strong>
                                        </td>
                                        <td class="p-2.5 text-right font-bold text-slate-900 border-b border-slate-200">
                                            {{ formatCurrency(netFees) }}
                                        </td>
                                    </tr>
                                </template>

                                <!-- Standard / Select / Preferred Hourly -->
                                <template v-else-if="isHourly">
                                    <tr>
                                        <td class="p-2.5 text-slate-600 border-b border-slate-200">
                                            <strong>Gross Professional Fees:</strong>
                                        </td>
                                        <td class="p-2.5 text-right text-slate-800 border-b border-slate-200">
                                            {{ formatCurrency(grossFees) }}
                                        </td>
                                    </tr>

                                    <tr v-if="hasTierDiscount">
                                        <td class="p-2.5 text-emerald-700 border-b border-slate-200">
                                            <strong>Less: {{ tierName }} Client Tier Discount ({{ tierDiscountPercent }}%):</strong>
                                        </td>
                                        <td class="p-2.5 text-right text-emerald-700 border-b border-slate-200">
                                            ({{ formatCurrency(tierDiscountAmount) }})
                                        </td>
                                    </tr>

                                    <tr v-if="hasDiscretionaryDiscount">
                                        <td class="p-2.5 text-emerald-700 border-b border-slate-200">
                                            <strong>Less: Discretionary Fee Discount:</strong>
                                            <div v-if="invoice.adjustment_remarks" class="text-[11px] italic text-emerald-600">
                                                {{ invoice.adjustment_remarks }}
                                            </div>
                                        </td>
                                        <td class="p-2.5 text-right text-emerald-700 border-b border-slate-200">
                                            ({{ formatCurrency(Math.abs(discretionaryAdjustment)) }})
                                        </td>
                                    </tr>

                                    <tr v-if="hasTierDiscount || hasDiscretionaryDiscount">
                                        <td class="p-2.5 text-slate-600 border-b border-slate-200">
                                            <strong>Net Professional Fees:</strong>
                                        </td>
                                        <td class="p-2.5 text-right font-bold text-slate-900 border-b border-slate-200">
                                            {{ formatCurrency(netFees) }}
                                        </td>
                                    </tr>
                                </template>

                                <!-- Fixed Rate / Contingency / Special Billing -->
                                <template v-else>
                                    <tr>
                                        <td class="p-2.5 text-slate-600 border-b border-slate-200">
                                            <strong>{{ hasDiscretionaryDiscount ? 'Gross Professional Fees:' : 'Our Fees:' }}</strong>
                                        </td>
                                        <td class="p-2.5 text-right font-bold text-slate-900 border-b border-slate-200">
                                            {{ formatCurrency(grossFees) }}
                                        </td>
                                    </tr>

                                    <tr v-if="hasDiscretionaryDiscount">
                                        <td class="p-2.5 text-emerald-700 border-b border-slate-200">
                                            <strong>Less: Discretionary Fee Discount:</strong>
                                            <div v-if="invoice.adjustment_remarks" class="text-[11px] italic text-emerald-600">
                                                {{ invoice.adjustment_remarks }}
                                            </div>
                                        </td>
                                        <td class="p-2.5 text-right text-emerald-700 border-b border-slate-200">
                                            ({{ formatCurrency(Math.abs(discretionaryAdjustment)) }})
                                        </td>
                                    </tr>

                                    <tr v-if="hasDiscretionaryDiscount">
                                        <td class="p-2.5 text-slate-600 border-b border-slate-200">
                                            <strong>Net Professional Fees:</strong>
                                        </td>
                                        <td class="p-2.5 text-right font-bold text-slate-900 border-b border-slate-200">
                                            {{ formatCurrency(netFees) }}
                                        </td>
                                    </tr>
                                </template>

                                <tr>
                                    <td class="p-2.5 text-slate-600 border-b border-slate-200"><strong>+ 12% VAT:</strong></td>
                                    <td class="p-2.5 text-right font-bold text-slate-900 border-b border-slate-200">{{ formatCurrency(vatAmount) }}</td>
                                </tr>
                                <tr class="bg-slate-100">
                                    <td class="p-2.5 font-bold text-slate-900"><strong>Total ({{ currency }}):</strong></td>
                                    <td class="p-2.5 text-right font-bold text-slate-900 text-sm"><strong>{{ formatCurrency(invoice.total_amount) }}</strong></td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <!-- Remarks / Payment Instructions -->
                    <div v-if="invoice.remarks" class="text-xs text-slate-700 mt-6 pt-4 border-t border-slate-200">
                        <strong class="text-slate-900">Remarks / Payment Instructions:</strong><br>
                        <p class="mt-1 text-slate-600 whitespace-pre-line">{{ invoice.remarks }}</p>
                    </div>

                    <!-- Footer Check Payment Notice -->
                    <div class="text-center text-[10px] text-slate-400 mt-12 pt-4 border-t border-slate-200">
                        Please make checks payable to <strong>Ortega, Bacorro, Odulio, Calma &amp; Carbonell</strong>. Thank you for your continued confidence and patronage.
                    </div>
                </div>
            </div>
        </div>

        <!-- 1. Discretionary Surcharge / Discount Modal -->
        <div v-if="showAdjustModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 print:hidden">
            <div class="bg-white rounded-lg shadow-xl max-w-md w-full p-6 space-y-4">
                <h3 class="text-base font-bold text-slate-900">
                    {{ isPriority ? 'Priority Discretionary Surcharge' : 'Apply Discretionary Fee Discount' }}
                </h3>
                <p class="text-xs text-slate-600">
                    <template v-if="isPriority">
                        Added to the 120% Priority fee computation and rolled into Professional Fees.
                    </template>
                    <template v-else>
                        Displayed as a separate "Discretionary Fee Discount" line item before 12% VAT.
                    </template>
                </p>
                <form @submit.prevent="submitAdjust" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            {{ isPriority ? `Surcharge Amount (${currency})` : `Discount Amount (${currency})` }}
                        </label>
                        <input
                            v-model="adjustForm.discretionary_amount"
                            type="number"
                            step="0.01"
                            min="0"
                            required
                            class="w-full rounded-md border-slate-300 text-sm"
                        />
                    </div>
                    <div v-if="!isPriority">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Discount Label / Note (Optional)</label>
                        <input
                            v-model="adjustForm.adjustment_remarks"
                            type="text"
                            placeholder="e.g., Partner courtesy adjustment"
                            class="w-full rounded-md border-slate-300 text-sm"
                        />
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="showAdjustModal = false" class="px-3 py-1.5 text-xs font-semibold text-slate-600">
                            Cancel
                        </button>
                        <button type="submit" :disabled="adjustForm.processing" class="bg-slate-900 text-white px-4 py-1.5 rounded text-xs font-semibold">
                            Save Adjustment
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- 2. Mark Disputed Modal -->
        <div v-if="showDisputeModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 print:hidden">
            <div class="bg-white rounded-lg shadow-xl max-w-md w-full p-6 space-y-4">
                <h3 class="text-base font-bold text-slate-900">Flag Invoice as Disputed</h3>
                <form @submit.prevent="submitDispute" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Client Dispute / Objection Details</label>
                        <textarea
                            v-model="disputeForm.dispute_reason"
                            rows="3"
                            required
                            placeholder="Record the specific entries or fee amount contested by the client..."
                            class="w-full rounded-md border-slate-300 text-sm"
                        />
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="showDisputeModal = false" class="px-3 py-1.5 text-xs font-semibold text-slate-600">
                            Cancel
                        </button>
                        <button type="submit" :disabled="disputeForm.processing" class="bg-amber-600 text-white px-4 py-1.5 rounded text-xs font-semibold">
                            Mark Disputed
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- 3. Revise Disputed Bill Modal -->
        <div v-if="showReviseModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 print:hidden">
            <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full p-6 space-y-4 max-h-[90vh] overflow-y-auto">
                <h3 class="text-base font-bold text-slate-900">Revise Invoice ({{ invoice.invoice_number }})</h3>
                <p class="text-xs text-slate-600">
                    This will supersede the current bill and issue a revised invoice with recalculated 12% VAT.
                </p>
                <form @submit.prevent="submitRevise" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Reason for Revision</label>
                        <textarea
                            v-model="reviseForm.revision_reason"
                            rows="2"
                            required
                            placeholder="e.g., Agreed fee reduction following client conference"
                            class="w-full rounded-md border-slate-300 text-sm"
                        />
                    </div>

                    <div v-if="isHourly && invoice.time_entries?.length">
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Check any contested time entries to write off (will not be re-billed):
                        </label>
                        <div class="border border-slate-200 rounded max-h-48 overflow-y-auto divide-y divide-slate-100 text-xs">
                            <label
                                v-for="entry in invoice.time_entries"
                                :key="entry.id"
                                class="flex items-start gap-2.5 p-2.5 hover:bg-slate-50 cursor-pointer"
                            >
                                <input
                                    type="checkbox"
                                    :checked="reviseForm.written_off_entry_ids.includes(entry.id)"
                                    @change="toggleWriteOffEntry(entry.id)"
                                    class="mt-0.5 rounded border-slate-300"
                                />
                                <div class="flex-1">
                                    <div class="font-semibold text-slate-800">
                                        {{ formatShortDate(entry.start_time || entry.date) }} — {{ entry.user?.name }}
                                        ({{ Number(entry.approved_hours ?? entry.hours).toFixed(2) }} hrs)
                                    </div>
                                    <div class="text-slate-600">{{ entry.formatted_description || entry.description }}</div>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">
                                {{ isPriority ? `Revised Surcharge (${currency})` : `Discretionary Discount (${currency})` }}
                            </label>
                            <input
                                v-model="reviseForm.discretionary_amount"
                                type="number"
                                step="0.01"
                                min="0"
                                class="w-full rounded-md border-slate-300 text-sm"
                            />
                        </div>
                        <div v-if="!isPriority">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Discount Note (Optional)</label>
                            <input
                                v-model="reviseForm.adjustment_remarks"
                                type="text"
                                class="w-full rounded-md border-slate-300 text-sm"
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Revised Issue Date</label>
                            <input v-model="reviseForm.issue_date" type="date" required class="w-full rounded-md border-slate-300 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Revised Due Date</label>
                            <input v-model="reviseForm.due_date" type="date" required class="w-full rounded-md border-slate-300 text-sm" />
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="showReviseModal = false" class="px-3 py-1.5 text-xs font-semibold text-slate-600">
                            Cancel
                        </button>
                        <button type="submit" :disabled="reviseForm.processing" class="bg-rose-600 text-white px-4 py-1.5 rounded text-xs font-semibold">
                            Generate Revised Invoice
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- 4. Edit Bill Modal (Draft / For Sending only) -->
        <div v-if="showEditModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 print:hidden">
            <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full p-6 space-y-4 max-h-[90vh] overflow-y-auto">
                <div class="flex justify-between items-start">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Edit Bill ({{ invoice.invoice_number }})</h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Editable while in <strong>Draft</strong> or <strong>For Sending</strong>. Period covered and time entries are system-generated and read-only.
                        </p>
                    </div>
                    <button type="button" @click="showEditModal = false" class="text-slate-400 hover:text-slate-600 text-lg leading-none">&times;</button>
                </div>

                <form @submit.prevent="submitEdit" class="space-y-4">
                    <!-- Read-only System-Generated Period -->
                    <div v-if="invoice.period_start || invoice.period_end" class="bg-slate-50 border border-slate-200 rounded p-3 text-xs text-slate-600">
                        <span class="font-bold text-slate-700 uppercase">Period Covered (System-Generated):</span>
                        {{ formatLongDate(invoice.period_start) }} &ndash; {{ formatLongDate(invoice.period_end) }}
                    </div>

                    <!-- Dates -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Issue Date</label>
                            <input v-model="editForm.issue_date" type="date" required class="w-full rounded-md border-slate-300 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Due Date</label>
                            <input v-model="editForm.due_date" type="date" required class="w-full rounded-md border-slate-300 text-sm" />
                        </div>
                    </div>

                    <!-- Billing Contact & Address -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Attention / Contact Person</label>
                            <input v-model="editForm.billing_contact_person" type="text" class="w-full rounded-md border-slate-300 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Billing Address</label>
                            <textarea v-model="editForm.billing_address" rows="2" class="w-full rounded-md border-slate-300 text-sm" />
                        </div>
                    </div>

                    <!-- Summary Text Box (Editable) -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Summary of Services Rendered</label>
                        <textarea
                            v-model="editForm.summary_text"
                            rows="3"
                            placeholder="High-level summary of work performed..."
                            class="w-full rounded-md border-slate-300 text-sm"
                        />
                    </div>

                    <!-- Services List (Editable Lines) -->
                    <div>
                        <div class="flex justify-between items-center mb-1">
                            <label class="block text-xs font-bold text-slate-700">Services Rendered List (without time entries)</label>
                            <button
                                type="button"
                                @click="addServiceLine"
                                class="text-xs font-semibold text-indigo-600 hover:text-indigo-800"
                            >
                                + Add Line
                            </button>
                        </div>
                        <div class="space-y-2">
                            <div
                                v-for="(line, index) in editForm.services_list"
                                :key="index"
                                class="flex items-center gap-2"
                            >
                                <input
                                    v-model="editForm.services_list[index]"
                                    type="text"
                                    placeholder="Describe service rendered..."
                                    class="flex-1 rounded-md border-slate-300 text-sm"
                                />
                                <button
                                    type="button"
                                    @click="removeServiceLine(index)"
                                    class="text-rose-500 hover:text-rose-700 text-xs font-semibold px-2 py-1"
                                >
                                    Remove
                                </button>
                            </div>
                            <p v-if="!editForm.services_list.length" class="text-xs text-slate-400 italic">
                                No service lines yet. Click "+ Add Line" to add one.
                            </p>
                        </div>
                    </div>

                    <!-- Remarks -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Remarks / Payment Instructions</label>
                        <textarea v-model="editForm.remarks" rows="2" class="w-full rounded-md border-slate-300 text-sm" />
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-200">
                        <button type="button" @click="showEditModal = false" class="px-3 py-1.5 text-xs font-semibold text-slate-600">
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="editForm.processing"
                            class="bg-indigo-600 text-white px-4 py-1.5 rounded text-xs font-semibold hover:bg-indigo-700"
                        >
                            Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>