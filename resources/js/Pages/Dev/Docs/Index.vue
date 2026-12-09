<script setup>
import { computed, nextTick, onMounted, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import mermaid from 'mermaid';
import InteractiveFlowGraph from '@/Components/Docs/InteractiveFlowGraph.vue';

const props = defineProps({
    unlocked: {
        type: Boolean,
        required: true,
    },
    navigation: {
        type: Object,
        default: null,
    },
    currentSection: {
        type: Object,
        default: null,
    },
});

const unlockForm = useForm({
    key: '',
});

const searchQuery = ref('');
const mobileSidebarOpen = ref(false);
const diagramContainer = ref(null);
const diagramZoom = ref(1);
const showMermaidSource = ref(false);
const showTechnicalMermaid = ref(false);
const isRegenerating = ref(false);

const submitUnlock = () => {
    unlockForm.post('/_dev/docs/unlock', {
        preserveScroll: true,
        onError: () => {
            unlockForm.reset('key');
        },
    });
};

const lockDocs = () => {
    router.post('/_dev/docs/lock');
};

const regenerateDocs = () => {
    isRegenerating.value = true;
    router.post(
        '/_dev/docs/regenerate',
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                isRegenerating.value = false;
            },
        }
    );
};

const filteredGroups = computed(() => {
    if (!props.navigation?.groups) {
        return [];
    }

    const q = searchQuery.value.trim().toLowerCase();
    if (!q) {
        return props.navigation.groups;
    }

    return props.navigation.groups
        .map((group) => ({
            ...group,
            items: group.items.filter(
                (item) =>
                    item.title.toLowerCase().includes(q) ||
                    item.menuPath.toLowerCase().includes(q) ||
                    item.key.toLowerCase().includes(q)
            ),
        }))
        .filter((group) => group.items.length > 0);
});

const renderMermaidDiagram = async () => {
    if (!props.unlocked || !props.currentSection?.mermaid || !diagramContainer.value) {
        return;
    }

    await nextTick();

    try {
        mermaid.initialize({
            startOnLoad: false,
            theme: 'base',
            themeVariables: {
                primaryColor: '#EBF2FF',
                primaryTextColor: '#0F172A',
                primaryBorderColor: '#1D4ED8',
                lineColor: '#64748B',
                secondaryColor: '#F8FAFC',
                tertiaryColor: '#F1F5F9',
                fontFamily: 'Inter, system-ui, sans-serif',
            },
            flowchart: {
                curve: 'basis',
                padding: 16,
            },
        });

        const uniqueId = `mermaid-diagram-${props.currentSection.key}-${Date.now()}`;
        const { svg } = await mermaid.render(uniqueId, props.currentSection.mermaid);
        if (diagramContainer.value) {
            diagramContainer.value.innerHTML = svg;
        }
    } catch (err) {
        if (diagramContainer.value) {
            diagramContainer.value.innerHTML =
                '<div class="text-sm text-rose-600 p-4">No se pudo renderizar el diagrama interactivo.</div>';
        }
    }
};

const zoomIn = () => {
    diagramZoom.value = Math.min(2, Number((diagramZoom.value + 0.15).toFixed(2)));
};

const zoomOut = () => {
    diagramZoom.value = Math.max(0.55, Number((diagramZoom.value - 0.15).toFixed(2)));
};

const resetZoom = () => {
    diagramZoom.value = 1;
};

const methodBadgeClass = (method) => {
    const m = method.toUpperCase();
    if (m === 'GET') return 'bg-emerald-50 text-emerald-700 border-emerald-200';
    if (m === 'POST') return 'bg-blue-50 text-blue-700 border-blue-200';
    if (m === 'PATCH' || m === 'PUT') return 'bg-amber-50 text-amber-700 border-amber-200';
    if (m === 'DELETE') return 'bg-rose-50 text-rose-700 border-rose-200';
    return 'bg-slate-100 text-slate-700 border-slate-200';
};

onMounted(() => {
    renderMermaidDiagram();
});

