<template>
    <AppLayout title="YouTube Research">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                YouTube Research
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <!-- Search Bar -->
                <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-6 mb-6">
                    <form @submit.prevent="performSearch">
                        <div class="flex gap-4">
                            <div class="flex-1">
                                <input
                                    v-model="searchQuery"
                                    type="text"
                                    placeholder="Enter search term (e.g., 'cooking shorts', 'gaming medium', 'tutorial long')"
                                    class="w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                                    required
                                />
                                <p class="mt-2 text-sm text-gray-500">
                                    💡 Tip: Add "short", "medium", or "long" to filter by video duration
                                </p>
                            </div>
                            <button
                                type="submit"
                                :disabled="searchForm.processing"
                                class="px-6 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700 disabled:opacity-50"
                            >
                                <span v-if="searchForm.processing">Searching...</span>
                                <span v-else>Search</span>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Current Results -->
                <div v-if="currentSearch" class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-6 mb-6">
                    <div class="flex justify-between items-center mb-4">
                        <div>
                            <h3 class="text-lg font-semibold">
                                Results for: "{{ currentSearch.search_term }}"
                                <span v-if="currentSearch.video_type" class="text-sm text-gray-500">
                                    ({{ currentSearch.video_type }} videos)
                                </span>
                            </h3>
                            <p class="text-sm text-gray-500">
                                {{ currentSearch.total_videos }} videos found
                            </p>
                        </div>
                    </div>

                    <!-- Results Table -->
                    <div v-if="currentSearch.results && currentSearch.results.length > 0" class="overflow-x-auto">
                        <DataTable
                            :value="currentSearch.results"
                            paginator
                            :rows="10"
                            :rowsPerPageOptions="[10, 25, 50]"
                            stripedRows
                            sortField="performance_score"
                            :sortOrder="-1"
                            class="p-datatable-sm"
                        >
                            <Column field="thumbnail" header="Thumbnail" style="width: 150px">
                                <template #body="slotProps">
                                    <a :href="slotProps.data.youtube_url" target="_blank">
                                        <img
                                            :src="slotProps.data.thumbnail"
                                            :alt="slotProps.data.title"
                                            class="w-full h-auto rounded"
                                        />
                                    </a>
                                </template>
                            </Column>

                            <Column field="title" header="Video" style="min-width: 250px">
                                <template #body="slotProps">
                                    <div>
                                        <a
                                            :href="slotProps.data.youtube_url"
                                            target="_blank"
                                            class="text-blue-600 hover:underline font-medium"
                                        >
                                            {{ slotProps.data.title }}
                                        </a>
                                        <p class="text-sm text-gray-500">{{ slotProps.data.channel_title }}</p>
                                    </div>
                                </template>
                            </Column>

                            <Column field="view_count" header="Views" sortable style="width: 120px">
                                <template #body="slotProps">
                                    {{ formatNumber(slotProps.data.view_count) }}
                                </template>
                            </Column>

                            <Column field="like_count" header="Likes" sortable style="width: 120px">
                                <template #body="slotProps">
                                    {{ formatNumber(slotProps.data.like_count) }}
                                </template>
                            </Column>

                            <Column field="comment_count" header="Comments" sortable style="width: 120px">
                                <template #body="slotProps">
                                    {{ formatNumber(slotProps.data.comment_count) }}
                                </template>
                            </Column>

                            <Column field="performance_score" header="Performance" sortable style="width: 180px">
                                <template #body="slotProps">
                                    <div class="flex items-center gap-2">
                                        <span class="font-semibold">{{ slotProps.data.performance_text }}</span>
                                        <span class="text-xs text-gray-500">({{ slotProps.data.performance_score }})</span>
                                    </div>
                                </template>
                            </Column>

                            <Column style="width: 120px">
                                <template #body="slotProps">
                                    <a
                                        :href="slotProps.data.youtube_url"
                                        target="_blank"
                                        class="px-3 py-1 bg-red-600 text-white text-sm rounded hover:bg-red-700"
                                    >
                                        Watch
                                    </a>
                                </template>
                            </Column>
                        </DataTable>
                    </div>

                    <div v-else class="text-center py-8 text-gray-500">
                        No videos found for this search.
                    </div>
                </div>

                <!-- Search History -->
                <div v-if="researches.length > 0" class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-6">
                    <h3 class="text-lg font-semibold mb-4">Recent Searches</h3>
                    <div class="space-y-2">
                        <div
                            v-for="research in researches"
                            :key="research.id"
                            class="flex justify-between items-center p-3 hover:bg-gray-50 rounded-md"
                        >
                            <div class="flex-1">
                                <button
                                    @click="loadResearch(research.id)"
                                    class="text-left text-blue-600 hover:underline"
                                >
                                    {{ research.search_term }}
                                    <span v-if="research.video_type" class="text-gray-500">
                                        ({{ research.video_type }})
                                    </span>
                                </button>
                                <p class="text-sm text-gray-500">
                                    {{ research.total_videos }} videos • {{ formatDate(research.created_at) }}
                                </p>
                            </div>
                            <button
                                @click="deleteResearch(research.id)"
                                class="text-red-600 hover:text-red-800 text-sm"
                            >
                                Delete
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<script setup>
import { ref } from 'vue';
import { useForm, router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';

const props = defineProps({
    researches: Array,
    currentSearch: Object,
});

const page = usePage();
const searchQuery = ref('');
const searchForm = useForm({
    query: '',
});

// Check for flash currentSearch
if (page.props.flash?.currentSearch) {
    props.currentSearch = page.props.flash.currentSearch;
}

const performSearch = () => {
    searchForm.query = searchQuery.value;
    searchForm.post(route('youtube-research.search'), {
        preserveScroll: true,
        onSuccess: () => {
            searchQuery.value = '';
        },
    });
};

const loadResearch = (id) => {
    router.get(route('youtube-research.show', id));
};

const deleteResearch = (id) => {
    if (confirm('Are you sure you want to delete this research?')) {
        router.delete(route('youtube-research.destroy', id), {
            preserveScroll: true,
        });
    }
};

const formatNumber = (num) => {
    return new Intl.NumberFormat().format(num);
};

const formatDate = (date) => {
    return new Date(date).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};
</script>
