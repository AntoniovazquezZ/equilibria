<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import ApplicationMark from '@/Components/ApplicationMark.vue';
import Banner from '@/Components/Banner.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';

defineProps({
    title: String,
});

const sidebarOpen = ref(true);

const toggleSidebar = () => {
    sidebarOpen.value = !sidebarOpen.value;
};

const switchToTeam = (team) => {
    router.put(route('current-team.update'), {
        team_id: team.id,
    }, {
        preserveState: false,
    });
};

const logout = () => {
    router.post(route('logout'));
};

// Collapsible sections state
const finanzasOpen = ref(false);

const menuItems = [
    { name: 'Diario', route: 'journal.index', icon: 'pi pi-book' },
    { name: 'Pendientes', route: 'tasks.index', icon: 'pi pi-check-square' },
    { name: 'Quehaceres', route: 'chores.index', icon: 'pi pi-replay' },
    { name: 'Ejercicios', route: 'exercises.index', icon: 'pi pi-bolt' },
    { name: 'Calorías', route: 'calories.index', icon: 'pi pi-chart-bar' },
    { name: 'Tutor de Inglés', route: 'english-tutor.index', icon: 'pi pi-comments' },
    { name: 'Text-to-Speech', route: 'tts.index', icon: 'pi pi-volume-up' },
    { name: 'Compositor de Video', route: 'video-composer.index', icon: 'pi pi-video' },
    { name: 'Transcripciones', route: 'transcriptions.index', icon: 'pi pi-microphone' },
    { name: 'YouTube Downloads', route: 'youtube-downloads.index', icon: 'pi pi-youtube' },
    { name: 'Importar Videos CSV', route: 'video-imports.index', icon: 'pi pi-upload' },
    { name: 'YouTube Research', route: 'youtube-research.index', icon: 'pi pi-chart-line' },
    { name: 'Nichos YT', route: 'niche-search.index', icon: 'pi pi-sparkles' },
    { name: 'Scripts', route: 'scripts.index', icon: 'pi pi-file-edit' },
];

const finanzasItems = [
    { name: 'Dashboard', route: 'dashboard', icon: 'pi pi-home' },
    { name: 'Cuentas', route: 'accounts.index', icon: 'pi pi-wallet' },
    { name: 'Transacciones', route: 'transactions.all', icon: 'pi pi-list' },
    { name: 'Gastos', route: 'expenses.index', icon: 'pi pi-arrow-down' },
    { name: 'Ingresos', route: 'income.index', icon: 'pi pi-arrow-up' },
    { name: 'Presupuestos', route: 'budgets.index', icon: 'pi pi-calculator' },
    { name: 'Metas', route: 'goals.index', icon: 'pi pi-flag' },
];

const toggleFinanzas = () => {
    finanzasOpen.value = !finanzasOpen.value;
};
</script>

