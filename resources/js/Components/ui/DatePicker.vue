<script setup lang="ts">
import { ref, computed, watch, onMounted, onBeforeUnmount } from 'vue';
import { Calendar, ChevronDown, ChevronLeft, ChevronRight } from 'lucide-vue-next';

const props = withDefaults(
    defineProps<{
        modelValue: string;
        placeholder?: string;
        allowClear?: boolean;
        align?: 'left' | 'right';
    }>(),
    {
        placeholder: 'Pilih tanggal',
        allowClear: true,
        align: 'left',
    },
);

const emit = defineEmits<{
    'update:modelValue': [value: string];
    change: [value: string];
}>();

const WEEKDAYS = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
const FULL_WEEKDAYS = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const MONTHS = [
    'Januari',
    'Februari',
    'Maret',
    'April',
    'Mei',
    'Juni',
    'Juli',
    'Agustus',
    'September',
    'Oktober',
    'November',
    'Desember',
];

const isOpen = ref(false);
const containerRef = ref<HTMLElement | null>(null);

function parseYmd(ymd: string): { year: number; month: number; day: number } | null {
    if (!ymd) return null;
    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(ymd.trim());
    if (!match) return null;
    const year = Number(match[1]);
    const month = Number(match[2]) - 1;
    const day = Number(match[3]);
    if (month < 0 || month > 11 || day < 1 || day > 31) return null;
    return { year, month, day };
}

function formatYmd(year: number, month: number, day: number): string {
    const m = String(month + 1).padStart(2, '0');
    const d = String(day).padStart(2, '0');
    return `${year}-${m}-${d}`;
}

function getTodayYmd(): string {
    const now = new Date();
    return formatYmd(now.getFullYear(), now.getMonth(), now.getDate());
}

const todayYmd = computed(() => getTodayYmd());

const initialDate = parseYmd(props.modelValue) ?? parseYmd(todayYmd.value)!;
const viewYear = ref(initialDate.year);
const viewMonth = ref(initialDate.month);

watch(
    () => props.modelValue,
    (val) => {
        const parsed = parseYmd(val);
        if (parsed) {
            viewYear.value = parsed.year;
            viewMonth.value = parsed.month;
        }
    },
);

const yearOptions = computed(() => {
    const currentYear = new Date().getFullYear();
    const minYear = Math.min(2020, viewYear.value - 2);
    const maxYear = Math.max(currentYear + 5, viewYear.value + 2);
    const years: number[] = [];
    for (let y = minYear; y <= maxYear; y++) {
        years.push(y);
    }
    return years;
});

const formattedLabel = computed(() => {
    const parsed = parseYmd(props.modelValue);
    if (!parsed) return '';
    const dateObj = new Date(parsed.year, parsed.month, parsed.day);
    const weekday = FULL_WEEKDAYS[dateObj.getDay()];
    return `${weekday}, ${parsed.day} ${MONTHS[parsed.month]} ${parsed.year}`;
});

const calendarCells = computed(() => {
    const firstDayOfWeek = new Date(viewYear.value, viewMonth.value, 1).getDay();
    const daysInMonth = new Date(viewYear.value, viewMonth.value + 1, 0).getDate();

    const cells: Array<{ day: number | null; ymd: string }> = [];
    for (let i = 0; i < firstDayOfWeek; i++) {
        cells.push({ day: null, ymd: `empty-${i}` });
    }
    for (let day = 1; day <= daysInMonth; day++) {
        cells.push({
            day,
            ymd: formatYmd(viewYear.value, viewMonth.value, day),
        });
    }
    return cells;
});

function toggleOpen() {
    isOpen.value = !isOpen.value;
    if (isOpen.value) {
        const parsed = parseYmd(props.modelValue);
        if (parsed) {
            viewYear.value = parsed.year;
            viewMonth.value = parsed.month;
        }
    }
}

function prevMonth() {
    if (viewMonth.value === 0) {
        viewMonth.value = 11;
        viewYear.value -= 1;
    } else {
        viewMonth.value -= 1;
    }
}

function nextMonth() {
    if (viewMonth.value === 11) {
        viewMonth.value = 0;
        viewYear.value += 1;
    } else {
        viewMonth.value += 1;
    }
}

function selectDay(ymd: string) {
    emit('update:modelValue', ymd);
    emit('change', ymd);
    isOpen.value = false;
}

function selectToday() {
    const today = getTodayYmd();
    const parsed = parseYmd(today)!;
    viewYear.value = parsed.year;
    viewMonth.value = parsed.month;
    selectDay(today);
}

function resetDate() {
    emit('update:modelValue', '');
    emit('change', '');
    isOpen.value = false;
}

function handleClickOutside(event: MouseEvent) {
    if (containerRef.value && !containerRef.value.contains(event.target as Node)) {
        isOpen.value = false;
    }
}

function handleKeydown(event: KeyboardEvent) {
    if (event.key === 'Escape') {
        isOpen.value = false;
    }
}

