<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { ref, computed } from 'vue';
import Card from 'primevue/card';
import Chart from 'primevue/chart';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Calendar from 'primevue/calendar';
import Button from 'primevue/button';
import Dropdown from 'primevue/dropdown';
import { router } from '@inertiajs/vue3';

const props = defineProps({
    stats: Object,
    recentTransactions: Array,
    topCategories: Array,
    accounts: Array,
    comparisonChart: Object,
});

// Date filter options
const filterOptions = ref([
    { label: 'Este Mes', value: 'current_month' },
    { label: 'Último Mes', value: 'last_month' },
    { label: 'Este Año', value: 'current_year' },
    { label: 'Último Año', value: 'last_year' },
    { label: 'Rango Personalizado', value: 'custom' },
]);

const selectedFilter = ref('current_month');
const startDate = ref(null);
const endDate = ref(null);
const showCustomRange = computed(() => selectedFilter.value === 'custom');

// Apply date filter
const applyFilter = () => {
    const params = { filter: selectedFilter.value };

    if (selectedFilter.value === 'custom' && startDate.value && endDate.value) {
        params.start_date = startDate.value.toISOString().split('T')[0];
        params.end_date = endDate.value.toISOString().split('T')[0];
    }

    router.get('/dashboard', params, {
        preserveState: true,
        preserveScroll: true,
    });
};

// Reset filter
const resetFilter = () => {
    selectedFilter.value = 'current_month';
    startDate.value = null;
    endDate.value = null;
    router.get('/dashboard', {}, {
        preserveState: true,
        preserveScroll: true,
    });
};

// Chart options
const chartOptions = ref({
    plugins: {
        legend: {
            display: true,
            position: 'bottom'
        }
    },
    responsive: true,
    maintainAspectRatio: false
});

// Expense by category chart data
const categoryChartData = computed(() => {
    if (!props.topCategories || props.topCategories.length === 0) {
        return {
            labels: [],
            datasets: [{
                data: [],
                backgroundColor: []
            }]
        };
    }

    return {
        labels: props.topCategories.map(c => c.name),
        datasets: [{
            data: props.topCategories.map(c => c.total),
            backgroundColor: props.topCategories.map(c => c.color || '#6366f1'),
        }]
    };
});

// Expenses vs Income bar chart data
const comparisonChartData = computed(() => {
    if (!props.comparisonChart) {
        return {
            labels: [],
            datasets: []
        };
    }

    return {
        labels: props.comparisonChart.labels,
        datasets: [
            {
                label: 'Gastos',
                data: props.comparisonChart.expenses,
                backgroundColor: '#ef4444',
                borderColor: '#dc2626',
                borderWidth: 1,
            },
            {
                label: 'Ingresos',
                data: props.comparisonChart.income,
                backgroundColor: '#10b981',
                borderColor: '#059669',
                borderWidth: 1,
            }
        ]
    };
});

// Bar chart options
const barChartOptions = ref({
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: {
            display: true,
            position: 'top'
        },
        tooltip: {
            callbacks: {
                label: function(context) {
                    let label = context.dataset.label || '';
                    if (label) {
                        label += ': ';
                    }
                    label += new Intl.NumberFormat('es-MX', {
                        style: 'currency',
                        currency: 'MXN'
                    }).format(context.parsed.y);
                    return label;
                }
            }
        }
    },
    scales: {
        y: {
            beginAtZero: true,
            ticks: {
                callback: function(value) {
                    return '$' + value.toLocaleString('es-MX');
                }
            }
        }
    }
});

// Format currency
const formatCurrency = (value) => {
    return new Intl.NumberFormat('es-MX', {
        style: 'currency',
        currency: 'MXN'
    }).format(value);
};

// Navigate to transaction
const goToTransaction = (id) => {
    router.visit(`/transactions/${id}`);
};
</script>