<template>
    <div>
        <Head :title="title" />

        <Banner />

        <div class="min-h-screen bg-gray-100">
            <!-- Sidebar -->
            <aside
                :class="[
                    'fixed top-0 left-0 z-40 h-screen transition-transform duration-300 ease-in-out bg-white border-r border-gray-200',
                    sidebarOpen ? 'translate-x-0' : '-translate-x-full'
                ]"
                style="width: 256px"
            >
                <div class="h-full flex flex-col" v-show="sidebarOpen">
                    <!-- Sidebar Header -->
                    <div class="flex items-center justify-between p-4 border-b border-gray-200">
                        <Link :href="route('dashboard')" class="flex items-center">
                            <ApplicationMark class="h-9 w-auto" />
                        </Link>
                        <button
                            @click="toggleSidebar"
                            class="p-2 rounded-lg text-gray-500 hover:bg-gray-100 lg:hidden"
                        >
                            <i class="pi pi-times text-xl"></i>
                        </button>
                    </div>

                    <!-- Navigation Links -->
                    <nav class="flex-1 overflow-y-auto p-4">
                        <ul class="space-y-2">
                            <!-- Finanzas Section (Collapsible) -->
                            <li>
                                <button
                                    @click="toggleFinanzas"
                                    class="w-full flex items-center justify-between px-4 py-3 rounded-lg transition-colors duration-150 text-gray-700 hover:bg-gray-100"
                                >
                                    <div class="flex items-center gap-3">
                                        <i class="pi pi-wallet text-lg"></i>
                                        <span class="font-medium">Finanzas</span>
                                    </div>
                                    <i :class="finanzasOpen ? 'pi pi-chevron-down' : 'pi pi-chevron-right'" class="text-sm"></i>
                                </button>

                                <!-- Finanzas Submenu -->
                                <ul v-show="finanzasOpen" class="mt-1 ml-4 space-y-1">
                                    <li v-for="item in finanzasItems" :key="item.route">
                                        <Link
                                            :href="route(item.route)"
                                            :class="[
                                                'flex items-center gap-3 px-4 py-2 rounded-lg transition-colors duration-150',
                                                route().current(item.route + '*')
                                                    ? 'bg-indigo-50 text-indigo-600 font-medium'
                                                    : 'text-gray-600 hover:bg-gray-100'
                                            ]"
                                        >
                                            <i :class="item.icon" class="text-base"></i>
                                            <span class="text-sm">{{ item.name }}</span>
                                        </Link>
                                    </li>
                                </ul>
                            </li>

                            <!-- Regular Menu Items -->
                            <li v-for="item in menuItems" :key="item.route">
                                <Link
                                    :href="route(item.route)"
                                    :class="[
                                        'flex items-center gap-3 px-4 py-3 rounded-lg transition-colors duration-150',
                                        route().current(item.route + '*')
                                            ? 'bg-indigo-50 text-indigo-600 font-medium'
                                            : 'text-gray-700 hover:bg-gray-100'
                                    ]"
                                >
                                    <i :class="item.icon" class="text-lg"></i>
                                    <span>{{ item.name }}</span>
                                </Link>
                            </li>
                        </ul>
                    </nav>
                </div>
            </aside>

            <!-- Main Content -->
            <div
                :class="[
                    'transition-all duration-300 ease-in-out',
                    sidebarOpen ? 'lg:ml-64' : 'ml-0'
                ]"
            >
                <!-- Top Bar -->
                <div class="bg-white border-b border-gray-200 sticky top-0 z-30">
                    <div class="px-4 sm:px-6 lg:px-8">
                        <div class="flex items-center justify-between h-16">
                            <!-- Hamburger Button -->
                            <button
                                @click="toggleSidebar"
                                class="p-2 rounded-lg text-gray-500 hover:bg-gray-100"
                            >
                                <i class="pi pi-bars text-xl"></i>
                            </button>

                            <!-- Page Title -->
                            <div class="flex-1 px-4">
                                <slot name="header" />
                            </div>

                            <!-- Right side actions -->
                            <div class="flex items-center gap-4">
                                <!-- Teams Dropdown (if enabled) -->
                                <Dropdown v-if="$page.props.jetstream.hasTeamFeatures" align="right" width="60">
                                    <template #trigger>
                                        <button class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm text-gray-700 hover:bg-gray-100 transition">
                                            {{ $page.props.auth.user.current_team.name }}
                                            <i class="pi pi-chevron-down text-xs"></i>
                                        </button>
                                    </template>

                                    <template #content>
                                        <div class="w-60">
                                            <!-- Team Management -->
                                            <div class="block px-4 py-2 text-xs text-gray-400">
                                                Administrar Equipo
                                            </div>

                                            <!-- Team Settings -->
                                            <DropdownLink :href="route('teams.show', $page.props.auth.user.current_team)">
                                                Configuración del Equipo
                                            </DropdownLink>

                                            <DropdownLink v-if="$page.props.jetstream.canCreateTeams" :href="route('teams.create')">
                                                Crear Nuevo Equipo
                                            </DropdownLink>

                                            <!-- Team Switcher -->
                                            <template v-if="$page.props.auth.user.all_teams.length > 1">
                                                <div class="border-t border-gray-200" />

                                                <div class="block px-4 py-2 text-xs text-gray-400">
                                                    Cambiar de Equipo
                                                </div>

                                                <template v-for="team in $page.props.auth.user.all_teams" :key="team.id">
                                                    <form @submit.prevent="switchToTeam(team)">
                                                        <DropdownLink as="button">
                                                            <div class="flex items-center">
                                                                <svg v-if="team.id == $page.props.auth.user.current_team_id" class="me-2 size-5 text-green-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                                </svg>

                                                                <div>{{ team.name }}</div>
                                                            </div>
                                                        </DropdownLink>
                                                    </form>
                                                </template>
                                            </template>
                                        </div>
                                    </template>
                                </Dropdown>

                                <!-- User Menu Dropdown -->
                                <Dropdown align="right" width="48">
                                    <template #trigger>
                                        <button class="flex items-center gap-2 px-3 py-2 rounded-lg hover:bg-gray-100 transition">
                                            <img
                                                v-if="$page.props.jetstream.managesProfilePhotos"
                                                class="h-8 w-8 rounded-full object-cover"
                                                :src="$page.props.auth.user.profile_photo_url"
                                                :alt="$page.props.auth.user.name"
                                            >
                                            <span class="hidden md:block text-sm font-medium text-gray-700">
                                                {{ $page.props.auth.user.name }}
                                            </span>
                                            <i class="pi pi-chevron-down text-xs text-gray-500"></i>
                                        </button>
                                    </template>

                                    <template #content>
                                        <!-- Account Management -->
                                        <div class="block px-4 py-2 text-xs text-gray-400">
                                            Administrar Cuenta
                                        </div>

                                        <DropdownLink :href="route('profile.show')">
                                            Perfil
                                        </DropdownLink>

                                        <DropdownLink v-if="$page.props.jetstream.hasApiFeatures" :href="route('api-tokens.index')">
                                            API Tokens
                                        </DropdownLink>

                                        <div class="border-t border-gray-200" />

                                        <!-- Authentication -->
                                        <form @submit.prevent="logout">
                                            <DropdownLink as="button">
                                                Cerrar Sesión
                                            </DropdownLink>
                                        </form>
                                    </template>
                                </Dropdown>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Page Content -->
                <main>
                    <slot />
                </main>
            </div>

            <!-- Overlay for mobile when sidebar is open -->
            <div
                v-if="sidebarOpen"
                @click="toggleSidebar"
                class="fixed inset-0 bg-black bg-opacity-50 z-20 lg:hidden"
            />
        </div>
    </div>
</template>

<style scoped>
/* Smooth transitions */
aside {
    box-shadow: 2px 0 8px rgba(0, 0, 0, 0.1);
}
</style>
