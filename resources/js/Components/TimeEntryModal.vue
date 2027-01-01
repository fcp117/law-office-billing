<script setup>
import { useForm, usePage } from '@inertiajs/vue3';
import { watch, computed, ref } from 'vue';

const props = defineProps({
    show: Boolean,
    matterId: [Number, String],
    timeEntry: Object,
    tasks: { type: Array, default: () => [] },
    events: { type: Array, default: () => [] },
});

const emit = defineEmits(['close']);

const page = usePage();
const isPartner = computed(() => page.props.auth?.user?.role === 'Partner');

const billableOptions = computed(() => {
    const options = [];
    props.tasks.forEach((task) =>
        options.push({ id: task.id, type: 'App\\Models\\Task', label: `[Task] ${task.title}` })
    );
    props.events.forEach((event) =>
        options.push({ id: event.id, type: 'App\\Models\\Event', label: `[Event] ${event.title}` })
    );
    return options;
});

const form = useForm({
    start_time: '',
    hours: '',
    approved_hours: '',
    description: '',
    billable_selection: '',
    billable_id: null,
    billable_type: null,
});

const formatDateOnly = (dateString) => {
    if (!dateString) return '';
    const d = new Date(dateString);
    return new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
};

watch(
    () => props.timeEntry,
    (newEntry) => {
        if (newEntry && newEntry.id) {
            form.start_time = formatDateOnly(newEntry.start_time);
            form.hours = newEntry.hours || '';
            form.approved_hours =
                newEntry.approved_hours !== null && newEntry.approved_hours !== undefined
                    ? newEntry.approved_hours
                    : newEntry.hours || '';
            form.description = newEntry.description || '';
            if (newEntry.billable_id && newEntry.billable_type) {
                form.billable_selection = `${newEntry.billable_type}|${newEntry.billable_id}`;
            } else {
                form.billable_selection = '';
            }
        } else {
            form.reset();
        }
    },
    { immediate: true }
);

const submit = () => {
    if (form.billable_selection) {
        const [type, id] = form.billable_selection.split('|');
        form.billable_type = type;
        form.billable_id = id;
    } else {
        form.billable_type = null;
        form.billable_id = null;
    }

    if (props.timeEntry && props.timeEntry.id) {
        form.put(route('time-entries.update', props.timeEntry.id), {
            preserveScroll: true,
            onSuccess: () => emit('close'),
        });
    } else {
        form.post(route('matters.time-entries.store', props.matterId), {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                emit('close');
            },
        });
    }
};

const closeModal = () => {
    form.reset();
    form.clearErrors();
    emit('close');
    selectedTemplate.value = '';
};

const selectedTemplate = ref('');

const descriptionTemplates = [
    {
        category: 'General & Client Communications',
        items: [
            'Client conference regarding case strategy, updates, and next steps.',
            'Telephone / video conference with client regarding pending matter.',
            'Drafted and sent email report to client on status and developments.',
            'Reviewed client correspondence, supporting documents, and instructions.',
            'Legal research and analysis of applicable jurisprudence and issuances.',
            'Prepared legal opinion / memorandum.',
        ],
    },
    {
        category: 'Litigation (Civil & Criminal)',
        items: [
            'Prepared for and attended hearing / trial.',
            'Attended pre-trial conference / preliminary conference.',
            'Attended mediation / JDR proceedings.',
            'Drafted, finalized, and filed Complaint / Answer / Counterclaim.',
            'Drafted and filed Motion / Comment / Opposition.',
            'Drafted and filed Judicial Affidavit / witness direct testimony.',
            'Drafted and filed Position Paper / Memorandum / Formal Offer of Evidence.',
            'Drafted and filed Petition for Review / Appeal / Motion for Reconsideration.',
            'Prepared and sent Demand Letter / Notice of Claim.',
            'Reviewed court order / resolution / decision and advised client on remedies.',
            'Coordinated with court branch / process server regarding filing and service.',
        ],
    },
    {
        category: 'Labor & Employment (NLRC / DOLE)',
        items: [
            'Attended mandatory conciliation-mediation conference (SEnA / NLRC).',
            'Drafted Notice to Explain (NTE) / Show Cause Memo and reviewed employee reply.',
            'Drafted Notice of Decision / administrative hearing minutes.',
            'Drafted and filed Position Paper / Reply / Rejoinder before the Labor Arbiter.',
            'Reviewed employment contract / CBA / company policy and recommended revisions.',
            'Prepared Memorandum of Appeal before the NLRC.',
        ],
    },
    {
        category: 'Maritime & Seafarer Claims',
        items: [
            'Reviewed seafarer medical reports, POEA-SEC / DMW-SEC provisions, and CBA terms.',
            'Attended conference with manning agency / P&I club correspondent.',
            'Drafted Position Paper / defense submission on disability or death claim.',
            'Reviewed settlement proposal and prepared Release, Waiver, and Quitclaim.',
            'Attended NCMB / voluntary arbitration conference.',
        ],
    },
    {
        category: 'Corporate, Commercial & Real Estate',
        items: [
            'Reviewed, revised, and commented on contract / agreement.',
            'Drafted Board Resolution / Secretary’s Certificate.',
            'Prepared General Information Sheet (GIS) and SEC reportorial filings.',
            'Reviewed corporate housekeeping records, Articles of Incorporation, and By-Laws.',
            'Drafted Deed of Sale / Lease Agreement / Memorandum of Agreement.',
            'Reviewed Transfer Certificate of Title (TCT/CCT) and conducted due diligence.',
            'Coordinated with Registry of Deeds / LGU / BIR regarding transfer and registration.',
        ],
    },
    {
        category: 'Intellectual Property & Regulatory / Tax',
        items: [
            'Conducted trademark / prior art search and advised on registrability.',
            'Prepared and filed trademark / patent / copyright application with IPOPHL.',
            'Drafted Response to Office Action / Registrability Report.',
            'Drafted Notice of Opposition / Verified Answer in IPOPHL inter partes case.',
            'Reviewed BIR Letter of Authority (LOA) / PAN / FAN and drafted protest letter.',
            'Attended meeting / hearing with regulatory agency (SEC / BIR / IPOPHL / BSP).',
        ],
    },
];

