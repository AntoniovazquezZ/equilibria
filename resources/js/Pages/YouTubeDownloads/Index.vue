<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import Card from 'primevue/card';
import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Tag from 'primevue/tag';

const props = defineProps({
    downloads: Object,
    downloadPath: String,
});

const form = useForm({
    url: '',
});

const isSubmitting = ref(false);

const submitDownload = () => {
    if (!form.url.trim()) return;

    isSubmitting.value = true;
    form.post(route('youtube-downloads.store'), {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
        },
        onFinish: () => {
            isSubmitting.value = false;
            // Reload page to see updates
            setTimeout(() => {
                router.reload({ preserveState: true, preserveScroll: true });
            }, 2000);
        },
    });
};

const deleteDownload = (id) => {
    if (confirm('¿Eliminar esta descarga?')) {
        router.delete(route('youtube-downloads.destroy', id), {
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
            return 'Completado';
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

const formatFileSize = (bytes) => {
    if (!bytes) return 'N/A';
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(1024));
    return Math.round((bytes / Math.pow(1024, i)) * 100) / 100 + ' ' + sizes[i];
};

const openFileLocation = () => {
    alert(`Los videos se guardan en: ${props.downloadPath}`);
};
</script>

<template>
    <AppLayout title="YouTube Downloads">
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Descargar Videos de YouTube
                </h2>
                <Button
                    icon="pi pi-folder-open"
                    label="Ver carpeta"
                    outlined
                    @click="openFileLocation"
                    size="small"
                />
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <!-- Download Form -->
                <Card class="mb-6">
                    <template #content>
                        <form @submit.prevent="submitDownload" class="flex flex-col gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    URL del Video de YouTube
                                </label>
                                <div class="flex gap-3">
                                    <InputText
                                        v-model="form.url"
                                        placeholder="https://www.youtube.com/watch?v=..."
                                        class="flex-1"
                                        :disabled="isSubmitting"
                                    />
                                    <Button
                                        type="submit"
                                        icon="pi pi-download"
                                        label="Descargar"
                                        :loading="isSubmitting"
                                        :disabled="!form.url.trim() || isSubmitting"
                                    />
                                </div>
                            </div>
                            <div class="text-sm text-gray-600 space-y-1">
                                <p><strong>Carpeta de descarga:</strong> {{ downloadPath }}</p>
                                <p class="text-xs text-gray-500">
                                    💡 Los videos se descargan en formato MP4 con la mejor calidad disponible
                                </p>
                            </div>
                        </form>
                    </template>
                </Card>

                <!-- Downloads Table -->
                <Card>
                    <template #content>
                        <DataTable
                            :value="downloads.data"
                            :paginator="true"
                            :rows="10"
                            :totalRecords="downloads.total"
                            :lazy="false"
                            dataKey="id"
                            class="p-datatable-sm"
                            :rowsPerPageOptions="[5, 10, 20, 50]"
                            paginatorTemplate="FirstPageLink PrevPageLink PageLinks NextPageLink LastPageLink CurrentPageReport RowsPerPageDropdown"
                            currentPageReportTemplate="Mostrando {first} a {last} de {totalRecords} descargas"
                        >
                            <template #empty>
                                <div class="text-center py-8 text-gray-400">
                                    <i class="pi pi-inbox text-4xl mb-2 block"></i>
                                    <p>No hay descargas aún</p>
                                    <p class="text-sm mt-1">Ingresa una URL de YouTube arriba para comenzar</p>
                                </div>
                            </template>

                            <Column field="title" header="Título">
                                <template #body="{ data }">
                                    <div class="flex flex-col">
                                        <span class="font-medium">{{ data.title || 'Procesando...' }}</span>
                                        <span class="text-xs text-gray-500">{{ data.url }}</span>
                                    </div>
                                </template>
                            </Column>

                            <Column field="status" header="Estado" style="width: 150px">
                                <template #body="{ data }">
                                    <Tag
                                        :value="getStatusLabel(data.status)"
                                        :severity="getStatusSeverity(data.status)"
                                    />
                                </template>
                            </Column>

                            <Column field="duration" header="Duración" style="width: 120px">
                                <template #body="{ data }">
                                    {{ data.duration || 'N/A' }}
                                </template>
                            </Column>

                            <Column field="file_size" header="Tamaño" style="width: 120px">
                                <template #body="{ data }">
                                    {{ formatFileSize(data.file_size) }}
                                </template>
                            </Column>

                            <Column field="created_at" header="Fecha" style="width: 120px">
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
                                            text
                                            rounded
                                            @click="deleteDownload(data.id)"
                                            v-tooltip.top="'Eliminar'"
                                        />
                                    </div>
                                </template>
                            </Column>
                        </DataTable>

                        <div v-if="downloads.data.length > 0" class="mt-4 p-4 bg-yellow-50 border border-yellow-200 rounded">
                            <p class="text-sm text-yellow-800">
                                <i class="pi pi-info-circle mr-2"></i>
                                <strong>Nota:</strong> Los videos descargados están en: <code class="bg-yellow-100 px-2 py-1 rounded">{{ downloadPath }}</code>
                            </p>
                        </div>
                    </template>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>
