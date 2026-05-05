<template>
    <Tabs v-model:value="activeTab" class="rounded-xl overflow-hidden border border-gray-200">
        <TabList>
            <Tab value="prompts">🖼 Prompts</Tab>
            <Tab v-for="lang in LANGUAGES" :key="lang.key" :value="lang.key">
                {{ lang.flag }} {{ lang.label }}
            </Tab>
        </TabList>

        <TabPanels>
            <!-- PROMPTS TAB -->
            <TabPanel value="prompts">
                <div class="p-4 space-y-6">
                    <!-- Images -->
                    <div>
                        <h3 class="text-sm font-semibold text-gray-700 mb-3 flex items-center gap-2">
                            <i class="pi pi-image text-purple-500"></i> Prompts de Imagen
                        </h3>
                        <div class="space-y-3">
                            <div
                                v-for="(img, idx) in images"
                                :key="'img-'+idx"
                                class="rounded-lg border border-gray-200 overflow-hidden"
                            >
                                <div class="bg-purple-50 px-3 py-1.5 flex items-center justify-between">
                                    <span class="text-xs font-semibold text-purple-700">{{ img.label }}</span>
                                    <button @click="copyText(img.content, 'img-'+idx)" class="text-xs text-purple-500 hover:text-purple-700 flex items-center gap-1">
                                        <i :class="copied === 'img-'+idx ? 'pi pi-check text-green-600' : 'pi pi-copy'"></i>
                                        {{ copied === 'img-'+idx ? 'Copiado' : 'Copiar' }}
                                    </button>
                                </div>
                                <Textarea
                                    v-if="editable"
                                    v-model="localData.prompts.images[idx].content"
                                    :rows="3"
                                    class="w-full !text-xs font-mono !rounded-none !border-0 !border-t !border-gray-200 resize-none"
                                    @input="emitUpdate"
                                />
                                <pre v-else class="px-3 py-2 text-xs text-gray-600 font-mono whitespace-pre-wrap leading-relaxed bg-white">{{ img.content }}</pre>
                            </div>
                        </div>
                    </div>

                    <!-- Videos -->
                    <div>
                        <h3 class="text-sm font-semibold text-gray-700 mb-3 flex items-center gap-2">
                            <i class="pi pi-video text-blue-500"></i> Prompts de Video
                        </h3>
                        <div class="space-y-3">
                            <div
                                v-for="(vid, idx) in videos"
                                :key="'vid-'+idx"
                                class="rounded-lg border border-gray-200 overflow-hidden"
                            >
                                <div class="bg-blue-50 px-3 py-1.5 flex items-center justify-between">
                                    <span class="text-xs font-semibold text-blue-700">{{ vid.label }}</span>
                                    <button @click="copyText(vid.content, 'vid-'+idx)" class="text-xs text-blue-500 hover:text-blue-700 flex items-center gap-1">
                                        <i :class="copied === 'vid-'+idx ? 'pi pi-check text-green-600' : 'pi pi-copy'"></i>
                                        {{ copied === 'vid-'+idx ? 'Copiado' : 'Copiar' }}
                                    </button>
                                </div>
                                <Textarea
                                    v-if="editable"
                                    v-model="localData.prompts.videos[idx].content"
                                    :rows="3"
                                    class="w-full !text-xs font-mono !rounded-none !border-0 !border-t !border-gray-200 resize-none"
                                    @input="emitUpdate"
                                />
                                <pre v-else class="px-3 py-2 text-xs text-gray-600 font-mono whitespace-pre-wrap leading-relaxed bg-white">{{ vid.content }}</pre>
                            </div>
                        </div>
                    </div>
                </div>
            </TabPanel>

            <!-- LANGUAGE TABS -->
            <TabPanel v-for="lang in LANGUAGES" :key="lang.key" :value="lang.key">
                <div class="p-4 space-y-4" v-if="localData.languages && localData.languages[lang.key]">

                    <!-- Title -->
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="text-sm font-semibold text-gray-700">🏷 Título del video</label>
                            <button
                                v-if="!editable"
                                @click="copyText(localData.languages[lang.key].title, lang.key+'-title')"
                                class="text-xs text-gray-400 hover:text-gray-600 flex items-center gap-1"
                            >
                                <i :class="copied === lang.key+'-title' ? 'pi pi-check text-green-600' : 'pi pi-copy'"></i>
                                {{ copied === lang.key+'-title' ? 'Copiado' : 'Copiar' }}
                            </button>
                        </div>
                        <InputText
                            v-if="editable"
                            v-model="localData.languages[lang.key].title"
                            class="w-full"
                            @input="emitUpdate"
                        />
                        <div v-else class="bg-gray-50 border border-gray-200 rounded-lg px-3 py-2 text-sm text-gray-800 font-medium">
                            {{ localData.languages[lang.key].title }}
                        </div>
                    </div>

                    <!-- Script -->
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="text-sm font-semibold text-gray-700">📝 Script de narración</label>
                            <button
                                v-if="!editable"
                                @click="copyText(localData.languages[lang.key].script, lang.key+'-script')"
                                class="text-xs text-gray-400 hover:text-gray-600 flex items-center gap-1"
                            >
                                <i :class="copied === lang.key+'-script' ? 'pi pi-check text-green-600' : 'pi pi-copy'"></i>
                                {{ copied === lang.key+'-script' ? 'Copiado' : 'Copiar' }}
                            </button>
                        </div>
                        <Textarea
                            v-if="editable"
                            v-model="localData.languages[lang.key].script"
                            :rows="12"
                            class="w-full font-mono !text-sm resize-none"
                            @input="emitUpdate"
                        />
                        <pre v-else class="bg-gray-50 border border-gray-200 rounded-lg px-3 py-3 text-sm text-gray-700 font-mono whitespace-pre-wrap leading-relaxed max-h-72 overflow-y-auto">{{ localData.languages[lang.key].script }}</pre>
                    </div>

                    <!-- Description -->
                    <div class="pb-2">
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="text-sm font-semibold text-gray-700">📄 Descripción + hashtags</label>
                            <button
                                v-if="!editable"
                                @click="copyText(localData.languages[lang.key].description, lang.key+'-desc')"
                                class="text-xs text-gray-400 hover:text-gray-600 flex items-center gap-1"
                            >
                                <i :class="copied === lang.key+'-desc' ? 'pi pi-check text-green-600' : 'pi pi-copy'"></i>
                                {{ copied === lang.key+'-desc' ? 'Copiado' : 'Copiar' }}
                            </button>
                        </div>
                        <Textarea
                            v-if="editable"
                            v-model="localData.languages[lang.key].description"
                            :rows="5"
                            class="w-full !text-sm resize-none"
                            @input="emitUpdate"
                        />
                        <pre v-else class="bg-gray-50 border border-gray-200 rounded-lg px-3 py-2 text-sm text-gray-600 whitespace-pre-wrap leading-relaxed">{{ localData.languages[lang.key].description }}</pre>
                    </div>
                </div>
                <div v-else class="p-8 text-center text-gray-400 text-sm">
                    Sin datos para este idioma.
                </div>
            </TabPanel>
        </TabPanels>
    </Tabs>