const applyTemplate = () => {
    if (!selectedTemplate.value) return;

    const current = (form.description || '').trim();
    if (!current) {
        form.description = selectedTemplate.value;
    } else {
        // Append cleanly on a new line or after a semicolon
        const separator = current.endsWith('.') || current.endsWith(';') ? ' ' : '; ';
        form.description = `${current}${separator}${selectedTemplate.value}`;
    }

    // Reset dropdown so the user can immediately pick another phrase if desired
    selectedTemplate.value = '';
};
</script>

<template>
    <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900 bg-opacity-50 backdrop-blur-sm">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-lg overflow-hidden flex flex-col">
            <div class="bg-slate-50 px-6 py-4 border-b border-slate-100 flex justify-between items-center">
                <h3 class="text-lg font-bold text-slate-800">
                    {{ timeEntry ? 'Edit Time Entry' : 'Log Billable Time' }}
                </h3>
                <button @click="closeModal" class="text-slate-400 hover:text-red-500">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            <form @submit.prevent="submit">
                <div class="p-6 space-y-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Link to Task or Event *</label>
                        <select v-model="form.billable_selection" class="w-full rounded-md border-slate-300 shadow-sm bg-white" required>
                            <option value="" disabled>Select a task or event...</option>
                            <option v-for="option in billableOptions" :key="option.type + option.id" :value="`${option.type}|${option.id}`">
                                {{ option.label }}
                            </option>
                        </select>
                        <div v-if="form.errors.billable_selection" class="text-red-500 text-xs mt-1">{{ form.errors.billable_selection }}</div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-sm font-semibold text-slate-700">Work Description *</label>
                            <span class="text-[11px] text-slate-400">Pick a template to insert, then edit as needed</span>
                        </div>

                        <!-- Quick-Insert Template Dropdown -->
                        <select
                            v-model="selectedTemplate"
                            @change="applyTemplate"
                            class="w-full mb-2 rounded-md border-slate-300 bg-slate-50 text-xs text-slate-700 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        >
                            <option value="">+ Insert standard description template...</option>
                            <optgroup
                                v-for="group in descriptionTemplates"
                                :key="group.category"
                                :label="group.category"
                            >
                                <option
                                    v-for="item in group.items"
                                    :key="item"
                                    :value="item"
                                >
                                    {{ item }}
                                </option>
                            </optgroup>
                        </select>

                        <!-- Editable Textarea -->
                        <textarea
                            v-model="form.description"
                            rows="3"
                            placeholder="Type directly or insert from the template dropdown above..."
                            class="w-full rounded-md border-slate-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            required
                        ></textarea>
                        <div v-if="form.errors.description" class="text-red-500 text-xs mt-1">{{ form.errors.description }}</div>
                    </div>

                    <div :class="isPartner ? 'grid grid-cols-3 gap-4' : 'grid grid-cols-2 gap-4'">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Date *</label>
                            <input type="date" v-model="form.start_time" class="w-full rounded-md border-slate-300 shadow-sm" required>
                            <div v-if="form.errors.start_time" class="text-red-500 text-xs mt-1">{{ form.errors.start_time }}</div>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Logged Hours *</label>
                            <input type="number" step="0.01" min="0.01" v-model="form.hours" class="w-full rounded-md border-slate-300 shadow-sm" required>
                            <div v-if="form.errors.hours" class="text-red-500 text-xs mt-1">{{ form.errors.hours }}</div>
                        </div>

                        <!-- Partner-Only Approved Hours Input -->
                        <div v-if="isPartner">
                            <label class="block text-sm font-semibold text-emerald-700 mb-1">Approved Hours</label>
                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                v-model="form.approved_hours"
                                placeholder="Leave blank if pending"
                                class="w-full rounded-md border-emerald-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                            >
                            <div v-if="form.errors.approved_hours" class="text-red-500 text-xs mt-1">{{ form.errors.approved_hours }}</div>
                        </div>
                    </div>
                </div>

                <div class="bg-slate-50 px-6 py-4 border-t flex justify-end space-x-3 mt-auto">
                    <button type="button" @click="closeModal" class="px-4 py-2 bg-slate-100 text-slate-700 rounded-md hover:bg-slate-200">Cancel</button>
                    <button type="submit" :disabled="form.processing" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                        {{ timeEntry ? 'Save Changes' : 'Log Time' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>