<script setup lang="ts">
import { computed, ref, watch, onMounted } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import type { PageProps, User } from '@/types';
import { Badge } from '@/Components/ui/badge';
import { Alert } from '@/Components/ui/alert';
import {
    Sheet,
    SheetContent,
    SheetHeader,
    SheetTitle,
    SheetDescription,
} from '@/Components/ui/sheet';
import {
    LayoutDashboard,
    Store,
    Shirt,
    Settings,
    Receipt,
    Wallet,
    FileSpreadsheet,
    Users,
    Search,
    LogOut,
    Menu,
    WifiOff,
    HelpCircle,
    X,
    ChevronsLeft,
    ChevronsRight,
} from 'lucide-vue-next';

interface Props {
    title?: string;
    mainClass?: string;
}

const props = defineProps<Props>();

const page = usePage<PageProps>();
const user = computed<User | null>(() => page.props.auth?.user ?? null);
const userRole = computed(() => user.value?.role ?? 'cashier');

// Mobile drawer state
const isMobileMenuOpen = ref(false);
const isSidebarHovered = ref(
    typeof window !== 'undefined' && sessionStorage.getItem('andik_sidebar_hovered') === '1'
);
const isSidebarExpanded = computed(() => isDesktopSidebarOpen.value || isSidebarHovered.value);
let sidebarHoverTimer: ReturnType<typeof setTimeout> | null = null;

function handleSidebarMouseEnter() {
    if (sidebarHoverTimer) {
        clearTimeout(sidebarHoverTimer);
    }
    sidebarHoverTimer = setTimeout(() => {
        isSidebarHovered.value = true;
        if (typeof window !== 'undefined') {
            sessionStorage.setItem('andik_sidebar_hovered', '1');
        }
    }, 260);
}

function handleSidebarMouseLeave() {
    if (sidebarHoverTimer) {
        clearTimeout(sidebarHoverTimer);
        sidebarHoverTimer = null;
    }
    isSidebarHovered.value = false;
    if (typeof window !== 'undefined') {
        sessionStorage.removeItem('andik_sidebar_hovered');
    }
}

// Desktop sidebar collapse state (default collapsed so it only expands on >5s hover or explicit pin)
const isDesktopSidebarOpen = ref(false);

// Quick receipt search in topbar
const quickReceiptQuery = ref('');

function submitQuickReceiptLookup() {
    const q = quickReceiptQuery.value.trim();
    if (!q) {
        return;
    }
    router.visit(`/nota/${encodeURIComponent(q)}`);
}

onMounted(() => {
    const saved = localStorage.getItem('lms_desktop_sidebar_open');
    if (saved !== null) {
        isDesktopSidebarOpen.value = saved === 'true';
    }
    animateActiveSidebarTab();
});

function handleNavClick() {
    if (typeof window === 'undefined' || typeof document === 'undefined') return;
    const currentTabs = document.querySelectorAll<HTMLElement>('.sidebar-tab-active');
    for (const tab of currentTabs) {
        const rect = tab.getBoundingClientRect();
        if (rect.height > 0) {
            sessionStorage.setItem('andik_prev_nav_top', String(rect.top));
            break;
        }
    }
}

function animateActiveSidebarTab() {
    if (typeof window === 'undefined' || typeof document === 'undefined') return;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    const prevTopRaw = sessionStorage.getItem('andik_prev_nav_top');
    if (!prevTopRaw) return;
    sessionStorage.removeItem('andik_prev_nav_top');

    const prevTop = parseFloat(prevTopRaw);
    if (isNaN(prevTop)) return;

    const activeTabs = document.querySelectorAll<HTMLElement>('.sidebar-tab-active');
    activeTabs.forEach((tab) => {
        const rect = tab.getBoundingClientRect();
        if (rect.height === 0) return;
        const deltaY = prevTop - rect.top;
        if (Math.abs(deltaY) < 2 || Math.abs(deltaY) > 700) return;

        tab.animate(
            [
                { transform: `translateY(${deltaY}px)` },
                { transform: 'translateY(0)' },
            ],
            {
                duration: 420,
                easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
            }
        );
    });
}

