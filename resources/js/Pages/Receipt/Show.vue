<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    CheckCircle2,
    Clock,
    Scale,
    Printer,
    Phone,
    AlertCircle,
    ChevronRight,
    Sparkles,
    Shirt,
    ShieldCheck,
    Search,
    Truck,
    Banknote,
    QrCode,
    Coins,
    Loader2,
    X,
    Maximize2,
    Upload,
} from 'lucide-vue-next';
import { formatRupiah, formatDateTimeIndo } from '@/Support/whatsapp';
import WhatsAppIcon from '@/Components/WhatsAppIcon.vue';

interface OrderItem {
    id: number;
    item_name: string;
    pricing_unit: string;
    unit_price: number;
    actual_quantity: number;
    billed_quantity: number;
    discount_amount: number;
    subtotal: number;
    perfume_variant?: string | null;
    item_condition_notes?: string | null;
    special_instructions?: string | null;
}

interface OrderPayment {
    id: number;
    payment_number: string;
    payment_method: string;
    amount: number;
    tender_amount: number;
    change_amount: number;
    payment_status: string;
    paid_at?: string;
}

interface OrderHistory {
    id: number;
    from_status?: string | null;
    to_status: string;
    transition_notes?: string | null;
    created_at?: string;
    user_name?: string;
}

interface OrderData {
    id: number;
    invoice_number: string;
    production_status: string;
    production_status_label: string;
    payment_status: string;
    payment_status_label: string;
    intake_at: string;
    target_completion_at?: string | null;
    actual_completion_at?: string | null;
    picked_up_at?: string | null;
    subtotal_amount: number;
    discount_amount: number;
    surcharge_amount: number;
    tax_amount: number;
    total_amount: number;
    paid_amount: number;
    change_amount: number;
    outstanding_balance: number;
    staging_rack?: string | null;
    notes?: string | null;
    delivery_option?: string | null;
    payment_proof_status?: 'pending' | 'approved' | 'rejected' | null;
    payment_proof_url?: string | null;
    payment_proof_notes?: string | null;
    payment_proof_rejection_reason?: string | null;
    payment_proof_uploaded_at?: string | null;
    customer: {
        id?: number | null;
        name: string;
        phone: string;
        phone_normalized?: string;
        address?: string;
    };
    cashier: {
        id?: number | null;
        name: string;
    };
    items: OrderItem[];
    payments: OrderPayment[];
    status_history: OrderHistory[];
}

interface StoreInfo {
    name: string;
    phone: string;
    address: string;
    paper_width?: string;
    receipt_footer?: string;
}

interface Props {
    order?: OrderData | null;
    store_info: StoreInfo;
    search_query?: string | null;
    not_found_message?: string | null;
    is_admin_view?: boolean;
}

const props = defineProps<Props>();

// 3-Step Production Workflow
const workflowSteps = [
    { key: 'diproses', label: 'Diproses', desc: 'Sedang dikerjakan' },
    { key: 'selesai', label: 'Selesai', desc: 'Siap diambil/diantar' },
    { key: 'sudah_diambil', label: 'Sudah Diambil', desc: 'Telah diterima' },
];

const currentStepIndex = computed(() => {
    if (!props.order) return -1;
    const status = props.order.production_status.toLowerCase().replace('_', '');
    const idx = workflowSteps.findIndex(s => s.key === status);
    return idx >= 0 ? idx : 0;
});

const isCancelled = computed(() => props.order?.production_status.toLowerCase() === 'cancelled');

// Payment Badge (LUNAS / BELUM LUNAS)
const paymentBadge = computed(() => {
    if (!props.order) return { text: '-', bg: 'bg-surface text-text border border-border' };
    const debt = Number(props.order.outstanding_balance || 0);

    if (debt <= 0) {
        return { text: 'LUNAS', bg: 'bg-accent-100 text-accent-700 border border-accent-500/40' };
    }
    return { text: 'BELUM LUNAS (BAYAR PAS AMBIL)', bg: 'bg-warning/15 text-amber-800 border border-warning/20' };
});

// WhatsApp Link
const whatsAppLink = computed(() => {
    const phone = (props.store_info.phone || '').replace(/\D/g, '');
    const cleanPhone = phone.startsWith('0') ? '62' + phone.slice(1) : (phone.startsWith('8') ? '62' + phone : phone);
    const msg = `Halo Andik Laundry, saya ingin konfirmasi pesanan nota ${props.order?.invoice_number || 'terbaru'}.`;
    return `https://wa.me/${cleanPhone}?text=${encodeURIComponent(msg)}`;
});

// Search functionality
const searchQuery = ref(props.search_query ?? '');

watch(
    () => props.search_query,
    (val) => {
        if (typeof val === 'string') {
            searchQuery.value = val;
        }
    },
);

function searchOrder() {
    if (searchQuery.value.trim()) {
        router.get(`/nota/${encodeURIComponent(searchQuery.value.trim())}`);
    }
}

function printReceipt() {
    window.print();
}

// Staff / Cashier Settlement State
const page = usePage();
const authUser = computed(() => (page.props as any).auth?.user);
const canShowAdminPanel = computed(() => Boolean(props.is_admin_view && authUser.value));

const isSettling = ref(false);
const settleErrorMessage = ref('');
const showSettleModal = ref(false);
const isQrisZoomed = ref(false);
const isProofZoomed = ref(false);
const settleMethod = ref<'cash' | 'qris'>('cash');
const settleTender = ref<string>('');

// Customer QRIS Proof Upload State
const selectedProofFile = ref<File | null>(null);
const proofPreviewUrl = ref<string | null>(null);
const proofNotes = ref('');
const isUploadingProof = ref(false);
const proofUploadError = ref('');
const proofUploadSuccess = ref('');
const showReuploadForm = ref(false);

// Admin Proof Review State
const isReviewingProof = ref(false);
const showRejectInput = ref(false);
const rejectReason = ref('');
const reviewError = ref('');

function onProofFileChange(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    proofUploadError.value = '';
    proofUploadSuccess.value = '';

    if (proofPreviewUrl.value) {
        URL.revokeObjectURL(proofPreviewUrl.value);
        proofPreviewUrl.value = null;
    }

    if (!file) {
        selectedProofFile.value = null;
        return;
    }

    if (file.size > 4 * 1024 * 1024) {
        proofUploadError.value = 'Ukuran gambar maksimal 4 MB.';
        selectedProofFile.value = null;
        input.value = '';
        return;
    }

    selectedProofFile.value = file;
    proofPreviewUrl.value = URL.createObjectURL(file);
}

