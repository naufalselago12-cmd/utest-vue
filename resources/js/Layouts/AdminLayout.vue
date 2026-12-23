<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    AtSign,
    BarChart3,
    CalendarClock,
    CheckCircle2,
    ChevronDown,
    ClipboardCheck,
    Eye,
    EyeOff,
    FileSpreadsheet,
    KeyRound,
    LayoutDashboard,
    ListChecks,
    Loader2,
    Lock,
    LogOut,
    Menu,
    Moon,
    MoreHorizontal,
    Save,
    Search,
    Settings,
    Sun,
    User,
    UserCog,
    UserPlus,
    Users,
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
const accountModalOpen = ref(false);
const showAccountPassword = ref(false);
const accountSaved = ref(false);
const quickSearch = ref('');
const quickSearchOpen = ref(false);
const searchInputRef = ref<HTMLInputElement | null>(null);
const userMenuRef = ref<HTMLDivElement | null>(null);

const toastMessage = ref<string | null>(null);
const toastType = ref<'success' | 'error'>('success');
let toastTimer: ReturnType<typeof setTimeout> | null = null;

const flashMessages: Record<string, string> = {
    update: 'Perubahan berhasil disimpan.',
    insert: 'Data baru berhasil ditambahkan.',
    update_soal: 'Soal berhasil diperbarui.',
    delete: 'Data berhasil dihapus.',
};

watch(
    () => [page.props.flash?.success, page.props.flash?.error],
    ([success, error]) => {
        const msg = error || (success ? (flashMessages[success] ?? success) : null);
        if (!msg) return;
        toastType.value = error ? 'error' : 'success';
        toastMessage.value = msg;
        if (toastTimer) clearTimeout(toastTimer);
        toastTimer = setTimeout(() => {
            toastMessage.value = null;
        }, 3500);
    },
);

const accountForm = useForm({
    id_user: user.value?.id ?? '',
    nama: user.value?.nama ?? '',
    username: user.value?.username ?? '',
    password: '',
});

const openAccountModal = () => {
    userMenuOpen.value = false;
    accountSaved.value = false;
    accountForm.id_user = user.value?.id ?? '';
    accountForm.nama = user.value?.nama ?? '';
    accountForm.username = user.value?.username ?? '';
    accountForm.password = '';
    accountModalOpen.value = true;
};

const submitAccount = () => {
    accountSaved.value = false;
    accountForm.post('/saveAdminSetting', {
        onSuccess: () => {
            accountForm.reset('password');
            accountSaved.value = true;
        },
    });
};

const showSidebarContent = computed(() => isExpanded.value || isHovered.value || isMobileOpen.value);

const userInitials = computed(() => {
    const name = user.value?.nama?.trim();
    if (!name) return 'AD';
    const parts = name.split(/\s+/);
    if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
    return (parts[0][0] + parts[1][0]).toUpperCase();
});

const navSections = [
    {
        label: 'Menu',
        items: [
            { label: 'Dashboard', href: '/admin-dashboard', match: ['/admin-dashboard'], icon: LayoutDashboard },
            { label: 'Undang Kandidat', href: '/admin/invitations', match: ['/admin/invitations'], icon: UserPlus },
            { label: 'Sesi Kode Akses', href: '/admin/sessions', match: ['/admin/sessions'], icon: KeyRound },
            { label: 'Daftar Peserta', href: '/daftar-peserta', match: ['/daftar-peserta'], icon: Users },
            { label: 'Kelola Soal Tes 1', href: '/kelola-soal-12', match: ['/kelola-soal-12'], icon: ListChecks },
            { label: 'Kelola Soal Tes 2', href: '/kelola-soal-2', match: ['/kelola-soal-2'], icon: ListChecks },
        ],
    },
    {
        label: 'Lainnya',
        items: [
            { label: 'Hasil Tes', href: '/hasil-tes', match: ['/hasil-tes', '/lihat-hasil-12'], icon: BarChart3 },
            {
                label: 'Laporan',
                href: '/laporan-hasil-tes',
                match: ['/laporan-hasil-tes', '/laporan-tes-1', '/laporan-tes-2'],
                icon: FileSpreadsheet,
            },
            { label: 'Pengaturan Tes', href: '/pengaturan-tes', match: ['/pengaturan-tes'], icon: Settings },
        ],
    },
];

const allNavItems = navSections.flatMap((s) => s.items);

const filteredNav = computed(() => {
    const q = quickSearch.value.trim().toLowerCase();
    if (!q) return allNavItems;
    return allNavItems.filter((item) => item.label.toLowerCase().includes(q));
});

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

const jumpToRoute = (href: string) => {
    quickSearchOpen.value = false;
    quickSearch.value = '';
    router.visit(href);
};

