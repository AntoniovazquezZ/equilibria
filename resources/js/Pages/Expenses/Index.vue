<script setup>
import { ref, computed } from 'vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Button from 'primevue/button';
import Dialog from 'primevue/dialog';
import InputText from 'primevue/inputtext';
import InputNumber from 'primevue/inputnumber';
import Calendar from 'primevue/calendar';
import Dropdown from 'primevue/dropdown';
import Textarea from 'primevue/textarea';
import Tag from 'primevue/tag';
import Toast from 'primevue/toast';
import { useToast } from 'primevue/usetoast';
import ConfirmDialog from 'primevue/confirmdialog';
import { useConfirm } from 'primevue/useconfirm';
import Card from 'primevue/card';

const props = defineProps({
    expenses: {
        type: Array,
        default: () => [],
    },
    accounts: {
        type: Array,
        default: () => [],
    },
    totals: {
        type: Object,
        default: () => ({
            total_amount: 0,
            month_total: 0,
        }),
    },
    cardTotals: {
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
});

const toast = useToast();
const confirm = useConfirm();

const visible = ref(false);
const editMode = ref(false);
const selectedExpense = ref(null);
const selectedCardFilter = ref(null); // Filtro de tarjeta seleccionada

// Date filter options
const filterOptions = ref([
    { label: 'Este Mes', value: 'current_month' },
    { label: 'Último Mes', value: 'last_month' },
    { label: 'Este Año', value: 'current_year' },
    { label: 'Último Año', value: 'last_year' },
    { label: 'Rango Personalizado', value: 'custom' },
    { label: 'Todos', value: 'all' },
]);

const selectedFilter = ref(props.currentFilter);
const startDate = ref(props.dateRange.start ? new Date(props.dateRange.start) : null);
const endDate = ref(props.dateRange.end ? new Date(props.dateRange.end) : null);
const showCustomRange = computed(() => selectedFilter.value === 'custom');

// Apply date filter
const applyFilter = () => {
    const params = { filter: selectedFilter.value };

    if (selectedFilter.value === 'custom' && startDate.value && endDate.value) {
        params.start_date = startDate.value.toISOString().split('T')[0];
        params.end_date = endDate.value.toISOString().split('T')[0];
    }

    router.get('/expenses', params, {
        preserveState: false,
        preserveScroll: false,
    });
};

// Reset filter
const resetFilter = () => {
    selectedFilter.value = 'current_month';
    startDate.value = null;
    endDate.value = null;
    selectedCardFilter.value = null;
    router.get('/expenses', {}, {
        preserveState: false,
        preserveScroll: false,
    });
};

const categories = [
    { label: 'Alimentos', value: 'food' },
    { label: 'Transporte', value: 'transport' },
    { label: 'Servicios', value: 'utilities' },
    { label: 'Suministros', value: 'supplies' },
    { label: 'Mantenimiento', value: 'maintenance' },
    { label: 'Marketing', value: 'marketing' },
    { label: 'Salarios', value: 'salaries' },
    { label: 'Otros', value: 'other' },
];

const paymentMethods = [
    { label: 'Efectivo', value: 'cash' },
    { label: 'Tarjeta de Débito', value: 'debit_card' },
    { label: 'Tarjeta de Crédito', value: 'credit_card' },
    { label: 'Transferencia', value: 'transfer' },
    { label: 'Cheque', value: 'check' },
];

const statuses = [
    // { label: 'Pendiente', value: 'pending' },
    { label: 'Aprobado', value: 'approved' },
    // { label: 'Rechazado', value: 'rejected' },
];

const installmentOptions = [
    { label: '3 meses', value: 3 },
    { label: '6 meses', value: 6 },
    { label: '9 meses', value: 9 },
    { label: '12 meses', value: 12 },
    { label: '18 meses', value: 18 },
    { label: '24 meses', value: 24 },
];

const form = useForm({
    description: '',
    category: '',
    amount: 0,
    expense_date: new Date(),
    payment_method: '',
    notes: '',
    status: 'approved',
    account_id: null,
    is_installment: false,
    installments_total: null,
    installment_start_date: new Date(),
});

const openNew = () => {
    form.reset();
    editMode.value = false;
    selectedExpense.value = null;
    visible.value = true;
};

const editExpense = (expense) => {
    editMode.value = true;
    selectedExpense.value = expense;
    form.description = expense.description;
    form.category = expense.category;
    form.amount = parseFloat(expense.amount);
    form.expense_date = new Date(expense.expense_date);
    form.payment_method = expense.payment_method;
    form.notes = expense.notes;
    form.status = expense.status;
    form.account_id = expense.account_id;
    form.is_installment = expense.is_installment || false;
    form.installments_total = expense.installments_total;
    form.installment_start_date = expense.installment_start_date ? new Date(expense.installment_start_date) : new Date();
    visible.value = true;
};

const accountOptions = computed(() => {
    return props.accounts.map(account => ({
        label: `${account.name} (${account.type === 'credit' ? 'Crédito' : 'Débito'})`,
        value: account.id,
    }));
});

const saveExpense = () => {
    if (editMode.value) {
        form.put(route('expenses.update', selectedExpense.value.id), {
            onSuccess: () => {
                visible.value = false;
                toast.add({ severity: 'success', summary: 'Éxito', detail: 'Gasto actualizado correctamente', life: 3000 });
            },
            onError: () => {
                toast.add({ severity: 'error', summary: 'Error', detail: 'Error al actualizar el gasto', life: 3000 });
            },
        });
    } else {
        form.post(route('expenses.store'), {
            onSuccess: () => {
                visible.value = false;
                toast.add({ severity: 'success', summary: 'Éxito', detail: 'Gasto creado correctamente', life: 3000 });
            },
            onError: () => {
                toast.add({ severity: 'error', summary: 'Error', detail: 'Error al crear el gasto', life: 3000 });
            },
        });
    }
};

const deleteExpense = (expense) => {
    confirm.require({
        message: '¿Estás seguro de eliminar este gasto?',
        header: 'Confirmar eliminación',
        icon: 'pi pi-exclamation-triangle',
        rejectLabel: 'Cancelar',
        acceptLabel: 'Eliminar',
        accept: () => {
            form.delete(route('expenses.destroy', expense.id), {
                onSuccess: () => {
                    toast.add({ severity: 'success', summary: 'Éxito', detail: 'Gasto eliminado correctamente', life: 3000 });
                },
                onError: () => {
                    toast.add({ severity: 'error', summary: 'Error', detail: 'Error al eliminar el gasto', life: 3000 });
                },
            });
        },
    });
};

const getSeverity = (status) => {
    switch (status) {
        case 'approved':
            return 'success';
        case 'rejected':
            return 'danger';
        case 'pending':
            return 'warning';
        default:
            return 'info';
    }
};

const getStatusLabel = (status) => {
    const statusObj = statuses.find(s => s.value === status);
    return statusObj ? statusObj.label : status;
};

const getCategoryLabel = (category) => {
    const categoryObj = categories.find(c => c.value === category);
    return categoryObj ? categoryObj.label : category;
};

// Filtrar gastos por tarjeta seleccionada
const filteredExpenses = computed(() => {
    if (!selectedCardFilter.value) {
        return props.expenses;
    }

    // Filtrar por tarjeta y mes actual
    const now = new Date();
    const currentMonth = now.getMonth();
    const currentYear = now.getFullYear();

    return props.expenses.filter(expense => {
        // Debe ser de la tarjeta seleccionada
        if (expense.account_id !== selectedCardFilter.value) {
            return false;
        }

        // Si es gasto normal, verificar que esté en el mes actual
        if (!expense.is_installment) {
            const expenseDate = new Date(expense.expense_date);
            return expenseDate.getMonth() === currentMonth && expenseDate.getFullYear() === currentYear;
        }

        // Si es MSI, verificar que tenga una mensualidad en el mes actual
        if (expense.installment_start_date) {
            const startDate = new Date(expense.installment_start_date);
            for (let i = 0; i < expense.installments_total; i++) {
                const installmentDate = new Date(startDate);
                installmentDate.setMonth(startDate.getMonth() + i);

                if (installmentDate.getMonth() === currentMonth && installmentDate.getFullYear() === currentYear) {
                    return true;
                }
            }
        }

        return false;
    });
});

// Función para seleccionar/deseleccionar tarjeta
const toggleCardFilter = (cardId) => {
    if (selectedCardFilter.value === cardId) {
        selectedCardFilter.value = null; // Deseleccionar
    } else {
        selectedCardFilter.value = cardId; // Seleccionar
    }
};
</script>

<template>
    <AppLayout title="Gastos">
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                Gestión de Gastos
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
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

                <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <!-- Header with Stats and Button -->
                        <div class="mb-6 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                            <div class="flex-1">
                                <h3 class="text-2xl font-bold text-[#753F37]">Lista de Gastos</h3>
                                <div class="mt-2 flex gap-6">
                                    <!-- <div>
                                        <p class="text-xs text-gray-500">Total General</p>
                                        <p class="text-lg font-bold text-[#753F37]">
                                            ${{ totals.total_amount.toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}
                                        </p>
                                    </div> -->
                                    <div class="border-l pl-6">
                                        <p class="text-xs text-gray-500">Total del Mes</p>
                                        <p class="text-lg font-bold text-blue-600">
                                            ${{ totals.month_total.toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}
                                        </p>
                                        <p class="text-xs text-gray-400 mt-1">
                                            Solo mensualidades de este mes
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <Button
                                label="Nuevo Gasto"
                                icon="pi pi-plus"
                                class="p-button-rounded"
                                @click="openNew"
                                severity="success"
                            />
                        </div>

                        <!-- Card Totals -->
                        <div class="mb-6 bg-gray-50 rounded-lg p-4">
                            <div class="flex justify-between items-center mb-3">
                                <h4 class="text-sm font-semibold text-gray-700">Totales por Tarjeta</h4>
                                <button
                                    v-if="selectedCardFilter"
                                    @click="selectedCardFilter = null"
                                    class="text-xs text-blue-600 hover:text-blue-800 flex items-center gap-1"
                                >
                                    <i class="pi pi-times"></i>
                                    Mostrar todos
                                </button>
                            </div>
                            <div v-if="cardTotals && cardTotals.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                                <div
                                    v-for="card in cardTotals"
                                    :key="card.account_id"
                                    @click="toggleCardFilter(card.account_id)"
                                    class="bg-white rounded-lg p-3 border-2 transition-all cursor-pointer hover:shadow-md"
                                    :class="{
                                        'border-blue-500 bg-blue-50': selectedCardFilter === card.account_id,
                                        'border-gray-200': selectedCardFilter !== card.account_id
                                    }"
                                >
                                    <div class="flex items-center gap-2 mb-2">
                                        <i class="pi pi-credit-card text-gray-400"></i>
                                        <div class="flex-1">
                                            <p class="text-sm font-semibold text-gray-800">
                                                {{ card.account_name }}
                                                <span v-if="card.card_last_four" class="text-xs text-gray-400">
                                                    •••• {{ card.card_last_four }}
                                                </span>
                                            </p>
                                            <p class="text-xs text-gray-500">
                                                {{ card.account_type === 'credit' ? 'Crédito' : 'Débito' }}
                                            </p>
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-2 gap-2 mt-2">
                                        <!-- <div>
                                            <p class="text-xs text-gray-500">Total</p>
                                            <p class="text-sm font-bold text-gray-700">
                                                ${{ card.total_amount.toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}
                                            </p>
                                        </div> -->
                                        <div>
                                            <p class="text-xs text-gray-500">Este mes</p>
                                            <p class="text-sm font-bold text-blue-600">
                                                ${{ card.month_total.toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div v-else class="text-center py-4 text-gray-500 text-sm">
                                <i class="pi pi-info-circle mr-2"></i>
                                No hay gastos asociados a tarjetas. Asigna una tarjeta al crear o editar un gasto.
                            </div>
                        </div>

                        <!-- DataTable -->
                        <div v-if="selectedCardFilter" class="mb-4 bg-blue-50 border border-blue-200 rounded-lg p-3 flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <i class="pi pi-filter text-blue-600"></i>
                                <span class="text-sm text-blue-800">
                                    Mostrando gastos del mes de: <strong>{{ cardTotals.find(c => c.account_id === selectedCardFilter)?.account_name }}</strong>
                                </span>
                            </div>
                            <button
                                @click="selectedCardFilter = null"
                                class="text-xs text-blue-600 hover:text-blue-800 px-2 py-1 rounded hover:bg-blue-100"
                            >
                                Limpiar filtro
                            </button>
                        </div>

                        <DataTable
                            :value="filteredExpenses"
                            paginator
                            :rows="10"
                            :rowsPerPageOptions="[5, 10, 20, 50]"
                            stripedRows
                            showGridlines
                            :globalFilterFields="['description', 'category', 'user.name']"
                            filterDisplay="row"
                            responsiveLayout="scroll"
                        >
                            <Column field="id" header="ID" sortable style="min-width: 5rem"></Column>

                            <Column field="description" header="Descripción" sortable style="min-width: 12rem">
                                <template #body="{ data }">
                                    <span class="font-semibold">{{ data.description }}</span>
                                </template>
                            </Column>

                            <Column field="category" header="Categoría" sortable style="min-width: 10rem">
                                <template #body="{ data }">
                                    <Tag :value="getCategoryLabel(data.category)" severity="info" />
                                </template>
                            </Column>

                            <Column field="amount" header="Monto" sortable style="min-width: 10rem">
                                <template #body="{ data }">
                                    <div>
                                        <span class="font-bold text-[#753F37]">${{ parseFloat(data.amount).toFixed(2) }}</span>
                                        <div v-if="data.is_installment" class="text-xs text-blue-600 mt-1">
                                            <i class="pi pi-credit-card text-xs"></i>
                                            {{ data.installments_paid }}/{{ data.installments_total }} meses
                                            <div class="text-xs text-gray-500">
                                                ${{ parseFloat(data.installment_amount).toFixed(2) }}/mes
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </Column>

                            <Column field="expense_date" header="Fecha" sortable style="min-width: 10rem"></Column>

                            <Column field="account.name" header="Tarjeta" style="min-width: 10rem">
                                <template #body="{ data }">
                                    <span v-if="data.account" class="text-sm">{{ data.account.name }}</span>
                                    <span v-else class="text-gray-400">-</span>
                                </template>
                            </Column>

                            <Column field="payment_method" header="Método de Pago" style="min-width: 10rem">
                                <template #body="{ data }">
                                    {{ data.payment_method || 'N/A' }}
                                </template>
                            </Column>

                            <Column field="status" header="Estado" sortable style="min-width: 8rem">
                                <template #body="{ data }">
                                    <Tag :value="getStatusLabel(data.status)" :severity="getSeverity(data.status)" />
                                </template>
                            </Column>

                            <Column field="user.name" header="Usuario" sortable style="min-width: 10rem"></Column>

                            <Column header="Acciones" :exportable="false" style="min-width: 12rem">
                                <template #body="{ data }">
                                    <div class="flex gap-2">
                                        <Button
                                            icon="pi pi-pencil"
                                            outlined
                                            rounded
                                            severity="info"
                                            @click="editExpense(data)"
                                        />
                                        <Button
                                            icon="pi pi-trash"
                                            outlined
                                            rounded
                                            severity="danger"
                                            @click="deleteExpense(data)"
                                        />
                                    </div>
                                </template>
                            </Column>
                        </DataTable>
                    </div>
                </div>
            </div>
        </div>

        <!-- Create/Edit Dialog -->
        <Dialog
            v-model:visible="visible"
            :header="editMode ? 'Editar Gasto' : 'Nuevo Gasto'"
            :modal="true"
            :style="{ width: '50vw' }"
            :breakpoints="{ '960px': '75vw', '640px': '90vw' }"
        >
            <div class="flex flex-col gap-4">
                <div class="flex flex-col gap-2">
                    <label for="description" class="font-semibold">Descripción</label>
                    <InputText
                        id="description"
                        v-model="form.description"
                        placeholder="Ej: Compra de café"
                        :class="{ 'p-invalid': form.errors.description }"
                    />
                    <small v-if="form.errors.description" class="text-red-600">{{ form.errors.description }}</small>
                </div>

                <div class="flex flex-col gap-2">
                    <label for="category" class="font-semibold">Categoría</label>
                    <Dropdown
                        id="category"
                        v-model="form.category"
                        :options="categories"
                        optionLabel="label"
                        optionValue="value"
                        placeholder="Selecciona una categoría"
                        :class="{ 'p-invalid': form.errors.category }"
                    />
                    <small v-if="form.errors.category" class="text-red-600">{{ form.errors.category }}</small>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div class="flex flex-col gap-2">
                        <label for="amount" class="font-semibold">Monto</label>
                        <InputNumber
                            id="amount"
                            v-model="form.amount"
                            mode="currency"
                            currency="MXN"
                            locale="es-MX"
                            :class="{ 'p-invalid': form.errors.amount }"
                        />
                        <small v-if="form.errors.amount" class="text-red-600">{{ form.errors.amount }}</small>
                    </div>

                    <div class="flex flex-col gap-2">
                        <label for="expense_date" class="font-semibold">Fecha</label>
                        <Calendar
                            id="expense_date"
                            v-model="form.expense_date"
                            dateFormat="yy-mm-dd"
                            :showIcon="true"
                            :class="{ 'p-invalid': form.errors.expense_date }"
                        />
                        <small v-if="form.errors.expense_date" class="text-red-600">{{ form.errors.expense_date }}</small>
                    </div>
                </div>

                <div class="flex flex-col gap-2">
                    <label for="payment_method" class="font-semibold">Método de Pago</label>
                    <Dropdown
                        id="payment_method"
                        v-model="form.payment_method"
                        :options="paymentMethods"
                        optionLabel="label"
                        optionValue="value"
                        placeholder="Selecciona un método de pago"
                    />
                </div>

                <div class="flex flex-col gap-2">
                    <label for="status" class="font-semibold">Estado</label>
                    <Dropdown
                        id="status"
                        v-model="form.status"
                        :options="statuses"
                        optionLabel="label"
                        optionValue="value"
                        placeholder="Selecciona un estado"
                        :class="{ 'p-invalid': form.errors.status }"
                    />
                    <small v-if="form.errors.status" class="text-red-600">{{ form.errors.status }}</small>
                </div>

                <div class="flex flex-col gap-2">
                    <label for="account_id" class="font-semibold">Tarjeta/Cuenta</label>
                    <Dropdown
                        id="account_id"
                        v-model="form.account_id"
                        :options="accountOptions"
                        optionLabel="label"
                        optionValue="value"
                        placeholder="Selecciona una tarjeta"
                        showClear
                    />
                </div>

                <div class="border-t pt-4">
                    <div class="flex items-center gap-2 mb-4">
                        <input
                            type="checkbox"
                            id="is_installment"
                            v-model="form.is_installment"
                            class="rounded"
                        />
                        <label for="is_installment" class="font-semibold cursor-pointer">¿Compra a Meses Sin Intereses (MSI)?</label>
                    </div>

                    <div v-if="form.is_installment" class="grid grid-cols-2 gap-4">
                        <div class="flex flex-col gap-2">
                            <label for="installments_total" class="font-semibold">Número de Meses</label>
                            <Dropdown
                                id="installments_total"
                                v-model="form.installments_total"
                                :options="installmentOptions"
                                optionLabel="label"
                                optionValue="value"
                                placeholder="Selecciona los meses"
                            />
                        </div>

                        <div class="flex flex-col gap-2">
                            <label for="installment_start_date" class="font-semibold">Fecha de Inicio</label>
                            <Calendar
                                id="installment_start_date"
                                v-model="form.installment_start_date"
                                dateFormat="yy-mm-dd"
                                :showIcon="true"
                            />
                        </div>

                        <div v-if="form.installments_total && form.amount" class="col-span-2 bg-blue-50 p-3 rounded">
                            <p class="text-sm text-blue-800">
                                <strong>Pago mensual:</strong> ${{ (form.amount / form.installments_total).toFixed(2) }} MXN
                            </p>
                            <p class="text-xs text-blue-600 mt-1">
                                Se cobrará solo la primera mensualidad a la tarjeta seleccionada
                            </p>
                        </div>
                    </div>
                </div>

                <div class="flex flex-col gap-2">
                    <label for="notes" class="font-semibold">Notas</label>
                    <Textarea
                        id="notes"
                        v-model="form.notes"
                        rows="3"
                        placeholder="Notas adicionales..."
                    />
                </div>
            </div>

            <template #footer>
                <Button label="Cancelar" icon="pi pi-times" @click="visible = false" severity="secondary" />
                <Button
                    :label="editMode ? 'Actualizar' : 'Guardar'"
                    icon="pi pi-check"
                    @click="saveExpense"
                    :loading="form.processing"
                />
            </template>
        </Dialog>

        <!-- Toast for notifications -->
        <Toast />

        <!-- Confirm Dialog -->
        <ConfirmDialog />
    </AppLayout>
</template>
