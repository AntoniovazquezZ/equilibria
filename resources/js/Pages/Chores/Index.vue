<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { ref, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import Card from 'primevue/card';
import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import Checkbox from 'primevue/checkbox';
import Divider from 'primevue/divider';

const props = defineProps({
    choreMatrix: Object,   // { '2025-11-18': { 'Hacer ejercicio': {id: 1, is_completed: true}, ... } }
    templates: Array,      // ['Hacer ejercicio', 'Leer', ...]
    loadedMonths: Array,   // [{ name: 'Noviembre 2025', month: 11, year: 2025 }, ...]
    currentMonthsBack: Number,
    hasMore: Boolean,
});

// State
const newChoreTitle = ref('');
const isLoadingMore = ref(false);

// Get sorted dates (most recent first)
const sortedDates = computed(() => {
    return Object.keys(props.choreMatrix).sort((a, b) => b.localeCompare(a));
});

// Format date for display
const formatDate = (dateString) => {
    const [year, month, day] = dateString.split('-').map(Number);
    const date = new Date(year, month - 1, day);

    const today = new Date();
    today.setHours(0, 0, 0, 0);

    const yesterday = new Date(today);
    yesterday.setDate(yesterday.getDate() - 1);

    const checkDate = new Date(year, month - 1, day);
    checkDate.setHours(0, 0, 0, 0);

    if (checkDate.getTime() === today.getTime()) {
        return 'Hoy';
    } else if (checkDate.getTime() === yesterday.getTime()) {
        return 'Ayer';
    } else {
        const days = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];
        const months = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
        return `${days[date.getDay()]} ${date.getDate()} ${months[date.getMonth()]}`;
    }
};

// Check if date is today
const isToday = (dateString) => {
    const today = new Date();
    const year = today.getFullYear();
    const month = String(today.getMonth() + 1).padStart(2, '0');
    const day = String(today.getDate()).padStart(2, '0');
    const todayString = `${year}-${month}-${day}`;
    return dateString === todayString;
};

// Add chore template
const addChore = () => {
    if (!newChoreTitle.value.trim()) return;

    router.post('/chores', { title: newChoreTitle.value }, {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => {
            newChoreTitle.value = '';
        },
    });
};

// Toggle chore completion
const toggleChore = (choreId) => {
    if (!choreId) return;

    router.post(`/chores/${choreId}/toggle`, {}, {
        preserveState: true,
        preserveScroll: true,
    });
};

// Delete chore template
const deleteTemplate = (title) => {
    if (confirm(`¿Eliminar "${title}" de tus quehaceres diarios?`)) {
        router.post('/chores/template/delete', { title }, {
            preserveState: true,
            preserveScroll: true,
        });
    }
};

// Create today's row
const createToday = () => {
    router.post('/chores/create-today', {}, {
        preserveState: true,
        preserveScroll: true,
    });
};

// Load previous month
const loadPreviousMonth = () => {
    if (isLoadingMore.value || !props.hasMore) return;

    isLoadingMore.value = true;

    router.get('/chores',
        { months: props.currentMonthsBack + 1 },
        {
            preserveState: true,
            preserveScroll: true,
            onFinish: () => {
                isLoadingMore.value = false;
            },
        }
    );
};

// Group dates by month for display
const datesByMonth = computed(() => {
    const groups = {};

    sortedDates.value.forEach(date => {
        const [year, month] = date.split('-');
        const monthKey = `${year}-${month}`;

        if (!groups[monthKey]) {
            const dateObj = new Date(parseInt(year), parseInt(month) - 1, 1);
            const monthName = dateObj.toLocaleDateString('es', { month: 'long', year: 'numeric' });
            groups[monthKey] = {
                name: monthName.charAt(0).toUpperCase() + monthName.slice(1),
                dates: []
            };
        }

        groups[monthKey].dates.push(date);
    });

    return groups;
});

// Calculate stats for today
const todayStats = computed(() => {
    const today = new Date();
    const year = today.getFullYear();
    const month = String(today.getMonth() + 1).padStart(2, '0');
    const day = String(today.getDate()).padStart(2, '0');
    const todayDate = `${year}-${month}-${day}`;

    const todayChores = props.choreMatrix[todayDate];
    if (!todayChores) {
        return { completed: 0, total: 0, percentage: 0 };
    }

    let completed = 0;
    let total = 0;

    Object.values(todayChores).forEach(chore => {
        if (chore) {
            total++;
            if (chore.is_completed) completed++;
        }
    });

    return {
        completed,
        total,
        percentage: total > 0 ? Math.round((completed / total) * 100) : 0
    };
});

</script>

