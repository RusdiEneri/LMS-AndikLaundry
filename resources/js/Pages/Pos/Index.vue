<script setup lang="ts">
import { computed, ref, reactive, watch, onMounted, onUnmounted } from 'vue';
import PosLayout from '@/Layouts/PosLayout.vue';
import ServiceCard, { type ServiceItem } from '@/Components/Pos/ServiceCard.vue';
import CustomerLookupModal, { type CustomerData } from '@/Components/Pos/CustomerLookupModal.vue';
import SatuanInspectionModal from '@/Components/Pos/SatuanInspectionModal.vue';
import CartDrawer, { type CartLineItem, type TurnaroundTier } from '@/Components/Pos/CartDrawer.vue';
import CheckoutPaymentModal from '@/Components/Pos/CheckoutPaymentModal.vue';
import ThermalReceipt, { type StoreInfoProps } from '@/Components/Pos/ThermalReceipt.vue';
import { formatRupiah } from '@/Support/whatsapp';
import {
    Search,
    User as UserIcon,
    AlertCircle,
    UserCheck,
    CreditCard,
    Sparkles,
} from 'lucide-vue-next';

interface ShiftInfo {
    id?: string;
    cashier_name?: string;
    is_open?: boolean;
    opened_at?: string;
    opening_cash?: number;
    drawer_cash?: number;
}

interface StoreInfo extends StoreInfoProps {
    default_min_weight?: number;
    customer_credit_ceiling?: number;
}

interface Props {
    active_shift?: ShiftInfo;
    store_info?: StoreInfo;
    default_customer?: CustomerData;
    categories?: string[];
    services?: ServiceItem[];
    quick_tenders?: number[];
    turnaround_tiers?: TurnaroundTier[];
}

const props = withDefaults(defineProps<Props>(), {
    active_shift: () => ({
        id: 'SHF-OPEN',
        cashier_name: 'Kasir',
        is_open: true,
        opened_at: '08:00',
        opening_cash: 200000,
        drawer_cash: 200000,
    }),
    store_info: () => ({
        name: 'Andik Laundry',
        phone: '6281234567890',
        address: 'Jl. Raya Laundry No. 12, Jakarta',
        default_min_weight: 2.0,
        customer_credit_ceiling: 150000,
        paper_width: '58mm',
        receipt_footer: 'Terima kasih telah mencuci di Andik Laundry. Bersih, Wangi, Rapi!',
    }),
    default_customer: () => ({
        id: 1,
        name: 'Pelanggan Umum',
        phone: '',
        outstanding_receivables: 0,
    }),
    categories: () => ['Semua', 'Kiloan', 'Karpet'],
    services: () => [
        { id: 1, name: 'Cuci Basah', category: 'Kiloan', price: 5000, unit: 'kg', min_weight: 2.0, estimated_hours: 24 },
        { id: 2, name: 'Cuci Kering Lipat', category: 'Kiloan', price: 6000, unit: 'kg', min_weight: 2.0, estimated_hours: 48 },
        { id: 3, name: 'Cuci Setrika', category: 'Kiloan', price: 8000, unit: 'kg', min_weight: 2.0, estimated_hours: 48 },
        { id: 4, name: 'Cuci Karpet', category: 'Karpet', price: 15000, unit: 'meter', min_weight: null, estimated_hours: 72, is_meter_service: true },
    ],
    quick_tenders: () => [10000, 20000, 50000, 100000],
    turnaround_tiers: () => [
        { code: 'reguler', label: 'Reguler (2-3 Hari)', surcharge: 0 },
        { code: 'ekspres', label: 'Ekspres (Pagi Ambil Sore)', surcharge: 2000 },
    ],
});

// Search & Catalog State
const searchQuery = ref('');
const selectedCategory = ref('Semua');
const searchInputRef = ref<HTMLInputElement | null>(null);

