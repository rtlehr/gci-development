<script setup lang="ts">
import ProofPanel from '../components/ProofPanel.vue';
defineProps<{ message: string; coreUrl: string; otherUrl: string }>();
</script>
<template>
    <ProofPanel title="Portal" :message="message" :core-url="coreUrl" :other-url="otherUrl" />
</template>
