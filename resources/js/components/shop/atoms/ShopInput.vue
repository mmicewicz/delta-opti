<script setup lang="ts">
import type { InputMask } from '@/lib/inputMasks';

type Props = {
    id: string;
    label: string;
    type?: 'text' | 'email' | 'tel';
    autocomplete?: string;
    inputmode?: 'text' | 'email' | 'tel' | 'numeric';
    placeholder?: string;
    error?: string;
    /**
     * Mark the field as mandatory. Only the label shows it: the form
     * validates itself, not the browser.
     */
    required?: boolean;
    mask?: InputMask;
};

const props = withDefaults(defineProps<Props>(), {
    type: 'text',
    autocomplete: undefined,
    inputmode: undefined,
    placeholder: undefined,
    error: undefined,
    required: false,
    mask: undefined,
});

const emit = defineEmits<{ blur: [] }>();

const model = defineModel<string>({ default: '' });

/**
 * Apply the mask as the buyer types, writing the masked value back into
 * the input so dropped characters never show.
 */
function onInput(event: Event): void {
    const input = event.target as HTMLInputElement;
    const value = props.mask ? props.mask(input.value) : input.value;

    input.value = value;
    model.value = value;
}
</script>

<template>
    <div class="flex flex-col gap-1.5">
        <label :for="id" class="text-sm font-semibold text-slate-800">
            {{ label }}
            <span v-if="required" class="text-amber-600" aria-hidden="true">
                *
            </span>
        </label>
        <input
            :id="id"
            :value="model"
            :type="type"
            :autocomplete="autocomplete"
            :inputmode="inputmode"
            :placeholder="placeholder"
            :aria-invalid="error ? 'true' : undefined"
            :aria-describedby="error ? `${id}-error` : undefined"
            class="h-12 rounded-2xl border bg-white px-4 text-base text-slate-950 transition-colors outline-none placeholder:text-slate-400 focus:ring-2 focus:ring-amber-400"
            :class="
                error
                    ? 'border-red-400 focus:border-red-400'
                    : 'border-slate-200 focus:border-slate-400'
            "
            @input="onInput"
            @blur="emit('blur')"
        />
        <p v-if="error" :id="`${id}-error`" class="text-sm text-red-600">
            {{ error }}
        </p>
    </div>
</template>