// Customer State
const currentCustomer = ref<CustomerData>(props.default_customer);
const isCustomerModalOpen = ref(false);
const isMobileCartOpen = ref(false);
const reopenMobileCartAfterCustomer = ref(false);

function openCustomerModal() {
    if (isMobileCartOpen.value) {
        reopenMobileCartAfterCustomer.value = true;
        isMobileCartOpen.value = false;
    }
    isCustomerModalOpen.value = true;
}

watch(isCustomerModalOpen, (open) => {
    if (!open && reopenMobileCartAfterCustomer.value) {
        reopenMobileCartAfterCustomer.value = false;
        isMobileCartOpen.value = true;
    }
});

// Inspection Modal State for Satuan items
const isInspectionModalOpen = ref(false);
const inspectingService = ref<ServiceItem | null>(null);

// Cart State
const cartItems = ref<CartLineItem[]>([]);
const selectedTierCode = ref(props.turnaround_tiers[0]?.code ?? 'reguler');
const orderDiscount = ref<number>(0);
const deliveryOption = ref<'pickup' | 'delivery'>('pickup');

// Checkout & Receipt Modal State
const isCheckoutModalOpen = ref(false);
const isReceiptModalOpen = ref(false);
const completedTransaction = ref<any>(null);

// Filtered Catalog
const filteredServices = computed(() => {
    return props.services.filter(s => {
        const matchesCategory = selectedCategory.value === 'Semua' || s.category === selectedCategory.value;
        const matchesSearch = s.name.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
            s.category.toLowerCase().includes(searchQuery.value.toLowerCase());
        return matchesCategory && matchesSearch;
    });
});

// Financial Computations
const currentTier = computed(() => {
    return props.turnaround_tiers.find(t => t.code === selectedTierCode.value) ?? props.turnaround_tiers[0];
});

const tierSurcharge = computed(() => {
    const rate = currentTier.value?.surcharge ?? 0;
    if (rate <= 0 || cartItems.value.length === 0) return 0;
    const totalBilledQty = cartItems.value.reduce((acc, item) => {
        return acc + (item.calculated_area || item.billed_qty || 0);
    }, 0);
    return Math.round(rate * totalBilledQty);
});

const subtotal = computed(() => {
    return cartItems.value.reduce((acc, item) => {
        const itemDiscount = item.discount_amount ?? 0;
        const qty = item.calculated_area ? item.calculated_area : item.billed_qty;
        return acc + Math.max(0, (qty * item.service.price) - itemDiscount);
    }, 0);
});

const discountTotal = computed(() => Math.min(subtotal.value, Number(orderDiscount.value || 0)));

const grandTotal = computed(() => {
    return Math.max(0, (subtotal.value - discountTotal.value) + tierSurcharge.value);
});

// Service selection handler
function getServiceCartQty(serviceId: number): number {
    return cartItems.value
        .filter((item) => item.service.id === serviceId)
        .reduce((sum, item) => sum + Number(item.actual_qty || 0), 0);
}

