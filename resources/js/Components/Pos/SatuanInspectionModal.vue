<script setup lang="ts">
import { ref, watch } from 'vue';
import { X, Plus, Minus, AlertTriangle, Check } from 'lucide-vue-next';
import { formatRupiah } from '@/Support/whatsapp';
import type { ServiceItem } from './ServiceCard.vue';

interface Props {
    isOpen: boolean;
    service: ServiceItem | null;
}

const props = withDefaults(defineProps<Props>(), {
    isOpen: false,
    service: null,
});

const emits = defineEmits<{
    (e: 'update:isOpen', value: boolean): void;
    (e: 'confirm', data: {
        service: ServiceItem;
        actual_qty: number;
        billed_qty: number;
        item_condition_notes: string;
        special_instructions: string;
    }): void;
}>();

const quantity = ref(1);
const conditionNotes = ref('');
const specialInstructions = ref('');

const commonDefects = [
    'Noda luntur di kerah/lengan',
    'Kancing copot 1 buah',
    'Resleting seret / macet',
    'Ada sobekan halus',
    'Warna sudah pudar',
    'Bahan rapuh / berjamur',
];

watch(() => props.isOpen, (newVal) => {
    if (newVal) {
        quantity.value = 1;
        conditionNotes.value = '';
        specialInstructions.value = '';
    }
});

function appendDefect(defect: string) {
    if (!conditionNotes.value) {
        conditionNotes.value = defect;
    } else if (!conditionNotes.value.includes(defect)) {
        conditionNotes.value += `, ${defect}`;
    }
}

function incrementQty() {
    quantity.value += 1;
}

function decrementQty() {
    if (quantity.value > 1) {
        quantity.value -= 1;
    }
}

function handleConfirm() {
    if (!props.service) return;
    emits('confirm', {
        service: props.service,
        actual_qty: quantity.value,
        billed_qty: quantity.value,
        item_condition_notes: conditionNotes.value.trim(),
        special_instructions: specialInstructions.value.trim(),
    });
    closeModal();
}

function closeModal() {
    emits('update:isOpen', false);
}
</script>

