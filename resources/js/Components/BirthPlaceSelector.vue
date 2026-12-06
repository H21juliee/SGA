<script setup>
import { ref, watch, onMounted } from 'vue'
import axios from 'axios'

let statesCache = null
let statesPromise = null

function loadStatesOnce() {
    if (statesCache && statesCache.length > 0) return Promise.resolve(statesCache)
    if (!statesPromise) {
        statesPromise = axios.get('/admin/geo/states')
            .then(({ data }) => {
                const list = data.states || []
                if (list.length > 0) statesCache = list
                return list
            })
            .catch(() => {
                statesPromise = null
                return []
            })
    }
    return statesPromise
}

const props = defineProps({
    nationality: { type: String, default: 'V' },
    parishId: { type: [Number, String, null], default: null },
    birthPlace: { type: String, default: '' },
    error: { type: String, default: '' },
    required: { type: Boolean, default: true },
    label: { type: String, default: 'Lugar de Nacimiento' },
    detailPlaceholder: { type: String, default: 'LUGAR EXACTO (OPCIONAL)' },
    alwaysGeo: { type: Boolean, default: false },
})

const emit = defineEmits(['update:parishId', 'update:birthPlace'])

const states = ref([])
const municipalities = ref([])
const parishes = ref([])
const selectedStateId = ref(null)
const selectedMunicipalityId = ref(null)
const loadingMun = ref(false)
const loadingPar = ref(false)

async function hydrateFromParishId(pId) {
    if (!pId) {
        selectedStateId.value = null
        selectedMunicipalityId.value = null
        municipalities.value = []
        parishes.value = []
        return
    }
    try {
        const { data } = await axios.get(`/admin/geo/parishes/${pId}`)
        if (data.state_id) {
            selectedStateId.value = data.state_id
            await fetchMunicipalities(data.state_id)
        }
        if (data.municipality_id) {
            selectedMunicipalityId.value = data.municipality_id
            await fetchParishes(data.municipality_id)
        }
    } catch {
        // Si falla la carga, se mantiene limpio sin bloquear el formulario
    }
}

onMounted(async () => {
    states.value = await loadStatesOnce()
    if (props.parishId) {
        await hydrateFromParishId(props.parishId)
    }
})

watch(() => props.parishId, async (newVal) => {
    if (!newVal) {
        if (!selectedStateId.value) return
        selectedStateId.value = null
        selectedMunicipalityId.value = null
        municipalities.value = []
        parishes.value = []
    } else if (!parishes.value.some(p => Number(p.id) === Number(newVal))) {
        await hydrateFromParishId(newVal)
    }
})

watch(() => props.nationality, (nat) => {
    if (!props.alwaysGeo && nat === 'E') {
        selectedStateId.value = null
        selectedMunicipalityId.value = null
        municipalities.value = []
        parishes.value = []
        emit('update:parishId', null)
    }
})

async function fetchMunicipalities(sId) {
    if (!sId) {
        municipalities.value = []
        parishes.value = []
        return
    }
    loadingMun.value = true
    try {
        const { data } = await axios.get(`/admin/geo/states/${sId}/municipalities`)
        municipalities.value = data.municipalities || []
    } finally {
        loadingMun.value = false
    }
}

async function fetchParishes(mId) {
    if (!mId) {
        parishes.value = []
        return
    }
    loadingPar.value = true
    try {
        const { data } = await axios.get(`/admin/geo/municipalities/${mId}/parishes`)
        parishes.value = data.parishes || []
    } finally {
        loadingPar.value = false
    }
}

async function onStateChange(e) {
    const sId = e.target.value ? Number(e.target.value) : null
    selectedStateId.value = sId
    selectedMunicipalityId.value = null
    parishes.value = []
    emit('update:parishId', null)
    await fetchMunicipalities(sId)
}

async function onMunicipalityChange(e) {
    const mId = e.target.value ? Number(e.target.value) : null
    selectedMunicipalityId.value = mId
    emit('update:parishId', null)
    await fetchParishes(mId)
}