<template>
    <AppLayout title="Quehaceres">
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Quehaceres Diarios
                </h2>
                <Button
                    icon="pi pi-refresh"
                    rounded
                    severity="success"
                    @click="createToday"
                    v-tooltip.left="'Crear quehaceres de hoy'"
                    class="animate-pulse"
                />
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-10xl mx-auto sm:px-6 lg:px-8">
                <!-- Stats Card -->
                <Card class="mb-6">
                    <template #content>
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="font-semibold text-lg">Progreso de Hoy</h3>
                                <p class="text-sm text-gray-600">
                                    {{ todayStats.completed }} de {{ todayStats.total }} completados
                                </p>
                            </div>
                            <div class="text-4xl font-bold text-indigo-600">
                                {{ todayStats.percentage }}%
                            </div>
                        </div>
                    </template>
                </Card>

                <!-- Add Chore Form -->
                <Card class="mb-6">
                    <template #content>
                        <form @submit.prevent="addChore" class="flex gap-3">
                            <InputText
                                v-model="newChoreTitle"
                                placeholder="Nuevo quehacer diario..."
                                class="flex-1"
                                autofocus
                            />
                            <Button
                                type="submit"
                                icon="pi pi-plus"
                                label="Agregar"
                                :disabled="!newChoreTitle.trim()"
                            />
                        </form>
                        <p class="text-xs text-gray-500 mt-2">
                            💡 Usa el botón ↻ arriba para crear los quehaceres de hoy
                        </p>
                    </template>
                </Card>

                <!-- Chores Table -->
                <Card>
                    <template #content>
                        <div class="overflow-auto max-h-[600px]">
                            <table class="w-full border-collapse">
                                <thead class="sticky top-0 z-20">
                                    <tr>
                                        <th class="border border-gray-300 bg-gray-50 px-4 py-3 text-left font-semibold text-gray-700 sticky left-0 z-30 min-w-[120px]">
                                            Fecha
                                        </th>
                                        <th
                                            v-for="title in templates"
                                            :key="title"
                                            class="border border-gray-300 bg-gray-50 px-4 py-3 text-center font-semibold text-gray-700 min-w-[120px]"
                                        >
                                            <div class="-mx-2 -my-2 flex items-center">
                                                <span class="flex-1 text-xs">{{ title }}</span>
                                                <!-- <Button
                                                    icon="pi pi-trash"
                                                    severity="danger"
                                                    text
                                                    rounded
                                                    size="small"
                                                    @click="deleteTemplate(title)"
                                                    v-tooltip.top="'Eliminar'"
                                                /> -->
                                            </div>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template v-if="templates.length === 0">
                                        <tr>
                                            <td colspan="100" class="border border-gray-300 px-4 py-12 text-center text-gray-400">
                                                <i class="pi pi-inbox text-4xl mb-2 block"></i>
                                                <p>No hay quehaceres configurados</p>
                                                <p class="text-sm mt-1">Agrega un quehacer arriba para comenzar</p>
                                            </td>
                                        </tr>
                                    </template>

                                    <template v-else>
                                        <template v-for="(monthData, monthKey) in datesByMonth" :key="monthKey">
                                            <!-- Month separator -->
                                            <tr>
                                                <td colspan="100" class="border-t-4 border-indigo-400 bg-indigo-100 px-4 py-2">
                                                    <div class="font-bold text-indigo-700 text-center">
                                                        {{ monthData.name }}
                                                    </div>
                                                </td>
                                            </tr>

                                            <!-- Dates in this month -->
                                            <tr
                                                v-for="date in monthData.dates"
                                                :key="date"
                                                class="hover:bg-gray-50"
                                                :class="isToday(date) ? 'bg-indigo-50' : ''"
                                            >
                                                <td
                                                    class="border border-gray-300 px-4 py-3 font-medium sticky left-0 bg-white"
                                                    :class="isToday(date) ? 'bg-indigo-50 text-indigo-700' : 'text-gray-800'"
                                                >
                                                    <div>
                                                        <div class="font-semibold">{{ formatDate(date) }}</div>
                                                        <div class="text-xs text-gray-500">{{ date }}</div>
                                                    </div>
                                                </td>
                                                <td
                                                    v-for="title in templates"
                                                    :key="title"
                                                    class="border border-gray-300 px-4 py-3 text-center"
                                                    :class="isToday(date) ? 'bg-indigo-50' : ''"
                                                >
                                                    <Checkbox
                                                        v-if="choreMatrix[date] && choreMatrix[date][title]"
                                                        :modelValue="choreMatrix[date][title].is_completed"
                                                        @update:modelValue="toggleChore(choreMatrix[date][title].id)"
                                                        :binary="true"
                                                        class="mx-auto"
                                                    />
                                                    <span v-else class="text-gray-300">—</span>
                                                </td>
                                            </tr>
                                        </template>

                                        <!-- Load more button -->
                                        <tr v-if="hasMore">
                                            <td colspan="100" class="border border-gray-300 px-4 py-6 text-center">
                                                <Button
                                                    :loading="isLoadingMore"
                                                    icon="pi pi-calendar-minus"
                                                    label="Ver mes anterior"
                                                    @click="loadPreviousMonth"
                                                    outlined
                                                    severity="secondary"
                                                />
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </template>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
/* Sticky elements */
.sticky {
    position: sticky;
}

table {
    border-spacing: 0;
}

/* Custom scrollbar and slower scroll */
.overflow-auto {
    scroll-behavior: auto;
    overscroll-behavior: contain;
}

.overflow-auto::-webkit-scrollbar {
    width: 14px;
    height: 14px;
}

.overflow-auto::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 10px;
}

.overflow-auto::-webkit-scrollbar-thumb {
    background: #888;
    border-radius: 10px;
}

.overflow-auto::-webkit-scrollbar-thumb:hover {
    background: #555;
}

/* Slower scrolling */
@media (prefers-reduced-motion: no-preference) {
    .overflow-auto {
        scroll-snap-type: y proximity;
    }
}
</style>
