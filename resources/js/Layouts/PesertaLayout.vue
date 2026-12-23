<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import {
    ChevronDown,
    ClipboardCheck,
    ClipboardList,
    LayoutDashboard,
    LogOut,
    Menu,
    Moon,
    MoreHorizontal,
    Sun,
    User,
    X,
} from 'lucide-vue-next';
import type { SharedPageProps } from '@/types';

defineProps<{
    title?: string;
}>();

const page = usePage<SharedPageProps>();
const user = computed(() => page.props.auth?.user);

const isExpanded = ref(true);
const isMobileOpen = ref(false);
const isHovered = ref(false);
const isDark = ref(false);
const userMenuOpen = ref(false);
const mobileAppMenuOpen = ref(false);
const userMenuRef = ref<HTMLDivElement | null>(null);

const showSidebarContent = computed(() => isExpanded.value || isHovered.value || isMobileOpen.value);

const userInitials = computed(() => {
    const name = user.value?.nama?.trim();
    if (!name) return 'PS';
    const parts = name.split(/\s+/);
    if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
    return (parts[0][0] + parts[1][0]).toUpperCase();
});

const navItems = [
    { label: 'Dashboard', href: '/dashboard', match: ['/dashboard'], icon: LayoutDashboard },
    { label: 'Profil', href: '/profile-p', match: ['/profile-p'], icon: User },
    {
        label: 'Ujian',
        href: '/tes',
        match: ['/tes', '/foto-diri', '/tes12', '/tes2', '/disc', '/papi', '/hasil-disc', '/hasil-papi', '/jawaban'],
        icon: ClipboardList,
    },
];

const isActive = (matchPaths: string[]) => matchPaths.some((p) => page.url.startsWith(p));

const toggleSidebar = () => {
    if (window.innerWidth < 1024) {
        isMobileOpen.value = !isMobileOpen.value;
    } else {
        isExpanded.value = !isExpanded.value;
    }
};

const toggleTheme = () => {
    isDark.value = !isDark.value;
    document.documentElement.classList.toggle('dark', isDark.value);
    try {
        localStorage.setItem('admin-theme', isDark.value ? 'dark' : 'light');
    } catch {
        // ignore storage errors
    }
};

const handleClickOutside = (event: MouseEvent) => {
    if (userMenuRef.value && !userMenuRef.value.contains(event.target as Node)) {
        userMenuOpen.value = false;
    }
};

onMounted(() => {
    isDark.value = document.documentElement.classList.contains('dark');
    document.addEventListener('click', handleClickOutside);
});

onBeforeUnmount(() => {
    document.removeEventListener('click', handleClickOutside);
});
</script>

