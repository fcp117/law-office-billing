<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    kpis: Object,
    events: Array,
    tasks: Array,
    matters: Array,
});

const selectedCurrency = ref('PHP'); // 'PHP' | 'USD'

const activeKpi = computed(() => {
    return props.kpis?.[selectedCurrency.value] || {
        unbilled_total: 0,
        unbilled_ready: 0,
        unapproved_count: 0,
        billed_mtd: 0,
        paid_mtd: 0,
        billed_ytd: 0,
        paid_ytd: 0,
        unpaid_ar: 0,
        overdue_ar: 0,
        queued_special_total: 0,
        queued_special_count: 0,
    };
});

const formatMoney = (amount, currency = selectedCurrency.value) => {
    const symbol = currency === 'USD' ? '$' : '₱';
    return (
        symbol +
        Number(amount || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        })
    );
};

const formatDateTime = (dateStr) => {
    if (!dateStr) return '—';
    return new Date(dateStr).toLocaleString('en-US', {
        month: 'short',
        day: '2-digit',
        year: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
    });
};

const formatDate = (dateStr) => {
    if (!dateStr) return '—';
    return new Date(dateStr).toLocaleDateString('en-US', {
        month: 'short',
        day: '2-digit',
        year: 'numeric',
    });
};

const toggleTaskStatus = (task) => {
    router.patch(
        route('tasks.update', task.id),
        { status: task.status === 'Completed' ? 'Pending' : 'Completed' },
        { preserveScroll: true }
    );
};
</script>