onMounted(() => {
    document.addEventListener('click', handleClickOutside);
    document.addEventListener('keydown', handleKeydown);
});

onBeforeUnmount(() => {
    document.removeEventListener('click', handleClickOutside);
    document.removeEventListener('keydown', handleKeydown);
});
</script>

<template>
    <div ref="containerRef" class="relative w-full">
        <button
            type="button"
            @click="toggleOpen"
            class="w-full min-h-[44px] px-3.5 py-2 rounded-lg border bg-surface text-sm flex items-center justify-between gap-2.5 transition-all cursor-pointer focus:outline-none"
            :class="
                isOpen
                    ? 'border-primary-600 ring-3 ring-primary-100 text-text'
                    : 'border-border text-text hover:border-slate-300'
            "
            :aria-expanded="isOpen"
        >
            <span class="flex items-center gap-2.5 min-w-0">
                <Calendar class="w-4 h-4 shrink-0 text-primary-600 stroke-[2]" />
                <span class="truncate font-medium" :class="formattedLabel ? 'text-text' : 'text-text-muted'">
                    {{ formattedLabel || placeholder }}
                </span>
            </span>
            <ChevronDown
                class="w-4 h-4 shrink-0 text-text-muted transition-transform duration-150"
                :class="{ 'rotate-180': isOpen }"
            />
        </button>

        <div
            v-if="isOpen"
            class="absolute mt-2 w-[300px] rounded-2xl border border-border bg-white shadow-xl p-4 z-50"
            :class="align === 'right' ? 'right-0' : 'left-0'"
        >
            <!-- Header: Prev, Month Select, Year Select, Next -->
            <div class="flex items-center justify-between gap-1.5 mb-3">
                <button
                    type="button"
                    @click="prevMonth"
                    class="h-8 w-8 rounded-lg flex items-center justify-center text-text-muted hover:text-text hover:bg-slate-100 transition-colors cursor-pointer"
                    aria-label="Bulan sebelumnya"
                >
                    <ChevronLeft class="w-4 h-4" />
                </button>

                <div class="flex items-center gap-1.5">
                    <select
                        v-model.number="viewMonth"
                        class="h-8 px-2 rounded-lg border border-border bg-slate-50 text-xs font-semibold text-text cursor-pointer focus:outline-none focus:border-primary-600"
                        aria-label="Pilih bulan"
                    >
                        <option v-for="(name, idx) in MONTHS" :key="name" :value="idx">
                            {{ name }}
                        </option>
                    </select>

                    <select
                        v-model.number="viewYear"
                        class="h-8 px-2 rounded-lg border border-border bg-slate-50 text-xs font-semibold text-text cursor-pointer focus:outline-none focus:border-primary-600"
                        aria-label="Pilih tahun"
                    >
                        <option v-for="yr in yearOptions" :key="yr" :value="yr">
                            {{ yr }}
                        </option>
                    </select>
                </div>

                <button
                    type="button"
                    @click="nextMonth"
                    class="h-8 w-8 rounded-lg flex items-center justify-center text-text-muted hover:text-text hover:bg-slate-100 transition-colors cursor-pointer"
                    aria-label="Bulan berikutnya"
                >
                    <ChevronRight class="w-4 h-4" />
                </button>
            </div>

            <!-- Weekday labels -->
            <div class="grid grid-cols-7 text-center mb-1">
                <div
                    v-for="dayName in WEEKDAYS"
                    :key="dayName"
                    class="py-1 text-xs font-medium text-text-muted"
                >
                    {{ dayName }}
                </div>
            </div>

            <!-- Day grid -->
            <div class="grid grid-cols-7 gap-y-1 text-center">
                <template v-for="cell in calendarCells" :key="cell.ymd">
                    <div v-if="cell.day === null" class="h-9"></div>
                    <button
                        v-else
                        type="button"
                        @click="selectDay(cell.ymd)"
                        class="h-9 w-9 mx-auto rounded-lg text-sm flex items-center justify-center transition-colors cursor-pointer tabular-nums"
                        :class="[
                            modelValue === cell.ymd
                                ? 'bg-primary-600 text-white font-bold shadow-xs'
                                : cell.ymd === todayYmd
                                    ? 'bg-primary-50 text-primary-700 font-semibold hover:bg-primary-100'
                                    : 'text-text hover:bg-slate-100',
                        ]"
                    >
                        {{ cell.day }}
                    </button>
                </template>
            </div>

            <!-- Footer -->
            <div class="mt-3 pt-2.5 border-t border-border/80 flex items-center justify-between">
                <button
                    type="button"
                    @click="selectToday"
                    class="text-xs font-semibold text-primary-600 hover:text-primary-700 cursor-pointer px-1 py-0.5"
                >
                    Hari Ini
                </button>
                <button
                    v-if="allowClear"
                    type="button"
                    @click="resetDate"
                    class="text-xs font-medium text-text-muted hover:text-text cursor-pointer px-1 py-0.5"
                >
                    Reset
                </button>
            </div>
        </div>
    </div>
</template>
