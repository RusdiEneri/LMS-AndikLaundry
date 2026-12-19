<script setup lang="ts">
import { computed } from 'vue';
import { formatRupiah } from '@/Support/whatsapp';

export interface ServiceItem {
    id: number;
    name: string;
    category: string;
    category_slug?: string;
    price: number;
    unit: string;
    min_weight: number | null;
    estimated_hours: number;
    code?: string;
    is_meter_service?: boolean;
    tiers?: Array<{
        id?: number;
        tier_name: string;
        tier_code: string;
        multiplier_factor: number;
        flat_surcharge: number;
        duration_hours: number;
    }>;
}

interface Props {
    service: ServiceItem;
    cartQty?: number;
}

const props = withDefaults(defineProps<Props>(), {
    cartQty: 0,
});

const emits = defineEmits<{
    (e: 'select', service: ServiceItem, event: MouseEvent): void;
}>();

const isKiloan = computed(() => {
    return props.service.unit.toLowerCase() === 'kg' || props.service.category.toLowerCase().includes('kiloan');
});

const isMeterService = computed(() => {
    return props.service.unit.toLowerCase() === 'm²' ||
           props.service.category.toLowerCase().includes('meteran') ||
           props.service.is_meter_service === true ||
           props.service.name.toLowerCase().includes('karpet');
});

const hasQty = computed(() => Number(props.cartQty ?? 0) > 0);

const formattedQty = computed(() => {
    const qty = Number(props.cartQty ?? 0);
    return Number.isInteger(qty) ? String(qty) : qty.toFixed(1).replace(/\.0$/, '');
});

const serviceIllustrationType = computed<'setrika' | 'kering' | 'basah' | 'karpet'>(() => {
    const name = props.service.name.toLowerCase();
    if (name.includes('karpet')) return 'karpet';
    if (name.includes('setrika')) return 'setrika';
    if (name.includes('kering')) return 'kering';
    return 'basah';
});

const innerShapeClass = computed(() => {
    const name = props.service.name.toLowerCase();
    if (name.includes('karpet')) {
        return 'bg-navy-900/[0.06] border border-navy-900/10';
    }
    if (name.includes('setrika')) {
        return 'bg-accent-500/[0.09] border border-accent-500/20';
    }
    if (name.includes('kering')) {
        return 'bg-sky-500/[0.09] border border-sky-500/15';
    }
    return 'bg-accent-500/[0.09] border border-accent-500/20';
});

function handleClick(event: MouseEvent) {
    emits('select', props.service, event);
}
</script>

<template>
    <button
        type="button"
        @click="handleClick"
        :class="[
            'h-full flex flex-col justify-between text-left p-2.5 sm:p-3 rounded-2xl border shadow-xs transition-all duration-200 ease-standard group cursor-pointer focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-accent-500 focus-visible:ring-offset-2 active:scale-[0.98]',
            hasQty
                ? 'border-accent-500 ring-1 ring-accent-500/35 bg-accent-100/25 shadow-sm'
                : 'border-slate-200/90 bg-white hover:border-accent-500 hover:ring-1 hover:ring-accent-500/30 hover:shadow-md hover:-translate-y-0.5',
        ]"
    >
        <!-- Soft Translucent Inner Shape (Matches desktop grid height flush with Checkout) -->
        <div
            :class="[
                'relative flex h-24 sm:h-28 lg:h-auto lg:flex-1 lg:min-h-[78px] w-full items-center justify-center rounded-[10px] overflow-hidden transition-colors',
                innerShapeClass,
            ]"
        >
            <!-- Active Cart Quantity Badge (Crisp & High-Contrast) -->
            <Transition name="qty-pop">
                <span
                    v-if="hasQty"
                    class="absolute top-2 right-2 inline-flex items-center gap-1 rounded-full bg-accent-500 border-2 border-white px-2.5 py-0.5 font-sans text-xs font-extrabold text-navy-950 shadow-md tabular-nums"
                >
                    <span>{{ formattedQty }} {{ service.unit }}</span>
                </span>
            </Transition>

            <!-- Center Service Icon (Proportional Size) -->
            <svg v-if="serviceIllustrationType === 'setrika'" class="h-12 w-12 sm:h-14 sm:w-14 transition-transform duration-200 group-hover:scale-110" viewBox="0 0 80 80" fill="none">
                <rect x="14" y="48" width="52" height="10" rx="5" fill="#081050" />
                <path d="M22 48C22 36 32 30 46 30H58L64 48H22Z" fill="#32BA9D" />
                <path d="M30 30V24C30 21.8 31.8 20 34 20H50" stroke="#081050" stroke-width="4" stroke-linecap="round" />
            </svg>
            <svg v-else-if="serviceIllustrationType === 'kering'" class="h-12 w-12 sm:h-14 sm:w-14 transition-transform duration-200 group-hover:scale-110" viewBox="0 0 80 80" fill="none">
                <path d="M24 22L34 28H46L56 22L66 32L58 42L54 38V60H26V38L22 42L14 32L24 22Z" fill="#0EA5E9" />
                <path d="M34 28L40 35L46 28" stroke="#FFFFFF" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            <svg v-else-if="serviceIllustrationType === 'karpet'" class="h-12 w-12 sm:h-14 sm:w-14 transition-transform duration-200 group-hover:scale-110" viewBox="0 0 80 80" fill="none">
                <rect x="14" y="28" width="52" height="28" rx="8" fill="#081050" />
                <rect x="20" y="34" width="40" height="16" rx="4" fill="#32BA9D" />
            </svg>
            <svg v-else class="h-12 w-12 sm:h-14 sm:w-14 transition-transform duration-200 group-hover:scale-110" viewBox="0 0 80 80" fill="none">
                <rect x="16" y="12" width="48" height="56" rx="12" fill="#081050" />
                <circle cx="40" cy="44" r="15" fill="#FFFFFF" />
                <circle cx="40" cy="44" r="11" fill="#0EA5E9" />
                <path d="M29 45C33 41 37 48 41 44C45 41 48 43 51 45C50 51 45.5 55 40 55C34.5 55 29.5 51 29 45Z" fill="#32BA9D" />
            </svg>
        </div>

        <!-- Bottom White Info Area (Balanced Typography: Surgena Headings, Poppins Body/Prices) -->
        <div class="mt-2.5 px-1 pb-0.5 w-full">
            <h4 class="font-heading font-bold text-[15px] sm:text-base text-navy-950 transition-colors truncate leading-snug">
                {{ service.name }}
            </h4>

            <p class="font-sans text-[11px] sm:text-xs text-slate-500 mt-0.5 truncate">
                Est. {{ service.estimated_hours }} jam<span v-if="service.min_weight && isKiloan"> · Min {{ service.min_weight }} kg</span>
            </p>

            <div class="mt-2 font-sans font-semibold text-navy-950 text-sm tabular-nums">
                {{ formatRupiah(service.price) }}<span class="text-[11px] text-slate-500 font-normal">/{{ service.unit }}</span>
            </div>
        </div>
    </button>
</template>

<style scoped>
.qty-pop-enter-active {
    transition: transform 220ms cubic-bezier(0.34, 1.56, 0.64, 1), opacity 180ms ease-out;
}
.qty-pop-leave-active {
    transition: transform 150ms ease-in, opacity 150ms ease-in;
}
.qty-pop-enter-from,
.qty-pop-leave-to {
    opacity: 0;
    transform: scale(0.7);
}
</style>
