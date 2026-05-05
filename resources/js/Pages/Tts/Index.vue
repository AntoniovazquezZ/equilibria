<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import Card from 'primevue/card';
import Button from 'primevue/button';
import Textarea from 'primevue/textarea';
import Dropdown from 'primevue/dropdown';
import Message from 'primevue/message';
import ProgressSpinner from 'primevue/progressspinner';
import Slider from 'primevue/slider';
import SelectButton from 'primevue/selectbutton';
import Dialog from 'primevue/dialog';
import InputText from 'primevue/inputtext';

const props = defineProps({
    generations: Array,
});

// Form state
const form = ref({
    text: '',
    voice: 'alloy',
    format: 'mp3',
    speed: 1.0,
    model: 'tts-1',
});

// Voice options
const voiceOptions = [
    { label: 'Alloy (Neutral)', value: 'alloy' },
    { label: 'Echo (Male)', value: 'echo' },
    { label: 'Fable (British Male)', value: 'fable' },
    { label: 'Onyx (Deep Male)', value: 'onyx' },
    { label: 'Nova (Female)', value: 'nova' },
    { label: 'Shimmer (Soft Female)', value: 'shimmer' },
];

// Format options
const formatOptions = [
    { label: 'MP3', value: 'mp3' },
    { label: 'Opus', value: 'opus' },
    { label: 'AAC', value: 'aac' },
    { label: 'FLAC', value: 'flac' },
    { label: 'WAV', value: 'wav' },
    { label: 'PCM', value: 'pcm' },
];

// Model options
const modelOptions = [
    { label: 'Estándar', value: 'tts-1' },
    { label: 'HD', value: 'tts-1-hd' },
];

// Generation state
const loading = ref(false);
const error = ref(null);
const result = ref(null);

// Get CSRF token from cookie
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

// Generate TTS
const generate = async () => {
    if (!form.value.text.trim()) {
        error.value = 'Por favor ingresa un texto';
        return;
    }

    loading.value = true;
    error.value = null;
    result.value = null;

    try {
        const csrfToken = getCsrfToken();
        const response = await fetch('/tts/generate', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-XSRF-TOKEN': csrfToken,
            },
            credentials: 'same-origin',
            body: JSON.stringify(form.value),
        });

        if (!response.ok) {
            const data = await response.json().catch(() => ({
                error: `Error del servidor: ${response.status}`
            }));
            throw new Error(data.error || data.message || 'Error generando audio');
        }

        const data = await response.json();
        result.value = data.generation;

        // Refresh page to show new generation in history
        setTimeout(() => {
            router.reload({ preserveScroll: true });
        }, 100);
    } catch (err) {
        console.error('TTS Error:', err);
        error.value = err.message || 'Error al generar audio';
    } finally {
        loading.value = false;
    }
};

// Script generator state
const showScriptGenerator = ref(false);
const scriptTopic = ref('');
const generatingScript = ref(false);

// Generate script with ChatGPT
const generateScript = async () => {
    if (!scriptTopic.value.trim()) {
        error.value = 'Por favor ingresa un tema';
        return;
    }

    generatingScript.value = true;
    error.value = null;

    try {
        const csrfToken = getCsrfToken();
        const response = await fetch('/tts/generate-script', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-XSRF-TOKEN': csrfToken,
            },
            credentials: 'same-origin',
            body: JSON.stringify({ topic: scriptTopic.value }),
        });

        if (!response.ok) {
            const data = await response.json().catch(() => ({
                error: `Error del servidor: ${response.status}`
            }));
            throw new Error(data.error || data.message || 'Error generando guión');
        }

        const data = await response.json();

        // Insert generated text into the textarea
        form.value.text = data.text;

        // Close the script generator dialog
        showScriptGenerator.value = false;
        scriptTopic.value = '';
    } catch (err) {
        console.error('Script Generation Error:', err);
        error.value = err.message || 'Error al generar guión';
    } finally {
        generatingScript.value = false;
    }
};

// Delete generation
const deleteGeneration = (id) => {
    if (confirm('¿Eliminar esta generación?')) {
        router.delete(`/tts/${id}`, {
            preserveScroll: true,
        });
    }
};

