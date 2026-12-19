<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import {
    X,
    Banknote,
    QrCode,
    AlertTriangle,
    CheckCircle2,
    Loader2,
    User as UserIcon,
    ShieldCheck,
    Coins,
    Clock,
    Maximize2,
} from 'lucide-vue-next';
import Numpad from './Numpad.vue';
import { formatRupiah } from '@/Support/whatsapp';
import type { CustomerData } from './CustomerLookupModal.vue';
import type { CartLineItem, TurnaroundTier } from './CartDrawer.vue';

interface Props {
    isOpen: boolean;
    grandTotal: number;
    subtotal: number;
    tierSurcharge: number;
    orderDiscount?: number;
    customer: CustomerData | null;
    cartItems: CartLineItem[];
    turnaroundTier?: TurnaroundTier | null;
    quickTenders?: number[];
    deliveryOption?: 'pickup' | 'delivery';
}

const props = withDefaults(defineProps<Props>(), {
    isOpen: false,
    grandTotal: 0,
    subtotal: 0,
    tierSurcharge: 0,
    orderDiscount: 0,
    customer: null,
    cartItems: () => [],
    turnaroundTier: null,
    quickTenders: () => [20000, 50000, 100000],
    deliveryOption: 'pickup',
});

const emits = defineEmits<{
    (e: 'update:isOpen', value: boolean): void;
    (e: 'checkout-success', transaction: any): void;
}>();

const paymentTiming = ref<'paid' | 'unpaid'>('paid');
const paymentMethod = ref<'cash' | 'qris'>('cash');
const tenderInput = ref<string>('');
const isSubmitting = ref(false);
const errorMessage = ref('');
const orderNotes = ref('');
const isQrisVerified = ref(false);
const isQrisZoomed = ref(false);

watch(() => props.isOpen, (open) => {
    if (open) {
        paymentTiming.value = 'paid';
        paymentMethod.value = 'cash';
        tenderInput.value = String(props.grandTotal);
        errorMessage.value = '';
        orderNotes.value = '';
        isQrisVerified.value = false;
        isQrisZoomed.value = false;
    } else {
        isQrisZoomed.value = false;
    }
});

watch(paymentMethod, (method) => {
    if (method === 'qris') {
        tenderInput.value = String(props.grandTotal);
        isQrisVerified.value = false;
    } else {
        tenderInput.value = String(props.grandTotal);
    }
});

const tenderNumber = computed(() => {
    if (paymentMethod.value === 'qris') return props.grandTotal;
    const val = Number(tenderInput.value.replace(/[^0-9]/g, ''));
    return isNaN(val) ? 0 : val;
});

const changeAmount = computed(() => {
    if (paymentMethod.value !== 'cash') return 0;
    return Math.max(0, tenderNumber.value - props.grandTotal);
});

const isCashUnderpaid = computed(() => {
    return paymentMethod.value === 'cash' && tenderNumber.value < props.grandTotal;
});

function setExactCash() {
    tenderInput.value = String(props.grandTotal);
}

function addCash(amount: number) {
    const current = tenderNumber.value;
    tenderInput.value = String(current + amount);
}

function setPresetTender(amount: number) {
    tenderInput.value = String(amount);
}

function closeModal() {
    emits('update:isOpen', false);
}

