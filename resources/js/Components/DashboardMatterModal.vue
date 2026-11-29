<script setup>
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';

const props = defineProps({
    show: Boolean,
    clients: {
        type: Array,
        default: () => [],
    },
    matter: {
        type: Object,
        default: null,
    },
});

const practiceAreaOptions = [
    { label: 'Corporate & Commercial (CORP)', value: 'Corporate & Commercial' },
    { label: 'Litigation & Dispute Resolution - Criminal (LIT-CR)', value: 'Litigation & Dispute Resolution - Criminal' },
    { label: 'Litigation & Dispute Resolution - Civil (LIT-CV)', value: 'Litigation & Dispute Resolution - Civil' },
    { label: 'Labor & Employment (LAB)', value: 'Labor & Employment' },
    { label: 'Intellectual Property (IP)', value: 'Intellectual Property' },
    { label: 'Intellectual Property Litigation (IPLIT)', value: 'Intellectual Property Litigation' },
    { label: 'Maritime & Admiralty (MAR)', value: 'Maritime & Admiralty' },
    { label: 'Taxation (TAX)', value: 'Taxation' },
    { label: 'Real Estate & Property (RE)', value: 'Real Estate & Property' },
    { label: 'Immigration (IMM)', value: 'Immigration' },
    { label: 'Administrative & Regulatory (ADM)', value: 'Administrative & Regulatory' },
    { label: 'Special Projects (SP)', value: 'Special Projects' },
    { label: 'Estate (EST)', value: 'Estate' },
];

const emit = defineEmits(['close']);

const emptyMatter = () => ({
    client_id: '',
    billing_contact_person: '',
    billing_address: '',
    name: '',
    authority: '',
    status: 'Active',
    billing_type: 'hourly',
    billing_tier: 'standard',
    currency: 'PHP',
    fixed_fee_amount: '',
    contingency_percentage: '',
    settlement_judgment: '',
    practice_area: 'Litigation & Dispute Resolution',
    case_number: '',
    ouref: '',
    yref: '',
});

const form = useForm(emptyMatter());

const currencySymbol = computed(() => (form.currency === 'PHP' ? '₱' : '$'));

watch(
    () => props.show,
    (isOpen) => {
        if (!isOpen) {
            form.clearErrors();
            return;
        }

        const matter = props.matter;

        if (matter?.id) {
            form.defaults({
                client_id: matter.client_id ?? '',
                billing_contact_person: matter.billing_contact_person || matter.client?.contact_person || '',
                billing_address: matter.billing_address || matter.client?.address || '',
                name: matter.name ?? '',
                authority: matter.authority ?? '',
                status: matter.status ?? 'Active',
                billing_type: (matter.billing_type || 'hourly').toLowerCase(),
                currency: matter.currency ?? 'PHP',
                fixed_fee_amount: matter.fixed_fee_amount ?? '',
                contingency_percentage: matter.contingency_percentage ?? '',
                settlement_judgment: matter.settlement_judgment ?? '',
                billing_tier: matter.billing_tier ?? 'standard',
                practice_area: matter.practice_area ?? '',
                case_number: matter.case_number ?? '',
                ouref: matter.ouref ?? '',
                yref: matter.yref ?? '',
            });
        } else {
            form.defaults(emptyMatter());
        }

        form.reset();
        form.clearErrors();
    },
    { immediate: true }
);

watch(
    () => form.client_id,
    (newClientId, oldClientId) => {
        // Avoid overwriting custom matter billing fields when initializing an existing matter
        if (props.matter?.id && oldClientId === undefined) return;
        if (props.matter?.id && Number(newClientId) === Number(props.matter.client_id)) return;

        const client = props.clients.find((c) => c.id === Number(newClientId));
        if (client) {
            form.billing_contact_person = client.contact_person || '';
            form.billing_address = client.address || '';
        }
    }
);

const submit = () => {
    if (form.processing) return;

    if (props.matter?.id) {
        form.put(route('matters.update', props.matter.id), {
            preserveScroll: true,
            onSuccess: () => emit('close'),
        });
    } else {
        form.post(route('matters.store'), {
            preserveScroll: true,
            onSuccess: () => emit('close'),
        });
    }
};

const closeModal = () => {
    emit('close');
};
</script>

