<script setup>
import { computed, onMounted, ref, watch } from 'vue';

const props = defineProps({
    graph: {
        type: Object,
        required: true,
    },
});

const BRANCH_THEMES = {
    0: { main: '#1e293b', bg: '#e2e8f0', label: 'Módulo' },
    1: { main: '#0284c7', bg: '#e0f2fe', label: 'Consulta y Filtros' },
    2: { main: '#059669', bg: '#d1fae5', label: 'Expediente y PDF' },
    3: { main: '#7c3aed', bg: '#ede9fe', label: 'Edición' },
    4: { main: '#ea580c', bg: '#ffedd5', label: 'Retiro / Soporte' },
};

const canvasRef = ref(null);
const scale = ref(0.82);
const panX = ref(40);
const panY = ref(30);
const isPanning = ref(false);
const panStart = ref({ x: 0, y: 0 });
const movedDist = ref(0);
const activeIndex = ref(0);
const drawerOpen = ref(true);

const nodes = computed(() => props.graph?.nodes ?? []);
const activeNode = computed(() => nodes.value[activeIndex.value] ?? null);
const activeTheme = computed(() => BRANCH_THEMES[activeNode.value?.branch ?? 0] ?? BRANCH_THEMES[0]);

const nodeById = computed(() => {
    const map = {};
    for (const n of nodes.value) {
        map[n.id] = n;
    }
    return map;
});

const edges = computed(() => {
    const result = [];
    for (const node of nodes.value) {
        if (!node.parent) continue;
        const parent = nodeById.value[node.parent];
        if (!parent) continue;

        const theme = BRANCH_THEMES[node.branch] ?? BRANCH_THEMES[0];
        const dx = node.x - parent.x;
        const dy = node.y - parent.y;
        const dist = Math.hypot(dx, dy) || 1;
        const ux = dx / dist;
        const uy = dy / dist;

        const startOffset = parent.id === 'n0' ? 110 : 90;
        const endOffset = 90;
        const sx = parent.x + ux * startOffset;
        const sy = parent.y + uy * startOffset;
        const ex = node.x - ux * endOffset;
        const ey = node.y - uy * endOffset;

        const mx = (sx + ex) / 2;
        const my = (sy + ey) / 2;
        const curveOffset = Math.abs(dx) > Math.abs(dy) ? -24 : 24;
        const cx = mx - uy * curveOffset;
        const cy = my + ux * curveOffset;

        const lx = 0.25 * sx + 0.5 * cx + 0.25 * ex;
        const ly = 0.25 * sy + 0.5 * cy + 0.25 * ey;
        const edgeText = node.edgeText || '';
        const pillW = Math.max(72, edgeText.length * 6.8 + 18);

        result.push({
            id: `${parent.id}-${node.id}`,
            targetId: node.id,
            branch: node.branch ?? 0,
            color: theme.main,
            path: `M ${sx} ${sy} Q ${cx} ${cy} ${ex} ${ey}`,
            isActive: activeNode.value?.id === node.id,
            isRootEdge: parent.id === 'n0',
            edgeText,
            lx,
            ly,
            pillW,
        });
    }
    return result;
});

const centerOnNode = (node, targetScale = scale.value) => {
    if (!canvasRef.value || !node) return;
    const rect = canvasRef.value.getBoundingClientRect();
    scale.value = targetScale;
    panX.value = rect.width / 2 - node.x * scale.value;
    panY.value = rect.height / 2 - node.y * scale.value;
};

const fitDiagram = () => {
    const root = nodes.value[0];
    if (!root || !canvasRef.value) return;
    const rect = canvasRef.value.getBoundingClientRect();
    const fitScale = rect.width < 640 ? 0.55 : 0.78;
    centerOnNode(root, fitScale);
};

const selectNode = (idx, shouldCenter = false) => {
    if (idx < 0 || idx >= nodes.value.length) return;
    activeIndex.value = idx;
    drawerOpen.value = true;
    if (shouldCenter) {
        centerOnNode(nodes.value[idx], Math.max(scale.value, 0.85));
    }
};

const prevStep = () => {
    if (activeIndex.value > 0) {
        selectNode(activeIndex.value - 1, true);
    }
};

const nextStep = () => {
    if (activeIndex.value < nodes.value.length - 1) {
        selectNode(activeIndex.value + 1, true);
    }
};

const zoomIn = () => {
    scale.value = Math.min(1.6, Number((scale.value + 0.12).toFixed(2)));
};

