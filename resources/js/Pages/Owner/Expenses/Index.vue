<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from '@/Components/ui/card';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import SelectDropdown from '@/Components/ui/SelectDropdown.vue';
import DatePicker from '@/Components/ui/DatePicker.vue';
import {
    Wallet,
    PlusCircle,
    Search,
    Calendar,
    Droplets,
    Package,
    Zap,
    Wrench,
    Tag,
    Trash2,
    CheckCircle2,
    X,
    Filter,
    ArrowDownRight,
    ArrowUpRight,
    Receipt,
} from 'lucide-vue-next';

interface ExpenseItem {
    id: number;
    expense_number: string;
    amount: number;
    category: string;
    description: string;
    payment_method: 'cash' | 'bank_transfer';
    expense_date: string;
    receipt_image_path?: string | null;
    user?: {
        name: string;
    };
}

interface CategoryOption {
    value: string;
    label: string;
}

interface Props {
    expenses: {
        data: ExpenseItem[];
        links: any[];
        total: number;
        current_page: number;
        last_page: number;
        from: number;
        to: number;
    };
    today_summary?: {
        date: string;
        total_expenses: number;
        cash_expenses: number;
        transfer_expenses: number;
        expense_count: number;
        by_category: { category: string; count: number; total: number }[];
    };
    categories: CategoryOption[];
    filters?: {
        search?: string;
        category?: string;
        start_date?: string;
        end_date?: string;
    };
}

const props = defineProps<Props>();

// Filters state
const search = ref(props.filters?.search ?? '');
const selectedCategory = ref(props.filters?.category ?? '');
const startDate = ref(props.filters?.start_date ?? '');
const endDate = ref(props.filters?.end_date ?? '');

const filterCategoryOptions = computed(() => [
    { value: '', label: 'Semua Kategori' },
    ...props.categories.map((cat) => ({ value: cat.value, label: cat.label })),
]);

const categoryOptions = computed(() =>
    props.categories.map((cat) => ({ value: cat.value, label: cat.label })),
);

const paymentMethodOptions = [
    { value: 'cash', label: 'Kas Tunai (Laci)' },
    { value: 'bank_transfer', label: 'Transfer Bank' },
];

function applyFilter() {
    router.get(
        '/owner/expenses',
        {
            search: search.value || undefined,
            category: selectedCategory.value || undefined,
            start_date: startDate.value || undefined,
            end_date: endDate.value || undefined,
        },
        { preserveState: true, replace: true }
    );
}

function resetFilter() {
    search.value = '';
    selectedCategory.value = '';
    startDate.value = '';
    endDate.value = '';
    applyFilter();
}

// Modal State
const isAddModalOpen = ref(false);

function localIsoDate(): string {
    const d = new Date();
    const pad = (n: number) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
}

const form = useForm({
    amount: '',
    category: props.categories[0]?.value ?? 'detergent_chemicals',
    description: '',
    payment_method: 'cash',
    expense_date: localIsoDate(),
});

function submitExpense() {
    form.post('/owner/expenses', {
        onSuccess: () => {
            isAddModalOpen.value = false;
            form.reset('amount', 'description');
            form.expense_date = localIsoDate();
        },
    });
}

function setQuickNominal(val: number) {
    form.amount = val.toString();
}

function deleteExpense(expense: ExpenseItem) {
    if (confirm(`Hapus catatan pengeluaran ${expense.expense_number} sebesar Rp ${formatNumber(expense.amount)}?`)) {
        router.delete(`/owner/expenses/${expense.id}`);
    }
}

function formatNumber(val: number | string): string {
    const num = typeof val === 'string' ? parseFloat(val) : val;
    return new Intl.NumberFormat('id-ID').format(num || 0);
}

function getCategoryIcon(cat: string) {
    switch (cat) {
        case 'detergent_chemicals':
            return Droplets;
        case 'packaging_plastic':
            return Package;
        case 'utilities':
            return Zap;
        case 'maintenance':
            return Wrench;
        default:
            return Tag;
    }
}

function getCategoryColor(cat: string) {
    switch (cat) {
        case 'detergent_chemicals':
            return 'bg-primary-100 text-primary-700 border-primary-500/30';
        case 'packaging_plastic':
            return 'bg-accent-100 text-accent-700 border-accent-500/30';
        case 'utilities':
            return 'bg-warning/15 text-warning border-warning/30';
        case 'maintenance':
            return 'bg-danger/15 text-danger border-danger/30';
        default:
            return 'bg-primary-100 text-navy-800 border-border';
    }
}
</script>

