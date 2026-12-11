<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

defineProps<{ message: string }>();

const page = usePage();
const settings = computed(() => (page.props.clientTheme ?? {}) as Record<string, string>);
</script>

<template>
    <Head :title="settings.maintenance_title" />
    <div class="mx-auto max-w-lg px-6 py-24 text-center">
        <h1 class="text-2xl font-semibold tracking-tight">{{ settings.maintenance_title }}</h1>
        <p class="mt-4 text-sm leading-6 text-muted-foreground">{{ message }}</p>
        <a v-if="settings.status_url" :href="settings.status_url" class="mt-6 inline-block text-sm font-medium text-primary underline">
            {{ settings.status_url }}
        </a>
    </div>
</template>
