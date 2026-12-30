<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, Link, useForm, usePage, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import {
    Store,
    Sliders,
    Save,
    CheckCircle2,
    AlertCircle,
    Shirt,
    Plus,
    Pencil,
    Trash2,
    Power,
    Clock,
    Tag,
    X,
    Search,
    Zap,
} from 'lucide-vue-next';
import Button from '@/Components/ui/button/Button.vue';
import type { PageProps } from '@/types';

interface SettingsDictionary {
    store?: Record<string, any>;
    operational?: Record<string, any>;
    [key: string]: Record<string, any> | undefined;
}

export interface ServiceCategoryItem {
    id: number;
    name: string;
    slug: string;
    description?: string;
    is_active: boolean;
}

export interface ServiceTierItem {
    id: number;
    service_id: number;
    tier_name: string;
    tier_code: string;
    multiplier_factor: string | number;
    flat_surcharge: string | number;
    duration_hours: number;
    is_active: boolean;
}

export interface ServiceItem {
    id: number;
    category_id: number;
    code: string;
    name: string;
    description?: string;
    unit: string;
    base_price: string | number;
    min_weight?: string | number | null;
    estimated_duration_hours: number;
    is_active: boolean;
    category?: ServiceCategoryItem;
    tiers?: ServiceTierItem[];
}

const props = defineProps<{
    settings: SettingsDictionary;
    services?: ServiceItem[];
    categories?: ServiceCategoryItem[];
}>();

const page = usePage<PageProps>();
const flashSuccess = computed(() => page.props.flash?.success);
const flashError = computed(() => page.props.flash?.error);

// Active Tab state
type TabKey = 'services' | 'store' | 'operational';
const allowedTabs: TabKey[] = ['services', 'store', 'operational'];
const queryTab = typeof window !== 'undefined' ? new URLSearchParams(window.location.search).get('tab') : null;
const activeTab = ref<TabKey>(
    queryTab && allowedTabs.includes(queryTab as TabKey) ? (queryTab as TabKey) : 'services'
);

const tabs = [
    { key: 'services' as TabKey, label: 'Layanan & Tarif', icon: Shirt, desc: 'Katalog harga, varian & durasi' },
    { key: 'store' as TabKey, label: 'Identitas Outlet', icon: Store, desc: 'Profil toko & footer cetak' },
    { key: 'operational' as TabKey, label: 'Operasional', icon: Sliders, desc: 'Batas kas, cas & cuci ulang' },
];

// Reactive Form model
const form = useForm({
    // Store
    'store.name': props.settings.store?.['store.name'] ?? 'Andik Laundry',
    'store.phone': props.settings.store?.['store.phone'] ?? '6281234567890',
    'store.address': props.settings.store?.['store.address'] ?? '',
    'store.receipt_footer': props.settings.store?.['store.receipt_footer'] ?? '',

    // Operational
    'operational.default_min_weight': props.settings.operational?.['operational.default_min_weight'] ?? '3.00',
    'operational.customer_credit_ceiling': props.settings.operational?.['operational.customer_credit_ceiling'] ?? '150000.00',
    'operational.default_debt_due_days': props.settings.operational?.['operational.default_debt_due_days'] ?? 7,
    'operational.cashier_petty_cash_limit': props.settings.operational?.['operational.cashier_petty_cash_limit'] ?? '100000.00',
    'operational.max_rewash_limit': props.settings.operational?.['operational.max_rewash_limit'] ?? 2,
});

// -------------------------------------------------------------
// Service Catalog & Pricing Management State (Owner Control)
// -------------------------------------------------------------
const selectedCategory = ref<string>('all');
const serviceSearchQuery = ref<string>('');

const formatRupiah = (val: number | string) => {
    const num = Number(val) || 0;
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(num);
};

const formatUnitLabel = (unit: string) => {
    switch (unit) {
        case 'kg': return 'kg';
        case 'pcs': return 'pcs';
        case 'meter': return 'meter';
        case 'm2': return 'm²';
        default: return unit;
    }
};

const filteredServices = computed(() => {
    let list = props.services ?? [];
    if (selectedCategory.value !== 'all') {
        list = list.filter(s => s.category?.slug === selectedCategory.value || s.category_id === Number(selectedCategory.value));
    }
    if (serviceSearchQuery.value.trim()) {
        const q = serviceSearchQuery.value.toLowerCase();
        list = list.filter(s => s.name.toLowerCase().includes(q) || s.code.toLowerCase().includes(q));
    }
    return list;
});

const isServiceModalOpen = ref(false);
const isEditingService = ref(false);
const editingServiceId = ref<number | null>(null);

const serviceForm = useForm({
    name: '',
    category_id: props.categories?.[0]?.id ?? 1,
    unit: 'kg',
    base_price: 6000,
    min_weight: 2.0,
    estimated_duration_hours: 48,
    description: '',
    is_active: true,
    has_express: true,
    express_surcharge: 2000,
    express_duration_hours: 12,
});