<template>
    <AppLayout title="Pengeluaran Operasional Toko">
        <div class="space-y-6">
            <!-- Header Title and Add Button -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-surface p-5 rounded-lg border border-border shadow-sm">
                <div>
                    <div class="flex items-center space-x-2">
                        <h2 class="text-lg sm:text-xl font-heading font-bold text-navy-950 tracking-tight">Pencatatan Biaya & Belanja Harian</h2>
                        <Badge variant="teal" class="text-xs">Buku Kas</Badge>
                    </div>
                    <p class="text-sm text-text-muted mt-1">
                        Pencatatan biaya beli sabun, deterjen, plastik, dan kebutuhan operasional harian.
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    <Button
                        type="button"
                        variant="default"
                        @click="isAddModalOpen = true"
                        class="min-h-[44px] gap-2 font-bold shadow-sm"
                    >
                        <PlusCircle class="h-4 w-4" />
                        <span>Catat Pengeluaran Baru</span>
                    </Button>
                </div>
            </div>

            <!-- Top Summary KPI Cards (Today) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <Card class="border-border shadow-sm rounded-lg bg-surface">
                    <CardHeader class="pb-2">
                        <CardTitle class="text-xs uppercase font-bold text-text-muted">Total Pengeluaran Hari Ini</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold font-mono text-danger tabular-nums">
                            Rp {{ formatNumber(today_summary?.total_expenses ?? 0) }}
                        </div>
                        <p class="text-xs text-text-muted mt-1">{{ today_summary?.expense_count ?? 0 }} transaksi belanja</p>
                    </CardContent>
                </Card>

                <Card class="border-border shadow-sm rounded-lg bg-surface">
                    <CardHeader class="pb-2">
                        <CardTitle class="text-xs uppercase font-bold text-text-muted">Kas Tunai Keluar (Laci)</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold font-mono text-warning tabular-nums">
                            Rp {{ formatNumber(today_summary?.cash_expenses ?? 0) }}
                        </div>
                        <p class="text-xs text-text-muted mt-1">Mengurangi uang tunai di laci</p>
                    </CardContent>
                </Card>

                <Card class="border-border shadow-sm rounded-lg bg-surface">
                    <CardHeader class="pb-2">
                        <CardTitle class="text-xs uppercase font-bold text-text-muted">Non-Tunai / Transfer</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold font-mono text-primary-700 tabular-nums">
                            Rp {{ formatNumber(today_summary?.transfer_expenses ?? 0) }}
                        </div>
                        <p class="text-xs text-text-muted mt-1">Dibayar via rekening bank</p>
                    </CardContent>
                </Card>

                <Card class="border border-border shadow-sm rounded-lg bg-surface">
                    <CardHeader class="pb-2">
                        <CardTitle class="text-xs uppercase font-bold text-text-muted">Status Buku Kas</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="text-base font-bold text-text flex items-center space-x-1.5">
                            <CheckCircle2 class="h-4 w-4 text-success" />
                            <span>Tercatat Otomatis</span>
                        </div>
                        <p class="text-xs font-medium text-text-muted mt-1">Masuk ke Rekap Kas Harian</p>
                    </CardContent>
                </Card>
            </div>

            <!-- Filter Controls -->
            <div class="bg-surface p-4 rounded-lg border border-border shadow-sm flex flex-wrap items-center gap-3">
                <div class="relative flex-1 min-w-[200px]">
                    <Search class="h-4 w-4 text-text-muted absolute left-3 top-3.5" />
                    <input
                        v-model="search"
                        @keydown.enter="applyFilter"
                        type="text"
                        placeholder="Cari nomor nota atau keterangan..."
                        class="w-full pl-9 pr-4 py-2 border border-border rounded-md text-sm font-medium text-text bg-surface min-h-[44px] focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-600"
                    />
                </div>

                <div class="w-full sm:w-52 shrink-0">
                    <SelectDropdown
                        v-model="selectedCategory"
                        :options="filterCategoryOptions"
                        @change="applyFilter"
                    />
                </div>

                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                    <div class="w-full sm:w-52">
                        <DatePicker
                            v-model="startDate"
                            placeholder="Dari tanggal"
                            @change="applyFilter"
                        />
                    </div>
                    <span class="text-xs font-semibold text-text-muted text-center">s/d</span>
                    <div class="w-full sm:w-52">
                        <DatePicker
                            v-model="endDate"
                            placeholder="Sampai tanggal"
                            @change="applyFilter"
                        />
                    </div>
                </div>

                <Button type="button" variant="outline" @click="resetFilter" class="min-h-[44px] text-xs font-bold uppercase tracking-wider">
                    Reset
                </Button>
            </div>

            <!-- Table of Expenses -->
            <Card class="border border-border shadow-sm rounded-lg overflow-hidden bg-surface">
                <CardHeader>
                    <CardTitle class="text-base font-heading font-bold text-text">Daftar Pengeluaran Operasional</CardTitle>
                    <CardDescription class="text-xs font-medium text-text-muted">
                        Total {{ expenses.total }} catatan transaksi
                    </CardDescription>
                </CardHeader>
                <CardContent class="p-0">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm text-text">
                            <thead class="bg-bg border-y border-border text-xs uppercase tracking-wider text-text-muted font-semibold">
                                <tr>
                                    <th class="px-5 py-3">No. Pengeluaran</th>
                                    <th class="px-5 py-3">Tanggal</th>
                                    <th class="px-5 py-3">Kategori</th>
                                    <th class="px-5 py-3">Keterangan</th>
                                    <th class="px-5 py-3">Metode Bayar</th>
                                    <th class="px-5 py-3 text-right">Nominal</th>
                                    <th class="px-5 py-3 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border">
                                <tr v-if="expenses.data.length === 0">
                                    <td colspan="7" class="px-5 py-8 text-center text-text-muted text-sm">
                                        Belum ada catatan pengeluaran operasional.
                                    </td>
                                </tr>
                                <tr v-for="exp in expenses.data" :key="exp.id" class="hover:bg-bg transition-colors">
                                    <td class="px-5 py-4 font-mono font-bold text-xs text-text">
                                        {{ exp.expense_number }}
                                    </td>
                                    <td class="px-5 py-4 text-xs text-text-muted">
                                        {{ exp.expense_date }}
                                    </td>
                                    <td class="px-5 py-4">
                                        <span :class="['inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-pill text-xs font-semibold border', getCategoryColor(exp.category)]">
                                            <component :is="getCategoryIcon(exp.category)" class="h-3 w-3" />
                                            {{ categories.find(c => c.value === exp.category)?.label ?? exp.category }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-sm text-text">
                                        {{ exp.description }}
                                    </td>
                                    <td class="px-5 py-4 text-xs font-semibold">
                                        <Badge :variant="exp.payment_method === 'cash' ? 'outline' : 'secondary'">
                                            {{ exp.payment_method === 'cash' ? 'Tunai Laci' : 'Transfer' }}
                                        </Badge>
                                    </td>
                                    <td class="px-5 py-4 font-mono font-bold text-sm text-right text-danger tabular-nums">
                                        Rp {{ formatNumber(exp.amount) }}
                                    </td>
                                    <td class="px-5 py-4 text-center">
                                        <button
                                            type="button"
                                            @click="deleteExpense(exp)"
                                            class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center text-text-muted hover:text-danger hover:bg-danger/10 rounded-md transition-colors cursor-pointer"
                                            title="Hapus Pengeluaran"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>

            <!-- Add Expense Modal Dialog -->
            <Teleport to="body">
                <div
                    v-if="isAddModalOpen"
                    class="fixed inset-0 z-[70] flex items-center justify-center p-3 sm:p-4 bg-navy-950/60 backdrop-blur-[4px] animate-fadeIn"
                    @click.self="isAddModalOpen = false"
                >
                    <div class="bg-surface rounded-2xl max-w-lg w-full shadow-2xl border border-border overflow-visible flex flex-col">
                        <!-- Navy Accent Modal Header (Consistent with other modals) -->
                        <div class="px-6 py-4 bg-gradient-to-r from-navy-950 via-navy-900 to-navy-800 text-white rounded-t-2xl flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <span class="overline-label inline-block bg-white/10 text-text-on-dark-muted px-2.5 py-0.5 rounded-pill border border-white/20">
                                    Buku Kas
                                </span>
                                <h2 class="text-lg font-heading font-bold text-white tracking-tight mt-1">
                                    Catat Pengeluaran Operasional
                                </h2>
                                <p class="text-xs text-text-on-dark-muted mt-0.5">
                                    Mencatat pembelian bahan / pengeluaran kas toko
                                </p>
                            </div>
                            <button
                                type="button"
                                @click="isAddModalOpen = false"
                                class="h-8 w-8 shrink-0 rounded-full bg-white/15 border border-white/25 text-white hover:bg-red-500 hover:border-red-500 hover:text-white flex items-center justify-center transition-colors duration-[150ms] ease-standard cursor-pointer focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-red-400"
                                aria-label="Tutup Dialog"
                            >
                                <X class="h-4 w-4" />
                            </button>
                        </div>

                        <form @submit.prevent="submitExpense" class="p-5 sm:p-6 space-y-4">
                            <!-- Nominal -->
                            <div>
                                <label class="block text-xs font-bold text-text uppercase tracking-wide mb-1.5">
                                    Nominal Pengeluaran (Rp) *
                                </label>
                                <input
                                    v-model="form.amount"
                                    type="number"
                                    placeholder="Contoh: 50000"
                                    required
                                    class="w-full px-4 py-2.5 rounded-md border border-border font-mono text-lg font-bold min-h-[44px] text-text bg-surface focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-600"
                                />
                                <div v-if="form.errors.amount" class="text-danger text-xs mt-1">
                                    {{ form.errors.amount }}
                                </div>

                                <!-- Quick Suggestion Buttons -->
                                <div class="flex flex-wrap gap-2 mt-2">
                                    <button
                                        type="button"
                                        @click="setQuickNominal(20000)"
                                        class="text-xs px-2.5 py-1 rounded-pill border border-border bg-bg text-text hover:bg-primary-100 font-mono cursor-pointer transition-colors"
                                    >
                                        +20.000
                                    </button>
                                    <button
                                        type="button"
                                        @click="setQuickNominal(50000)"
                                        class="text-xs px-2.5 py-1 rounded-pill border border-border bg-bg text-text hover:bg-primary-100 font-mono cursor-pointer transition-colors"
                                    >
                                        +50.000
                                    </button>
                                    <button
                                        type="button"
                                        @click="setQuickNominal(100000)"
                                        class="text-xs px-2.5 py-1 rounded-pill border border-border bg-bg text-text hover:bg-primary-100 font-mono cursor-pointer transition-colors"
                                    >
                                        +100.000
                                    </button>
                                </div>
                            </div>

                            <!-- Category -->
                            <div>
                                <label class="block text-xs font-bold text-text uppercase tracking-wide mb-1.5">
                                    Kategori *
                                </label>
                                <SelectDropdown
                                    v-model="form.category"
                                    :options="categoryOptions"
                                />
                            </div>

                            <!-- Description -->
                            <div>
                                <label class="block text-xs font-bold text-text uppercase tracking-wide mb-1.5">
                                    Keterangan Pembelian *
                                </label>
                                <input
                                    v-model="form.description"
                                    type="text"
                                    placeholder="Contoh: Beli deterjen & pewangi di toko langganan"
                                    required
                                    class="w-full px-4 py-2.5 rounded-md border border-border text-sm text-text min-h-[44px] bg-surface focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-600"
                                />
                                <div v-if="form.errors.description" class="text-danger text-xs mt-1">
                                    {{ form.errors.description }}
                                </div>
                            </div>

                            <!-- Payment Method & Date -->
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                                <div class="sm:col-span-5">
                                    <label class="block text-xs font-bold text-text uppercase tracking-wide mb-1.5">
                                        Metode Pembayaran
                                    </label>
                                    <SelectDropdown
                                        v-model="form.payment_method"
                                        :options="paymentMethodOptions"
                                    />
                                </div>

                                <div class="sm:col-span-7">
                                    <label class="block text-xs font-bold text-text uppercase tracking-wide mb-1.5">
                                        Tanggal
                                    </label>
                                    <DatePicker
                                        v-model="form.expense_date"
                                        :allow-clear="false"
                                        align="right"
                                    />
                                </div>
                            </div>

                            <div class="pt-3 border-t border-border flex items-center justify-end gap-3">
                                <Button
                                    type="button"
                                    variant="outline"
                                    @click="isAddModalOpen = false"
                                    class="min-h-[44px]"
                                >
                                    Batal
                                </Button>
                                <Button
                                    type="submit"
                                    variant="default"
                                    :disabled="form.processing"
                                    class="min-h-[44px] font-bold"
                                >
                                    {{ form.processing ? 'Menyimpan...' : 'Simpan Pengeluaran' }}
                                </Button>
                            </div>
                        </form>
                    </div>
                </div>
            </Teleport>
        </div>
    </AppLayout>
</template>

