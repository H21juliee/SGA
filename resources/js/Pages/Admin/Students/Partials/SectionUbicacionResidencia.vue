<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import axios from 'axios'

let meridaMunicipalitiesCache = null
let meridaMunicipalitiesPromise = null

function loadMeridaMunicipalitiesOnce() {
    if (meridaMunicipalitiesCache && meridaMunicipalitiesCache.length > 0) {
        return Promise.resolve(meridaMunicipalitiesCache)
    }
    if (!meridaMunicipalitiesPromise) {
        meridaMunicipalitiesPromise = axios.get('/admin/geo/states')
            .then(async ({ data }) => {
                const states = data.states || []
                const merida = states.find(s =>
                    String(s.name || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase() === 'merida'
                )
                if (!merida) return []
                const munRes = await axios.get(`/admin/geo/states/${merida.id}/municipalities`)
                const list = munRes.data.municipalities || []
                if (list.length > 0) meridaMunicipalitiesCache = list
                return list
            })
            .catch(() => {
                meridaMunicipalitiesPromise = null
                return []
            })
    }
    return meridaMunicipalitiesPromise
}

const props = defineProps({
    form: { type: Object, required: true },
    communities: { type: Array, default: () => [] },
})

const municipalities = ref([])
const parishes = ref([])
const selectedMunicipalityId = ref(null)
const loadingParishes = ref(false)

const localCommunities = ref([...props.communities])
watch(() => props.communities, (list) => {
    const existingIds = new Set(list.map(c => c.id))
    const extras = localCommunities.value.filter(c => !existingIds.has(c.id))
    localCommunities.value = [...list, ...extras].sort((a, b) => a.name.localeCompare(b.name, 'es'))
}, { deep: true })

async function fetchParishes(mId) {
    if (!mId) {
        parishes.value = []
        return
    }
    loadingParishes.value = true
    try {
        const { data } = await axios.get(`/admin/geo/municipalities/${mId}/parishes`)
        parishes.value = data.parishes || []
    } finally {
        loadingParishes.value = false
    }
}

async function hydrateFromParishId(pId) {
    if (!pId) {
        selectedMunicipalityId.value = null
        parishes.value = []
        return
    }
    try {
        const { data } = await axios.get(`/admin/geo/parishes/${pId}`)
        if (data.municipality_id) {
            if (!municipalities.value.some(m => Number(m.id) === Number(data.municipality_id)) && data.state_id) {
                const munRes = await axios.get(`/admin/geo/states/${data.state_id}/municipalities`)
                municipalities.value = munRes.data.municipalities || []
            }
            selectedMunicipalityId.value = data.municipality_id
            await fetchParishes(data.municipality_id)
        }
    } catch {
        // Mantener limpio sin bloquear el formulario
    }
}

onMounted(async () => {
    municipalities.value = await loadMeridaMunicipalitiesOnce()
    if (props.form.address_parish_id) {
        await hydrateFromParishId(props.form.address_parish_id)
    }
})

watch(() => props.form.address_parish_id, async (newVal, oldVal) => {
    if (!newVal) {
        if (selectedMunicipalityId.value && oldVal) {
            // Solo limpiar si se reseteó el formulario externamente
        }
        return
    }
    if (!parishes.value.some(p => Number(p.id) === Number(newVal))) {
        await hydrateFromParishId(newVal)
    }
})

async function onMunicipalityChange(e) {
    const mId = e.target.value ? Number(e.target.value) : null
    selectedMunicipalityId.value = mId
    props.form.address_parish_id = null
    props.form.community_id = ''
    props.form.clearErrors?.('address_parish_id')
    props.form.clearErrors?.('community_id')
    await fetchParishes(mId)
}

function onParishChange(e) {
    const pId = e.target.value ? Number(e.target.value) : null
    const prevId = props.form.address_parish_id
    props.form.address_parish_id = pId
    props.form.clearErrors?.('address_parish_id')

    if (Number(pId) !== Number(prevId) && props.form.community_id) {
        const selected = localCommunities.value.find(c => Number(c.id) === Number(props.form.community_id))
        if (selected && selected.parish_id !== null && Number(selected.parish_id) !== Number(pId)) {
            props.form.community_id = ''
        }
    }
}

const filteredCommunities = computed(() => {
    const pId = props.form.address_parish_id
    if (!pId) return []
    return localCommunities.value.filter(
        c => Number(c.parish_id) === Number(pId) || c.parish_id === null || c.parish_id === undefined
    )
})

const showQuickCommunity = ref(false)
const quickCommunityName = ref('')
const quickCommunityError = ref('')
const quickCommunityNotice = ref('')
const savingQuickCommunity = ref(false)

const normalizeText = (text) => String(text || '')
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .trim()
    .toLowerCase()

const similarCommunity = computed(() => {
    const q = normalizeText(quickCommunityName.value)
    if (q.length < 3) return null
    return filteredCommunities.value.find(c => normalizeText(c.name) === q) || null
})

const createQuickCommunity = async () => {
    if (!props.form.address_parish_id) {
        quickCommunityError.value = 'Seleccione primero Municipio y Parroquia.'
        return
    }
    const trimmed = quickCommunityName.value.trim()
    if (!trimmed) {
        quickCommunityError.value = 'Escriba el nombre de la comunidad o sector.'
        return
    }
    savingQuickCommunity.value = true
    quickCommunityError.value = ''
    quickCommunityNotice.value = ''

    try {
        const { data } = await axios.post('/admin/communities/quick', {
            name: trimmed,
            parish_id: props.form.address_parish_id,
        })
        const community = data.community
        if (community && !localCommunities.value.some(c => c.id === community.id)) {
            localCommunities.value = [...localCommunities.value, community]
                .sort((a, b) => a.name.localeCompare(b.name, 'es'))
        }
        if (community) {
            props.form.community_id = community.id
            props.form.clearErrors?.('community_id')
        }
        quickCommunityName.value = ''
        showQuickCommunity.value = false
        quickCommunityNotice.value = data.message || 'Comunidad seleccionada.'
        setTimeout(() => { quickCommunityNotice.value = '' }, 4000)
    } catch (error) {
        quickCommunityError.value =
            error.response?.data?.errors?.name?.[0] ||
            error.response?.data?.errors?.parish_id?.[0] ||
            error.response?.data?.message ||
            'No se pudo registrar la comunidad.'
    } finally {
        savingQuickCommunity.value = false
    }
}
</script>

<template>
    <div class="bg-white border-2 border-slate-200/80 rounded-3xl p-4 sm:p-6 shadow-sm space-y-5">
        <div class="border-b border-slate-100 pb-3 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h4 class="text-sm sm:text-base font-black text-slate-800 flex items-center gap-2">
                    <i class="fas fa-map-marker-alt text-primary-500"></i>
                    Ubicación y Dirección de Habitación
                </h4>
                <p class="text-xs text-slate-400 font-bold mt-0.5">
                    Seleccione municipio, parroquia y comunidad del Estado Mérida, luego indique la dirección exacta
                </p>
            </div>
            <span class="px-2.5 py-1 rounded-xl bg-primary-50 text-primary-700 border border-primary-100 text-[10px] font-black uppercase tracking-wider shrink-0">
                Estado Mérida
            </span>
        </div>

        <!-- Fila 1: Municipio -> Parroquia -> Comunidad / Sector (3 columnas sin espacios vacíos) -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <!-- Municipio -->
            <div class="space-y-1.5">
                <label class="text-[11px] font-black text-slate-500 uppercase tracking-wider ml-1">
                    Municipio <span class="text-red-500">*</span>
                </label>
                <select
                    :value="selectedMunicipalityId || ''"
                    @change="onMunicipalityChange"
                    class="w-full bg-slate-50 border-2 rounded-2xl px-4 py-3 text-slate-800 text-sm font-bold focus:border-primary-400 focus:bg-white focus:ring-0 outline-none transition-all cursor-pointer"
                    :class="form.errors.address_parish_id && !selectedMunicipalityId ? 'border-red-300' : 'border-slate-200'"
                    required
                >
                    <option value="">Seleccione municipio...</option>
                    <option v-for="m in municipalities" :key="m.id" :value="m.id">
                        {{ m.name.toUpperCase() }}
                    </option>
                </select>
            </div>

            <!-- Parroquia -->
            <div class="space-y-1.5">
                <label class="text-[11px] font-black text-slate-500 uppercase tracking-wider ml-1">
                    Parroquia <span class="text-red-500">*</span>
                </label>
                <select
                    :value="form.address_parish_id || ''"
                    @change="onParishChange"
                    :disabled="!selectedMunicipalityId || loadingParishes"
                    class="w-full bg-slate-50 border-2 rounded-2xl px-4 py-3 text-slate-800 text-sm font-bold focus:border-primary-400 focus:bg-white focus:ring-0 outline-none transition-all cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed"
                    :class="form.errors.address_parish_id && selectedMunicipalityId ? 'border-red-300' : 'border-slate-200'"
                    required
                >
                    <option value="">
                        {{ loadingParishes ? 'Cargando parroquias...' : (selectedMunicipalityId ? 'Seleccione parroquia...' : 'Primero elija municipio...') }}
                    </option>
                    <option v-for="p in parishes" :key="p.id" :value="p.id">
                        {{ p.name.toUpperCase() }}
                    </option>
                </select>
                <p v-if="form.errors.address_parish_id" class="text-xs text-red-500 font-bold ml-1">
                    {{ form.errors.address_parish_id }}
                </p>
            </div>

            <!-- Comunidad / Sector -->
            <div class="space-y-1.5">
                <label class="text-[11px] font-black text-slate-500 uppercase tracking-wider ml-1">
                    Comunidad / Sector <span class="text-red-500">*</span>
                </label>
                <div class="flex items-center gap-2">
                    <select
                        v-model="form.community_id"
                        :disabled="!form.address_parish_id"
                        @change="form.clearErrors?.('community_id')"
                        class="flex-1 min-w-0 bg-slate-50 border-2 rounded-2xl px-4 py-3 text-slate-800 text-sm font-bold focus:border-primary-400 focus:bg-white focus:ring-0 outline-none transition-all cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed"
                        :class="form.errors.community_id ? 'border-red-300' : 'border-slate-200'"
                        required
                    >
                        <option value="" disabled>
                            {{ form.address_parish_id ? 'Seleccione comunidad...' : 'Primero elija parroquia...' }}
                        </option>
                        <option v-for="c in filteredCommunities" :key="c.id" :value="c.id">
                            {{ c.name }}
                        </option>
                    </select>
                    <button
                        v-if="$can('students.create') || $can('students.edit') || $can('settings.manage')"
                        type="button"
                        :disabled="!form.address_parish_id"
                        @click="showQuickCommunity = !showQuickCommunity; quickCommunityError = ''"
                        :title="!form.address_parish_id ? 'Seleccione primero una parroquia' : (showQuickCommunity ? 'Cerrar' : 'Agregar nueva comunidad a esta parroquia')"
                        class="shrink-0 w-11 h-11 rounded-2xl border-2 border-primary-200 bg-primary-50 text-primary-700 hover:bg-primary-600 hover:text-white hover:border-primary-600 transition-all flex items-center justify-center font-black disabled:opacity-40 disabled:cursor-not-allowed"
                    >
                        <i class="fas" :class="showQuickCommunity ? 'fa-times' : 'fa-plus'"></i>
                    </button>
                </div>
                <p v-if="form.errors.community_id" class="text-xs text-red-500 font-bold ml-1">
                    {{ form.errors.community_id }}
                </p>
            </div>
        </div>

        <!-- Alta rápida inline (ancho completo para mantener alineación) -->
        <div v-if="showQuickCommunity && form.address_parish_id" class="p-3.5 bg-primary-50/70 border border-primary-200 rounded-2xl space-y-2">
            <p class="text-[10px] font-black text-primary-700 uppercase tracking-wider">
                Registrar nueva comunidad / sector en la parroquia seleccionada
            </p>
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                <input
                    v-model="quickCommunityName"
                    @keydown.enter.prevent="createQuickCommunity"
                    type="text"
                    maxlength="120"
                    placeholder="Ej: Sector El Molino / La Vega"
                    class="flex-1 bg-white border-2 border-primary-200 rounded-xl px-3 py-2 text-xs font-bold text-slate-800 focus:border-primary-500 focus:ring-0 outline-none"
                />
                <button
                    type="button"
                    @click="createQuickCommunity"
                    :disabled="savingQuickCommunity || !quickCommunityName.trim()"
                    class="px-4 py-2 bg-primary-600 text-white rounded-xl text-[11px] font-black uppercase tracking-wider hover:bg-primary-700 disabled:opacity-50 transition-all flex items-center justify-center gap-1.5"
                >
                    <i class="fas" :class="savingQuickCommunity ? 'fa-spinner fa-spin' : 'fa-check'"></i>
                    Guardar
                </button>
            </div>
            <p v-if="similarCommunity" class="text-[11px] font-bold text-amber-700">
                <i class="fas fa-info-circle mr-1"></i>
                Ya existe «{{ similarCommunity.name }}» en esta parroquia. Al guardar se seleccionará automáticamente.
            </p>
            <p v-if="quickCommunityError" class="text-[11px] font-bold text-red-600">
                {{ quickCommunityError }}
            </p>
        </div>

        <p v-if="quickCommunityNotice" class="text-xs text-emerald-600 font-bold ml-1">
            <i class="fas fa-check-circle mr-1"></i>{{ quickCommunityNotice }}
        </p>

        <!-- Fila 2: Dirección Exacta (después de Comunidad / Sector, ancho completo y obligatoria) -->
        <div class="space-y-1.5">
            <label class="text-[11px] font-black text-slate-500 uppercase tracking-wider ml-1">
                Dirección Exacta (Av., Calle, Casa N° / Punto de Referencia) <span class="text-red-500">*</span>
            </label>
            <input
                :value="form.address"
                @input="form.address = ($event.target.value || '').toUpperCase(); form.clearErrors?.('address')"
                type="text"
                placeholder="EJ: AV. BOLÍVAR, CALLE 4, CASA N° 12-A"
                class="w-full bg-slate-50 border-2 rounded-2xl px-4 py-3 text-slate-800 text-sm font-bold focus:border-primary-400 focus:bg-white focus:ring-0 outline-none transition-all uppercase"
                :class="form.errors.address ? 'border-red-300' : 'border-slate-200'"
                required
            />
            <p v-if="form.errors.address" class="text-xs text-red-500 font-bold ml-1">
                {{ form.errors.address }}
            </p>
        </div>
    </div>
</template>