<template>
    <Transition name="inspection-modal">
        <div
            v-if="isOpen && service"
            class="fixed inset-0 z-[70] flex items-center justify-center bg-navy-950/60 backdrop-blur-[4px] p-3 sm:p-4"
            @click.self="closeModal"
        >
            <div class="inspection-modal-card bg-surface rounded-2xl max-w-md w-full shadow-xl overflow-hidden flex flex-col max-h-[90vh]">
                <div class="px-5 py-3.5 bg-gradient-to-r from-navy-950 via-navy-900 to-navy-800 text-white flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <span class="inline-block text-[10px] font-bold uppercase tracking-wider text-emerald-300 bg-white/10 px-2 py-0.5 rounded-full border border-white/15">
                            Inspeksi Awal
                        </span>
                        <h3 class="font-heading font-extrabold text-lg text-white tracking-tight mt-1 truncate">
                            {{ service.name }}
                        </h3>
                    </div>
                    <button
                        type="button"
                        @click="closeModal"
                        class="h-8 w-8 shrink-0 rounded-full bg-white/15 border border-white/25 text-white hover:bg-red-500 hover:border-red-500 hover:text-white flex items-center justify-center transition-colors duration-[150ms] ease-standard cursor-pointer focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-red-400"
                        aria-label="Tutup Dialog"
                    >
                        <X class="h-4 w-4" />
                    </button>
                </div>

                <div class="p-4 sm:p-5 flex-1 overflow-y-auto space-y-4">
                    <div class="p-3.5 bg-bg rounded-xl border border-border flex items-center justify-between gap-3">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-text-muted block">
                                Jumlah ({{ service.unit }})
                            </span>
                            <span class="font-mono font-bold text-xl text-navy-950 block mt-0.5 tabular-nums">
                                {{ formatRupiah(service.price * quantity) }}
                            </span>
                            <span class="text-[11px] font-medium text-text-muted block">
                                @{{ formatRupiah(service.price) }} / {{ service.unit }}
                            </span>
                        </div>

                        <div class="flex items-center space-x-2 bg-surface p-1.5 rounded-xl border border-border shadow-2xs">
                            <button
                                type="button"
                                @click="decrementQty"
                                :disabled="quantity <= 1"
                                class="h-9 w-9 rounded-lg border border-border bg-bg hover:bg-emerald-50 hover:border-emerald-400 hover:text-emerald-700 text-text font-bold flex items-center justify-center disabled:opacity-40 cursor-pointer transition-colors duration-[120ms] ease-standard focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-emerald-500"
                            >
                                <Minus class="h-4 w-4" />
                            </button>
                            <span class="font-mono font-bold text-lg w-8 text-center text-navy-950 tabular-nums">{{ quantity }}</span>
                            <button
                                type="button"
                                @click="incrementQty"
                                class="h-9 w-9 rounded-lg bg-accent-500 hover:bg-accent-400 text-navy-950 font-bold flex items-center justify-center cursor-pointer transition-colors duration-[120ms] ease-standard focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-emerald-500"
                            >
                                <Plus class="h-4 w-4" />
                            </button>
                        </div>
                    </div>

                    <div>
                        <label class="text-[11px] font-bold uppercase tracking-wider text-navy-950 mb-1 flex items-center space-x-1.5">
                            <AlertTriangle class="h-3.5 w-3.5 text-warning" />
                            <span>Catatan Kondisi (Opsional)</span>
                        </label>
                        <p class="text-[11px] font-medium text-text-muted mb-2">
                            Catat kondisi awal untuk menghindari komplain saat pengambilan.
                        </p>

                        <div class="flex flex-wrap gap-1.5 mb-2.5">
                            <button
                                v-for="chip in commonDefects"
                                :key="chip"
                                type="button"
                                @click="appendDefect(chip)"
                                class="text-[11px] font-semibold px-2.5 py-1 rounded-full bg-bg hover:bg-emerald-50 hover:border-emerald-400 hover:text-emerald-700 text-text-muted transition-all duration-[120ms] ease-standard cursor-pointer border border-border focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-emerald-500"
                            >
                                + {{ chip }}
                            </button>
                        </div>

                        <textarea
                            v-model="conditionNotes"
                            rows="2"
                            placeholder="Contoh: Kancing copot, ada noda luntur..."
                            class="w-full rounded-xl border border-border bg-surface px-3.5 py-2 text-xs font-medium text-text placeholder:text-text-muted focus:outline-none focus:border-emerald-600 focus:ring-3 focus:ring-emerald-100"
                        ></textarea>
                    </div>

                    <div>
                        <label class="text-[11px] font-bold uppercase tracking-wider text-navy-950 mb-1 block">Instruksi Khusus (Opsional)</label>
                        <input
                            v-model="specialInstructions"
                            type="text"
                            placeholder="Misal: Jangan diperas terlalu kencang"
                            class="min-h-[42px] w-full rounded-xl border border-border bg-surface px-3.5 py-2 text-xs font-medium text-text placeholder:text-text-muted focus:outline-none focus:border-emerald-600 focus:ring-3 focus:ring-emerald-100"
                        />
                    </div>
                </div>

                <div class="p-4 bg-bg border-t border-border flex items-center space-x-3">
                    <button
                        type="button"
                        @click="closeModal"
                        class="min-h-[44px] px-5 py-2 rounded-xl border border-red-200 bg-red-50/80 text-red-700 lg:border-slate-300 lg:bg-surface lg:text-navy-950 text-xs font-bold hover:bg-red-50 hover:border-red-300 hover:text-red-700 transition-all duration-[120ms] ease-standard cursor-pointer focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-red-400"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="handleConfirm"
                        class="min-h-[44px] flex-1 px-5 py-2 rounded-xl bg-accent-500 hover:bg-accent-400 text-navy-950 font-sans text-xs font-extrabold uppercase tracking-wider shadow-sm flex items-center justify-center space-x-2 transition-all duration-[120ms] ease-standard cursor-pointer focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-emerald-500"
                    >
                        <Check class="h-4 w-4" />
                        <span>Tambahkan ke Keranjang</span>
                    </button>
                </div>
            </div>
        </div>
    </Transition>
</template>

<style scoped>
.inspection-modal-enter-active,
.inspection-modal-leave-active {
    transition: opacity 220ms cubic-bezier(0.22, 1, 0.36, 1);
}

.inspection-modal-enter-from,
.inspection-modal-leave-to {
    opacity: 0;
}

.inspection-modal-enter-active .inspection-modal-card {
    transition: transform 280ms cubic-bezier(0.22, 1, 0.36, 1), opacity 220ms ease;
}

.inspection-modal-leave-active .inspection-modal-card {
    transition: transform 180ms ease-in, opacity 160ms ease;
}

.inspection-modal-enter-from .inspection-modal-card {
    opacity: 0;
    transform: translateY(16px) scale(0.96);
}

.inspection-modal-leave-to .inspection-modal-card {
    opacity: 0;
    transform: translateY(8px) scale(0.98);
}
</style>