function handleMenuToggle() {
    if (window.innerWidth < 1024) {
        isMobileMenuOpen.value = true;
    } else {
        isDesktopSidebarOpen.value = !isDesktopSidebarOpen.value;
        localStorage.setItem('lms_desktop_sidebar_open', String(isDesktopSidebarOpen.value));
    }
}

function toggleDesktopSidebar() {
    isDesktopSidebarOpen.value = !isDesktopSidebarOpen.value;
    localStorage.setItem('lms_desktop_sidebar_open', String(isDesktopSidebarOpen.value));
}

// WhatsApp Gateway tooltip state
const showWaTooltip = ref(false);

// Flash messages dismissal state
const dismissedFlashes = ref<Record<string, boolean>>({});

const flashMessages = computed(() => {
    const flash = page.props.flash || {};
    return [
        { type: 'success', message: flash.success },
        { type: 'error', message: flash.error },
        { type: 'warning', message: flash.warning },
        { type: 'info', message: flash.info },
    ].filter((item) => Boolean(item.message) && !dismissedFlashes.value[item.type + item.message]);
});

function dismissFlash(type: string, msg: string) {
    dismissedFlashes.value[type + msg] = true;
}

watch(
    () => page.props.flash,
    () => {
        dismissedFlashes.value = {};
    },
    { deep: true },
);

interface NavItem {
    name: string;
    href: string;
    icon: any;
    roles: ('owner' | 'cashier' | 'operator')[];
}

const navigationItems: NavItem[] = [
    {
        name: 'Kasir POS',
        href: '/pos',
        icon: Store,
        roles: ['owner', 'cashier'],
    },
    {
        name: 'Progres Cucian',
        href: '/production/station',
        icon: Shirt,
        roles: ['owner', 'operator'],
    },
    {
        name: 'Rekap Harian',
        href: '/owner/daily-recap',
        icon: FileSpreadsheet,
        roles: ['owner'],
    },
    {
        name: 'Pengeluaran Toko',
        href: '/owner/expenses',
        icon: Receipt,
        roles: ['owner', 'cashier'],
    },
    {
        name: 'Buku Piutang',
        href: '/owner/receivables',
        icon: Wallet,
        roles: ['owner'],
    },
    {
        name: 'Manajemen Staf',
        href: '/owner/users',
        icon: Users,
        roles: ['owner'],
    },
    {
        name: 'Pengaturan Toko',
        href: '/owner/settings',
        icon: Settings,
        roles: ['owner'],
    },
];

const filteredNav = computed(() => {
    return navigationItems.filter((item) => item.roles.includes(userRole.value as any));
});

const navGroups = computed(() => {
    const workspace = ['/pos', '/production/station'];
    const finance = ['/owner/daily-recap', '/owner/expenses', '/owner/receivables'];
    const system = ['/owner/users', '/owner/settings'];

    return [
        { label: 'Operasional', items: filteredNav.value.filter((i) => workspace.includes(i.href)) },
        { label: 'Keuangan', items: filteredNav.value.filter((i) => finance.includes(i.href)) },
        { label: 'Sistem', items: filteredNav.value.filter((i) => system.includes(i.href)) },
    ].filter((group) => group.items.length > 0);
});

function isCurrentRoute(href: string): boolean {
    const currentUrl = page.url.split('?')[0];
    if (href === '/dashboard') {
        return currentUrl === '/dashboard';
    }
    return currentUrl.startsWith(href);
}

const roleBadgeVariant = computed(() => {
    switch (userRole.value) {
        case 'owner':
            return 'default';
        case 'cashier':
            return 'cyan';
        case 'operator':
            return 'success';
        default:
            return 'secondary';
    }
});