function onParishChange(e) {
    const pId = e.target.value ? Number(e.target.value) : null
    emit('update:parishId', pId)
}

function onDetailInput(e) {
    emit('update:birthPlace', (e.target.value || '').toUpperCase())
}
</script>

<template>
    <div class="space-y-1.5">
        <div class="flex flex-wrap items-center justify-between gap-2 ml-1">
            <label class="text-[11px] font-black text-slate-500 uppercase tracking-wider">
                {{ label }} <span v-if="required" class="text-red-500">*</span>
            </label>
            <span v-if="(alwaysGeo || nationality === 'V') && birthPlace && !parishId" class="text-[10px] font-bold text-amber-600">
                Valor previo: {{ birthPlace }}
            </span>
        </div>

        <!-- Estado -> Municipio -> Parroquia -> Detalle exacto -->
        <div v-if="alwaysGeo || nationality !== 'E'" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <select
                :value="selectedStateId ?? ''"
                @change="onStateChange"
                class="w-full bg-slate-50 border-2 border-slate-200 rounded-2xl px-3.5 py-2.5 text-slate-800 text-xs font-bold focus:border-primary-400 focus:bg-white outline-none transition-all cursor-pointer uppercase"
                :class="error && !selectedStateId ? 'border-red-300 bg-red-50/20' : ''"
            >
                <option value="">Estado...</option>
                <option v-for="st in states" :key="st.id" :value="st.id">{{ st.name }}</option>
            </select>

            <select
                :value="selectedMunicipalityId ?? ''"
                @change="onMunicipalityChange"
                :disabled="!selectedStateId || loadingMun"
                class="w-full bg-slate-50 border-2 border-slate-200 rounded-2xl px-3.5 py-2.5 text-slate-800 text-xs font-bold focus:border-primary-400 focus:bg-white outline-none transition-all cursor-pointer uppercase disabled:opacity-50"
                :class="error && selectedStateId && !selectedMunicipalityId ? 'border-red-300 bg-red-50/20' : ''"
            >
                <option value="">{{ loadingMun ? 'Cargando...' : 'Municipio...' }}</option>
                <option v-for="m in municipalities" :key="m.id" :value="m.id">{{ m.name }}</option>
            </select>

            <select
                :value="parishId ?? ''"
                @change="onParishChange"
                :disabled="!selectedMunicipalityId || loadingPar"
                class="w-full bg-slate-50 border-2 border-slate-200 rounded-2xl px-3.5 py-2.5 text-slate-800 text-xs font-bold focus:border-primary-400 focus:bg-white outline-none transition-all cursor-pointer uppercase disabled:opacity-50"
                :class="error && selectedMunicipalityId && !parishId ? 'border-red-300 bg-red-50/20' : ''"
            >
                <option value="">{{ loadingPar ? 'Cargando...' : 'Parroquia...' }}</option>
                <option v-for="pr in parishes" :key="pr.id" :value="pr.id">{{ pr.name }}</option>
            </select>

            <input
                :value="birthPlace"
                @input="onDetailInput"
                type="text"
                :placeholder="detailPlaceholder"
                class="w-full bg-slate-50 border-2 border-slate-200 rounded-2xl px-3.5 py-2.5 text-slate-800 text-xs font-bold uppercase focus:border-primary-400 focus:bg-white outline-none transition-all"
            />
        </div>

        <!-- Nacionalidad Extranjera: Campo libre -->
        <div v-else>
            <input
                :value="birthPlace"
                @input="onDetailInput"
                type="text"
                placeholder="EJ: BOGOTÁ, CUNDINAMARCA, COLOMBIA"
                class="w-full bg-slate-50 border-2 border-slate-200 rounded-2xl px-4 py-3 text-slate-800 text-sm font-bold uppercase focus:border-primary-400 focus:bg-white outline-none transition-all"
                :class="error ? 'border-red-300 bg-red-50/20' : ''"
            />
        </div>

        <p v-if="error" class="text-xs text-red-500 font-bold ml-1">{{ error }}</p>
    </div>
</template>
