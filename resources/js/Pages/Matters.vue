<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import DashboardMatterModal from '@/Components/DashboardMatterModal.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    matters: {
        type: Array,
        default: () => [],
    },
    clients: {
        type: Array,
        default: () => [],
    },
});

const STORAGE_KEY = 'ocbocc_matters_table_prefs_v1';

// Load saved preferences from localStorage (defaults to 'table' view)
const loadSavedPrefs = () => {
    try {
        const raw = localStorage.getItem(STORAGE_KEY);
        return raw ? JSON.parse(raw) : {};
    } catch {
        return {};
    }
};

const savedPrefs = loadSavedPrefs();

// UI & Filter State
const searchQuery = ref('');
const isMatterModalOpen = ref(false);
const viewMode = ref(savedPrefs.viewMode || 'table'); // Defaults to 'table'
const isColumnsMenuOpen = ref(false);
const columnsMenuRef = ref(null);

// Sorting State
const sortKey = ref(savedPrefs.sortKey || 'name');
const sortOrder = ref(savedPrefs.sortOrder || 'asc'); // 'asc' | 'desc'

// Column Definitions with default & minimum pixel widths
const availableColumns = [
    { key: 'name', label: 'Matter Name', defaultVisible: true, sortable: true, defaultWidth: 260, minWidth: 140 },
    { key: 'currency', label: 'Currency', defaultVisible: true, sortable: true, defaultWidth: 100, minWidth: 80 },
    { key: 'case_number', label: 'Case Number', defaultVisible: true, sortable: true, defaultWidth: 160, minWidth: 110 },
    { key: 'ouref', label: 'Ouref', defaultVisible: true, sortable: true, defaultWidth: 130, minWidth: 90 },
    { key: 'yref', label: 'Yref', defaultVisible: true, sortable: true, defaultWidth: 130, minWidth: 90 },
    { key: 'client', label: 'Client', defaultVisible: true, sortable: true, defaultWidth: 210, minWidth: 120 },
    { key: 'practice_area', label: 'Practice Area', defaultVisible: true, sortable: true, defaultWidth: 160, minWidth: 110 },
    { key: 'description', label: 'Description', defaultVisible: false, sortable: true, defaultWidth: 240, minWidth: 130 },
    { key: 'status', label: 'Status', defaultVisible: false, sortable: true, defaultWidth: 120, minWidth: 90 },
    { key: 'billing_type', label: 'Billing Type', defaultVisible: false, sortable: true, defaultWidth: 140, minWidth: 110 },
];

const defaultWidthsMap = Object.fromEntries(
    availableColumns.map((col) => [col.key, col.defaultWidth])
);

const columnWidths = ref({
    ...defaultWidthsMap,
    ...(savedPrefs.columnWidths || {}),
});

const visibleColumnKeys = ref(
    Array.isArray(savedPrefs.visibleColumnKeys) && savedPrefs.visibleColumnKeys.length > 0
        ? savedPrefs.visibleColumnKeys
        : availableColumns.filter((col) => col.defaultVisible).map((col) => col.key)
);

const visibleColumns = computed(() =>
    availableColumns.filter((col) => visibleColumnKeys.value.includes(col.key))
);

// Persist user preferences (view mode, visible columns, column widths, sort)
watch(
    [viewMode, visibleColumnKeys, columnWidths, sortKey, sortOrder],
    () => {
        try {
            localStorage.setItem(
                STORAGE_KEY,
                JSON.stringify({
                    viewMode: viewMode.value,
                    visibleColumnKeys: visibleColumnKeys.value,
                    columnWidths: columnWidths.value,
                    sortKey: sortKey.value,
                    sortOrder: sortOrder.value,
                })
            );
        } catch {
            // Ignore storage quota errors
        }
    },
    { deep: true }
);

const toggleColumn = (key) => {
    if (visibleColumnKeys.value.includes(key)) {
        if (visibleColumnKeys.value.length > 1) {
            visibleColumnKeys.value = visibleColumnKeys.value.filter((k) => k !== key);
        }
    } else {
        visibleColumnKeys.value.push(key);
    }
};

const resetTableLayout = () => {
    visibleColumnKeys.value = availableColumns
        .filter((col) => col.defaultVisible)
        .map((col) => col.key);
    columnWidths.value = { ...defaultWidthsMap };
};