// Format date
const formatDate = (dateString) => {
    const date = new Date(dateString);
    return date.toLocaleString('es-MX', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
};

// Get audio URL
const getAudioUrl = (path) => {
    return `/storage/${path}`;
};
</script>

<template>
    <AppLayout title="Text-to-Speech & Subtítulos">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Text-to-Speech & Subtítulos (.srt)
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                <!-- Generator Card -->
                <Card>
                    <template #title>
                        Generar Audio con Voz
                    </template>
                    <template #content>
                        <div class="space-y-4">
                            <!-- Text Input -->
                            <div>
                                <div class="flex justify-between items-center mb-2">
                                    <label class="block text-sm font-medium text-gray-700">
                                        Texto a convertir en voz
                                    </label>
                                    <Button
                                        icon="pi pi-refresh"
                                        label="Generar Guión con IA"
                                        size="small"
                                        outlined
                                        @click="showScriptGenerator = true"
                                        :disabled="loading"
                                    />
                                </div>
                                <Textarea
                                    v-model="form.text"
                                    rows="6"
                                    placeholder="Escribe o pega aquí el texto que deseas convertir en audio..."
                                    class="w-full"
                                    :disabled="loading"
                                />
                                <p class="text-xs text-gray-500 mt-1">
                                    Máximo 4,096 caracteres
                                </p>
                            </div>

                            <!-- Voice and Format Selection -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        Voz
                                    </label>
                                    <Dropdown
                                        v-model="form.voice"
                                        :options="voiceOptions"
                                        optionLabel="label"
                                        optionValue="value"
                                        placeholder="Selecciona una voz"
                                        class="w-full"
                                        :disabled="loading"
                                    />
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        Formato de audio
                                    </label>
                                    <Dropdown
                                        v-model="form.format"
                                        :options="formatOptions"
                                        optionLabel="label"
                                        optionValue="value"
                                        placeholder="Selecciona un formato"
                                        class="w-full"
                                        :disabled="loading"
                                    />
                                </div>
                            </div>

                            <!-- Speed and Model Selection -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <!-- Speed Control -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        Velocidad: {{ form.speed }}x
                                    </label>
                                    <Slider
                                        v-model="form.speed"
                                        :min="0.25"
                                        :max="4.0"
                                        :step="0.25"
                                        class="w-full"
                                        :disabled="loading"
                                    />
                                    <div class="flex justify-between text-xs text-gray-500 mt-1">
                                        <span>0.25x (Lento)</span>
                                        <span>1.0x (Normal)</span>
                                        <span>4.0x (Rápido)</span>
                                    </div>
                                </div>

                                <!-- Model Quality -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        Calidad de audio
                                    </label>
                                    <SelectButton
                                        v-model="form.model"
                                        :options="modelOptions"
                                        optionLabel="label"
                                        optionValue="value"
                                        :disabled="loading"
                                        class="w-full"
                                    />
                                    <p class="text-xs text-gray-500 mt-1">
                                        HD ofrece mejor calidad pero es más lento
                                    </p>
                                </div>
                            </div>

                            <!-- Error Message -->
                            <Message v-if="error" severity="error" :closable="false">
                                {{ error }}
                            </Message>

                            <!-- Generate Button -->
                            <Button
                                @click="generate"
                                :disabled="loading || !form.text.trim()"
                                class="w-full"
                                size="large"
                            >
                                <ProgressSpinner
                                    v-if="loading"
                                    style="width: 20px; height: 20px"
                                    strokeWidth="4"
                                    class="mr-2"
                                />
                                <span v-if="loading">Generando...</span>
                                <span v-else>
                                    <i class="pi pi-play mr-2"></i>
                                    Generar Audio y Subtítulos
                                </span>
                            </Button>

                            <!-- Result Preview (Current Generation) -->
                            <div v-if="result" class="mt-6 p-4 bg-green-50 border border-green-200 rounded-lg">
                                <h3 class="font-semibold text-green-800 mb-3">✓ Generación exitosa</h3>

                                <!-- Audio Player -->
                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        Audio generado:
                                    </label>
                                    <audio :src="result.audio_url" controls class="w-full"></audio>
                                    <a
                                        :href="result.audio_url"
                                        download
                                        class="inline-block mt-2 text-sm text-indigo-600 hover:text-indigo-800"
                                    >
                                        <i class="pi pi-download mr-1"></i>
                                        Descargar audio
                                    </a>
                                </div>

                                <!-- SRT Preview -->
                                <div v-if="result.srt_url">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        Subtítulos (.srt):
                                    </label>
                                    <pre class="bg-white p-4 rounded border border-gray-300 text-xs overflow-auto max-h-60">{{ result.srt_content }}</pre>
                                    <a
                                        :href="result.srt_url"
                                        download
                                        class="inline-block mt-2 text-sm text-indigo-600 hover:text-indigo-800"
                                    >
                                        <i class="pi pi-download mr-1"></i>
                                        Descargar .srt
                                    </a>
                                </div>
                            </div>
                        </div>
                    </template>
                </Card>

                <!-- Previous Generations -->
                <Card v-if="generations.length > 0">
                    <template #title>
                        Generaciones Anteriores
                    </template>
                    <template #content>
                        <div class="space-y-4">
                            <div
                                v-for="gen in generations"
                                :key="gen.id"
                                class="p-4 border border-gray-200 rounded-lg hover:bg-gray-50"
                            >
                                <div class="flex justify-between items-start mb-3">
                                    <div class="flex-1">
                                        <p class="text-sm text-gray-600 mb-2">
                                            {{ gen.text.substring(0, 150) }}{{ gen.text.length > 150 ? '...' : '' }}
                                        </p>
                                        <div class="flex gap-4 text-xs text-gray-500">
                                            <span><i class="pi pi-user mr-1"></i>{{ gen.voice }}</span>
                                            <span><i class="pi pi-file mr-1"></i>{{ gen.format }}</span>
                                            <span><i class="pi pi-calendar mr-1"></i>{{ formatDate(gen.created_at) }}</span>
                                        </div>
                                    </div>
                                    <Button
                                        icon="pi pi-trash"
                                        severity="danger"
                                        text
                                        rounded
                                        size="small"
                                        @click="deleteGeneration(gen.id)"
                                        v-tooltip.top="'Eliminar'"
                                    />
                                </div>

                                <!-- Audio Player -->
                                <div class="mb-3">
                                    <audio :src="getAudioUrl(gen.audio_path)" controls class="w-full"></audio>
                                </div>

                                <!-- Download Links -->
                                <div class="flex gap-4">
                                    <a
                                        :href="getAudioUrl(gen.audio_path)"
                                        download
                                        class="text-sm text-indigo-600 hover:text-indigo-800"
                                    >
                                        <i class="pi pi-download mr-1"></i>
                                        Descargar audio
                                    </a>
                                    <a
                                        v-if="gen.srt_path"
                                        :href="getAudioUrl(gen.srt_path)"
                                        download
                                        class="text-sm text-indigo-600 hover:text-indigo-800"
                                    >
                                        <i class="pi pi-download mr-1"></i>
                                        Descargar .srt
                                    </a>
                                </div>
                            </div>
                        </div>
                    </template>
                </Card>

                <!-- Script Generator Dialog -->
                <Dialog
                    v-model:visible="showScriptGenerator"
                    header="Generar Guión con IA"
                    :modal="true"
                    :style="{ width: '500px' }"
                >
                    <div class="space-y-4">
                        <p class="text-sm text-gray-600">
                            Describe el tema sobre el que quieres crear un guión de audio (1:10 - 1:30 min)
                        </p>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Tema del guión
                            </label>
                            <InputText
                                v-model="scriptTopic"
                                placeholder="Ej: Los beneficios del ejercicio diario"
                                class="w-full"
                                @keyup.enter="generateScript"
                                :disabled="generatingScript"
                                autofocus
                            />
                        </div>

                        <!-- Error Message -->
                        <Message v-if="error" severity="error" :closable="false">
                            {{ error }}
                        </Message>
                    </div>

                    <template #footer>
                        <Button
                            label="Cancelar"
                            text
                            @click="showScriptGenerator = false"
                            :disabled="generatingScript"
                        />
                        <Button
                            @click="generateScript"
                            :disabled="generatingScript || !scriptTopic.trim()"
                        >
                            <ProgressSpinner
                                v-if="generatingScript"
                                style="width: 20px; height: 20px"
                                strokeWidth="4"
                                class="mr-2"
                            />
                            <i v-else class="pi pi-refresh mr-2"></i>
                            <span v-if="generatingScript">Generando...</span>
                            <span v-else>Generar Guión</span>
                        </Button>
                    </template>
                </Dialog>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
audio {
    border-radius: 0.5rem;
}
</style>
