<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { ref, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Button from 'primevue/button';
import Dialog from 'primevue/dialog';
import InputText from 'primevue/inputtext';
import InputNumber from 'primevue/inputnumber';
import Dropdown from 'primevue/dropdown';
import Calendar from 'primevue/calendar';
import ProgressBar from 'primevue/progressbar';
import Toast from 'primevue/toast';
import { useToast } from 'primevue/usetoast';

const props = defineProps({
    budgets: Array,
    categories: Array,
});

const toast = useToast();
const showDialog = ref(false);
const isEditing = ref(false);
const form = ref({
    id: null,
    name: '',
    category_id: null,
    amount: 0,
    period: 'monthly',
    start_date: new Date(),
    end_date: null,
});

const periodOptions = [
    { label: 'Semanal', value: 'weekly' },
    { label: 'Mensual', value: 'monthly' },
    { label: 'Trimestral', value: 'quarterly' },
    { label: 'Anual', value: 'yearly' },
];

const categoryOptions = computed(() => {
    return [
        { label: 'Sin categoría', value: null },
        ...props.categories.map(category => ({
            label: category.name,
            value: category.id,
        }))
    ];
});

const openCreate = () => {
    isEditing.value = false;
    form.value = {
        id: null,
        name: '',
        category_id: null,
        amount: 0,
        period: 'monthly',
        start_date: new Date(),
        end_date: null,
    };
    showDialog.value = true;
};

const openEdit = (budget) => {
    isEditing.value = true;
    form.value = {
        ...budget,
        start_date: budget.start_date ? new Date(budget.start_date) : new Date(),
        end_date: budget.end_date ? new Date(budget.end_date) : null,
    };
    showDialog.value = true;
};

const save = () => {
    const formData = {
        ...form.value,
        start_date: form.value.start_date instanceof Date
            ? form.value.start_date.toISOString().split('T')[0]
            : form.value.start_date,
        end_date: form.value.end_date instanceof Date
            ? form.value.end_date.toISOString().split('T')[0]
            : form.value.end_date,
    };

    if (isEditing.value) {
        router.put(`/budgets/${form.value.id}`, formData, {
            onSuccess: () => {
                showDialog.value = false;
                toast.add({ severity: 'success', summary: 'Éxito', detail: 'Presupuesto actualizado', life: 3000 });
            },
            onError: (errors) => {
                toast.add({ severity: 'error', summary: 'Error', detail: 'Error al actualizar presupuesto', life: 3000 });
            }
        });
    } else {
        router.post('/budgets', formData, {
            onSuccess: () => {
                showDialog.value = false;
                toast.add({ severity: 'success', summary: 'Éxito', detail: 'Presupuesto creado', life: 3000 });
            },
            onError: (errors) => {
                toast.add({ severity: 'error', summary: 'Error', detail: 'Error al crear presupuesto', life: 3000 });
            }
        });
    }
};

const deleteBudget = (id) => {
    if (confirm('¿Estás seguro de eliminar este presupuesto?')) {
        router.delete(`/budgets/${id}`, {
            onSuccess: () => {
                toast.add({ severity: 'success', summary: 'Éxito', detail: 'Presupuesto eliminado', life: 3000 });
            }
        });
    }
};

const formatCurrency = (value) => {
    return new Intl.NumberFormat('es-MX', {
        style: 'currency',
        currency: 'MXN'
    }).format(value);
};

// Calculate spent amount (mock data for now - you should calculate from transactions)
const getSpentAmount = (budget) => {
    // This should be calculated from actual transactions
    // For now, return a mock value
    return budget.amount * 0.6; // 60% spent as example
};

const getProgressPercentage = (budget) => {
    const spent = getSpentAmount(budget);
    return Math.min((spent / budget.amount) * 100, 100);
};

const getProgressSeverity = (percentage) => {
    if (percentage >= 100) return 'danger';
    if (percentage >= 80) return 'warn';
    if (percentage >= 50) return 'info';
    return 'success';
};
</script>

<template>
    <AppLayout title="Presupuestos">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Presupuestos
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold">Mis Presupuestos</h3>
                        <Button label="Nuevo Presupuesto" icon="pi pi-plus" @click="openCreate" />
                    </div>

                    <DataTable :value="budgets" :paginator="true" :rows="10" class="p-datatable-sm">
                        <Column field="name" header="Nombre" :sortable="true"></Column>
                        <Column field="category.name" header="Categoría">
                            <template #body="{ data }">
                                <span>{{ data.category?.name || 'Sin categoría' }}</span>
                            </template>
                        </Column>
                        <Column field="amount" header="Monto" :sortable="true">
                            <template #body="{ data }">
                                <span class="font-bold">{{ formatCurrency(data.amount) }}</span>
                            </template>
                        </Column>
                        <Column field="period" header="Período">
                            <template #body="{ data }">
                                {{ periodOptions.find(p => p.value === data.period)?.label }}
                            </template>
                        </Column>
                        <Column header="Progreso" style="min-width: 200px">
                            <template #body="{ data }">
                                <div class="space-y-1">
                                    <div class="flex justify-between text-xs">
                                        <span>{{ formatCurrency(getSpentAmount(data)) }}</span>
                                        <span>{{ getProgressPercentage(data).toFixed(0) }}%</span>
                                    </div>
                                    <ProgressBar
                                        :value="getProgressPercentage(data)"
                                        :showValue="false"
                                        :severity="getProgressSeverity(getProgressPercentage(data))"
                                    />
                                </div>
                            </template>
                        </Column>
                        <Column header="Acciones" style="width: 150px">
                            <template #body="{ data }">
                                <Button icon="pi pi-pencil" class="p-button-sm p-button-text" @click="openEdit(data)" />
                                <Button icon="pi pi-trash" class="p-button-sm p-button-text p-button-danger" @click="deleteBudget(data.id)" />
                            </template>
                        </Column>
                    </DataTable>
                </div>
            </div>
        </div>

        <!-- Dialog -->
        <Dialog v-model:visible="showDialog" :header="isEditing ? 'Editar Presupuesto' : 'Nuevo Presupuesto'" :modal="true" :style="{ width: '500px' }">
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium mb-1">Nombre</label>
                    <InputText v-model="form.name" class="w-full" placeholder="Ej: Alimentación mensual" />
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Categoría</label>
                    <Dropdown v-model="form.category_id" :options="categoryOptions" optionLabel="label" optionValue="value" class="w-full" placeholder="Selecciona una categoría" />
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Monto</label>
                    <InputNumber v-model="form.amount" mode="currency" currency="MXN" locale="es-MX" class="w-full" />
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Período</label>
                    <Dropdown v-model="form.period" :options="periodOptions" optionLabel="label" optionValue="value" class="w-full" />
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Fecha de Inicio</label>
                    <Calendar v-model="form.start_date" dateFormat="dd/mm/yy" class="w-full" />
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Fecha de Fin (opcional)</label>
                    <Calendar v-model="form.end_date" dateFormat="dd/mm/yy" class="w-full" />
                </div>
            </div>
            <template #footer>
                <Button label="Cancelar" @click="showDialog = false" class="p-button-text" />
                <Button label="Guardar" @click="save" />
            </template>
        </Dialog>

        <Toast />
    </AppLayout>
</template>