// Dynamic Column Drag-to-Resize Logic
const resizingState = ref(null);

const startResize = (event, col) => {
    event.preventDefault();
    event.stopPropagation();

    // Measure the actual rendered <th> width so the first drag never jumps
    const thEl = event.currentTarget.closest('th');
    const currentRenderedWidth = thEl
        ? Math.round(thEl.getBoundingClientRect().width)
        : (columnWidths.value[col.key] || col.defaultWidth);

    resizingState.value = {
        key: col.key,
        minWidth: col.minWidth || 80,
        startX: event.clientX,
        startWidth: currentRenderedWidth,
    };

    document.body.style.cursor = 'col-resize';
    document.body.style.userSelect = 'none';
    window.addEventListener('mousemove', onResizeMove);
    window.addEventListener('mouseup', stopResize);
};

const onResizeMove = (event) => {
    if (!resizingState.value) return;
    const { key, minWidth, startX, startWidth } = resizingState.value;
    const delta = event.clientX - startX;
    columnWidths.value = {
        ...columnWidths.value,
        [key]: Math.max(minWidth, startWidth + delta),
    };
};

const stopResize = () => {
    resizingState.value = null;
    document.body.style.cursor = '';
    document.body.style.userSelect = '';
    window.removeEventListener('mousemove', onResizeMove);
    window.removeEventListener('mouseup', stopResize);
};

// Double-click resizer handle to restore that column's default width
const resetSingleColumnWidth = (col) => {
    columnWidths.value = {
        ...columnWidths.value,
        [col.key]: col.defaultWidth,
    };
};

// Sorting Helper
const toggleSort = (key) => {
    if (sortKey.value === key) {
        sortOrder.value = sortOrder.value === 'asc' ? 'desc' : 'asc';
    } else {
        sortKey.value = key;
        sortOrder.value = 'asc';
    }
};

const getMatterFieldValue = (matter, key) => {
    switch (key) {
        case 'client':
            return matter.client?.name ?? '';
        case 'currency':
            return matter.currency || 'PHP';
        default:
            return matter[key] ?? '';
    }
};

const formatBillingType = (type) => {
    if (!type) return '—';
    return type
        .replace(/_/g, ' ')
        .replace(/\b\w/g, (char) => char.toUpperCase());
};

// Filter + Sort Computed List
const processedMatters = computed(() => {
    let list = [...(props.matters || [])];

    if (searchQuery.value.trim()) {
        const lowerCaseQuery = searchQuery.value.toLowerCase().trim();
        list = list.filter((matter) =>
            [
                matter.name,
                matter.case_number,
                matter.ouref,
                matter.yref,
                matter.client?.name,
                matter.practice_area,
                matter.description,
            ]
                .filter(Boolean)
                .some((field) => String(field).toLowerCase().includes(lowerCaseQuery))
        );
    }

    if (sortKey.value) {
        list.sort((a, b) => {
            const valA = String(getMatterFieldValue(a, sortKey.value)).toLowerCase();
            const valB = String(getMatterFieldValue(b, sortKey.value)).toLowerCase();

            if (!valA && valB) return 1;
            if (valA && !valB) return -1;

            const comparison = valA.localeCompare(valB, undefined, { numeric: true });
            return sortOrder.value === 'asc' ? comparison : -comparison;
        });
    }

    return list;
});

// Close column dropdown when clicking outside
const handleClickOutside = (event) => {
    if (columnsMenuRef.value && !columnsMenuRef.value.contains(event.target)) {
        isColumnsMenuOpen.value = false;
    }
};

onMounted(() => document.addEventListener('click', handleClickOutside));
onUnmounted(() => {
    document.removeEventListener('click', handleClickOutside);
    stopResize();
});
</script>

