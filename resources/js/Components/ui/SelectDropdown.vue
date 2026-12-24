<script setup lang="ts">
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import { ChevronDown, Check } from 'lucide-vue-next';

export interface SelectOption {
    value: string;
    label: string;
    description?: string;
}

const props = withDefaults(
    defineProps<{
        modelValue: string;
        options: SelectOption[];
        disabled?: boolean;
        placeholder?: string;
    }>(),
    {
        disabled: false,
        placeholder: 'Pilih opsi',
    },
);

const emit = defineEmits<{
    'update:modelValue': [value: string];
    change: [value: string];
}>();

const isOpen = ref(false);
const containerRef = ref<HTMLElement | null>(null);

const selectedOption = computed(() => {
    return props.options.find((o) => o.value === props.modelValue) ?? null;
});

function toggleDropdown() {
    if (props.disabled) return;
    isOpen.value = !isOpen.value;
}

function selectOption(value: string) {
    emit('update:modelValue', value);
    emit('change', value);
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
            :disabled="disabled"
            @click="toggleDropdown"
            class="w-full min-h-[44px] px-3.5 py-2 rounded-md border border-border bg-surface text-text text-sm flex items-center justify-between gap-2.5 transition-colors cursor-pointer focus:outline-none focus:border-primary-600 focus:ring-3 focus:ring-primary-100 disabled:opacity-60 disabled:cursor-not-allowed"
            :aria-expanded="isOpen"
        >
            <span class="truncate font-medium">
                {{ selectedOption ? selectedOption.label : placeholder }}
            </span>
            <ChevronDown
                class="w-4 h-4 shrink-0 text-text-muted transition-transform duration-150"
                :class="{ 'rotate-180': isOpen }"
            />
        </button>

        <div
            v-if="isOpen"
            class="absolute left-0 right-0 mt-1.5 min-w-[220px] rounded-xl border border-border bg-white shadow-xl py-1.5 z-50 max-h-64 overflow-y-auto"
            role="listbox"
        >
            <button
                v-for="opt in options"
                :key="opt.value || '__empty__'"
                type="button"
                @click="selectOption(opt.value)"
                class="w-full px-3.5 py-2.5 text-left flex items-start justify-between gap-3 transition-colors cursor-pointer"
                :class="
                    modelValue === opt.value
                        ? 'bg-primary-50/90 text-primary-700'
                        : 'hover:bg-slate-50 text-text'
                "
                role="option"
                :aria-selected="modelValue === opt.value"
            >
                <div class="flex-1 min-w-0">
                    <div
                        class="text-sm leading-tight"
                        :class="modelValue === opt.value ? 'font-bold text-primary-700' : 'font-medium text-text'"
                    >
                        {{ opt.label }}
                    </div>
                    <div v-if="opt.description" class="text-xs text-text-muted mt-0.5 line-clamp-1">
                        {{ opt.description }}
                    </div>
                </div>
                <Check
                    v-if="modelValue === opt.value"
                    class="w-4 h-4 shrink-0 mt-0.5 text-primary-600 stroke-[2.5]"
                />
            </button>
        </div>
    </div>
</template>