watch(
    () => props.currentSection?.key,
    () => {
        diagramZoom.value = 1;
        showMermaidSource.value = false;
        showTechnicalMermaid.value = false;
        mobileSidebarOpen.value = false;
        renderMermaidDiagram();
    }
);

watch(showTechnicalMermaid, (val) => {
    if (val) {
        renderMermaidDiagram();
    }
});
</script>

<template>
    <Head :title="unlocked && currentSection ? `${currentSection.title} · Docs LEMBRA` : 'Documentación Técnica · LEMBRA'" />

    <!-- Pantalla de desbloqueo por clave -->
    <div v-if="!unlocked" class="min-h-screen bg-slate-950 flex items-center justify-center p-4">
        <div class="w-full max-w-md bg-slate-900 border border-slate-800 rounded-2xl shadow-2xl p-7 text-slate-100">
            <div class="flex items-center gap-3 mb-5">
                <div class="w-10 h-10 rounded-xl bg-blue-600/20 border border-blue-500/30 flex items-center justify-center text-blue-400">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                </div>
                <div>
                    <h1 class="text-lg font-bold tracking-tight">LEMBRA · Docs Técnicas</h1>
                    <p class="text-xs text-slate-400">Acceso restringido para desarrolladores</p>
                </div>
            </div>

            <form @submit.prevent="submitUnlock" class="space-y-4">
                <div>
                    <label for="dev-key" class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1.5">
                        Clave de desarrollador (.env)
                    </label>
                    <input
                        id="dev-key"
                        v-model="unlockForm.key"
                        type="password"
                        autocomplete="off"
                        autofocus
                        placeholder="Ingresa la clave configurada"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-blue-500"
                    />
                    <p v-if="unlockForm.errors.key" class="mt-1.5 text-xs text-rose-400">
                        {{ unlockForm.errors.key }}
                    </p>
                </div>

                <button
                    type="submit"
                    :disabled="unlockForm.processing"
                    class="w-full py-2.5 px-4 rounded-xl bg-blue-600 hover:bg-blue-500 disabled:opacity-50 text-sm font-semibold text-white transition cursor-pointer"
                >
                    {{ unlockForm.processing ? 'Verificando...' : 'Desbloquear documentación' }}
                </button>
            </form>

            <div class="mt-5 pt-4 border-t border-slate-800 text-center">
                <Link href="/dashboard" class="text-xs text-slate-400 hover:text-slate-200 transition">
                    Volver al sistema
                </Link>
            </div>
        </div>
    </div>

    <!-- Portal de Documentación -->
    <div v-else class="min-h-screen bg-slate-50 text-slate-900 flex flex-col">
        <!-- Barra superior -->
        <header class="sticky top-0 z-30 bg-white border-b border-slate-200 px-4 lg:px-6 py-3 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3 min-w-0">
                <button
                    type="button"
                    @click="mobileSidebarOpen = !mobileSidebarOpen"
                    class="lg:hidden p-2 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-100"
                    title="Abrir menú de secciones"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="px-2 py-0.5 rounded-md bg-blue-600 text-white text-[11px] font-bold tracking-wider uppercase">
                        LEMBRA
                    </span>
                    <h1 class="text-sm sm:text-base font-bold text-slate-900 truncate">
                        Documentación Técnica por Secciones
                    </h1>
                </div>
                <span
                    v-if="navigation?.stats"
                    class="hidden md:inline-flex items-center px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 text-xs font-medium"
                >
                    {{ navigation.stats.sections }} secciones · {{ navigation.stats.routes }} rutas · {{ navigation.stats.rules }} reglas
                </span>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <button
                    type="button"
                    @click="regenerateDocs"
                    :disabled="isRegenerating"
                    class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition cursor-pointer disabled:opacity-50"
                >
                    {{ isRegenerating ? 'Regenerando...' : 'Regenerar .md' }}
                </button>
                <button
                    type="button"
                    @click="lockDocs"
                    class="px-3 py-1.5 rounded-lg border border-amber-200 bg-amber-50 hover:bg-amber-100 text-xs font-semibold text-amber-800 transition cursor-pointer"
                >
                    Bloquear
                </button>
                <Link
                    href="/dashboard"
                    class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-xs font-semibold text-white transition"
                >
                    Ir al sistema
                </Link>
            </div>
        </header>

        <div class="flex-1 flex min-h-0 relative">
            <!-- Menú lateral de secciones -->
            <aside
                class="w-72 shrink-0 bg-white border-r border-slate-200 flex flex-col lg:sticky lg:top-[57px] lg:h-[calc(100vh-57px)] z-20"
                :class="mobileSidebarOpen ? 'fixed inset-y-[57px] left-0 shadow-xl' : 'hidden lg:flex'"
            >
                <div class="p-3 border-b border-slate-100">
                    <input
                        v-model="searchQuery"
                        type="search"
                        placeholder="Buscar sección o módulo..."
                        class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:border-blue-500"
                    />
                </div>

                <nav class="flex-1 overflow-y-auto p-3 space-y-5">
                    <div v-for="group in filteredGroups" :key="group.label">
                        <div class="px-2.5 mb-1.5 text-[10px] font-bold uppercase tracking-widest text-slate-400">
                            {{ group.label }}
                        </div>
                        <div class="space-y-0.5">
                            <Link
                                v-for="item in group.items"
                                :key="item.key"
                                :href="`/_dev/docs/${item.key}`"
                                class="flex items-center justify-between gap-2 px-2.5 py-2 rounded-lg text-xs transition"
                                :class="
                                    currentSection?.key === item.key
                                        ? 'bg-blue-50 text-blue-700 font-semibold'
                                        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'
                                "
                            >
                                <span class="truncate">{{ item.title }}</span>
                                <span
                                    class="shrink-0 px-1.5 py-0.5 rounded text-[10px] font-medium"
                                    :class="
                                        currentSection?.key === item.key
                                            ? 'bg-blue-100 text-blue-700'
                                            : 'bg-slate-100 text-slate-500'
                                    "
                                >
                                    {{ item.routesCount }}
                                </span>
                            </Link>
                        </div>
                    </div>

                    <div v-if="filteredGroups.length === 0" class="text-center py-8 text-xs text-slate-400">
                        No hay secciones que coincidan.
                    </div>
                </nav>
            </aside>

            <!-- Contenido principal -->
            <main v-if="currentSection" class="flex-1 min-w-0 p-4 sm:p-6 lg:p-8 max-w-6xl mx-auto space-y-6">
                <!-- 1. Resumen general -->
                <section class="bg-white border border-slate-200 rounded-2xl p-6 shadow-xs">
                    <div class="text-xs font-semibold text-blue-600 mb-1">
                        {{ currentSection.menuPath }}
                    </div>
                    <h2 class="text-2xl font-extrabold text-slate-900 tracking-tight mb-2">
                        {{ currentSection.title }}
                    </h2>
                    <p class="text-sm text-slate-600 leading-relaxed mb-3">
                        {{ currentSection.purpose }}
                    </p>
                    <p
                        v-if="currentSection.uiFlow"
                        class="text-xs text-slate-600 bg-slate-50 border border-slate-200/80 rounded-xl px-3.5 py-2.5 leading-relaxed mb-5"
                    >
                        <strong class="text-slate-800">Flujo en la interfaz:</strong> {{ currentSection.uiFlow }}
                    </p>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-4 border-t border-slate-100 text-xs">
                        <div>
                            <div class="font-bold uppercase tracking-wider text-slate-400 mb-2">
                                Permisos en el sistema
                            </div>
                            <div class="flex flex-wrap gap-1.5">
                                <span
                                    v-for="perm in currentSection.permissions"
                                    :key="perm"
                                    class="px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 font-medium"
                                >
                                    {{ perm }}
                                </span>
                                <span
                                    v-if="currentSection.permissions.length === 0"
                                    class="text-slate-500"
                                >
                                    Acceso autenticado o público según ruta
                                </span>
                            </div>
                        </div>

                        <div>
                            <div class="font-bold uppercase tracking-wider text-slate-400 mb-2">
                                Vistas Vue / Inertia asociadas
                            </div>
                            <div class="flex flex-wrap gap-1.5">
                                <code
                                    v-for="view in currentSection.inertiaViews"
                                    :key="view"
                                    class="px-2 py-1 rounded-md bg-slate-100 text-slate-700 font-mono text-[11px]"
                                >
                                    {{ view }}
                                </code>
                                <span
                                    v-if="currentSection.inertiaViews.length === 0"
                                    class="text-slate-500"
                                >
                                    Sin vistas Inertia directas (JSON / redirecciones)
                                </span>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- 1.5 Qué hace cada acción en la interfaz (enfoque funcional) -->
                <section
                    v-if="currentSection.uiActions?.length"
                    class="bg-white border border-slate-200 rounded-2xl p-6 shadow-xs space-y-4"
                >
                    <div>
                        <h3 class="text-base font-bold text-slate-900">
                            ¿Qué hace cada acción en la interfaz de usuario?
                        </h3>
                        <p class="text-xs text-slate-500">
                            Explicación paso a paso de lo que ve y realiza el usuario en pantalla antes del detalle técnico
                        </p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div
                            v-for="(act, aIdx) in currentSection.uiActions"
                            :key="aIdx"
                            class="border border-slate-200 rounded-xl p-4 bg-slate-50/50 space-y-2.5"
                        >
                            <h4 class="text-sm font-bold text-slate-900">{{ act.title }}</h4>
                            <p class="text-[11px] font-medium text-blue-700 bg-blue-50 border border-blue-100 rounded-lg px-2.5 py-1">
                                {{ act.when }}
                            </p>
                            <ul class="list-disc list-inside space-y-1 text-xs text-slate-700">
                                <li v-for="(st, sIdx) in act.steps" :key="sIdx">{{ st }}</li>
                            </ul>
                            <p class="text-xs text-emerald-800 bg-emerald-50 border border-emerald-200/70 rounded-lg px-2.5 py-1.5">
                                <strong>Resultado:</strong> {{ act.result }}
                            </p>
                        </div>
                    </div>
                </section>

                <!-- 2. Diagrama interactivo del proceso -->
                <section v-if="currentSection.interactiveGraph" class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-base font-bold text-slate-900">Diagrama interactivo del proceso</h3>
                        <button
                            type="button"
                            @click="showTechnicalMermaid = !showTechnicalMermaid"
                            class="px-3 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-medium text-slate-600 cursor-pointer"
                        >
                            {{ showTechnicalMermaid ? 'Ver mapa interactivo' : 'Ver diagrama técnico (Mermaid)' }}
                        </button>
                    </div>

                    <InteractiveFlowGraph
                        v-if="!showTechnicalMermaid"
                        :graph="currentSection.interactiveGraph"
                    />
                </section>

                <section
                    v-if="!currentSection.interactiveGraph || showTechnicalMermaid"
                    class="bg-white border border-slate-200 rounded-2xl p-6 shadow-xs"
                >
                    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Diagrama del proceso</h3>
                            <p class="text-xs text-slate-500">
                                Flujo de autorización, acciones, validaciones de entrada y reglas de negocio
                            </p>
                        </div>

                        <div class="flex items-center gap-1.5">
                            <button
                                type="button"
                                @click="zoomOut"
                                class="px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs font-semibold text-slate-700 cursor-pointer"
                            >
                                -
                            </button>
                            <span class="px-2 text-xs font-mono text-slate-600">
                                {{ Math.round(diagramZoom * 100) }}%
                            </span>
                            <button
                                type="button"
                                @click="zoomIn"
                                class="px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs font-semibold text-slate-700 cursor-pointer"
                            >
                                +
                            </button>
                            <button
                                type="button"
                                @click="resetZoom"
                                class="px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs font-medium text-slate-600 cursor-pointer"
                            >
                                100%
                            </button>
                            <button
                                type="button"
                                @click="showMermaidSource = !showMermaidSource"
                                class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-medium text-slate-600 cursor-pointer"
                            >
                                {{ showMermaidSource ? 'Ocultar código' : 'Ver código' }}
                            </button>
                        </div>
                    </div>

                    <div class="border border-slate-100 rounded-xl bg-slate-50/70 p-4 overflow-auto max-h-[540px]">
                        <div
                            ref="diagramContainer"
                            class="origin-top-left transition-transform duration-150 flex justify-center"
                            :style="{ transform: `scale(${diagramZoom})` }"
                        />
                    </div>

                    <pre
                        v-if="showMermaidSource"
                        class="mt-3 p-3 rounded-xl bg-slate-900 text-slate-100 text-xs font-mono overflow-x-auto"
                    >{{ currentSection.mermaid }}</pre>
                </section>

                <!-- 3. Mapa de endpoints y permisos -->
                <section class="bg-white border border-slate-200 rounded-2xl p-6 shadow-xs">
                    <h3 class="text-base font-bold text-slate-900 mb-4">Mapa de endpoints y permisos</h3>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="border-b border-slate-200 text-slate-500 uppercase text-[11px]">
                                    <th class="py-2.5 pr-4 font-semibold">Flujo / Acción</th>
                                    <th class="py-2.5 pr-4 font-semibold">Método</th>
                                    <th class="py-2.5 pr-4 font-semibold">URI</th>
                                    <th class="py-2.5 pr-4 font-semibold">Permiso en el sistema</th>
                                    <th class="py-2.5 font-semibold">Controlador</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="(ep, idx) in currentSection.endpoints" :key="idx" class="hover:bg-slate-50/80">
                                    <td class="py-2.5 pr-4 font-medium text-slate-800">{{ ep.action }}</td>
                                    <td class="py-2.5 pr-4">
                                        <div class="flex flex-wrap gap-1">
                                            <span
                                                v-for="m in ep.methods"
                                                :key="m"
                                                class="px-2 py-0.5 rounded border font-mono text-[10px] font-bold"
                                                :class="methodBadgeClass(m)"
                                            >
                                                {{ m }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="py-2.5 pr-4 font-mono text-slate-700">{{ ep.uri }}</td>
                                    <td class="py-2.5 pr-4 text-slate-600">
                                        {{ ep.permissions.length ? ep.permissions.join(', ') : 'Acceso autenticado / público' }}
                                    </td>
                                    <td class="py-2.5 font-mono text-[11px] text-slate-500">{{ ep.location }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- 4. Validaciones por acción -->
                <section class="bg-white border border-slate-200 rounded-2xl p-6 shadow-xs space-y-5">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Validaciones por acción (a nivel de código)</h3>
                        <p class="text-xs text-slate-500">
                            Reglas de entrada, mensajes personalizados y guardas de negocio verificables en el backend
                        </p>
                    </div>

                    <div
                        v-if="currentSection.validations.length === 0"
                        class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-600"
                    >
                        Esta sección no declara reglas de validación de entrada (`FormRequest` o `$request->validate`) en sus endpoints; su control recae en los permisos de acceso y consultas de lectura.
                    </div>

                    <div
                        v-for="(val, vIdx) in currentSection.validations"
                        :key="vIdx"
                        class="border border-slate-200 rounded-xl p-4 space-y-4"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                            <div>
                                <h4 class="text-sm font-bold text-slate-900">
                                    {{ val.action }}
                                    <span class="ml-2 font-mono text-xs font-normal text-slate-500">
                                        {{ val.methods }} {{ val.uri }}
                                    </span>
                                </h4>
                            </div>
                            <div class="text-xs text-slate-600">
                                <span class="font-semibold">Permiso:</span>
                                {{ val.permissions.length ? val.permissions.join(', ') : 'Autenticado / público' }}
                            </div>
                        </div>

                        <!-- FormRequest -->
                        <div v-if="val.formRequest" class="space-y-3">
                            <div class="text-xs text-slate-700">
                                <span class="font-semibold">FormRequest:</span>
                                <code class="ml-1 px-1.5 py-0.5 rounded bg-slate-100 font-mono text-[11px]">
                                    {{ val.formRequest.file }}
                                </code>
                                <span v-if="val.formRequest.prepareForValidation" class="ml-2 text-slate-500">
                                    (Normalización previa L{{ val.formRequest.prepareForValidation.startLine }}-L{{ val.formRequest.prepareForValidation.endLine }})
                                </span>
                            </div>

                            <div v-if="val.formRequest.rules.length" class="overflow-x-auto">
                                <table class="w-full text-left border-collapse text-xs">
                                    <thead>
                                        <tr class="border-b border-slate-200 text-slate-500 text-[11px]">
                                            <th class="py-2 pr-3 font-semibold">Campo</th>
                                            <th class="py-2 pr-3 font-semibold">Obligatorio</th>
                                            <th class="py-2 pr-3 font-semibold">Explicación</th>
                                            <th class="py-2 pr-3 font-semibold">Regla en código</th>
                                            <th class="py-2 font-semibold">Línea</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        <tr v-for="(r, rIdx) in val.formRequest.rules" :key="rIdx">
                                            <td class="py-2 pr-3 font-medium text-slate-800">{{ r.label }}</td>
                                            <td class="py-2 pr-3 text-slate-700">{{ r.required }}</td>
                                            <td class="py-2 pr-3 text-slate-600">{{ r.description }}</td>
                                            <td class="py-2 pr-3 font-mono text-[11px] text-slate-700">{{ r.raw }}</td>
                                            <td class="py-2 font-mono text-[11px] text-slate-500">{{ r.location }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div v-if="Object.keys(val.formRequest.messages || {}).length" class="text-xs bg-slate-50 p-3 rounded-lg">
                                <div class="font-semibold text-slate-700 mb-1">Mensajes personalizados:</div>
                                <ul class="list-disc list-inside space-y-0.5 text-slate-600">
                                    <li v-for="(msg, mKey) in val.formRequest.messages" :key="mKey">
                                        <code>{{ mKey }}</code>: "{{ msg }}"
                                    </li>
                                </ul>
                            </div>
                        </div>

                        <!-- Validaciones inline -->
                        <div v-for="(inl, iIdx) in val.inlineValidations" :key="iIdx" class="space-y-3">
                            <div class="text-xs text-slate-700">
                                <span class="font-semibold">Validación inline:</span>
                                <code class="ml-1 px-1.5 py-0.5 rounded bg-slate-100 font-mono text-[11px]">
                                    {{ inl.source }} ({{ inl.file }}:L{{ inl.startLine }}-L{{ inl.endLine }})
                                </code>
                            </div>

                            <div v-if="inl.rules.length" class="overflow-x-auto">
                                <table class="w-full text-left border-collapse text-xs">
                                    <thead>
                                        <tr class="border-b border-slate-200 text-slate-500 text-[11px]">
                                            <th class="py-2 pr-3 font-semibold">Campo</th>
                                            <th class="py-2 pr-3 font-semibold">Obligatorio</th>
                                            <th class="py-2 pr-3 font-semibold">Explicación</th>
                                            <th class="py-2 pr-3 font-semibold">Regla en código</th>
                                            <th class="py-2 font-semibold">Línea</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        <tr v-for="(r, rIdx) in inl.rules" :key="rIdx">
                                            <td class="py-2 pr-3 font-medium text-slate-800">{{ r.label }}</td>
                                            <td class="py-2 pr-3 text-slate-700">{{ r.required }}</td>
                                            <td class="py-2 pr-3 text-slate-600">{{ r.description }}</td>
                                            <td class="py-2 pr-3 font-mono text-[11px] text-slate-700">{{ r.raw }}</td>
                                            <td class="py-2 font-mono text-[11px] text-slate-500">{{ r.location }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <div v-else class="text-xs text-slate-500 italic">
                                Validación dinámica (reglas construidas mediante variable o método auxiliar).
                            </div>

                            <div v-if="Object.keys(inl.messages || {}).length" class="text-xs bg-slate-50 p-3 rounded-lg">
                                <div class="font-semibold text-slate-700 mb-1">Mensajes personalizados:</div>
                                <ul class="list-disc list-inside space-y-0.5 text-slate-600">
                                    <li v-for="(msg, mKey) in inl.messages" :key="mKey">
                                        <code>{{ mKey }}</code>: "{{ msg }}"
                                    </li>
                                </ul>
                            </div>
                        </div>

                        <!-- Validaciones de negocio -->
                        <div v-if="val.businessChecks.length || val.serviceChecks.length" class="text-xs bg-amber-50/70 border border-amber-200 rounded-lg p-3 space-y-1.5">
                            <div class="font-semibold text-amber-900">Validaciones de negocio / guardas:</div>
                            <ul class="list-disc list-inside space-y-1 text-amber-900/90">
                                <li v-for="(chk, cIdx) in val.businessChecks" :key="`b-${cIdx}`">
                                    <code>[{{ chk.type }}]</code> (<code>{{ chk.file }}:L{{ chk.line }}</code>): <code>{{ chk.detail }}</code>
                                </li>
                                <template v-for="(svc, sIdx) in val.serviceChecks" :key="`s-${sIdx}`">
                                    <li v-for="(chk, scIdx) in svc.checks" :key="`sc-${sIdx}-${scIdx}`">
                                        <code>{{ svc.service }}</code> (<code>{{ chk.file }}:L{{ chk.line }}</code>): <code>{{ chk.detail }}</code>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </section>

                <!-- 5. Policies -->
                <section v-if="Object.keys(currentSection.policies || {}).length" class="bg-white border border-slate-200 rounded-2xl p-6 shadow-xs space-y-3">
                    <h3 class="text-base font-bold text-slate-900">Reglas de Policy detectadas</h3>
                    <div v-for="(policy, pName) in currentSection.policies" :key="pName" class="border border-slate-100 rounded-xl p-4">
                        <div class="text-xs font-bold text-slate-800 mb-2">
                            {{ pName }} <span class="font-mono font-normal text-slate-500">({{ policy.file }})</span>
                        </div>
                        <ul class="space-y-1.5 text-xs">
                            <li v-for="(pMethod, mName) in policy.methods" :key="mName">
                                <code class="font-bold text-blue-700">{{ mName }}()</code>
                                <span class="text-slate-400 mx-1">L{{ pMethod.startLine }}-L{{ pMethod.endLine }}:</span>
                                <code class="text-slate-600">{{ pMethod.summary }}</code>
                            </li>
                        </ul>
                    </div>
                </section>

                <!-- 6. Guía rápida para ponencia -->
                <section class="bg-blue-50/70 border border-blue-200 rounded-2xl p-6 space-y-2.5">
                    <h3 class="text-base font-bold text-blue-950">Guía rápida para explicar esta sección</h3>
                    <ul class="space-y-2 text-xs text-blue-950/90 leading-relaxed">
                        <li>
                            <strong>Qué hace y dónde está:</strong> En el menú se ubica en <strong>{{ currentSection.menuPath }}</strong>. {{ currentSection.purpose }}
                        </li>
                        <li>
                            <strong>Cómo opera y quién puede usarla:</strong>
                            {{ currentSection.permissions.length ? `Requiere contar con los permisos: ${currentSection.permissions.join(', ')}.` : 'Opera con acceso autenticado estándar o flujo de entrada.' }}
                            Sus flujos cubren: {{ currentSection.guide.actions.join(', ') }}.
                        </li>
                        <li>
                            <strong>Cómo protege los datos:</strong>
                            {{ currentSection.guide.totalRules > 0 ? `Verifica ${currentSection.guide.totalRules} reglas de campo en el backend` : 'Se enfoca en consultas y vistas sin formularios complejos' }}{{ currentSection.guide.businessChecksCount > 0 ? ` junto con ${currentSection.guide.businessChecksCount} validaciones de negocio adicionales.` : '.' }}
                        </li>
                    </ul>
                </section>
            </main>
        </div>
    </div>
</template>