async function processOrderSubmit() {
    if (props.cartItems.length === 0) {
        errorMessage.value = 'Keranjang cucian tidak boleh kosong.';
        return;
    }

    if (!props.customer?.id && !props.customer?.name?.trim()) {
        errorMessage.value = 'Pelanggan belum teridentifikasi. Silakan pilih pelanggan.';
        return;
    }

    const isPaid = paymentTiming.value === 'paid';

    if (isPaid) {
        if (paymentMethod.value === 'cash' && tenderNumber.value < props.grandTotal) {
            errorMessage.value = `Nominal uang tunai (${formatRupiah(tenderNumber.value)}) kurang dari total tagihan (${formatRupiah(props.grandTotal)}).`;
            return;
        }

        if (paymentMethod.value === 'qris' && !isQrisVerified.value) {
            errorMessage.value = 'Kasir wajib memverifikasi pembayaran QRIS masuk sebelum menyelesaikan pesanan.';
            return;
        }
    }

    isSubmitting.value = true;
    errorMessage.value = '';

    try {
        const csrfToken = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content;

        const isWalkInCustomer = !props.customer?.phone || props.customer.phone === '080000000000' || Boolean(props.customer?.is_walk_in);

        const payload = {
            customer_id: props.customer?.id ?? null,
            walk_in_name: isWalkInCustomer && props.customer?.name && props.customer.name !== 'Pelanggan Umum'
                ? props.customer.name.trim()
                : null,
            items: props.cartItems.map(item => ({
                service_id: item.service.id,
                actual_quantity: item.calculated_area ?? item.actual_qty,
                billed_quantity: item.calculated_area ?? item.billed_qty,
                perfume_variant: null,
                item_condition_notes: item.item_condition_notes || null,
                special_instructions: item.special_instructions || null,
                discount_amount: item.discount_amount || 0,
                length: item.length || null,
                width: item.width || null,
            })),
            discount_amount: props.orderDiscount || 0,
            surcharge_amount: props.tierSurcharge || 0,
            paid_amount: isPaid ? (paymentMethod.value === 'cash' ? tenderNumber.value : props.grandTotal) : 0,
            payment_method: isPaid ? paymentMethod.value : 'cash',
            payment_status: isPaid ? 'paid' : 'unpaid',
            notes: orderNotes.value.trim() || null,
            delivery_option: props.deliveryOption || 'pickup',
            is_debt_approved: !isPaid,
            debt_notes: !isPaid ? 'Bayar saat ambil cucian' : null,
        };

        const res = await fetch('/pos/orders', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken || '',
            },
            body: JSON.stringify(payload),
        });

        if (res.ok) {
            const data = await res.json();
            const transaction = data.transaction || data;
            closeModal();
            emits('checkout-success', transaction);
        } else {
            const errData = await res.json();
            errorMessage.value = errData.message || 'Gagal memproses transaksi kasir.';
        }
    } catch {
        errorMessage.value = 'Terjadi kesalahan sistem saat mengirim transaksi.';
    } finally {
        isSubmitting.value = false;
    }
}
</script>