function triggerFlyToCart(event?: MouseEvent, label = '+1') {
    if (!event || typeof window === 'undefined') return;
    const sourceEl = event.currentTarget as HTMLElement | null;
    if (!sourceEl) return;

    const isDesktop = window.innerWidth >= 1024;
    const targetEl = document.querySelector(
        isDesktop ? '[data-cart-target="desktop"]' : '[data-cart-target="mobile"]',
    ) as HTMLElement | null;
    if (!targetEl) return;

    const srcRect = sourceEl.getBoundingClientRect();
    const dstRect = targetEl.getBoundingClientRect();

    const startX = srcRect.left + srcRect.width / 2 - 22;
    const startY = srcRect.top + srcRect.height / 3 - 14;
    const endX = dstRect.left + dstRect.width / 2 - 22;
    const endY = (isDesktop ? dstRect.top + 32 : dstRect.top + dstRect.height / 2) - 14;

    const flyer = document.createElement('div');
    flyer.textContent = label;
    flyer.style.position = 'fixed';
    flyer.style.left = `${startX}px`;
    flyer.style.top = `${startY}px`;
    flyer.style.height = '28px';
    flyer.style.padding = '0 10px';
    flyer.style.display = 'flex';
    flyer.style.alignItems = 'center';
    flyer.style.justifyContent = 'center';
    flyer.style.borderRadius = '9999px';
    flyer.style.background = 'linear-gradient(135deg, #10B981, #081050)';
    flyer.style.color = '#FFFFFF';
    flyer.style.fontSize = '11px';
    flyer.style.fontWeight = '800';
    flyer.style.border = '2px solid #FFFFFF';
    flyer.style.boxShadow = '0 8px 20px rgba(16, 185, 129, 0.45)';
    flyer.style.zIndex = '9999';
    flyer.style.pointerEvents = 'none';
    document.body.appendChild(flyer);

    const dx = endX - startX;
    const dy = endY - startY;

    const anim = flyer.animate(
        [
            { transform: 'translate(0px, 0px) scale(0.9)', opacity: 1 },
            { transform: `translate(${dx * 0.48}px, ${Math.min(dy * 0.35, -36)}px) scale(1.15)`, opacity: 1, offset: 0.45 },
            { transform: `translate(${dx}px, ${dy}px) scale(0.55)`, opacity: 0.15 },
        ],
        {
            duration: 500,
            easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
            fill: 'forwards',
        },
    );

    anim.onfinish = () => {
        flyer.remove();
        targetEl.animate(
            [
                { transform: 'scale(1)' },
                { transform: 'scale(1.02)' },
                { transform: 'scale(1)' },
            ],
            { duration: 220, easing: 'ease-out' },
        );
    };
}

function onSelectService(service: ServiceItem, event?: MouseEvent) {
    const stepLabel = service.unit.toLowerCase() === 'kg' ? '+1 kg' : `+1 ${service.unit}`;
    triggerFlyToCart(event, stepLabel);
    const isKg = service.unit.toLowerCase() === 'kg';
    const isMeterService =
        (service as any).is_meter_service === true ||
        ['m²', 'meter', 'm'].includes(service.unit.toLowerCase()) ||
        service.name.toLowerCase().includes('karpet');
    
    if (!isKg && !isMeterService) {
        // Satuan / Pieces service: Open Inspection Modal
        inspectingService.value = service;
        isInspectionModalOpen.value = true;
    } else {
        // Kiloan or Meteran service: Add or increment in cart
        const defaultQty = isMeterService ? 1 : (service.min_weight ?? props.store_info.default_min_weight ?? 2.0);
        const existing = cartItems.value.find(item => item.service.id === service.id);

        if (existing) {
            existing.actual_qty = Number((existing.actual_qty + 1.0).toFixed(2));
            if (isKg) {
                const minWeight = existing.service.min_weight ?? props.store_info.default_min_weight ?? 2.0;
                existing.billed_qty = Math.max(existing.actual_qty, minWeight);
            } else {
                existing.billed_qty = existing.actual_qty;
            }
        } else {
            cartItems.value.push({
                service,
                actual_qty: defaultQty,
                billed_qty: isKg ? defaultQty : defaultQty,
                item_condition_notes: '',
                special_instructions: '',
                length: isMeterService ? 0 : undefined,
                width: isMeterService ? 0 : undefined,
                calculated_area: isMeterService ? 0 : undefined,
            });
        }
    }
}

// Satuan Inspection Confirm Handler
function onConfirmInspection(data: {
    service: ServiceItem;
    actual_qty: number;
    billed_qty: number;
    item_condition_notes: string;
    special_instructions: string;
}) {
    cartItems.value.push({
        service: data.service,
        actual_qty: data.actual_qty,
        billed_qty: data.billed_qty,
        item_condition_notes: data.item_condition_notes,
        special_instructions: data.special_instructions,
    });
}

