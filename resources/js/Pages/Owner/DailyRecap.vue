<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from '@/Components/ui/card';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import DatePicker from '@/Components/ui/DatePicker.vue';
import {
    Wallet,
    Calendar,
    Printer,
    ArrowDownRight,
    ArrowUpRight,
    QrCode,
    CreditCard,
    ShoppingBag,
    Scale,
    TrendingUp,
    CheckCircle2,
    Clock,
    DollarSign,
    Receipt,
} from 'lucide-vue-next';

interface Props {
    recap: {
        date: string;
        date_formatted: string;
        store_info: {
            name: string;
            phone: string;
            address: string;
        };
        cash_summary: {
            cash_in: number;
            cash_out: number;
            net_cash_on_hand: number;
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
        expenses_list: {
            id: number;
            expense_number: string;
            category: string;
            category_label: string;
            description: string;
            amount: number;
            payment_method: string;
        }[];
    };
    selected_date: string;
}

const props = defineProps<Props>();

const currentDate = ref(props.selected_date);

watch(
    () => props.selected_date,
    (nextDate) => {
        currentDate.value = nextDate;
    }
);

function onDateChange() {
    router.get(
        '/owner/daily-recap',
        { date: currentDate.value },
        { preserveState: true, replace: true }
    );
}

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

const totalExpenses = computed(() =>
    props.recap.expenses_list.reduce((sum, exp) => sum + Number(exp.amount || 0), 0)
);

const transferExpenses = computed(() =>
    props.recap.expenses_list
        .filter((exp) => exp.payment_method !== 'cash')
        .reduce((sum, exp) => sum + Number(exp.amount || 0), 0)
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
    <AppLayout title="Rekap Kas Harian">
        <div class="space-y-6">
            <!-- Header with Date Picker and Print Button -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-surface p-5 rounded-lg border border-border shadow-sm print:hidden">
                <div>
                    <div class="flex items-center space-x-2">
                        <h2 class="text-lg sm:text-xl font-heading font-bold text-navy-950 tracking-tight">Arus Kas & Laci Harian</h2>
                        <Badge variant="teal" class="text-xs">Usaha Rumahan</Badge>
                    </div>
                    <p class="text-sm text-text-muted mt-1">
                        Ringkasan transaksi, pembayaran tunai/digital, pengeluaran toko, dan sisa uang bersih di laci.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <div class="w-full sm:w-64">
                        <DatePicker
                            v-model="currentDate"
                            :allow-clear="false"
                            align="right"
                            @change="onDateChange"
                        />
                    </div>

                    <Button
                        type="button"
                        variant="default"
                        @click="printDailySlip"
                        class="min-h-[44px] gap-2 font-bold shadow-sm"
                    >
                        <Printer class="h-4 w-4" />
                        <span>Cetak Struk Rekap</span>
                    </Button>
                </div>
            </div>

            <!-- 4 Primary Metric Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 print:hidden">
                <!-- 1. Total Pembayaran Diterima -->
                <Card class="border-border shadow-sm rounded-lg bg-surface">
                    <CardHeader class="pb-2">
                        <CardTitle class="text-xs uppercase font-bold text-text-muted">Total Uang Masuk</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold font-mono text-success tabular-nums">
                            Rp {{ formatNumber(recap.revenue_summary.total_payments_received) }}
                        </div>
                        <div class="flex items-center space-x-2 text-xs text-text-muted mt-1">
                            <span>Tunai + QRIS + Transfer</span>
                        </div>
                    </CardContent>
                </Card>

                <!-- 2. Kas Tunai Masuk -->
                <Card class="border-border shadow-sm rounded-lg bg-surface">
                    <CardHeader class="pb-2">
                        <CardTitle class="text-xs uppercase font-bold text-text-muted">Kas Masuk Tunai</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold font-mono text-text tabular-nums">
                            Rp {{ formatNumber(recap.cash_summary.cash_in) }}
                        </div>
                        <p class="text-xs text-text-muted mt-1">Uang fisik masuk laci</p>
                    </CardContent>
                </Card>

                <!-- 3. Total Pengeluaran Toko -->
                <Card class="border-border shadow-sm rounded-lg bg-surface">
                    <CardHeader class="pb-2">
                        <CardTitle class="text-xs uppercase font-bold text-text-muted">Total Pengeluaran</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold font-mono text-danger tabular-nums">
                            Rp {{ formatNumber(totalExpenses) }}
                        </div>
                        <p class="text-xs text-text-muted mt-1">
                            Tunai: Rp {{ formatNumber(recap.cash_summary.cash_out) }}
                            <template v-if="transferExpenses > 0">
                                · Transfer: Rp {{ formatNumber(transferExpenses) }}
                            </template>
                        </p>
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
                            <CheckCircle2 class="h-3.5 w-3.5 text-success" />
                            <span>Uang Fisik Kas Toko</span>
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
                            Beban cucian fisik dan status piutang hari ini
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

            <!-- List of Expenses Today -->
            <Card class="border-border shadow-sm rounded-lg bg-surface print:hidden">
                <CardHeader>
                    <div class="flex items-center justify-between">
                        <div>
                            <CardTitle class="text-base font-heading font-bold text-text">Rincian Pengeluaran Toko Hari Ini</CardTitle>
                            <CardDescription class="text-xs text-text-muted">
                                Catatan belanja gas, deterjen, dan bahan operasional
                            </CardDescription>
                        </div>
                        <Badge variant="outline">{{ recap.expenses_list.length }} Catatan</Badge>
                    </div>
                </CardHeader>
                <CardContent class="p-0">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm text-text">
                            <thead class="bg-bg border-y border-border text-[11px] uppercase tracking-wider text-text-muted font-semibold">
                                <tr>
                                    <th class="px-5 py-3">No. Nota</th>
                                    <th class="px-5 py-3">Kategori</th>
                                    <th class="px-5 py-3">Keterangan</th>
                                    <th class="px-5 py-3">Metode Bayar</th>
                                    <th class="px-5 py-3 text-right">Nominal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border">
                                <tr v-if="recap.expenses_list.length === 0">
                                    <td colspan="5" class="px-5 py-6 text-center text-text-muted text-xs">
                                        Tidak ada pengeluaran operasional yang dicatat pada tanggal ini.
                                    </td>
                                </tr>
                                <tr v-for="exp in recap.expenses_list" :key="exp.id" class="hover:bg-bg transition-colors">
                                    <td class="px-5 py-3 font-mono font-bold text-xs text-text">{{ exp.expense_number }}</td>
                                    <td class="px-5 py-3 text-xs text-text-muted">{{ exp.category }}</td>
                                    <td class="px-5 py-3 text-sm text-text">{{ exp.description }}</td>
                                    <td class="px-5 py-3 text-xs">
                                        <Badge :variant="exp.payment_method === 'cash' ? 'outline' : 'secondary'">
                                            {{ exp.payment_method === 'cash' ? 'Tunai Laci' : 'Transfer' }}
                                        </Badge>
                                    </td>
                                    <td class="px-5 py-3 font-mono font-bold text-sm text-right text-danger tabular-nums">
                                        Rp {{ formatNumber(exp.amount) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>

            <!-- Printable Daily Recap Sheet (Hidden on Screen, Visible on Print) -->
            <div id="daily-recap-slip" class="hidden print:block text-black">
                <div class="text-center pb-4 border-b-2 border-black space-y-1">
                    <div class="text-2xl font-extrabold tracking-tight">{{ recap.store_info.name }}</div>
                    <div class="text-sm text-neutral-700 leading-snug">{{ recap.store_info.address }}</div>
                    <div class="text-sm font-medium text-neutral-700">Telp / WA: {{ recap.store_info.phone }}</div>
                </div>

                <div class="py-4 text-center border-b border-dashed border-black">
                    <div class="text-lg font-extrabold tracking-wide uppercase">Ringkasan Kas Harian</div>
                    <div class="text-sm font-semibold mt-1">{{ formatDateIndo(recap.date) }} ({{ recap.date }})</div>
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
                    <div class="text-xs font-extrabold uppercase tracking-wider text-neutral-700 mb-2">Pembayaran Diterima</div>
                    <div class="flex justify-between gap-4">
                        <span>1. Tunai (Cash)</span>
                        <span class="font-semibold tabular-nums">Rp {{ formatNumber(recap.cash_summary.cash_in) }}</span>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span>2. QRIS</span>
                        <span class="font-semibold tabular-nums">Rp {{ formatNumber(recap.digital_summary.qris) }}</span>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span>3. Transfer Bank</span>
                        <span class="font-semibold tabular-nums">Rp {{ formatNumber(recap.digital_summary.bank_transfer) }}</span>
                    </div>
                    <div class="flex justify-between gap-4 text-base font-extrabold pt-2 mt-2 border-t border-black">
                        <span>TOTAL UANG MASUK</span>
                        <span class="tabular-nums">Rp {{ formatNumber(recap.revenue_summary.total_payments_received) }}</span>
                    </div>
                </div>

                <div class="py-4 space-y-2 text-sm border-b border-dashed border-black">
                    <div class="text-xs font-extrabold uppercase tracking-wider text-neutral-700 mb-2">Pengeluaran Toko</div>
                    <div v-if="recap.expenses_list.length === 0" class="text-neutral-600 italic">
                        Tidak ada pengeluaran pada tanggal ini.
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

                <div class="py-5 text-center border-b-2 border-black bg-neutral-100 rounded-md my-4">
                    <div class="text-xs uppercase font-bold tracking-wider text-neutral-700">Sisa Kas Bersih di Laci</div>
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