const roleLabel = computed(() => {
    switch (userRole.value) {
        case 'owner':
            return 'Owner';
        case 'cashier':
            return 'Kasir';
        case 'operator':
            return 'Operator';
        default:
            return 'Staf';
    }
});

const userInitials = computed(() => {
    const name = user.value?.name?.trim() ?? '';
    const words = name.replace(/[^a-zA-Z0-9\s]/g, ' ').trim().split(/\s+/).filter(Boolean);
    if (words.length >= 2) {
        return (words[0][0] + words[1][0]).toUpperCase();
    }
    if (words.length === 1) {
        return words[0].slice(0, 2).toUpperCase();
    }
    return 'AL';
});
</script>

<template>
    <div class="fixed inset-0 flex overflow-hidden bg-bg font-body text-text antialiased">
        <Head :title="title ? `${title} - Andik Laundry` : 'Andik Laundry'" />

        <!-- 1. Left Desktop Sidebar (>= 1024px) -->
        <aside
            @mouseenter="handleSidebarMouseEnter"
            @mouseleave="handleSidebarMouseLeave"
            :class="[
                'hidden lg:flex lg:flex-col bg-gradient-to-br from-navy-950 via-navy-900 to-navy-800 text-white shrink-0 select-none transition-[width] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] z-30 overflow-hidden',
                isSidebarExpanded ? 'w-64' : 'w-[74px]',
            ]"
        >
            <!-- Sidebar Header -->
            <div
                class="h-14 shrink-0 flex items-center border-b border-white/10"
                :class="isSidebarExpanded ? 'justify-between px-4' : 'justify-center px-2'"
            >
                <Link
                    href="/"
                    class="flex items-center gap-2.5 group min-w-0 rounded-md focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-primary-500"
                    aria-label="Andik Laundry, halaman utama"
                >
                    <img
                        src="/images/logo-a.webp?v=1.4"
                        alt=""
                        class="h-7 w-auto shrink-0 object-contain transition-transform duration-[200ms] ease-standard group-hover:scale-105"
                        width="29"
                        height="28"
                        aria-hidden="true"
                    />
                    <span v-if="isSidebarExpanded" class="truncate font-heading font-extrabold text-sm text-white tracking-tight">
                        Andik Laundry
                    </span>
                </Link>
                <button
                    v-if="isDesktopSidebarOpen"
                    type="button"
                    class="h-8 w-8 flex items-center justify-center rounded-md text-text-on-dark-muted hover:text-white hover:bg-white/10 transition-colors cursor-pointer shrink-0 focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-primary-500"
                    @click="toggleDesktopSidebar"
                    title="Ciutkan menu samping"
                    aria-label="Ciutkan menu samping"
                >
                    <ChevronsLeft class="h-4 w-4" aria-hidden="true" />
                </button>
            </div>

            <!-- Navigation Links -->
            <div class="flex-1 overflow-y-auto py-4 space-y-5" :class="isSidebarExpanded ? 'px-3' : 'px-2'">
                <div v-for="group in navGroups" :key="group.label">
                    <div
                        v-if="isSidebarExpanded"
                        class="px-3 pb-1.5 text-[10px] font-bold uppercase tracking-[0.14em] text-slate-400"
                    >
                        {{ group.label }}
                    </div>
                    <div v-else class="mx-2 mb-2 border-t border-white/10" aria-hidden="true" />
                    <nav class="space-y-1" :aria-label="group.label">
                        <Link
                            v-for="item in group.items"
                            :key="item.href"
                            :href="item.href"
                            :title="!isSidebarExpanded ? item.name : undefined"
                            @click="handleNavClick"
                            :class="[
                                'group relative flex items-center min-h-[44px] text-[13px] font-medium transition-all duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-primary-500',
                                isSidebarExpanded ? 'gap-3 pl-1.5 pr-4 py-1.5' : 'justify-center p-1',
                                isCurrentRoute(item.href)
                                    ? isSidebarExpanded
                                        ? 'sidebar-tab-active bg-bg text-navy-950 font-semibold rounded-l-full rounded-r-none -mr-3 pr-6'
                                        : 'sidebar-tab-active bg-bg text-navy-950 font-semibold rounded-l-full rounded-r-none -mr-2 pr-3'
                                    : isSidebarExpanded
                                        ? 'rounded-l-full rounded-r-none -mr-3 pr-6 text-slate-300 hover:bg-white/10 hover:text-white'
                                        : 'rounded-full text-slate-300 hover:bg-white/10 hover:text-white',
                            ]"
                        >
                            <span
                                :class="[
                                    'flex h-8 w-8 shrink-0 items-center justify-center rounded-full transition-all duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] group-hover:scale-105',
                                    isCurrentRoute(item.href)
                                        ? 'bg-accent-500 text-navy-950 shadow-xs'
                                        : 'bg-transparent text-current',
                                ]"
                            >
                                <component :is="item.icon" class="h-4 w-4 shrink-0" aria-hidden="true" />
                            </span>
                            <span v-if="isSidebarExpanded" class="truncate">{{ item.name }}</span>
                            <span v-else class="sr-only">{{ item.name }}</span>
                        </Link>
                    </nav>
                </div>
            </div>

            <!-- Sidebar Bottom User Identity (matches clean workspace footer card) -->
            <div class="p-3 border-t border-white/10 shrink-0">
                <div
                    class="flex items-center rounded-md bg-navy-950/60 border border-white/10"
                    :class="isSidebarExpanded ? 'gap-2.5 px-3 py-2.5' : 'justify-center p-2'"
                >
                    <div class="h-8 w-8 rounded-md bg-primary-700 text-white flex items-center justify-center font-heading font-bold text-xs shrink-0">
                        {{ userInitials }}
                    </div>
                    <div v-if="isSidebarExpanded" class="min-w-0 flex-1">
                        <div class="flex items-center gap-1.5">
                            <span class="truncate text-xs font-semibold text-white">
                                {{ user?.name ?? 'Staf Toko' }}
                            </span>
                            <span class="shrink-0 rounded-sm bg-navy-800 border border-white/15 px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wider text-accent-500">
                                {{ roleLabel }}
                            </span>
                        </div>
                        <span class="block truncate text-[11px] text-text-on-dark-muted">
                            {{ user?.email ?? user?.phone ?? 'Andik Laundry' }}
                        </span>
                    </div>
                </div>

                <!-- Sidebar Bottom Logout -->
                <Link
                    href="/logout"
                    method="post"
                    as="button"
                    :title="!isSidebarExpanded ? 'Keluar dari Aplikasi' : undefined"
                    :class="[
                        'mt-2 flex w-full items-center rounded-xl min-h-[40px] text-xs font-semibold text-red-300 hover:bg-danger/20 hover:text-white transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-primary-500',
                        isSidebarExpanded ? 'gap-2.5 px-3 py-2' : 'justify-center px-0 py-2',
                    ]"
                    aria-label="Keluar dari Aplikasi"
                >
                    <LogOut class="h-4 w-4 shrink-0" aria-hidden="true" />
                    <span v-if="isSidebarExpanded" class="truncate">Keluar</span>
                    <span v-else class="sr-only">Keluar</span>
                </Link>
            </div>
        </aside>

        <!-- 2. Right Column: Compact Topbar + Scrollable Canvas -->
        <div class="flex-1 flex flex-col min-w-0 h-full overflow-hidden bg-bg">
            <!-- Top Header Bar -->
            <header class="relative h-15 shrink-0 bg-white/95 backdrop-blur-md border-b border-slate-200/80 shadow-[0_1px_10px_rgba(8,16,80,0.03)] px-4 sm:px-6 lg:pr-10 z-20 flex items-center">
                <div class="mx-auto w-full max-w-[1440px] flex items-center justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    <!-- Mobile Toggle Button (< lg) -->
                    <button
                        type="button"
                        class="lg:hidden inline-flex h-10 w-10 items-center justify-center rounded-xl border border-accent-500/40 bg-accent-100/60 text-navy-950 shadow-2xs hover:bg-accent-100 hover:border-accent-500 active:scale-95 cursor-pointer transition-all focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-accent-500"
                        @click="handleMenuToggle"
                        title="Buka menu samping"
                        aria-label="Buka menu samping"
                    >
                        <Menu class="h-5 w-5" aria-hidden="true" />
                    </button>

                    <!-- Mobile Brand (< lg) -->
                    <div class="flex lg:hidden items-center gap-2 min-w-0">
                        <span class="font-heading font-extrabold text-sm text-navy-950 truncate">Andik Laundry</span>
                    </div>

                    <!-- Page Title Context on Desktop -->
                    <div class="hidden lg:flex items-center gap-2.5 min-w-0">
                        <span class="h-5 w-1 rounded-full bg-gradient-to-b from-accent-500 to-navy-900 shrink-0" aria-hidden="true" />
                        <h1 class="font-heading font-bold text-base text-navy-950 tracking-tight truncate">
                            {{ title ?? 'Dashboard' }}
                        </h1>
                    </div>
                </div>

                <!-- Right Controls: Optional Status Slot -->
                <div class="flex items-center gap-2.5 shrink-0">
                    <slot name="topbar-status" />
                </div>
                </div>
            </header>

            <!-- Scrollable Content Canvas -->
            <div class="flex-1 overflow-y-auto bg-bg relative">
                <!-- Flash Messages -->
                <div v-if="flashMessages.length > 0" class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 pt-4 space-y-2">
                    <div v-for="flash in flashMessages" :key="flash.type" class="relative">
                        <Alert :variant="flash.type as any" class="pr-12">
                            {{ flash.message }}
                        </Alert>
                        <button
                            type="button"
                            class="absolute right-3 top-3 inline-flex h-7 w-7 items-center justify-center rounded-md text-text-muted hover:bg-black/5 hover:text-text focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-primary-500 transition-colors cursor-pointer"
                            @click="dismissFlash(flash.type, flash.message as string)"
                            aria-label="Tutup pemberitahuan"
                        >
                            <X class="h-4 w-4" />
                        </button>
                    </div>
                </div>

                <main :key="page.url.split('?')[0]" class="section-enter" :class="props.mainClass ?? 'p-4 sm:p-6 lg:p-8 max-w-7xl mx-auto w-full'">
                    <slot />
                </main>
            </div>
        </div>

        <!-- 3. Mobile Sliding Navigation Drawer (< 1024px) -->
        <Sheet v-model:open="isMobileMenuOpen">
            <SheetContent side="left" class="w-80 max-w-[85vw] bg-gradient-to-br from-navy-950 via-navy-900 to-navy-800 text-white border-r border-navy-800 p-0 flex flex-col h-full shadow-lg overflow-hidden">
                <!-- Mobile Drawer Header -->
                <SheetHeader class="p-5 bg-navy-950/35 border-b border-white/10 text-left">
                    <div class="flex items-center gap-3 pr-8">
                        <img
                            src="/images/logo-a.webp?v=1.4"
                            alt=""
                            class="h-8 w-auto shrink-0 object-contain"
                            width="33"
                            height="32"
                            aria-hidden="true"
                        />
                        <div class="truncate">
                            <SheetTitle class="text-white text-base font-heading font-extrabold leading-tight tracking-tight">
                                Andik Laundry
                            </SheetTitle>
                            <SheetDescription class="text-text-on-dark-muted text-xs font-medium">
                                Sistem Manajemen Toko
                            </SheetDescription>
                        </div>
                    </div>
                </SheetHeader>

                <!-- Navigation List -->
                <div class="py-4 px-3 space-y-5 flex-1 overflow-y-auto">
                    <div v-for="group in navGroups" :key="group.label">
                        <div class="px-3 pb-1.5 text-[10px] font-bold uppercase tracking-[0.14em] text-slate-400">
                            {{ group.label }}
                        </div>
                        <nav class="space-y-1" :aria-label="group.label">
                            <Link
                                v-for="item in group.items"
                                :key="item.href"
                                :href="item.href"
                                @click="() => { handleNavClick(); isMobileMenuOpen = false; }"
                                :class="[
                                    'group relative flex items-center gap-3 pl-1.5 pr-4 py-1.5 min-h-[44px] text-[13px] font-medium transition-all duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] cursor-pointer focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-primary-500',
                                    isCurrentRoute(item.href)
                                        ? 'sidebar-tab-active bg-bg text-navy-950 font-semibold rounded-l-full rounded-r-none -mr-3 pr-6'
                                        : 'rounded-l-full rounded-r-none -mr-3 pr-6 text-slate-300 hover:bg-white/10 hover:text-white',
                                ]"
                            >
                                <span
                                    :class="[
                                        'flex h-8 w-8 shrink-0 items-center justify-center rounded-full transition-all duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] group-hover:scale-105',
                                        isCurrentRoute(item.href)
                                            ? 'bg-accent-500 text-navy-950 shadow-xs'
                                            : 'bg-transparent text-current',
                                    ]"
                                >
                                    <component :is="item.icon" class="h-4 w-4 shrink-0" aria-hidden="true" />
                                </span>
                                <span class="truncate">{{ item.name }}</span>
                            </Link>
                        </nav>
                    </div>
                </div>

                <!-- Drawer Footer: User Profile & Logout -->
                <div class="p-3 border-t border-white/10 bg-navy-950/35 space-y-2">
                    <div class="flex items-center gap-2.5 p-2.5 rounded-md bg-navy-950/60 text-white border border-white/10">
                        <div class="h-8 w-8 rounded-md bg-primary-700 text-white flex items-center justify-center font-bold text-xs shrink-0">
                            {{ userInitials }}
                        </div>
                        <div class="truncate flex-1">
                            <span class="block text-xs font-bold text-white leading-tight truncate">{{ user?.name ?? 'Staf Toko' }}</span>
                            <span class="block text-[10px] text-text-on-dark-muted truncate">{{ user?.email ?? user?.phone ?? roleLabel }}</span>
                        </div>
                        <Badge :variant="roleBadgeVariant as any" class="text-[10px] shrink-0">
                            {{ roleLabel }}
                        </Badge>
                    </div>

                    <Link
                        href="/logout"
                        method="post"
                        as="button"
                        @click="isMobileMenuOpen = false"
                        class="flex w-full items-center gap-2.5 px-3 py-2 rounded-xl min-h-[40px] text-xs font-semibold text-red-300 hover:bg-danger/20 hover:text-white transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-primary-500"
                    >
                        <LogOut class="h-4 w-4 shrink-0" />
                        <span>Keluar</span>
                    </Link>
                </div>
            </SheetContent>
        </Sheet>
    </div>
</template>

<style scoped>
.sidebar-tab-active::before,
.sidebar-tab-active::after {
    content: '';
    position: absolute;
    right: 0;
    width: 16px;
    height: 16px;
    pointer-events: none;
}

.sidebar-tab-active::before {
    top: -16px;
    border-bottom-right-radius: 16px;
    box-shadow: 6px 6px 0 6px var(--color-bg, #f4f7fb);
}

.sidebar-tab-active::after {
    bottom: -16px;
    border-top-right-radius: 16px;
    box-shadow: 6px -6px 0 6px var(--color-bg, #f4f7fb);
}

.sidebar-tab-active {
    will-change: transform;
}

.section-enter {
    animation: sectionEnter 300ms cubic-bezier(0.22, 1, 0.36, 1) backwards;
}

@keyframes sectionEnter {
    from {
        opacity: 0;
        transform: translateY(12px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@media (prefers-reduced-motion: reduce) {
    .sidebar-tab-active,
    .section-enter {
        animation: none;
    }
}
</style>
