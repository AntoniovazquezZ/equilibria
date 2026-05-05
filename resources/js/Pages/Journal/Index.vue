<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { ref, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import Card from 'primevue/card';
import Button from 'primevue/button';
import Dialog from 'primevue/dialog';
import InputText from 'primevue/inputtext';
import Textarea from 'primevue/textarea';
import Calendar from 'primevue/calendar';
import Dropdown from 'primevue/dropdown';
import Chip from 'primevue/chip';
import Chips from 'primevue/chips';
import Tag from 'primevue/tag';

const props = defineProps({
    entries: Array,
    daysWithEntries: Array,
    allTags: Array,
    stats: Object,
});

// Dialog state
const showDialog = ref(false);
const editingEntry = ref(null);

// Form data
const form = ref({
    title: '',
    content: '',
    entry_date: new Date(),
    mood: null,
    tags: [],
});

// Mood options
const moods = [
    { label: '😊 Feliz', value: 'happy', icon: '😊', color: 'bg-yellow-100 text-yellow-800' },
    { label: '😢 Triste', value: 'sad', icon: '😢', color: 'bg-blue-100 text-blue-800' },
    { label: '😐 Neutral', value: 'neutral', icon: '😐', color: 'bg-gray-100 text-gray-800' },
    { label: '🤩 Emocionado', value: 'excited', icon: '🤩', color: 'bg-pink-100 text-pink-800' },
    { label: '😰 Ansioso', value: 'anxious', icon: '😰', color: 'bg-orange-100 text-orange-800' },
    { label: '🙏 Agradecido', value: 'grateful', icon: '🙏', color: 'bg-green-100 text-green-800' },
    { label: '😠 Enojado', value: 'angry', icon: '😠', color: 'bg-red-100 text-red-800' },
    { label: '😌 Tranquilo', value: 'peaceful', icon: '😌', color: 'bg-teal-100 text-teal-800' },
    { label: '⚡ Energético', value: 'energetic', icon: '⚡', color: 'bg-purple-100 text-purple-800' },
    { label: '😴 Cansado', value: 'tired', icon: '😴', color: 'bg-indigo-100 text-indigo-800' },
];

// Filters
const selectedMoodFilter = ref(null);
const selectedTagFilter = ref(null);
const showFavoritesOnly = ref(false);

// Filtered entries
const filteredEntries = computed(() => {
    let result = props.entries;

    if (selectedMoodFilter.value) {
        result = result.filter(entry => entry.mood === selectedMoodFilter.value);
    }

    if (selectedTagFilter.value) {
        result = result.filter(entry =>
            entry.tags && entry.tags.includes(selectedTagFilter.value)
        );
    }

    if (showFavoritesOnly.value) {
        result = result.filter(entry => entry.is_favorite);
    }

    return result;
});

// Get mood info
const getMoodInfo = (moodValue) => {
    return moods.find(m => m.value === moodValue) || null;
};

// Open dialog for new entry
const openNewEntry = () => {
    editingEntry.value = null;
    form.value = {
        title: '',
        content: '',
        entry_date: new Date(),
        mood: null,
        tags: [],
    };
    showDialog.value = true;
};

// Open dialog for editing entry
const openEditEntry = (entry) => {
    editingEntry.value = entry;
    form.value = {
        title: entry.title || '',
        content: entry.content,
        entry_date: new Date(entry.entry_date),
        mood: entry.mood,
        tags: entry.tags || [],
    };
    showDialog.value = true;
};

// Save entry
const saveEntry = () => {
    const data = {
        title: form.value.title,
        content: form.value.content,
        entry_date: form.value.entry_date.toISOString().split('T')[0],
        mood: form.value.mood,
        tags: form.value.tags,
    };

    if (editingEntry.value) {
        router.put(`/journal/${editingEntry.value.id}`, data, {
            preserveState: true,
            preserveScroll: true,
            onSuccess: () => {
                showDialog.value = false;
            },
        });
    } else {
        router.post('/journal', data, {
            preserveState: true,
            preserveScroll: true,
            onSuccess: () => {
                showDialog.value = false;
            },
        });
    }
};

// Toggle favorite
const toggleFavorite = (entryId) => {
    router.post(`/journal/${entryId}/favorite`, {}, {
        preserveState: true,
        preserveScroll: true,
    });
};

// Delete entry
const deleteEntry = (entryId) => {
    if (confirm('¿Estás seguro de que deseas eliminar esta entrada?')) {
        router.delete(`/journal/${entryId}`, {
            preserveState: true,
            preserveScroll: true,
        });
    }
};

// Format date for display
const formatDate = (dateString) => {
    const date = new Date(dateString);
    const today = new Date();
    const yesterday = new Date(today);
    yesterday.setDate(yesterday.getDate() - 1);

    if (date.toDateString() === today.toDateString()) {
        return 'Hoy';
    } else if (date.toDateString() === yesterday.toDateString()) {
        return 'Ayer';
    } else {
        return date.toLocaleDateString('es-MX', {
            weekday: 'long',
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        });
    }
};

// Date template for calendar (highlight days with entries)
const dateTemplate = (date) => {
    const dateString = `${date.year}-${String(date.month + 1).padStart(2, '0')}-${String(date.day).padStart(2, '0')}`;
    const hasEntry = props.daysWithEntries.includes(dateString);

    return {
        style: hasEntry ? 'background-color: #dbeafe; font-weight: bold; border-radius: 50%;' : '',
    };
};
</script>

<template>
    <AppLayout title="Diario">
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Mi Diario Personal
                </h2>
                <Button
                    icon="pi pi-plus"
                    label="Nueva Entrada"
                    @click="openNewEntry"
                    severity="primary"
                />
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- Left Sidebar - Stats & Calendar -->
                    <div class="space-y-6">
                        <!-- Stats Cards -->
                        <Card>
                            <template #content>
                                <div class="space-y-4">
                                    <div class="text-center p-4 bg-gradient-to-r from-indigo-50 to-purple-50 rounded-lg">
                                        <div class="text-3xl font-bold text-indigo-600">
                                            {{ stats.current_streak }}
                                        </div>
                                        <div class="text-sm text-gray-600 mt-1">
                                            🔥 Racha de días
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-3 gap-2 text-center">
                                        <div class="p-3 bg-blue-50 rounded-lg">
                                            <div class="text-xl font-semibold text-blue-600">
                                                {{ stats.total_entries }}
                                            </div>
                                            <div class="text-xs text-gray-600 mt-1">Total</div>
                                        </div>
                                        <div class="p-3 bg-green-50 rounded-lg">
                                            <div class="text-xl font-semibold text-green-600">
                                                {{ stats.this_month }}
                                            </div>
                                            <div class="text-xs text-gray-600 mt-1">Este mes</div>
                                        </div>
                                        <div class="p-3 bg-pink-50 rounded-lg">
                                            <div class="text-xl font-semibold text-pink-600">
                                                {{ stats.favorite_count }}
                                            </div>
                                            <div class="text-xs text-gray-600 mt-1">Favoritos</div>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </Card>

                        <!-- Calendar -->
                        <Card>
                            <template #title>
                                <div class="flex items-center gap-2 text-base">
                                    <i class="pi pi-calendar"></i>
                                    <span>Calendario</span>
                                </div>
                            </template>
                            <template #content>
                                <Calendar
                                    inline
                                    :dateTemplate="dateTemplate"
                                />
                                <p class="text-xs text-gray-500 mt-3 text-center">
                                    Los días resaltados tienen entradas
                                </p>
                            </template>
                        </Card>

                        <!-- Filters -->
                        <Card>
                            <template #title>
                                <div class="flex items-center gap-2 text-base">
                                    <i class="pi pi-filter"></i>
                                    <span>Filtros</span>
                                </div>
                            </template>
                            <template #content>
                                <div class="space-y-4">
                                    <!-- Mood filter -->
                                    <div>
                                        <label class="text-sm font-medium text-gray-700 mb-2 block">
                                            Estado de ánimo
                                        </label>
                                        <Dropdown
                                            v-model="selectedMoodFilter"
                                            :options="moods"
                                            optionLabel="label"
                                            optionValue="value"
                                            placeholder="Todos"
                                            :showClear="true"
                                            class="w-full"
                                        />
                                    </div>

                                    <!-- Tag filter -->
                                    <div v-if="allTags.length > 0">
                                        <label class="text-sm font-medium text-gray-700 mb-2 block">
                                            Etiqueta
                                        </label>
                                        <Dropdown
                                            v-model="selectedTagFilter"
                                            :options="allTags"
                                            placeholder="Todas"
                                            :showClear="true"
                                            class="w-full"
                                        />
                                    </div>

                                    <!-- Favorites filter -->
                                    <div class="flex items-center gap-2">
                                        <input
                                            type="checkbox"
                                            id="favorites"
                                            v-model="showFavoritesOnly"
                                            class="rounded"
                                        />
                                        <label for="favorites" class="text-sm text-gray-700 cursor-pointer">
                                            Solo favoritos
                                        </label>
                                    </div>
                                </div>
                            </template>
                        </Card>
                    </div>

                    <!-- Main Content - Timeline -->
                    <div class="lg:col-span-2">
                        <Card>
                            <template #title>
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-2">
                                        <i class="pi pi-book"></i>
                                        <span>Entradas</span>
                                    </div>
                                    <span class="text-sm font-normal text-gray-500">
                                        {{ filteredEntries.length }} entradas
                                    </span>
                                </div>
                            </template>
                            <template #content>
                                <!-- Timeline -->
                                <div v-if="filteredEntries.length > 0" class="space-y-6">
                                    <div
                                        v-for="entry in filteredEntries"
                                        :key="entry.id"
                                        class="border-l-4 pl-4 py-4 hover:bg-gray-50 transition-colors rounded-r-lg"
                                        :class="entry.is_favorite ? 'border-pink-400' : 'border-gray-300'"
                                    >
                                        <!-- Header -->
                                        <div class="flex items-start justify-between mb-2">
                                            <div class="flex-1">
                                                <div class="flex items-center gap-2 mb-1">
                                                    <h3 v-if="entry.title" class="font-semibold text-lg text-gray-800">
                                                        {{ entry.title }}
                                                    </h3>
                                                    <Tag
                                                        v-if="entry.mood"
                                                        :class="getMoodInfo(entry.mood)?.color"
                                                        :value="getMoodInfo(entry.mood)?.icon"
                                                    />
                                                </div>
                                                <div class="text-sm text-gray-500">
                                                    {{ formatDate(entry.entry_date) }}
                                                </div>
                                            </div>

                                            <!-- Actions -->
                                            <div class="flex gap-1">
                                                <Button
                                                    :icon="entry.is_favorite ? 'pi pi-heart-fill' : 'pi pi-heart'"
                                                    :severity="entry.is_favorite ? 'danger' : 'secondary'"
                                                    text
                                                    rounded
                                                    size="small"
                                                    @click="toggleFavorite(entry.id)"
                                                    v-tooltip.top="'Favorito'"
                                                />
                                                <Button
                                                    icon="pi pi-pencil"
                                                    severity="secondary"
                                                    text
                                                    rounded
                                                    size="small"
                                                    @click="openEditEntry(entry)"
                                                    v-tooltip.top="'Editar'"
                                                />
                                                <Button
                                                    icon="pi pi-trash"
                                                    severity="danger"
                                                    text
                                                    rounded
                                                    size="small"
                                                    @click="deleteEntry(entry.id)"
                                                    v-tooltip.top="'Eliminar'"
                                                />
                                            </div>
                                        </div>

                                        <!-- Content -->
                                        <p class="text-gray-700 whitespace-pre-wrap mb-3">
                                            {{ entry.content }}
                                        </p>

                                        <!-- Tags -->
                                        <div v-if="entry.tags && entry.tags.length > 0" class="flex flex-wrap gap-2">
                                            <Chip
                                                v-for="tag in entry.tags"
                                                :key="tag"
                                                :label="tag"
                                                class="text-xs"
                                            />
                                        </div>
                                    </div>
                                </div>

                                <!-- Empty state -->
                                <div v-else class="text-center py-12 text-gray-400">
                                    <i class="pi pi-book text-6xl mb-4"></i>
                                    <p class="text-lg">No hay entradas para mostrar</p>
                                    <p class="text-sm mt-2">Comienza a escribir tu diario hoy</p>
                                    <Button
                                        label="Nueva Entrada"
                                        icon="pi pi-plus"
                                        @click="openNewEntry"
                                        class="mt-4"
                                    />
                                </div>
                            </template>
                        </Card>
                    </div>
                </div>
            </div>
        </div>

        <!-- Entry Dialog -->
        <Dialog
            v-model:visible="showDialog"
            :header="editingEntry ? 'Editar Entrada' : 'Nueva Entrada'"
            :modal="true"
            :closable="true"
            :style="{ width: '50vw' }"
            :breakpoints="{ '960px': '75vw', '640px': '95vw' }"
        >
            <div class="space-y-4 pt-4">
                <!-- Title -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Título (opcional)
                    </label>
                    <InputText
                        v-model="form.title"
                        placeholder="Título de tu entrada..."
                        class="w-full"
                    />
                </div>

                <!-- Date -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Fecha *
                    </label>
                    <Calendar
                        v-model="form.entry_date"
                        dateFormat="dd/mm/yy"
                        :showIcon="true"
                        class="w-full"
                    />
                </div>

                <!-- Mood -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        ¿Cómo te sientes?
                    </label>
                    <Dropdown
                        v-model="form.mood"
                        :options="moods"
                        optionLabel="label"
                        optionValue="value"
                        placeholder="Selecciona tu estado de ánimo"
                        :showClear="true"
                        class="w-full"
                    />
                </div>

                <!-- Content -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Contenido *
                    </label>
                    <Textarea
                        v-model="form.content"
                        rows="10"
                        placeholder="Escribe lo que piensas, sientes o quieres recordar..."
                        class="w-full"
                    />
                </div>

                <!-- Tags -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Etiquetas
                    </label>
                    <Chips
                        v-model="form.tags"
                        separator=","
                        placeholder="Escribe y presiona Enter"
                        class="w-full"
                    />
                    <p class="text-xs text-gray-500 mt-1">
                        Presiona Enter o coma para agregar etiquetas
                    </p>
                </div>
            </div>

            <template #footer>
                <div class="flex justify-end gap-2">
                    <Button
                        label="Cancelar"
                        icon="pi pi-times"
                        @click="showDialog = false"
                        severity="secondary"
                        text
                    />
                    <Button
                        label="Guardar"
                        icon="pi pi-check"
                        @click="saveEntry"
                        :disabled="!form.content"
                    />
                </div>
            </template>
        </Dialog>
    </AppLayout>
</template>
