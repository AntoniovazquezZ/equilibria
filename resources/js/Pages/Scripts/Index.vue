<template>
    <AppLayout title="Scripts">
        <div class="p-4 md:p-6 max-w-screen-xl mx-auto">

            <!-- Header -->
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h1 class="text-2xl font-bold text-gray-800">Scripts</h1>
                    <p class="text-gray-500 text-sm mt-1">Guiones generados para YouTube Shorts</p>
                </div>
                <Button label="Nuevo Script" icon="pi pi-sparkles" @click="openGenerate" />
            </div>

            <!-- Stats bar -->
            <div class="grid grid-cols-3 gap-3 mb-6">
                <div class="bg-white border border-gray-200 rounded-xl p-4 text-center shadow-sm">
                    <div class="text-2xl font-bold text-gray-800">{{ scripts.length }}</div>
                    <div class="text-gray-500 text-sm">Total</div>
                </div>
                <div class="bg-white border border-green-200 rounded-xl p-4 text-center shadow-sm">
                    <div class="text-2xl font-bold text-green-600">{{ usedCount }}</div>
                    <div class="text-gray-500 text-sm">Usados</div>
                </div>
                <div class="bg-white border border-blue-200 rounded-xl p-4 text-center shadow-sm">
                    <div class="text-2xl font-bold text-blue-600">{{ pendingCount }}</div>
                    <div class="text-gray-500 text-sm">Pendientes</div>
                </div>
            </div>

            <!-- DataTable -->
            <div class="bg-white border border-gray-200 rounded-xl overflow-hidden shadow-sm">
                <DataTable
                    :value="filteredScripts"
                    :paginator="scripts.length > 10"
                    :rows="10"
                    dataKey="id"
                    sortField="created_at"
                    :sortOrder="-1"
                    tableStyle="min-width: 600px"
                >
                    <template #header>
                        <div class="flex items-center justify-between gap-3 p-2 flex-wrap">
                            <div class="flex items-center gap-2 flex-wrap">
                                <div class="flex gap-1">
                                    <button @click="statusFilter = 'all'" class="px-3 py-1.5 rounded-full text-xs border transition-colors" :class="statusFilter === 'all' ? 'bg-gray-700 border-gray-600 text-white' : 'border-gray-300 text-gray-500 hover:border-gray-400'">Todos</button>
                                    <button @click="statusFilter = 'pending'" class="px-3 py-1.5 rounded-full text-xs border transition-colors" :class="statusFilter === 'pending' ? 'bg-blue-600 border-blue-500 text-white' : 'border-gray-300 text-gray-500 hover:border-gray-400'">Pendientes</button>
                                    <button @click="statusFilter = 'used'" class="px-3 py-1.5 rounded-full text-xs border transition-colors" :class="statusFilter === 'used' ? 'bg-green-600 border-green-500 text-white' : 'border-gray-300 text-gray-500 hover:border-gray-400'">Usados</button>
                                </div>
                                <Select v-if="channelOptions.length > 1" v-model="channelFilter" :options="channelOptions" optionLabel="label" optionValue="value" class="!text-sm !py-0 w-48" placeholder="Canal..." />
                            </div>
                            <InputText v-model="searchQuery" placeholder="Buscar..." class="!text-sm !py-1.5 !px-3 w-56" />
                        </div>
                    </template>

                    <Column header="Usado" style="width: 80px">
                        <template #body="{ data }">
                            <ToggleSwitch :modelValue="data.used" @update:modelValue="toggleUsed(data)" :pt="{ slider: { class: data.used ? '!bg-green-500' : '' } }" />
                        </template>
                    </Column>

                    <Column field="title" header="Tema / Título" sortable style="min-width: 200px">
                        <template #body="{ data }">
                            <span class="font-medium cursor-pointer hover:text-blue-600 transition-colors" :class="data.used ? 'text-gray-400 line-through' : 'text-gray-800'" @click="openView(data)">{{ data.title }}</span>
                        </template>
                    </Column>

                    <Column field="channel" header="Canal" sortable style="width: 160px">
                        <template #body="{ data }">
                            <span v-if="data.channel" class="flex items-center gap-1.5 text-sm text-gray-700"><i class="pi pi-youtube text-red-500 text-xs"></i>{{ data.channel }}</span>
                            <span v-else class="text-gray-400 text-sm">—</span>
                        </template>
                    </Column>

                    <Column field="created_at" header="Fecha" sortable style="width: 110px">
                        <template #body="{ data }">
                            <span class="text-gray-500 text-sm">{{ data.created_at }}</span>
                        </template>
                    </Column>

                    <Column header="" style="width: 100px">
                        <template #body="{ data }">
                            <div class="flex items-center gap-1 justify-end">
                                <Button icon="pi pi-eye" size="small" severity="secondary" text rounded title="Ver" @click="openView(data)" />
                                <Button icon="pi pi-pencil" size="small" severity="secondary" text rounded title="Editar" @click="openEdit(data)" />
                                <Button icon="pi pi-trash" size="small" severity="danger" text rounded title="Eliminar" @click="confirmDelete(data)" />
                            </div>
                        </template>
                    </Column>

                    <template #empty>
                        <div class="text-center py-16">
                            <i class="pi pi-file-edit text-4xl text-gray-300 mb-3 block"></i>
                            <p class="text-gray-500">No hay scripts guardados aún</p>
                            <Button label="Generar primer script" icon="pi pi-sparkles" severity="secondary" class="mt-3" @click="openGenerate" />
                        </div>
                    </template>
                </DataTable>
            </div>
        </div>

        <!-- ===== GENERATE DIALOG ===== -->
        <Dialog
            v-model:visible="showGenerate"
            :header="generateStep === 'preview' ? generateForm.topicLabel : 'Nuevo Script'"
            modal
            :style="{ width: '900px', maxWidth: '97vw' }"
            :maximizable="true"
            :closable="generateStep !== 'loading'"
        >
            <!-- Step: form -->
            <div v-if="generateStep === 'form'" class="space-y-4 py-2">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Tema o idea del video *</label>
                    <InputText v-model="generateForm.topic" class="w-full" placeholder="ej: Un hombre que compra un piano viejo en una subasta" @keydown.enter="runGenerate" autofocus />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Canal</label>
                    <AutoComplete
                        v-model="generateForm.channel"
                        :suggestions="channelSuggestions"
                        @complete="searchChannels"
                        class="w-full"
                        inputClass="w-full"
                        placeholder="ej: MiCanal Faceless"
                        :dropdown="savedChannels.length > 0"
                    />
                </div>
                <p class="text-xs text-gray-400">La IA generará el script completo en 5 idiomas + prompts de imagen y video.</p>
            </div>

            <!-- Step: loading -->
            <div v-if="generateStep === 'loading'" class="flex flex-col items-center justify-center py-20 gap-4">
                <i class="pi pi-spin pi-spinner text-5xl text-blue-500"></i>
                <p class="text-gray-700 font-medium">Generando paquete completo en 5 idiomas...</p>
                <p class="text-xs text-gray-400">Esto puede tomar entre 20 y 40 segundos</p>
            </div>

            <!-- Step: preview -->
            <div v-if="generateStep === 'preview'" class="space-y-4 pb-2">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Título del script *</label>
                        <InputText v-model="generateForm.title" class="w-full" placeholder="Nombre para identificarlo" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Canal</label>
                        <AutoComplete
                            v-model="generateForm.channel"
                            :suggestions="channelSuggestions"
                            @complete="searchChannels"
                            class="w-full"
                            inputClass="w-full"
                            :dropdown="savedChannels.length > 0"
                        />
                    </div>
                </div>
                <ScriptContentTabs v-if="generatedData" :data="generatedData" :editable="false" />
            </div>

            <template #footer>
                <div v-if="generateStep === 'form'" class="flex justify-end gap-2">
                    <Button label="Cancelar" severity="secondary" @click="showGenerate = false" />
                    <Button label="Generar" icon="pi pi-sparkles" :disabled="!generateForm.topic.trim()" @click="runGenerate" />
                </div>
                <div v-if="generateStep === 'preview'" class="flex justify-between w-full">
                    <Button label="Regenerar" severity="secondary" icon="pi pi-refresh" @click="generateStep = 'form'" />
                    <Button label="Guardar Script" icon="pi pi-save" :loading="saving" :disabled="!generateForm.title?.trim()" @click="saveGenerated" />
                </div>
            </template>
        </Dialog>

        <!-- ===== VIEW DIALOG ===== -->
        <Dialog
            v-model:visible="showView"
            :header="viewingScript?.title"
            modal
            :style="{ width: '900px', maxWidth: '97vw' }"
            :maximizable="true"
        >
            <div v-if="viewingScript" class="space-y-3 pb-4">
                <div class="flex items-center gap-4 text-sm text-gray-500 pb-3 border-b border-gray-200">
                    <span v-if="viewingScript.channel"><i class="pi pi-youtube text-red-500 mr-1"></i>{{ viewingScript.channel }}</span>
                    <span><i class="pi pi-calendar mr-1"></i>{{ viewingScript.created_at }}</span>
                    <Tag :value="viewingScript.used ? 'Usado' : 'Pendiente'" :severity="viewingScript.used ? 'success' : 'info'" class="!text-xs" />
                </div>
                <ScriptContentTabs v-if="viewingScript.data" :data="viewingScript.data" :editable="false" />
                <div v-else class="text-center py-8 text-gray-400">
                    <i class="pi pi-info-circle text-2xl block mb-2"></i>
                    <p class="text-sm">Este script no tiene contenido estructurado.</p>
                </div>
            </div>

            <template #footer>
                <Button label="Cerrar" severity="secondary" @click="showView = false" />
                <Button
                    :label="viewingScript?.used ? 'Marcar como pendiente' : 'Marcar como usado'"
                    :icon="viewingScript?.used ? 'pi pi-times' : 'pi pi-check'"
                    :severity="viewingScript?.used ? 'secondary' : 'success'"
                    @click="toggleUsedFromView"
                />
                <Button label="Editar" icon="pi pi-pencil" severity="secondary" @click="editFromView" />
            </template>
        </Dialog>

        <!-- ===== EDIT DIALOG ===== -->
        <Dialog
            v-model:visible="showEdit"
            header="Editar Script"
            modal
            :style="{ width: '900px', maxWidth: '97vw' }"
            :maximizable="true"
        >
            <div class="space-y-4 pb-4">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Título *</label>
                        <InputText v-model="editForm.title" class="w-full" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Canal</label>
                        <AutoComplete
                            v-model="editForm.channel"
                            :suggestions="channelSuggestions"
                            @complete="searchChannels"
                            class="w-full"
                            inputClass="w-full"
                            :dropdown="savedChannels.length > 0"
                        />
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <ToggleSwitch v-model="editForm.used" />
                    <label class="text-sm text-gray-700">Marcar como usado</label>
                </div>
                <ScriptContentTabs v-if="editForm.data" :data="editForm.data" :editable="true" @update="editForm.data = $event" />
            </div>

            <template #footer>
                <Button label="Cancelar" severity="secondary" @click="showEdit = false" />
                <Button label="Guardar cambios" icon="pi pi-save" :loading="saving" :disabled="!editForm.title?.trim()" @click="submitEdit" />
            </template>
        </Dialog>

        <ConfirmDialog />
        <Toast />
    </AppLayout>
