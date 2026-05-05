<script setup>
import { ref, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Button from 'primevue/button';
import Card from 'primevue/card';
import Dropdown from 'primevue/dropdown';
import Calendar from 'primevue/calendar';
import Tag from 'primevue/tag';

const props = defineProps({
    transactions: {
        type: Array,
        default: () => [],
    },
    totals: {
        type: Object,
        default: () => ({
            income: 0,
            expenses: 0,
            balance: 0,
        }),
    },
    accounts: {
        type: Array,
        default: () => [],
    },
    currentFilter: {
        type: String,
        default: 'current_month',
    },
    dateRange: {
        type: Object,
        default: () => ({ start: null, end: null }),
    },
    currentAccountId: {
        type: Number,
        default: null,
    },
});

// Filter options
const filterOptions = ref([
    { label: 'Este Mes', value: 'current_month' },
    { label: 'Último Mes', value: 'last_month' },
    { label: 'Este Año', value: 'current_year' },
    { label: 'Último Año', value: 'last_year' },
    { label: 'Rango Personalizado', value: 'custom' },
    { label: 'Todas', value: 'all' },
]);

const selectedFilter = ref(props.currentFilter);
const startDate = ref(props.dateRange.start ? new Date(props.dateRange.start) : null);
const endDate = ref(props.dateRange.end ? new Date(props.dateRange.end) : null);
const selectedAccountFilter = ref(props.currentAccountId || null);

const showCustomRange = computed(() => selectedFilter.value === 'custom');

// Apply date filter
const applyFilter = () => {
    const params = { filter: selectedFilter.value };

    if (selectedFilter.value === 'custom' && startDate.value && endDate.value) {
        params.start_date = startDate.value.toISOString().split('T')[0];
        params.end_date = endDate.value.toISOString().split('T')[0];
    }

    if (selectedAccountFilter.value) {
        params.account_id = selectedAccountFilter.value;
    }

    router.get('/transactions', params, {
        preserveState: false,
        preserveScroll: false,
    });
};

// Reset filter
const resetFilter = () => {
    selectedFilter.value = 'current_month';
    startDate.value = null;
    endDate.value = null;
    selectedAccountFilter.value = null;
    router.get('/transactions', {}, {
        preserveState: false,
        preserveScroll: false,
    });
};

// No need for frontend filtering anymore - backend handles it
const filteredTransactions = computed(() => {
    return props.transactions;
});

// Account options for filter dropdown
const accountFilterOptions = computed(() => {
    return [
        { label: 'Todas las cuentas', value: null },
        ...props.accounts.map(account => ({
            label: account.name,
            value: account.id,
        }))
    ];
});

// Format currency
const formatCurrency = (value) => {
    return new Intl.NumberFormat('es-MX', {
        style: 'currency',
        currency: 'MXN'
    }).format(value);
};

// Format date
const formatDate = (dateString) => {
    const date = new Date(dateString);
    return new Intl.DateTimeFormat('es-MX', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
    }).format(date);
};

// Format datetime
const formatDateTime = (dateString) => {
    const date = new Date(dateString);
    return new Intl.DateTimeFormat('es-MX', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
    }).format(date);
};

// Navigate to edit transaction
const editTransaction = (transaction) => {
    if (transaction.type === 'income') {
        router.visit(`/income/${transaction.original_id}/edit`);
    } else {
        router.visit(`/expenses/${transaction.original_id}/edit`);
    }
};

// Get severity for transaction type tag
const getTypeSeverity = (type) => {
    return type === 'income' ? 'success' : 'danger';
};

const getTypeLabel = (type) => {
    return type === 'income' ? 'Ingreso' : 'Gasto';
};
</script>

