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
import Toast from 'primevue/toast';
import { useToast } from 'primevue/usetoast';
import Checkbox from 'primevue/checkbox';
import Tag from 'primevue/tag';

const props = defineProps({
    transactions: Array,
    accounts: Array,
    categories: Array,
    merchants: Array,
});

const toast = useToast();
const showDialog = ref(false);
const isEditing = ref(false);
const form = ref({
    id: null,
    account_id: null,
    category_id: null,
    merchant_id: null,
    amount: 0,
    currency: 'MXN',
    date: new Date(),
    description: '',
    notes: '',
    is_recurring: false,
    recurring_name: '',
    frequency: 'monthly',
    interval: 1,
    start_date: new Date(),
    end_date: null,
    auto_create: true,
});

const accountOptions = computed(() => {
    return props.accounts.map(account => ({
        label: account.name,
        value: account.id,
    }));
});

const categoryOptions = computed(() => {
    return [
        { label: 'Sin categoría', value: null },
        ...props.categories.map(category => ({
            label: category.name,
            value: category.id,
        }))
    ];
});

const merchantOptions = computed(() => {
    return [
        { label: 'Sin comercio', value: null },
        ...props.merchants.map(merchant => ({
            label: merchant.name,
            value: merchant.id,
        }))
    ];
});

const frequencyOptions = ref([
    { label: 'Diario', value: 'daily' },
    { label: 'Semanal', value: 'weekly' },
    { label: 'Mensual', value: 'monthly' },
    { label: 'Anual', value: 'yearly' },
]);

const openCreate = () => {
    isEditing.value = false;
    form.value = {
        id: null,
        account_id: null,
        category_id: null,
        merchant_id: null,
        amount: 0,
        currency: 'MXN',
        date: new Date(),
        description: '',
        notes: '',
        is_recurring: false,
        recurring_name: '',
        frequency: 'monthly',
        interval: 1,
        start_date: new Date(),
        end_date: null,
        auto_create: true,
    };
    showDialog.value = true;
};

const openEdit = (transaction) => {
    isEditing.value = true;
    form.value = {
        ...transaction,
        date: new Date(transaction.date),
    };
    showDialog.value = true;
};

const save = () => {
    const formData = {
        ...form.value,
        date: form.value.date instanceof Date
            ? form.value.date.toISOString().split('T')[0]
            : form.value.date,
        start_date: form.value.start_date instanceof Date
            ? form.value.start_date.toISOString().split('T')[0]
            : form.value.start_date,
        end_date: form.value.end_date && form.value.end_date instanceof Date
            ? form.value.end_date.toISOString().split('T')[0]
            : form.value.end_date,
    };

    console.log('Saving form data:', formData);

    if (isEditing.value) {
        router.put(`/income/${form.value.id}`, formData, {
            onSuccess: () => {
                console.log('Update success');
                showDialog.value = false;
                toast.add({ severity: 'success', summary: 'Éxito', detail: 'Ingreso actualizado', life: 3000 });
            },
            onError: (errors) => {
                console.error('Update error:', errors);
                toast.add({ severity: 'error', summary: 'Error', detail: 'Error al actualizar ingreso', life: 3000 });
            }
        });
    } else {
        router.post('/income', formData, {
            onSuccess: () => {
                console.log('Create success');
                showDialog.value = false;
                const message = form.value.is_recurring
                    ? 'Ingreso recurrente creado. Se generarán automáticamente.'
                    : 'Ingreso creado';
                toast.add({ severity: 'success', summary: 'Éxito', detail: message, life: 4000 });
            },
            onError: (errors) => {
                console.error('Create error:', errors);
                const errorMsg = Object.values(errors).flat().join(', ') || 'Error al crear ingreso';
                toast.add({ severity: 'error', summary: 'Error', detail: errorMsg, life: 5000 });
            }
        });
    }
};

