<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Button from 'primevue/button';
import Dialog from 'primevue/dialog';
import InputText from 'primevue/inputtext';
import InputNumber from 'primevue/inputnumber';
import Dropdown from 'primevue/dropdown';
import Textarea from 'primevue/textarea';
import Toast from 'primevue/toast';
import { useToast } from 'primevue/usetoast';

const props = defineProps({
    accounts: Array,
});

const toast = useToast();
const showDialog = ref(false);
const isEditing = ref(false);
const form = ref({
    id: null,
    name: '',
    type: 'cash',
    initial_balance: 0,
    currency: 'MXN',
    color: '#6366f1',
    icon: 'pi-wallet',
    notes: '',
});

const accountTypes = [
    { label: 'Efectivo', value: 'cash' },
    { label: 'Débito', value: 'debit' },
    { label: 'Crédito', value: 'credit' },
    { label: 'Ahorros', value: 'savings' },
    { label: 'Inversión', value: 'investment' },
];

const openCreate = () => {
    isEditing.value = false;
    form.value = {
        id: null,
        name: '',
        type: 'cash',
        initial_balance: 0,
        currency: 'MXN',
        color: '#6366f1',
        icon: 'pi-wallet',
        notes: '',
    };
    showDialog.value = true;
};

const openEdit = (account) => {
    isEditing.value = true;
    form.value = { ...account };
    showDialog.value = true;
};

const save = () => {
    if (isEditing.value) {
        router.put(`/accounts/${form.value.id}`, form.value, {
            onSuccess: () => {
                showDialog.value = false;
                toast.add({ severity: 'success', summary: 'Éxito', detail: 'Cuenta actualizada', life: 3000 });
            }
        });
    } else {
        router.post('/accounts', form.value, {
            onSuccess: () => {
                showDialog.value = false;
                toast.add({ severity: 'success', summary: 'Éxito', detail: 'Cuenta creada', life: 3000 });
            }
        });
    }
};

const deleteAccount = (id) => {
    if (confirm('¿Estás seguro de eliminar esta cuenta?')) {
        router.delete(`/accounts/${id}`, {
            onSuccess: () => {
                toast.add({ severity: 'success', summary: 'Éxito', detail: 'Cuenta eliminada', life: 3000 });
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
</script>

<template>
    <AppLayout title="Cuentas">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Cuentas
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold">Mis Cuentas</h3>
                        <Button label="Nueva Cuenta" icon="pi pi-plus" @click="openCreate" />
                    </div>

                    <DataTable :value="accounts" :paginator="true" :rows="10" class="p-datatable-sm">
                        <Column field="name" header="Nombre">
                            <template #body="{ data }">
                                <div class="flex items-center space-x-2">
                                    <div :style="{ backgroundColor: data.color }"
                                         class="w-8 h-8 rounded-full flex items-center justify-center">
                                        <i :class="data.icon" class="pi text-white text-sm"></i>
                                    </div>
                                    <span>{{ data.name }}</span>
                                </div>
                            </template>
                        </Column>
                        <Column field="type" header="Tipo">
                            <template #body="{ data }">
                                {{ accountTypes.find(t => t.value === data.type)?.label }}
                            </template>
                        </Column>
                        <Column field="current_balance" header="Saldo">
                            <template #body="{ data }">
                                <span class="font-bold">{{ formatCurrency(data.current_balance) }}</span>
                            </template>
                        </Column>
                        <Column field="currency" header="Moneda"></Column>
                        <Column header="Acciones" style="width: 150px">
                            <template #body="{ data }">
                                <Button icon="pi pi-pencil" class="p-button-sm p-button-text" @click="openEdit(data)" />
                                <Button icon="pi pi-trash" class="p-button-sm p-button-text p-button-danger" @click="deleteAccount(data.id)" />
                            </template>
                        </Column>
                    </DataTable>
                </div>
            </div>
        </div>

        <!-- Dialog -->
        <Dialog v-model:visible="showDialog" :header="isEditing ? 'Editar Cuenta' : 'Nueva Cuenta'" :modal="true" :style="{ width: '500px' }">
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium mb-1">Nombre</label>
                    <InputText v-model="form.name" class="w-full" />
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Tipo</label>
                    <Dropdown v-model="form.type" :options="accountTypes" optionLabel="label" optionValue="value" class="w-full" />
                </div>
                <div v-if="!isEditing">
                    <label class="block text-sm font-medium mb-1">Saldo Inicial</label>
                    <InputNumber v-model="form.initial_balance" mode="currency" currency="MXN" locale="es-MX" class="w-full" />
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Moneda</label>
                    <InputText v-model="form.currency" class="w-full" />
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Color</label>
                    <input v-model="form.color" type="color" class="w-full h-10" />
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Notas</label>
                    <Textarea v-model="form.notes" class="w-full" rows="3" />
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