// Cart updates
function onUpdateQty(index: number, newQty: number) {
    const item = cartItems.value[index];
    if (!item) return;
    item.actual_qty = newQty;
    const isKg = item.service.unit.toLowerCase() === 'kg';
    const minWeight = isKg ? (item.service.min_weight ?? props.store_info.default_min_weight ?? 2.0) : 0;
    item.billed_qty = Math.max(newQty, minWeight);
}

function onRemoveItem(index: number) {
    cartItems.value.splice(index, 1);
}

function onClearCart() {
    cartItems.value = [];
}

// Customer Selection Handler
function onSelectCustomer(cust: CustomerData) {
    currentCustomer.value = cust;
}

// Checkout Trigger
function openCheckoutModal() {
    if (cartItems.value.length === 0 || isCheckoutModalOpen.value || isReceiptModalOpen.value) return;
    isMobileCartOpen.value = false;
    isCheckoutModalOpen.value = true;
}

function triggerCheckoutSuccessAnimation(isPaid: boolean) {
    if (typeof window === 'undefined' || typeof document === 'undefined') return;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    const isWide = window.innerWidth >= 640;
    const container = document.createElement('div');
    container.style.cssText = 'position:fixed;inset:0;z-index:9999;pointer-events:none;display:flex;align-items:center;justify-content:center;background:rgba(8,16,80,0.28);backdrop-filter:blur(3px);';
    document.body.appendChild(container);
    container.animate(
        [
            { opacity: 0 },
            { opacity: 1, offset: 0.12 },
            { opacity: 1, offset: 0.82 },
            { opacity: 0 },
        ],
        { duration: 2400, easing: 'ease', fill: 'forwards' }
    );

    const cx = window.innerWidth / 2;
    const cy = window.innerHeight / 2;
    const ringBase = isWide ? 150 : 116;

    // 1. Double Expanding Mint & Blue Ripple Rings
    const ringConfigs = [
        { color: '#48D9BB', fill: 'rgba(72,217,187,0.16)', delay: 0, scaleEnd: isWide ? 3.5 : 2.9 },
        { color: '#3F98D8', fill: 'rgba(63,152,216,0.10)', delay: 160, scaleEnd: isWide ? 3.0 : 2.5 },
    ];
    ringConfigs.forEach((cfg) => {
        const ring = document.createElement('div');
        ring.style.cssText = `position:fixed;width:${ringBase}px;height:${ringBase}px;border-radius:9999px;border:3px solid ${cfg.color};background:${cfg.fill};opacity:0;`;
        container.appendChild(ring);
        ring.animate(
            [
                { transform: 'scale(0.45)', opacity: 0.95 },
                { transform: `scale(${cfg.scaleEnd})`, opacity: 0 },
            ],
            { duration: 1750, delay: cfg.delay, easing: 'cubic-bezier(0.22, 1, 0.36, 1)', fill: 'forwards' }
        );
    });

    // 2. Center Success Card (Navy + Mint Palette, responsive size)
    const iconSize = isWide ? 76 : 62;
    const pad = isWide ? '30px 44px' : '24px 32px';
    const titleSize = isWide ? '20px' : '17px';
    const subSize = isWide ? '13px' : '12px';

    const badge = document.createElement('div');
    badge.style.cssText = [
        'position:relative',
        'display:flex',
        'flex-direction:column',
        'align-items:center',
        'gap:12px',
        `padding:${pad}`,
        'border-radius:24px',
        'background:linear-gradient(135deg,#081050 0%,#13276F 100%)',
        'color:#ffffff',
        'text-align:center',
        'box-shadow:0 28px 60px rgba(8,16,80,0.42), 0 0 0 1px rgba(255,255,255,0.16)',
    ].join(';');
    badge.innerHTML = `
        <div style="width:${iconSize}px;height:${iconSize}px;border-radius:9999px;background:linear-gradient(135deg,#48D9BB 0%,#32BA9D 100%);display:flex;align-items:center;justify-content:center;box-shadow:0 10px 28px rgba(72,217,187,0.48);">
            <svg width="${Math.round(iconSize * 0.52)}" height="${Math.round(iconSize * 0.52)}" viewBox="0 0 24 24" fill="none" stroke="#081050" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round">
                <polyline class="checkout-check-path" points="20 6 9 17 4 12" stroke-dasharray="32" stroke-dashoffset="32"></polyline>
            </svg>
        </div>
        <div style="display:flex;flex-direction:column;gap:4px;">
            <span style="font-weight:800;font-size:${titleSize};letter-spacing:0.01em;line-height:1.2;">${isPaid ? 'Pembayaran Lunas!' : 'Order Tersimpan!'}</span>
            <span style="font-weight:500;font-size:${subSize};color:#B8C6E8;">Menyiapkan struk transaksi…</span>
        </div>
    `;
    container.appendChild(badge);
    badge.animate(
        [
            { transform: 'scale(0.55) translateY(24px)', opacity: 0 },
            { transform: 'scale(1.05) translateY(-4px)', opacity: 1, offset: 0.18 },
            { transform: 'scale(1) translateY(0)', opacity: 1, offset: 0.82 },
            { transform: 'scale(0.95) translateY(-12px)', opacity: 0 },
        ],
        { duration: 2350, easing: 'cubic-bezier(0.22, 1, 0.36, 1)', fill: 'forwards' }
    );

    const checkPath = badge.querySelector('.checkout-check-path') as SVGElement | null;
    if (checkPath) {
        checkPath.animate(
            [
                { strokeDashoffset: '32' },
                { strokeDashoffset: '0' },
            ],
            { duration: 540, delay: 220, easing: 'cubic-bezier(0.22, 1, 0.36, 1)', fill: 'forwards' }
        );
    }

    // 3. Celebratory Confetti Burst (responsive radius & count)
    const colors = ['#48D9BB', '#32BA9D', '#3F98D8', '#F5A623', '#FFFFFF'];
    const particleCount = isWide ? 36 : 26;
    const minDist = isWide ? 140 : 95;
    const maxExtra = isWide ? 190 : 120;

    for (let i = 0; i < particleCount; i++) {
        const dot = document.createElement('div');
        const size = (isWide ? 7 : 6) + (i % 4) * 2;
        const isRect = i % 2 === 0;
        dot.style.cssText = [
            'position:fixed',
            `left:${cx}px`,
            `top:${cy}px`,
            `width:${isRect ? size + 4 : size}px`,
            `height:${size}px`,
            `border-radius:${isRect ? '3px' : '9999px'}`,
            `background:${colors[i % colors.length]}`,
        ].join(';');
        container.appendChild(dot);

        const angle = (Math.PI * 2 * i) / particleCount + (Math.random() - 0.5) * 0.28;
        const distance = minDist + Math.random() * maxExtra;
        const tx = Math.cos(angle) * distance;
        const ty = Math.sin(angle) * distance + 36;
        const rot = (Math.random() - 0.5) * 480;

        dot.animate(
            [
                { transform: 'translate(-50%, -50%) scale(0.35) rotate(0deg)', opacity: 1 },
                { transform: `translate(calc(-50% + ${tx * 0.65}px), calc(-50% + ${ty * 0.55 - 32}px)) scale(1.15) rotate(${rot * 0.5}deg)`, opacity: 1, offset: 0.42 },
                { transform: `translate(calc(-50% + ${tx}px), calc(-50% + ${ty}px)) scale(0.45) rotate(${rot}deg)`, opacity: 0 },
            ],
            { duration: 1850 + (i % 4) * 110, easing: 'cubic-bezier(0.22, 1, 0.36, 1)', fill: 'forwards' }
        );
    }

    window.setTimeout(() => {
        container.remove();
    }, 2460);
}

