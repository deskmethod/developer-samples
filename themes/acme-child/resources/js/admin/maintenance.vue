<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';

const props = defineProps<{
    theme: { id: string; name: string };
    currentPage: string;
    schema: Record<string, { label: string }>;
    storefronts: Array<{ id: number; name: string; theme: Record<string, string> }>;
}>();

const fields = ['maintenance_title', 'status_url'] as const;
const storefront = props.storefronts[0];
const form = useForm({
    page: props.currentPage,
    maintenance_title: storefront?.theme.maintenance_title ?? '',
    status_url: storefront?.theme.status_url ?? '',
});

function save(): void {
    if (storefront) {
        form.put(`/admin/themes/${props.theme.id}/configure/${storefront.id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <form class="max-w-lg space-y-4 p-6" @submit.prevent="save">
        <label v-for="key in fields" :key="key" class="block text-sm">
            {{ schema[key].label }}
            <input v-model="form[key]" class="mt-1 block w-full rounded-md border border-border px-3 py-2" />
            <span v-if="form.errors[key]" class="text-destructive">{{ form.errors[key] }}</span>
        </label>
        <button type="submit" class="rounded-md bg-primary px-4 py-2 text-sm text-primary-foreground" :disabled="form.processing">Save</button>
    </form>
</template>