const openCreateServiceModal = () => {
    isEditingService.value = false;
    editingServiceId.value = null;
    serviceForm.reset();
    serviceForm.clearErrors();
    serviceForm.name = '';
    serviceForm.category_id = props.categories?.[0]?.id ?? 1;
    serviceForm.unit = 'kg';
    serviceForm.base_price = 6000;
    serviceForm.min_weight = 2.0;
    serviceForm.estimated_duration_hours = 48;
    serviceForm.description = '';
    serviceForm.is_active = true;
    serviceForm.has_express = true;
    serviceForm.express_surcharge = 2000;
    serviceForm.express_duration_hours = 12;
    isServiceModalOpen.value = true;
};

const openEditServiceModal = (svc: ServiceItem) => {
    isEditingService.value = true;
    editingServiceId.value = svc.id;
    serviceForm.clearErrors();

    const ekspresTier = svc.tiers?.find(t => t.tier_code === 'ekspres');

    serviceForm.name = svc.name;
    serviceForm.category_id = svc.category_id;
    serviceForm.unit = svc.unit;
    serviceForm.base_price = Number(svc.base_price);
    serviceForm.min_weight = svc.min_weight ? Number(svc.min_weight) : (svc.unit === 'kg' ? 2.0 : 1.0);
    serviceForm.estimated_duration_hours = svc.estimated_duration_hours || 48;
    serviceForm.description = svc.description || '';
    serviceForm.is_active = Boolean(svc.is_active);
    serviceForm.has_express = Boolean(ekspresTier && ekspresTier.is_active);
    serviceForm.express_surcharge = ekspresTier ? Number(ekspresTier.flat_surcharge) : 2000;
    serviceForm.express_duration_hours = ekspresTier ? Number(ekspresTier.duration_hours) : 12;

    isServiceModalOpen.value = true;
};

const saveService = () => {
    if (isEditingService.value && editingServiceId.value) {
        serviceForm.put(`/owner/services/${editingServiceId.value}`, {
            preserveScroll: true,
            onSuccess: () => {
                isServiceModalOpen.value = false;
            },
        });
    } else {
        serviceForm.post('/owner/services', {
            preserveScroll: true,
            onSuccess: () => {
                isServiceModalOpen.value = false;
            },
        });
    }
};

const toggleServiceStatus = (svc: ServiceItem) => {
    router.patch(`/owner/services/${svc.id}/toggle-status`, {}, {
        preserveScroll: true,
    });
};

const confirmDeleteService = (svc: ServiceItem) => {
    if (confirm(`Yakin ingin menonaktifkan/menghapus layanan "${svc.name}" dari katalog?`)) {
        router.delete(`/owner/services/${svc.id}`, {
            preserveScroll: true,
        });
    }
};

const submitSettings = () => {
    // Transform flat form keys into required backend batch array: [{ key, value }]
    const payload = Object.entries(form.data()).map(([key, value]) => ({
        key,
        value: typeof value === 'boolean' ? (value ? 1 : 0) : value,
    }));

    form.transform(() => ({ settings: payload })).put('/owner/settings', {
        preserveScroll: true,
    });
};
</script>

