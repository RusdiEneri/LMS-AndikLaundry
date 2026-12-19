<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { Plus, Minus, Scale, AlertTriangle, Clock, Truck, MapPin, ListFilter, Check, X, Trash2 } from 'lucide-vue-next';
import { formatRupiah } from '@/Support/whatsapp';
import type { ServiceItem } from './ServiceCard.vue';

export interface CartLineItem {
    service: ServiceItem;
    actual_qty: number;
    billed_qty: number;
    perfume?: string;
    item_condition_notes?: string;
    special_instructions?: string;
    discount_amount?: number;
    length?: number;
    width?: number;
    calculated_area?: number;
}

export interface TurnaroundTier {
    code: string;
    label: string;
    surcharge: number;
}

interface Props {
    items: CartLineItem[];
    turnaroundTiers: TurnaroundTier[];
    selectedTierCode: string;
    defaultMinWeight?: number;
    orderDiscount?: number;
    deliveryOption?: 'pickup' | 'delivery';
}

const props = withDefaults(defineProps<Props>(), {
    items: () => [],
    turnaroundTiers: () => [],
    selectedTierCode: 'reguler',
    defaultMinWeight: 2.0,
    orderDiscount: 0,
    deliveryOption: 'pickup',
});

const emits = defineEmits<{
    (e: 'update:selectedTierCode', code: string): void;
    (e: 'update:orderDiscount', discount: number): void;
    (e: 'update:deliveryOption', option: 'pickup' | 'delivery'): void;
    (e: 'update-qty', index: number, newQty: number): void;
    (e: 'remove-item', index: number): void;
    (e: 'clear-cart'): void;
}>();

function handleQtyStep(index: number, delta: number) {
    const item = props.items[index];
    if (!item) return;
    const isKg = item.service.unit.toLowerCase() === 'kg';
    const isMeterService = item.service.unit.toLowerCase() === 'm²' || (item.service as any).is_meter_service === true;
    const step = isKg ? 0.5 : (isMeterService ? 0.5 : 1);
    const nextQty = Math.max(0.1, Number((item.actual_qty + (delta * step)).toFixed(2)));
    emits('update-qty', index, nextQty);
}

function handleDirectQtyChange(index: number, event: Event) {
    const val = parseFloat((event.target as HTMLInputElement).value);
    if (!isNaN(val) && val > 0) {
        emits('update-qty', index, Math.max(0.01, Number(val.toFixed(2))));
    }
}

function calculateArea(item: CartLineItem) {
    if (item.length && item.width && item.length > 0 && item.width > 0) {
        item.calculated_area = Number((item.length * item.width).toFixed(2));
        item.billed_qty = item.calculated_area;
        item.actual_qty = item.calculated_area;
    }
}

function isKarpetService(item: CartLineItem): boolean {
    return item.service.unit.toLowerCase() === 'm²' || item.service.name.toLowerCase().includes('karpet');
}

const isSelectionMode = ref(false);
const selectedIndices = ref<number[]>([]);

const allSelected = computed(() => {
    return props.items.length > 0 && selectedIndices.value.length === props.items.length;
});

watch(() => props.items.length, (newLen) => {
    if (newLen === 0) {
        isSelectionMode.value = false;
        selectedIndices.value = [];
    } else {
        selectedIndices.value = selectedIndices.value.filter((i) => i < newLen);
    }
});

function toggleSelectionMode() {
    isSelectionMode.value = !isSelectionMode.value;
    selectedIndices.value = [];
}

function toggleSelectItem(index: number) {
    if (!isSelectionMode.value) return;
    const pos = selectedIndices.value.indexOf(index);
    if (pos === -1) {
        selectedIndices.value.push(index);
    } else {
        selectedIndices.value.splice(pos, 1);
    }
}

function toggleSelectAll() {
    if (allSelected.value) {
        selectedIndices.value = [];
    } else {
        selectedIndices.value = props.items.map((_, idx) => idx);
    }
}

