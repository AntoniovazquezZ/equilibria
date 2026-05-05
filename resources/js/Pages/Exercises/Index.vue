<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { ref, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import Card from 'primevue/card';
import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import InputNumber from 'primevue/inputnumber';
import Textarea from 'primevue/textarea';
import TabView from 'primevue/tabview';
import TabPanel from 'primevue/tabpanel';
import Dialog from 'primevue/dialog';
import FileUpload from 'primevue/fileupload';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Calendar from 'primevue/calendar';

const props = defineProps({
    days: Array,
    selectedDay: String,
    exercisesByDay: Object,
});

// Active day tab
const activeDay = ref(0); // Index for TabView

// New exercise form
const showAddDialog = ref(false);
const newExercise = ref({
    name: '',
    notes: '',
    image: null,
    day_of_week: 'Lunes',
});

// Exercise log form
const showLogDialog = ref(false);
const selectedExercise = ref(null);
const logForm = ref({
    date: new Date(),
    sets: 3,
    reps: 10,
    weight: null,
    notes: '',
});

// Exercise history
const showHistoryDialog = ref(false);
const exerciseHistory = ref([]);

// Edit exercise
const showEditDialog = ref(false);
const editExercise = ref({
    id: null,
    name: '',
    notes: '',
    image: null,
    currentImagePath: null,
});

// Edit exercise log
const showEditLogDialog = ref(false);
const editLog = ref({
    id: null,
    exercise_id: null,
    date: new Date(),
    sets: 3,
    reps: 10,
    weight: null,
    notes: '',
});

// Open add exercise dialog
const openAddDialog = () => {
    newExercise.value = {
        name: '',
        notes: '',
        image: null,
        day_of_week: props.days[activeDay.value],
    };
    showAddDialog.value = true;
};

// Handle image selection
const onImageSelect = (event) => {
    newExercise.value.image = event.files[0];
};

// Handle edit image selection
const onEditImageSelect = (event) => {
    editExercise.value.image = event.files[0];
};

// Add exercise
const addExercise = () => {
    const formData = new FormData();
    formData.append('name', newExercise.value.name);
    formData.append('day_of_week', newExercise.value.day_of_week);
    if (newExercise.value.notes) {
        formData.append('notes', newExercise.value.notes);
    }
    if (newExercise.value.image) {
        formData.append('image', newExercise.value.image);
    }

    router.post('/exercises', formData, {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => {
            showAddDialog.value = false;
            newExercise.value = {
                name: '',
                notes: '',
                image: null,
                day_of_week: 'Lunes',
            };
        },
    });
};

// Open log dialog
const openLogDialog = (exercise) => {
    selectedExercise.value = exercise;

    // Pre-fill with latest log if available
    if (exercise.latest_log) {
        logForm.value = {
            date: new Date(),
            sets: exercise.latest_log.sets,
            reps: exercise.latest_log.reps,
            weight: exercise.latest_log.weight,
            notes: '',
        };
    } else {
        logForm.value = {
            date: new Date(),
            sets: 3,
            reps: 10,
            weight: null,
            notes: '',
        };
    }

    showLogDialog.value = true;
};

// Log exercise
const logExercise = () => {
    if (!selectedExercise.value) return;

    const dateStr = logForm.value.date.toISOString().split('T')[0];

    router.post(`/exercises/${selectedExercise.value.id}/log`, {
        date: dateStr,
        sets: logForm.value.sets,
        reps: logForm.value.reps,
        weight: logForm.value.weight,
        notes: logForm.value.notes,
    }, {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => {
            showLogDialog.value = false;
            selectedExercise.value = null;
        },
    });
};

// Open edit dialog
const openEditDialog = (exercise) => {
    editExercise.value = {
        id: exercise.id,
        name: exercise.name,
        notes: exercise.notes || '',
        image: null,
        currentImagePath: exercise.image_path,
    };
    showEditDialog.value = true;
};

// Update exercise
const updateExercise = () => {
    const formData = new FormData();
    formData.append('name', editExercise.value.name);
    formData.append('_method', 'PUT');

    if (editExercise.value.notes) {
        formData.append('notes', editExercise.value.notes);
    }
    if (editExercise.value.image) {
        formData.append('image', editExercise.value.image);
    }

    router.post(`/exercises/${editExercise.value.id}`, formData, {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => {
            showEditDialog.value = false;
            editExercise.value = {
                id: null,
                name: '',
                notes: '',
                image: null,
                currentImagePath: null,
            };
        },
    });
};

// View exercise history
const viewHistory = async (exercise) => {
    selectedExercise.value = exercise;

    try {
        const response = await fetch(`/exercises/${exercise.id}/logs`);
        const data = await response.json();
        exerciseHistory.value = data.logs;
        showHistoryDialog.value = true;
    } catch (error) {
        console.error('Error fetching exercise history:', error);
    }
};

// Open edit log dialog
const openEditLogDialog = (log) => {
    editLog.value = {
        id: log.id,
        exercise_id: selectedExercise.value.id,
        date: new Date(log.date),
        sets: log.sets,
        reps: log.reps,
        weight: log.weight,
        notes: log.notes || '',
    };
    showEditLogDialog.value = true;
};

// Update exercise log
const updateLog = () => {
    if (!editLog.value.id || !editLog.value.exercise_id) return;

    const dateStr = editLog.value.date.toISOString().split('T')[0];

    router.put(`/exercises/${editLog.value.exercise_id}/logs/${editLog.value.id}`, {
        date: dateStr,
        sets: editLog.value.sets,
        reps: editLog.value.reps,
        weight: editLog.value.weight,
        notes: editLog.value.notes,
    }, {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => {
            showEditLogDialog.value = false;
            // Refresh history
            viewHistory(selectedExercise.value);
        },
    });
};

// Delete exercise log
const deleteLog = (log) => {
    if (confirm('¿Eliminar este registro?')) {
        router.delete(`/exercises/${selectedExercise.value.id}/logs/${log.id}`, {
            preserveState: true,
            preserveScroll: true,
            onSuccess: () => {
                // Refresh history
                viewHistory(selectedExercise.value);
            },
        });
    }
};

// Delete exercise
const deleteExercise = (exerciseId) => {
    if (confirm('¿Eliminar este ejercicio y todo su historial?')) {
        router.delete(`/exercises/${exerciseId}`, {
            preserveState: true,
            preserveScroll: true,
        });
    }
};

// Format date
const formatDate = (dateString) => {
    const date = new Date(dateString);
    return date.toLocaleDateString('es-MX', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
};

// Get image URL
const getImageUrl = (imagePath) => {
    if (!imagePath) return null;
    return `/storage/${imagePath}`;
};
</script>

<template>
    <AppLayout title="Ejercicios">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Ejercicios
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <!-- Add Exercise Button -->
                <div class="mb-6">
                    <Button
                        icon="pi pi-plus"
                        label="Agregar Ejercicio"
                        @click="openAddDialog"
                        class="w-full sm:w-auto"
                    />
                </div>

                <!-- Days Tabs -->
                <Card>
                    <template #content>
                        <TabView v-model:activeIndex="activeDay">
                            <TabPanel
                                v-for="(day, index) in days"
                                :key="day"
                                :header="day"
                            >
                                <!-- Exercises Grid -->
                                <div v-if="exercisesByDay[day].length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                                    <Card
                                        v-for="exercise in exercisesByDay[day]"
                                        :key="exercise.id"
                                        class="shadow-sm"
                                    >
                                        <template #header>
                                            <img
                                                v-if="exercise.image_path"
                                                :src="getImageUrl(exercise.image_path)"
                                                :alt="exercise.name"
                                                class="w-full h-48 object-cover"
                                            />
                                            <div v-else class="w-full h-48 bg-gray-200 flex items-center justify-center">
                                                <i class="pi pi-image text-6xl text-gray-400"></i>
                                            </div>
                                        </template>
                                        <template #title>
                                            {{ exercise.name }}
                                        </template>
                                        <template #subtitle>
                                            <div v-if="exercise.latest_log" class="text-sm text-gray-600 mt-2">
                                                <div class="font-semibold">Último registro:</div>
                                                <div>{{ exercise.latest_log.sets }} series × {{ exercise.latest_log.reps }} reps</div>
                                                <div v-if="exercise.latest_log.weight">Peso: {{ exercise.latest_log.weight }} kg</div>
                                                <div class="text-xs text-gray-500">{{ formatDate(exercise.latest_log.date) }}</div>
                                            </div>
                                            <div v-else class="text-sm text-gray-400 italic mt-2">
                                                Sin registros aún
                                            </div>
                                        </template>
                                        <template #content>
                                            <p v-if="exercise.notes" class="text-sm text-gray-600 mb-4">
                                                {{ exercise.notes }}
                                            </p>

                                            <div class="flex gap-2">
                                                <Button
                                                    icon="pi pi-plus-circle"
                                                    label="Registrar"
                                                    size="small"
                                                    @click="openLogDialog(exercise)"
                                                    class="flex-1"
                                                />
                                                <Button
                                                    icon="pi pi-pencil"
                                                    severity="secondary"
                                                    size="small"
                                                    @click="openEditDialog(exercise)"
                                                    v-tooltip.top="'Editar'"
                                                />
                                                <Button
                                                    icon="pi pi-chart-line"
                                                    severity="secondary"
                                                    size="small"
                                                    @click="viewHistory(exercise)"
                                                    v-tooltip.top="'Ver historial'"
                                                />
                                                <Button
                                                    icon="pi pi-trash"
                                                    severity="danger"
                                                    size="small"
                                                    @click="deleteExercise(exercise.id)"
                                                    v-tooltip.top="'Eliminar'"
                                                />
                                            </div>
                                        </template>
                                    </Card>
                                </div>

                                <!-- Empty state -->
                                <div v-else class="text-center py-12 text-gray-400">
                                    <i class="pi pi-inbox text-6xl mb-4 block"></i>
                                    <p>No hay ejercicios para {{ day }}</p>
                                    <Button
                                        icon="pi pi-plus"
                                        label="Agregar primer ejercicio"
                                        class="mt-4"
                                        @click="openAddDialog"
                                        text
                                    />
                                </div>
                            </TabPanel>
                        </TabView>
                    </template>
                </Card>

                <!-- Add Exercise Dialog -->
                <Dialog
                    v-model:visible="showAddDialog"
                    header="Agregar Ejercicio"
                    :modal="true"
                    :style="{ width: '500px' }"
                >
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Nombre del ejercicio</label>
                            <InputText
                                v-model="newExercise.name"
                                placeholder="Ej: Press de banca"
                                class="w-full"
                                autofocus
                            />
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Día de la semana</label>
                            <select
                                v-model="newExercise.day_of_week"
                                class="w-full border border-gray-300 rounded-md px-3 py-2"
                            >
                                <option v-for="day in days" :key="day" :value="day">{{ day }}</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Imagen (opcional)</label>
                            <FileUpload
                                mode="basic"
                                accept="image/*"
                                :maxFileSize="2000000"
                                @select="onImageSelect"
                                chooseLabel="Seleccionar imagen"
                                class="w-full"
                            />
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Notas (opcional)</label>
                            <Textarea
                                v-model="newExercise.notes"
                                placeholder="Ej: Mantener la espalda recta"
                                rows="3"
                                class="w-full"
                            />
                        </div>
                    </div>

                    <template #footer>
                        <Button label="Cancelar" text @click="showAddDialog = false" />
                        <Button
                            label="Agregar"
                            @click="addExercise"
                            :disabled="!newExercise.name.trim()"
                        />
                    </template>
                </Dialog>

                <!-- Log Exercise Dialog -->
                <Dialog
                    v-model:visible="showLogDialog"
                    :header="`Registrar: ${selectedExercise?.name}`"
                    :modal="true"
                    :style="{ width: '450px' }"
                >
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Fecha</label>
                            <Calendar
                                v-model="logForm.date"
                                dateFormat="yy-mm-dd"
                                class="w-full"
                            />
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Series</label>
                                <InputNumber
                                    v-model="logForm.sets"
                                    :min="1"
                                    :max="20"
                                    showButtons
                                    class="w-full"
                                />
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Repeticiones</label>
                                <InputNumber
                                    v-model="logForm.reps"
                                    :min="1"
                                    :max="100"
                                    showButtons
                                    class="w-full"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Peso (kg) - opcional</label>
                            <InputNumber
                                v-model="logForm.weight"
                                :min="0"
                                :max="500"
                                :minFractionDigits="1"
                                :maxFractionDigits="2"
                                showButtons
                                suffix=" kg"
                                class="w-full"
                            />
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Notas (opcional)</label>
                            <Textarea
                                v-model="logForm.notes"
                                placeholder="Ej: Me sentí con más energía hoy"
                                rows="2"
                                class="w-full"
                            />
                        </div>
                    </div>

                    <template #footer>
                        <Button label="Cancelar" text @click="showLogDialog = false" />
                        <Button label="Guardar" @click="logExercise" />
                    </template>
                </Dialog>

                <!-- Edit Exercise Dialog -->
                <Dialog
                    v-model:visible="showEditDialog"
                    header="Editar Ejercicio"
                    :modal="true"
                    :style="{ width: '500px' }"
                >
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Nombre del ejercicio</label>
                            <InputText
                                v-model="editExercise.name"
                                placeholder="Ej: Press de banca"
                                class="w-full"
                                autofocus
                            />
                        </div>

                        <div v-if="editExercise.currentImagePath">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Imagen actual</label>
                            <img
                                :src="getImageUrl(editExercise.currentImagePath)"
                                alt="Imagen actual"
                                class="w-full h-48 object-cover rounded-lg mb-2"
                            />
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                {{ editExercise.currentImagePath ? 'Cambiar imagen' : 'Agregar imagen' }}
                            </label>
                            <FileUpload
                                mode="basic"
                                accept="image/*"
                                :maxFileSize="2000000"
                                @select="onEditImageSelect"
                                chooseLabel="Seleccionar nueva imagen"
                                class="w-full"
                            />
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Notas (opcional)</label>
                            <Textarea
                                v-model="editExercise.notes"
                                placeholder="Ej: Mantener la espalda recta"
                                rows="3"
                                class="w-full"
                            />
                        </div>
                    </div>

                    <template #footer>
                        <Button label="Cancelar" text @click="showEditDialog = false" />
                        <Button
                            label="Guardar"
                            @click="updateExercise"
                            :disabled="!editExercise.name.trim()"
                        />
                    </template>
                </Dialog>

                <!-- Exercise History Dialog -->
                <Dialog
                    v-model:visible="showHistoryDialog"
                    :header="`Historial: ${selectedExercise?.name}`"
                    :modal="true"
                    :style="{ width: '700px' }"
                >
                    <DataTable
                        :value="exerciseHistory"
                        :paginator="true"
                        :rows="10"
                        class="text-sm"
                    >
                        <Column field="date" header="Fecha">
                            <template #body="slotProps">
                                {{ formatDate(slotProps.data.date) }}
                            </template>
                        </Column>
                        <Column field="sets" header="Series" />
                        <Column field="reps" header="Reps" />
                        <Column field="weight" header="Peso (kg)">
                            <template #body="slotProps">
                                {{ slotProps.data.weight || '-' }}
                            </template>
                        </Column>
                        <Column field="notes" header="Notas">
                            <template #body="slotProps">
                                {{ slotProps.data.notes || '-' }}
                            </template>
                        </Column>
                        <Column header="Acciones" style="width: 120px">
                            <template #body="slotProps">
                                <div class="flex gap-2">
                                    <Button
                                        icon="pi pi-pencil"
                                        size="small"
                                        severity="secondary"
                                        text
                                        rounded
                                        @click="openEditLogDialog(slotProps.data)"
                                        v-tooltip.top="'Editar'"
                                    />
                                    <Button
                                        icon="pi pi-trash"
                                        size="small"
                                        severity="danger"
                                        text
                                        rounded
                                        @click="deleteLog(slotProps.data)"
                                        v-tooltip.top="'Eliminar'"
                                    />
                                </div>
                            </template>
                        </Column>
                    </DataTable>

                    <template #footer>
                        <Button label="Cerrar" @click="showHistoryDialog = false" />
                    </template>
                </Dialog>

                <!-- Edit Exercise Log Dialog -->
                <Dialog
                    v-model:visible="showEditLogDialog"
                    header="Editar Registro"
                    :modal="true"
                    :style="{ width: '450px' }"
                >
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Fecha</label>
                            <Calendar
                                v-model="editLog.date"
                                dateFormat="yy-mm-dd"
                                class="w-full"
                            />
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Series</label>
                                <InputNumber
                                    v-model="editLog.sets"
                                    :min="1"
                                    :max="20"
                                    showButtons
                                    class="w-full"
                                />
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Repeticiones</label>
                                <InputNumber
                                    v-model="editLog.reps"
                                    :min="1"
                                    :max="100"
                                    showButtons
                                    class="w-full"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Peso (kg) - opcional</label>
                            <InputNumber
                                v-model="editLog.weight"
                                :min="0"
                                :max="500"
                                :minFractionDigits="1"
                                :maxFractionDigits="2"
                                showButtons
                                suffix=" kg"
                                class="w-full"
                            />
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Notas (opcional)</label>
                            <Textarea
                                v-model="editLog.notes"
                                placeholder="Ej: Me sentí con más energía hoy"
                                rows="2"
                                class="w-full"
                            />
                        </div>
                    </div>

                    <template #footer>
                        <Button label="Cancelar" text @click="showEditLogDialog = false" />
                        <Button label="Guardar" @click="updateLog" />
                    </template>
                </Dialog>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
:deep(.p-tabview-nav) {
    flex-wrap: wrap;
}

:deep(.p-fileupload-choose) {
    width: 100%;
}
</style>
