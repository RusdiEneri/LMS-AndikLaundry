<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { cn } from '@/lib/utils';
import {
    DialogClose,
    DialogContent,
    type DialogContentEmits,
    type DialogContentProps,
    DialogOverlay,
    DialogPortal,
    useForwardPropsEmits,
} from 'radix-vue';
import { X } from 'lucide-vue-next';
import { sheetVariants, type SheetVariants } from './index';

interface SheetContentProps extends DialogContentProps {
    class?: HTMLAttributes['class'];
    side?: SheetVariants['side'];
}

defineOptions({
    inheritAttrs: false,
});

const props = withDefaults(defineProps<SheetContentProps>(), {
    side: 'right',
});

const emits = defineEmits<DialogContentEmits>();
const forwarded = useForwardPropsEmits(props, emits);
</script>

<template>
    <DialogPortal>
        <DialogOverlay
            data-sheet-overlay
            class="fixed inset-0 z-50 bg-navy-950/60 backdrop-blur-[4px]"
        />
        <DialogContent
            :data-sheet-side="side"
            :class="cn(sheetVariants({ side }), props.class)"
            v-bind="{ ...forwarded, ...$attrs }"
        >
            <slot />

            <DialogClose
                class="absolute right-3.5 top-3.5 inline-flex h-8 w-8 items-center justify-center rounded-full bg-white/15 text-white border border-white/25 hover:bg-red-500 hover:border-red-500 hover:text-white focus:outline-none focus-visible:ring-3 focus-visible:ring-red-400 transition-all duration-[150ms] ease-standard cursor-pointer z-50"
            >
                <X class="h-4 w-4" />
                <span class="sr-only">Tutup</span>
            </DialogClose>
        </DialogContent>
    </DialogPortal>
</template>
