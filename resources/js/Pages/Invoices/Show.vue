<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    invoice: {
        type: Object,
        required: true,
    },
});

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

// Tier Calculations (for Hourly Matter Invoices)
const billingPercentage = computed(() => Number(props.invoice.billing_percentage ?? 100));
const isDiscounted = computed(() => isHourly.value && billingPercentage.value < 100);
const isPremium = computed(() => isHourly.value && billingPercentage.value > 100);

const tierName = computed(() => {
    const map = { priority: 'Priority', select: 'Select', preferred: 'Preferred', standard: 'Standard' };
    return map[props.invoice.billing_tier] || 'Standard';
});

// Totals Calculations
const specialBaseFees = computed(() =>
    (props.invoice.items || []).reduce((sum, item) => sum + Number(item.amount || 0), 0)
);

const specialVatAmount = computed(() =>
    (props.invoice.items || []).reduce((sum, item) => sum + Number(item.vat_amount || 0), 0)
);

const netFees = computed(() => {
    if (isSpecialBilling.value) return specialBaseFees.value;
    return Number(props.invoice.total_amount || 0) / 1.12;
});

const vatAmount = computed(() => {
    if (isSpecialBilling.value) return specialVatAmount.value;
    return netFees.value * 0.12;
});

const grossStandardFees = computed(() => {
    if (!isHourly.value) return netFees.value;
    return (props.invoice.time_entries || []).reduce((sum, entry) => {
        const hrs = Number(entry.approved_hours ?? entry.hours ?? 0);
        return sum + Math.round(hrs * Number(entry.hourly_rate || 0) * 100) / 100;
    }, 0);
});

const discountAmount = computed(() => Math.max(0, grossStandardFees.value - netFees.value));

const displayRate = (entry) => {
    const base = Number(entry.hourly_rate || 0);
    return isPremium.value ? base * (billingPercentage.value / 100) : base;
};

const displayLineAmount = (entry) => {
    const hrs = Number(entry.approved_hours ?? entry.hours ?? 0);
    return isPremium.value ? hrs * displayRate(entry) : Number(entry.amount || 0);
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
</script>

<template>
    <Head :title="`Invoice - ${invoice.invoice_number}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center print:hidden">
                <div class="flex items-center gap-3">
                    <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                        Invoice: {{ invoice.invoice_number }}
                    </h2>
                    <span
                        v-if="invoice.status === 'Queued'"
                        class="px-2.5 py-0.5 text-xs font-bold rounded-full bg-amber-100 text-amber-800"
                    >
                        Queued (Draft Review)
                    </span>
                </div>
                <div class="space-x-3">
                    <a
                        :href="route('invoices.download', invoice.id)"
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
            <div class="max-w-4xl mx-auto bg-white p-10 shadow-sm rounded-lg border border-slate-200 space-y-8 print:shadow-none print:border-none print:p-0">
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
                            <div class="text-xs text-slate-500 leading-relaxed">
                                <strong>Invoice No:</strong> {{ invoice.invoice_number }}<br>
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

                <!-- REGULAR MATTER TIME ENTRIES TABLE -->
                <div v-else>
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-600 mb-3">
                        Professional Services Rendered ({{ currency }})
                    </h4>

                    <div class="overflow-x-auto border border-slate-200 rounded-md">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-slate-900 text-white uppercase tracking-wider">
                                    <th class="py-2.5 px-3" style="width: 12%;">Date</th>
                                    <th class="py-2.5 px-3" style="width: 15%;">Timekeeper</th>
                                    <th class="py-2.5 px-3" :style="{ width: isHourly ? '43%' : '63%' }">Description of Services</th>
                                    <th class="py-2.5 px-3 text-center" style="width: 10%;">Hours</th>
                                    <th v-if="isHourly" class="py-2.5 px-3 text-right" style="width: 10%;">Rate</th>
                                    <th v-if="isHourly" class="py-2.5 px-3 text-right" style="width: 10%;">Amount</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                <tr v-for="entry in invoice.time_entries" :key="entry.id" class="hover:bg-slate-50">
                                    <td class="py-2.5 px-3 text-slate-600">{{ formatShortDate(entry.start_time) }}</td>
                                    <td class="py-2.5 px-3 font-bold text-slate-800">{{ entry.user?.name || 'Lawyer' }}</td>
                                    <td class="py-2.5 px-3 text-slate-600">{{ entry.formatted_description || entry.description }}</td>
                                    <td class="py-2.5 px-3 text-center text-slate-600">{{ Number(entry.approved_hours ?? entry.hours).toFixed(2) }}</td>
                                    <td v-if="isHourly" class="py-2.5 px-3 text-right text-slate-600">{{ formatCurrency(displayRate(entry)) }}</td>
                                    <td v-if="isHourly" class="py-2.5 px-3 text-right font-bold text-slate-900">{{ formatCurrency(displayLineAmount(entry)) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Totals Calculation Block -->
                <div class="flex justify-end pt-2">
                    <div class="w-80 border border-slate-200 rounded-md overflow-hidden text-xs">
                        <table class="w-full border-collapse">
                            <template v-if="isDiscounted">
                                <tr>
                                    <td class="p-2.5 text-slate-600 border-b border-slate-200"><strong>Standard Fees:</strong></td>
                                    <td class="p-2.5 text-right text-slate-800 border-b border-slate-200">{{ formatCurrency(grossStandardFees) }}</td>
                                </tr>
                                <tr>
                                    <td class="p-2.5 text-emerald-700 border-b border-slate-200">
                                        <strong>Less: {{ tierName }} Adjustment ({{ (100 - billingPercentage).toFixed(0) }}%):</strong>
                                    </td>
                                    <td class="p-2.5 text-right text-emerald-700 border-b border-slate-200">
                                        ({{ formatCurrency(discountAmount) }})
                                    </td>
                                </tr>
                            </template>
                            <tr>
                                <td class="p-2.5 text-slate-600 border-b border-slate-200">
                                    <strong>{{ isDiscounted ? 'Net Professional Fees:' : 'Our Fees:' }}</strong>
                                </td>
                                <td class="p-2.5 text-right font-bold text-slate-900 border-b border-slate-200">{{ formatCurrency(netFees) }}</td>
                            </tr>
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
                    <p class="mt-1 text-slate-600">{{ invoice.remarks }}</p>
                </div>

                <!-- Footer Check Payment Notice -->
                <div class="text-center text-[10px] text-slate-400 mt-12 pt-4 border-t border-slate-200">
                    Please make checks payable to <strong>Ortega, Bacorro, Odulio, Calma &amp; Carbonell</strong>. Thank you for your continued confidence and patronage.
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>