</template>

<script setup>
import { ref, computed, reactive } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import ScriptContentTabs from '@/Pages/Scripts/ScriptContentTabs.vue';
import { router } from '@inertiajs/vue3';
import axios from 'axios';
import { useToast } from 'primevue/usetoast';
import { useConfirm } from 'primevue/useconfirm';

import Button from 'primevue/button';
import Dialog from 'primevue/dialog';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import InputText from 'primevue/inputtext';
import AutoComplete from 'primevue/autocomplete';
import ToggleSwitch from 'primevue/toggleswitch';
import Tag from 'primevue/tag';
import Select from 'primevue/select';
import ConfirmDialog from 'primevue/confirmdialog';
import Toast from 'primevue/toast';

const props = defineProps({
    scripts: { type: Array, default: () => [] },
});

const toast   = useToast();
const confirm = useConfirm();

// ---- State ----
const scripts       = ref([...props.scripts]);
const statusFilter  = ref('all');
const searchQuery   = ref('');
const channelFilter = ref(null);
const saving        = ref(false);

// Generate dialog
const showGenerate  = ref(false);
const generateStep  = ref('form');
const generateForm  = reactive({ topic: '', channel: '', title: '', topicLabel: '' });
const generatedData = ref(null);

// View dialog
const showView      = ref(false);
const viewingScript = ref(null);