const zoomOut = () => {
    scale.value = Math.max(0.42, Number((scale.value - 0.12).toFixed(2)));
};

const onPointerDown = (e) => {
    if (e.target.closest('.graph-node-card')) return;
    isPanning.value = true;
    movedDist.value = 0;
    panStart.value = { x: e.clientX - panX.value, y: e.clientY - panY.value };
};

const onPointerMove = (e) => {
    if (!isPanning.value) return;
    const nextX = e.clientX - panStart.value.x;
    const nextY = e.clientY - panStart.value.y;
    movedDist.value += Math.hypot(nextX - panX.value, nextY - panY.value);
    panX.value = nextX;
    panY.value = nextY;
};

const onPointerUp = () => {
    isPanning.value = false;
};

const onWheel = (e) => {
    e.preventDefault();
    if (e.deltaY < 0) zoomIn();
    else zoomOut();
};

onMounted(() => {
    fitDiagram();
});

watch(
    () => props.graph,
    () => {
        activeIndex.value = 0;
        drawerOpen.value = true;
        fitDiagram();
    }
);
</script>

<template>
    <div class="border border-slate-200 rounded-2xl overflow-hidden bg-white shadow-xs">
        <!-- Barra de controles -->
        <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="text-xs font-bold text-slate-700">
                    Mapa Interactivo del Proceso
                </span>
                <span class="hidden sm:inline text-[11px] text-slate-500">
                    (Haz clic en cada tarjeta o usa Siguiente para recorrer el flujo)
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-1.5">
                <button
                    type="button"
                    @click="prevStep"
                    :disabled="activeIndex === 0"
                    class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 disabled:opacity-40 text-xs font-semibold text-slate-700 cursor-pointer"
                >
                    ← Anterior
                </button>
                <span class="px-2 text-[11px] font-semibold text-slate-600">
                    Paso {{ activeIndex + 1 }} / {{ nodes.length }}
                </span>
                <button
                    type="button"
                    @click="nextStep"
                    :disabled="activeIndex >= nodes.length - 1"
                    class="px-2.5 py-1 rounded-lg bg-blue-600 hover:bg-blue-500 disabled:opacity-40 text-xs font-semibold text-white cursor-pointer"
                >
                    Siguiente →
                </button>

                <div class="h-4 w-px bg-slate-200 mx-1" />

                <button
                    type="button"
                    @click="zoomOut"
                    class="px-2 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-xs font-bold text-slate-700 cursor-pointer"
                >
                    -
                </button>
                <span class="text-[11px] font-mono text-slate-600 w-10 text-center">
                    {{ Math.round(scale * 100) }}%
                </span>
                <button
                    type="button"
                    @click="zoomIn"
                    class="px-2 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-xs font-bold text-slate-700 cursor-pointer"
                >
                    +
                </button>
                <button
                    type="button"
                    @click="fitDiagram"
                    class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-xs font-medium text-slate-600 cursor-pointer"
                >
                    Centrar
                </button>
            </div>
        </div>

        <!-- Área principal: Lienzo + Panel de explicación -->
        <div class="flex flex-col lg:flex-row h-[520px] relative">
            <!-- Lienzo con cuadrícula -->
            <div
                ref="canvasRef"
                class="flex-1 relative overflow-hidden select-none cursor-grab active:cursor-grabbing"
                style="
                    background-color: #f8fafc;
                    background-image:
                        linear-gradient(to right, #e2e8f0 1px, transparent 1px),
                        linear-gradient(to bottom, #e2e8f0 1px, transparent 1px);
                    background-size: 32px 32px;
                "
                @pointerdown="onPointerDown"
                @pointermove="onPointerMove"
                @pointerup="onPointerUp"
                @pointerleave="onPointerUp"
                @wheel="onWheel"
            >
                <div
                    class="absolute top-0 left-0 origin-top-left"
                    :style="{
                        width: '1800px',
                        height: '1200px',
                        transform: `translate(${panX}px, ${panY}px) scale(${scale})`,
                    }"
                >
                    <!-- Conectores SVG curvos -->
                    <svg class="absolute top-0 left-0 w-full h-full pointer-events-none overflow-visible">
                        <defs>
                            <marker
                                v-for="(theme, bKey) in BRANCH_THEMES"
                                :key="bKey"
                                :id="`flow-arrow-${bKey}`"
                                viewBox="0 0 10 10"
                                refX="8"
                                refY="5"
                                markerWidth="6"
                                markerHeight="6"
                                orient="auto-start-reverse"
                            >
                                <path d="M 0 1.5 L 10 5 L 0 8.5 z" :fill="theme.main" />
                            </marker>
                        </defs>

                        <g v-for="edge in edges" :key="edge.id">
                            <path
                                :d="edge.path"
                                fill="none"
                                :stroke="edge.color"
                                :stroke-width="edge.isActive ? 4 : edge.isRootEdge ? 3 : 2.2"
                                :stroke-opacity="edge.isActive ? 1 : 0.72"
                                :marker-end="`url(#flow-arrow-${edge.branch})`"
                            />
                            <g v-if="edge.edgeText" :transform="`translate(${edge.lx}, ${edge.ly})`">
                                <rect
                                    :x="-edge.pillW / 2"
                                    y="-11"
                                    :width="edge.pillW"
                                    height="22"
                                    rx="11"
                                    fill="#ffffff"
                                    :stroke="edge.color"
                                    stroke-width="1.5"
                                />
                                <text
                                    x="0"
                                    y="3.5"
                                    text-anchor="middle"
                                    font-size="11"
                                    font-weight="700"
                                    :fill="edge.color"
                                >
                                    {{ edge.edgeText }}
                                </text>
                            </g>
                        </g>
                    </svg>

                    <!-- Nodos tarjeta -->
                    <div
                        v-for="(node, idx) in nodes"
                        :key="node.id"
                        class="graph-node-card absolute -translate-x-1/2 -translate-y-1/2 w-[210px] rounded-xl bg-white border-2 p-3 shadow-sm transition-shadow cursor-pointer"
                        :class="[
                            node.id === 'n0' ? 'w-[240px] shadow-md' : '',
                            activeNode?.id === node.id ? 'ring-4 ring-blue-500/20 shadow-lg z-10' : 'hover:shadow-md',
                        ]"
                        :style="{
                            left: `${node.x}px`,
                            top: `${node.y}px`,
                            borderColor: (BRANCH_THEMES[node.branch] ?? BRANCH_THEMES[0]).main,
                        }"
                        @click.stop="selectNode(idx, false)"
                    >
                        <div class="flex items-center justify-between gap-1 mb-1.5">
                            <span
                                class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                :style="{
                                    backgroundColor: (BRANCH_THEMES[node.branch] ?? BRANCH_THEMES[0]).bg,
                                    color: (BRANCH_THEMES[node.branch] ?? BRANCH_THEMES[0]).main,
                                }"
                            >
                                Paso {{ idx + 1 }} / {{ nodes.length }}
                            </span>
                        </div>
                        <div class="text-xs font-extrabold text-slate-900 leading-snug mb-1">
                            {{ node.title }}
                        </div>
                        <div class="text-[11px] text-slate-500 leading-snug">
                            {{ node.shortDesc }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Panel lateral de explicación del paso seleccionado -->
            <aside
                v-if="drawerOpen && activeNode"
                class="w-full lg:w-88 shrink-0 bg-white border-t lg:border-t-0 lg:border-l border-slate-200 p-4 overflow-y-auto space-y-3"
            >
                <div class="flex items-center justify-between gap-2">
                    <span
                        class="px-2.5 py-0.5 rounded-full text-[11px] font-bold"
                        :style="{ backgroundColor: activeTheme.bg, color: activeTheme.main }"
                    >
                        {{ activeTheme.label }} · Paso {{ activeIndex + 1 }}
                    </span>
                </div>

                <h4 class="text-sm font-extrabold text-slate-900 leading-snug">
                    {{ activeNode.title }}
                </h4>

                <p class="text-xs text-slate-600 leading-relaxed">
                    {{ activeNode.detail }}
                </p>

                <div v-if="activeNode.uiSteps?.length" class="bg-slate-50 border border-slate-200/80 rounded-xl p-3 space-y-1.5">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        Qué hace el usuario en pantalla
                    </div>
                    <ul class="list-disc list-inside space-y-1 text-xs text-slate-700">
                        <li v-for="(step, sIdx) in activeNode.uiSteps" :key="sIdx">
                            {{ step }}
                        </li>
                    </ul>
                </div>

                <div v-if="activeNode.technicalRef" class="bg-indigo-50/60 border border-indigo-200/70 rounded-xl p-3 space-y-1">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-indigo-700">
                        Respaldo técnico
                    </div>
                    <div class="text-[11px] font-mono text-indigo-950 break-words">
                        {{ activeNode.technicalRef }}
                    </div>
                </div>
            </aside>
        </div>
    </div>
</template>