// Checkout Success Handler
function onCheckoutSuccess(transaction: any) {
    completedTransaction.value = transaction;
    isCheckoutModalOpen.value = false;

    const isPaid = transaction?.payment_status === 'paid';
    triggerCheckoutSuccessAnimation(isPaid);

    window.setTimeout(() => {
        isReceiptModalOpen.value = true;
    }, 1950);
}

// Reset POS for new transaction
function resetForNewTransaction() {
    cartItems.value = [];
    currentCustomer.value = props.default_customer;
    orderDiscount.value = 0;
    selectedTierCode.value = props.turnaround_tiers[0]?.code ?? 'reguler';
    completedTransaction.value = null;
    isReceiptModalOpen.value = false;
}

// Keyboard shortcuts
function handleKeyDown(e: KeyboardEvent) {
    if (e.key === 'F1') {
        e.preventDefault();
        searchInputRef.value?.focus();
    } else if (e.key === 'F8') {
        e.preventDefault();
        if (cartItems.value.length > 0 && !isCheckoutModalOpen.value && !isReceiptModalOpen.value) {
            openCheckoutModal();
        }
    } else if (e.key === 'Escape') {
        isCustomerModalOpen.value = false;
        isInspectionModalOpen.value = false;
        isCheckoutModalOpen.value = false;
    }
}