async function submitPaymentProof() {
    if (!props.order || !selectedProofFile.value) {
        proofUploadError.value = 'Silakan pilih foto/screenshot bukti pembayaran terlebih dahulu.';
        return;
    }

    isUploadingProof.value = true;
    proofUploadError.value = '';
    proofUploadSuccess.value = '';

    try {
        const csrfToken = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content;
        const formData = new FormData();
        formData.append('proof_image', selectedProofFile.value);
        if (proofNotes.value.trim()) {
            formData.append('notes', proofNotes.value.trim());
        }

        const res = await fetch(`/receipts/${props.order.invoice_number}/payment-proof`, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken || '',
            },
            body: formData,
        });

        const data = await res.json();
        if (res.ok) {
            proofUploadSuccess.value = data.message || 'Bukti pembayaran berhasil dikirim.';
            selectedProofFile.value = null;
            if (proofPreviewUrl.value) {
                URL.revokeObjectURL(proofPreviewUrl.value);
                proofPreviewUrl.value = null;
            }
            proofNotes.value = '';
            showReuploadForm.value = false;
            router.reload();
        } else {
            proofUploadError.value = data.message || 'Gagal mengunggah bukti pembayaran.';
        }
    } catch {
        proofUploadError.value = 'Terjadi kesalahan saat mengunggah bukti pembayaran.';
    } finally {
        isUploadingProof.value = false;
    }
}

async function approvePaymentProof() {
    if (!props.order) return;
    isReviewingProof.value = true;
    reviewError.value = '';

    try {
        const csrfToken = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content;
        const res = await fetch(`/pos/orders/${props.order.id}/payment-proof/approve`, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken || '',
            },
        });

        const data = await res.json();
        if (res.ok) {
            showRejectInput.value = false;
            router.reload();
        } else {
            reviewError.value = data.message || 'Gagal menyetujui bukti pembayaran.';
        }
    } catch {
        reviewError.value = 'Terjadi kesalahan sistem saat memproses ACC.';
    } finally {
        isReviewingProof.value = false;
    }
}

async function rejectPaymentProof() {
    if (!props.order) return;
    if (!rejectReason.value.trim()) {
        reviewError.value = 'Alasan penolakan wajib diisi.';
        return;
    }

    isReviewingProof.value = true;
    reviewError.value = '';

    try {
        const csrfToken = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content;
        const res = await fetch(`/pos/orders/${props.order.id}/payment-proof/reject`, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken || '',
            },
            body: JSON.stringify({
                reason: rejectReason.value.trim(),
            }),
        });

        const data = await res.json();
        if (res.ok) {
            showRejectInput.value = false;
            rejectReason.value = '';
            router.reload();
        } else {
            reviewError.value = data.message || 'Gagal menolak bukti pembayaran.';
        }
    } catch {
        reviewError.value = 'Terjadi kesalahan sistem saat menolak bukti.';
    } finally {
        isReviewingProof.value = false;
    }
}

function openSettleModal(method: 'cash' | 'qris') {
    settleMethod.value = method;
    settleTender.value = String(props.order?.outstanding_balance || 0);
    settleErrorMessage.value = '';
    showSettleModal.value = true;
}

async function confirmSettlement() {
    if (!props.order) return;
    isSettling.value = true;
    settleErrorMessage.value = '';

    try {
        const csrfToken = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content;
        const tenderVal = settleMethod.value === 'cash'
            ? (Number(settleTender.value.replace(/[^0-9]/g, '')) || props.order.outstanding_balance)
            : props.order.outstanding_balance;

        const res = await fetch(`/pos/orders/${props.order.id}/payments`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken || '',
            },
            body: JSON.stringify({
                amount: props.order.outstanding_balance,
                tender_amount: tenderVal,
                payment_method: settleMethod.value,
                notes: 'Pelunasan saat pengambilan pakaian',
            }),
        });

        if (res.ok) {
            showSettleModal.value = false;
            router.reload();
        } else {
            const data = await res.json();
            settleErrorMessage.value = data.message || 'Gagal memproses pelunasan kasir.';
        }
    } catch {
        settleErrorMessage.value = 'Terjadi kesalahan sistem saat menghubungi server.';
    } finally {
        isSettling.value = false;
    }
}

// Map production status to step index for 3-step workflow
function getStatusStepIndex(status: string): number {
    const s = status.toLowerCase();
    if (s === 'diproses' || s === 'waiting' || s === 'washing' || s === 'drying' || s === 'ironing' || s === 'qc' || s === 'received') {
        return 0;
    }
    if (s === 'selesai' || s === 'ready_for_pickup' || s === 'completed') {
        return 1;
    }
    if (s === 'sudah_diambil' || s === 'picked_up' || s === 'taken') {
        return 2;
    }
    return 0;
}

const mappedStepIndex = computed(() => {
    if (!props.order) return -1;
    return getStatusStepIndex(props.order.production_status);
});

// Check if order is unpaid
const isUnpaid = computed(() => props.order && props.order.outstanding_balance > 0);

const receiptFooterTerms = computed(() => {
    const raw = (props.store_info?.receipt_footer ?? '').trim();
    if (!raw) {
        return { title: '', items: [] as string[], fallback: '' };
    }

    const firstNumMatch = raw.match(/\b1\.\s+/);
    if (!firstNumMatch || firstNumMatch.index === undefined) {
        return { title: '', items: [] as string[], fallback: raw };
    }

    const title = raw.slice(0, firstNumMatch.index).trim().replace(/:$/, '');
    const body = raw.slice(firstNumMatch.index);
    const items = body
        .split(/(?=\b\d+\.\s+)/)
        .map((part) => part.replace(/^\d+\.\s+/, '').trim())
        .filter(Boolean);

    return { title, items, fallback: '' };
});
</script>

