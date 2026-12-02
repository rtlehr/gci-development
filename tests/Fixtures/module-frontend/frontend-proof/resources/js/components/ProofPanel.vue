<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
const props = defineProps<{ title: string; message: string; coreUrl: string; otherUrl: string }>();
const count = ref(0);
const text = ref(props.message);
const page = usePage();
const permissions = computed(() => (page.props.auth as { user?: { permissions?: string[] } } | undefined)?.user?.permissions ?? []);
const canSwitch = computed(() => props.title === 'Portal' ? permissions.value.includes('view_admin') && permissions.value.includes('frontend-proof.manage') : permissions.value.includes('access_portal') && permissions.value.includes('frontend-proof.view'));
const canReturn = computed(() => props.title === 'Admin' ? permissions.value.includes('view_admin') : permissions.value.includes('portal_view_dashboard'));
</script>
<template>
    <Head :title="`${title} Frontend Proof`" />
    <section class="proof">
        <h1>{{ title }} Frontend Proof</h1>
        <p>Independently compiled Vue page · Frontend API v1</p>
        <p>Current Inertia component: {{ page.component }}</p>
        <div class="controls">
            <button type="button" @click="count--">Decrease</button>
            <output aria-live="polite">Count: {{ count }}</output>
            <button type="button" @click="count++">Increase</button>
        </div>
        <label for="proof-message">Reactive message</label>
        <input id="proof-message" v-model="text" />
        <p class="message" aria-live="polite">{{ text }}</p>
        <div class="controls">
            <Link v-if="canReturn" :href="coreUrl">Return to Core</Link>
            <Link v-if="canSwitch" :href="otherUrl">Switch to {{ title === 'Portal' ? 'Admin' : 'Portal' }} proof</Link>
        </div>
    </section>
</template>
<style scoped>
.proof { margin: 1rem auto; max-width: 48rem; padding: 1.5rem; display: grid; gap: 1rem; border: 2px solid currentColor; border-radius: .75rem; }
.proof h1 { font-size: 1.5rem; font-weight: 700; }
.controls { display: flex; align-items: center; flex-wrap: wrap; gap: 1rem; }
.proof button, .proof input { border: 1px solid currentColor; padding: .5rem .75rem; border-radius: .35rem; background: transparent; }
.proof a { text-decoration: underline; }
.message { border-inline-start: 4px solid currentColor; padding: .75rem; overflow-wrap: anywhere; }
</style>