<template>
    <div class="contents">
    <Transition name="checkout-modal">
        <div
            v-if="isOpen"
            class="fixed inset-0 z-[70] flex items-center justify-center bg-navy-950/60 backdrop-blur-[4px] p-3 sm:p-4"
            @click.self="closeModal"
        >
            <div class="checkout-modal-card bg-surface rounded-xl max-w-xl w-full shadow-lg overflow-hidden flex flex-col max-h-[94vh]">
            <div class="px-4 sm:px-6 py-4 bg-bg border-b border-border flex items-center justify-between gap-3">
                <div>
                    <div class="flex items-center space-x-2">
                        <span
                            :class="[
                                'overline-label px-2.5 py-0.5 rounded-pill',
                                paymentTiming === 'paid' ? 'bg-accent-100 text-accent-600' : 'bg-primary-100 text-primary-700'
                            ]"
                        >
                            {{ paymentTiming === 'paid' ? 'LUNAS DI AWAL' : 'BAYAR PAS AMBIL' }}
                        </span>
                    </div>
                    <h3 class="font-heading font-bold text-lg text-text tracking-tight mt-1">Pembayaran Kasir</h3>
                </div>
                <div class="text-right">
                    <span class="overline-label text-text-muted block">Total Tagihan</span>
                    <span class="font-mono font-bold text-xl text-navy-950 bg-primary-100 px-3 py-1 rounded-md inline-block mt-0.5 tabular-nums">
                        {{ formatRupiah(grandTotal) }}
                    </span>
                </div>
            </div>

            <div class="pl-4 pr-2.5 sm:pl-6 sm:pr-[18px] py-4 sm:py-5 flex-1 overflow-y-auto space-y-4 [&::-webkit-scrollbar]:w-1.5 [&::-webkit-scrollbar-track]:bg-transparent [&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-thumb]:bg-slate-300/80">
                <div class="p-3.5 bg-bg rounded-lg border border-border flex items-center justify-between">
                    <div class="flex items-center space-x-3 min-w-0">
                        <div class="h-9 w-9 rounded-full bg-primary-100 text-primary-700 flex items-center justify-center font-bold text-xs shrink-0">
                            <UserIcon class="h-4 w-4" />
                        </div>
                        <div class="truncate">
                            <span class="font-heading font-bold text-xs text-text block truncate">{{ customer?.name ?? 'Pelanggan Umum' }}</span>
                            <span class="text-[11px] font-mono text-text-muted block truncate mt-0.5">
                                {{ customer?.phone && customer.phone !== '080000000000' ? customer.phone : 'Tanpa No. HP (Walk-in)' }}
                            </span>
                        </div>
                    </div>
                    <div
                        :class="[
                            'shrink-0 flex items-center space-x-1.5 px-3 py-1 rounded-pill border text-xs font-bold',
                            paymentTiming === 'paid'
                                ? 'bg-accent-100 border-accent-500/40 text-accent-700'
                                : 'bg-amber-100 border-amber-300 text-amber-900',
                        ]"
                    >
                        <ShieldCheck v-if="paymentTiming === 'paid'" class="h-3.5 w-3.5 text-accent-700" />
                        <Clock v-else class="h-3.5 w-3.5 text-amber-700" />
                        <span>{{ paymentTiming === 'paid' ? 'Langsung Lunas' : 'Bayar Nanti' }}</span>
                    </div>
                </div>

                <div v-if="errorMessage" class="p-3.5 rounded-md bg-danger/10 border-l-4 border-l-danger text-danger text-xs flex items-start space-x-2">
                    <AlertTriangle class="h-4 w-4 shrink-0 mt-0.5" />
                    <span class="font-medium">{{ errorMessage }}</span>
                </div>

                <div>
                    <label class="overline-label text-text-muted mb-1.5 block">
                        Pilihan Waktu Pembayaran
                    </label>
                    <div class="grid grid-cols-2 gap-3">
                        <button
                            type="button"
                            @click="paymentTiming = 'paid'"
                            :class="[
                                'min-h-[52px] p-3 rounded-md border text-xs flex items-center space-x-3 transition-all duration-[120ms] ease-standard cursor-pointer focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-accent-500',
                                paymentTiming === 'paid'
                                    ? 'bg-accent-100/65 border-accent-500 text-navy-950 font-semibold'
                                    : 'bg-bg border-border text-navy-950 font-medium hover:bg-accent-100/40 hover:border-accent-500',
                            ]"
                        >
                            <CheckCircle2 class="h-5 w-5 shrink-0 text-accent-700" />
                            <div class="text-left">
                                <span class="block leading-tight text-xs">Bayar Sekarang</span>
                                <span class="block text-[11px] text-text-muted font-normal mt-0.5">
                                    Langsung Lunas
                                </span>
                            </div>
                        </button>
                        <button
                            type="button"
                            @click="paymentTiming = 'unpaid'"
                            :class="[
                                'min-h-[52px] p-3 rounded-md border text-xs flex items-center space-x-3 transition-all duration-[120ms] ease-standard cursor-pointer focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-primary-500',
                                paymentTiming === 'unpaid'
                                    ? 'bg-primary-100/70 border-primary-500 text-navy-950 font-semibold'
                                    : 'bg-bg border-border text-navy-950 font-medium hover:bg-primary-100/50 hover:border-primary-500',
                            ]"
                        >
                            <Clock class="h-5 w-5 shrink-0 text-primary-600" />
                            <div class="text-left">
                                <span class="block leading-tight text-xs">Bayar Pas Ambil</span>
                                <span class="block text-[11px] text-text-muted font-normal mt-0.5">
                                    Belum Bayar (Nanti)
                                </span>
                            </div>
                        </button>
                    </div>
                </div>

                <div v-if="paymentTiming === 'paid'" class="space-y-4">
                    <div>
                        <label class="overline-label text-text-muted mb-1.5 block">
                            Pilih Metode Pembayaran
                        </label>
                        <div class="grid grid-cols-2 gap-3">
                            <button
                                type="button"
                                @click="paymentMethod = 'cash'"
                                :class="[
                                    'min-h-[48px] p-3 rounded-md border text-xs flex items-center justify-center space-x-2 transition-all duration-[120ms] ease-standard cursor-pointer focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-accent-500',
                                    paymentMethod === 'cash'
                                        ? 'bg-accent-100/65 border-accent-500 text-navy-950 font-semibold'
                                        : 'bg-bg border-border text-navy-950 font-medium hover:bg-accent-100/40 hover:border-accent-500',
                                ]"
                            >
                                <Banknote class="h-4 w-4 shrink-0 text-accent-700" />
                                <span>Tunai (Cash)</span>
                            </button>
                            <button
                                type="button"
                                @click="paymentMethod = 'qris'"
                                :class="[
                                    'min-h-[48px] p-3 rounded-md border text-xs flex items-center justify-center space-x-2 transition-all duration-[120ms] ease-standard cursor-pointer focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-primary-500',
                                    paymentMethod === 'qris'
                                        ? 'bg-primary-100/70 border-primary-500 text-navy-950 font-semibold'
                                        : 'bg-bg border-border text-navy-950 font-medium hover:bg-primary-100/50 hover:border-primary-500',
                                ]"
                            >
                                <QrCode class="h-4 w-4 shrink-0 text-primary-600" />
                                <span>QRIS Toko</span>
                            </button>
                        </div>
                    </div>

                <div v-if="paymentMethod === 'cash'" class="space-y-3.5 p-4 bg-bg rounded-lg border border-border">
                    <div class="flex items-center justify-between text-xs">
                        <span class="overline-label text-text">Uang Diterima:</span>
                        <div class="flex items-center space-x-1.5">
                            <span class="text-text-muted font-medium text-[11px]">Kembalian:</span>
                            <span
                                :class="[
                                    'font-mono font-semibold text-sm px-2.5 py-0.5 rounded-md tabular-nums',
                                    changeAmount > 0
                                        ? 'bg-accent-100 text-accent-600'
                                        : 'bg-surface text-text-muted border border-border',
                                ]"
                            >
                                {{ formatRupiah(changeAmount) }}
                            </span>
                        </div>
                    </div>

                    <div class="relative">
                        <input
                            v-model="tenderInput"
                            type="text"
                            placeholder="Ketik uang tunai diterima"
                            :class="[
                                'min-h-[46px] w-full rounded-md border border-border bg-surface px-3.5 py-2 text-lg font-mono font-bold text-text focus-visible:outline-none focus-visible:border-primary-600 focus-visible:ring-3 focus-visible:ring-primary-100 transition-all duration-[120ms] ease-standard tabular-nums',
                                isCashUnderpaid ? 'border-danger bg-danger/10' : '',
                            ]"
                        />
                        <div v-if="isCashUnderpaid" class="mt-1 text-[11px] font-medium text-danger flex items-center space-x-1">
                            <AlertTriangle class="h-3.5 w-3.5" />
                            <span>Uang tunai kurang {{ formatRupiah(grandTotal - tenderNumber) }} (Tidak boleh utang)</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-4 gap-2">
                        <button
                            type="button"
                            @click="setExactCash"
                            :class="[
                                'min-h-[40px] px-2 py-1 rounded-pill border text-xs font-bold active:scale-[0.98] cursor-pointer transition-all duration-[120ms] ease-standard focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-accent-500',
                                tenderNumber === grandTotal && grandTotal > 0
                                    ? 'border-accent-500 bg-accent-100/65 text-navy-950'
                                    : 'border-border bg-surface text-text hover:bg-accent-100/45 hover:border-accent-500 hover:text-navy-950',
                            ]"
                        >
                            Uang Pas
                        </button>
                        <button
                            v-for="preset in quickTenders.filter((p) => p !== 10000)"
                            :key="preset"
                            type="button"
                            @click="setPresetTender(preset)"
                            :class="[
                                'min-h-[40px] px-2 py-1 rounded-pill border text-xs font-mono font-bold active:scale-[0.98] cursor-pointer transition-all duration-[120ms] ease-standard focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-accent-500 tabular-nums',
                                tenderNumber === preset
                                    ? 'border-accent-500 bg-accent-100/65 text-navy-950'
                                    : 'border-border bg-surface text-text hover:bg-accent-100/45 hover:border-accent-500 hover:text-navy-950',
                            ]"
                        >
                            {{ preset >= 1000 ? `${preset / 1000}k` : preset }}
                        </button>
                    </div>

                    <div>
                        <label class="overline-label text-text-muted mb-1 block">Catatan Struk (Opsional)</label>
                        <input
                            v-model="orderNotes"
                            type="text"
                            placeholder="Contoh: Titip hanger 2 buah / pakaian wangi ekstra"
                            class="min-h-[42px] w-full rounded-md border border-border bg-surface px-3.5 py-2 text-xs font-medium text-text placeholder:text-text-muted focus-visible:outline-none focus-visible:border-accent-600 focus-visible:ring-3 focus-visible:ring-accent-100 transition-all duration-[120ms] ease-standard"
                        />
                    </div>

                    <Numpad
                        v-model="tenderInput"
                        :allow-decimal="false"
                        class="pt-1"
                    />
                </div>

                <div v-else class="space-y-3.5 p-4 bg-bg rounded-lg border border-border">
                    <div class="text-center p-3.5 rounded-lg bg-primary-100">
                        <span class="overline-label text-primary-700 block">Nominal Transfer QRIS</span>
                        <span class="font-mono font-bold text-2xl text-navy-950 block mt-0.5 tabular-nums">{{ formatRupiah(grandTotal) }}</span>
                        <span class="text-[11px] text-primary-700 block mt-0.5">Harap pastikan pelanggan transfer dengan nominal pas</span>
                    </div>

                    <div class="flex flex-col items-center justify-center p-4 bg-surface rounded-lg border border-border">
                        <button
                            type="button"
                            @click="isQrisZoomed = true"
                            class="group relative flex justify-center rounded-xl p-2 bg-surface border border-border shadow-sm hover:border-accent-500 hover:shadow-md transition-all duration-200 cursor-zoom-in focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-accent-500"
                            title="Klik untuk memperbesar QRIS"
                        >
                            <img
                                src="/images/qris-andiklaundry-poster.jpg"
                                alt="QRIS Resmi Andik Laundry"
                                class="max-w-[210px] max-h-[260px] w-full object-contain rounded-lg transition-transform duration-200 group-hover:scale-[1.03]"
                            />
                        </button>

                        <div class="mt-3">
                            <button
                                type="button"
                                @click="isQrisZoomed = true"
                                class="inline-flex items-center gap-1.5 px-4 py-1.5 text-xs font-bold rounded-pill border border-slate-300 bg-surface hover:bg-accent-100/45 hover:border-accent-500 hover:text-navy-950 text-navy-950 transition-all duration-[150ms] ease-standard cursor-pointer focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-accent-500"
                            >
                                <Maximize2 class="h-3.5 w-3.5" aria-hidden="true" />
                                <span>Tampilan Penuh</span>
                            </button>
                        </div>

                        <div class="mt-3 text-center w-full">
                            <span class="text-xs font-bold text-text block">Andik Laundry, Service</span>
                            <span class="text-[11px] font-mono font-medium text-text-muted block mt-0.5">NMID: ID1026636068961 (A01)</span>
                            <div class="mt-2 p-3 bg-bg rounded-md border border-border text-left text-xs space-y-1">
                                <div class="flex items-center justify-between">
                                    <span class="text-text-muted font-medium">E-Wallet DANA:</span>
                                    <span class="font-mono font-semibold text-text">Scan QRIS / Akun Toko</span>
                                </div>
                            </div>
                            <span class="text-[11px] text-text-muted block mt-1.5">Dukung Semua E-Wallet (DANA, GoPay, OVO, ShopeePay) & M-Banking GPN</span>
                        </div>
                    </div>

                    <div>
                        <label class="overline-label text-text-muted mb-1 block">Catatan Struk (Opsional)</label>
                        <input
                            v-model="orderNotes"
                            type="text"
                            placeholder="Contoh: Titip hanger 2 buah / pakaian wangi ekstra"
                            class="min-h-[42px] w-full rounded-md border border-border bg-surface px-3.5 py-2 text-xs font-medium text-text placeholder:text-text-muted focus-visible:outline-none focus-visible:border-emerald-600 focus-visible:ring-3 focus-visible:ring-emerald-100 transition-all duration-[120ms] ease-standard"
                        />
                    </div>

                    <label
                        class="flex items-start space-x-3 p-3.5 rounded-lg border cursor-pointer transition-all duration-[120ms] ease-standard select-none"
                        :class="isQrisVerified ? 'bg-accent-100/65 border-accent-500 text-navy-950' : 'bg-surface border-border text-navy-950 hover:bg-accent-100/40 hover:border-accent-500'"
                    >
                        <input
                            v-model="isQrisVerified"
                            type="checkbox"
                            class="h-4 w-4 mt-0.5 rounded border-border accent-accent-600 cursor-pointer"
                        />
                        <div class="text-xs leading-snug">
                            <span class="font-bold block">Verifikasi Pembayaran QRIS Masuk</span>
                            <span class="text-text-muted block mt-0.5 font-normal">
                                Saya telah memeriksa mutasi / melihat bukti berhasil transfer senilai {{ formatRupiah(grandTotal) }} dari HP pelanggan.
                            </span>
                        </div>
                    </label>
                </div>
                </div>

                <div v-else class="space-y-3.5 p-4 bg-bg rounded-lg border border-border">
                    <div class="p-4 bg-surface rounded-lg border border-border shadow-sm space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="overline-label text-text flex items-center gap-1.5 min-w-0">
                                <Clock class="h-3.5 w-3.5 shrink-0 text-primary-600" />
                                <span>Status: Belum Lunas</span>
                            </span>
                            <span class="overline-label shrink-0 whitespace-nowrap bg-primary-100 text-primary-700 px-2.5 py-1 rounded-pill">
                                Bayar Pas Ambil
                            </span>
                        </div>
                        <div class="flex items-baseline justify-between gap-3 pt-2 border-t border-border">
                            <span class="text-xs text-text-muted font-medium">Total Tagihan Saat Pengambilan:</span>
                            <span class="text-2xl font-mono font-bold text-navy-950 tabular-nums shrink-0 whitespace-nowrap">{{ formatRupiah(grandTotal) }}</span>
                        </div>
                    </div>

                    <div class="p-4 bg-surface rounded-lg border border-border text-xs space-y-2 shadow-sm">
                        <span class="font-bold text-text block">Alur Pembayaran Pas Ambil:</span>
                        <ul class="space-y-1.5 text-text-muted text-xs leading-relaxed">
                            <li class="flex items-start space-x-2">
                                <span class="text-primary-700 font-bold">1.</span>
                                <span>Cucian langsung masuk antrean cuci dan diproses oleh tim laundry.</span>
                            </li>
                            <li class="flex items-start space-x-2">
                                <span class="text-primary-700 font-bold">2.</span>
                                <span>Pelanggan menerima nota digital WhatsApp dengan status <strong>BELUM LUNAS</strong> dan QRIS resmi.</span>
                            </li>
                            <li class="flex items-start space-x-2">
                                <span class="text-primary-700 font-bold">3.</span>
                                <span>Saat cucian selesai & diambil, pelanggan cukup <strong>menunjukkan nota digital</strong> ke kasir untuk pelunasan via Tunai atau QRIS.</span>
                            </li>
                        </ul>
                    </div>
                </div>

                <div v-if="paymentTiming === 'unpaid'">
                    <label class="overline-label text-text-muted mb-1 block">Catatan Struk (Opsional)</label>
                    <input
                        v-model="orderNotes"
                        type="text"
                        placeholder="Contoh: Titip hanger 2 buah / pakaian wangi ekstra"
                        class="min-h-[42px] w-full rounded-md border border-border bg-surface px-3.5 py-2 text-xs font-medium text-text placeholder:text-text-muted focus-visible:outline-none focus-visible:border-emerald-600 focus-visible:ring-3 focus-visible:ring-emerald-100 transition-all duration-[120ms] ease-standard"
                    />
                </div>
            </div>

            <div class="px-4 sm:px-6 py-4 bg-bg border-t border-border flex items-center space-x-3">
                <button
                    type="button"
                    @click="closeModal"
                    class="min-h-[44px] px-5 py-2 rounded-pill border-[1.5px] border-red-200 bg-red-50/80 text-red-700 lg:border-slate-300 lg:bg-surface lg:text-navy-950 hover:bg-red-50 hover:border-red-300 hover:text-red-700 text-xs font-bold active:scale-[0.98] cursor-pointer transition-all duration-[120ms] ease-standard focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-red-400"
                >
                    Batal
                </button>
                <button
                    type="button"
                    :disabled="isSubmitting || (paymentTiming === 'paid' && (isCashUnderpaid || (paymentMethod === 'qris' && !isQrisVerified)))"
                    @click="processOrderSubmit"
                    class="min-h-[44px] flex-1 px-5 py-2 rounded-pill bg-accent-500 hover:bg-accent-400 text-navy-950 text-sm font-extrabold uppercase tracking-wider shadow-sm active:scale-[0.98] disabled:opacity-40 disabled:pointer-events-none flex items-center justify-center space-x-2 cursor-pointer transition-all duration-[120ms] ease-standard focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-accent-500"
                >
                    <Loader2 v-if="isSubmitting" class="h-4 w-4 animate-spin" />
                    <span v-else>CETAK STRUK</span>
                </button>
            </div>
        </div>
    </div>
    </Transition>

    <!-- Nested Pop-up Zoom QRIS -->
    <Transition name="qris-zoom">
        <div
            v-if="isOpen && isQrisZoomed"
            class="fixed inset-0 z-[80] flex items-center justify-center bg-navy-950/80 backdrop-blur-md p-4"
            @click.self="isQrisZoomed = false"
        >
            <div class="qris-zoom-card relative bg-white rounded-2xl max-w-md w-full p-4 sm:p-5 shadow-2xl border border-white/20 flex flex-col items-center">
                <button
                    type="button"
                    @click="isQrisZoomed = false"
                    class="absolute right-3 top-3 h-8 w-8 rounded-full bg-red-50 text-red-600 border border-red-200 lg:bg-slate-100 lg:text-slate-600 lg:border-slate-200 hover:bg-red-500 hover:border-red-500 hover:text-white flex items-center justify-center transition-all duration-150 cursor-pointer focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-red-400"
                    aria-label="Tutup Tampilan Penuh QRIS"
                >
                    <X class="h-4 w-4" />
                </button>

                <div class="text-center mb-3 pr-6">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-accent-700 bg-accent-100 border border-accent-500/40 px-2.5 py-0.5 rounded-full">
                        Scan QRIS Pembayaran
                    </span>
                    <div class="font-sans font-extrabold text-xl text-navy-950 mt-1.5 tabular-nums">
                        {{ formatRupiah(grandTotal) }}
                    </div>
                </div>

                <img
                    src="/images/qris-andiklaundry-poster.jpg"
                    alt="QRIS Resmi Andik Laundry Tampilan Penuh"
                    class="w-full max-h-[68vh] object-contain rounded-xl border border-slate-200 shadow-sm"
                />
            </div>
        </div>
    </Transition>
    </div>