const handleKeyDown = (event: KeyboardEvent) => {
    if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault();
        searchInputRef.value?.focus();
        quickSearchOpen.value = true;
    } else if (event.key === 'Escape') {
        quickSearchOpen.value = false;
        userMenuOpen.value = false;
        accountModalOpen.value = false;
    }
};

const handleClickOutside = (event: MouseEvent) => {
    if (userMenuRef.value && !userMenuRef.value.contains(event.target as Node)) {
        userMenuOpen.value = false;
    }
};

onMounted(() => {
    isDark.value = document.documentElement.classList.contains('dark');
    document.addEventListener('keydown', handleKeyDown);
    document.addEventListener('click', handleClickOutside);
});

onBeforeUnmount(() => {
    document.removeEventListener('keydown', handleKeyDown);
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
            <!-- Sidebar Logo Header -->
            <div
                :class="[
                    'flex py-6',
                    !showSidebarContent ? 'lg:justify-center' : 'justify-between',
                ]"
            >
                <Link href="/admin-dashboard" class="flex items-center gap-3">
                    <div
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-brand-500 text-white shadow-theme-xs"
                    >
                        <ClipboardCheck class="h-5 w-5" />
                    </div>
                    <span
                        v-if="showSidebarContent"
                        class="text-lg font-bold tracking-tight text-gray-900 dark:text-white"
                    >
                        Admin Psikotes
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

            <!-- Sidebar Navigation -->
            <div class="no-scrollbar flex flex-1 flex-col overflow-y-auto duration-300 ease-linear">
                <nav class="mb-6 flex flex-col gap-6">
                    <div v-for="section in navSections" :key="section.label">
                        <h2
                            :class="[
                                'mb-3 flex text-xs leading-5 font-medium text-gray-400 uppercase',
                                !showSidebarContent ? 'lg:justify-center' : 'justify-start',
                            ]"
                        >
                            <template v-if="showSidebarContent">{{ section.label }}</template>
                            <MoreHorizontal v-else class="h-4 w-4" />
                        </h2>

                        <ul class="flex flex-col gap-1.5">
                            <li v-for="item in section.items" :key="item.href">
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
            <!-- TailAdmin Header -->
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

                        <Link href="/admin-dashboard" class="flex items-center gap-2 lg:hidden">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-500 text-white">
                                <ClipboardCheck class="h-4 w-4" />
                            </div>
                            <span class="text-sm font-bold text-gray-900 dark:text-white">Admin Psikotes</span>
                        </Link>

                        <h1 class="hidden text-base font-semibold text-gray-800 dark:text-white/90 lg:block">
                            {{ title ?? 'Admin Panel' }}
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
                        <!-- Quick Search Bar -->
                        <div class="relative hidden xl:block">
                            <div class="relative xl:w-72">
                                <span class="pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2">
                                    <Search class="h-4 w-4 text-gray-500 dark:text-gray-400" />
                                </span>
                                <input
                                    ref="searchInputRef"
                                    v-model="quickSearch"
                                    type="text"
                                    placeholder="Cari menu..."
                                    class="h-10 w-full rounded-lg border border-gray-200 bg-transparent py-2 pr-14 pl-10 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-800 dark:bg-white/[0.03] dark:text-white/90 dark:placeholder:text-white/30"
                                    @focus="quickSearchOpen = true"
                                    @keydown.enter.prevent="filteredNav[0] && jumpToRoute(filteredNav[0].href)"
                                />
                                <button
                                    type="button"
                                    class="absolute top-1/2 right-2 inline-flex -translate-y-1/2 items-center gap-0.5 rounded-md border border-gray-200 bg-gray-50 px-1.5 py-0.5 text-[11px] text-gray-500 dark:border-gray-800 dark:bg-white/[0.03] dark:text-gray-400"
                                    @click="searchInputRef?.focus(); quickSearchOpen = true"
                                >
                                    <span>⌘</span>
                                    <span>K</span>
                                </button>
                            </div>

                            <div
                                v-if="quickSearchOpen && filteredNav.length"
                                class="absolute top-full left-0 z-50 mt-2 w-full rounded-xl border border-gray-200 bg-white p-2 shadow-theme-lg dark:border-gray-800 dark:bg-gray-900"
                            >
                                <button
                                    v-for="item in filteredNav"
                                    :key="item.href"
                                    type="button"
                                    class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm font-medium text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/5"
                                    @click="jumpToRoute(item.href)"
                                >
                                    <component :is="item.icon" class="h-4 w-4 text-gray-400" />
                                    <span>{{ item.label }}</span>
                                </button>
                            </div>
                        </div>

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
                                    {{ user?.nama ?? 'Admin' }}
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
                                        {{ user?.nama ?? 'Admin' }}
                                    </span>
                                    <span class="mt-0.5 block text-xs text-gray-500 dark:text-gray-400">
                                        @{{ user?.username ?? 'admin' }} · Administrator
                                    </span>
                                </div>

                                <ul class="flex flex-col gap-1 border-b border-gray-200 py-3 dark:border-gray-800">
                                    <li>
                                        <button
                                            type="button"
                                            class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm font-medium text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/5"
                                            @click="openAccountModal"
                                        >
                                            <UserCog class="h-4 w-4 text-gray-500 dark:text-gray-400" />
                                            <span>Pengaturan Akun</span>
                                        </button>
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

            <!-- Main Content -->
            <main class="mx-auto w-full max-w-(--breakpoint-2xl) flex-1 p-4 md:p-6">
                <slot />
            </main>
        </div>

        <!-- Global Flash Toast -->
        <div
            v-if="toastMessage"
            :class="[
                'fixed right-5 bottom-5 z-50 flex items-center gap-2.5 rounded-xl border px-4 py-3 text-sm font-medium shadow-theme-lg',
                toastType === 'error'
                    ? 'border-error-200 bg-error-50 text-error-700 dark:border-error-500/30 dark:bg-gray-900 dark:text-error-400'
                    : 'border-success-200 bg-success-50 text-success-700 dark:border-success-500/30 dark:bg-gray-900 dark:text-success-400',
            ]"
        >
            <CheckCircle2 class="h-4 w-4 shrink-0" />
            <span>{{ toastMessage }}</span>
        </div>

        <!-- Account Settings Modal -->
        <div
            v-if="accountModalOpen"
            class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 p-4 backdrop-blur-xs"
            @click.self="accountModalOpen = false"
        >
            <div class="w-full max-w-lg rounded-2xl border border-gray-200 bg-white shadow-theme-lg dark:border-gray-800 dark:bg-gray-900">
                <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4 dark:border-gray-800">
                    <div>
                        <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Pengaturan Akun Admin</h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Perbarui nama, username, atau password admin.</p>
                    </div>
                    <button
                        type="button"
                        class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-gray-800 dark:hover:text-gray-200"
                        @click="accountModalOpen = false"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <div class="p-6">
                    <div
                        v-if="accountSaved"
                        class="mb-4 flex items-center gap-2.5 rounded-xl border border-success-200 bg-success-50 px-4 py-3 text-sm font-medium text-success-700 dark:border-success-500/30 dark:bg-success-500/15 dark:text-success-400"
                    >
                        <CheckCircle2 class="h-4 w-4 shrink-0" />
                        <span>Pengaturan akun berhasil disimpan.</span>
                    </div>

                    <form class="space-y-4" @submit.prevent="submitAccount">
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Nama</label>
                                <div class="relative">
                                    <User class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-gray-400" />
                                    <input
                                        v-model="accountForm.nama"
                                        type="text"
                                        required
                                        class="h-11 w-full rounded-lg border border-gray-300 bg-transparent py-2.5 pr-3.5 pl-10 text-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                                    />
                                </div>
                            </div>
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Username</label>
                                <div class="relative">
                                    <AtSign class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-gray-400" />
                                    <input
                                        v-model="accountForm.username"
                                        type="text"
                                        required
                                        class="h-11 w-full rounded-lg border border-gray-300 bg-transparent py-2.5 pr-3.5 pl-10 text-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                                    />
                                </div>
                                <p v-if="accountForm.errors.username" class="mt-1 text-xs text-error-600">
                                    {{ accountForm.errors.username }}
                                </p>
                            </div>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Password Baru (Opsional)</label>
                            <div class="relative">
                                <Lock class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-gray-400" />
                                <input
                                    v-model="accountForm.password"
                                    :type="showAccountPassword ? 'text' : 'password'"
                                    placeholder="Kosongkan jika tidak ingin mengubah"
                                    class="h-11 w-full rounded-lg border border-gray-300 bg-transparent py-2.5 pr-10 pl-10 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                                />
                                <button
                                    type="button"
                                    class="absolute top-1/2 right-3 -translate-y-1/2 rounded-md p-1 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200"
                                    @click="showAccountPassword = !showAccountPassword"
                                >
                                    <EyeOff v-if="showAccountPassword" class="h-4 w-4" />
                                    <Eye v-else class="h-4 w-4" />
                                </button>
                            </div>
                        </div>

                        <div class="flex justify-end gap-2 border-t border-gray-100 pt-4 dark:border-gray-800">
                            <button
                                type="button"
                                class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700"
                                @click="accountModalOpen = false"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                :disabled="accountForm.processing"
                                class="inline-flex items-center gap-2 rounded-lg bg-brand-500 px-5 py-2 text-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-600 disabled:opacity-60"
                            >
                                <Loader2 v-if="accountForm.processing" class="h-4 w-4 animate-spin" />
                                <Save v-else class="h-4 w-4" />
                                <span>Simpan Perubahan</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</template>
