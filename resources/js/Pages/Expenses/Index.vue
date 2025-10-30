<script setup>
import { ref, computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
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

const props = defineProps({
    expenses: {
        type: Array,
        default: () => [],
    },
});

const toast = useToast();
const confirm = useConfirm();

const visible = ref(false);
const editMode = ref(false);
const selectedExpense = ref(null);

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
    { label: 'Pendiente', value: 'pending' },
    { label: 'Aprobado', value: 'approved' },
    { label: 'Rechazado', value: 'rejected' },
];

const form = useForm({
    description: '',
    category: '',
    amount: 0,
    expense_date: new Date(),
    payment_method: '',
    notes: '',
    status: 'pending',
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
    visible.value = true;
};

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

const totalExpenses = computed(() => {
    return props.expenses.reduce((sum, expense) => sum + parseFloat(expense.amount), 0);
});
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
                <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <!-- Header with Stats and Button -->
                        <div class="mb-6 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                            <div>
                                <h3 class="text-2xl font-bold text-[#753F37]">Lista de Gastos</h3>
                                <p class="mt-1 text-sm text-gray-600">
                                    Total: <span class="font-bold text-[#753F37]">${{ totalExpenses.toFixed(2) }}</span>
                                </p>
                            </div>
                            <Button
                                label="Nuevo Gasto"
                                icon="pi pi-plus"
                                class="p-button-rounded"
                                @click="openNew"
                                severity="success"
                            />
                        </div>

                        <!-- DataTable -->
                        <DataTable
                            :value="expenses"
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

                            <Column field="amount" header="Monto" sortable style="min-width: 8rem">
                                <template #body="{ data }">
                                    <span class="font-bold text-[#753F37]">${{ parseFloat(data.amount).toFixed(2) }}</span>
                                </template>
                            </Column>

                            <Column field="expense_date" header="Fecha" sortable style="min-width: 10rem"></Column>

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
