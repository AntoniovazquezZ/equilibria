<template>
    <AppLayout title="Búsqueda de Nichos">
        <div class="p-4 md:p-6 max-w-screen-2xl mx-auto">

            <!-- Header -->
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h1 class="text-2xl font-bold text-white">Búsqueda de Nichos</h1>
                    <p class="text-gray-400 text-sm mt-1">Encuentra videos virales y analiza nichos rentables</p>
                </div>
                <div class="flex items-center gap-3">
                    <!-- Quota indicator -->
                    <div class="text-xs px-3 py-1.5 rounded-full" :class="quotaColor">
                        <i class="pi pi-chart-bar mr-1"></i>
                        {{ remainingQuota.toLocaleString() }} unidades restantes
                    </div>
                    <!-- Saved panels dropdown -->
                    <div class="relative" v-if="panels.length > 0">
                        <Button
                            icon="pi pi-bookmark"
                            label="Paneles"
                            severity="secondary"
                            size="small"
                            @click="showPanelsMenu = !showPanelsMenu"
                        />
                        <div
                            v-if="showPanelsMenu"
                            class="absolute right-0 top-full mt-1 w-72 bg-gray-800 border border-gray-700 rounded-lg shadow-xl z-50"
                        >
                            <div class="p-2">
                                <div
                                    v-for="panel in panels"
                                    :key="panel.id"
                                    class="flex items-center justify-between px-3 py-2 rounded-md hover:bg-gray-700 cursor-pointer group"
                                    @click="loadPanel(panel)"
                                >
                                    <div>
                                        <div class="text-sm font-medium text-white">{{ panel.name }}</div>
                                        <div class="text-xs text-gray-400">{{ panel.keywords.slice(0, 3).join(', ') }}{{ panel.keywords.length > 3 ? '...' : '' }}</div>
                                    </div>
                                    <button
                                        class="opacity-0 group-hover:opacity-100 text-red-400 hover:text-red-300 p-1"
                                        @click.stop="deletePanel(panel.id)"
                                    >
                                        <i class="pi pi-trash text-xs"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section 1: AI Search Bar -->
            <div class="bg-gray-800 border border-gray-700 rounded-xl p-4 mb-4">
                <div class="flex gap-3 mb-3">
                    <Textarea
                        v-model="aiPrompt"
                        :rows="2"
                        class="flex-1 !bg-gray-900 !border-gray-600 !text-white resize-none"
                        placeholder="Describe qué tipo de contenido buscas... ej: 'Palabras clave en inglés para encontrar ideas faceless de historias emotivas'"
                        @keydown.enter.ctrl="generateKeywords"
                    />
                    <Button
                        label="Generar Keywords"
                        icon="pi pi-sparkles"
                        :loading="generatingKeywords"
                        :disabled="!aiPrompt.trim()"
                        @click="generateKeywords"
                        class="shrink-0 self-start"
                    />
                </div>

                <!-- Keywords chips -->
                <div v-if="keywords.length > 0" class="flex flex-wrap gap-2 mb-3">
                    <div
                        v-for="(kw, idx) in keywords"
                        :key="idx"
                        class="flex items-center gap-1.5 bg-blue-600/20 border border-blue-500/40 text-blue-300 rounded-full px-3 py-1 text-sm"
                    >
                        <span>{{ kw }}</span>
                        <button @click="removeKeyword(idx)" class="hover:text-red-400 transition-colors">
                            <i class="pi pi-times text-xs"></i>
                        </button>
                    </div>
                    <!-- Add keyword input -->
                    <div class="flex items-center gap-1">
                        <input
                            v-model="newKeyword"
                            type="text"
                            placeholder="+ agregar keyword"
                            class="bg-transparent border border-dashed border-gray-600 text-gray-400 rounded-full px-3 py-1 text-sm focus:outline-none focus:border-blue-500 focus:text-white w-36"
                            @keydown.enter="addKeyword"
                        />
                    </div>
                </div>

                <!-- Search row -->
                <div class="flex items-center gap-3">
                    <Button
                        label="Buscar"
                        icon="pi pi-search"
                        :loading="searching"
                        :disabled="keywords.length === 0"
                        @click="performSearch"
                        severity="success"
                    />
                    <Button
                        icon="pi pi-sliders-h"
                        label="Filtros"
                        severity="secondary"
                        @click="showFilters = true"
                        :badge="activeFilterCount > 0 ? String(activeFilterCount) : null"
                    />
                    <Button
                        v-if="keywords.length > 0"
                        icon="pi pi-save"
                        label="Guardar Panel"
                        severity="secondary"
                        @click="showSavePanel = true"
                    />
                    <span v-if="searchResults.length > 0" class="text-gray-400 text-sm ml-auto">
                        {{ searchResults.length }} videos encontrados
                    </span>
                </div>
            </div>

            <!-- Section 2: Results Grid -->
            <div v-if="searching" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                <div v-for="n in 8" :key="n" class="bg-gray-800 rounded-xl overflow-hidden animate-pulse">
                    <div class="h-40 bg-gray-700"></div>
                    <div class="p-3 space-y-2">
                        <div class="h-4 bg-gray-700 rounded w-3/4"></div>
                        <div class="h-3 bg-gray-700 rounded w-1/2"></div>
                        <div class="h-3 bg-gray-700 rounded w-2/3"></div>
                    </div>
                </div>
            </div>

            <div
                v-else-if="searchResults.length > 0"
                class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4"
            >
                <div
                    v-for="video in visibleResults"
                    :key="video.youtube_video_id"
                    v-show="!isBlocked(video.youtube_video_id)"
                    class="bg-gray-800 border border-gray-700 rounded-xl overflow-hidden hover:border-gray-500 transition-colors group"
                >
                    <!-- Thumbnail -->
                    <div class="relative">
                        <img
                            :src="video.thumbnail_url"
                            :alt="video.title"
                            class="w-full aspect-video object-cover"
                            loading="lazy"
                        />
                        <!-- Duration badge -->
                        <span class="absolute bottom-1.5 right-1.5 bg-black/80 text-white text-xs px-1.5 py-0.5 rounded font-mono">
                            {{ formatDuration(video.duration_seconds) }}
                        </span>
                        <!-- Shorts badge -->
                        <span v-if="isShort(video.duration_seconds)" class="absolute top-1.5 left-1.5 bg-red-600 text-white text-xs px-1.5 py-0.5 rounded font-bold">
                            SHORT
                        </span>
                        <!-- Block button -->
                        <button
                            class="absolute top-1.5 right-1.5 opacity-0 group-hover:opacity-100 bg-black/60 hover:bg-black/80 text-gray-300 hover:text-red-400 p-1 rounded transition-all"
                            title="Ocultar video"
                            @click="blockVideo(video.youtube_video_id)"
                        >
                            <i class="pi pi-eye-slash text-xs"></i>
                        </button>
                    </div>

                    <!-- Card body -->
                    <div class="p-3">
                        <!-- Title -->
                        <h3 class="text-white text-sm font-medium line-clamp-2 mb-1.5 leading-snug">
                            {{ video.title }}
                        </h3>

                        <!-- Channel -->
                        <p class="text-gray-400 text-xs mb-2 truncate">
                            {{ video.channel_title }}
                            <span v-if="video.channel_subscribers" class="text-gray-500">
                                · {{ formatNumber(video.channel_subscribers) }} subs
                            </span>
                        </p>

                        <!-- Stats row -->
                        <div class="flex items-center gap-2 text-xs text-gray-400 mb-2">
                            <span><i class="pi pi-eye mr-0.5"></i>{{ formatNumber(video.view_count) }}</span>
                            <span class="text-gray-600">·</span>
                            <span>{{ formatRelativeTime(video.published_at) }}</span>
                        </div>

                        <!-- Metrics -->
                        <div class="grid grid-cols-2 gap-1.5 mb-3">
                            <div class="bg-gray-900 rounded-lg px-2 py-1.5">
                                <div class="text-gray-500 text-xs">Velocidad</div>
                                <div class="text-blue-400 font-semibold text-sm">
                                    ↗ {{ formatVelocity(video.velocity) }}
                                </div>
                            </div>
                            <div class="rounded-lg px-2 py-1.5" :class="video.outlier >= 10 ? 'bg-orange-900/40 border border-orange-700/50' : 'bg-gray-900'">
                                <div class="text-gray-500 text-xs">Outlier</div>
                                <div class="font-semibold text-sm" :class="video.outlier >= 10 ? 'text-orange-400' : 'text-gray-300'">
                                    🔥 {{ formatOutlier(video.outlier) }}
                                </div>
                            </div>
                        </div>

                        <!-- Actions -->
                        <Button
                            label="Ver Estadísticas"
                            icon="pi pi-chart-line"
                            size="small"
                            severity="secondary"
                            class="w-full !text-xs"
                            @click="openVideoStats(video)"
                        />
                    </div>
                </div>
            </div>

            <!-- Load more -->
            <div v-if="searchResults.length > visibleCount && !searching" class="mt-6 text-center">
                <Button
                    label="Cargar más resultados"
                    icon="pi pi-chevron-down"
                    severity="secondary"
                    @click="loadMore"
                />
            </div>

            <!-- Empty state -->
            <div v-else-if="!searching && searchResults.length === 0 && hasSearched" class="text-center py-16">
                <i class="pi pi-search text-4xl text-gray-600 mb-3"></i>
                <p class="text-gray-400">No se encontraron videos con los filtros aplicados</p>
            </div>

            <!-- Initial state -->
            <div v-else-if="!searching && searchResults.length === 0 && !hasSearched" class="text-center py-16">
                <i class="pi pi-youtube text-5xl text-gray-700 mb-4"></i>
                <p class="text-gray-500 text-lg">Describe qué tipo de nicho buscas y genera keywords para empezar</p>
            </div>
        </div>

        <!-- ===== FILTERS DIALOG ===== -->
        <Dialog
            v-model:visible="showFilters"
            header="Filtros de búsqueda"
            modal
            :style="{ width: '520px' }"
            class="!bg-gray-800"
        >
            <div class="space-y-5 py-2">
                <!-- Min/Max views -->
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-2">Visualizaciones</label>
                    <div class="flex gap-3">
                        <div class="flex-1">
                            <label class="text-xs text-gray-500 mb-1 block">Mínimas</label>
                            <InputNumber
                                v-model="filters.min_views"
                                :min="0"
                                :max="50000000"
                                class="w-full"
                                placeholder="0"
                            />
                        </div>
                        <div class="flex-1">
                            <label class="text-xs text-gray-500 mb-1 block">Máximas</label>
                            <InputNumber
                                v-model="filters.max_views"
                                :min="0"
                                :max="5000000000"
                                class="w-full"
                                placeholder="Sin límite"
                            />
                        </div>
                    </div>
                </div>

                <!-- Channel size -->
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-2">Tamaño del canal (suscriptores)</label>
                    <div class="flex gap-3">
                        <div class="flex-1">
                            <label class="text-xs text-gray-500 mb-1 block">Mínimo</label>
                            <InputNumber
                                v-model="filters.min_channel_size"
                                :min="0"
                                class="w-full"
                                placeholder="0"
                            />
                        </div>
                        <div class="flex-1">
                            <label class="text-xs text-gray-500 mb-1 block">Máximo</label>
                            <InputNumber
                                v-model="filters.max_channel_size"
                                :min="0"
                                class="w-full"
                                placeholder="Sin límite"
                            />
                        </div>
                    </div>
                </div>

                <!-- Video type -->
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-2">Tipo de video</label>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="type in videoTypes"
                            :key="type.value"
                            @click="filters.video_type = type.value"
                            class="px-3 py-1.5 rounded-full text-sm border transition-colors"
                            :class="filters.video_type === type.value
                                ? 'bg-blue-600 border-blue-500 text-white'
                                : 'bg-gray-700 border-gray-600 text-gray-300 hover:border-gray-500'"
                        >
                            {{ type.label }}
                        </button>
                    </div>
                </div>

                <!-- Language -->
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-2">Idioma</label>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="lang in languages"
                            :key="lang.value"
                            @click="filters.language = lang.value"
                            class="px-3 py-1.5 rounded-full text-sm border transition-colors"
                            :class="filters.language === lang.value
                                ? 'bg-blue-600 border-blue-500 text-white'
                                : 'bg-gray-700 border-gray-600 text-gray-300 hover:border-gray-500'"
                        >
                            {{ lang.label }}
                        </button>
                    </div>
                </div>

                <!-- Date range -->
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-2">Fecha de publicación</label>
                    <div class="flex gap-3">
                        <div class="flex-1">
                            <label class="text-xs text-gray-500 mb-1 block">Desde</label>
                            <DatePicker
                                v-model="filters.published_after"
                                class="w-full"
                                dateFormat="yy-mm-dd"
                                placeholder="Fecha inicio"
                                showButtonBar
                            />
                        </div>
                        <div class="flex-1">
                            <label class="text-xs text-gray-500 mb-1 block">Hasta</label>
                            <DatePicker
                                v-model="filters.published_before"
                                class="w-full"
                                dateFormat="yy-mm-dd"
                                placeholder="Fecha fin"
                                showButtonBar
                            />
                        </div>
                    </div>
                </div>

                <!-- Order by -->
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-2">Ordenar por</label>
                    <Select
                        v-model="filters.order"
                        :options="orderOptions"
                        optionLabel="label"
                        optionValue="value"
                        class="w-full"
                    />
                </div>
            </div>

            <template #footer>
                <div class="flex gap-2 justify-between">
                    <Button label="Resetear Todo" severity="danger" text @click="resetFilters" />
                    <div class="flex gap-2">
                        <Button label="Cancelar" severity="secondary" @click="showFilters = false" />
                        <Button label="Aplicar Filtros" icon="pi pi-check" @click="applyFilters" />
                    </div>
                </div>
            </template>
        </Dialog>

        <!-- ===== SAVE PANEL DIALOG ===== -->
        <Dialog
            v-model:visible="showSavePanel"
            header="Guardar Panel"
            modal
            :style="{ width: '400px' }"
        >
            <div class="py-2">
                <label class="block text-sm font-medium text-gray-300 mb-2">Nombre del panel</label>
                <InputText
                    v-model="panelName"
                    class="w-full"
                    placeholder="ej: Historias Emotivas EN"
                    @keydown.enter="savePanel"
                />
            </div>
            <template #footer>
                <Button label="Cancelar" severity="secondary" @click="showSavePanel = false" />
                <Button label="Guardar" icon="pi pi-save" :disabled="!panelName.trim()" @click="savePanel" />
            </template>
        </Dialog>

        <!-- ===== VIDEO STATS MODAL ===== -->
        <Dialog
            v-model:visible="showVideoStats"
            :header="selectedVideo?.title"
            modal
            :style="{ width: '700px', maxWidth: '95vw' }"
            :maximizable="true"
        >
            <div v-if="loadingVideoStats" class="py-12 text-center">
                <i class="pi pi-spin pi-spinner text-3xl text-blue-400"></i>
                <p class="text-gray-400 mt-3">Cargando estadísticas...</p>
            </div>

            <div v-else-if="videoStats" class="space-y-5">
                <!-- Channel info -->
                <p class="text-gray-400 text-sm">
                    <i class="pi pi-user mr-1"></i>{{ videoStats.channel_title }}
                    <a
                        :href="`https://www.youtube.com/watch?v=${videoStats.youtube_video_id}`"
                        target="_blank"
                        class="ml-3 text-blue-400 hover:text-blue-300"
                    >
                        <i class="pi pi-external-link mr-0.5 text-xs"></i>Ver en YouTube
                    </a>
                </p>

                <!-- 4 metric cards -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div class="bg-gray-800 rounded-xl p-3 text-center">
                        <div class="text-gray-400 text-xs mb-1">Visualizaciones</div>
                        <div class="text-white font-bold text-lg">{{ formatNumber(videoStats.view_count) }}</div>
                    </div>
                    <div class="bg-gray-800 rounded-xl p-3 text-center">
                        <div class="text-gray-400 text-xs mb-1">Velocidad</div>
                        <div class="text-blue-400 font-bold text-lg">{{ formatVelocity(videoStats.velocity) }}</div>
                    </div>
                    <div class="rounded-xl p-3 text-center" :class="videoStats.outlier >= 10 ? 'bg-orange-900/50 border border-orange-700/50' : 'bg-gray-800'">
                        <div class="text-gray-400 text-xs mb-1">Outlier</div>
                        <div class="font-bold text-lg" :class="videoStats.outlier >= 10 ? 'text-orange-400' : 'text-white'">
                            {{ formatOutlier(videoStats.outlier) }}
                        </div>
                    </div>
                    <div class="bg-gray-800 rounded-xl p-3 text-center">
                        <div class="text-gray-400 text-xs mb-1">Ranking canal</div>
                        <div class="text-green-400 font-bold text-lg">
                            #{{ videoStats.ranking?.position }}/{{ videoStats.ranking?.total }}
                        </div>
                    </div>
                </div>

                <!-- Channel video ranking -->
                <div v-if="videoStats.channel_data?.recent_videos?.length > 0">
                    <div class="flex items-center justify-between mb-2">
                        <h4 class="text-sm font-semibold text-gray-300">
                            Ranking: Comparativa con los últimos {{ videoStats.channel_data.recent_videos.length }} videos
                        </h4>
                        <button
                            @click="rankingNewest = !rankingNewest"
                            class="text-xs text-blue-400 hover:text-blue-300"
                        >
                            {{ rankingNewest ? '↑ Más reciente primero' : '↓ Más antiguo primero' }}
                        </button>
                    </div>
                    <div class="bg-gray-900 rounded-xl overflow-hidden max-h-72 overflow-y-auto">
                        <table class="w-full text-xs">
                            <thead class="sticky top-0 bg-gray-800">
                                <tr class="text-gray-400">
                                    <th class="text-left px-3 py-2">#</th>
                                    <th class="text-left px-3 py-2">Título</th>
                                    <th class="text-right px-3 py-2">Fecha</th>
                                    <th class="text-right px-3 py-2">Vistas</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="(vid, idx) in sortedChannelVideos"
                                    :key="vid.youtube_video_id"
                                    class="border-t border-gray-800"
                                    :class="vid.youtube_video_id === videoStats.youtube_video_id
                                        ? 'bg-blue-900/30 border-l-2 border-l-blue-500'
                                        : 'hover:bg-gray-800/50'"
                                >
                                    <td class="px-3 py-2 text-gray-500 font-mono">{{ idx + 1 }}</td>
                                    <td class="px-3 py-2">
                                        <span
                                            class="line-clamp-1"
                                            :class="vid.youtube_video_id === videoStats.youtube_video_id ? 'text-blue-300 font-medium' : 'text-gray-300'"
                                        >
                                            {{ vid.title }}
                                            <span v-if="vid.youtube_video_id === videoStats.youtube_video_id" class="ml-1 text-blue-400">(Este video)</span>
                                        </span>
                                    </td>
                                    <td class="px-3 py-2 text-right text-gray-500 whitespace-nowrap">
                                        {{ formatRelativeTime(vid.published_at) }}
                                    </td>
                                    <td class="px-3 py-2 text-right text-gray-300 font-medium whitespace-nowrap">
                                        {{ formatNumber(vid.view_count) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- AI Analyze button -->
                <div class="pt-2">
                    <Button
                        label="Analizar patrones virales con IA"
                        icon="pi pi-sparkles"
                        severity="secondary"
                        :loading="analyzing"
                        @click="analyzePatterns"
                        class="w-full"
                    />
                    <div v-if="viralAnalysis" class="mt-3 p-3 bg-gray-800 rounded-xl text-sm text-gray-300 whitespace-pre-line leading-relaxed">
                        {{ viralAnalysis }}
                    </div>
                </div>
            </div>

            <template #footer>
                <Button label="Cerrar" severity="secondary" @click="showVideoStats = false" />
            </template>
        </Dialog>

        <Toast />
    </AppLayout>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { useToast } from 'primevue/usetoast';
import axios from 'axios';
import { useNumberFormat } from '@/composables/useNumberFormat';

import Button from 'primevue/button';
import Dialog from 'primevue/dialog';
import InputText from 'primevue/inputtext';
import InputNumber from 'primevue/inputnumber';
import Textarea from 'primevue/textarea';
import Select from 'primevue/select';
import DatePicker from 'primevue/datepicker';
import Toast from 'primevue/toast';

const props = defineProps({
    savedPanels: { type: Array, default: () => [] },
    remainingQuota: { type: Number, default: 10000 },
});

const toast = useToast();
const { formatNumber, formatVelocity, formatOutlier, formatDuration, formatRelativeTime, isShort } = useNumberFormat();

// ---- State ----
const aiPrompt = ref('');
const keywords = ref([]);
const newKeyword = ref('');
const generatingKeywords = ref(false);
const searching = ref(false);
const hasSearched = ref(false);
const searchResults = ref([]);
const visibleCount = ref(20);
const panels = ref([...props.savedPanels]);
const showPanelsMenu = ref(false);
const showFilters = ref(false);
const showSavePanel = ref(false);
const panelName = ref('');
const remainingQuota = ref(props.remainingQuota);

// Video stats modal
const showVideoStats = ref(false);
const selectedVideo = ref(null);
const videoStats = ref(null);
const loadingVideoStats = ref(false);
const rankingNewest = ref(true);
const analyzing = ref(false);
const viralAnalysis = ref('');

// Blocked videos (localStorage)
const blockedIds = ref(new Set(JSON.parse(localStorage.getItem('niche_blocked_videos') || '[]')));

// Filters
const filters = ref({
    min_views: null,
    max_views: null,
    min_channel_size: null,
    max_channel_size: null,
    video_type: 'all',
    language: 'all',
    published_after: null,
    published_before: null,
    order: 'viewCount',
});

const videoTypes = [
    { label: 'Todos', value: 'all' },
    { label: 'Shorts', value: 'shorts' },
    { label: 'Normales', value: 'normal' },
    { label: 'Medianos (4-20m)', value: 'medium' },
    { label: 'Largos (>20m)', value: 'long' },
];

const languages = [
    { label: 'Todos', value: 'all' },
    { label: 'Inglés', value: 'en' },
    { label: 'Español', value: 'es' },
    { label: 'Alemán', value: 'de' },
    { label: 'Francés', value: 'fr' },
    { label: 'Portugués', value: 'pt' },
];

const orderOptions = [
    { label: 'Vistas', value: 'viewCount' },
    { label: 'Más recientes', value: 'date' },
    { label: 'Relevancia', value: 'relevance' },
];

// ---- Computed ----
const visibleResults = computed(() => searchResults.value.slice(0, visibleCount.value));

const activeFilterCount = computed(() => {
    let count = 0;
    if (filters.value.min_views) count++;
    if (filters.value.max_views) count++;
    if (filters.value.min_channel_size) count++;
    if (filters.value.max_channel_size) count++;
    if (filters.value.video_type !== 'all') count++;
    if (filters.value.language !== 'all') count++;
    if (filters.value.published_after) count++;
    if (filters.value.published_before) count++;
    return count;
});

const quotaColor = computed(() => {
    if (remainingQuota.value > 5000) return 'bg-green-900/40 text-green-400 border border-green-700/40';
    if (remainingQuota.value > 1000) return 'bg-yellow-900/40 text-yellow-400 border border-yellow-700/40';
    return 'bg-red-900/40 text-red-400 border border-red-700/40';
});

const sortedChannelVideos = computed(() => {
    const videos = videoStats.value?.channel_data?.recent_videos ?? [];
    const sorted = [...videos].sort((a, b) => {
        const da = new Date(a.published_at);
        const db = new Date(b.published_at);
        return rankingNewest.value ? db - da : da - db;
    });
    return sorted;
});

// ---- Methods ----
async function generateKeywords() {
    if (!aiPrompt.value.trim()) return;
    generatingKeywords.value = true;

    try {
        const { data } = await axios.post('/api/niche-search/keywords', {
            prompt: aiPrompt.value,
        });
        keywords.value = data.keywords;
        toast.add({ severity: 'success', summary: 'Keywords generadas', detail: `${data.keywords.length} keywords listas`, life: 3000 });
    } catch (err) {
        toast.add({ severity: 'error', summary: 'Error', detail: err.response?.data?.error || 'No se pudo generar keywords', life: 4000 });
    } finally {
        generatingKeywords.value = false;
    }
}

function addKeyword() {
    const kw = newKeyword.value.trim();
    if (kw && !keywords.value.includes(kw)) {
        keywords.value.push(kw);
    }
    newKeyword.value = '';
}

function removeKeyword(idx) {
    keywords.value.splice(idx, 1);
}

async function performSearch() {
    if (keywords.value.length === 0) return;
    searching.value = true;
    hasSearched.value = true;
    searchResults.value = [];
    visibleCount.value = 20;
    viralAnalysis.value = '';

    const activeFilters = buildActiveFilters();

    try {
        const { data } = await axios.post('/api/niche-search/search', {
            keywords: keywords.value,
            filters: activeFilters,
        });
        searchResults.value = data.videos;
        remainingQuota.value = data.remaining_quota;

        if (data.videos.length === 0) {
            toast.add({ severity: 'warn', summary: 'Sin resultados', detail: 'Prueba con otros filtros o keywords', life: 4000 });
        }
    } catch (err) {
        const msg = err.response?.data?.error || 'Error en la búsqueda';
        const severity = err.response?.status === 429 ? 'warn' : 'error';
        toast.add({ severity, summary: 'Error', detail: msg, life: 5000 });
    } finally {
        searching.value = false;
    }
}

function buildActiveFilters() {
    const f = { ...filters.value };
    if (f.published_after instanceof Date) {
        f.published_after = f.published_after.toISOString().split('T')[0];
    }
    if (f.published_before instanceof Date) {
        f.published_before = f.published_before.toISOString().split('T')[0];
    }
    // Remove nulls
    Object.keys(f).forEach(k => { if (f[k] === null || f[k] === '') delete f[k]; });
    return f;
}

function loadMore() {
    visibleCount.value += 20;
}

function applyFilters() {
    showFilters.value = false;
    if (hasSearched.value) {
        performSearch();
    }
}

function resetFilters() {
    filters.value = {
        min_views: null,
        max_views: null,
        min_channel_size: null,
        max_channel_size: null,
        video_type: 'all',
        language: 'all',
        published_after: null,
        published_before: null,
        order: 'viewCount',
    };
}

async function openVideoStats(video) {
    selectedVideo.value = video;
    videoStats.value = null;
    viralAnalysis.value = '';
    loadingVideoStats.value = true;
    showVideoStats.value = true;

    try {
        const { data } = await axios.get(`/api/niche-search/video/${video.youtube_video_id}`);
        videoStats.value = data;
    } catch (err) {
        toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudieron cargar las estadísticas', life: 3000 });
        showVideoStats.value = false;
    } finally {
        loadingVideoStats.value = false;
    }
}

async function analyzePatterns() {
    if (!videoStats.value) return;
    analyzing.value = true;
    viralAnalysis.value = '';

    const topVideos = searchResults.value.slice(0, 10);

    try {
        const { data } = await axios.post('/api/niche-search/analyze', {
            videos: topVideos,
        });
        viralAnalysis.value = data.analysis;
    } catch (err) {
        toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudo generar el análisis', life: 3000 });
    } finally {
        analyzing.value = false;
    }
}

async function savePanel() {
    if (!panelName.value.trim()) return;

    try {
        const { data } = await axios.post('/api/niche-search/panels', {
            name: panelName.value,
            keywords: keywords.value,
            filters: buildActiveFilters(),
        });
        panels.value.unshift(data);
        panelName.value = '';
        showSavePanel.value = false;
        toast.add({ severity: 'success', summary: 'Panel guardado', detail: data.name, life: 3000 });
    } catch (err) {
        toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudo guardar el panel', life: 3000 });
    }
}

function loadPanel(panel) {
    keywords.value = [...panel.keywords];
    if (panel.filters) {
        Object.assign(filters.value, panel.filters);
    }
    showPanelsMenu.value = false;
    toast.add({ severity: 'info', summary: `Panel "${panel.name}" cargado`, life: 2000 });
}

async function deletePanel(id) {
    try {
        await axios.delete(`/api/niche-search/panels/${id}`);
        panels.value = panels.value.filter(p => p.id !== id);
        toast.add({ severity: 'success', summary: 'Panel eliminado', life: 2000 });
    } catch {
        toast.add({ severity: 'error', summary: 'Error al eliminar panel', life: 3000 });
    }
}

function blockVideo(videoId) {
    blockedIds.value.add(videoId);
    localStorage.setItem('niche_blocked_videos', JSON.stringify([...blockedIds.value]));
}

function isBlocked(videoId) {
    return blockedIds.value.has(videoId);
}

// Close panels menu on outside click
onMounted(() => {
    document.addEventListener('click', (e) => {
        if (!e.target.closest('.relative')) {
            showPanelsMenu.value = false;
        }
    });
});
</script>

<style scoped>
.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.line-clamp-1 {
    display: -webkit-box;
    -webkit-line-clamp: 1;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>