<template>
    <Head title="Firm Overview" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                        Firm-wide Overview
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Executive snapshot across matters, special billing, receivables, and upcoming deadlines
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <!-- Currency Toggle -->
                    <div class="inline-flex rounded-lg bg-slate-200 p-1 text-xs font-semibold">
                        <button
                            type="button"
                            @click="selectedCurrency = 'PHP'"
                            :class="selectedCurrency === 'PHP' ? 'bg-white text-slate-900 shadow' : 'text-slate-600 hover:text-slate-900'"
                            class="px-3 py-1.5 rounded-md transition"
                        >
                            PHP (₱)
                        </button>
                        <button
                            type="button"
                            @click="selectedCurrency = 'USD'"
                            :class="selectedCurrency === 'USD' ? 'bg-white text-slate-900 shadow' : 'text-slate-600 hover:text-slate-900'"
                            class="px-3 py-1.5 rounded-md transition"
                        >
                            USD ($)
                        </button>
                    </div>

                    <Link
                        :href="route('billing.overview')"
                        class="rounded-md bg-slate-800 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-700 transition"
                    >
                        Billing Overview
                    </Link>
                    <Link
                        :href="route('special-billing.index')"
                        class="rounded-md bg-blue-600 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-700 transition"
                    >
                        Special Billing
                    </Link>
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                <!-- 4-CARD EXECUTIVE KPI STRIP -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <!-- 1. Unbilled WIP -->
                    <div class="bg-white p-5 rounded-lg shadow border-l-4 border-indigo-600">
                        <div class="flex justify-between items-start gap-2">
                            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                                Unbilled WIP ({{ selectedCurrency }})
                            </span>
                            <span
                                v-if="activeKpi.unapproved_count > 0"
                                class="text-[11px] font-semibold text-amber-800 bg-amber-100 px-2 py-0.5 rounded-full whitespace-nowrap"
                            >
                                {{ activeKpi.unapproved_count }} unapproved
                            </span>
                        </div>
                        <p class="text-2xl font-bold text-slate-900 mt-2">
                            {{ formatMoney(activeKpi.unbilled_total) }}
                        </p>
                        <p class="text-xs text-slate-500 mt-1">
                            Ready to bill:
                            <strong class="text-emerald-700">{{ formatMoney(activeKpi.unbilled_ready) }}</strong>
                        </p>
                    </div>

                    <!-- 2. Unpaid Receivables (Open A/R) -->
                    <div class="bg-white p-5 rounded-lg shadow border-l-4 border-rose-600">
                        <div class="flex justify-between items-start gap-2">
                            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                                Open Receivables (A/R)
                            </span>
                            <Link
                                :href="route('billing.overview')"
                                class="text-[11px] font-semibold text-blue-600 hover:underline whitespace-nowrap"
                            >
                                Aging &rarr;
                            </Link>
                        </div>
                        <p class="text-2xl font-bold text-slate-900 mt-2">
                            {{ formatMoney(activeKpi.unpaid_ar) }}
                        </p>
                        <p class="text-xs text-slate-500 mt-1">
                            Overdue:
                            <strong class="text-rose-700">{{ formatMoney(activeKpi.overdue_ar) }}</strong>
                        </p>
                    </div>

                    <!-- 3. Billed vs. Collected (MTD & YTD) -->
                    <div class="bg-white p-5 rounded-lg shadow border-l-4 border-emerald-600">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Billed &amp; Collected
                        </span>
                        <div class="mt-2 space-y-1.5 text-xs">
                            <div class="flex justify-between items-center">
                                <span class="text-slate-500">MTD Billed / Paid:</span>
                                <span class="font-semibold text-slate-800 text-right">
                                    {{ formatMoney(activeKpi.billed_mtd) }} /
                                    <span class="text-emerald-700">{{ formatMoney(activeKpi.paid_mtd) }}</span>
                                </span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-slate-500">YTD Billed / Paid:</span>
                                <span class="font-semibold text-slate-800 text-right">
                                    {{ formatMoney(activeKpi.billed_ytd) }} /
                                    <span class="text-emerald-700">{{ formatMoney(activeKpi.paid_ytd) }}</span>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- 4. Queued Special Billing -->
                    <div class="bg-white p-5 rounded-lg shadow border-l-4 border-amber-500">
                        <div class="flex justify-between items-start gap-2">
                            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                                Special Billing Queue
                            </span>
                            <span class="text-[11px] font-semibold text-amber-800 bg-amber-100 px-2 py-0.5 rounded-full whitespace-nowrap">
                                {{ activeKpi.queued_special_count }} queued
                            </span>
                        </div>
                        <p class="text-2xl font-bold text-slate-900 mt-2">
                            {{ formatMoney(activeKpi.queued_special_total) }}
                        </p>
                        <p class="text-xs text-slate-500 mt-1">
                            <Link :href="route('special-billing.index')" class="text-blue-600 font-semibold hover:underline">
                                Review &amp; mark as Sent &rarr;
                            </Link>
                        </p>
                    </div>
                </div>

                <!-- OPERATIONAL PANELS: EVENTS, TASKS, & ACTIVE MATTERS -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <div class="lg:col-span-2 space-y-6">
                        <!-- Upcoming Events -->
                        <div class="bg-white p-6 rounded-lg shadow">
                            <div class="flex items-center justify-between mb-4 border-b pb-2">
                                <h2 class="text-lg font-bold text-slate-800">Upcoming Events</h2>
                                <span class="text-xs font-semibold text-slate-500">{{ events.length }} scheduled</span>
                            </div>

                            <ul v-if="events.length > 0" class="divide-y divide-slate-100">
                                <li
                                    v-for="event in events"
                                    :key="event.id"
                                    class="py-3 first:pt-0 last:pb-0 flex flex-col sm:flex-row sm:justify-between sm:items-center gap-2"
                                >
                                    <div class="min-w-0">
                                        <div class="font-semibold text-gray-800 truncate">{{ event.title }}</div>
                                        <Link
                                            v-if="event.matter"
                                            :href="route('matters.show', event.matter.id)"
                                            class="text-xs text-blue-600 hover:underline truncate block"
                                        >
                                            {{ event.matter.name }}
                                        </Link>
                                        <span v-else class="text-xs text-slate-400">Firm-wide / General</span>
                                    </div>
                                    <div class="text-xs font-medium text-red-700 bg-red-50 px-2.5 py-1 rounded self-start sm:self-center whitespace-nowrap">
                                        {{ formatDateTime(event.scheduled_at) }}
                                    </div>
                                </li>
                            </ul>
                            <p v-else class="text-gray-500 text-sm italic">No upcoming events scheduled.</p>
                        </div>

                        <!-- Pending Tasks -->
                        <div class="bg-white p-6 rounded-lg shadow">
                            <div class="flex items-center justify-between mb-4 border-b pb-2">
                                <h2 class="text-lg font-bold text-slate-800">Pending Tasks</h2>
                                <span class="text-xs font-semibold text-slate-500">{{ tasks.length }} open</span>
                            </div>

                            <ul v-if="tasks.length > 0" class="divide-y divide-slate-100">
                                <li
                                    v-for="task in tasks"
                                    :key="task.id"
                                    class="py-3 first:pt-0 last:pb-0 flex flex-col sm:flex-row sm:justify-between sm:items-center gap-2"
                                >
                                    <div class="flex items-start space-x-3 min-w-0">
                                        <input
                                            type="checkbox"
                                            :checked="task.status === 'Completed'"
                                            @change="toggleTaskStatus(task)"
                                            class="mt-1 rounded border-gray-300 text-blue-600 shadow-sm focus:ring-blue-500 cursor-pointer"
                                        />
                                        <div class="min-w-0">
                                            <div class="font-semibold text-gray-800 truncate">{{ task.title }}</div>
                                            <Link
                                                v-if="task.matter"
                                                :href="route('matters.show', task.matter.id)"
                                                class="text-xs text-blue-600 hover:underline truncate block"
                                            >
                                                {{ task.matter.name }}
                                            </Link>
                                            <span v-else class="text-xs text-slate-400">General Task</span>
                                        </div>
                                    </div>
                                    <div
                                        v-if="task.deadline"
                                        class="text-xs font-medium text-amber-800 bg-amber-50 px-2.5 py-1 rounded self-start sm:self-center whitespace-nowrap"
                                    >
                                        Due: {{ formatDate(task.deadline) }}
                                    </div>
                                </li>
                            </ul>
                            <p v-else class="text-gray-500 text-sm italic">All caught up! No pending tasks.</p>
                        </div>
                    </div>

                    <!-- Active Matters -->
                    <div class="bg-white p-6 rounded-lg shadow h-fit">
                        <div class="flex items-center justify-between mb-4 border-b pb-2">
                            <h2 class="text-lg font-bold text-slate-800">Active Matters</h2>
                            <span class="text-xs font-semibold text-slate-500">{{ matters.length }} active</span>
                        </div>

                        <ul v-if="matters.length > 0" class="space-y-2 max-h-[34rem] overflow-y-auto pr-1">
                            <li v-for="matter in matters" :key="matter.id">
                                <Link
                                    :href="route('matters.show', matter.id)"
                                    class="block p-3 rounded hover:bg-slate-50 transition border border-slate-100 hover:border-slate-200"
                                >
                                    <div class="text-xs font-medium text-slate-500 truncate">
                                        {{ matter.client?.name || 'No Client' }}
                                    </div>
                                    <div class="font-semibold text-blue-600 text-sm mt-0.5 line-clamp-2">
                                        {{ matter.name }}
                                    </div>
                                    <div class="text-xs text-gray-500 mt-1.5 flex items-center justify-between gap-2">
                                        <span class="truncate">{{ matter.authority || 'General' }}</span>
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-semibold text-[11px] whitespace-nowrap">
                                            {{ matter.status }}
                                        </span>
                                    </div>
                                </Link>
                            </li>
                        </ul>
                        <p v-else class="text-gray-500 text-sm italic">No active matters found.</p>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>