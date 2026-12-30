<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from '@/Components/ui/card';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import DatePicker from '@/Components/ui/DatePicker.vue';
import {
    Calendar,
    Printer,
    Download,
    QrCode,
    CreditCard,
    CheckCircle2,
    Wallet,
} from 'lucide-vue-next';

interface Props {
    recap: {
        mode: 'daily' | 'monthly';
        date: string;
        end_date: string;
        month: string;
        date_formatted: string;
        store_info: {
            name: string;
            phone: string;
            address: string;
        };
        cash_summary: {
            cash_in: number;
            cash_out: number;
            transfer_out: number;
            total_out: number;
            net_cash_on_hand: number;
            net_total_balance: number;
        };
        digital_summary: {
            qris: number;
            bank_transfer: number;
            ewallet: number;
            total_digital: number;
        };
        revenue_summary: {
            total_payments_received: number;
            total_orders_invoiced: number;
            new_receivables: number;
            debt_settled_today: number;
        };
        operational_volume: {
            total_orders: number;
            total_weight_kg: number;
            total_pieces: number;
        };
        payments_list: {
            id: number;
            payment_number: string;
            invoice_number: string;
            customer_name: string;
            payment_method: string;
            payment_method_label: string;
            amount: number;
            paid_at: string | null;
            paid_at_label: string;
            notes: string | null;
        }[];
        expenses_list: {
            id: number;
            expense_number: string;
            expense_date: string;
            category: string;
            category_label: string;
            description: string;
            amount: number;
            payment_method: string;
        }[];
    };
    selected_mode: 'daily' | 'monthly';
    selected_date: string;
    selected_month: string;
}

const props = defineProps<Props>();

const currentMode = ref<'daily' | 'monthly'>(props.selected_mode || 'daily');
const currentDate = ref(props.selected_date);
const currentMonth = ref(props.selected_month);

watch(
    () => [props.selected_mode, props.selected_date, props.selected_month] as const,
    ([nextMode, nextDate, nextMonth]) => {
        currentMode.value = nextMode || 'daily';
        currentDate.value = nextDate;
        currentMonth.value = nextMonth;
    }
);

function fetchRecap() {
    router.get(
        '/owner/daily-recap',
        {
            mode: currentMode.value,
            date: currentDate.value,
            month: currentMonth.value,
        },
        { preserveState: true, replace: true }
    );
}

function setMode(mode: 'daily' | 'monthly') {
    if (currentMode.value === mode) {
        return;
    }
    currentMode.value = mode;
    fetchRecap();
}

function onDateChange() {
    fetchRecap();
}

function onMonthChange() {
    fetchRecap();
}

const csvExportUrl = computed(() => {
    const params = new URLSearchParams({
        mode: currentMode.value,
        date: currentDate.value,
        month: currentMonth.value,
    });
    return `/owner/daily-recap/export-csv?${params.toString()}`;
});

function formatNumber(val: number): string {
    return new Intl.NumberFormat('id-ID').format(val || 0);
}

function formatDateIndo(isoDate: string): string {
    if (!isoDate) {
        return '-';
    }
    const [y, m, d] = isoDate.split('-').map(Number);
    if (!y || !m || !d) {
        return isoDate;
    }
    return new Intl.DateTimeFormat('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(new Date(y, m - 1, d));
}

function formatShortDateIndo(isoDate: string): string {
    if (!isoDate || isoDate === '-') {
        return '-';
    }
    const [y, m, d] = isoDate.split('-').map(Number);
    if (!y || !m || !d) {
        return isoDate;
    }
    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }).format(new Date(y, m - 1, d));
}

function paymentBadgeVariant(method: string): 'default' | 'secondary' | 'outline' | 'teal' | 'warning' | 'success' {
    if (method === 'cash') {
        return 'success';
    }
    if (method === 'qris') {
        return 'teal';
    }
    return 'secondary';
}

const isMonthly = computed(() => props.recap.mode === 'monthly');

const totalExpenses = computed(() =>
    props.recap.cash_summary.total_out ??
    props.recap.expenses_list.reduce((sum, exp) => sum + Number(exp.amount || 0), 0)
);

const transferExpenses = computed(() =>
    props.recap.cash_summary.transfer_out ??
    props.recap.expenses_list
        .filter((exp) => exp.payment_method !== 'cash')
        .reduce((sum, exp) => sum + Number(exp.amount || 0), 0)
);

