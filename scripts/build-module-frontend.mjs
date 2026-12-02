import { build } from 'vite';
import vuePlugin from '@vitejs/plugin-vue';
import * as vue from 'vue';
import * as inertia from '@inertiajs/vue3';
import { readFile, readdir, mkdir, mkdtemp, rename, rm, stat } from 'node:fs/promises';
import { resolve, basename, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('../', import.meta.url));
const input = process.argv[2];
if (!input || process.argv.length !== 3) throw new Error('Usage: node scripts/build-module-frontend.mjs <trusted-module-directory>');
const directory = resolve(input);
const manifest = JSON.parse(await readFile(join(directory, 'module.json'), 'utf8'));
const { id, version, frontend } = manifest;
if (manifest.manifest_version !== 2 || !/^[a-z][a-z0-9-]*$/.test(id) || basename(directory) !== id || !/^\d+\.\d+\.\d+$/.test(version) || frontend?.api_version !== 1 || !frontend.pages || typeof frontend.pages !== 'object' || Array.isArray(frontend.pages)) throw new Error('Invalid module frontend manifest');
const pages = Object.keys(frontend.pages);
if (!pages.length || new Set(pages.map(x => x.toLowerCase())).size !== pages.length) throw new Error('Missing or duplicate pages');
for (const page of pages) {
    if (!/^[A-Z][A-Za-z0-9]{0,79}$/.test(page) || /^(CON|PRN|AUX|NUL|COM[0-9]|LPT[0-9])$/i.test(page)) throw new Error(`Invalid page: ${page}`);
    if (!(await stat(join(directory, 'resources/js/pages', `${page}.vue`))).isFile()) throw new Error(`Missing page: ${page}`);
}

const runtimes = { vue, inertia };
const sharedRuntime = {
    name: 'insite-module-runtime-v1',
    enforce: 'pre',
    resolveId(source) {
        if (source === 'vue') return '\0insite:vue';
        if (source === '@inertiajs/vue3') return '\0insite:inertia';
        if (source.startsWith('@vue/') || source.startsWith('@inertiajs/')) throw new Error(`Unsupported direct runtime import: ${source}`);
    },
    load(source) {
        if (!source.startsWith('\0insite:')) return;
        const name = source.slice('\0insite:'.length);
        const exports = Object.keys(runtimes[name]).filter(key => /^[A-Za-z_$][\w$]*$/.test(key) && key !== 'default' && key !== '__esModule' && key !== 'module');
        return `const runtime = globalThis.__INSITE_MODULE_FRONTEND_V1__?.${name};\nif (!runtime) throw new Error('Insite frontend runtime v1 unavailable');\n${exports.map(key => `export const ${key} = runtime.${key};`).join('\n')}`;
    },
};

const dist = join(directory, 'frontend-dist');
await mkdir(dist, { recursive: true });
const temporary = await mkdtemp(join(dist, '.build-'));
try {
    for (const page of pages) {
        const outDir = join(temporary, page);
        await build({
            root, configFile: false, publicDir: false,
            plugins: [sharedRuntime, vuePlugin()],
            build: {
                outDir, emptyOutDir: true, sourcemap: false, target: 'es2022', cssCodeSplit: false,
                lib: { entry: join(directory, 'resources/js/pages', `${page}.vue`), formats: ['es'], fileName: () => `${page}.js`, cssFileName: page },
                rolldownOptions: { output: { inlineDynamicImports: true } },
            },
        });
        const outputs = await readdir(outDir);
        if (!outputs.includes(`${page}.js`) || outputs.some(file => ![`${page}.js`, `${page}.css`].includes(file))) throw new Error(`Unexpected build output for ${page}: ${outputs.join(', ')}`);
    }
    const release = join(temporary, 'release');
    await mkdir(release);
    for (const page of pages) for (const file of await readdir(join(temporary, page))) await rename(join(temporary, page, file), join(release, file));
    // Build tooling is for trusted developer workspaces only. Never run on uploaded packages.
    const target = join(dist, version);
    await rm(target, { recursive: true, force: true });
    await rename(release, target);
    console.log(`Compiled ${pages.length} module page(s) into ${target}`);
} finally {
    await rm(temporary, { recursive: true, force: true });
}