<template>
    <Head title="OCBOCC Case Information Management System" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <div class="flex items-center space-x-4">
                    <h2 class="font-semibold text-xl text-gray-800 leading-tight">Matters</h2>
                    <Link :href="route('dashboard')" class="text-sm text-gray-500 hover:text-blue-600 transition">
                        Back to Dashboard
                    </Link>
                </div>
                <button
                    @click="isMatterModalOpen = true"
                    class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-semibold transition shadow-sm"
                >
                    + Add Matter
                </button>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <!-- Controls Toolbar -->
                <div class="mb-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                    <!-- Search Input -->
                    <div class="relative w-full lg:max-w-md">
                        <input
                            type="text"
                            v-model="searchQuery"
                            placeholder="Search matters by name, case no., ouref, yref, client..."
                            class="w-full border-slate-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm pr-8"
                        />
                        <button
                            v-if="searchQuery"
                            @click="searchQuery = ''"
                            type="button"
                            class="absolute inset-y-0 right-2.5 flex items-center text-slate-400 hover:text-slate-600 text-sm"
                            title="Clear search"
                        >
                            &times;
                        </button>
                    </div>

                    <!-- Right Controls: Sort + Columns Dropdown + View Toggle -->
                    <div class="flex flex-wrap items-center gap-2.5">
                        <!-- Sort Selector -->
                        <div class="inline-flex items-center rounded-md shadow-sm bg-white border border-slate-300 text-sm">
                            <span class="pl-3 pr-1.5 text-slate-500 text-xs font-medium uppercase tracking-wider">Sort:</span>
                            <select
                                v-model="sortKey"
                                class="border-0 bg-transparent py-1.5 pl-1 pr-7 text-sm text-slate-700 focus:ring-0"
                            >
                                <option
                                    v-for="col in availableColumns.filter((c) => c.sortable)"
                                    :key="col.key"
                                    :value="col.key"
                                >
                                    {{ col.label }}
                                </option>
                            </select>
                            <button
                                type="button"
                                @click="sortOrder = sortOrder === 'asc' ? 'desc' : 'asc'"
                                class="px-2.5 py-1.5 border-l border-slate-200 text-slate-600 hover:bg-slate-50 rounded-r-md"
                                :title="sortOrder === 'asc' ? 'Ascending (A–Z)' : 'Descending (Z–A)'"
                            >
                                {{ sortOrder === 'asc' ? '↑ Asc' : '↓ Desc' }}
                            </button>
                        </div>

                        <!-- Column Picker Dropdown (Table view) -->
                        <div v-if="viewMode === 'table'" class="relative" ref="columnsMenuRef">
                            <button
                                type="button"
                                @click="isColumnsMenuOpen = !isColumnsMenuOpen"
                                class="inline-flex items-center gap-1.5 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 px-3 py-1.5 rounded-md text-sm font-medium shadow-sm transition"
                            >
                                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7" />
                                </svg>
                                Columns ({{ visibleColumnKeys.length }})
                            </button>

                            <div
                                v-if="isColumnsMenuOpen"
                                class="absolute right-0 mt-2 w-60 bg-white rounded-lg shadow-lg border border-slate-200 z-20 py-2"
                            >
                                <div class="px-3 pb-1.5 mb-1 border-b border-slate-100 flex justify-between items-center">
                                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Columns &amp; Widths</span>
                                    <button
                                        type="button"
                                        @click="resetTableLayout"
                                        class="text-xs text-blue-600 hover:underline"
                                        title="Restore default columns and column widths"
                                    >
                                        Reset All
                                    </button>
                                </div>
                                <label
                                    v-for="col in availableColumns"
                                    :key="col.key"
                                    class="flex items-center px-3 py-1.5 text-sm text-slate-700 hover:bg-slate-50 cursor-pointer"
                                >
                                    <input
                                        type="checkbox"
                                        :checked="visibleColumnKeys.includes(col.key)"
                                        :disabled="visibleColumnKeys.length === 1 && visibleColumnKeys.includes(col.key)"
                                        @change="toggleColumn(col.key)"
                                        class="rounded border-slate-300 text-blue-600 focus:ring-blue-500 mr-2.5"
                                    />
                                    {{ col.label }}
                                </label>
                            </div>
                        </div>

                        <!-- Table / Cards Segmented View Switcher (Table first as default) -->
                        <div class="inline-flex rounded-md shadow-sm bg-slate-100 p-0.5 border border-slate-300">
                            <button
                                type="button"
                                @click="viewMode = 'table'"
                                :class="[
                                    'inline-flex items-center gap-1.5 px-3 py-1 rounded text-sm font-medium transition',
                                    viewMode === 'table'
                                        ? 'bg-white text-blue-600 shadow-sm'
                                        : 'text-slate-600 hover:text-slate-900',
                                ]"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                </svg>
                                Table
                            </button>
                            <button
                                type="button"
                                @click="viewMode = 'cards'"
                                :class="[
                                    'inline-flex items-center gap-1.5 px-3 py-1 rounded text-sm font-medium transition',
                                    viewMode === 'cards'
                                        ? 'bg-white text-blue-600 shadow-sm'
                                        : 'text-slate-600 hover:text-slate-900',
                                ]"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                                </svg>
                                Cards
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Result Count Summary & Resize Hint -->
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
                    <div>
                        Showing <span class="font-semibold text-slate-700">{{ processedMatters.length }}</span>
                        of {{ matters.length }} matters
                    </div>
                    <div v-if="viewMode === 'table'" class="text-slate-400">
                        Drag column edges to resize &bull; Double-click edge to reset width
                    </div>
                </div>

                <!-- VIEW 1 (DEFAULT): Resizable & Configurable Table Layout -->
                <div
                    v-if="viewMode === 'table' && processedMatters.length > 0"
                    class="bg-white shadow-sm border border-slate-200 rounded-lg overflow-hidden"
                >
                    <div class="overflow-x-auto">
                        <table class="table-fixed divide-y divide-slate-200 text-sm w-max">
                            <colgroup>
                                <col
                                    v-for="col in visibleColumns"
                                    :key="col.key"
                                    :style="{ width: `${columnWidths[col.key] || col.defaultWidth}px` }"
                                />
                                <col style="width: 90px" />
                            </colgroup>

                            <thead class="bg-slate-50">
                                <tr>
                                    <th
                                        v-for="col in visibleColumns"
                                        :key="col.key"
                                        scope="col"
                                        class="relative px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-600 select-none group border-r border-slate-200/70"
                                    >
                                        <div
                                            @click="col.sortable && toggleSort(col.key)"
                                            :class="[
                                                'flex items-center gap-1 pr-2 overflow-hidden',
                                                col.sortable ? 'cursor-pointer hover:text-slate-900' : '',
                                            ]"
                                        >
                                            <span class="truncate">{{ col.label }}</span>
                                            <span v-if="col.sortable" class="shrink-0 text-slate-400">
                                                <template v-if="sortKey === col.key">
                                                    <span class="text-blue-600 font-bold">
                                                        {{ sortOrder === 'asc' ? '↑' : '↓' }}
                                                    </span>
                                                </template>
                                                <template v-else>↕</template>
                                            </span>
                                        </div>

                                        <!-- Drag-to-Resize Handle (straddles border for easy grabbing) -->
                                        <div
                                            @mousedown="startResize($event, col)"
                                            @dblclick.stop="resetSingleColumnWidth(col)"
                                            @click.stop
                                            title="Drag to resize column (double-click to reset)"
                                            :class="[
                                                'absolute top-0 -right-1.5 h-full w-3 cursor-col-resize flex items-center justify-center z-20 transition-colors',
                                                resizingState?.key === col.key
                                                    ? 'bg-blue-500/20'
                                                    : 'hover:bg-blue-400/15',
                                            ]"
                                        >
                                            <span
                                                :class="[
                                                    'w-0.5 h-4 rounded-full transition-colors',
                                                    resizingState?.key === col.key
                                                        ? 'bg-blue-600'
                                                        : 'bg-slate-300 group-hover:bg-blue-500',
                                                ]"
                                            ></span>
                                        </div>
                                    </th>

                                    <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-600">
                                        Action
                                    </th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-200 bg-white">
                                <tr
                                    v-for="matter in processedMatters"
                                    :key="matter.id"
                                    class="hover:bg-slate-50 transition-colors"
                                >
                                    <td
                                        v-for="col in visibleColumns"
                                        :key="col.key"
                                        class="px-4 py-3 text-slate-700 align-top overflow-hidden"
                                    >
                                        <!-- Matter Name Link -->
                                        <template v-if="col.key === 'name'">
                                            <Link
                                                :href="route('matters.show', matter.id)"
                                                class="block truncate font-semibold text-blue-600 hover:text-blue-800 hover:underline"
                                                :title="matter.name"
                                            >
                                                {{ matter.name }}
                                            </Link>
                                        </template>

                                        <!-- Currency Pill -->
                                        <template v-else-if="col.key === 'currency'">
                                            <span
                                                :class="[
                                                    'inline-flex items-center rounded-md px-2 py-0.5 text-xs font-semibold',
                                                    (matter.currency || 'PHP') === 'PHP'
                                                        ? 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20'
                                                        : 'bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20',
                                                ]"
                                            >
                                                {{ matter.currency || 'PHP' }}
                                            </span>
                                        </template>

                                        <!-- Client Name -->
                                        <template v-else-if="col.key === 'client'">
                                            <span class="block truncate" :title="matter.client?.name">
                                                {{ matter.client?.name || '—' }}
                                            </span>
                                        </template>

                                        <!-- Status Badge -->
                                        <template v-else-if="col.key === 'status'">
                                            <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700 capitalize">
                                                {{ matter.status || '—' }}
                                            </span>
                                        </template>

                                        <!-- Billing Type -->
                                        <template v-else-if="col.key === 'billing_type'">
                                            <span class="block truncate" :title="formatBillingType(matter.billing_type)">
                                                {{ formatBillingType(matter.billing_type) }}
                                            </span>
                                        </template>

                                        <!-- Standard Text Columns (Case Number, Ouref, Yref, Practice Area, Description) -->
                                        <template v-else>
                                            <span class="block truncate" :title="matter[col.key]">
                                                {{ matter[col.key] || '—' }}
                                            </span>
                                        </template>
                                    </td>

                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <Link
                                            :href="route('matters.show', matter.id)"
                                            class="text-xs font-semibold text-blue-600 hover:text-blue-800 hover:underline"
                                        >
                                            Open &rarr;
                                        </Link>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- VIEW 2: Stacked Card Layout -->
                <div v-else-if="viewMode === 'cards' && processedMatters.length > 0" class="flex flex-col space-y-4">
                    <div
                        v-for="matter in processedMatters"
                        :key="matter.id"
                        class="bg-white shadow-sm border border-slate-200 rounded-lg p-6 hover:shadow-md transition-shadow duration-200"
                    >
                        <div class="flex flex-wrap items-center gap-2.5 mb-4">
                            <Link
                                :href="route('matters.show', matter.id)"
                                class="text-xl font-semibold text-blue-600 hover:text-blue-800 hover:underline"
                            >
                                {{ matter.name }}
                            </Link>
                            <span
                                :class="[
                                    'inline-flex items-center rounded-md px-2 py-0.5 text-xs font-semibold',
                                    (matter.currency || 'PHP') === 'PHP'
                                        ? 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20'
                                        : 'bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20',
                                ]"
                            >
                                {{ matter.currency || 'PHP' }}
                            </span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4 text-sm text-slate-600">
                            <div>
                                <span class="font-medium text-slate-900 block mb-1">Case Number</span>
                                {{ matter.case_number || '—' }}
                            </div>
                            <div>
                                <span class="font-medium text-slate-900 block mb-1">Ouref</span>
                                {{ matter.ouref || '—' }}
                            </div>
                            <div>
                                <span class="font-medium text-slate-900 block mb-1">Yref</span>
                                {{ matter.yref || '—' }}
                            </div>
                            <div>
                                <span class="font-medium text-slate-900 block mb-1">Client</span>
                                {{ matter.client?.name || '—' }}
                            </div>
                            <div>
                                <span class="font-medium text-slate-900 block mb-1">Practice Area</span>
                                {{ matter.practice_area || '—' }}
                            </div>
                            <div>
                                <span class="font-medium text-slate-900 block mb-1">Description</span>
                                <span class="truncate block" :title="matter.description">
                                    {{ matter.description || '—' }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Shared Empty State -->
                <div
                    v-if="processedMatters.length === 0"
                    class="bg-white text-center py-10 rounded-lg border border-slate-200 text-slate-500"
                >
                    No matters found<span v-if="searchQuery"> matching "{{ searchQuery }}"</span>.
                </div>
            </div>
        </div>

        <DashboardMatterModal
            :show="isMatterModalOpen"
            :clients="clients"
            @close="isMatterModalOpen = false"
        />
    </AuthenticatedLayout>
</template>