// Edit dialog
const showEdit  = ref(false);
const editForm  = reactive({ id: null, title: '', channel: '', data: null, used: false });

// ---- Computed ----
const usedCount    = computed(() => scripts.value.filter(s => s.used).length);
const pendingCount = computed(() => scripts.value.filter(s => !s.used).length);

const channelOptions = computed(() => {
    const channels = scripts.value.map(s => s.channel).filter(Boolean);
    const unique   = [...new Set(channels)].sort();
    return [{ label: 'Todos los canales', value: null }, ...unique.map(c => ({ label: c, value: c }))];
});

const savedChannels = computed(() => {
    const channels = scripts.value.map(s => s.channel).filter(Boolean);
    return [...new Set(channels)].sort();
});

const channelSuggestions = ref([]);
function searchChannels(event) {
    const q = (event.query ?? '').toLowerCase().trim();
    channelSuggestions.value = q
        ? savedChannels.value.filter(c => c.toLowerCase().includes(q))
        : [...savedChannels.value];
}

const filteredScripts = computed(() => {
    let list = scripts.value;
    if (statusFilter.value === 'used')    list = list.filter(s => s.used);
    else if (statusFilter.value === 'pending') list = list.filter(s => !s.used);
    if (channelFilter.value) list = list.filter(s => s.channel === channelFilter.value);
    if (searchQuery.value.trim()) {
        const q = searchQuery.value.toLowerCase();
        list = list.filter(s =>
            s.title.toLowerCase().includes(q) ||
            (s.channel || '').toLowerCase().includes(q)
        );
    }
    return list;
});

