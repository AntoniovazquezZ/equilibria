<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import Card from 'primevue/card';
import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import Dropdown from 'primevue/dropdown';
import Checkbox from 'primevue/checkbox';
import draggable from 'vuedraggable';

const props = defineProps({
    todayTasks: Array,
    laterTasks: Array,
    completedTasks: Array,
});

// Convert to reactive refs for draggable
const todayTasksList = ref([...props.todayTasks]);
const laterTasksList = ref([...props.laterTasks]);

// Form state
const newTask = ref({
    title: '',
    is_today: true,
});

// When options
const whenOptions = [
    { label: 'Hoy', value: true },
    { label: 'Después', value: false },
];

// Add task
const addTask = () => {
    if (!newTask.value.title.trim()) return;

    router.post('/tasks', newTask.value, {
        preserveState: false,
        preserveScroll: true,
        onSuccess: () => {
            newTask.value = {
                title: '',
                is_today: true,
            };
        },
    });
};

// Toggle task completion
const toggleTask = (taskId) => {
    router.post(`/tasks/${taskId}/toggle`, {}, {
        preserveState: false,
        preserveScroll: true,
    });
};

// Delete task
const deleteTask = (taskId) => {
    if (confirm('¿Estás seguro de que deseas eliminar esta tarea?')) {
        router.delete(`/tasks/${taskId}`, {
            preserveState: false,
            preserveScroll: true,
        });
    }
};

// Handle drag change - update task's is_today status when moved to different list
const onTodayChange = (evt) => {
    // If a task was added to "today" list, update it
    if (evt.added) {
        const task = evt.added.element;
        router.put(`/tasks/${task.id}`, {
            is_today: true
        }, {
            preserveState: false,
            preserveScroll: true,
        });
    }
};

const onLaterChange = (evt) => {
    // If a task was added to "later" list, update it
    if (evt.added) {
        const task = evt.added.element;
        router.put(`/tasks/${task.id}`, {
            is_today: false
        }, {
            preserveState: false,
            preserveScroll: true,
        });
    }
};
</script>

<template>
    <AppLayout title="Pendientes">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Mis Pendientes
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <!-- Add Task Form -->
                <Card class="mb-6">
                    <template #content>
                        <form @submit.prevent="addTask" class="flex gap-3">
                            <InputText
                                v-model="newTask.title"
                                placeholder="Nueva tarea..."
                                class="flex-1"
                                autofocus
                            />
                            <Dropdown
                                v-model="newTask.is_today"
                                :options="whenOptions"
                                optionLabel="label"
                                optionValue="value"
                                class="w-40"
                            />
                            <Button
                                type="submit"
                                icon="pi pi-plus"
                                label="Agregar"
                                :disabled="!newTask.title.trim()"
                            />
                        </form>
                    </template>
                </Card>

                <!-- Tasks Tables -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- Today Tasks -->
                    <Card>
                        <template #title>
                            <div class="flex items-center gap-2">
                                <i class="pi pi-calendar-times text-blue-500"></i>
                                <span>Hoy</span>
                                <span class="text-sm font-normal text-gray-500">({{ todayTasksList.length }})</span>
                            </div>
                        </template>
                        <template #content>
                            <draggable
                                v-model="todayTasksList"
                                group="tasks"
                                @change="onTodayChange"
                                item-key="id"
                                class="space-y-2 min-h-[100px]"
                            >
                                <template #item="{element: task}">
                                    <div class="flex items-center gap-3 p-3 hover:bg-gray-50 rounded-lg group cursor-move">
                                        <Checkbox
                                            :modelValue="task.is_completed"
                                            @change="toggleTask(task.id)"
                                            :binary="true"
                                        />
                                        <span class="flex-1 text-gray-800">{{ task.title }}</span>
                                        <Button
                                            icon="pi pi-trash"
                                            severity="danger"
                                            text
                                            rounded
                                            size="small"
                                            @click="deleteTask(task.id)"
                                            class="opacity-0 group-hover:opacity-100 transition-opacity"
                                        />
                                    </div>
                                </template>
                            </draggable>
                            <div v-if="todayTasksList.length === 0" class="text-center py-8 text-gray-400">
                                <i class="pi pi-check-circle text-4xl mb-2"></i>
                                <p>No hay tareas para hoy</p>
                            </div>
                        </template>
                    </Card>

                    <!-- Later Tasks -->
                    <Card>
                        <template #title>
                            <div class="flex items-center gap-2">
                                <i class="pi pi-clock text-gray-500"></i>
                                <span>Después</span>
                                <span class="text-sm font-normal text-gray-500">({{ laterTasksList.length }})</span>
                            </div>
                        </template>
                        <template #content>
                            <draggable
                                v-model="laterTasksList"
                                group="tasks"
                                @change="onLaterChange"
                                item-key="id"
                                class="space-y-2 min-h-[100px]"
                            >
                                <template #item="{element: task}">
                                    <div class="flex items-center gap-3 p-3 hover:bg-gray-50 rounded-lg group cursor-move">
                                        <Checkbox
                                            :modelValue="task.is_completed"
                                            @change="toggleTask(task.id)"
                                            :binary="true"
                                        />
                                        <span class="flex-1 text-gray-800">{{ task.title }}</span>
                                        <Button
                                            icon="pi pi-trash"
                                            severity="danger"
                                            text
                                            rounded
                                            size="small"
                                            @click="deleteTask(task.id)"
                                            class="opacity-0 group-hover:opacity-100 transition-opacity"
                                        />
                                    </div>
                                </template>
                            </draggable>
                            <div v-if="laterTasksList.length === 0" class="text-center py-8 text-gray-400">
                                <i class="pi pi-inbox text-4xl mb-2"></i>
                                <p>No hay tareas pendientes</p>
                            </div>
                        </template>
                    </Card>

                    <!-- Completed Tasks -->
                    <Card>
                        <template #title>
                            <div class="flex items-center gap-2">
                                <i class="pi pi-check-circle text-green-500"></i>
                                <span>Hechos</span>
                                <span class="text-sm font-normal text-gray-500">({{ completedTasks.length }})</span>
                            </div>
                        </template>
                        <template #content>
                            <div class="space-y-2">
                                <div
                                    v-for="task in completedTasks"
                                    :key="task.id"
                                    class="flex items-center gap-3 p-3 hover:bg-gray-50 rounded-lg group opacity-75"
                                >
                                    <Checkbox
                                        :modelValue="task.is_completed"
                                        @change="toggleTask(task.id)"
                                        :binary="true"
                                    />
                                    <span class="flex-1 text-gray-600 line-through">{{ task.title }}</span>
                                    <Button
                                        icon="pi pi-trash"
                                        severity="danger"
                                        text
                                        rounded
                                        size="small"
                                        @click="deleteTask(task.id)"
                                        class="opacity-0 group-hover:opacity-100 transition-opacity"
                                    />
                                </div>
                                <div v-if="completedTasks.length === 0" class="text-center py-8 text-gray-400">
                                    <i class="pi pi-hourglass text-4xl mb-2"></i>
                                    <p>No hay tareas completadas</p>
                                </div>
                            </div>
                        </template>
                    </Card>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
