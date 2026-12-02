import * as vue from 'vue';
import * as inertia from '@inertiajs/vue3';

// The build-time shims read this bridge instead of bundling their own runtime.
// This is an ABI for trusted executable modules, not a sandbox.
export function initializeModuleFrontendRuntime(): void {
    Object.defineProperty(globalThis, '__INSITE_MODULE_FRONTEND_V1__', {
        value: Object.freeze({ vue, inertia }),
        configurable: true, // Allows the Core dev server to replace the bridge on HMR.
        writable: false,
    });
}
