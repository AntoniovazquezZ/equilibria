<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import Card from 'primevue/card';
import Button from 'primevue/button';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Tag from 'primevue/tag';
import FileUpload from 'primevue/fileupload';
import Image from 'primevue/image';
import Dropdown from 'primevue/dropdown';
import { FilterMatchMode } from '@primevue/core/api';

const props = defineProps({
    videos: Object,
    downloadPath: String,
    performanceOptions: Array,
});

const fileUploadRef = ref(null);

const filters = ref({
    performance: { value: null, matchMode: FilterMatchMode.EQUALS }
});

const selectedVideos = ref([]);

const deleteSelectedVideos = () => {
    if (selectedVideos.value.length === 0) {
        return;
    }

    if (confirm(`¿Eliminar ${selectedVideos.value.length} video(s) seleccionado(s)?`)) {
        const ids = selectedVideos.value.map(v => v.id);

        router.post(route('video-imports.bulk-delete'), { ids }, {
            preserveState: true,
            preserveScroll: true,
            onSuccess: () => {
                selectedVideos.value = [];
            },
        });
    }
};

const onUpload = (event) => {
    const formData = new FormData();
    formData.append('file', event.files[0]);

    router.post(route('video-imports.import'), formData, {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => {
            fileUploadRef.value.clear();
        },
    });
};

const downloadVideo = (video) => {
    if (confirm(`¿Descargar "${video.title}"?`)) {
        router.post(route('video-imports.download', video.id), {}, {
            preserveState: true,
            preserveScroll: true,
            onSuccess: () => {
                setTimeout(() => {
                    router.reload({ preserveState: true, preserveScroll: true });
                }, 2000);
            },
        });
    }
};

const deleteVideo = (video) => {
    if (confirm(`¿Eliminar "${video.title}"?`)) {
        router.delete(route('video-imports.destroy', video.id), {
            preserveState: true,
            preserveScroll: true,
        });
    }
};

const getStatusSeverity = (status) => {
    switch (status) {
        case 'completed':
            return 'success';
        case 'failed':
            return 'danger';
        case 'downloading':
            return 'info';
        default:
            return 'warning';
    }
};

const getStatusLabel = (status) => {
    switch (status) {
        case 'completed':
            return 'Descargado';
        case 'failed':
            return 'Fallido';
        case 'downloading':
            return 'Descargando';
        case 'pending':
            return 'Pendiente';
        default:
            return status;
    }
};

const formatNumber = (num) => {
    if (!num) return '0';
    return new Intl.NumberFormat('es-MX').format(num);
};

const formatFileSize = (bytes) => {
    if (!bytes) return 'N/A';
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(1024));
    return Math.round((bytes / Math.pow(1024, i)) * 100) / 100 + ' ' + sizes[i];
};

const openUrl = (url) => {
    window.open(url, '_blank');
};
</script>

