<template>
    <AppLayout title="Compositor de Video">
        <div class="p-6 max-w-7xl mx-auto">
            <div class="mb-6">
                <h1 class="text-3xl font-bold text-gray-900 mb-2">Compositor de Video (FFmpeg)</h1>
                <p class="text-gray-600 dark:text-gray-400">Combina audio, imágenes y subtítulos en videos personalizados</p>
            </div>

            <!-- Presets -->
            <Card class="mb-6">
                <template #title>
                    <div class="flex items-center gap-2">
                        <i class="pi pi-sliders-h text-indigo-600"></i>
                        <span>Preset de Video</span>
                    </div>
                </template>
                <template #content>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div
                            v-for="preset in presets"
                            :key="preset.value"
                            @click="selectPreset(preset.value)"
                            class="p-4 border rounded-lg cursor-pointer transition-all hover:border-indigo-500 hover:shadow-md"
                            :class="selectedPreset === preset.value ? 'border-indigo-500 bg-indigo-50 dark:bg-indigo-900/20' : 'border-gray-300 dark:border-gray-600'"
                        >
                            <div class="flex items-center gap-3">
                                <i :class="preset.icon" class="text-2xl text-indigo-600"></i>
                                <div>
                                    <div class="font-semibold text-gray-900 dark:text-white">{{ preset.label }}</div>
                                    <div class="text-sm text-gray-600 dark:text-gray-400">{{ preset.dimensions }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </Card>

            <!-- Assets Upload -->
            <Card class="mb-6">
                <template #title>
                    <div class="flex items-center gap-2">
                        <i class="pi pi-upload text-indigo-600"></i>
                        <span>Subir Archivos</span>
                    </div>
                </template>
                <template #content>
                    <div class="space-y-4">
                        <!-- Audio File -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Audio (MP3, WAV, OGG, AAC)
                            </label>
                            <FileUpload
                                mode="basic"
                                accept="audio/*"
                                :maxFileSize="50000000"
                                @select="onAudioSelect"
                                chooseLabel="Elegir Audio"
                                class="w-full"
                            />
                            <div v-if="assets.audio" class="mt-2 text-sm text-green-600 dark:text-green-400 flex items-center gap-2">
                                <i class="pi pi-check-circle"></i>
                                <span>{{ assets.audio.name }}</span>
                            </div>
                        </div>

                        <!-- Image File -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Imagen (PNG, JPG, JPEG)
                            </label>
                            <FileUpload
                                mode="basic"
                                accept="image/*"
                                :maxFileSize="10000000"
                                @select="onImageSelect"
                                chooseLabel="Elegir Imagen"
                                class="w-full"
                            />
                            <div v-if="assets.image" class="mt-2 text-sm text-green-600 dark:text-green-400 flex items-center gap-2">
                                <i class="pi pi-check-circle"></i>
                                <span>{{ assets.image.name }}</span>
                            </div>
                            <div v-if="imagePreview" class="mt-3">
                                <img :src="imagePreview" alt="Preview" class="max-w-xs rounded-lg border border-gray-300" />
                            </div>
                        </div>

                        <!-- SRT File (Optional) -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Subtítulos SRT (Opcional)
                            </label>
                            <FileUpload
                                mode="basic"
                                accept=".srt"
                                :maxFileSize="1000000"
                                @select="onSrtSelect"
                                chooseLabel="Elegir SRT"
                                class="w-full"
                            />
                            <div v-if="assets.srt" class="mt-2 text-sm text-green-600 dark:text-green-400 flex items-center gap-2">
                                <i class="pi pi-check-circle"></i>
                                <span>{{ assets.srt.name }}</span>
                            </div>
                        </div>
                    </div>
                </template>
            </Card>

            <!-- Template Editor -->
            <Card class="mb-6">
                <template #title>
                    <div class="flex items-center gap-2">
                        <i class="pi pi-code text-indigo-600"></i>
                        <span>Plantilla JSON</span>
                    </div>
                </template>
                <template #content>
                    <div class="space-y-3">
                        <div class="flex gap-2 mb-3">
                            <Button @click="loadExample" label="Cargar Ejemplo" icon="pi pi-file" size="small" severity="secondary" />
                            <Button @click="validateTemplate" label="Validar JSON" icon="pi pi-check" size="small" severity="info" />
                        </div>
                        <Textarea
                            v-model="templateJson"
                            rows="15"
                            class="w-full font-mono text-sm"
                            placeholder="Pega o escribe tu plantilla JSON aquí..."
                        />
                        <Message v-if="templateError" severity="error" :closable="false">{{ templateError }}</Message>
                        <Message v-if="templateValid" severity="success" :closable="false">✓ JSON válido</Message>
                    </div>
                </template>
            </Card>

            <!-- Composition Title -->
            <Card class="mb-6">
                <template #content>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Título de la Composición
                        </label>
                        <InputText
                            v-model="compositionTitle"
                            placeholder="Ej: Video de bienvenida 2025"
                            class="w-full"
                        />
                    </div>
                </template>
            </Card>

            <!-- Process Button -->
            <div class="flex gap-3 mb-6">
                <Button
                    @click="processVideo"
                    :disabled="processing || !canProcess"
                    :loading="processing"
                    label="Procesar Video"
                    icon="pi pi-play"
                    severity="success"
                    size="large"
                    class="flex-1"
                />
                <Button
                    v-if="currentComposition && currentComposition.status !== 'completed'"
                    @click="fetchStatus"
                    :loading="fetchingStatus"
                    label="Actualizar Estado"
                    icon="pi pi-refresh"
                    severity="info"
                    size="large"
                />
            </div>

            <!-- Progress Display -->
            <Card v-if="currentComposition" class="mb-6">
                <template #title>
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <i class="pi pi-video text-indigo-600"></i>
                            <span>{{ currentComposition.title }}</span>
                        </div>
                        <Tag
                            :value="statusLabels[currentComposition.status]"
                            :severity="statusSeverity[currentComposition.status]"
                        />
                    </div>
                </template>
                <template #content>
                    <div class="space-y-4">
                        <!-- Progress Bar -->
                        <div v-if="currentComposition.status === 'processing' || currentComposition.status === 'pending'">
                            <div class="flex justify-between items-center mb-2">
                                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Progreso</span>
                                <span class="text-sm font-medium text-indigo-600">{{ currentComposition.progress }}%</span>
                            </div>
                            <ProgressBar :value="currentComposition.progress" />
                        </div>

                        <!-- Error Message -->
                        <Message v-if="currentComposition.status === 'failed'" severity="error" :closable="false">
                            <strong>Error:</strong> {{ currentComposition.error_message || 'Error desconocido' }}
                        </Message>

                        <!-- Logs Display -->
                        <div v-if="currentComposition.logs" class="bg-gray-900 text-gray-100 p-4 rounded-lg overflow-auto max-h-64 font-mono text-xs">
                            <pre>{{ currentComposition.logs }}</pre>
                        </div>

                        <!-- Video Preview -->
                        <div v-if="currentComposition.status === 'completed' && currentComposition.output_path">
                            <div class="flex justify-between items-center mb-3">
                                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Video Completado</h3>
                                <a
                                    :href="'/storage/' + currentComposition.output_path"
                                    download
                                    class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition-colors"
                                >
                                    <i class="pi pi-download"></i>
                                    <span>Descargar Video</span>
                                </a>
                            </div>
                            <video
                                controls
                                class="w-full rounded-lg border border-gray-300 dark:border-gray-600"
                                :src="'/storage/' + currentComposition.output_path"
                            >
                                Tu navegador no soporta el elemento de video.
                            </video>
                            <div v-if="currentComposition.duration_seconds" class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                                Duración: {{ formatDuration(currentComposition.duration_seconds) }}
                            </div>
                        </div>
                    </div>
                </template>
            </Card>

            <!-- Recent Compositions -->
            <Card>
                <template #title>
                    <div class="flex items-center gap-2">
                        <i class="pi pi-history text-indigo-600"></i>
                        <span>Composiciones Recientes</span>
                    </div>
                </template>
                <template #content>
                    <DataTable :value="compositions" stripedRows>
                        <Column field="title" header="Título" />
                        <Column field="status" header="Estado">
                            <template #body="slotProps">
                                <Tag
                                    :value="statusLabels[slotProps.data.status]"
                                    :severity="statusSeverity[slotProps.data.status]"
                                />
                            </template>
                        </Column>
                        <Column field="progress" header="Progreso">
                            <template #body="slotProps">
                                <span v-if="slotProps.data.status !== 'completed'">{{ slotProps.data.progress }}%</span>
                                <span v-else class="text-green-600 dark:text-green-400">✓</span>
                            </template>
                        </Column>
                        <Column field="created_at" header="Fecha">
                            <template #body="slotProps">
                                {{ formatDate(slotProps.data.created_at) }}
                            </template>
                        </Column>
                        <Column header="Acciones">
                            <template #body="slotProps">
                                <div class="flex gap-2">
                                    <Button
                                        v-if="slotProps.data.status === 'completed'"
                                        icon="pi pi-eye"
                                        size="small"
                                        severity="info"
                                        @click="viewComposition(slotProps.data)"
                                        text
                                        rounded
                                    />
                                    <Button
                                        v-if="slotProps.data.status === 'completed'"
                                        icon="pi pi-download"
                                        size="small"
                                        severity="success"
                                        @click="downloadVideo(slotProps.data)"
                                        text
                                        rounded
                                    />
                                    <Button
                                        icon="pi pi-trash"
                                        size="small"
                                        severity="danger"
                                        @click="confirmDelete(slotProps.data)"
                                        text
                                        rounded
                                    />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>
            </Card>

            <!-- Delete Confirmation Dialog -->
            <Dialog v-model:visible="showDeleteDialog" header="Confirmar Eliminación" :modal="true">
                <p class="mb-4">¿Estás seguro de que deseas eliminar esta composición?</p>
                <template #footer>
                    <Button label="Cancelar" @click="showDeleteDialog = false" severity="secondary" />
                    <Button label="Eliminar" @click="deleteComposition" severity="danger" />
                </template>
            </Dialog>
        </div>
    </AppLayout>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Card from 'primevue/card';
import Button from 'primevue/button';
import FileUpload from 'primevue/fileupload';
import Textarea from 'primevue/textarea';
import InputText from 'primevue/inputtext';
import ProgressBar from 'primevue/progressbar';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Tag from 'primevue/tag';
import Message from 'primevue/message';
import Dialog from 'primevue/dialog';

const props = defineProps({
    compositions: Array,
});

// Presets
const presets = [
    { label: 'Instagram/TikTok', value: 'vertical', dimensions: '1080×1920 @ 30fps', icon: 'pi pi-mobile' },
    { label: 'YouTube/Web', value: 'horizontal', dimensions: '1920×1080 @ 30fps', icon: 'pi pi-desktop' },
    { label: 'Cuadrado', value: 'square', dimensions: '1080×1080 @ 30fps', icon: 'pi pi-stop' },
];

const selectedPreset = ref('vertical');
const compositionTitle = ref('');
const templateJson = ref('');
const templateError = ref('');
const templateValid = ref(false);
const processing = ref(false);
const fetchingStatus = ref(false);
const currentComposition = ref(null);
let pollingInterval = null;

// Assets
const assets = ref({
    audio: null,
    image: null,
    srt: null,
});
const imagePreview = ref('');

// Status labels and severities
const statusLabels = {
    pending: 'Pendiente',
    processing: 'Procesando',
    completed: 'Completado',
    failed: 'Error',
};

const statusSeverity = {
    pending: 'warn',
    processing: 'info',
    completed: 'success',
    failed: 'danger',
};

// Delete dialog
const showDeleteDialog = ref(false);
const compositionToDelete = ref(null);

// Computed
const canProcess = computed(() => {
    return compositionTitle.value.trim() !== '' &&
           assets.value.audio !== null &&
           assets.value.image !== null &&
           templateJson.value.trim() !== '' &&
           !templateError.value;
});

// Methods
const selectPreset = (preset) => {
    selectedPreset.value = preset;
    if (!templateJson.value || confirm('¿Quieres cargar la plantilla de este preset? Se sobrescribirá el contenido actual.')) {
        loadPresetTemplate(preset);
    }
};

const loadPresetTemplate = (preset) => {
    const presetTemplates = {
        vertical: {
            canvas: { width: 1080, height: 1920, fps: 30, background: '#000000' },
            tracks: [
                { type: 'image', source: 'image', x: 0, y: 0, width: 1080, height: 1920, fit: 'cover', duration: 'audio_duration' }
            ],
            audio: { source: 'audio' },
            subtitles: { source: 'srt', font: 'Arial', fontSize: 48, color: 'white', position: 'bottom', margin: 100 }
        },
        horizontal: {
            canvas: { width: 1920, height: 1080, fps: 30, background: '#000000' },
            tracks: [
                { type: 'image', source: 'image', x: 0, y: 0, width: 1920, height: 1080, fit: 'cover', duration: 'audio_duration' }
            ],
            audio: { source: 'audio' },
            subtitles: { source: 'srt', font: 'Arial', fontSize: 36, color: 'white', position: 'bottom', margin: 80 }
        },
        square: {
            canvas: { width: 1080, height: 1080, fps: 30, background: '#000000' },
            tracks: [
                { type: 'image', source: 'image', x: 0, y: 0, width: 1080, height: 1080, fit: 'cover', duration: 'audio_duration' }
            ],
            audio: { source: 'audio' },
            subtitles: { source: 'srt', font: 'Arial', fontSize: 42, color: 'white', position: 'bottom', margin: 90 }
        }
    };

    templateJson.value = JSON.stringify(presetTemplates[preset], null, 2);
    validateTemplate();
};

const loadExample = () => {
    loadPresetTemplate(selectedPreset.value);
};

const validateTemplate = () => {
    try {
        JSON.parse(templateJson.value);
        templateError.value = '';
        templateValid.value = true;
    } catch (e) {
        templateError.value = 'JSON inválido: ' + e.message;
        templateValid.value = false;
    }
};

const onAudioSelect = (event) => {
    assets.value.audio = event.files[0];
};

const onImageSelect = (event) => {
    assets.value.image = event.files[0];
    const reader = new FileReader();
    reader.onload = (e) => {
        imagePreview.value = e.target.result;
    };
    reader.readAsDataURL(event.files[0]);
};

const onSrtSelect = (event) => {
    assets.value.srt = event.files[0];
};

const getCsrfToken = () => {
    const name = 'XSRF-TOKEN=';
    const decodedCookie = decodeURIComponent(document.cookie);
    const cookies = decodedCookie.split(';');
    for (let cookie of cookies) {
        cookie = cookie.trim();
        if (cookie.indexOf(name) === 0) {
            return cookie.substring(name.length);
        }
    }
    return '';
};

const processVideo = async () => {
    validateTemplate();
    if (!canProcess.value) {
        alert('Por favor completa todos los campos requeridos');
        return;
    }

    processing.value = true;

    try {
        const formData = new FormData();
        formData.append('title', compositionTitle.value);
        formData.append('template', templateJson.value);
        formData.append('audio', assets.value.audio);
        formData.append('image', assets.value.image);
        if (assets.value.srt) {
            formData.append('srt', assets.value.srt);
        }

        const csrfToken = getCsrfToken();
        const response = await fetch('/video-composer/store', {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-XSRF-TOKEN': csrfToken,
            },
            credentials: 'same-origin',
            body: formData,
        });

        const data = await response.json();

        if (data.success) {
            currentComposition.value = data.composition;
            startPolling();

            // Reset form
            compositionTitle.value = '';
            assets.value = { audio: null, image: null, srt: null };
            imagePreview.value = '';
        } else {
            alert('Error al crear la composición');
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Error al procesar el video');
    } finally {
        processing.value = false;
    }
};

const fetchStatus = async () => {
    if (!currentComposition.value) return;

    fetchingStatus.value = true;
    try {
        const csrfToken = getCsrfToken();
        const response = await fetch(`/video-composer/${currentComposition.value.id}/status`, {
            headers: {
                'Accept': 'application/json',
                'X-XSRF-TOKEN': csrfToken,
            },
            credentials: 'same-origin',
        });

        const data = await response.json();
        currentComposition.value = data.composition;

        if (data.composition.status === 'completed' || data.composition.status === 'failed') {
            stopPolling();
            router.reload({ only: ['compositions'] });
        }
    } catch (error) {
        console.error('Error fetching status:', error);
    } finally {
        fetchingStatus.value = false;
    }
};

const startPolling = () => {
    stopPolling();
    pollingInterval = setInterval(fetchStatus, 3000);
};

const stopPolling = () => {
    if (pollingInterval) {
        clearInterval(pollingInterval);
        pollingInterval = null;
    }
};

const viewComposition = (composition) => {
    currentComposition.value = composition;
};

const downloadVideo = (composition) => {
    window.location.href = '/storage/' + composition.output_path;
};

const confirmDelete = (composition) => {
    compositionToDelete.value = composition;
    showDeleteDialog.value = true;
};

const deleteComposition = () => {
    if (!compositionToDelete.value) return;

    router.delete(`/video-composer/${compositionToDelete.value.id}`, {
        onSuccess: () => {
            showDeleteDialog.value = false;
            compositionToDelete.value = null;
            if (currentComposition.value && currentComposition.value.id === compositionToDelete.value.id) {
                currentComposition.value = null;
            }
        },
    });
};

const formatDate = (dateString) => {
    return new Date(dateString).toLocaleDateString('es-MX', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};

const formatDuration = (seconds) => {
    const mins = Math.floor(seconds / 60);
    const secs = seconds % 60;
    return `${mins}:${secs.toString().padStart(2, '0')}`;
};

// Lifecycle
onMounted(() => {
    loadPresetTemplate('vertical');
});

onUnmounted(() => {
    stopPolling();
});
</script>