<template>
    <div class="min-h-screen bg-gray-50 text-gray-900 dark:bg-gray-900 dark:text-white/90 lg:flex">
        <!-- Mobile Backdrop -->
        <div
            v-if="isMobileOpen"
            class="fixed inset-0 z-40 bg-gray-900/50 backdrop-blur-xs lg:hidden"
            @click="isMobileOpen = false"
        />

        <!-- TailAdmin Sidebar -->
        <aside
            :class="[
                'fixed top-0 left-0 z-50 flex h-screen flex-col border-r border-gray-200 bg-white px-5 transition-all duration-300 ease-in-out dark:border-gray-800 dark:bg-gray-900 lg:sticky',
                showSidebarContent ? 'w-[290px]' : 'w-[90px]',
                isMobileOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
            ]"
            @mouseenter="!isExpanded && (isHovered = true)"
            @mouseleave="isHovered = false"
        >
            <!-- Brand Header -->
            <div
                :class="[
                    'flex py-6',
                    !showSidebarContent ? 'lg:justify-center' : 'justify-between',
                ]"
            >
                <Link href="/dashboard" class="flex items-center gap-3">
                    <div
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-brand-500 text-white shadow-theme-xs"
                    >
                        <ClipboardCheck class="h-5 w-5" />
                    </div>
                    <span
                        v-if="showSidebarContent"
                        class="text-lg font-bold tracking-tight text-gray-900 dark:text-white"
                    >
                        Psikotes Online
                    </span>
                </Link>
                <button
                    type="button"
                    class="rounded-lg p-1.5 text-gray-500 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-800 lg:hidden"
                    @click="isMobileOpen = false"
                >
                    <X class="h-5 w-5" />
                </button>
            </div>

            <!-- Navigation -->
            <div class="no-scrollbar flex flex-1 flex-col overflow-y-auto duration-300 ease-linear">
                <nav class="mb-6 flex flex-col gap-6">
                    <div>
                        <h2
                            :class="[
                                'mb-3 flex text-xs leading-5 font-medium text-gray-400 uppercase',
                                !showSidebarContent ? 'lg:justify-center' : 'justify-start',
                            ]"
                        >
                            <template v-if="showSidebarContent">Menu Peserta</template>
                            <MoreHorizontal v-else class="h-4 w-4" />
                        </h2>

                        <ul class="flex flex-col gap-1.5">
                            <li v-for="item in navItems" :key="item.href">
                                <Link
                                    :href="item.href"
                                    :class="[
                                        'group menu-item',
                                        isActive(item.match) ? 'menu-item-active' : 'menu-item-inactive',
                                        !showSidebarContent ? 'lg:justify-center lg:px-2' : '',
                                    ]"
                                    @click="isMobileOpen = false"
                                >
                                    <component
                                        :is="item.icon"
                                        :class="[
                                            'h-5 w-5 shrink-0',
                                            isActive(item.match) ? 'menu-item-icon-active' : 'menu-item-icon-inactive',
                                        ]"
                                    />
                                    <span v-if="showSidebarContent" class="truncate">{{ item.label }}</span>
                                </Link>
                            </li>
                        </ul>
                    </div>
                </nav>
            </div>
        </aside>

        <!-- Main Column -->
        <div class="flex min-w-0 flex-1 flex-col">
            <header
                class="sticky top-0 z-30 flex w-full shrink-0 border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900 xl:border-b"
            >
                <div class="flex grow flex-col items-center justify-between xl:flex-row xl:px-6">
                    <div
                        class="flex w-full items-center justify-between gap-2 border-b border-gray-200 px-3 py-3 sm:gap-4 xl:justify-normal xl:border-b-0 xl:px-0 xl:py-4 dark:border-gray-800"
                    >
                        <button
                            type="button"
                            aria-label="Toggle Sidebar"
                            class="flex h-10 w-10 items-center justify-center rounded-lg border border-gray-200 text-gray-500 transition hover:bg-gray-100 dark:border-gray-800 dark:text-gray-400 dark:hover:bg-gray-800 lg:h-11 lg:w-11"
                            @click="toggleSidebar"
                        >
                            <X v-if="isMobileOpen" class="h-5 w-5" />
                            <Menu v-else class="h-5 w-5" />
                        </button>

                        <Link href="/dashboard" class="flex items-center gap-2 lg:hidden">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-500 text-white">
                                <ClipboardCheck class="h-4 w-4" />
                            </div>
                            <span class="text-sm font-bold text-gray-900 dark:text-white">Psikotes Online</span>
                        </Link>

                        <h1 class="hidden text-base font-semibold text-gray-800 dark:text-white/90 lg:block">
                            {{ title ?? 'Portal Peserta' }}
                        </h1>

                        <button
                            type="button"
                            aria-label="Toggle application menu"
                            class="flex h-10 w-10 items-center justify-center rounded-lg text-gray-700 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-800 xl:hidden"
                            @click="mobileAppMenuOpen = !mobileAppMenuOpen"
                        >
                            <MoreHorizontal class="h-5 w-5" />
                        </button>
                    </div>

                    <!-- Right Header Actions -->
                    <div
                        :class="[
                            'w-full items-center justify-between gap-4 px-5 py-4 shadow-theme-md xl:flex xl:justify-end xl:px-0 xl:shadow-none',
                            mobileAppMenuOpen ? 'flex' : 'hidden',
                        ]"
                    >
                        <div class="flex items-center gap-2 sm:gap-3">
                            <button
                                type="button"
                                aria-label="Toggle Dark Mode"
                                class="relative flex h-11 w-11 items-center justify-center rounded-full border border-gray-200 bg-white text-gray-500 transition-colors hover:bg-gray-100 hover:text-gray-700 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-white"
                                @click="toggleTheme"
                            >
                                <Sun v-if="isDark" class="h-5 w-5" />
                                <Moon v-else class="h-5 w-5" />
                            </button>
                        </div>

                        <!-- User Dropdown -->
                        <div ref="userMenuRef" class="relative">
                            <button
                                type="button"
                                class="flex items-center text-gray-700 dark:text-gray-400"
                                @click="userMenuOpen = !userMenuOpen"
                            >
                                <span
                                    class="mr-3 flex h-11 w-11 items-center justify-center rounded-full bg-brand-50 text-sm font-bold text-brand-600 ring-1 ring-brand-100 dark:bg-brand-500/15 dark:text-brand-400 dark:ring-brand-500/30"
                                >
                                    {{ userInitials }}
                                </span>
                                <span class="mr-1.5 block text-sm font-medium text-gray-700 dark:text-gray-200">
                                    {{ user?.nama ?? 'Peserta' }}
                                </span>
                                <ChevronDown
                                    :class="[
                                        'h-4 w-4 text-gray-500 transition-transform duration-200',
                                        userMenuOpen ? 'rotate-180' : '',
                                    ]"
                                />
                            </button>

                            <div
                                v-if="userMenuOpen"
                                class="absolute right-0 z-50 mt-4 flex w-[250px] flex-col rounded-2xl border border-gray-200 bg-white p-3 shadow-theme-lg dark:border-gray-800 dark:bg-gray-900"
                            >
                                <div class="border-b border-gray-200 pb-3 dark:border-gray-800">
                                    <span class="block text-sm font-semibold text-gray-800 dark:text-white/90">
                                        {{ user?.nama ?? 'Peserta' }}
                                    </span>
                                    <span class="mt-0.5 block text-xs text-gray-500 dark:text-gray-400">
                                        @{{ user?.username ?? 'peserta' }} · Peserta
                                    </span>
                                </div>

                                <ul class="flex flex-col gap-1 border-b border-gray-200 py-3 dark:border-gray-800">
                                    <li>
                                        <Link
                                            href="/profile-p"
                                            class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/5"
                                            @click="userMenuOpen = false"
                                        >
                                            <User class="h-4 w-4 text-gray-500 dark:text-gray-400" />
                                            <span>Profil Saya</span>
                                        </Link>
                                    </li>
                                </ul>

                                <Link
                                    href="/logout"
                                    method="post"
                                    as="button"
                                    class="mt-2 flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm font-medium text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/5"
                                >
                                    <LogOut class="h-4 w-4 text-gray-500 dark:text-gray-400" />
                                    <span>Keluar</span>
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <main class="mx-auto w-full max-w-(--breakpoint-2xl) flex-1 p-4 md:p-6">
                <slot />
            </main>
        </div>
    </div>
</template>