<template>
    <AppLayout title="Importar Videos">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Importar Videos desde CSV
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-10xl mx-auto sm:px-6 lg:px-8">
                <!-- Upload Form -->
                <Card class="mb-6">
                    <template #content>
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Importar archivo CSV
                                </label>
                                <FileUpload
                                    ref="fileUploadRef"
                                    mode="basic"
                                    accept=".csv"
                                    :maxFileSize="10485760"
                                    @select="onUpload"
                                    chooseLabel="Seleccionar CSV"
                                    :auto="true"
                                />
                            </div>
                            <div class="text-sm text-gray-600 space-y-1">
                                <p><strong>Formato esperado:</strong></p>
                                <p class="text-xs">Columnas: Title, Channel, Type, Views, Likes, Comments, Performance, ThumbnailURL, URL, Search Term</p>
                                <p class="text-xs text-gray-500">💡 Ejemplo: storage/documents/Video Data-Grid view.csv</p>
                            </div>
                        </div>
                    </template>
                </Card>

                <!-- Videos Table -->
                <Card>
                    <template #content>
                        <!-- Bulk Actions Toolbar -->
                        <div v-if="selectedVideos.length > 0" class="mb-4 p-3 bg-indigo-50 border border-indigo-200 rounded flex items-center justify-between">
                            <span class="text-sm font-medium text-indigo-700">
                                {{ selectedVideos.length }} video(s) seleccionado(s)
                            </span>
                            <Button
                                icon="pi pi-trash"
                                label="Eliminar seleccionados"
                                severity="danger"
                                @click="deleteSelectedVideos"
                                size="small"
                            />
                        </div>

                        <DataTable
                            :value="videos.data"
                            v-model:selection="selectedVideos"
                            :paginator="true"
                            :rows="20"
                            :totalRecords="videos.total"
                            dataKey="id"
                            class="p-datatable-sm"
                            :rowsPerPageOptions="[10, 20, 50, 100]"
                            paginatorTemplate="FirstPageLink PrevPageLink PageLinks NextPageLink LastPageLink CurrentPageReport RowsPerPageDropdown"
                            currentPageReportTemplate="Mostrando {first} a {last} de {totalRecords} videos"
                            filterDisplay="row"
                            v-model:filters="filters"
                            :globalFilterFields="['title', 'channel', 'search_term']"
                        >
                            <Column selectionMode="multiple" headerStyle="width: 3rem"></Column>
                            <template #empty>
                                <div class="text-center py-8 text-gray-400">
                                    <i class="pi pi-inbox text-4xl mb-2 block"></i>
                                    <p>No hay videos importados</p>
                                    <p class="text-sm mt-1">Sube un archivo CSV para comenzar</p>
                                </div>
                            </template>

                            <Column field="thumbnail_url" header="Miniatura" style="width: 120px">
                                <template #body="{ data }">
                                    <Image
                                        v-if="data.thumbnail_url"
                                        :src="data.thumbnail_url"
                                        alt="Thumbnail"
                                        width="100"
                                        preview
                                    />
                                </template>
                            </Column>

                            <Column field="title" header="Título" style="min-width: 300px">
                                <template #body="{ data }">
                                    <div class="flex flex-col gap-1">
                                        <span class="font-medium text-sm">{{ data.title }}</span>
                                        <span class="text-xs text-gray-500">{{ data.channel }}</span>
                                        <a
                                            :href="data.url"
                                            target="_blank"
                                            class="text-xs text-blue-600 hover:underline"
                                        >
                                            <i class="pi pi-external-link mr-1"></i>Ver en YouTube
                                        </a>
                                    </div>
                                </template>
                            </Column>

                            <Column field="views" header="Vistas" style="width: 100px">
                                <template #body="{ data }">
                                    {{ formatNumber(data.views) }}
                                </template>
                            </Column>

                            <Column field="likes" header="Likes" style="width: 100px">
                                <template #body="{ data }">
                                    {{ formatNumber(data.likes) }}
                                </template>
                            </Column>

                            <Column
                                field="performance"
                                header="Performance"
                                :showFilterMenu="false"
                                style="width: 200px"
                            >
                                <template #body="{ data }">
                                    <span class="text-sm">{{ data.performance }}</span>
                                </template>
                                <template #filter="{ filterModel, filterCallback }">
                                    <Dropdown
                                        v-model="filterModel.value"
                                        @change="filterCallback()"
                                        :options="performanceOptions"
                                        placeholder="Todos"
                                        class="p-column-filter"
                                        showClear
                                    >
                                        <template #option="slotProps">
                                            <span class="text-sm">{{ slotProps.option }}</span>
                                        </template>
                                    </Dropdown>
                                </template>
                            </Column>

                            <Column field="download_status" header="Estado" style="width: 120px">
                                <template #body="{ data }">
                                    <Tag
                                        :value="getStatusLabel(data.download_status)"
                                        :severity="getStatusSeverity(data.download_status)"
                                    />
                                </template>
                            </Column>

                            <Column field="file_size" header="Tamaño" style="width: 100px">
                                <template #body="{ data }">
                                    {{ formatFileSize(data.file_size) }}
                                </template>
                            </Column>

                            <Column header="Acciones" style="width: 150px">
                                <template #body="{ data }">
                                    <div class="flex gap-2">
                                        <Button
                                            v-if="data.download_status === 'pending' || data.download_status === 'failed'"
                                            icon="pi pi-download"
                                            severity="success"
                                            text
                                            rounded
                                            @click="downloadVideo(data)"
                                            v-tooltip.top="'Descargar video'"
                                        />
                                        <Button
                                            v-if="data.download_status === 'completed'"
                                            icon="pi pi-check"
                                            severity="success"
                                            text
                                            rounded
                                            disabled
                                            v-tooltip.top="'Ya descargado'"
                                        />
                                        <Button
                                            icon="pi pi-trash"
                                            severity="danger"
                                            text
                                            rounded
                                            @click="deleteVideo(data)"
                                            v-tooltip.top="'Eliminar'"
                                        />
                                    </div>
                                </template>
                            </Column>
                        </DataTable>

                        <div v-if="videos.data.length > 0" class="mt-4 p-4 bg-blue-50 border border-blue-200 rounded">
                            <p class="text-sm text-blue-800">
                                <i class="pi pi-info-circle mr-2"></i>
                                <strong>Total de videos:</strong> {{ videos.total }} |
                                <strong>Carpeta de descargas:</strong> <code class="bg-blue-100 px-2 py-1 rounded">{{ downloadPath }}</code>
                            </p>
                        </div>
                    </template>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>