</template>

<style scoped>
.qris-zoom-enter-active,
.qris-zoom-leave-active {
    transition: opacity 240ms cubic-bezier(0.22, 1, 0.36, 1);
}

.qris-zoom-enter-from,
.qris-zoom-leave-to {
    opacity: 0;
}

.qris-zoom-enter-active .qris-zoom-card {
    transition: transform 340ms cubic-bezier(0.22, 1, 0.36, 1), opacity 240ms ease;
}

.qris-zoom-leave-active .qris-zoom-card {
    transition: transform 200ms cubic-bezier(0.4, 0, 1, 1), opacity 180ms ease;
}

.qris-zoom-enter-from .qris-zoom-card {
    opacity: 0;
    transform: scale(0.62);
}

.qris-zoom-leave-to .qris-zoom-card {
    opacity: 0;
    transform: scale(0.85);
}
.checkout-modal-enter-active,
.checkout-modal-leave-active {
    transition: opacity 240ms cubic-bezier(0.22, 1, 0.36, 1);
}

.checkout-modal-enter-from,
.checkout-modal-leave-to {
    opacity: 0;
}

.checkout-modal-enter-active .checkout-modal-card {
    transition: transform 320ms cubic-bezier(0.22, 1, 0.36, 1), opacity 240ms ease;
}

.checkout-modal-leave-active .checkout-modal-card {
    transition: transform 200ms cubic-bezier(0.4, 0, 1, 1), opacity 180ms ease;
}

.checkout-modal-enter-from .checkout-modal-card {
    opacity: 0;
    transform: translateY(20px) scale(0.95);
}

.checkout-modal-leave-to .checkout-modal-card {
    opacity: 0;
    transform: translateY(10px) scale(0.97);
}
</style>