</template>

<script setup>
import { ref, watch, computed } from 'vue';
import Tabs from 'primevue/tabs';
import TabList from 'primevue/tablist';
import Tab from 'primevue/tab';
import TabPanels from 'primevue/tabpanels';
import TabPanel from 'primevue/tabpanel';
import Textarea from 'primevue/textarea';
import InputText from 'primevue/inputtext';

const LANGUAGES = [
    { key: 'es', label: 'Español',   flag: '🇪🇸' },
    { key: 'en', label: 'English',   flag: '🇬🇧' },
    { key: 'pt', label: 'Português', flag: '🇧🇷' },
    { key: 'de', label: 'Deutsch',   flag: '🇩🇪' },
    { key: 'fr', label: 'Français',  flag: '🇫🇷' },
];

const props = defineProps({
    data:     { type: Object, required: true },
    editable: { type: Boolean, default: false },
});

const emit = defineEmits(['update']);

const activeTab = ref('prompts');
const copied    = ref('');
const localData = ref(JSON.parse(JSON.stringify(props.data)));

watch(() => props.data, (val) => {
    localData.value = JSON.parse(JSON.stringify(val));
}, { deep: true });

const images  = computed(() => localData.value?.prompts?.images ?? []);
const videos  = computed(() => localData.value?.prompts?.videos ?? []);

function emitUpdate() {
    emit('update', JSON.parse(JSON.stringify(localData.value)));
}

async function copyText(text, key) {
    await navigator.clipboard.writeText(text);
    copied.value = key;
    setTimeout(() => { copied.value = ''; }, 1800);
}
</script>
