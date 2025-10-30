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
import Textarea from 'primevue/textarea';
import Calendar from 'primevue/calendar';
import ProgressBar from 'primevue/progressbar';
import Tag from 'primevue/tag';
import Toast from 'primevue/toast';
import { useToast } from 'primevue/usetoast';

const props = defineProps({
    goals: Array,
    accounts: Array,
});

const toast = useToast();
const showDialog = ref(false);
const isEditing = ref(false);
const form = ref({
    id: null,
    name: '',
    description: '',
    account_id: null,
    target_amount: 0,
    current_amount: 0,
    target_date: null,
});

const accountOptions = computed(() => {
    return [
        { label: 'Sin cuenta', value: null },
        ...props.accounts.map(account => ({
            label: account.name,
            value: account.id,
        }))
    ];
});

const openCreate = () => {
    isEditing.value = false;
    form.value = {
        id: null,
        name: '',
        description: '',
        account_id: null,
        target_amount: 0,
        current_amount: 0,
        target_date: null,
    };
    showDialog.value = true;
};

const openEdit = (goal) => {
    isEditing.value = true;
    form.value = {
        ...goal,
        target_date: goal.target_date ? new Date(goal.target_date) : null,
    };
    showDialog.value = true;
};

const save = () => {
    const formData = {
        ...form.value,
        target_date: form.value.target_date instanceof Date
            ? form.value.target_date.toISOString().split('T')[0]
            : form.value.target_date,
    };

    if (isEditing.value) {
        router.put(`/goals/${form.value.id}`, formData, {
            onSuccess: () => {
                showDialog.value = false;
                toast.add({ severity: 'success', summary: 'Éxito', detail: 'Meta actualizada', life: 3000 });
            },
            onError: (errors) => {
                toast.add({ severity: 'error', summary: 'Error', detail: 'Error al actualizar meta', life: 3000 });
            }
        });
    } else {
        router.post('/goals', formData, {
            onSuccess: () => {
                showDialog.value = false;
                toast.add({ severity: 'success', summary: 'Éxito', detail: 'Meta creada', life: 3000 });
            },
            onError: (errors) => {
                toast.add({ severity: 'error', summary: 'Error', detail: 'Error al crear meta', life: 3000 });
            }
        });
    }
};

const deleteGoal = (id) => {
    if (confirm('¿Estás seguro de eliminar esta meta?')) {
        router.delete(`/goals/${id}`, {
            onSuccess: () => {
                toast.add({ severity: 'success', summary: 'Éxito', detail: 'Meta eliminada', life: 3000 });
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

const formatDate = (date) => {
    if (!date) return '-';
    return new Date(date).toLocaleDateString('es-MX', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
};

const getProgressPercentage = (goal) => {
    if (goal.target_amount === 0) return 0;
    return Math.min((goal.current_amount / goal.target_amount) * 100, 100);
};

const getProgressSeverity = (percentage) => {
    if (percentage >= 100) return 'success';
    if (percentage >= 75) return 'info';
    if (percentage >= 50) return 'warn';
    return 'danger';
};

const getStatusTag = (goal) => {
    if (goal.is_completed) {
        return { label: 'Completada', severity: 'success' };
    }

    const now = new Date();
    const targetDate = goal.target_date ? new Date(goal.target_date) : null;

    if (targetDate && targetDate < now) {
        return { label: 'Vencida', severity: 'danger' };
    }

    const progress = getProgressPercentage(goal);
    if (progress >= 75) {
        return { label: 'En progreso', severity: 'info' };
    }

    return { label: 'Activa', severity: 'warn' };
};
</script>

<template>
    <AppLayout title="Metas">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Metas Financieras
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold">Mis Metas</h3>
                        <Button label="Nueva Meta" icon="pi pi-plus" @click="openCreate" />
                    </div>

                    <DataTable :value="goals" :paginator="true" :rows="10" class="p-datatable-sm">
                        <Column field="name" header="Nombre" :sortable="true">
                            <template #body="{ data }">
                                <div>
                                    <div class="font-semibold">{{ data.name }}</div>
                                    <div v-if="data.description" class="text-xs text-gray-500">
                                        {{ data.description }}
                                    </div>
                                </div>
                            </template>
                        </Column>
                        <Column field="target_amount" header="Meta" :sortable="true">
                            <template #body="{ data }">
                                <span class="font-bold">{{ formatCurrency(data.target_amount) }}</span>
                            </template>
                        </Column>
                        <Column field="current_amount" header="Actual" :sortable="true">
                            <template #body="{ data }">
                                <span>{{ formatCurrency(data.current_amount) }}</span>
                            </template>
                        </Column>
                        <Column header="Progreso" style="min-width: 200px">
                            <template #body="{ data }">
                                <div class="space-y-1">
                                    <div class="flex justify-between text-xs">
                                        <span>{{ getProgressPercentage(data).toFixed(0) }}%</span>
                                        <span>Faltan {{ formatCurrency(data.target_amount - data.current_amount) }}</span>
                                    </div>
                                    <ProgressBar
                                        :value="getProgressPercentage(data)"
                                        :showValue="false"
                                        :severity="getProgressSeverity(getProgressPercentage(data))"
                                    />
                                </div>
                            </template>
                        </Column>
                        <Column field="target_date" header="Fecha Meta" :sortable="true">
                            <template #body="{ data }">
                                {{ formatDate(data.target_date) }}
                            </template>
                        </Column>
                        <Column header="Estado">
                            <template #body="{ data }">
                                <Tag :value="getStatusTag(data).label" :severity="getStatusTag(data).severity" />
                            </template>
                        </Column>
                        <Column header="Acciones" style="width: 150px">
                            <template #body="{ data }">
                                <Button icon="pi pi-pencil" class="p-button-sm p-button-text" @click="openEdit(data)" />
                                <Button icon="pi pi-trash" class="p-button-sm p-button-text p-button-danger" @click="deleteGoal(data.id)" />
                            </template>
                        </Column>
                    </DataTable>
                </div>
            </div>
        </div>

        <!-- Dialog -->
        <Dialog v-model:visible="showDialog" :header="isEditing ? 'Editar Meta' : 'Nueva Meta'" :modal="true" :style="{ width: '500px' }">
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium mb-1">Nombre</label>
                    <InputText v-model="form.name" class="w-full" placeholder="Ej: Fondo de emergencia" />
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Descripción</label>
                    <Textarea v-model="form.description" class="w-full" rows="2" placeholder="Describe tu meta..." />
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Cuenta (opcional)</label>
                    <Dropdown v-model="form.account_id" :options="accountOptions" optionLabel="label" optionValue="value" class="w-full" placeholder="Selecciona una cuenta" />
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Monto Objetivo</label>
                    <InputNumber v-model="form.target_amount" mode="currency" currency="MXN" locale="es-MX" class="w-full" />
                </div>
                <div v-if="isEditing">
                    <label class="block text-sm font-medium mb-1">Monto Actual</label>
                    <InputNumber v-model="form.current_amount" mode="currency" currency="MXN" locale="es-MX" class="w-full" />
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Fecha Meta (opcional)</label>
                    <Calendar v-model="form.target_date" dateFormat="dd/mm/yy" class="w-full" />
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