const deleteTransaction = (data) => {
    const isRecurring = data.is_recurring_rule;
    const message = isRecurring
        ? '¿Estás seguro de eliminar esta regla recurrente? Esto NO eliminará las transacciones ya generadas.'
        : '¿Estás seguro de eliminar este ingreso?';

    if (confirm(message)) {
        const url = isRecurring
            ? `/api/recurring-rules/${data.recurring_rule_id}`
            : `/income/${data.id}`;

        router.delete(url, {
            onSuccess: () => {
                const successMsg = isRecurring ? 'Regla recurrente eliminada' : 'Ingreso eliminado';
                toast.add({ severity: 'success', summary: 'Éxito', detail: successMsg, life: 3000 });
            },
            onError: () => {
                toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudo eliminar', life: 3000 });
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
    return new Date(date).toLocaleDateString('es-MX', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
};

const getAmountClass = (type) => {
    if (type === 'income') return 'text-green-600 font-bold';
    if (type === 'expense') return 'text-red-600 font-bold';
    return 'font-bold';
};
</script>

<template>
    <AppLayout title="Ingresos">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Ingresos
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold">Mis Ingresos</h3>
                        <Button label="Nuevo Ingreso" icon="pi pi-plus" @click="openCreate" />
                    </div>

                    <DataTable :value="transactions" :paginator="true" :rows="10" class="p-datatable-sm">
                        <Column field="date" header="Fecha" :sortable="true">
                            <template #body="{ data }">
                                {{ formatDate(data.date) }}
                            </template>
                        </Column>
                        <Column field="description" header="Descripción">
                            <template #body="{ data }">
                                <div class="flex items-center gap-2">
                                    <span>{{ data.description || '-' }}</span>
                                    <Tag v-if="data.is_recurring_rule" value="Recurrente" severity="info" icon="pi pi-sync" />
                                </div>
                            </template>
                        </Column>
                        <Column field="category.name" header="Categoría">
                            <template #body="{ data }">
                                <span>{{ data.category?.name || 'Sin categoría' }}</span>
                            </template>
                        </Column>
                        <Column field="account.name" header="Cuenta">
                            <template #body="{ data }">
                                <span>{{ data.account?.name || '-' }}</span>
                            </template>
                        </Column>
                        <Column field="amount" header="Monto" :sortable="true">
                            <template #body="{ data }">
                                <span class="text-green-600 font-bold">
                                    +{{ formatCurrency(data.amount) }}
                                </span>
                            </template>
                        </Column>
                        <Column header="Acciones" style="width: 150px">
                            <template #body="{ data }">
                                <Button
                                    v-if="!data.is_recurring_rule"
                                    icon="pi pi-pencil"
                                    class="p-button-sm p-button-text"
                                    @click="openEdit(data)"
                                />
                                <Button
                                    icon="pi pi-trash"
                                    class="p-button-sm p-button-text p-button-danger"
                                    @click="deleteTransaction(data)"
                                />
                            </template>
                        </Column>
                    </DataTable>
                </div>
            </div>
        </div>

        <!-- Dialog -->
        <Dialog v-model:visible="showDialog" :header="isEditing ? 'Editar Ingreso' : 'Nuevo Ingreso'" :modal="true" :style="{ width: '600px' }">
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium mb-1">Fecha</label>
                    <Calendar v-model="form.date" dateFormat="dd/mm/yy" class="w-full" />
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Cuenta</label>
                    <Dropdown v-model="form.account_id" :options="accountOptions" optionLabel="label" optionValue="value" class="w-full" placeholder="Selecciona una cuenta" />
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Categoría</label>
                    <Dropdown v-model="form.category_id" :options="categoryOptions" optionLabel="label" optionValue="value" class="w-full" placeholder="Selecciona una categoría" />
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Comercio</label>
                    <Dropdown v-model="form.merchant_id" :options="merchantOptions" optionLabel="label" optionValue="value" class="w-full" placeholder="Selecciona un comercio" />
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Monto</label>
                    <InputNumber v-model="form.amount" mode="currency" currency="MXN" locale="es-MX" class="w-full" />
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Descripción</label>
                    <InputText v-model="form.description" class="w-full" />
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Notas</label>
                    <Textarea v-model="form.notes" class="w-full" rows="3" />
                </div>

                <!-- Recurring Income Section -->
                <div class="border-t pt-4">
                    <div class="flex items-center mb-4">
                        <Checkbox v-model="form.is_recurring" inputId="is_recurring" :binary="true" />
                        <label for="is_recurring" class="ml-2 font-semibold cursor-pointer">
                            ¿Es un ingreso recurrente? (Ej: Salario mensual)
                        </label>
                    </div>

                    <div v-if="form.is_recurring" class="space-y-4 bg-gray-50 p-4 rounded-lg">
                        <div>
                            <label class="block text-sm font-medium mb-1">Nombre de la Recurrencia</label>
                            <InputText
                                v-model="form.recurring_name"
                                class="w-full"
                                placeholder="Ej: Salario Mensual, Renta Departamento, etc."
                            />
                            <small class="text-gray-500">Este nombre te ayudará a identificar el ingreso recurrente</small>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium mb-1">Frecuencia</label>
                                <Dropdown
                                    v-model="form.frequency"
                                    :options="frequencyOptions"
                                    optionLabel="label"
                                    optionValue="value"
                                    class="w-full"
                                />
                            </div>

                            <div>
                                <label class="block text-sm font-medium mb-1">Intervalo</label>
                                <InputNumber
                                    v-model="form.interval"
                                    :min="1"
                                    :max="12"
                                    class="w-full"
                                    suffix=" vez(ces)"
                                />
                                <small class="text-gray-500">Cada cuántas veces se repite</small>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium mb-1">Fecha de Inicio</label>
                                <Calendar
                                    v-model="form.start_date"
                                    dateFormat="dd/mm/yy"
                                    class="w-full"
                                    :showIcon="true"
                                />
                            </div>

                            <div>
                                <label class="block text-sm font-medium mb-1">Fecha de Fin (Opcional)</label>
                                <Calendar
                                    v-model="form.end_date"
                                    dateFormat="dd/mm/yy"
                                    class="w-full"
                                    :showIcon="true"
                                    showClear
                                />
                                <small class="text-gray-500">Déjalo vacío para que se repita indefinidamente</small>
                            </div>
                        </div>

                        <div class="bg-blue-50 p-3 rounded border border-blue-200">
                            <p class="text-sm text-blue-800">
                                <strong>📅 Resumen:</strong> Este ingreso se generará automáticamente cada
                                <strong>{{ form.interval > 1 ? form.interval : '' }}
                                {{ frequencyOptions.find(f => f.value === form.frequency)?.label.toLowerCase() }}</strong>
                                a partir del {{ form.start_date ? new Date(form.start_date).toLocaleDateString('es-MX') : '-' }}
                                {{ form.end_date ? ` hasta el ${new Date(form.end_date).toLocaleDateString('es-MX')}` : ' indefinidamente' }}.
                            </p>
                        </div>
                    </div>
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