<template>
    <AppLayout title="Transacciones">
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                Todas las Transacciones
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <!-- Filters Card -->
                <Card class="mb-6">
                    <template #content>
                        <div class="flex flex-wrap items-end gap-4">
                            <div class="flex-1 min-w-[200px]">
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Período
                                </label>
                                <Dropdown
                                    v-model="selectedFilter"
                                    :options="filterOptions"
                                    optionLabel="label"
                                    optionValue="value"
                                    placeholder="Selecciona un período"
                                    class="w-full"
                                />
                            </div>

                            <div v-if="showCustomRange" class="flex-1 min-w-[200px]">
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Fecha Inicio
                                </label>
                                <Calendar
                                    v-model="startDate"
                                    dateFormat="dd/mm/yy"
                                    placeholder="Fecha inicio"
                                    :showIcon="true"
                                    class="w-full"
                                />
                            </div>

                            <div v-if="showCustomRange" class="flex-1 min-w-[200px]">
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Fecha Fin
                                </label>
                                <Calendar
                                    v-model="endDate"
                                    dateFormat="dd/mm/yy"
                                    placeholder="Fecha fin"
                                    :showIcon="true"
                                    class="w-full"
                                />
                            </div>

                            <div class="flex-1 min-w-[200px]">
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Filtrar por Cuenta
                                </label>
                                <Dropdown
                                    v-model="selectedAccountFilter"
                                    :options="accountFilterOptions"
                                    optionLabel="label"
                                    optionValue="value"
                                    placeholder="Todas las cuentas"
                                    class="w-full"
                                    showClear
                                />
                            </div>

                            <div class="flex gap-2">
                                <Button
                                    label="Aplicar"
                                    icon="pi pi-check"
                                    @click="applyFilter"
                                    :disabled="showCustomRange && (!startDate || !endDate)"
                                />
                                <Button
                                    label="Limpiar"
                                    icon="pi pi-times"
                                    severity="secondary"
                                    @click="resetFilter"
                                    outlined
                                />
                            </div>
                        </div>
                    </template>
                </Card>

                <!-- Stats Cards -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                    <!-- Total Income -->
                    <Card>
                        <template #content>
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-sm text-gray-500 mb-1">Total Ingresos</p>
                                    <p class="text-2xl font-bold text-green-600">
                                        {{ formatCurrency(totals.income) }}
                                    </p>
                                </div>
                                <div class="bg-green-100 p-3 rounded-full">
                                    <i class="pi pi-arrow-up text-green-600 text-2xl"></i>
                                </div>
                            </div>
                        </template>
                    </Card>

                    <!-- Total Expenses -->
                    <Card>
                        <template #content>
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-sm text-gray-500 mb-1">Total Gastos</p>
                                    <p class="text-2xl font-bold text-red-600">
                                        {{ formatCurrency(totals.expenses) }}
                                    </p>
                                </div>
                                <div class="bg-red-100 p-3 rounded-full">
                                    <i class="pi pi-arrow-down text-red-600 text-2xl"></i>
                                </div>
                            </div>
                        </template>
                    </Card>

                    <!-- Balance -->
                    <Card>
                        <template #content>
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-sm text-gray-500 mb-1">Balance</p>
                                    <p class="text-2xl font-bold" :class="{
                                        'text-green-600': totals.balance >= 0,
                                        'text-red-600': totals.balance < 0,
                                    }">
                                        {{ formatCurrency(totals.balance) }}
                                    </p>
                                </div>
                                <div :class="{
                                    'bg-green-100': totals.balance >= 0,
                                    'bg-red-100': totals.balance < 0,
                                }" class="p-3 rounded-full">
                                    <i class="pi pi-wallet text-2xl" :class="{
                                        'text-green-600': totals.balance >= 0,
                                        'text-red-600': totals.balance < 0,
                                    }"></i>
                                </div>
                            </div>
                        </template>
                    </Card>
                </div>

                <!-- Transactions Table -->
                <Card>
                    <template #title>
                        <div class="flex items-center justify-between">
                            <span>Listado de Transacciones</span>
                            <span class="text-sm text-gray-500">
                                {{ filteredTransactions.length }} transacciones
                            </span>
                        </div>
                    </template>
                    <template #content>
                        <DataTable
                            v-if="filteredTransactions.length > 0"
                            :value="filteredTransactions"
                            paginator
                            :rows="20"
                            :rowsPerPageOptions="[10, 20, 50, 100]"
                            stripedRows
                            showGridlines
                            responsiveLayout="scroll"
                            :globalFilterFields="['description', 'category.name', 'account.name']"
                            filterDisplay="row"
                        >
                            <Column field="type" header="Tipo" style="min-width: 8rem" sortable>
                                <template #body="{ data }">
                                    <Tag :value="getTypeLabel(data.type)" :severity="getTypeSeverity(data.type)" />
                                </template>
                            </Column>

                            <Column field="datetime" header="Fecha y Hora" style="min-width: 12rem" sortable>
                                <template #body="{ data }">
                                    <div class="text-sm">
                                        <div class="font-semibold">{{ formatDate(data.date) }}</div>
                                        <div class="text-xs text-gray-500">{{ formatDateTime(data.datetime) }}</div>
                                    </div>
                                </template>
                            </Column>

                            <Column field="description" header="Descripción" style="min-width: 15rem" sortable>
                                <template #body="{ data }">
                                    <div>
                                        <span class="font-semibold">{{ data.description }}</span>
                                        <div v-if="data.is_installment" class="text-xs text-blue-600 mt-1">
                                            <i class="pi pi-credit-card text-xs"></i>
                                            MSI: {{ data.installments_info.paid }}/{{ data.installments_info.total }} meses
                                        </div>
                                    </div>
                                </template>
                            </Column>

                            <Column field="category.name" header="Categoría" style="min-width: 10rem" sortable>
                                <template #body="{ data }">
                                    <span v-if="data.category" class="text-sm">{{ data.category.name }}</span>
                                    <span v-else class="text-gray-400 text-sm">-</span>
                                </template>
                            </Column>

                            <Column field="account.name" header="Cuenta" style="min-width: 10rem" sortable>
                                <template #body="{ data }">
                                    <span v-if="data.account" class="text-sm">{{ data.account.name }}</span>
                                    <span v-else class="text-gray-400 text-sm">-</span>
                                </template>
                            </Column>

                            <Column field="amount" header="Monto" style="min-width: 10rem" sortable>
                                <template #body="{ data }">
                                    <div>
                                        <span :class="{
                                            'text-green-600 font-bold': data.type === 'income',
                                            'text-red-600 font-bold': data.type === 'expense',
                                        }">
                                            {{ data.type === 'income' ? '+' : '-' }}{{ formatCurrency(data.amount) }}
                                        </span>
                                        <div v-if="data.is_installment && data.total_amount" class="text-xs text-gray-500 mt-1">
                                            Total: {{ formatCurrency(data.total_amount) }}
                                        </div>
                                    </div>
                                </template>
                            </Column>

                            <Column header="Notas" style="min-width: 12rem">
                                <template #body="{ data }">
                                    <span v-if="data.notes" class="text-xs text-gray-600">{{ data.notes }}</span>
                                    <span v-else class="text-gray-400 text-xs">-</span>
                                </template>
                            </Column>
                        </DataTable>

                        <div v-else class="flex items-center justify-center h-64 text-gray-400">
                            <div class="text-center">
                                <i class="pi pi-inbox text-4xl mb-2"></i>
                                <p>No hay transacciones para mostrar</p>
                                <p class="text-sm mt-2">Ajusta los filtros para ver más resultados</p>
                            </div>
                        </div>
                    </template>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>