<template>
    <AppLayout title="Dashboard">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Dashboard
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <!-- Date Filter Section -->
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
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
                    <!-- Total Balance -->
                    <Card>
                        <template #content>
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-sm text-gray-500 mb-1">Balance Total</p>
                                    <p class="text-2xl font-bold text-gray-900">
                                        {{ formatCurrency(stats?.totalBalance || 0) }}
                                    </p>
                                </div>
                                <div class="bg-blue-100 p-3 rounded-full">
                                    <i class="pi pi-wallet text-blue-600 text-2xl"></i>
                                </div>
                            </div>
                        </template>
                    </Card>

                    <!-- This Month Expenses -->
                    <Card>
                        <template #content>
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-sm text-gray-500 mb-1">Gastos del Mes</p>
                                    <p class="text-2xl font-bold text-red-600">
                                        {{ formatCurrency(stats?.monthExpenses || 0) }}
                                    </p>
                                </div>
                                <div class="bg-red-100 p-3 rounded-full">
                                    <i class="pi pi-arrow-down text-red-600 text-2xl"></i>
                                </div>
                            </div>
                        </template>
                    </Card>

                    <!-- This Month Income -->
                    <Card>
                        <template #content>
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-sm text-gray-500 mb-1">Ingresos del Mes</p>
                                    <p class="text-2xl font-bold text-green-600">
                                        {{ formatCurrency(stats?.monthIncome || 0) }}
                                    </p>
                                </div>
                                <div class="bg-green-100 p-3 rounded-full">
                                    <i class="pi pi-arrow-up text-green-600 text-2xl"></i>
                                </div>
                            </div>
                        </template>
                    </Card>

                    <!-- Budget Progress -->
                    <Card>
                        <template #content>
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-sm text-gray-500 mb-1">Presupuesto</p>
                                    <p class="text-2xl font-bold text-gray-900">
                                        {{ stats?.budgetUsed || 0 }}%
                                    </p>
                                    <p class="text-xs text-gray-400">usado este mes</p>
                                </div>
                                <div class="bg-indigo-100 p-3 rounded-full">
                                    <i class="pi pi-chart-pie text-indigo-600 text-2xl"></i>
                                </div>
                            </div>
                        </template>
                    </Card>
                </div>

                <!-- Expenses vs Income Chart -->
                <Card class="mb-6">
                    <template #title>
                        <div class="flex items-center justify-between">
                            <span>Gastos vs Ingresos</span>
                            <i class="pi pi-chart-bar text-gray-400"></i>
                        </div>
                    </template>
                    <template #content>
                        <div class="h-80" v-if="comparisonChart && comparisonChart.labels.length > 0">
                            <Chart type="bar" :data="comparisonChartData" :options="barChartOptions" class="h-full" />
                        </div>
                        <div v-else class="flex items-center justify-center h-80 text-gray-400">
                            <div class="text-center">
                                <i class="pi pi-chart-bar text-4xl mb-2"></i>
                                <p>No hay datos para mostrar</p>
                            </div>
                        </div>
                    </template>
                </Card>

                <!-- Charts Row -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
                    <!-- Expenses by Category -->
                    <Card>
                        <template #title>
                            <div class="flex items-center justify-between">
                                <span>Gastos por Categoría</span>
                                <i class="pi pi-chart-pie text-gray-400"></i>
                            </div>
                        </template>
                        <template #content>
                            <div class="h-64" v-if="topCategories && topCategories.length > 0">
                                <Chart type="doughnut" :data="categoryChartData" :options="chartOptions" class="h-full" />
                            </div>
                            <div v-else class="flex items-center justify-center h-64 text-gray-400">
                                <div class="text-center">
                                    <i class="pi pi-chart-pie text-4xl mb-2"></i>
                                    <p>No hay datos para mostrar</p>
                                </div>
                            </div>
                        </template>
                    </Card>

                    <!-- Accounts Overview -->
                    <Card>
                        <template #title>
                            <div class="flex items-center justify-between">
                                <span>Cuentas</span>
                                <i class="pi pi-wallet text-gray-400"></i>
                            </div>
                        </template>
                        <template #content>
                            <div v-if="accounts && accounts.length > 0">
                                <div v-for="account in accounts" :key="account.id"
                                     class="flex items-center justify-between py-3 border-b border-gray-100 last:border-0">
                                    <div class="flex items-center space-x-3">
                                        <div :style="{ backgroundColor: account.color || '#6366f1' }"
                                             class="w-10 h-10 rounded-full flex items-center justify-center">
                                            <i :class="account.icon || 'pi-wallet'" class="pi text-white"></i>
                                        </div>
                                        <div>
                                            <p class="font-semibold text-gray-900">{{ account.name }}</p>
                                            <p class="text-xs text-gray-500">{{ account.type }}</p>
                                        </div>
                                    </div>
                                    <p class="font-bold text-gray-900">{{ formatCurrency(account.current_balance) }}</p>
                                </div>
                            </div>
                            <div v-else class="flex items-center justify-center h-64 text-gray-400">
                                <div class="text-center">
                                    <i class="pi pi-wallet text-4xl mb-2"></i>
                                    <p>No hay cuentas registradas</p>
                                </div>
                            </div>
                        </template>
                    </Card>
                </div>

                <!-- Recent Transactions -->
                <Card>
                    <template #title>
                        <div class="flex items-center justify-between">
                            <span>Transacciones Recientes</span>
                            <a href="/transactions" class="text-sm text-indigo-600 hover:text-indigo-800">
                                Ver todas →
                            </a>
                        </div>
                    </template>
                    <template #content>
                        <DataTable
                            v-if="recentTransactions && recentTransactions.length > 0"
                            :value="recentTransactions"
                            class="p-datatable-sm"
                            @row-click="(event) => goToTransaction(event.data.id)"
                            :rowHover="true"
                        >
                            <Column field="date" header="Fecha" style="width: 120px">
                                <template #body="{ data }">
                                    {{ new Date(data.date).toLocaleDateString('es-MX') }}
                                </template>
                            </Column>
                            <Column field="description" header="Descripción"></Column>
                            <Column field="category.name" header="Categoría">
                                <template #body="{ data }">
                                    <span v-if="data.category"
                                          :style="{ color: data.category.color }"
                                          class="font-medium">
                                        {{ data.category.name }}
                                    </span>
                                </template>
                            </Column>
                            <Column field="account.name" header="Cuenta"></Column>
                            <Column field="amount" header="Monto" style="width: 150px">
                                <template #body="{ data }">
                                    <span :class="data.type === 'income' ? 'text-green-600' : 'text-red-600'"
                                          class="font-bold">
                                        {{ data.type === 'income' ? '+' : '-' }}{{ formatCurrency(data.amount) }}
                                    </span>
                                </template>
                            </Column>
                        </DataTable>
                        <div v-else class="flex items-center justify-center h-32 text-gray-400">
                            <div class="text-center">
                                <i class="pi pi-inbox text-4xl mb-2"></i>
                                <p>No hay transacciones recientes</p>
                            </div>
                        </div>
                    </template>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>
