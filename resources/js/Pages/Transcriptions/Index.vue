<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { ref } from 'vue';
import Card from 'primevue/card';
import Button from 'primevue/button';
import FileUpload from 'primevue/fileupload';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Tag from 'primevue/tag';
import { router } from '@inertiajs/vue3';

const props = defineProps({
    transcriptions: Array,
});

const fileUploadRef = ref(null);
const uploading = ref(false);
const currentAudioTime = ref({});
const activeSegmentIndex = ref({});

// Upload audio file
const onUpload = async (event) => {
    uploading.value = true;
    const formData = new FormData();
    formData.append('audio', event.files[0]);

    router.post('/transcriptions', formData, {
        preserveState: false,
        preserveScroll: true,
        onFinish: () => {
            uploading.value = false;
            if (fileUploadRef.value) {
                fileUploadRef.value.clear();
            }
        },
    });
};

// Delete transcription
const deleteTranscription = (id) => {
    if (confirm('¿Estás seguro de que deseas eliminar esta transcripción?')) {
        router.delete(`/transcriptions/${id}`, {
            preserveState: true,
            preserveScroll: true,
        });
    }
};

// Format duration (seconds to mm:ss)
const formatDuration = (seconds) => {
    if (!seconds) return 'N/A';
    const mins = Math.floor(seconds / 60);
    const secs = Math.floor(seconds % 60);
    return `${mins}:${secs.toString().padStart(2, '0')}`;
};

// Get status severity
const getStatusSeverity = (status) => {
    switch (status) {
        case 'completed':
            return 'success';
        case 'processing':
            return 'info';
        case 'failed':
            return 'danger';
        default:
            return 'warning';
    }
};

// Get status label
const getStatusLabel = (status) => {
    switch (status) {
        case 'completed':
            return 'Completado';
        case 'processing':
            return 'Procesando';
        case 'failed':
            return 'Error';
        default:
            return 'Pendiente';
    }
};

// Handle audio time update for synchronized highlighting
const handleTimeUpdate = (transcriptionId, event) => {
    const currentTime = event.target.currentTime;
    currentAudioTime.value[transcriptionId] = currentTime;

    // Find the active segment based on current time
    const transcription = props.transcriptions.find(t => t.id === transcriptionId);
    if (!transcription || !transcription.segments) return;

    const activeIndex = transcription.segments.findIndex((segment, index) => {
        const nextSegment = transcription.segments[index + 1];
        return currentTime >= segment.start && (!nextSegment || currentTime < nextSegment.start);
    });

    activeSegmentIndex.value[transcriptionId] = activeIndex;
};

// Check if segment is active
const isSegmentActive = (transcriptionId, segmentIndex) => {
    return activeSegmentIndex.value[transcriptionId] === segmentIndex;
};

