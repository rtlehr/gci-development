<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ref } from 'vue';
defineProps<{ title: string; message: string }>();
const count = ref(0);
</script>
<template>
    <Head :title="title" />
    <section class="module-panel">
        <h1>{{ title }}</h1>
        <p>{{ message }}</p>
        <button type="button" @click="count++">Count: {{ count }}</button>
    </section>
</template>
<style scoped>
.module-panel { margin: 1rem auto; max-width: 48rem; padding: 1.5rem; display: grid; gap: 1rem; }
h1 { font-size: 1.5rem; font-weight: 700; }
button { justify-self: start; border: 1px solid currentColor; border-radius: .35rem; padding: .5rem 1rem; }
</style>