// ---- Generate flow ----
function openGenerate() {
    Object.assign(generateForm, { topic: '', channel: '', title: '', topicLabel: '' });
    generatedData.value = null;
    generateStep.value  = 'form';
    showGenerate.value  = true;
}

async function runGenerate() {
    if (!generateForm.topic.trim()) return;
    generateStep.value        = 'loading';
    generateForm.topicLabel   = generateForm.topic;
    generateForm.title        = generateForm.topic;

    try {
        const res = await axios.post(route('scripts.generate'), {
            topic:   generateForm.topic,
            channel: generateForm.channel || null,
        });
        generatedData.value = res.data.data;
        generateStep.value  = 'preview';
    } catch (err) {
        generateStep.value = 'form';
        const msg = err.response?.data?.error ?? 'Error al generar. Intenta de nuevo.';
        toast.add({ severity: 'error', summary: 'Error', detail: msg, life: 5000 });
    }
}

function saveGenerated() {
    if (!generateForm.title?.trim() || !generatedData.value) return;
    saving.value = true;

    router.post(route('scripts.store'), {
        title:   generateForm.title,
        channel: generateForm.channel || null,
        data:    generatedData.value,
    }, {
        preserveScroll: true,
        onSuccess: (page) => {
            scripts.value     = page.props.scripts;
            showGenerate.value = false;
            toast.add({ severity: 'success', summary: 'Script guardado', life: 3000 });
        },
        onError: () => toast.add({ severity: 'error', summary: 'Error al guardar', life: 3000 }),
        onFinish: () => { saving.value = false; },
    });
}

// ---- View ----
function openView(script) {
    viewingScript.value = script;
    showView.value      = true;
}

function toggleUsedFromView() {
    if (!viewingScript.value) return;
    toggleUsed(viewingScript.value);
    const updated = scripts.value.find(s => s.id === viewingScript.value.id);
    if (updated) viewingScript.value = { ...updated, used: !updated.used };
}

function editFromView() {
    showView.value = false;
    openEdit(viewingScript.value);
}

// ---- Edit ----
function openEdit(script) {
    Object.assign(editForm, {
        id:      script.id,
        title:   script.title,
        channel: script.channel || '',
        data:    script.data ? JSON.parse(JSON.stringify(script.data)) : null,
        used:    script.used,
    });
    showEdit.value = true;
}

function submitEdit() {
    if (!editForm.title?.trim()) return;
    saving.value = true;

    router.put(route('scripts.update', editForm.id), {
        title:   editForm.title,
        channel: editForm.channel || null,
        data:    editForm.data,
        used:    editForm.used,
    }, {
        preserveScroll: true,
        onSuccess: (page) => {
            scripts.value  = page.props.scripts;
            showEdit.value = false;
            toast.add({ severity: 'success', summary: 'Script actualizado', life: 3000 });
        },
        onError: () => toast.add({ severity: 'error', summary: 'Error al guardar', life: 3000 }),
        onFinish: () => { saving.value = false; },
    });
}

// ---- Toggle used (from table) ----
function toggleUsed(script) {
    router.post(route('scripts.toggleUsed', script.id), {}, {
        preserveScroll: true,
        onSuccess: (page) => { scripts.value = page.props.scripts; },
    });
}

// ---- Delete ----
function confirmDelete(script) {
    confirm.require({
        message:       `¿Eliminar "${script.title}"? Esta acción no se puede deshacer.`,
        header:        'Eliminar script',
        icon:          'pi pi-exclamation-triangle',
        acceptSeverity: 'danger',
        acceptLabel:   'Eliminar',
        rejectLabel:   'Cancelar',
        accept: () => {
            router.delete(route('scripts.destroy', script.id), {
                preserveScroll: true,
                onSuccess: (page) => {
                    scripts.value = page.props.scripts;
                    toast.add({ severity: 'success', summary: 'Script eliminado', life: 3000 });
                },
            });
        },
    });
}
</script>

<style scoped>
.line-clamp-1 {
    display: -webkit-box;
    -webkit-line-clamp: 1;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>
