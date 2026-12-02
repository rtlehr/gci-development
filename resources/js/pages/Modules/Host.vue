<script setup lang="ts">
import { computed, markRaw, onBeforeUnmount, onMounted, shallowRef, ref, watch } from 'vue';
import type { Component } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import PublicPortalLayout from '@/layouts/PublicPortalLayout.vue';

const props = defineProps<{
    modulePage: { component: string; layout: 'portal' | 'admin'; asset: string; api_version: number; script: string; stylesheet: string | null };
    moduleProps: Record<string, unknown>;
}>();

const loaded = shallowRef<Component | null>(null);
const error = ref(false);
const layout = computed(() => props.modulePage.layout === 'portal' ? PublicPortalLayout : AppLayout);
let revision = 0;
let stylesheet: HTMLLinkElement | null = null;

function removeStylesheet(): void {
    stylesheet?.remove();
    stylesheet = null;
}

function validateUrl(url: string, extension: 'js' | 'css'): string {
    const match = /^Modules\/([a-z][a-z0-9-]*)\/(\d+\.\d+\.\d+)\/([A-Z][A-Za-z0-9]*)$/.exec(props.modulePage.component);
    if (!match || props.modulePage.api_version !== 1 || !['portal', 'admin'].includes(props.modulePage.layout)) {
        throw new Error('Unsupported module frontend descriptor');
    }
    const expected = `/module-frontend-assets/${match[1]}/${match[2]}/${match[3]}/${extension}`;
    if (url !== expected) throw new Error('Invalid module asset URL');
    return url;
}

onMounted(() => watch(() => [props.modulePage.component, props.modulePage.script, props.modulePage.stylesheet, props.modulePage.layout, props.modulePage.api_version], async () => {
    const current = ++revision;
    loaded.value = null;
    error.value = false;
    removeStylesheet();
    try {
        const script = validateUrl(props.modulePage.script, 'js');
        if (props.modulePage.stylesheet) {
            const href = validateUrl(props.modulePage.stylesheet, 'css');
            const link = document.createElement('link');
            link.rel = 'stylesheet';
            link.href = href;
            stylesheet = link;
            // Use a cancellable load rather than leaving unresolved promises on navigation.
            link.onerror = () => {
                if (revision === current) { error.value = true; loaded.value = null; }
            };
            document.head.appendChild(link);
        }
        const module = await import(/* @vite-ignore */ script);
        if (!module.default || typeof module.default !== 'object') throw new Error('Invalid module component');
        if (revision === current && !error.value) loaded.value = markRaw(module.default);
    } catch (exception) {
        if (revision === current) {
            removeStylesheet();
            error.value = true;
            console.error('Unable to load module frontend', exception);
        }
    }
}, { immediate: true }));

onBeforeUnmount(() => { revision++; removeStylesheet(); });
</script>

<template>
    <component :is="layout">
        <p v-if="error" role="alert" class="p-4 text-destructive">Unable to load this module page. Please contact your administrator.</p>
        <component v-else-if="loaded" :is="loaded" :key="modulePage.component" v-bind="moduleProps" />
        <p v-else role="status" class="p-4">Loading module…</p>
    </component>
</template>
