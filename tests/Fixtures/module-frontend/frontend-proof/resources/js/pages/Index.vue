<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
const count = ref(0);
</script>
<template>
    <Head title="Module frontend proof" />
    <section class="proof">
        <h1>Module frontend proof</h1>
        <button type="button" @click="count++">Count: {{ count }}</button>
        <Link href="/">Return to Core</Link>
    </section>
</template>
<style scoped>
.proof { padding: 1rem; display: grid; gap: 1rem; }
.proof button { border: 1px solid currentColor; padding: .5rem; width: fit-content; }
</style>