<template>
    <Head :title="order ? `Nota Digital - ${order.invoice_number} | ${store_info.name}` : `Cari Nota | ${store_info.name}`" />

    <div class="min-h-screen bg-bg text-text font-body pb-12 antialiased">
        <!-- Top Navbar -->
        <header class="bg-navy-950 text-white border-b border-navy-900 sticky top-0 z-30 shadow-md no-print">
            <div class="max-w-3xl mx-auto px-3 sm:px-4 py-3 flex items-center justify-between gap-2">
                <Link href="/" class="flex items-center gap-2.5 min-w-0 group">
                    <img
                        src="/images/logo-a.webp?v=1.4"
                        alt="Logo Andik Laundry"
                        class="h-9 w-9 rounded-xl object-contain bg-white/10 p-1 border border-white/10 shrink-0 group-hover:bg-white/20 transition-colors"
                        width="36"
                        height="36"
                    />
                    <div class="min-w-0">
                        <h1 class="font-heading font-bold text-sm text-white leading-tight truncate">{{ store_info.name }}</h1>
                        <p class="text-[11px] font-medium text-text-on-dark-muted truncate">Nota Digital & Status Live</p>
                    </div>
                </Link>

                <div v-if="order" class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                    <button
                        type="button"
                        @click="printReceipt"
                        class="min-h-[40px] sm:min-h-[42px] px-3 sm:px-3.5 py-1.5 rounded-xl border border-white/20 bg-surface/10 hover:bg-surface/20 text-white text-xs font-bold shadow-xs flex items-center gap-1.5 transition-all cursor-pointer"
                        aria-label="Cetak Nota"
                    >
                        <Printer class="h-4 w-4 text-white shrink-0" />
                        <span class="hidden sm:inline">Cetak Nota</span>
                    </button>
                </div>
            </div>
        </header>

        <!-- Main Content Container -->
        <main class="max-w-3xl mx-auto px-4 pt-6 space-y-6">
            <!-- No Order Found: Search Section -->
            <div v-if="!order" class="bg-surface rounded-2xl p-6 sm:p-8 border border-border shadow-sm text-center space-y-5">
                <div
                    v-if="not_found_message"
                    role="alert"
                    class="rounded-2xl border border-danger/25 bg-red-50/90 p-4 sm:p-5 text-left space-y-3"
                >
                    <div class="flex items-start gap-3">
                        <div class="h-9 w-9 rounded-xl bg-danger/10 text-danger flex items-center justify-center shrink-0">
                            <AlertCircle class="h-5 w-5" aria-hidden="true" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="font-heading font-bold text-sm sm:text-base text-navy-950">
                                Nota Salah atau Tidak Ditemukan
                            </p>
                            <p class="text-xs sm:text-sm text-red-900/90 mt-1 leading-relaxed">
                                {{ not_found_message }}
                            </p>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        <Link
                            href="/"
                            class="inline-flex min-h-[40px] items-center justify-center rounded-pill bg-accent-500 hover:bg-accent-600 px-4 text-xs font-bold text-navy-950 shadow-xs transition-colors"
                        >
                            Kembali ke Beranda
                        </Link>
                    </div>
                </div>
                <div class="h-14 w-14 rounded-2xl bg-primary-100 text-primary-600 flex items-center justify-center mx-auto shadow-xs">
                    <Search class="h-6 w-6 stroke-[2]" />
                </div>
                <div>
                    <h2 class="font-heading font-bold text-xl sm:text-2xl text-navy-950">Cari Nota Digital</h2>
                    <p class="text-sm font-medium text-text-muted mt-1">Masukkan nomor nota atau nomor WhatsApp pelanggan</p>
                </div>
                <div class="flex flex-col sm:flex-row gap-2 max-w-md mx-auto">
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Contoh: INV-20261212-0001"
                        class="flex-1 min-h-[44px] rounded-xl border border-border bg-surface px-4 py-2 text-sm font-semibold text-text placeholder:text-text-muted shadow-xs focus:outline-none focus:ring-2 focus:ring-primary-100 focus:border-primary-600"
                        @keyup.enter="searchOrder"
                    />
                    <button
                        type="button"
                        @click="searchOrder"
                        class="min-h-[44px] px-6 rounded-pill bg-primary-700 hover:bg-navy-800 text-white font-bold text-sm shadow-xs transition-all cursor-pointer"
                    >
                        Cari
                    </button>
                </div>
                <p class="text-xs font-medium text-text-muted">
                    Atau buka langsung tautan unik yang dikirimkan ke pesan WhatsApp Anda.
                </p>
            </div>

            <!-- Order Found -->
            <template v-else>
                <!-- Order Header Card (Consistent with POS Receipt) -->
                <div class="bg-surface rounded-2xl p-4 sm:p-7 border border-border shadow-sm space-y-4">
                    <div class="pb-3 border-b border-dashed border-border flex flex-col sm:flex-row sm:items-center justify-between gap-1 text-xs text-text-muted">
                        <span class="font-heading font-bold text-navy-950 uppercase tracking-wide">{{ store_info.name }}</span>
                        <span class="leading-snug">{{ store_info.address }} · WA {{ store_info.phone }}</span>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-border">
                        <div class="min-w-0">
                            <div class="flex items-center flex-wrap gap-2">
                                <span class="text-[11px] font-bold uppercase tracking-wider bg-primary-100 text-primary-700 px-2.5 py-0.5 rounded-pill">
                                    Nota Resmi
                                </span>
                                <span :class="['px-2.5 py-0.5 rounded-pill text-[11px] font-bold uppercase tracking-wider', paymentBadge.bg]">
                                    {{ paymentBadge.text }}
                                </span>
                            </div>
                            <h2 class="font-heading font-extrabold text-xl sm:text-3xl text-navy-950 mt-2 tracking-tight break-all tabular-nums">
                                {{ order.invoice_number }}
                            </h2>
                        </div>

                        <div class="text-left sm:text-right shrink-0">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-text-muted block">Total Tagihan</span>
                            <span class="font-bold text-xl sm:text-3xl text-navy-950 tabular-nums">
                                {{ formatRupiah(order.total_amount) }}
                            </span>
                        </div>
                    </div>

                    <!-- Customer & Metadata Grid -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4 text-xs">
                        <div>
                            <span class="text-text-muted block text-[11px] font-bold uppercase tracking-wider">Pelanggan</span>
                            <span class="font-bold text-text text-sm mt-0.5 block">{{ order.customer.name }}</span>
                            <span v-if="order.customer.phone" class="text-[11px] text-text-muted tabular-nums">{{ order.customer.phone }}</span>
                        </div>
                        <div>
                            <span class="text-text-muted block text-[11px] font-bold uppercase tracking-wider">Waktu Masuk</span>
                            <span class="font-semibold text-text mt-0.5 block tabular-nums">{{ formatDateTimeIndo(order.intake_at) }}</span>
                        </div>
                        <div>
                            <span class="text-text-muted block text-[11px] font-bold uppercase tracking-wider">Estimasi Selesai</span>
                            <span class="font-bold text-primary-700 mt-0.5 block tabular-nums">{{ formatDateTimeIndo(order.target_completion_at) }}</span>
                        </div>
                    </div>

                    <!-- Delivery Option Display -->
                    <div v-if="order.delivery_option === 'delivery'" class="p-4 bg-primary-100/50 rounded-lg border border-primary-600/30">
                        <div class="flex items-center space-x-2.5">
                            <Truck class="h-6 w-6 text-primary-600 shrink-0" />
                            <div>
                                <span class="text-xs font-bold uppercase tracking-wider text-primary-700 block">Pilihan Pengantaran</span>
                                <span class="text-sm font-bold text-text">Antar Jemput (Gratis &lt; 3 km)</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- LIVE PRODUCTION 3-STATE TRACKER -->
                <div class="bg-surface rounded-2xl p-4 sm:p-7 border border-border shadow-sm space-y-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center space-x-2">
                            <Clock class="h-5 w-5 text-text" />
                            <h3 class="font-bold text-base text-text">Pelacakan Progres Cucian</h3>
                        </div>
                        <span class="text-xs font-bold px-2.5 py-0.5 rounded-pill bg-primary-100 text-primary-700">
                            {{ order.production_status_label }}
                        </span>
                    </div>

                    <!-- Cancelled Warning if applicable -->
                    <div v-if="isCancelled" class="p-4 rounded-lg bg-danger/10 border border-danger/20 text-danger flex items-center space-x-3">
                        <AlertCircle class="h-6 w-6 text-danger shrink-0" />
                        <div>
                            <span class="font-bold text-sm block">Pesanan Dibatalkan</span>
                            <span class="text-xs font-medium text-danger">Pesanan ini telah dibatalkan oleh pemilik/kasir.</span>
                        </div>
                    </div>

                    <!-- 3-Step Timeline (3 columns side-by-side on mobile & desktop) -->
                    <div v-else class="space-y-4 pt-1">
                        <div class="grid grid-cols-3 gap-2 sm:gap-3">
                            <div
                                v-for="(step, sIdx) in workflowSteps"
                                :key="step.key"
                                :class="[
                                    'p-2.5 sm:p-4 rounded-lg transition-all flex flex-col items-center text-center gap-1.5 sm:gap-2',
                                    sIdx < mappedStepIndex
                                        ? 'bg-accent-100/70 border border-accent-500/45 text-accent-700 shadow-xs'
                                        : (sIdx === mappedStepIndex
                                            ? 'bg-primary-100/80 border-2 border-primary-600 text-navy-900 shadow-xs'
                                            : 'bg-bg border border-border text-text-muted'),
                                ]"
                            >
                                <div class="shrink-0">
                                    <CheckCircle2 v-if="sIdx < mappedStepIndex" class="h-6 w-6 text-accent-700" />
                                    <div v-else-if="sIdx === mappedStepIndex" class="h-6 w-6 sm:h-7 sm:w-7 rounded-pill bg-primary-600 text-white flex items-center justify-center font-bold text-xs shadow-xs">
                                        {{ sIdx + 1 }}
                                    </div>
                                    <div v-else class="h-6 w-6 rounded-pill border border-border bg-surface flex items-center justify-center text-xs font-semibold text-text-muted">
                                        {{ sIdx + 1 }}
                                    </div>
                                </div>

                                <div class="min-w-0">
                                    <span class="font-bold text-xs sm:text-sm block leading-tight">{{ step.label }}</span>
                                    <span class="text-[10px] sm:text-[11px] font-medium opacity-80 block mt-0.5 leading-tight">{{ step.desc }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Current Step Status Banner -->
                        <div class="p-3.5 rounded-md bg-bg border border-border text-text flex items-center justify-between text-xs">
                            <div class="flex items-center space-x-2">
                                <Sparkles class="h-4 w-4 text-primary-600 shrink-0" />
                                <span class="font-medium">
                                    Status: <strong class="font-bold text-text">{{ workflowSteps[mappedStepIndex]?.label ?? order.production_status_label }}</strong>:
                                    {{ workflowSteps[mappedStepIndex]?.desc ?? 'Sedang diproses' }}
                                </span>
                            </div>
                            <span class="font-mono text-xs text-text-muted hidden sm:inline font-bold uppercase">
                                Tahap {{ mappedStepIndex + 1 }} dari 3
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Customer & Cashier Pickup Payment Section for Unpaid Orders -->
                <div v-if="isUnpaid && order.outstanding_balance > 0" class="space-y-4">
                    <!-- Customer Pickup Instruction Card -->
                    <div class="bg-surface rounded-lg p-6 sm:p-8 border border-border shadow-sm space-y-3">
                        <div class="p-4 bg-warning/15 rounded-lg border border-warning/20 text-left">
                            <div class="flex items-center space-x-2 text-warning font-bold text-xs uppercase tracking-wider">
                                <Clock class="h-4 w-4 text-warning" />
                                <span>Bayar Pas Ambil Cucian</span>
                            </div>
                            <p class="text-xs text-warning font-medium mt-1.5 leading-relaxed">
                                Pakaian Anda sedang kami rawat & cuci. Saat pakaian bersih siap diambil, cukup <strong>tunjukkan bukti nota digital ini</strong> ke meja kasir Andik Laundry untuk pelunasan via Tunai (Cash) atau QRIS.
                            </p>
                        </div>

                        <!-- Cashier Settlement & Proof Review Card (Visible ONLY on /nota/* for Logged-in Staff) -->
                        <div v-if="canShowAdminPanel" class="p-4 bg-accent-100/45 rounded-lg border border-accent-500/40 space-y-3 text-left no-print">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center space-x-2">
                                    <Coins class="h-4 w-4 text-accent-700 shrink-0" />
                                    <span class="font-bold text-xs uppercase tracking-wider text-accent-700">Panel Khusus Admin / Kasir</span>
                                </div>
                                <span class="rounded-pill bg-white/80 px-2.5 py-0.5 text-[11px] font-semibold text-navy-950 font-mono border border-accent-500/30">
                                    Staf: {{ authUser.name }}
                                </span>
                            </div>

                            <!-- Customer Uploaded QRIS Proof Review -->
                            <div v-if="order.payment_proof_url" class="p-3.5 rounded-lg bg-surface border border-border space-y-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-navy-950">Bukti Transfer QRIS Pelanggan</span>
                                    <span
                                        class="rounded-pill px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider"
                                        :class="order.payment_proof_status === 'pending'
                                            ? 'bg-amber-100 text-amber-900 border border-amber-300'
                                            : (order.payment_proof_status === 'rejected'
                                                ? 'bg-red-100 text-red-700 border border-red-200'
                                                : 'bg-accent-100 text-accent-700 border border-accent-500/40')"
                                    >
                                        {{ order.payment_proof_status === 'pending' ? 'Menunggu ACC' : (order.payment_proof_status === 'rejected' ? 'Ditolak' : 'Disetujui') }}
                                    </span>
                                </div>

                                <div class="flex items-start gap-3">
                                    <button
                                        type="button"
                                        @click="isProofZoomed = true"
                                        class="shrink-0 rounded-lg border border-border bg-bg p-1 hover:border-accent-500 transition-colors cursor-zoom-in"
                                        title="Klik untuk perbesar bukti"
                                    >
                                        <img
                                            :src="order.payment_proof_url"
                                            alt="Bukti Pembayaran Pelanggan"
                                            class="h-20 w-20 object-cover rounded-md"
                                        />
                                    </button>
                                    <div class="min-w-0 flex-1 text-xs space-y-1">
                                        <p v-if="order.payment_proof_notes" class="text-text font-medium">
                                            Catatan: <span class="font-semibold">{{ order.payment_proof_notes }}</span>
                                        </p>
                                        <p v-if="order.payment_proof_uploaded_at" class="text-[11px] text-text-muted">
                                            Diunggah: {{ formatDateTimeIndo(order.payment_proof_uploaded_at) }}
                                        </p>
                                        <button
                                            type="button"
                                            @click="isProofZoomed = true"
                                            class="text-[11px] font-bold text-primary-600 hover:underline cursor-pointer"
                                        >
                                            Perbesar Gambar Bukti
                                        </button>
                                    </div>
                                </div>

                                <div v-if="reviewError" class="text-xs font-semibold text-danger">
                                    {{ reviewError }}
                                </div>

                                <div v-if="order.payment_proof_status === 'pending'" class="space-y-2 pt-1">
                                    <div class="grid grid-cols-2 gap-2">
                                        <button
                                            type="button"
                                            :disabled="isReviewingProof"
                                            @click="approvePaymentProof"
                                            class="min-h-[40px] px-3 py-2 rounded-md bg-accent-500 hover:bg-accent-400 text-navy-950 font-extrabold text-xs uppercase tracking-wider cursor-pointer disabled:opacity-50 transition-all"
                                        >
                                            {{ isReviewingProof ? 'Memproses...' : 'ACC Pelunasan QRIS' }}
                                        </button>
                                        <button
                                            type="button"
                                            :disabled="isReviewingProof"
                                            @click="showRejectInput = !showRejectInput"
                                            class="min-h-[40px] px-3 py-2 rounded-md border border-red-300 bg-red-50 hover:bg-red-100 text-red-700 font-bold text-xs uppercase tracking-wider cursor-pointer disabled:opacity-50 transition-all"
                                        >
                                            Tolak Bukti
                                        </button>
                                    </div>

                                    <div v-if="showRejectInput" class="flex items-center gap-2 pt-1">
                                        <input
                                            v-model="rejectReason"
                                            type="text"
                                            placeholder="Alasan penolakan (mis. nominal kurang / buram)"
                                            class="min-h-[38px] flex-1 rounded-md border border-border bg-surface px-3 py-1.5 text-xs text-text focus:outline-none focus:border-red-400"
                                        />
                                        <button
                                            type="button"
                                            :disabled="isReviewingProof"
                                            @click="rejectPaymentProof"
                                            class="min-h-[38px] px-3 rounded-md bg-red-600 hover:bg-red-700 text-white text-xs font-bold cursor-pointer disabled:opacity-50"
                                        >
                                            Kirim Tolak
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <p class="text-[11px] text-text font-medium">
                                Atau proses pelunasan langsung saat pelanggan di meja kasir:
                            </p>
                            <div class="grid grid-cols-2 gap-2 pt-0.5">
                                <button
                                    type="button"
                                    @click="openSettleModal('cash')"
                                    class="min-h-[44px] px-3 py-2 bg-accent-500 text-navy-950 font-extrabold text-xs uppercase tracking-wider rounded-md hover:bg-accent-400 cursor-pointer flex items-center justify-center space-x-1.5 transition-all shadow-xs"
                                >
                                    <Banknote class="h-4 w-4" />
                                    <span>Lunas Tunai</span>
                                </button>
                                <button
                                    type="button"
                                    @click="openSettleModal('qris')"
                                    class="min-h-[44px] px-3 py-2 bg-primary-600 text-white font-bold text-xs uppercase tracking-wider rounded-md hover:bg-primary-700 cursor-pointer flex items-center justify-center space-x-1.5 transition-all shadow-xs"
                                >
                                    <QrCode class="h-4 w-4" />
                                    <span>Lunas QRIS</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- QRIS Payment Card for Unpaid Orders -->
                    <div class="bg-surface rounded-lg p-6 sm:p-8 border border-border shadow-sm text-center space-y-4">
                        <div class="flex items-center justify-center space-x-2 text-text">
                            <span class="font-bold text-base uppercase tracking-wider">Pembayaran Non-Tunai (QRIS)</span>
                        </div>
                        <div class="p-5 bg-bg rounded-lg border border-border max-w-sm mx-auto shadow-xs flex flex-col items-center">
                            <button
                                type="button"
                                @click="isQrisZoomed = true"
                                class="group relative flex justify-center rounded-xl p-2 bg-surface border border-border shadow-sm hover:border-accent-500 hover:shadow-md transition-all duration-200 cursor-zoom-in focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-accent-500"
                                title="Klik untuk memperbesar QRIS"
                            >
                                <img
                                    src="/images/qris-andiklaundry-poster.jpg"
                                    alt="QRIS Resmi Andik Laundry"
                                    class="qris-image max-w-[210px] max-h-[260px] w-full object-contain rounded-lg transition-transform duration-200 group-hover:scale-[1.03]"
                                />
                            </button>

                            <div class="mt-3 no-print">
                                <button
                                    type="button"
                                    @click="isQrisZoomed = true"
                                    class="inline-flex items-center gap-1.5 px-4 py-1.5 text-xs font-bold rounded-pill border border-slate-300 bg-surface hover:bg-accent-100/45 hover:border-accent-500 hover:text-navy-950 text-navy-950 transition-all duration-[150ms] ease-standard cursor-pointer focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-accent-500"
                                >
                                    <Maximize2 class="h-3.5 w-3.5" aria-hidden="true" />
                                    <span>Tampilan Penuh</span>
                                </button>
                            </div>

                            <p class="text-xs font-medium text-text-muted mt-3">Scan QRIS melalui mobile banking atau aplikasi e-wallet Anda</p>
                            <p class="text-2xl font-extrabold font-mono text-text mt-2">
                                {{ formatRupiah(order.outstanding_balance) }}
                            </p>
                        </div>

                        <!-- Customer QRIS Proof Upload Section -->
                        <div class="max-w-sm mx-auto text-left space-y-3 pt-2 no-print">
                            <div
                                v-if="order.payment_proof_status === 'pending' && !showReuploadForm"
                                class="p-4 rounded-lg border border-amber-300 bg-amber-50 space-y-2.5"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-extrabold uppercase tracking-wider text-amber-900">
                                        Menunggu Verifikasi Admin
                                    </span>
                                    <span class="rounded-pill bg-amber-200/70 px-2.5 py-0.5 text-[10px] font-bold text-amber-950">
                                        Bukti Terkirim
                                    </span>
                                </div>
                                <p class="text-xs text-amber-900 leading-relaxed">
                                    Bukti transfer QRIS Anda sudah kami terima dan sedang dicek oleh admin/kasir.
                                </p>
                                <div v-if="order.payment_proof_url" class="flex items-center gap-3 pt-1">
                                    <button
                                        type="button"
                                        @click="isProofZoomed = true"
                                        class="shrink-0 rounded-md border border-amber-300 bg-white p-1 cursor-zoom-in"
                                    >
                                        <img
                                            :src="order.payment_proof_url"
                                            alt="Bukti Pembayaran Terkirim"
                                            class="h-14 w-14 object-cover rounded-sm"
                                        />
                                    </button>
                                    <div class="text-xs space-y-1">
                                        <button
                                            type="button"
                                            @click="isProofZoomed = true"
                                            class="block font-bold text-primary-700 hover:underline cursor-pointer"
                                        >
                                            Lihat Bukti
                                        </button>
                                        <button
                                            type="button"
                                            @click="showReuploadForm = true"
                                            class="block font-semibold text-navy-950 hover:underline cursor-pointer"
                                        >
                                            Ganti / Upload Ulang
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div v-else class="p-4 rounded-lg border border-border bg-bg space-y-3">
                                <div
                                    v-if="order.payment_proof_status === 'rejected'"
                                    class="p-3 rounded-md border border-red-200 bg-red-50 text-xs text-red-800 space-y-0.5"
                                >
                                    <p class="font-bold">Bukti Sebelumnya Ditolak Admin</p>
                                    <p v-if="order.payment_proof_rejection_reason">
                                        Alasan: {{ order.payment_proof_rejection_reason }}
                                    </p>
                                </div>

                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-navy-950">Upload Bukti Pembayaran QRIS</span>
                                    <button
                                        v-if="showReuploadForm"
                                        type="button"
                                        @click="showReuploadForm = false"
                                        class="text-[11px] font-semibold text-text-muted hover:text-navy-950 cursor-pointer"
                                    >
                                        Batal
                                    </button>
                                </div>

                                <label class="flex flex-col items-center justify-center gap-1.5 rounded-lg border-2 border-dashed border-border bg-surface p-3.5 text-center cursor-pointer hover:border-accent-500 transition-colors">
                                    <Upload class="h-5 w-5 text-primary-600" aria-hidden="true" />
                                    <span class="text-xs font-semibold text-navy-950">
                                        {{ selectedProofFile ? selectedProofFile.name : 'Pilih foto / screenshot bukti transfer' }}
                                    </span>
                                    <span class="text-[11px] text-text-muted">JPG, PNG, atau WEBP (maks. 4 MB)</span>
                                    <input
                                        type="file"
                                        accept="image/png,image/jpeg,image/webp"
                                        class="sr-only"
                                        @change="onProofFileChange"
                                    />
                                </label>

                                <img
                                    v-if="proofPreviewUrl"
                                    :src="proofPreviewUrl"
                                    alt="Preview Bukti Transfer"
                                    class="mx-auto max-h-40 rounded-lg border border-border object-contain bg-surface p-1"
                                />

                                <input
                                    v-model="proofNotes"
                                    type="text"
                                    placeholder="Catatan pengirim (opsional, mis. a.n. Budi)"
                                    class="min-h-[40px] w-full rounded-md border border-border bg-surface px-3 py-1.5 text-xs text-text placeholder:text-text-muted focus:outline-none focus:border-accent-500"
                                />

                                <p v-if="proofUploadError" class="text-xs font-semibold text-danger">
                                    {{ proofUploadError }}
                                </p>
                                <p v-if="proofUploadSuccess" class="text-xs font-semibold text-accent-700">
                                    {{ proofUploadSuccess }}
                                </p>

                                <button
                                    type="button"
                                    :disabled="isUploadingProof || !selectedProofFile"
                                    @click="submitPaymentProof"
                                    class="min-h-[42px] w-full rounded-pill bg-accent-500 hover:bg-accent-400 text-navy-950 text-xs font-extrabold uppercase tracking-wider shadow-xs disabled:opacity-45 cursor-pointer flex items-center justify-center gap-2 transition-all"
                                >
                                    <Loader2 v-if="isUploadingProof" class="h-4 w-4 animate-spin" />
                                    <Upload v-else class="h-4 w-4" />
                                    <span>{{ isUploadingProof ? 'Mengirim Bukti...' : 'Kirim Bukti Pembayaran' }}</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Itemized Breakdown Table -->
                <div class="bg-surface rounded-lg p-6 sm:p-8 border border-border shadow-sm space-y-4">
                    <h3 class="font-bold text-base text-text flex items-center space-x-2">
                        <Shirt class="h-5 w-5 text-text" />
                        <span>Rincian Item & Biaya</span>
                    </h3>

                    <div class="overflow-x-auto border border-border rounded-lg">
                        <table class="w-full text-left text-xs min-w-[480px] sm:min-w-0">
                            <thead>
                                <tr class="bg-bg border-b border-border text-text font-bold uppercase tracking-wider">
                                    <th class="py-3 px-4">Layanan</th>
                                    <th class="py-3 px-4 text-center">Jumlah / Berat</th>
                                    <th class="py-3 px-4 text-right">Tarif Satuan</th>
                                    <th class="py-3 px-4 text-right">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="item in order.items" :key="item.id" class="hover:bg-bg transition-colors">
                                    <td class="py-3 px-4">
                                        <span class="font-bold text-text block">{{ item.item_name }}</span>
                                        <div v-if="item.item_condition_notes" class="flex flex-wrap items-center gap-1.5 mt-1 text-[11px]">
                                            <span class="inline-flex items-center text-danger bg-danger/10 border border-danger/20 px-2 py-0.5 rounded-md font-medium">
                                                Catatan: {{ item.item_condition_notes }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 text-center font-mono font-bold text-text">
                                        <span>{{ item.actual_quantity }} {{ item.pricing_unit }}</span>
                                        <span v-if="item.billed_quantity > item.actual_quantity" class="text-[10px] text-danger block font-semibold">
                                            (Cas min. {{ item.billed_quantity }} {{ item.pricing_unit }})
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-right font-mono text-text">
                                        {{ formatRupiah(item.unit_price) }}
                                    </td>
                                    <td class="py-3 px-4 text-right font-mono font-bold text-text">
                                        {{ formatRupiah(item.subtotal) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Financial Ledger Summary -->
                    <div class="pt-3 border-t border-border space-y-1.5 max-w-xs ml-auto text-xs">
                        <div class="flex justify-between font-medium text-text-muted">
                            <span>Subtotal:</span>
                            <span class="font-mono text-text font-bold">{{ formatRupiah(order.subtotal_amount) }}</span>
                        </div>
                        <div v-if="order.surcharge_amount > 0" class="flex justify-between font-medium text-primary-600">
                            <span>Biaya Kecepatan:</span>
                            <span class="font-mono font-bold">+{{ formatRupiah(order.surcharge_amount) }}</span>
                        </div>
                        <div v-if="order.discount_amount > 0" class="flex justify-between font-medium text-danger">
                            <span>Diskon:</span>
                            <span class="font-mono font-bold">-{{ formatRupiah(order.discount_amount) }}</span>
                        </div>
                        <div class="flex justify-between font-extrabold text-sm text-text pt-1.5 border-t border-border">
                            <span>Total Tagihan:</span>
                            <span class="font-mono text-text">{{ formatRupiah(order.total_amount) }}</span>
                        </div>
                        <div class="flex justify-between font-medium text-text-muted">
                            <span>Sudah Dibayar:</span>
                            <span class="font-mono font-bold text-text">{{ formatRupiah(order.paid_amount) }}</span>
                        </div>
                        <div v-if="order.outstanding_balance > 0" class="flex justify-between font-bold text-danger pt-1.5 border-t border-border">
                            <span>Sisa Pembayaran:</span>
                            <span class="font-mono font-extrabold">{{ formatRupiah(order.outstanding_balance) }}</span>
                        </div>
                        <div v-else class="flex justify-between font-bold text-accent-700 pt-1.5 border-t border-border">
                            <span>Status:</span>
                            <span class="bg-accent-100 text-accent-700 border border-accent-500/40 px-2 py-0.5 rounded-pill text-[11px]">LUNAS</span>
                        </div>
                    </div>
                </div>

                <!-- Store Information Footer & Terms -->
                <div class="bg-surface rounded-lg p-6 border border-border shadow-sm text-center space-y-3">
                    <div class="space-y-1">
                        <h4 class="font-bold text-sm text-text">{{ store_info.name }}</h4>
                        <p class="text-xs font-medium text-text-muted">{{ store_info.address }}</p>
                        <p class="text-xs text-text font-mono font-semibold">No. WA Toko: {{ store_info.phone }}</p>
                    </div>

                    <div
                        v-if="receiptFooterTerms.items.length > 0"
                        class="max-w-md mx-auto pt-3 border-t border-border text-left space-y-1.5"
                    >
                        <p v-if="receiptFooterTerms.title" class="text-[11px] font-bold uppercase tracking-wider text-navy-950 text-center">
                            {{ receiptFooterTerms.title }}
                        </p>
                        <ol class="list-decimal list-outside pl-5 space-y-1 text-xs font-medium text-text-muted leading-relaxed">
                            <li v-for="(item, idx) in receiptFooterTerms.items" :key="idx">
                                {{ item }}
                            </li>
                        </ol>
                    </div>
                    <p
                        v-else-if="receiptFooterTerms.fallback"
                        class="text-xs font-medium text-text-muted italic max-w-md mx-auto pt-2 border-t border-border"
                    >
                        {{ receiptFooterTerms.fallback }}
                    </p>

                    <div class="pt-3 flex items-center justify-center no-print">
                        <a
                            :href="whatsAppLink"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center justify-center gap-2 min-h-[42px] px-5 py-2 rounded-pill bg-accent-500 hover:bg-accent-400 text-navy-950 font-extrabold text-xs shadow-xs transition-all cursor-pointer"
                        >
                            <WhatsAppIcon class="h-4 w-4" />
                            <span>Hubungi Admin via WhatsApp</span>
                        </a>
                    </div>
                </div>
            </template>
        </main>

        <!-- Cashier Settlement Confirmation Modal -->
        <div
            v-if="showSettleModal && order"
            class="fixed inset-0 z-50 flex items-center justify-center bg-navy-950/60 backdrop-blur-sm p-4 no-print"
            @click.self="showSettleModal = false"
        >
            <div class="bg-surface rounded-lg max-w-md w-full border border-border shadow-2xl overflow-hidden flex flex-col">
                <div class="px-6 py-4 bg-navy-950 text-white flex items-center justify-between">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider bg-surface/10 text-text-muted px-2 py-0.5 rounded-pill">
                            Kasir • Pelunasan Nota
                        </span>
                        <h3 class="font-bold text-lg text-white tracking-tight mt-1">Konfirmasi Pembayaran</h3>
                    </div>
                    <button
                        type="button"
                        @click="showSettleModal = false"
                        class="h-8 w-8 rounded-pill bg-surface/10 text-white flex items-center justify-center hover:bg-surface/20 transition-all cursor-pointer"
                    >
                        <X class="h-4 w-4" />
                    </button>
                </div>

                <div class="p-5 space-y-4">
                    <!-- Error Alert -->
                    <div v-if="settleErrorMessage" class="p-3 rounded-md bg-danger/10 border border-danger/20 text-xs text-danger font-semibold flex items-center space-x-2">
                        <AlertCircle class="h-4 w-4 text-danger shrink-0" />
                        <span>{{ settleErrorMessage }}</span>
                    </div>

                    <!-- Customer & Invoice Info -->
                    <div class="p-3.5 bg-bg rounded-md border border-border text-xs space-y-1">
                        <div class="flex justify-between">
                            <span class="font-medium text-text-muted">No. Nota:</span>
                            <span class="font-mono font-bold text-text">{{ order.invoice_number }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="font-medium text-text-muted">Pelanggan:</span>
                            <span class="font-bold text-text">{{ order.customer?.name ?? 'Pelanggan Umum' }}</span>
                        </div>
                        <div class="flex justify-between pt-1 border-t border-border">
                            <span class="font-bold text-text">Sisa Tagihan:</span>
                            <span class="font-mono font-bold text-base text-danger">{{ formatRupiah(order.outstanding_balance) }}</span>
                        </div>
                    </div>

                    <!-- Payment Method Toggle -->
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-text mb-1.5">
                            Metode Pelunasan
                        </label>
                        <div class="grid grid-cols-2 gap-2">
                            <button
                                type="button"
                                @click="settleMethod = 'cash'"
                                :class="[
                                    'p-2.5 rounded-md border text-xs font-bold flex items-center justify-center space-x-2 transition-all cursor-pointer',
                                    settleMethod === 'cash' ? 'bg-accent-500 text-navy-950 border-accent-500 shadow-xs font-extrabold' : 'bg-surface border-border text-text hover:bg-bg'
                                ]"
                            >
                                <Banknote class="h-4 w-4" />
                                <span>Tunai (Cash)</span>
                            </button>
                            <button
                                type="button"
                                @click="settleMethod = 'qris'"
                                :class="[
                                    'p-2.5 rounded-md border text-xs font-bold flex items-center justify-center space-x-2 transition-all cursor-pointer',
                                    settleMethod === 'qris' ? 'bg-primary-600 text-white border-primary-600 shadow-xs' : 'bg-surface border-border text-text hover:bg-bg'
                                ]"
                            >
                                <QrCode class="h-4 w-4" />
                                <span>QRIS Manual</span>
                            </button>
                        </div>
                    </div>

                    <!-- Cash Tender (if cash) -->
                    <div v-if="settleMethod === 'cash'" class="space-y-1.5">
                        <label class="block text-xs font-bold uppercase tracking-wider text-text">
                            Uang Tunai Diterima (Rp)
                        </label>
                        <input
                            v-model="settleTender"
                            type="text"
                            class="min-h-[44px] w-full rounded-md border border-border bg-surface px-3.5 py-2 text-base font-mono font-bold text-text shadow-xs focus:outline-none focus:ring-2 focus:ring-primary-100 focus:border-primary-600"
                            placeholder="Ketik nominal tunai"
                        />
                    </div>
                </div>

                <div class="p-4 bg-bg border-t border-border flex items-center space-x-2.5">
                    <button
                        type="button"
                        @click="showSettleModal = false"
                        class="min-h-[44px] px-4 rounded-md border border-border bg-surface text-text text-xs font-bold hover:bg-bg cursor-pointer shadow-xs"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="isSettling"
                        @click="confirmSettlement"
                        class="min-h-[44px] flex-1 px-4 rounded-md bg-accent-500 hover:bg-accent-400 text-navy-950 text-xs font-extrabold uppercase tracking-wider shadow-xs disabled:opacity-50 cursor-pointer flex items-center justify-center space-x-1.5 transition-all"
                    >
                        <Loader2 v-if="isSettling" class="h-4 w-4 animate-spin" />
                        <span v-else>Konfirmasi Lunas & Simpan</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Pop-up Tampilan Penuh QRIS -->
        <Transition name="qris-zoom">
            <div
                v-if="isQrisZoomed && order"
                class="fixed inset-0 z-[80] flex items-center justify-center bg-navy-950/80 backdrop-blur-md p-4 no-print"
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
                            {{ formatRupiah(order.outstanding_balance) }}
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

        <!-- Pop-up Perbesar Bukti Transfer Pelanggan -->
        <Transition name="qris-zoom">
            <div
                v-if="isProofZoomed && order?.payment_proof_url"
                class="fixed inset-0 z-[80] flex items-center justify-center bg-navy-950/80 backdrop-blur-md p-4 no-print"
                @click.self="isProofZoomed = false"
            >
                <div class="qris-zoom-card relative bg-white rounded-2xl max-w-md w-full p-4 sm:p-5 shadow-2xl border border-white/20 flex flex-col items-center">
                    <button
                        type="button"
                        @click="isProofZoomed = false"
                        class="absolute right-3 top-3 h-8 w-8 rounded-full bg-red-50 text-red-600 border border-red-200 lg:bg-slate-100 lg:text-slate-600 lg:border-slate-200 hover:bg-red-500 hover:border-red-500 hover:text-white flex items-center justify-center transition-all duration-150 cursor-pointer focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-red-400"
                        aria-label="Tutup Preview Bukti Pembayaran"
                    >
                        <X class="h-4 w-4" />
                    </button>

                    <div class="text-center mb-3 pr-6">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-primary-700 bg-primary-100 px-2.5 py-0.5 rounded-full">
                            Bukti Pembayaran Pelanggan
                        </span>
                        <div class="font-mono font-bold text-sm text-navy-950 mt-1.5">
                            {{ order.invoice_number }}
                        </div>
                    </div>

                    <img
                        :src="order.payment_proof_url"
                        alt="Bukti Pembayaran QRIS Tampilan Penuh"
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
</style>

<style>
@page {
    size: A4 portrait;
    margin: 12mm 15mm;
}

@media print {
    header,
    .no-print {
        display: none !important;
    }
    body {
        background-color: white !important;
    }
    main {
        max-width: 100% !important;
        padding: 0 !important;
        margin: 0 !important;
    }
}
</style>
