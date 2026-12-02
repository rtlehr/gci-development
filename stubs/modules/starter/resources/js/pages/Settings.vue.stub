<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
const props = defineProps<{ title: string; message: string; updateUrl: string }>();
const form = useForm({ welcome_message: props.message });
function save() { form.put(props.updateUrl); }
</script>
<template>
    <Head :title="`${title} Settings`" />
    <section class="module-panel">
        <h1>{{ title }} Settings</h1>
        <form @submit.prevent="save">
            <label for="welcome-message">Welcome message</label>
            <input id="welcome-message" v-model="form.welcome_message" required maxlength="255" />
            <p v-if="form.errors.welcome_message" role="alert">{{ form.errors.welcome_message }}</p>
            <button type="submit" :disabled="form.processing">Save settings</button>
            <p v-if="form.recentlySuccessful" role="status">Saved.</p>
        </form>
    </section>
</template>
<style scoped>
.module-panel { margin: 1rem auto; max-width: 48rem; padding: 1.5rem; }
h1 { font-size: 1.5rem; font-weight: 700; }
form { display: grid; gap: .75rem; margin-top: 1rem; }
input, button { border: 1px solid currentColor; border-radius: .35rem; padding: .5rem .75rem; background: transparent; }
button { justify-self: start; }
</style>
