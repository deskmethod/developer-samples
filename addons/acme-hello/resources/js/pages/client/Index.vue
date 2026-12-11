<script setup lang="ts">
defineProps<{ message: string }>();
</script>

<template>
    <h1 class="text-xl font-semibold">{{ message }}</h1>
</template>