function deleteSelectedItems() {
    if (selectedIndices.value.length === 0) return;
    if (selectedIndices.value.length === props.items.length) {
        emits('clear-cart');
    } else {
        [...selectedIndices.value]
            .sort((a, b) => b - a)
            .forEach((idx) => emits('remove-item', idx));
    }
    selectedIndices.value = [];
    isSelectionMode.value = false;
}
</script>

<template>
    <div class="space-y-3 pb-1">
        <div class="flex items-center justify-between gap-2">
            <span class="overline-label text-text-muted flex items-center space-x-1.5">
                <Scale class="h-4 w-4 text-text-muted" />
                <span>Daftar Cucian ({{ items.length }} Item)</span>
            </span>
            <button
                v-if="items.length > 0 && !isSelectionMode"
                type="button"
                @click="toggleSelectionMode"
                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-navy-950 text-xs font-semibold transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-primary-500"
                title="Pilih item untuk dihapus"
            >
                <ListFilter class="h-3.5 w-3.5 text-slate-600" aria-hidden="true" />
                <span>Pilih</span>
            </button>
            <button
                v-else-if="items.length > 0 && isSelectionMode"
                type="button"
                @click="toggleSelectionMode"
                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-red-200 bg-red-50/80 text-red-700 lg:border-slate-200 lg:bg-white lg:text-slate-600 hover:bg-red-50 hover:border-red-300 hover:text-red-700 text-xs font-semibold transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-red-400"
            >
                <X class="h-3.5 w-3.5" aria-hidden="true" />
                <span>Batal</span>
            </button>
        </div>

        <!-- Selection Toolbar -->
        <div
            v-if="isSelectionMode && items.length > 0"
            class="flex items-center justify-between gap-2 px-2.5 py-2 rounded-lg bg-slate-50 border border-slate-200/90"
        >
            <button
                type="button"
                @click="toggleSelectAll"
                class="inline-flex items-center gap-2 text-xs font-semibold text-navy-950 hover:text-accent-700 transition-colors cursor-pointer"
            >
                <span
                    :class="[
                        'h-4 w-4 rounded flex items-center justify-center border transition-colors',
                        allSelected ? 'bg-accent-500 border-accent-500 text-navy-950' : 'bg-white border-slate-300',
                    ]"
                >
                    <Check v-if="allSelected" class="h-3 w-3 stroke-[3]" />
                </span>
                <span>{{ allSelected ? 'Batal Pilih Semua' : 'Pilih Semua' }}</span>
            </button>

            <button
                type="button"
                :disabled="selectedIndices.length === 0"
                @click="deleteSelectedItems"
                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-red-600 hover:bg-red-700 disabled:bg-slate-200 disabled:text-slate-400 disabled:cursor-not-allowed text-white text-xs font-bold transition-colors cursor-pointer"
            >
                <Trash2 class="h-3.5 w-3.5" aria-hidden="true" />
                <span>Hapus{{ selectedIndices.length > 0 ? ` (${selectedIndices.length})` : '' }}</span>
            </button>
        </div>

        <div class="space-y-2">
            <div
                v-if="items.length === 0"
                class="py-3.5 px-4 flex flex-col items-center justify-center text-text-muted text-xs text-center border border-dashed border-border rounded-md bg-bg"
            >
                <div class="h-8 w-8 rounded-lg bg-accent-100 text-accent-700 border border-accent-500/30 flex items-center justify-center mb-1.5">
                    <Scale class="h-4 w-4" aria-hidden="true" />
                </div>
                <span class="font-semibold text-navy-950 text-xs">Keranjang cucian masih kosong</span>
                <span class="text-[11px] text-text-muted mt-0.5">Pilih layanan di kiri untuk mulai mencatat</span>
            </div>

            <TransitionGroup name="cart-item" tag="div" class="space-y-2">
                <div
                    v-for="(item, idx) in items"
                    :key="`${item.service.id}-${idx}`"
                    @click="isSelectionMode ? toggleSelectItem(idx) : undefined"
                    :class="[
                        'p-2.5 rounded-md border space-y-2 transition-colors duration-150',
                        isSelectionMode ? 'cursor-pointer select-none' : '',
                        isSelectionMode && selectedIndices.includes(idx)
                            ? 'bg-red-50/70 border-red-300'
                            : 'bg-accent-100/35 border-accent-500/35 hover:border-accent-500/70 hover:bg-accent-100/55',
                    ]"
                >
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-start gap-2.5 min-w-0">
                        <span
                            v-if="isSelectionMode"
                            :class="[
                                'mt-0.5 h-4 w-4 shrink-0 rounded flex items-center justify-center border transition-colors',
                                selectedIndices.includes(idx)
                                    ? 'bg-red-600 border-red-600 text-white'
                                    : 'bg-white border-slate-300',
                            ]"
                        >
                            <Check v-if="selectedIndices.includes(idx)" class="h-3 w-3 stroke-[3]" />
                        </span>

                        <div class="space-y-1 min-w-0">
                            <span class="font-heading font-bold text-xs sm:text-sm text-navy-950 block leading-tight">{{ item.service.name }}</span>
                            <div class="flex items-center space-x-2 text-[11px] text-text-muted">
                                <span class="font-mono font-semibold text-text tabular-nums">{{ formatRupiah(item.service.price) }}/{{ item.service.unit }}</span>
                            </div>

                            <div
                                v-if="item.item_condition_notes"
                                class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-pill text-[10px] bg-danger/10 text-danger font-semibold"
                            >
                                <AlertTriangle class="h-3 w-3 shrink-0" />
                                <span class="truncate max-w-[200px]">{{ item.item_condition_notes }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-2 border-t border-border" @click.stop>
                    <div class="flex items-center space-x-1.5">
                        <button
                            type="button"
                            @click="handleQtyStep(idx, -1)"
                            class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-border bg-bg text-text hover:bg-accent-100/50 hover:border-accent-500 hover:text-accent-700 transition-all duration-[120ms] ease-standard cursor-pointer focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-accent-500"
                            aria-label="Kurangi berat / jumlah"
                        >
                            <Minus class="h-3.5 w-3.5" />
                        </button>

                        <div class="flex items-center bg-surface border border-border rounded-md px-2.5 py-1 h-8">
                            <input
                                type="number"
                                step="0.1"
                                min="0.01"
                                :value="item.actual_qty"
                                @change="handleDirectQtyChange(idx, $event)"
                                class="w-12 text-center font-mono font-semibold text-xs text-text bg-transparent focus:outline-none tabular-nums"
                            />
                            <span class="text-[11px] font-medium text-text-muted ml-0.5">{{ item.service.unit }}</span>
                        </div>

                        <button
                            type="button"
                            @click="handleQtyStep(idx, 1)"
                            class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-border bg-bg text-text hover:bg-accent-100/50 hover:border-accent-500 hover:text-accent-700 transition-all duration-[120ms] ease-standard cursor-pointer focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-accent-500"
                            aria-label="Tambah berat / jumlah"
                        >
                            <Plus class="h-3.5 w-3.5" />
                        </button>
                    </div>

                    <div class="text-right">
                        <div class="font-sans font-semibold text-sm text-navy-950 tabular-nums">
                            {{ formatRupiah((item.calculated_area || item.billed_qty) * item.service.price) }}
                        </div>
                        <span
                            v-if="item.billed_qty > item.actual_qty"
                            class="text-[10px] text-danger font-semibold block"
                        >
                            Ditagih: {{ item.billed_qty }} {{ item.service.unit }} (Min {{ item.service.min_weight }} kg)
                        </span>
                    </div>
                    </div>
                </div>
            </TransitionGroup>
        </div>

        <div class="pt-2.5 border-t border-border space-y-1.5">
            <span class="overline-label text-text-muted flex items-center space-x-1.5">
                <Clock class="h-3.5 w-3.5 text-text-muted" aria-hidden="true" />
                <span>Kecepatan Pengerjaan</span>
            </span>
            <div class="grid grid-cols-2 gap-2">
                <button
                    v-for="(tier, tIdx) in turnaroundTiers"
                    :key="tier.code"
                    type="button"
                    @click="emits('update:selectedTierCode', tier.code)"
                    :class="[
                        'min-h-[44px] p-2.5 text-left rounded-md border text-xs transition-colors duration-[120ms] ease-standard cursor-pointer focus-visible:outline-none focus-visible:ring-3',
                        tIdx % 2 === 1 ? 'focus-visible:ring-primary-500' : 'focus-visible:ring-accent-500',
                        selectedTierCode === tier.code
                            ? (tIdx % 2 === 1
                                ? 'bg-primary-100/70 text-navy-950 border-primary-500 font-semibold'
                                : 'bg-accent-100/65 text-navy-950 border-accent-500 font-semibold')
                            : (tIdx % 2 === 1
                                ? 'bg-bg text-navy-950 border-border hover:bg-primary-100/50 hover:border-primary-500 font-medium'
                                : 'bg-bg text-navy-950 border-border hover:bg-accent-100/40 hover:border-accent-500 font-medium'),
                    ]"
                >
                    <span class="block text-xs leading-snug">{{ tier.label }}</span>
                    <span class="block text-[11px] text-text-muted font-mono mt-0.5 tabular-nums">
                        {{ tier.surcharge > 0 ? `+${formatRupiah(tier.surcharge)}/kg` : 'Tarif Standar' }}
                    </span>
                </button>
            </div>
        </div>

        <div class="pt-2.5 border-t border-border space-y-1.5">
            <span class="overline-label text-text-muted flex items-center space-x-1.5">
                <Truck class="h-3.5 w-3.5 text-text-muted" aria-hidden="true" />
                <span>Pilihan Pengantaran</span>
            </span>
            <div class="grid grid-cols-2 gap-2">
                <button
                    type="button"
                    @click="emits('update:deliveryOption', 'pickup')"
                    :class="[
                        'min-h-[44px] p-2.5 text-left rounded-md border text-xs transition-colors duration-[120ms] ease-standard cursor-pointer focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-accent-500',
                        deliveryOption === 'pickup'
                            ? 'bg-accent-100/65 text-navy-950 border-accent-500 font-semibold'
                            : 'bg-bg text-navy-950 border-border hover:bg-accent-100/40 hover:border-accent-500 font-medium',
                    ]"
                >
                    <span class="block truncate text-xs">Ambil Sendiri</span>
                    <span class="block text-[11px] text-text-muted font-normal mt-0.5">Datang ke lokasi</span>
                </button>
                <button
                    type="button"
                    @click="emits('update:deliveryOption', 'delivery')"
                    :class="[
                        'min-h-[44px] p-2.5 text-left rounded-md border text-xs transition-colors duration-[120ms] ease-standard cursor-pointer focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-primary-500',
                        deliveryOption === 'delivery'
                            ? 'bg-primary-100/70 text-navy-950 border-primary-500 font-semibold'
                            : 'bg-bg text-navy-950 border-border hover:bg-primary-100/50 hover:border-primary-500 font-medium',
                    ]"
                >
                    <span class="block truncate text-xs">Antar Jemput</span>
                    <span class="block text-[11px] text-text-muted font-normal mt-0.5">Free Ongkir Maks 3 km</span>
                </button>
            </div>
        </div>
    </div>
</template>

<style scoped>
.cart-item-enter-active {
    transition: all 240ms cubic-bezier(0.22, 1, 0.36, 1);
}
.cart-item-leave-active {
    transition: all 160ms ease-in;
}
.cart-item-enter-from {
    opacity: 0;
    transform: translateY(-6px) scale(0.98);
}
.cart-item-leave-to {
    opacity: 0;
    transform: translateX(10px);
}
</style>
