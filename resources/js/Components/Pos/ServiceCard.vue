<script setup lang="ts">
import { computed } from 'vue';
import { Plus, Scale, Shirt, Layers } from 'lucide-vue-next';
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
}

const props = defineProps<Props>();

const emits = defineEmits<{
    (e: 'select', service: ServiceItem): void;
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

const categoryBadgeClass = computed(() => {
    const cat = props.service.category.toLowerCase();
    if (cat.includes('kiloan')) {
        return 'bg-emerald-50 text-emerald-700 border border-emerald-200/70';
    }
    if (cat.includes('meteran') || cat.includes('karpet')) {
        return 'bg-navy-950/8 text-navy-900 border border-navy-950/15';
    }
    return 'bg-accent-100 text-navy-950 border border-accent-200/70';
});

const cardGradientClass = computed(() => {
    const cat = props.service.category.toLowerCase();
    if (cat.includes('kiloan')) {
        return 'bg-linear-to-br from-surface via-surface to-accent-100/45 hover:to-accent-100/65';
    }
    if (cat.includes('meteran') || cat.includes('karpet')) {
        return 'bg-linear-to-br from-surface via-bg/80 to-primary-100/50 hover:to-primary-100/70';
    }
    return 'bg-linear-to-br from-surface via-surface to-primary-100/35 hover:to-primary-100/55';
});

const serviceIllustrationType = computed<'setrika' | 'kering' | 'basah' | 'karpet'>(() => {
    const name = props.service.name.toLowerCase();
    if (name.includes('karpet')) return 'karpet';
    if (name.includes('setrika')) return 'setrika';
    if (name.includes('kering')) return 'kering';
    return 'basah';
});

function handleClick() {
    emits('select', props.service);
}
</script>

<template>
    <button
        type="button"
        @click="handleClick"
        :class="[
            'min-h-[44px] flex flex-col justify-between text-left p-4 rounded-2xl border border-border shadow-xs hover:border-accent-600 hover:ring-1 hover:ring-accent-600/30 hover:shadow-md hover:-translate-y-0.5 transition-all duration-200 ease-standard group cursor-pointer focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-accent-500 focus-visible:ring-offset-2',
            cardGradientClass,
        ]"
    >
        <div class="w-full">
            <div class="flex items-center justify-between gap-2 mb-3">
                <span
                    :class="[
                        'inline-flex items-center gap-1 rounded-sm px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider',
                        categoryBadgeClass,
                    ]"
                >
                    <Scale v-if="isKiloan" class="h-3 w-3 shrink-0" aria-hidden="true" />
                    <Layers v-else-if="isMeterService" class="h-3 w-3 shrink-0" aria-hidden="true" />
                    <Shirt v-else class="h-3 w-3 shrink-0" aria-hidden="true" />
                    <span>{{ service.category }}</span>
                </span>

                <span
                    v-if="service.min_weight && isKiloan"
                    class="text-[11px] font-mono font-medium text-text-muted tabular-nums shrink-0"
                >
                    Min {{ service.min_weight }} kg
                </span>
            </div>

            <div class="flex items-center gap-3">
                <!-- Compact Service Illustration Tile -->
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-slate-50 border border-slate-100">
                    <svg v-if="serviceIllustrationType === 'setrika'" class="h-8 w-8" viewBox="0 0 80 80" fill="none">
                        <rect x="14" y="48" width="52" height="10" rx="5" fill="#081050" />
                        <path d="M22 48C22 36 32 30 46 30H58L64 48H22Z" fill="#32BA9D" />
                        <path d="M30 30V24C30 21.8 31.8 20 34 20H50" stroke="#081050" stroke-width="4" stroke-linecap="round" />
                    </svg>
                    <svg v-else-if="serviceIllustrationType === 'kering'" class="h-8 w-8" viewBox="0 0 80 80" fill="none">
                        <path d="M24 22L34 28H46L56 22L66 32L58 42L54 38V60H26V38L22 42L14 32L24 22Z" fill="#0EA5E9" />
                        <path d="M34 28L40 35L46 28" stroke="#FFFFFF" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    <svg v-else-if="serviceIllustrationType === 'karpet'" class="h-8 w-8" viewBox="0 0 80 80" fill="none">
                        <rect x="14" y="28" width="52" height="28" rx="8" fill="#081050" />
                        <rect x="20" y="34" width="40" height="16" rx="4" fill="#32BA9D" />
                    </svg>
                    <svg v-else class="h-8 w-8" viewBox="0 0 80 80" fill="none">
                        <rect x="16" y="12" width="48" height="56" rx="12" fill="#081050" />
                        <circle cx="40" cy="44" r="15" fill="#FFFFFF" />
                        <circle cx="40" cy="44" r="11" fill="#0EA5E9" />
                        <path d="M29 45C33 41 37 48 41 44C45 41 48 43 51 45C50 51 45.5 55 40 55C34 55 29.5 51 29 45Z" fill="#32BA9D" />
                    </svg>
                </div>

                <div class="min-w-0">
                    <h4 class="font-heading font-bold text-sm text-navy-950 group-hover:text-navy-800 transition-colors line-clamp-2 leading-snug">
                        {{ service.name }}
                    </h4>

                    <p class="text-xs text-text-muted mt-0.5">
                        Estimasi {{ service.estimated_hours }} jam
                        <span v-if="isMeterService" class="font-semibold text-navy-950"> · Input P × L (m²)</span>
                    </p>
                </div>
            </div>
        </div>

        <div class="mt-4 pt-3 border-t border-border flex items-center justify-between w-full">
            <span class="font-mono font-bold text-navy-950 text-sm tabular-nums">
                {{ formatRupiah(service.price) }}<span class="text-xs text-text-muted font-normal">/{{ service.unit }}</span>
            </span>

            <span class="h-8 w-8 rounded-full border border-slate-200 bg-slate-50 text-navy-950 group-hover:bg-accent-600 group-hover:text-white group-hover:border-accent-600 transition-colors flex items-center justify-center shrink-0">
                <Plus class="h-4 w-4" aria-hidden="true" />
            </span>
        </div>
    </button>
</template>