<template>
    <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900 bg-opacity-50 backdrop-blur-sm">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-lg overflow-hidden flex flex-col max-h-[90vh]">
            <div class="bg-slate-50 px-6 py-4 border-b border-slate-100 flex justify-between items-center">
                <h3 class="text-lg font-bold text-slate-800">
                    {{ matter ? 'Edit Matter' : 'Create New Matter' }}
                </h3>
                <button @click="closeModal" class="text-slate-400 hover:text-red-500">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            <form @submit.prevent="submit" class="overflow-y-auto flex-1 flex flex-col">
                <div class="p-6 space-y-4">
                    <div v-if="Object.keys(form.errors).length > 0" class="p-3 bg-red-50 border border-red-200 rounded text-red-600 text-xs font-semibold">
                        Please check the highlighted fields below.
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Assign to Client *</label>
                        <select v-model="form.client_id" class="w-full rounded-md border-slate-300 shadow-sm">
                            <option value="" disabled>Select a client...</option>
                            <option v-for="client in clients" :key="client.id" :value="client.id">
                                {{ client.name }}
                            </option>
                        </select>
                        <div v-if="form.errors.client_id" class="text-red-500 text-xs mt-1">{{ form.errors.client_id }}</div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Billing Contact Person</label>
                        <input
                            type="text"
                            v-model="form.billing_contact_person"
                            placeholder="Defaults to client's primary contact"
                            class="w-full rounded-md border-slate-300 shadow-sm"
                        >
                        <div v-if="form.errors.billing_contact_person" class="text-red-500 text-xs mt-1">{{ form.errors.billing_contact_person }}</div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Billing Address</label>
                        <textarea
                            rows="2"
                            v-model="form.billing_address"
                            placeholder="Defaults to client's office address"
                            class="w-full rounded-md border-slate-300 shadow-sm"
                        ></textarea>
                        <div v-if="form.errors.billing_address" class="text-red-500 text-xs mt-1">{{ form.errors.billing_address }}</div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Matter / Case Title *</label>
                        <input type="text" v-model="form.name" placeholder="e.g. Smith vs. Jones" class="w-full rounded-md border-slate-300 shadow-sm">
                        <div v-if="form.errors.name" class="text-red-500 text-xs mt-1">{{ form.errors.name }}</div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Practice Area</label>
                            <select v-model="form.practice_area" class="w-full rounded-md border-slate-300 shadow-sm">
                                <option value="">Select practice area...</option>
                                <option v-for="pa in practiceAreaOptions" :key="pa.value" :value="pa.value">
                                    {{ pa.label }}
                                </option>
                            </select>
                            <div v-if="form.errors.practice_area" class="text-red-500 text-xs mt-1">{{ form.errors.practice_area }}</div>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Case / Docket Number</label>
                            <input type="text" v-model="form.case_number" placeholder="e.g. Civil Case No. R-QZN-26-01234" class="w-full rounded-md border-slate-300 shadow-sm">
                            <div v-if="form.errors.case_number" class="text-red-500 text-xs mt-1">{{ form.errors.case_number }}</div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Our Ref (Ouref)</label>
                            <input
                                type="text"
                                v-model="form.ouref"
                                placeholder="Auto-generated if left blank"
                                class="w-full rounded-md border-slate-300 shadow-sm font-mono text-sm"
                            >
                            <p class="mt-1 text-[11px] text-slate-500">Leave blank to auto-generate (ABBR-YYYY-CLIENT-MATTER).</p>
                            <div v-if="form.errors.ouref" class="text-red-500 text-xs mt-1">{{ form.errors.ouref }}</div>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Client Ref (Yref)</label>
                            <input
                                type="text"
                                v-model="form.yref"
                                placeholder="Client's internal reference"
                                class="w-full rounded-md border-slate-300 shadow-sm font-mono text-sm"
                            >
                            <div v-if="form.errors.yref" class="text-red-500 text-xs mt-1">{{ form.errors.yref }}</div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Authority / Court</label>
                        <input type="text" v-model="form.authority" placeholder="e.g. Quezon City RTC Br. 22" class="w-full rounded-md border-slate-300 shadow-sm">
                        <div v-if="form.errors.authority" class="text-red-500 text-xs mt-1">{{ form.errors.authority }}</div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Billing Type</label>
                            <select v-model="form.billing_type" class="w-full rounded-md border-slate-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-200">
                                <option value="hourly">Hourly</option>
                                <option value="fixed_rate">Fixed Rate</option>
                                <option value="contingency">Contingency</option>
                                <option value="administrative">Administrative (Internal)</option>
                            </select>
                            <div v-if="form.errors.billing_type" class="text-red-500 text-xs mt-1">{{ form.errors.billing_type }}</div>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Billing Currency</label>
                            <div class="grid grid-cols-2 gap-2">
                                <button
                                    v-for="curr in ['PHP', 'USD']"
                                    :key="curr"
                                    type="button"
                                    @click="form.currency = curr"
                                    :class="[
                                        'rounded-md border px-3 py-2 text-sm font-medium transition',
                                        form.currency === curr
                                            ? 'border-blue-600 bg-blue-50 text-blue-700 ring-1 ring-blue-600'
                                            : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50',
                                    ]"
                                >
                                    {{ curr === 'PHP' ? '₱ PHP' : '$ USD' }}
                                </button>
                            </div>
                            <div v-if="form.errors.currency" class="text-red-500 text-xs mt-1">{{ form.errors.currency }}</div>
                        </div>
                    </div>

                    <div v-if="form.billing_type === 'hourly'">
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Billing Rate Tier</label>
                        <select v-model="form.billing_tier" class="w-full rounded-md border-slate-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-200">
                            <option value="priority">Priority (120%)</option>
                            <option value="standard">Standard (100% Rack Rate)</option>
                            <option value="select">Select (80%)</option>
                            <option value="preferred">Preferred (70%)</option>
                        </select>
                        <p class="mt-1 text-xs text-slate-500">
                            Lawyers log standard hours; the tier percentage is applied automatically upon invoicing.
                        </p>
                        <div v-if="form.errors.billing_tier" class="text-red-500 text-xs mt-1">{{ form.errors.billing_tier }}</div>
                    </div>

                    <div v-if="form.billing_type === 'fixed_rate'">
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Fixed Fee Amount ({{ form.currency }}) *</label>
                        <div class="relative rounded-md shadow-sm">
                            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                                <span class="text-slate-500 sm:text-sm">{{ currencySymbol }}</span>
                            </div>
                            <input type="number" step="0.01" v-model="form.fixed_fee_amount" class="w-full rounded-md border-slate-300 pl-7 shadow-sm">
                        </div>
                        <div v-if="form.errors.fixed_fee_amount" class="text-red-500 text-xs mt-1">{{ form.errors.fixed_fee_amount }}</div>
                    </div>

                    <div v-if="form.billing_type === 'contingency'" class="space-y-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Contingency Percentage *</label>
                            <input type="number" step="0.01" v-model="form.contingency_percentage" class="w-full rounded-md border-slate-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-200">
                            <div v-if="form.errors.contingency_percentage" class="text-red-500 text-xs mt-1">{{ form.errors.contingency_percentage }}</div>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Settlement / Judgment Amount ({{ form.currency }})</label>
                            <div class="relative rounded-md shadow-sm">
                                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                                    <span class="text-slate-500 sm:text-sm">{{ currencySymbol }}</span>
                                </div>
                                <input type="number" step="0.01" v-model="form.settlement_judgment" placeholder="Amount if finalized" class="w-full rounded-md border-slate-300 pl-7 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-200">
                            </div>
                            <div v-if="form.errors.settlement_judgment" class="text-red-500 text-xs mt-1">{{ form.errors.settlement_judgment }}</div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Initial Status</label>
                        <select v-model="form.status" class="w-full rounded-md border-slate-300 shadow-sm">
                            <option value="Active">Active</option>
                            <option value="Pending">Pending</option>
                            <option value="On Hold">On Hold</option>
                            <option value="Completed">Completed</option>
                        </select>
                        <div v-if="form.errors.status" class="text-red-500 text-xs mt-1">{{ form.errors.status }}</div>
                    </div>
                </div>

                <div class="bg-slate-50 px-6 py-4 border-t flex justify-end space-x-3 mt-auto">
                    <button type="button" @click="closeModal" class="px-4 py-2 bg-slate-100 text-slate-700 rounded-md hover:bg-slate-200">Cancel</button>
                    <button type="submit" :disabled="form.processing" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 disabled:opacity-50">
                        <span v-if="form.processing">Saving...</span>
                        <span v-else>{{ matter?.id ? 'Save Changes' : 'Add Matter' }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>