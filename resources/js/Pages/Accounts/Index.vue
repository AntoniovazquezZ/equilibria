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
    type: 'debit',
    initial_balance: 0,
    currency: 'MXN',
    color: '#6366f1',
    icon: 'pi-credit-card',
    notes: '',
    credit_limit: 0,
    card_last_four: '',
    bank_name: '',
    current_balance: 0,
});

const accountTypes = [
    { label: 'Tarjeta de Débito', value: 'debit' },
    { label: 'Tarjeta de Crédito', value: 'credit' },
    { label: 'Efectivo', value: 'cash' },
    { label: 'Ahorros', value: 'savings' },
];

const isCreditCard = computed(() => form.value.type === 'credit');

const openCreate = () => {
    isEditing.value = false;
    form.value = {
        id: null,
        name: '',
        type: 'debit',
        initial_balance: 0,
        currency: 'MXN',
        color: '#6366f1',
        icon: 'pi-credit-card',
        notes: '',
        credit_limit: 0,
        card_last_four: '',
        bank_name: '',
        current_balance: 0,
    };
    showDialog.value = true;
};

const openEdit = (account) => {
    isEditing.value = true;
    form.value = {
        ...account,
        current_balance: account.current_balance || 0,
        credit_limit: account.credit_limit || 0,
    };
    showDialog.value = true;
};

const save = () => {
    if (isEditing.value) {
        router.put(`/accounts/${form.value.id}`, form.value, {
            onSuccess: () => {
                showDialog.value = false;
                toast.add({ severity: 'success', summary: 'Éxito', detail: 'Tarjeta actualizada', life: 3000 });
            }
        });
    } else {
        router.post('/accounts', form.value, {
            onSuccess: () => {
                showDialog.value = false;
                toast.add({ severity: 'success', summary: 'Éxito', detail: 'Tarjeta creada', life: 3000 });
            }
        });
    }
};

const deleteAccount = (id) => {
    if (confirm('¿Estás seguro de eliminar esta tarjeta?')) {
        router.delete(`/accounts/${id}`, {
            onSuccess: () => {
                toast.add({ severity: 'success', summary: 'Éxito', detail: 'Tarjeta eliminada', life: 3000 });
            }
        });
    }
};

const formatCurrency = (value) => {
    return new Intl.NumberFormat('es-MX', {
        style: 'currency',
        currency: 'MXN'
    }).format(value || 0);
};

const getAccountTypeName = (type) => {
    return accountTypes.find(t => t.value === type)?.label || type;
};

const getAvailableAmount = (account) => {
    if (account.type === 'credit') {
        return (account.credit_limit || 0) - (account.credit_used || 0);
    }
    return account.current_balance || 0;
};

const getCreditUsagePercentage = (account) => {
    if (account.type !== 'credit' || !account.credit_limit) return 0;
    return Math.round((account.credit_used / account.credit_limit) * 100);
};
</script>

<template>
    <AppLayout title="Tarjetas">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Mis Tarjetas
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold">Tarjetas y Cuentas</h3>
                        <Button label="Nueva Tarjeta" icon="pi pi-plus" @click="openCreate" />
                    </div>

                    <DataTable :value="accounts" :paginator="true" :rows="10" class="p-datatable-sm">
                        <Column field="name" header="Nombre" style="min-width: 200px">
                            <template #body="{ data }">
                                <div class="flex items-center space-x-3">
                                    <div :style="{ backgroundColor: data.color }"
                                         class="w-10 h-10 rounded-lg flex items-center justify-center">
                                        <i :class="data.icon || 'pi-credit-card'" class="pi text-white"></i>
                                    </div>
                                    <div>
                                        <div class="font-semibold">{{ data.name }}</div>
                                        <div v-if="data.card_last_four" class="text-xs text-gray-500">
                                            •••• {{ data.card_last_four }}
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </Column>
                        <Column field="bank_name" header="Banco">
                            <template #body="{ data }">
                                <span class="text-sm">{{ data.bank_name || '-' }}</span>
                            </template>
                        </Column>
                        <Column field="type" header="Tipo">
                            <template #body="{ data }">
                                <span class="px-2 py-1 text-xs rounded-full"
                                      :class="{
                                          'bg-blue-100 text-blue-800': data.type === 'debit',
                                          'bg-purple-100 text-purple-800': data.type === 'credit',
                                          'bg-green-100 text-green-800': data.type === 'cash',
                                          'bg-yellow-100 text-yellow-800': data.type === 'savings',
                                      }">
                                    {{ getAccountTypeName(data.type) }}
                                </span>
                            </template>
                        </Column>
                        <Column header="Saldo / Crédito" style="min-width: 200px">
                            <template #body="{ data }">
                                <div v-if="data.type === 'credit'" class="space-y-1">
                                    <div class="text-sm">
                                        <span class="text-gray-600">Usado:</span>
                                        <span class="font-bold text-red-600 ml-1">{{ formatCurrency(data.credit_used) }}</span>
                                    </div>
                                    <div class="text-sm">
                                        <span class="text-gray-600">Disponible:</span>
                                        <span class="font-bold text-green-600 ml-1">{{ formatCurrency(getAvailableAmount(data)) }}</span>
                                    </div>
                                    <div class="text-xs text-gray-500">
                                        Límite: {{ formatCurrency(data.credit_limit) }} ({{ getCreditUsagePercentage(data) }}% usado)
                                    </div>
                                </div>
                                <div v-else>
                                    <span class="font-bold text-green-600">{{ formatCurrency(data.current_balance) }}</span>
                                </div>
                            </template>
                        </Column>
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
        <Dialog v-model:visible="showDialog" :header="isEditing ? 'Editar Tarjeta' : 'Nueva Tarjeta'" :modal="true" :style="{ width: '600px' }">
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium mb-1">Nombre de la Tarjeta</label>
                    <InputText v-model="form.name" class="w-full" placeholder="Ej: BBVA Azul" />
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Banco</label>
                        <InputText v-model="form.bank_name" class="w-full" placeholder="Ej: BBVA" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Últimos 4 dígitos</label>
                        <InputText v-model="form.card_last_four" class="w-full" placeholder="1234" maxlength="4" />
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Tipo de Tarjeta</label>
                    <Dropdown v-model="form.type" :options="accountTypes" optionLabel="label" optionValue="value" class="w-full" />
                </div>

                <!-- Para tarjetas de crédito -->
                <div v-if="isCreditCard">
                    <label class="block text-sm font-medium mb-1">Límite de Crédito</label>
                    <InputNumber v-model="form.credit_limit" mode="currency" currency="MXN" locale="es-MX" class="w-full" />
                    <p class="text-xs text-gray-500 mt-1">El crédito disponible se calculará automáticamente según tus gastos</p>
                </div>

                <!-- Para tarjetas de débito o efectivo -->
                <div v-else>
                    <div v-if="isEditing">
                        <label class="block text-sm font-medium mb-1">Saldo Actual</label>
                        <InputNumber
                            v-model="form.current_balance"
                            mode="currency"
                            currency="MXN"
                            locale="es-MX"
                            class="w-full"
                        />
                    </div>
                    <div v-else>
                        <label class="block text-sm font-medium mb-1">Saldo Inicial</label>
                        <InputNumber
                            v-model="form.initial_balance"
                            mode="currency"
                            currency="MXN"
                            locale="es-MX"
                            class="w-full"
                        />
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Moneda</label>
                        <InputText v-model="form.currency" class="w-full" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Color</label>
                        <input v-model="form.color" type="color" class="w-full h-10 rounded border" />
                    </div>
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