onMounted(() => {
    window.addEventListener('keydown', handleKeyDown);
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleKeyDown);
});
</script>

<template>
    <PosLayout
        v-model:mobile-cart-open="isMobileCartOpen"
        :cart-count="cartItems.length"
        :cart-total-formatted="formatRupiah(grandTotal)"
        :shift-info="active_shift"
        :store-name="store_info.name"
        @hotkey-search="searchInputRef?.focus()"
        @hotkey-checkout="openCheckoutModal"
    >
        <!-- LEFT PANEL: Catalog & Service Selection -->
        <template #catalog>
            <div
                :class="[
                    'flex flex-col gap-3.5',
                    filteredServices.length <= 4 ? 'lg:min-h-[calc(100vh-5.75rem)]' : '',
                ]"
            >
                <!-- Search Bar & Category Filter Tabs (Consistent with Dashboard Band 1 Filter Card) -->
                <div class="bg-surface p-4 rounded-lg border border-border shadow-xs space-y-3 shrink-0">
                    <div class="relative">
                        <Search class="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-500" aria-hidden="true" />
                        <label for="pos-service-search" class="sr-only">Cari layanan cucian</label>
                        <input
                            id="pos-service-search"
                            name="service_search"
                            ref="searchInputRef"
                            v-model="searchQuery"
                            type="text"
                            placeholder="Cari layanan "
                            class="flex min-h-[42px] w-full rounded-md border border-border bg-bg pl-10 pr-4 py-2 text-sm font-medium text-text placeholder:text-slate-500 focus:bg-surface focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-600 transition-colors"
                        />
                    </div>

                    <!-- Category Tabs Wrapping Cleanly -->
                    <div class="flex flex-wrap items-center gap-1.5" role="tablist" aria-label="Kategori layanan">
                        <button
                            v-for="cat in categories"
                            :key="cat"
                            type="button"
                            role="tab"
                            :aria-selected="selectedCategory === cat"
                            @click="selectedCategory = cat"
                            :class="[
                                'min-h-[38px] px-4 py-1.5 rounded-full text-xs whitespace-nowrap transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-accent-500',
                                selectedCategory === cat
                                    ? 'bg-accent-500 text-navy-950 font-extrabold shadow-xs'
                                    : 'border border-slate-200 bg-slate-50 text-slate-700 font-semibold hover:bg-accent-100/45 hover:text-navy-950 hover:border-accent-500',
                            ]"
                        >
                            {{ cat }}
                        </button>
                    </div>
                </div>

                <!-- Catalog Grid (2x2 flush when <= 4 items; auto-sized scrollable rows when > 4 items) -->
                <div
                    :class="[
                        'grid grid-cols-2 gap-3 sm:gap-3.5',
                        filteredServices.length <= 4
                            ? 'lg:flex-1 lg:grid-rows-2'
                            : 'lg:auto-rows-fr',
                    ]"
                >
                    <ServiceCard
                        v-for="service in filteredServices"
                        :key="service.id"
                        :service="service"
                        :cart-qty="getServiceCartQty(service.id)"
                        @select="onSelectService"
                    />
                </div>
            </div>
        </template>

        <!-- RIGHT PANEL / BOTTOM SHEET: Customer Bar, Cart Drawer & Checkout Action -->
        <template #cart>
            <div class="flex flex-col h-full min-h-0">
                <!-- CUSTOMER SELECTOR HEADER (Clean card on mobile, Navy Accent Header on desktop) -->
                <div class="shrink-0 mb-3 rounded-xl border border-slate-200/90 bg-slate-50 px-3.5 py-2.5 text-navy-950 lg:-mx-4 lg:-mt-4 lg:rounded-t-2xl lg:rounded-b-none lg:border-0 lg:bg-gradient-to-r lg:from-navy-950 lg:via-navy-900 lg:to-navy-800 lg:px-4 lg:py-3 lg:text-white flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="h-9 w-9 lg:h-10 lg:w-10 rounded-xl bg-accent-100 text-accent-700 lg:bg-white/15 lg:border lg:border-white/25 lg:text-white flex items-center justify-center font-bold text-xs shrink-0">
                            <UserIcon class="h-4 w-4" aria-hidden="true" />
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5">
                                <span class="font-heading font-bold text-sm text-navy-950 lg:text-white truncate">{{ currentCustomer.name }}</span>
                                <span
                                    v-if="Number(currentCustomer.outstanding_receivables ?? 0) > 0"
                                    class="inline-flex items-center gap-0.5 px-2 py-0.5 rounded-sm text-[10px] font-bold bg-danger text-white shrink-0"
                                >
                                    <AlertCircle class="h-3 w-3" aria-hidden="true" />
                                    <span>Piutang</span>
                                </span>
                            </div>
                            <span class="text-[11px] font-mono text-slate-500 lg:text-slate-300 block mt-0.5 truncate">
                                {{ currentCustomer.phone && currentCustomer.phone !== '080000000000' ? currentCustomer.phone : 'Tanpa No. HP (Walk-in)' }}
                            </span>
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="openCustomerModal"
                        class="min-h-[34px] lg:min-h-[36px] px-3 lg:px-3.5 py-1.5 rounded-full border border-slate-300 bg-white hover:bg-accent-100/45 hover:border-accent-500 text-navy-950 lg:border-white/20 lg:bg-white/10 lg:hover:bg-white/20 lg:text-white text-xs font-semibold transition-colors cursor-pointer shrink-0 focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-accent-500"
                    >
                        Cari / Ubah
                    </button>
                </div>

                <!-- SCROLLABLE CART DRAWER (flex-1 min-h-0 overflow-y-auto) -->
                <div class="flex-1 min-h-0 overflow-y-auto pr-0.5">
                    <CartDrawer
                        :items="cartItems"
                        :turnaround-tiers="turnaround_tiers"
                        :selected-tier-code="selectedTierCode"
                        :default-min-weight="store_info.default_min_weight"
                        :order-discount="orderDiscount"
                        :delivery-option="deliveryOption"
                        @update:selected-tier-code="selectedTierCode = $event"
                        @update:order-discount="orderDiscount = $event"
                        @update:delivery-option="deliveryOption = $event"
                        @update-qty="onUpdateQty"
                        @remove-item="onRemoveItem"
                        @clear-cart="onClearCart"
                    />
                </div>

                <!-- PINNED TOTAL & CHECKOUT FOOTER (Always visible, never clipped) -->
                <div class="shrink-0 pt-3 mt-2 border-t border-slate-200/80 space-y-2.5">
                    <div class="p-3.5 bg-white border border-slate-200/90 rounded-xl space-y-1.5 select-none shadow-2xs">
                        <div class="flex justify-between text-xs text-slate-500">
                            <span>Subtotal Cucian</span>
                            <span class="font-mono font-semibold text-navy-950 tabular-nums">{{ formatRupiah(subtotal) }}</span>
                        </div>
                        <div v-if="tierSurcharge > 0" class="flex justify-between text-xs font-medium text-accent-700">
                            <span>Kecepatan ({{ currentTier?.label.split(' ')[0] }})</span>
                            <span class="font-mono font-semibold tabular-nums">+{{ formatRupiah(tierSurcharge) }}</span>
                        </div>
                        <div v-if="discountTotal > 0" class="flex justify-between text-xs font-medium text-accent-700">
                            <span>Potongan Diskon</span>
                            <span class="font-mono font-semibold tabular-nums">-{{ formatRupiah(discountTotal) }}</span>
                        </div>
                        <div class="pt-2 border-t border-slate-100 flex justify-between items-baseline">
                            <span class="font-bold text-[11px] uppercase tracking-wider text-slate-500">Total Tagihan</span>
                            <span class="font-sans font-bold text-xl text-accent-600 tabular-nums">{{ formatRupiah(grandTotal) }}</span>
                        </div>
                    </div>

                    <button
                        type="button"
                        :disabled="cartItems.length === 0"
                        @click="openCheckoutModal"
                        class="group relative overflow-hidden w-full min-h-[46px] rounded-xl bg-accent-500 hover:bg-accent-400 hover:-translate-y-0.5 hover:shadow-md text-navy-950 font-sans font-extrabold text-sm tracking-wide shadow-sm active:translate-y-0 active:scale-[0.985] disabled:bg-slate-200 disabled:text-slate-500 disabled:shadow-none disabled:hover:translate-y-0 disabled:cursor-not-allowed flex items-center justify-center gap-2 transition-all duration-200 cursor-pointer focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-accent-500"
                    >
                        <span
                            v-if="cartItems.length > 0"
                            aria-hidden="true"
                            class="pointer-events-none absolute inset-0 -translate-x-full group-hover:translate-x-full transition-transform duration-700 ease-out bg-gradient-to-r from-transparent via-white/25 to-transparent"
                        />
                        <CreditCard class="h-4 w-4 shrink-0 transition-transform duration-200 group-hover:scale-110" aria-hidden="true" />
                        <span class="tabular-nums">BAYAR SEKARANG · {{ formatRupiah(grandTotal) }}</span>
                    </button>
                </div>
            </div>
        </template>
    </PosLayout>

    <!-- CUSTOMER LOOKUP & CREATE MODAL -->
    <CustomerLookupModal
        v-model:is-open="isCustomerModalOpen"
        :current-customer="currentCustomer"
        :default-customer="props.default_customer"
        :credit-ceiling="store_info.customer_credit_ceiling"
        @select="onSelectCustomer"
    />

    <!-- SATUAN INSPECTION MODAL -->
    <SatuanInspectionModal
        v-model:is-open="isInspectionModalOpen"
        :service="inspectingService"
        @confirm="onConfirmInspection"
    />

    <!-- CHECKOUT / PAYMENT MODAL -->
    <CheckoutPaymentModal
        v-model:is-open="isCheckoutModalOpen"
        :grand-total="grandTotal"
        :subtotal="subtotal"
        :tier-surcharge="tierSurcharge"
        :order-discount="orderDiscount"
        :customer="currentCustomer"
        :cart-items="cartItems"
        :turnaround-tier="currentTier"
        :credit-ceiling="store_info.customer_credit_ceiling"
        :quick-tenders="quick_tenders"
        :delivery-option="deliveryOption"
        @checkout-success="onCheckoutSuccess"
    />

    <!-- THERMAL RECEIPT MODAL -->
    <ThermalReceipt
        v-model:is-open="isReceiptModalOpen"
        :transaction="completedTransaction"
        :store-info="store_info"
        @new-transaction="resetForNewTransaction"
    />
</template>
