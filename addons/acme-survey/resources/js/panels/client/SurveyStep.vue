<script setup lang="ts">
import { ref } from 'vue';
import { t } from '@/i18n';

const props = defineProps<{
    title: string | null;
    sources: string[];
    /** Name prefix of the inputs: checkout_steps[acme-survey] */
    fieldPrefix: string;
    /** Prefix of this step's errors: checkout_steps.acme-survey. */
    errorPrefix: string;
    errors?: Record<string, string>;
}>();

const source = ref('');
const error = (field: string) => props.errors?.[`${props.errorPrefix}${field}`];
</script>

<template>
    <fieldset class="space-y-3 rounded-lg border border-border p-4">
        <legend class="px-1 text-sm font-semibold">{{ title }}</legend>
        <label
            v-for="value in sources"
            :key="value"
            class="flex items-center gap-2 text-sm"
        >
            <input
                v-model="source"
                type="radio"
                :name="`${fieldPrefix}[source]`"
                :value="value"
                required
            />
            {{ t(`module:acme/survey.sources.${value}`) }}
        </label>
        <p v-if="error('source')" class="text-sm text-destructive">
            {{ error('source') }}
        </p>
        <label v-if="source === 'other'" class="block space-y-1 text-sm">
            <span>{{ t('module:acme/survey.details') }}</span>
            <input
                :name="`${fieldPrefix}[details]`"
                maxlength="300"
                class="w-full rounded-lg border border-border px-3 py-2"
            />
        </label>
        <p v-if="error('details')" class="text-sm text-destructive">
            {{ error('details') }}
        </p>
    </fieldset>
</template>