const netTotalBalance = computed(() =>
    props.recap.cash_summary.net_total_balance ??
    (Number(props.recap.revenue_summary.total_payments_received || 0) - Number(totalExpenses.value || 0))
);

const periodLabel = computed(() =>
    isMonthly.value
        ? props.recap.date_formatted
        : formatDateIndo(props.recap.date)
);

const cleanupPrintClass = () => {
    document.body.classList.remove('printing-daily-recap');
    window.removeEventListener('afterprint', cleanupPrintClass);
};

async function printDailySlip() {
    await nextTick();
    document.body.classList.add('printing-daily-recap');
    window.removeEventListener('afterprint', cleanupPrintClass);
    window.addEventListener('afterprint', cleanupPrintClass);
    window.print();
}

onBeforeUnmount(() => {
    cleanupPrintClass();
});
</script>

<template>
    <AppLayout :title="isMonthly ? 'Rekap Kas Bulanan' : 'Rekap Kas Harian'">
        <div class="space-y-6">
            <!-- Header with Mode Switcher, Period Picker, Export CSV & Print Button -->
            <div class="flex flex-col gap-4 bg-surface p-5 rounded-lg border border-border shadow-sm print:hidden">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-lg sm:text-xl font-heading font-bold text-navy-950 tracking-tight">
                                {{ isMonthly ? 'Arus Kas & Pendapatan Bulanan' : 'Arus Kas & Laci Harian' }}
                            </h2>
                            <Badge variant="teal" class="text-xs">{{ recap.date_formatted }}</Badge>
                        </div>
                        <p class="text-sm text-text-muted mt-1">
                            Rincian pendapatan masuk, pengeluaran toko, sisa bersih keseluruhan, dan uang fisik di laci.
                        </p>
                    </div>

                    <!-- Mode Switcher (Harian | Bulanan) -->
                    <div class="inline-flex items-center p-1 rounded-full bg-bg border border-border self-start shrink-0" role="tablist" aria-label="Mode rekap">
                        <button
                            type="button"
                            role="tab"
                            :aria-selected="currentMode === 'daily'"
                            @click="setMode('daily')"
                            :class="[
                                'px-4 py-1.5 rounded-full text-xs font-bold transition-all min-h-[36px]',
                                currentMode === 'daily'
                                    ? 'bg-navy-950 text-white shadow-sm'
                                    : 'text-text-muted hover:text-text',
                            ]"
                        >
                            Harian
                        </button>
                        <button
                            type="button"
                            role="tab"
                            :aria-selected="currentMode === 'monthly'"
                            @click="setMode('monthly')"
                            :class="[
                                'px-4 py-1.5 rounded-full text-xs font-bold transition-all min-h-[36px]',
                                currentMode === 'monthly'
                                    ? 'bg-navy-950 text-white shadow-sm'
                                    : 'text-text-muted hover:text-text',
                            ]"
                        >
                            Bulanan
                        </button>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-3 border-t border-border">
                    <div class="w-full sm:w-64">
                        <DatePicker
                            v-if="currentMode === 'daily'"
                            v-model="currentDate"
                            :allow-clear="false"
                            align="left"
                            @change="onDateChange"
                        />
                        <div v-else class="relative">
                            <Calendar class="h-4 w-4 text-text-muted absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                            <input
                                v-model="currentMonth"
                                type="month"
                                @change="onMonthChange"
                                aria-label="Pilih bulan rekap"
                                class="w-full min-h-[44px] pl-10 pr-3.5 rounded-full border border-border bg-bg text-sm font-semibold text-text focus:outline-none focus:ring-2 focus:ring-primary-500/30 focus:border-primary-500"
                            />
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <a
                            :href="csvExportUrl"
                            download
                            class="inline-flex items-center justify-center min-h-[44px] px-4 rounded-full border border-border bg-surface hover:bg-bg text-sm font-bold text-navy-950 transition-colors gap-2 shadow-sm whitespace-nowrap"
                        >
                            <Download class="h-4 w-4" />
                            <span>Download CSV</span>
                        </a>

                        <Button
                            type="button"
                            variant="default"
                            @click="printDailySlip"
                            class="min-h-[44px] gap-2 font-bold shadow-sm whitespace-nowrap"
                        >
                            <Printer class="h-4 w-4" />
                            <span>Cetak Struk Rekap</span>
                        </Button>
                    </div>
                </div>
            </div>

            <!-- 4 Primary Metric Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 print:hidden">
                <!-- 1. Total Uang Masuk -->
                <Card class="border-border shadow-sm rounded-lg bg-surface">
                    <CardHeader class="pb-2">
                        <CardTitle class="text-xs uppercase font-bold text-text-muted">Total Uang Masuk</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold font-mono text-success tabular-nums">
                            Rp {{ formatNumber(recap.revenue_summary.total_payments_received) }}
                        </div>
                        <p class="text-xs text-text-muted mt-1">
                            Tunai Rp {{ formatNumber(recap.cash_summary.cash_in) }} · Non-Tunai Rp {{ formatNumber(recap.digital_summary.total_digital) }}
                        </p>
                    </CardContent>
                </Card>

                <!-- 2. Total Pengeluaran Toko -->
                <Card class="border-border shadow-sm rounded-lg bg-surface">
                    <CardHeader class="pb-2">
                        <CardTitle class="text-xs uppercase font-bold text-text-muted">Total Pengeluaran</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold font-mono text-danger tabular-nums">
                            Rp {{ formatNumber(totalExpenses) }}
                        </div>
                        <p class="text-xs text-text-muted mt-1">
                            Tunai Rp {{ formatNumber(recap.cash_summary.cash_out) }}
                            <template v-if="transferExpenses > 0">
                                · Transfer Rp {{ formatNumber(transferExpenses) }}
                            </template>
                        </p>
                    </CardContent>
                </Card>

                <!-- 3. Sisa Bersih (Masuk - Keluar, Semua Metode) -->
                <Card class="border-border shadow-sm rounded-lg bg-surface">
                    <CardHeader class="pb-2">
                        <CardTitle class="text-xs uppercase font-bold text-text-muted">Sisa Bersih (Masuk − Keluar)</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div
                            :class="[
                                'text-2xl font-bold font-mono tabular-nums',
                                netTotalBalance >= 0 ? 'text-primary-700' : 'text-danger',
                            ]"
                        >
                            {{ netTotalBalance < 0 ? '-' : '' }}Rp {{ formatNumber(Math.abs(netTotalBalance)) }}
                        </div>
                        <div class="flex items-center space-x-1.5 text-xs text-text-muted mt-1">
                            <Wallet class="h-3.5 w-3.5 shrink-0" />
                            <span>Semua metode (Tunai + Digital)</span>
                        </div>
                    </CardContent>
                </Card>

                <!-- 4. Hero: Sisa Bersih Kas Tunai di Laci -->
                <Card class="border border-success/30 bg-success/10 shadow-sm rounded-lg">
                    <CardHeader class="pb-2">
                        <CardTitle class="text-xs uppercase font-bold text-success">Sisa Kas Bersih di Laci</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold font-mono text-text tabular-nums">
                            Rp {{ formatNumber(recap.cash_summary.net_cash_on_hand) }}
                        </div>
                        <div class="flex items-center space-x-1.5 text-xs text-success mt-1 font-semibold">
                            <CheckCircle2 class="h-3.5 w-3.5 text-success shrink-0" />
                            <span>Kas Tunai − Pengeluaran Tunai</span>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Detailed Breakdowns: Digital Payments & Operational Volume -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 print:hidden">
                <!-- Digital Non-Cash (Col 6) -->
                <Card class="lg:col-span-6 border-border shadow-sm rounded-lg bg-surface">
                    <CardHeader>
                        <CardTitle class="text-base font-heading font-bold text-text">Rincian Pembayaran Non-Tunai</CardTitle>
                        <CardDescription class="text-xs text-text-muted">
                            Masuk langsung ke rekening / e-wallet
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div class="flex items-center justify-between p-3 rounded-md bg-bg border border-border">
                            <div class="flex items-center space-x-3">
                                <QrCode class="h-5 w-5 text-primary-700" />
                                <div>
                                    <div class="text-sm font-bold text-text">QRIS</div>
                                    <div class="text-xs text-text-muted">Statis / Merchant QR</div>
                                </div>
                            </div>
                            <div class="font-mono font-bold text-text tabular-nums">
                                Rp {{ formatNumber(recap.digital_summary.qris) }}
                            </div>
                        </div>

                        <div class="flex items-center justify-between p-3 rounded-md bg-bg border border-border">
                            <div class="flex items-center space-x-3">
                                <CreditCard class="h-5 w-5 text-primary-600" />
                                <div>
                                    <div class="text-sm font-bold text-text">Transfer Bank</div>
                                    <div class="text-xs text-text-muted">BCA / Mandiri / BRI</div>
                                </div>
                            </div>
                            <div class="font-mono font-bold text-text tabular-nums">
                                Rp {{ formatNumber(recap.digital_summary.bank_transfer) }}
                            </div>
                        </div>

                        <div class="pt-2 border-t border-border flex justify-between items-center text-sm font-bold text-text">
                            <span>Total Non-Tunai</span>
                            <span class="font-mono text-primary-700 tabular-nums">Rp {{ formatNumber(recap.digital_summary.total_digital) }}</span>
                        </div>
                    </CardContent>
                </Card>

                <!-- Operational Volume & Receivables (Col 6) -->
                <Card class="lg:col-span-6 border-border shadow-sm rounded-lg bg-surface">
                    <CardHeader>
                        <CardTitle class="text-base font-heading font-bold text-text">Volume Cucian & Piutang</CardTitle>
                        <CardDescription class="text-xs text-text-muted">
                            {{ isMonthly ? 'Beban cucian fisik dan status piutang bulan ini' : 'Beban cucian fisik dan status piutang hari ini' }}
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <div class="grid grid-cols-3 gap-2 text-center">
                            <div class="p-3 bg-bg rounded-md border border-border">
                                <div class="text-xs text-text-muted">Total Nota</div>
                                <div class="text-xl font-bold font-mono text-text mt-1">
                                    {{ recap.operational_volume.total_orders }}
                                </div>
                            </div>
                            <div class="p-3 bg-bg rounded-md border border-border">
                                <div class="text-xs text-text-muted">Berat Kiloan</div>
                                <div class="text-xl font-bold font-mono text-primary-700 mt-1">
                                    {{ recap.operational_volume.total_weight_kg }} kg
                                </div>
                            </div>
                            <div class="p-3 bg-bg rounded-md border border-border">
                                <div class="text-xs text-text-muted">Item Satuan</div>
                                <div class="text-xl font-bold font-mono text-warning mt-1">
                                    {{ recap.operational_volume.total_pieces }} pcs
                                </div>
                            </div>
                        </div>

                        <div class="p-3 bg-bg rounded-md border border-border text-xs space-y-1.5">
                            <div class="flex justify-between">
                                <span class="text-text-muted">Total Nilai Nota Diterima:</span>
                                <span class="font-mono font-bold text-text tabular-nums">Rp {{ formatNumber(recap.revenue_summary.total_orders_invoiced) }}</span>
                            </div>
                            <div class="flex justify-between text-warning">
                                <span>Piutang Baru (Bayar Nanti):</span>
                                <span class="font-mono font-bold tabular-nums">Rp {{ formatNumber(recap.revenue_summary.new_receivables) }}</span>
                            </div>
                            <div class="flex justify-between text-success">
                                <span>Pelunasan Piutang Lama:</span>
                                <span class="font-mono font-bold tabular-nums">Rp {{ formatNumber(recap.revenue_summary.debt_settled_today) }}</span>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- List of Income / Payments Received -->
            <Card class="border-border shadow-sm rounded-lg bg-surface print:hidden">
                <CardHeader>
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <CardTitle class="text-base font-heading font-bold text-text">
                                {{ isMonthly ? 'Rincian Penghasilan Bulan Ini' : 'Rincian Penghasilan Hari Ini' }}
                            </CardTitle>
                            <CardDescription class="text-xs text-text-muted">
                                Daftar pembayaran lunas yang masuk beserta nota dan pelanggan
                            </CardDescription>
                        </div>
                        <Badge variant="success" class="shrink-0">{{ recap.payments_list.length }} Pembayaran</Badge>
                    </div>
                </CardHeader>
                <CardContent class="p-0">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm text-text">
                            <thead class="bg-bg border-y border-border text-[11px] uppercase tracking-wider text-text-muted font-semibold">
                                <tr>
                                    <th class="px-5 py-3">No. Nota</th>
                                    <th class="px-5 py-3">Pelanggan</th>
                                    <th class="px-5 py-3">Waktu Bayar</th>
                                    <th class="px-5 py-3">Metode</th>
                                    <th class="px-5 py-3 text-right">Nominal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border">
                                <tr v-if="recap.payments_list.length === 0">
                                    <td colspan="5" class="px-5 py-6 text-center text-text-muted text-xs">
                                        Belum ada pembayaran masuk yang tercatat pada periode ini.
                                    </td>
                                </tr>
                                <tr v-for="pay in recap.payments_list" :key="pay.id" class="hover:bg-bg transition-colors">
                                    <td class="px-5 py-3 font-mono font-bold text-xs whitespace-nowrap">
                                        <Link
                                            v-if="pay.invoice_number && pay.invoice_number !== '-'"
                                            :href="`/receipts/${pay.invoice_number}`"
                                            class="text-primary-700 hover:text-primary-600 hover:underline"
                                        >
                                            {{ pay.invoice_number }}
                                        </Link>
                                        <span v-else class="text-text-muted">-</span>
                                    </td>
                                    <td class="px-5 py-3">
                                        <div class="text-sm font-medium text-text">{{ pay.customer_name }}</div>
                                        <div v-if="pay.notes" class="text-[11px] text-text-muted truncate max-w-[220px]">{{ pay.notes }}</div>
                                    </td>
                                    <td class="px-5 py-3 text-xs text-text-muted whitespace-nowrap">
                                        {{ pay.paid_at_label }}
                                    </td>
                                    <td class="px-5 py-3 text-xs whitespace-nowrap">
                                        <Badge :variant="paymentBadgeVariant(pay.payment_method)">
                                            {{ pay.payment_method_label }}
                                        </Badge>
                                    </td>
                                    <td class="px-5 py-3 font-mono font-bold text-sm text-right text-success tabular-nums whitespace-nowrap">
                                        Rp {{ formatNumber(pay.amount) }}
                                    </td>
                                </tr>
                            </tbody>
                            <tfoot v-if="recap.payments_list.length > 0" class="bg-bg border-t border-border">
                                <tr>
                                    <td colspan="4" class="px-5 py-3 text-xs font-bold uppercase tracking-wider text-text-muted text-right">
                                        Total Penghasilan Masuk
                                    </td>
                                    <td class="px-5 py-3 font-mono font-extrabold text-sm text-right text-success tabular-nums whitespace-nowrap">
                                        Rp {{ formatNumber(recap.revenue_summary.total_payments_received) }}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </CardContent>
            </Card>

            <!-- List of Expenses -->
            <Card class="border-border shadow-sm rounded-lg bg-surface print:hidden">
                <CardHeader>
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <CardTitle class="text-base font-heading font-bold text-text">
                                {{ isMonthly ? 'Rincian Pengeluaran Toko Bulan Ini' : 'Rincian Pengeluaran Toko Hari Ini' }}
                            </CardTitle>
                            <CardDescription class="text-xs text-text-muted">
                                Catatan belanja gas, deterjen, dan bahan operasional
                            </CardDescription>
                        </div>
                        <Badge variant="outline" class="shrink-0">{{ recap.expenses_list.length }} Catatan</Badge>
                    </div>
                </CardHeader>
                <CardContent class="p-0">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm text-text">
                            <thead class="bg-bg border-y border-border text-[11px] uppercase tracking-wider text-text-muted font-semibold">
                                <tr>
                                    <th class="px-5 py-3">No. Nota</th>
                                    <th v-if="isMonthly" class="px-5 py-3">Tanggal</th>
                                    <th class="px-5 py-3">Kategori</th>
                                    <th class="px-5 py-3">Keterangan</th>
                                    <th class="px-5 py-3">Metode Bayar</th>
                                    <th class="px-5 py-3 text-right">Nominal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border">
                                <tr v-if="recap.expenses_list.length === 0">
                                    <td :colspan="isMonthly ? 6 : 5" class="px-5 py-6 text-center text-text-muted text-xs">
                                        Tidak ada pengeluaran operasional yang dicatat pada periode ini.
                                    </td>
                                </tr>
                                <tr v-for="exp in recap.expenses_list" :key="exp.id" class="hover:bg-bg transition-colors">
                                    <td class="px-5 py-3 font-mono font-bold text-xs text-text whitespace-nowrap">{{ exp.expense_number }}</td>
                                    <td v-if="isMonthly" class="px-5 py-3 text-xs text-text-muted whitespace-nowrap">
                                        {{ formatShortDateIndo(exp.expense_date) }}
                                    </td>
                                    <td class="px-5 py-3 text-xs text-text-muted">{{ exp.category }}</td>
                                    <td class="px-5 py-3 text-sm text-text">{{ exp.description }}</td>
                                    <td class="px-5 py-3 text-xs whitespace-nowrap">
                                        <Badge :variant="exp.payment_method === 'cash' ? 'outline' : 'secondary'">
                                            {{ exp.payment_method === 'cash' ? 'Tunai Laci' : 'Transfer' }}
                                        </Badge>
                                    </td>
                                    <td class="px-5 py-3 font-mono font-bold text-sm text-right text-danger tabular-nums whitespace-nowrap">
                                        Rp {{ formatNumber(exp.amount) }}
                                    </td>
                                </tr>
                            </tbody>
                            <tfoot v-if="recap.expenses_list.length > 0" class="bg-bg border-t border-border">
                                <tr>
                                    <td :colspan="isMonthly ? 5 : 4" class="px-5 py-3 text-xs font-bold uppercase tracking-wider text-text-muted text-right">
                                        Total Pengeluaran
                                    </td>
                                    <td class="px-5 py-3 font-mono font-extrabold text-sm text-right text-danger tabular-nums whitespace-nowrap">
                                        Rp {{ formatNumber(totalExpenses) }}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </CardContent>
            </Card>

            <!-- Printable Recap Sheet (Hidden on Screen, Visible on Print) -->
            <div id="daily-recap-slip" class="hidden print:block text-black">
                <div class="text-center pb-4 border-b-2 border-black space-y-1">
                    <div class="text-2xl font-extrabold tracking-tight">{{ recap.store_info.name }}</div>
                    <div class="text-sm text-neutral-700 leading-snug">{{ recap.store_info.address }}</div>
                    <div class="text-sm font-medium text-neutral-700">Telp / WA: {{ recap.store_info.phone }}</div>
                </div>

                <div class="py-4 text-center border-b border-dashed border-black">
                    <div class="text-lg font-extrabold tracking-wide uppercase">
                        {{ isMonthly ? 'Ringkasan Kas Bulanan' : 'Ringkasan Kas Harian' }}
                    </div>
                    <div class="text-sm font-semibold mt-1">
                        {{ periodLabel }} ({{ isMonthly ? recap.month : recap.date }})
                    </div>
                </div>

                <div class="py-4 space-y-2 text-sm border-b border-dashed border-black">
                    <div class="text-xs font-extrabold uppercase tracking-wider text-neutral-700 mb-2">Ringkasan Order</div>
                    <div class="flex justify-between gap-4">
                        <span>Total Nota</span>
                        <span class="font-bold tabular-nums">{{ recap.operational_volume.total_orders }} Nota</span>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span>Total Berat Kiloan</span>
                        <span class="font-bold tabular-nums">{{ recap.operational_volume.total_weight_kg }} kg</span>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span>Total Item Satuan</span>
                        <span class="font-bold tabular-nums">{{ recap.operational_volume.total_pieces }} pcs</span>
                    </div>
                </div>

                <div class="py-4 space-y-2 text-sm border-b border-dashed border-black">
                    <div class="text-xs font-extrabold uppercase tracking-wider text-neutral-700 mb-2">Rincian Penghasilan Masuk</div>
                    <div v-if="recap.payments_list.length === 0" class="text-neutral-600 italic">
                        Tidak ada pembayaran masuk pada periode ini.
                    </div>
                    <div
                        v-for="pay in recap.payments_list"
                        :key="pay.id"
                        class="flex items-start justify-between gap-4"
                    >
                        <div class="min-w-0">
                            <span class="font-medium">{{ pay.customer_name }}</span>
                            <span class="text-xs text-neutral-600 ml-1">({{ pay.invoice_number }} · {{ pay.payment_method_label }})</span>
                        </div>
                        <span class="font-semibold tabular-nums shrink-0">Rp {{ formatNumber(pay.amount) }}</span>
                    </div>
                    <div class="pt-2 mt-2 border-t border-dashed border-neutral-400 space-y-1 text-xs text-neutral-700">
                        <div class="flex justify-between gap-4">
                            <span>Tunai (Cash)</span>
                            <span class="tabular-nums">Rp {{ formatNumber(recap.cash_summary.cash_in) }}</span>
                        </div>
                        <div class="flex justify-between gap-4">
                            <span>QRIS</span>
                            <span class="tabular-nums">Rp {{ formatNumber(recap.digital_summary.qris) }}</span>
                        </div>
                        <div class="flex justify-between gap-4">
                            <span>Transfer Bank</span>
                            <span class="tabular-nums">Rp {{ formatNumber(recap.digital_summary.bank_transfer) }}</span>
                        </div>
                    </div>
                    <div class="flex justify-between gap-4 text-base font-extrabold pt-2 mt-2 border-t border-black">
                        <span>TOTAL UANG MASUK</span>
                        <span class="tabular-nums">Rp {{ formatNumber(recap.revenue_summary.total_payments_received) }}</span>
                    </div>
                </div>

                <div class="py-4 space-y-2 text-sm border-b border-dashed border-black">
                    <div class="text-xs font-extrabold uppercase tracking-wider text-neutral-700 mb-2">Pengeluaran Toko</div>
                    <div v-if="recap.expenses_list.length === 0" class="text-neutral-600 italic">
                        Tidak ada pengeluaran pada periode ini.
                    </div>
                    <div
                        v-for="exp in recap.expenses_list"
                        :key="exp.id"
                        class="flex items-start justify-between gap-4"
                    >
                        <div class="min-w-0">
                            <span class="font-medium">{{ exp.description }}</span>
                            <span class="text-xs text-neutral-600 ml-1">({{ exp.payment_method === 'cash' ? 'Tunai' : 'Transfer' }})</span>
                        </div>
                        <span class="font-semibold tabular-nums shrink-0">Rp {{ formatNumber(exp.amount) }}</span>
                    </div>
                    <div class="flex justify-between gap-4 text-base font-extrabold pt-2 mt-2 border-t border-black">
                        <span>TOTAL PENGELUARAN</span>
                        <span class="tabular-nums">Rp {{ formatNumber(totalExpenses) }}</span>
                    </div>
                    <div class="flex justify-between gap-4 text-xs text-neutral-600">
                        <span>Rincian metode:</span>
                        <span class="tabular-nums">
                            Tunai Rp {{ formatNumber(recap.cash_summary.cash_out) }}
                            <template v-if="transferExpenses > 0">
                                · Transfer Rp {{ formatNumber(transferExpenses) }}
                            </template>
                        </span>
                    </div>
                </div>

                <div class="py-4 space-y-2 text-sm border-b border-dashed border-black">
                    <div class="flex justify-between gap-4 text-base font-extrabold">
                        <span>SISA BERSIH (MASUK - KELUAR)</span>
                        <span class="tabular-nums">{{ netTotalBalance < 0 ? '-' : '' }}Rp {{ formatNumber(Math.abs(netTotalBalance)) }}</span>
                    </div>
                </div>

                <div class="py-5 text-center border-b-2 border-black bg-neutral-100 rounded-md my-4">
                    <div class="text-xs uppercase font-bold tracking-wider text-neutral-700">Sisa Kas Bersih di Laci (Tunai)</div>
                    <div class="text-3xl font-extrabold mt-1 tabular-nums">
                        Rp {{ formatNumber(recap.cash_summary.net_cash_on_hand) }}
                    </div>
                </div>

                <div class="pt-3 text-center text-xs text-neutral-600 space-y-1">
                    <div class="font-bold text-black">LMS Andik Laundry</div>
                    <div>Usaha Rumahan Dikelola Mandiri &bull; Semangat &amp; Berkah!</div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<style>
@media print {
    body.printing-daily-recap aside,
    body.printing-daily-recap header,
    body.printing-daily-recap .no-print {
        display: none !important;
    }
    body.printing-daily-recap,
    body.printing-daily-recap #app,
    body.printing-daily-recap #app > div,
    body.printing-daily-recap main,
    body.printing-daily-recap .overflow-y-auto,
    body.printing-daily-recap .overflow-hidden {
        position: static !important;
        overflow: visible !important;
        height: auto !important;
        min-height: 0 !important;
        width: 100% !important;
        max-width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
        background: white !important;
    }
    body.printing-daily-recap * {
        visibility: hidden !important;
    }
    body.printing-daily-recap #daily-recap-slip,
    body.printing-daily-recap #daily-recap-slip * {
        visibility: visible !important;
    }
    body.printing-daily-recap #daily-recap-slip {
        display: block !important;
        position: static !important;
        width: 100% !important;
        max-width: 100% !important;
        margin: 0 !important;
        padding: 6mm 4mm !important;
        background: white !important;
        color: black !important;
        font-size: 13px !important;
        line-height: 1.5 !important;
        box-sizing: border-box !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
}
</style>