// Download SRT file
const downloadSRT = (transcription) => {
    if (!transcription.segments || transcription.segments.length === 0) {
        alert('Esta transcripción no tiene segmentos disponibles para generar un archivo SRT.');
        return;
    }

    // Generate SRT content
    let srtContent = '';
    transcription.segments.forEach((segment, index) => {
        // SRT format: index, timestamp, text
        const startTime = formatTimeForSRT(segment.start);
        const endTime = formatTimeForSRT(segment.end);

        srtContent += `${index + 1}\n`;
        srtContent += `${startTime} --> ${endTime}\n`;
        srtContent += `${segment.text.trim()}\n\n`;
    });

    // Create blob and download
    const blob = new Blob([srtContent], { type: 'text/plain;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = `${transcription.original_filename.replace(/\.[^/.]+$/, '')}.srt`;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    URL.revokeObjectURL(url);
};

// Format time for SRT (HH:MM:SS,mmm)
const formatTimeForSRT = (seconds) => {
    const hours = Math.floor(seconds / 3600);
    const minutes = Math.floor((seconds % 3600) / 60);
    const secs = Math.floor(seconds % 60);
    const milliseconds = Math.floor((seconds % 1) * 1000);

    return `${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}:${String(secs).padStart(2, '0')},${String(milliseconds).padStart(3, '0')}`;
};
</script>

<template>
    <AppLayout title="Transcripciones">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Transcripciones de Audio
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <!-- Upload Section -->
                <Card class="mb-6">
                    <template #title>
                        <div class="flex items-center gap-2">
                            <i class="pi pi-upload"></i>
                            <span>Subir Audio</span>
                        </div>
                    </template>
                    <template #content>
                        <FileUpload
                            ref="fileUploadRef"
                            name="audio"
                            accept="audio/*"
                            :maxFileSize="25000000"
                            :customUpload="true"
                            @uploader="onUpload"
                            :auto="false"
                            chooseLabel="Seleccionar Audio"
                            uploadLabel="Transcribir"
                            cancelLabel="Cancelar"
                            :disabled="uploading"
                        >
                            <template #empty>
                                <p class="text-gray-500">Arrastra un archivo de audio aquí o haz clic para seleccionar.</p>
                                <p class="text-sm text-gray-400 mt-2">Formatos soportados: MP3, MP4, M4A, WAV, WebM (Máx. 25MB)</p>
                            </template>
                        </FileUpload>
                    </template>
                </Card>

                <!-- Transcriptions List -->
                <Card>
                    <template #title>
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <i class="pi pi-list"></i>
                                <span>Mis Transcripciones</span>
                            </div>
                            <span class="text-sm font-normal text-gray-500">
                                {{ transcriptions.length }} transcripciones
                            </span>
                        </div>
                    </template>
                    <template #content>
                        <DataTable
                            :value="transcriptions"
                            stripedRows
                            :paginator="true"
                            :rows="10"
                            dataKey="id"
                            :rowHover="true"
                            filterDisplay="menu"
                            :globalFilterFields="['original_filename', 'transcription']"
                            emptyMessage="No hay transcripciones disponibles"
                        >
                            <Column field="original_filename" header="Archivo" sortable>
                                <template #body="{ data }">
                                    <div class="flex items-center gap-2">
                                        <i class="pi pi-file-audio text-blue-500"></i>
                                        <span class="font-medium">{{ data.original_filename }}</span>
                                    </div>
                                </template>
                            </Column>

                            <Column field="status" header="Estado" sortable style="width: 120px">
                                <template #body="{ data }">
                                    <Tag :severity="getStatusSeverity(data.status)" :value="getStatusLabel(data.status)" />
                                </template>
                            </Column>

                            <Column field="language" header="Idioma" sortable style="width: 100px">
                                <template #body="{ data }">
                                    <span class="uppercase">{{ data.language || 'N/A' }}</span>
                                </template>
                            </Column>

                            <Column field="duration" header="Duración" sortable style="width: 100px">
                                <template #body="{ data }">
                                    {{ formatDuration(data.duration) }}
                                </template>
                            </Column>

                            <Column header="Audio" style="width: 100px">
                                <template #body="{ data }">
                                    <audio controls class="w-full" v-if="data.status === 'completed'">
                                        <source :src="data.audio_url" type="audio/mpeg">
                                        Tu navegador no soporta el elemento de audio.
                                    </audio>
                                    <span v-else class="text-gray-400 text-sm">No disponible</span>
                                </template>
                            </Column>

                            <Column field="created_at" header="Fecha" sortable style="width: 150px">
                                <template #body="{ data }">
                                    {{ new Date(data.created_at).toLocaleDateString('es-MX') }}
                                </template>
                            </Column>

                            <Column header="Acciones" style="width: 100px">
                                <template #body="{ data }">
                                    <div class="flex gap-2">
                                        <Button
                                            icon="pi pi-trash"
                                            severity="danger"
                                            size="small"
                                            text
                                            rounded
                                            @click="deleteTranscription(data.id)"
                                            v-tooltip.top="'Eliminar'"
                                        />
                                    </div>
                                </template>
                            </Column>

                            <template #expansion="{ data }">
                                <div class="p-4 bg-gray-50 rounded-lg" v-if="data.status === 'completed'">
                                    <h4 class="font-semibold mb-2 flex items-center gap-2">
                                        <i class="pi pi-file-edit"></i>
                                        Transcripción:
                                    </h4>
                                    <p class="text-gray-700 whitespace-pre-wrap">{{ data.transcription }}</p>
                                </div>
                                <div class="p-4 bg-red-50 rounded-lg" v-else-if="data.status === 'failed'">
                                    <h4 class="font-semibold mb-2 text-red-600 flex items-center gap-2">
                                        <i class="pi pi-exclamation-circle"></i>
                                        Error:
                                    </h4>
                                    <p class="text-red-700">{{ data.error_message }}</p>
                                </div>
                                <div class="p-4 bg-blue-50 rounded-lg" v-else>
                                    <p class="text-blue-700">
                                        <i class="pi pi-spin pi-spinner"></i>
                                        Procesando transcripción...
                                    </p>
                                </div>
                            </template>
                        </DataTable>

                        <!-- Transcription Details -->
                        <div v-if="transcriptions.length > 0" class="mt-6 space-y-4">
                            <div
                                v-for="transcription in transcriptions"
                                :key="transcription.id"
                                class="border rounded-lg p-4"
                            >
                                <div class="flex items-start justify-between mb-3">
                                    <div class="flex-1">
                                        <div class="flex items-center gap-2 mb-2">
                                            <i class="pi pi-file-audio text-blue-500"></i>
                                            <h3 class="font-semibold">{{ transcription.original_filename }}</h3>
                                            <Tag
                                                :severity="getStatusSeverity(transcription.status)"
                                                :value="getStatusLabel(transcription.status)"
                                            />
                                        </div>
                                        <div class="flex gap-4 text-sm text-gray-500">
                                            <span v-if="transcription.language">
                                                <i class="pi pi-globe"></i>
                                                Idioma: {{ transcription.language.toUpperCase() }}
                                            </span>
                                            <span v-if="transcription.duration">
                                                <i class="pi pi-clock"></i>
                                                Duración: {{ formatDuration(transcription.duration) }}
                                            </span>
                                            <span>
                                                <i class="pi pi-calendar"></i>
                                                {{ new Date(transcription.created_at).toLocaleDateString('es-MX') }}
                                            </span>
                                        </div>
                                    </div>
                                    <div class="flex gap-2">
                                        <Button
                                            v-if="transcription.segments && transcription.segments.length > 0"
                                            icon="pi pi-download"
                                            severity="secondary"
                                            text
                                            rounded
                                            @click="downloadSRT(transcription)"
                                            v-tooltip.top="'Descargar SRT'"
                                        />
                                        <Button
                                            icon="pi pi-trash"
                                            severity="danger"
                                            text
                                            rounded
                                            @click="deleteTranscription(transcription.id)"
                                            v-tooltip.top="'Eliminar'"
                                        />
                                    </div>
                                </div>

                                <!-- Audio Player -->
                                <div v-if="transcription.status === 'completed'" class="mb-3">
                                    <audio
                                        controls
                                        class="w-full"
                                        @timeupdate="handleTimeUpdate(transcription.id, $event)"
                                    >
                                        <source :src="transcription.audio_url" type="audio/mpeg">
                                        Tu navegador no soporta el elemento de audio.
                                    </audio>
                                </div>

                                <!-- Transcription Text with Segments -->
                                <div v-if="transcription.status === 'completed'" class="bg-gray-50 rounded-lg p-4">
                                    <h4 class="font-semibold mb-2 flex items-center gap-2">
                                        <i class="pi pi-file-edit"></i>
                                        Transcripción:
                                    </h4>

                                    <!-- Display with segments if available -->
                                    <div v-if="transcription.segments && transcription.segments.length > 0" class="text-gray-700">
                                        <span
                                            v-for="(segment, index) in transcription.segments"
                                            :key="segment.id"
                                            :class="[
                                                'transition-all duration-200',
                                                isSegmentActive(transcription.id, index)
                                                    ? 'bg-yellow-200 font-semibold px-1 rounded'
                                                    : ''
                                            ]"
                                        >{{ segment.text }}</span>
                                    </div>

                                    <!-- Fallback to plain text if no segments -->
                                    <p v-else class="text-gray-700 whitespace-pre-wrap">{{ transcription.transcription }}</p>
                                </div>

                                <!-- Error Message -->
                                <div v-else-if="transcription.status === 'failed'" class="bg-red-50 rounded-lg p-4">
                                    <h4 class="font-semibold mb-2 text-red-600 flex items-center gap-2">
                                        <i class="pi pi-exclamation-circle"></i>
                                        Error:
                                    </h4>
                                    <p class="text-red-700">{{ transcription.error_message }}</p>
                                </div>

                                <!-- Processing -->
                                <div v-else class="bg-blue-50 rounded-lg p-4">
                                    <p class="text-blue-700 flex items-center gap-2">
                                        <i class="pi pi-spin pi-spinner"></i>
                                        Procesando transcripción...
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div v-else class="text-center py-12 text-gray-400">
                            <i class="pi pi-inbox text-6xl mb-4"></i>
                            <p class="text-lg">No hay transcripciones disponibles</p>
                            <p class="text-sm mt-2">Sube un archivo de audio para comenzar</p>
                        </div>
                    </template>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>