<template>
    <AppLayout title="Pengaturan Toko & Bisnis">
        <div class="space-y-6">
            <!-- Header Title Banner (Sticky on Desktop) -->
            <div class="lg:sticky lg:top-0 lg:z-20 lg:bg-bg/95 lg:backdrop-blur-xs lg:pt-2 lg:-mt-2 lg:pb-2">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-surface p-4 sm:p-5 rounded-2xl border border-border shadow-xs lg:shadow-sm">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="font-heading text-lg sm:text-xl font-bold tracking-tight text-navy-950">Konfigurasi Operasional & Harga</h2>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] sm:text-xs font-bold uppercase tracking-wider bg-accent-100 text-accent-700">
                                Owner Control
                            </span>
                        </div>
                        <p class="text-xs sm:text-sm font-medium text-text-muted mt-1">Katalog layanan, identitas outlet, parameter operasional & batas piutang</p>
                    </div>
                </div>
            </div>

            <!-- Flash Message Banner -->
            <div
                v-if="flashSuccess"
                class="flex items-center gap-3 p-4 rounded-xl bg-success/10 border border-success/20 text-success font-semibold shadow-xs"
            >
                <CheckCircle2 class="w-5 h-5 text-success shrink-0 stroke-[2.5]" />
                <span class="text-sm">{{ flashSuccess }}</span>
            </div>

            <div
                v-if="flashError"
                class="flex items-center gap-3 p-4 rounded-xl bg-danger/10 border border-danger/20 text-danger font-semibold shadow-xs"
            >
                <AlertCircle class="w-5 h-5 text-danger shrink-0 stroke-[2.5]" />
                <span class="text-sm">{{ flashError }}</span>
            </div>

            <!-- Settings Layout: Compact Horizontal Pills on Mobile, Sticky Sidebar Tabs on Desktop -->
            <div class="grid grid-cols-1 lg:grid-cols-4 gap-4 lg:gap-6 lg:items-start">
                <!-- Navigation Tabs Rail -->
                <aside class="lg:col-span-1 lg:sticky lg:top-[8.5rem] lg:self-start lg:pb-6 space-y-4">
                    <div class="bg-surface rounded-2xl border border-border p-2 lg:p-3 shadow-xs flex lg:flex-col gap-1.5 overflow-x-auto lg:overflow-visible">
                        <button
                            v-for="tab in tabs"
                            :key="tab.key"
                            type="button"
                            @click="activeTab = tab.key"
                            :class="[
                                'shrink-0 lg:w-full flex items-center lg:items-start gap-2 lg:gap-3 px-3.5 py-2.5 lg:p-3 rounded-xl text-left transition-all min-h-[44px] lg:min-h-[48px] cursor-pointer whitespace-nowrap lg:whitespace-normal',
                                activeTab === tab.key
                                    ? 'bg-primary-600 text-white font-bold shadow-xs'
                                    : 'bg-surface text-text hover:bg-bg font-medium'
                            ]"
                        >
                            <component
                                :is="tab.icon"
                                :class="['w-4 h-4 lg:w-5 lg:h-5 lg:mt-0.5 shrink-0 stroke-[2.2]', activeTab === tab.key ? 'text-white' : 'text-text-muted']"
                            />
                            <div>
                                <div class="text-xs sm:text-sm font-bold leading-tight">{{ tab.label }}</div>
                                <div
                                    :class="[
                                        'hidden lg:block text-xs mt-0.5 leading-tight font-medium',
                                        activeTab === tab.key ? 'text-white/80' : 'text-text-muted'
                                    ]"
                                >
                                    {{ tab.desc }}
                                </div>
                            </div>
                        </button>
                    </div>

                    <!-- Quick Info Card (Desktop sidebar) -->
                    <div class="hidden lg:block bg-primary-50 rounded-2xl border border-primary-600/20 p-4 text-navy-900 shadow-xs space-y-2">
                        <div class="font-bold flex items-center gap-2 text-sm uppercase tracking-wide text-primary-600">
                            <CheckCircle2 class="w-4 h-4 stroke-[2.5]" />
                            Audit Compliance
                        </div>
                        <p class="text-xs font-medium leading-relaxed text-text">
                            Setiap perubahan parameter dicatat secara otomatis dalam buku audit digital yang tidak dapat dimanipulasi.
                        </p>
                    </div>
                </aside>

                <!-- Form & Content Panel -->
                <div class="lg:col-span-3">
                    <!-- Tab 0: Layanan & Tarif (POS Master Catalog CRUD) -->
                    <div v-show="activeTab === 'services'" class="space-y-6">
                        <!-- Header Card -->
                        <div class="bg-surface rounded-2xl border border-border p-5 sm:p-6 shadow-xs">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-border pb-4 mb-4">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <h2 class="text-lg sm:text-xl font-bold text-navy-900 tracking-tight">
                                            Katalog Layanan & Tarif
                                        </h2>
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-primary-50 text-primary-600">
                                            POS Realtime
                                        </span>
                                    </div>
                                    <p class="text-xs sm:text-sm font-medium text-text-muted mt-0.5">
                                        Kelola varian cuci, harga per kg/pcs, batas minimal timbangan, serta biaya kilat ekspres kasir.
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    @click="openCreateServiceModal"
                                    class="bg-accent-500 hover:bg-accent-600 text-navy-950 font-bold rounded-xl min-h-[44px] px-4 font-bold text-xs sm:text-sm flex items-center justify-center gap-2 cursor-pointer shadow-xs transition-colors shrink-0"
                                >
                                    <Plus class="w-4 h-4 stroke-[2.5]" />
                                    <span>+ Tambah Layanan</span>
                                </button>
                            </div>

                            <!-- Filter & Search Toolbar -->
                            <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 pt-1">
                                <!-- Category Pills -->
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <button
                                        type="button"
                                        @click="selectedCategory = 'all'"
                                        :class="[
                                            'px-3 py-1.5 rounded-xl text-xs font-semibold transition-all cursor-pointer',
                                            selectedCategory === 'all'
                                                ? 'bg-primary-600 text-white shadow-xs'
                                                : 'bg-surface text-text border border-border hover:bg-bg'
                                        ]"
                                    >
                                        Semua ({{ props.services?.length ?? 0 }})
                                    </button>
                                    <button
                                        v-for="cat in props.categories"
                                        :key="cat.id"
                                        type="button"
                                        @click="selectedCategory = cat.slug"
                                        :class="[
                                            'px-3 py-1.5 rounded-xl text-xs font-semibold transition-all cursor-pointer',
                                            selectedCategory === cat.slug
                                                ? 'bg-primary-600 text-white shadow-xs'
                                                : 'bg-surface text-text border border-border hover:bg-bg'
                                        ]"
                                    >
                                        {{ cat.name }}
                                    </button>
                                </div>

                                <!-- Search Bar -->
                                <div class="relative w-full sm:w-64">
                                    <Search class="w-4 h-4 text-text-muted absolute left-3 top-1/2 -translate-y-1/2 stroke-[2]" />
                                    <input
                                        v-model="serviceSearchQuery"
                                        type="text"
                                        placeholder="Cari layanan / kode..."
                                        class="w-full pl-9 pr-3 py-2 text-xs font-semibold rounded-xl border border-border bg-surface text-text shadow-xs focus:outline-hidden focus:border-primary-600 focus:ring-2 focus:ring-primary-100 transition"
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Empty State -->
                        <div
                            v-if="filteredServices.length === 0"
                            class="bg-surface rounded-2xl border border-border p-8 text-center shadow-xs space-y-3"
                        >
                            <Shirt class="w-12 h-12 mx-auto text-slate-300 stroke-[1.5]" />
                            <h3 class="text-base font-bold text-navy-900">Tidak ada layanan ditemukan</h3>
                            <p class="text-xs font-medium text-text-muted max-w-sm mx-auto">
                                Belum ada varian layanan yang cocok dengan kata kunci atau filter kategori yang dipilih.
                            </p>
                            <button
                                type="button"
                                @click="openCreateServiceModal"
                                class="inline-flex items-center gap-2 px-4 py-2 bg-accent-500 hover:bg-accent-600 text-navy-950 font-bold rounded-xl font-bold text-xs shadow-xs transition-colors"
                            >
                                <Plus class="w-4 h-4 stroke-[2.5]" />
                                Tambah Layanan Baru Sekarang
                            </button>
                        </div>

                        <!-- Services Grid Cards -->
                        <div v-else class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                            <div
                                v-for="svc in filteredServices"
                                :key="svc.id"
                                :class="[
                                    'bg-surface rounded-2xl border border-border p-4 shadow-xs hover:border-primary-600/40 hover:shadow-sm transition-all flex flex-col justify-between relative',
                                    !svc.is_active ? 'opacity-60 bg-bg/70' : ''
                                ]"
                            >
                                <!-- Card Header: Badges & Title -->
                                <div>
                                    <div class="flex items-center justify-between gap-2 mb-2">
                                        <span class="px-2.5 py-0.5 rounded-full bg-primary-50 text-primary-600 text-[10px] font-bold uppercase tracking-wider">
                                            {{ svc.category?.name ?? 'Layanan' }}
                                        </span>
                                        <span
                                            :class="[
                                                'px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider flex items-center gap-1 border',
                                                svc.is_active ? 'bg-success/10 text-emerald-700 border-success/20' : 'bg-bg text-text-muted border-border'
                                            ]"
                                        >
                                            <span :class="['w-1.5 h-1.5 rounded-full', svc.is_active ? 'bg-success/100' : 'bg-slate-400']"></span>
                                            {{ svc.is_active ? 'Aktif di POS' : 'Nonaktif' }}
                                        </span>
                                    </div>

                                    <h3 class="text-base font-bold text-navy-900 leading-snug">{{ svc.name }}</h3>
                                    <div class="text-[11px] font-mono font-medium text-text-muted mt-0.5">Kode: {{ svc.code }}</div>
                                    
                                    <p v-if="svc.description" class="text-xs font-medium text-text-muted mt-2 line-clamp-2">
                                        {{ svc.description }}
                                    </p>
                                </div>

                                <!-- Price & Specs Box -->
                                <div class="my-3 p-3 bg-bg border border-border rounded-xl space-y-1.5">
                                    <div class="flex items-baseline justify-between">
                                        <span class="text-xs font-semibold text-text-muted uppercase">Tarif Dasar:</span>
                                        <span class="text-base font-extrabold text-navy-900">
                                            {{ formatRupiah(svc.base_price) }} <span class="text-xs font-medium text-text-muted">/ {{ formatUnitLabel(svc.unit) }}</span>
                                        </span>
                                    </div>

                                    <div class="flex items-center justify-between text-xs font-medium text-text pt-1 border-t border-border/60">
                                        <span class="flex items-center gap-1">
                                            <Tag class="w-3.5 h-3.5 text-text-muted stroke-[2]" />
                                            Min. Order:
                                        </span>
                                        <span class="font-bold text-text">{{ svc.min_weight ? Number(svc.min_weight) : (svc.unit === 'kg' ? 2 : 1) }} {{ formatUnitLabel(svc.unit) }}</span>
                                    </div>

                                    <div class="flex items-center justify-between text-xs font-medium text-text">
                                        <span class="flex items-center gap-1">
                                            <Clock class="w-3.5 h-3.5 text-text-muted stroke-[2]" />
                                            Durasi Reguler:
                                        </span>
                                        <span class="font-bold text-text">{{ svc.estimated_duration_hours }} Jam ({{ Math.round(svc.estimated_duration_hours / 24) }} Hari)</span>
                                    </div>

                                    <!-- Ekspres Tier Indicator -->
                                    <div class="pt-1.5 border-t border-border/60">
                                        <div
                                            v-if="svc.tiers?.some(t => t.tier_code === 'ekspres' && t.is_active)"
                                            class="bg-warning/15 border border-warning/20 rounded-md p-1.5 text-[11px] font-bold text-warning flex items-center justify-between"
                                        >
                                            <span class="flex items-center gap-1">
                                                <Zap class="w-3.5 h-3.5 text-warning fill-warning stroke-[1.5]" />
                                                Kilat Ekspres:
                                            </span>
                                            <span class="font-extrabold text-navy-900">
                                                +{{ formatRupiah(svc.tiers?.find(t => t.tier_code === 'ekspres')?.flat_surcharge ?? 2000) }}
                                                <span class="text-[10px] font-normal text-text-muted">({{ svc.tiers?.find(t => t.tier_code === 'ekspres')?.duration_hours ?? 12 }} Jam)</span>
                                            </span>
                                        </div>
                                        <div v-else class="text-[11px] font-medium text-text-muted italic">
                                            Tanpa opsi pengerjaan ekspres
                                        </div>
                                    </div>
                                </div>

                                <!-- Action Buttons -->
                                <div class="flex items-center gap-2 pt-1 border-t border-border">
                                    <button
                                        type="button"
                                        @click="openEditServiceModal(svc)"
                                        class="flex-1 py-1.5 px-2 bg-surface hover:bg-bg border border-border rounded-xl text-xs font-bold text-text shadow-xs flex items-center justify-center gap-1.5 cursor-pointer transition-colors"
                                    >
                                        <Pencil class="w-3.5 h-3.5 stroke-[2]" />
                                        Edit
                                    </button>
                                    <button
                                        type="button"
                                        @click="toggleServiceStatus(svc)"
                                        :title="svc.is_active ? 'Nonaktifkan dari POS' : 'Aktifkan di POS'"
                                        :class="[
                                            'py-1.5 px-2.5 border rounded-xl text-xs font-bold shadow-xs flex items-center justify-center cursor-pointer transition-colors',
                                            svc.is_active ? 'bg-amber-50 hover:bg-amber-100 border-amber-200 text-amber-700' : 'bg-success/10 hover:bg-emerald-100 border-success/20 text-emerald-700'
                                        ]"
                                    >
                                        <Power class="w-3.5 h-3.5 stroke-[2]" />
                                    </button>
                                    <button
                                        type="button"
                                        @click="confirmDeleteService(svc)"
                                        title="Hapus Layanan"
                                        class="py-1.5 px-2.5 bg-danger/10 hover:bg-rose-100 border border-danger/20 rounded-xl text-xs font-bold text-danger shadow-xs flex items-center justify-center cursor-pointer transition-colors"
                                    >
                                        <Trash2 class="w-3.5 h-3.5 stroke-[2]" />
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- General Settings Form -->
                    <form v-show="activeTab !== 'services'" @submit.prevent="submitSettings" class="space-y-6">
                        <!-- Tab 1: Identitas Toko -->
                        <div v-show="activeTab === 'store'" class="bg-surface rounded-2xl border border-border p-6 shadow-xs space-y-6">
                            <div class="border-b border-border pb-4">
                                <h2 class="text-lg sm:text-xl font-bold text-navy-900 flex items-center gap-2.5 tracking-tight">
                                    <Store class="w-5 h-5 text-primary-600 stroke-[2]" />
                                    Profil & Identitas Toko
                                </h2>
                                <p class="text-xs sm:text-sm font-medium text-text-muted mt-0.5">Informasi resmi yang tertera pada nota cetak dan pesan pelanggan</p>
                            </div>

                            <div class="space-y-4">
                                <div>
                                    <label class="block text-xs font-bold text-text mb-1.5 uppercase tracking-wide">
                                        Nama Toko / Outlet <span class="text-rose-500">*</span>
                                    </label>
                                    <input
                                        v-model="form['store.name']"
                                        type="text"
                                        class="w-full px-3.5 py-2.5 rounded-xl border border-border bg-surface text-text font-semibold text-sm min-h-[44px] shadow-xs focus:outline-hidden focus:border-primary-600 focus:ring-2 focus:ring-primary-100 transition"
                                        placeholder="Contoh: Andik Laundry"
                                        required
                                    />
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-text mb-1.5 uppercase tracking-wide">
                                        Nomor WhatsApp Toko <span class="text-rose-500">*</span>
                                    </label>
                                    <input
                                        v-model="form['store.phone']"
                                        type="text"
                                        class="w-full px-3.5 py-2.5 rounded-xl border border-border bg-surface text-text font-semibold text-sm min-h-[44px] shadow-xs focus:outline-hidden focus:border-primary-600 focus:ring-2 focus:ring-primary-100 transition"
                                        placeholder="081234567890 / 6281234567890"
                                        required
                                    />
                                    <p class="text-xs font-medium text-text-muted mt-1">Nomor kontak resmi yang digunakan untuk pengiriman nota dan konfirmasi.</p>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-text mb-1.5 uppercase tracking-wide">
                                        Alamat Fisik Outlet
                                    </label>
                                    <textarea
                                        v-model="form['store.address']"
                                        rows="2"
                                        class="w-full px-3.5 py-2.5 rounded-xl border border-border bg-surface text-text font-semibold text-sm shadow-xs focus:outline-hidden focus:border-primary-600 focus:ring-2 focus:ring-primary-100 transition"
                                        placeholder="Alamat lengkap outlet untuk kepala nota..."
                                    ></textarea>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-text mb-1.5 uppercase tracking-wide">
                                        Catatan Kaki Nota (Receipt Footer)
                                    </label>
                                    <textarea
                                        v-model="form['store.receipt_footer']"
                                        rows="3"
                                        class="w-full px-3.5 py-2.5 rounded-xl border border-border bg-surface text-text font-semibold text-sm shadow-xs focus:outline-hidden focus:border-primary-600 focus:ring-2 focus:ring-primary-100 transition"
                                        placeholder="Syarat, ketentuan, dan garansi cuci bersih pada bagian bawah nota thermal..."
                                    ></textarea>
                                    <p class="text-xs font-medium text-text-muted mt-1">Dapat memuat teks panjang hingga ketentuan klaim kehilangan/kerusakan.</p>
                                </div>
                            </div>
                        </div>

                        <!-- Tab 2: Operasional -->
                        <div v-show="activeTab === 'operational'" class="bg-surface rounded-2xl border border-border p-6 shadow-xs space-y-6">
                            <div class="border-b border-border pb-4">
                                <h2 class="text-lg sm:text-xl font-bold text-navy-900 flex items-center gap-2.5 tracking-tight">
                                    <Sliders class="w-5 h-5 text-primary-600 stroke-[2]" />
                                    Batas & Ambang Batas Operasional
                                </h2>
                                <p class="text-xs sm:text-sm font-medium text-text-muted mt-0.5">Aturan kasir, minimum kiloan, plafon piutang, dan cuci ulang</p>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-text mb-1.5 uppercase tracking-wide">
                                        Cas Kiloan Minimum Default (kg)
                                    </label>
                                    <div class="relative">
                                        <input
                                            v-model="form['operational.default_min_weight']"
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            class="w-full pl-3.5 pr-12 py-2.5 rounded-xl border border-border bg-surface text-text font-semibold text-sm min-h-[44px] shadow-xs focus:outline-hidden focus:border-primary-600 focus:ring-2 focus:ring-primary-100 transition"
                                            required
                                        />
                                        <span class="absolute right-3.5 top-3 text-xs font-bold text-text-muted">KG</span>
                                    </div>
                                    <p class="text-xs font-medium text-text-muted mt-1">Berat pesanan kiloan di bawah angka ini akan dibulatkan ke batas ini.</p>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-text mb-1.5 uppercase tracking-wide">
                                        Plafon Piutang Pelanggan (Rp)
                                    </label>
                                    <div class="relative">
                                        <span class="absolute left-3.5 top-3 text-xs font-bold text-text-muted">RP</span>
                                        <input
                                            v-model="form['operational.customer_credit_ceiling']"
                                            type="number"
                                            step="1000"
                                            min="0"
                                            class="w-full pl-10 pr-3.5 py-2.5 rounded-xl border border-border bg-surface text-text font-semibold text-sm min-h-[44px] shadow-xs focus:outline-hidden focus:border-primary-600 focus:ring-2 focus:ring-primary-100 transition"
                                            required
                                        />
                                    </div>
                                    <p class="text-xs font-medium text-text-muted mt-1">Batas maksimal saldo belum lunas per pelanggan sebelum dicegat sistem.</p>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-text mb-1.5 uppercase tracking-wide">
                                        Jatuh Tempo Piutang (Hari)
                                    </label>
                                    <div class="relative">
                                        <input
                                            v-model.number="form['operational.default_debt_due_days']"
                                            type="number"
                                            min="1"
                                            class="w-full pl-3.5 pr-16 py-2.5 rounded-xl border border-border bg-surface text-text font-semibold text-sm min-h-[44px] shadow-xs focus:outline-hidden focus:border-primary-600 focus:ring-2 focus:ring-primary-100 transition"
                                            required
                                        />
                                        <span class="absolute right-3.5 top-3 text-xs font-bold text-text-muted">HARI</span>
                                    </div>
                                    <p class="text-xs font-medium text-text-muted mt-1">Tenggat pembayaran sebelum peringatan WhatsApp dikirim.</p>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-text mb-1.5 uppercase tracking-wide">
                                        Batas Kas Kecil Kasir (Rp)
                                    </label>
                                    <div class="relative">
                                        <span class="absolute left-3.5 top-3 text-xs font-bold text-text-muted">RP</span>
                                        <input
                                            v-model="form['operational.cashier_petty_cash_limit']"
                                            type="number"
                                            step="1000"
                                            min="0"
                                            class="w-full pl-10 pr-3.5 py-2.5 rounded-xl border border-border bg-surface text-text font-semibold text-sm min-h-[44px] shadow-xs focus:outline-hidden focus:border-primary-600 focus:ring-2 focus:ring-primary-100 transition"
                                            required
                                        />
                                    </div>
                                    <p class="text-xs font-medium text-text-muted mt-1">Pengeluaran kas kecil kasir di atas batas ini memerlukan persetujuan Owner.</p>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-text mb-1.5 uppercase tracking-wide">
                                        Batas Siklus Cuci Ulang (Maksimal)
                                    </label>
                                    <div class="relative">
                                        <input
                                            v-model.number="form['operational.max_rewash_limit']"
                                            type="number"
                                            min="1"
                                            max="5"
                                            class="w-full pl-3.5 pr-16 py-2.5 rounded-xl border border-border bg-surface text-text font-semibold text-sm min-h-[44px] shadow-xs focus:outline-hidden focus:border-primary-600 focus:ring-2 focus:ring-primary-100 transition"
                                            required
                                        />
                                        <span class="absolute right-3.5 top-3 text-xs font-bold text-text-muted">KALI</span>
                                    </div>
                                    <p class="text-xs font-medium text-text-muted mt-1">Jika cuci ulang melebihi batas ini, order dialihkan untuk review Owner.</p>
                                </div>
                            </div>
                        </div>

                        <!-- Sticky Actions Footer -->
                        <div class="bg-surface rounded-2xl border border-border p-5 shadow-xs flex flex-col sm:flex-row items-center justify-between gap-4">
                            <div class="text-xs sm:text-sm font-medium text-text-muted">
                                Pastikan seluruh parameter telah ditinjau sebelum disimpan ke database.
                            </div>
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="bg-accent-500 hover:bg-accent-600 text-navy-950 font-bold rounded-xl min-h-[46px] px-6 font-bold text-sm flex items-center justify-center gap-2 cursor-pointer shadow-xs transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                            >
                                <Save class="w-4 h-4 stroke-[2.5]" />
                                <span v-if="form.processing">Menyimpan...</span>
                                <span v-else>Simpan Pengaturan</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Quick Info Card (Mobile bottom) -->
            <div class="lg:hidden bg-primary-50 rounded-2xl border border-primary-600/20 p-4 text-navy-900 shadow-xs space-y-1.5">
                <div class="font-bold flex items-center gap-2 text-xs uppercase tracking-wide text-primary-600">
                    <CheckCircle2 class="w-4 h-4 stroke-[2.5]" />
                    Audit Compliance
                </div>
                <p class="text-xs font-medium leading-relaxed text-text">
                    Setiap perubahan parameter dicatat secara otomatis dalam buku audit digital yang tidak dapat dimanipulasi.
                </p>
            </div>
        </div>

        <!-- Modal Add / Edit Service -->
        <div
            v-if="isServiceModalOpen"
            class="fixed inset-0 z-50 flex items-center justify-center bg-navy-950/60 p-4 backdrop-blur-xs overflow-y-auto"
        >
            <div
                class="bg-surface rounded-3xl border border-border w-full max-w-lg shadow-2xl my-8 overflow-hidden animate-in fade-in zoom-in-95 duration-150"
            >
                <!-- Modal Header -->
                <div class="bg-navy-900 px-6 py-4 text-white flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <Shirt class="w-5 h-5 text-white stroke-[2]" />
                        <h3 class="font-bold text-lg text-white">
                            {{ isEditingService ? 'Edit Layanan & Harga' : 'Tambah Layanan Baru' }}
                        </h3>
                    </div>
                    <button
                        type="button"
                        @click="isServiceModalOpen = false"
                        class="w-8 h-8 rounded-xl bg-surface/10 hover:bg-surface/20 text-white flex items-center justify-center cursor-pointer transition-colors"
                    >
                        <X class="w-4 h-4 stroke-[2.5]" />
                    </button>
                </div>

                <!-- Modal Form Body -->
                <form @submit.prevent="saveService" class="p-6 space-y-4 max-h-[75vh] overflow-y-auto">
                    <!-- Nama Layanan -->
                    <div>
                        <label class="block text-xs font-bold text-text mb-1 uppercase tracking-wider">
                            Nama Layanan / Varian <span class="text-rose-500">*</span>
                        </label>
                        <input
                            v-model="serviceForm.name"
                            type="text"
                            required
                            placeholder="Contoh: Cuci Setrika Komplit"
                            class="w-full px-3.5 py-2 rounded-xl border border-border bg-surface text-text font-semibold text-sm shadow-xs focus:outline-hidden focus:border-primary-600 focus:ring-2 focus:ring-primary-100 transition"
                        />
                        <span v-if="serviceForm.errors.name" class="text-xs font-semibold text-rose-500 mt-1 block">
                            {{ serviceForm.errors.name }}
                        </span>
                    </div>

                    <!-- Kategori & Satuan Hitung -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-text mb-1 uppercase tracking-wider">
                                Kategori <span class="text-rose-500">*</span>
                            </label>
                            <select
                                v-model="serviceForm.category_id"
                                required
                                class="w-full px-3.5 py-2 rounded-xl border border-border bg-surface text-text font-semibold text-sm shadow-xs focus:outline-hidden focus:border-primary-600 focus:ring-2 focus:ring-primary-100 transition"
                            >
                                <option v-for="cat in props.categories" :key="cat.id" :value="cat.id">
                                    {{ cat.name }}
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-text mb-1 uppercase tracking-wider">
                                Satuan Hitung <span class="text-rose-500">*</span>
                            </label>
                            <select
                                v-model="serviceForm.unit"
                                required
                                class="w-full px-3.5 py-2 rounded-xl border border-border bg-surface text-text font-semibold text-sm shadow-xs focus:outline-hidden focus:border-primary-600 focus:ring-2 focus:ring-primary-100 transition"
                            >
                                <option value="kg">Kilogram (kg)</option>
                                <option value="pcs">Satuan (pcs)</option>
                                <option value="meter">Meter Persegi (meter / m²)</option>
                            </select>
                        </div>
                    </div>

                    <!-- Harga Dasar & Min Order -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-text mb-1 uppercase tracking-wider">
                                Harga Dasar (Rp) <span class="text-rose-500">*</span>
                            </label>
                            <input
                                v-model.number="serviceForm.base_price"
                                type="number"
                                min="0"
                                step="500"
                                required
                                placeholder="Contoh: 8000"
                                class="w-full px-3.5 py-2 rounded-xl border border-border bg-surface text-text font-semibold text-sm shadow-xs focus:outline-hidden focus:border-primary-600 focus:ring-2 focus:ring-primary-100 transition"
                            />
                            <span v-if="serviceForm.errors.base_price" class="text-xs font-semibold text-rose-500 mt-1 block">
                                {{ serviceForm.errors.base_price }}
                            </span>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-text mb-1 uppercase tracking-wider">
                                Minimal Order (Qty)
                            </label>
                            <input
                                v-model.number="serviceForm.min_weight"
                                type="number"
                                min="0.1"
                                step="0.5"
                                placeholder="Contoh: 2.0"
                                class="w-full px-3.5 py-2 rounded-xl border border-border bg-surface text-text font-semibold text-sm shadow-xs focus:outline-hidden focus:border-primary-600 focus:ring-2 focus:ring-primary-100 transition"
                            />
                            <p class="text-[10px] font-medium text-text-muted mt-1">Default 2 kg untuk kiloan, 1 pcs untuk satuan.</p>
                        </div>
                    </div>

                    <!-- Estimasi Durasi Reguler -->
                    <div>
                        <label class="block text-xs font-bold text-text mb-1 uppercase tracking-wider">
                            Estimasi Waktu Pengerjaan Reguler (Jam) <span class="text-rose-500">*</span>
                        </label>
                        <div class="flex items-center gap-2">
                            <input
                                v-model.number="serviceForm.estimated_duration_hours"
                                type="number"
                                min="1"
                                required
                                placeholder="48"
                                class="w-full px-3.5 py-2 rounded-xl border border-border bg-surface text-text font-semibold text-sm shadow-xs focus:outline-hidden focus:border-primary-600 focus:ring-2 focus:ring-primary-100 transition"
                            />
                            <span class="text-xs font-medium text-text-muted shrink-0">
                                = {{ Math.round(serviceForm.estimated_duration_hours / 24) }} Hari
                            </span>
                        </div>
                    </div>

                    <!-- Opsi Layanan Kilat / Ekspres -->
                    <div class="p-3.5 bg-bg border border-border rounded-xl space-y-3">
                        <label class="flex items-center gap-2.5 cursor-pointer">
                            <input
                                v-model="serviceForm.has_express"
                                type="checkbox"
                                class="w-4 h-4 rounded-md border-border text-primary-600 focus:ring-0 accent-primary-600 cursor-pointer"
                            />
                            <span class="text-xs font-bold text-text flex items-center gap-1">
                                <Zap class="w-3.5 h-3.5 text-warning fill-warning" />
                                Aktifkan Pilihan Kilat / Ekspres untuk Layanan Ini
                            </span>
                        </label>

                        <div v-if="serviceForm.has_express" class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-border">
                            <div>
                                <label class="block text-[11px] font-bold text-text mb-1">
                                    Biaya Tambahan Kilat (+Rp)
                                </label>
                                <input
                                    v-model.number="serviceForm.express_surcharge"
                                    type="number"
                                    min="0"
                                    step="500"
                                    placeholder="2000"
                                    class="w-full px-2.5 py-1.5 text-xs font-semibold rounded-lg border border-border bg-surface text-text"
                                />
                                <p class="text-[10px] font-medium text-text-muted mt-0.5">Biaya tambahan flat atau per kg</p>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-text mb-1">
                                    Durasi Kilat (Jam)
                                </label>
                                <input
                                    v-model.number="serviceForm.express_duration_hours"
                                    type="number"
                                    min="1"
                                    placeholder="12"
                                    class="w-full px-2.5 py-1.5 text-xs font-semibold rounded-lg border border-border bg-surface text-text"
                                />
                                <p class="text-[10px] font-medium text-text-muted mt-0.5">Misal 12 jam (pagi ambil sore)</p>
                            </div>
                        </div>
                    </div>

                    <!-- Deskripsi Singkat -->
                    <div>
                        <label class="block text-xs font-bold text-text mb-1 uppercase tracking-wider">
                            Deskripsi / Catatan Layanan (Opsional)
                        </label>
                        <textarea
                            v-model="serviceForm.description"
                            rows="2"
                            placeholder="Contoh: Cuci bersih, pengeringan mesin tumbler, parfum wangi, packing rapi."
                            class="w-full px-3.5 py-2 rounded-xl border border-border bg-surface text-text font-semibold text-xs shadow-xs focus:outline-hidden focus:border-primary-600 focus:ring-2 focus:ring-primary-100 transition"
                        ></textarea>
                    </div>

                    <!-- Checkbox Aktif -->
                    <label class="flex items-center gap-2 cursor-pointer pt-1">
                        <input
                            v-model="serviceForm.is_active"
                            type="checkbox"
                            class="w-4 h-4 rounded-md border-border text-primary-600 focus:ring-0 accent-primary-600 cursor-pointer"
                        />
                        <span class="text-xs font-bold text-text">
                            Layanan aktif dan langsung dapat dipilih kasir di menu POS
                        </span>
                    </label>

                    <!-- Modal Action Buttons -->
                    <div class="flex items-center justify-end gap-3 pt-3 border-t border-border">
                        <button
                            type="button"
                            @click="isServiceModalOpen = false"
                            class="px-4 py-2 border border-border rounded-xl text-xs font-bold bg-surface hover:bg-bg text-text shadow-xs cursor-pointer transition-colors"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="serviceForm.processing"
                            class="px-5 py-2 rounded-xl text-xs font-bold bg-accent-500 hover:bg-accent-600 text-navy-950 font-bold shadow-xs cursor-pointer transition-colors disabled:opacity-50"
                        >
                            {{ serviceForm.processing ? 'Menyimpan...' : (isEditingService ? 'Simpan Perubahan' : 'Tambahkan Layanan') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
