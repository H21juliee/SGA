<template>
    <AppLayout
        title="Bienvenido"
        subtitle="Resumen Académico"
    >
        <div class="space-y-5 max-w-7xl mx-auto">
            <!-- Año escolar solo visible en móvil (en escritorio ya aparece en la cabecera) -->
            <div v-if="activeYear" class="md:hidden flex justify-end">
                <div class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] text-[11px] font-semibold text-muted">
                    <span class="w-2 h-2 rounded-full bg-[#28A745]"></span>
                    <span>Año: <strong class="text-main">{{ activeYear.name }}</strong></span>
                </div>
            </div>

            <!-- ============================================================= -->
            <!-- 1. BLOQUE SUPERADMIN / ADMINISTRADOR / COORDINADOR DE AÑO      -->
            <!-- ============================================================= -->
            <template v-if="isAdminOrSuperAdmin || isCoordinatorOnly">
                <!-- Tarjetas KPI Compactas -->
                <div class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4">
                    <div
                        v-for="card in adminCards"
                        :key="card.title"
                        class="card-modern card-kpi rounded-xl p-3 sm:p-4 flex flex-col justify-between"
                        :class="card.cardAccent"
                    >
                        <div class="flex items-center justify-between mb-2 sm:mb-2.5">
                            <div
                                class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl flex items-center justify-center"
                                :class="card.iconClass"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path
                                        v-for="(d, idx) in getCardIconPaths(card.icon)"
                                        :key="idx"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        :d="d"
                                    />
                                </svg>
                            </div>
                            <span
                                class="px-1.5 sm:px-2 py-0.5 rounded-md text-[9px] sm:text-[10px] font-bold uppercase tracking-wider"
                                :class="card.badgeClass"
                            >
                                {{ card.badge }}
                            </span>
                        </div>

                        <div>
                            <div class="text-[11px] font-medium text-muted truncate">{{ card.title }}</div>
                            <div class="text-xl sm:text-2xl font-extrabold text-main tabular-nums mt-0.5 truncate">
                                {{ card.value }}
                            </div>
                        </div>

                        <div
                            class="text-[10px] sm:text-[11px] font-semibold flex items-center gap-1 sm:gap-1.5 mt-2 sm:mt-2.5 pt-1.5 sm:pt-2 border-t border-[var(--ui-border-subtle)]"
                            :class="card.footerColor"
                        >
                            <span class="truncate">{{ card.subtitle }}</span>
                        </div>
                    </div>
                </div>

                <!-- Sección media: Progreso Global de Calificaciones y Asistencia de Hoy -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
                    <!-- Progreso Global de Calificaciones (2 cols) -->
                    <div class="lg:col-span-2 card-modern rounded-2xl p-5">
                        <div class="flex items-center justify-between gap-3 mb-5">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-9 h-9 rounded-xl kpi-icon-primary flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01" />
                                    </svg>
                                </div>
                                <div class="min-w-0">
                                    <h3 class="text-sm font-bold text-main truncate">
                                        {{ isCoordinatorOnly ? 'Progreso de Calificaciones del Año' : 'Progreso Global de Calificaciones' }}
                                    </h3>
                                    <p class="text-xs text-muted truncate">
                                        {{ isCoordinatorOnly && stats.coordinated_levels_label ? `Avance de carga en ${stats.coordinated_levels_label}` : 'Avance de carga de notas en el año escolar' }}
                                    </p>
                                </div>
                            </div>
                            <Link
                                href="/grades"
                                class="text-xs font-semibold text-inst px-3 py-1.5 rounded-lg hover:bg-[var(--inst-primary-soft)] transition shrink-0"
                            >
                                Ver Calificaciones →
                            </Link>
                        </div>

                        <div v-if="gradeProgress && gradeProgress.length > 0" class="space-y-3.5">
                            <div
                                v-for="lapse in gradeProgress"
                                :key="lapse.id"
                                class="p-3.5 rounded-xl bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)]"
                            >
                                <div class="flex items-center justify-between gap-2 mb-2.5">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <span class="text-xs font-bold text-main truncate">{{ lapse.name }}</span>
                                        <span
                                            class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide shrink-0"
                                            :class="lapse.is_open
                                                ? 'bg-[var(--status-success-soft)] text-[var(--status-success-text)]'
                                                : 'bg-[var(--ui-border)] text-muted'"
                                        >
                                            {{ lapse.is_open ? 'Abierto' : 'Cerrado' }}
                                        </span>
                                    </div>
                                    <div class="text-xs font-bold text-main tabular-nums shrink-0">
                                        {{ lapse.percentage }}%
                                        <span class="font-normal text-muted ml-1">({{ lapse.loaded }} / {{ lapse.expected }} notas)</span>
                                    </div>
                                </div>

                                <div class="w-full h-2 rounded-full bg-[var(--ui-border)] overflow-hidden">
                                    <div
                                        class="h-full rounded-full transition-all duration-700"
                                        :class="lapse.percentage >= 100
                                            ? 'bg-[#28A745]'
                                            : (lapse.percentage > 0 ? 'bg-gradient-to-r from-[#003399] to-[#2563EB]' : 'bg-[var(--text-secondary)]/40')"
                                        :style="{ width: `${Math.min(lapse.percentage, 100)}%` }"
                                    ></div>
                                </div>
                            </div>
                        </div>

                        <div
                            v-else
                            class="rounded-xl border border-dashed border-[var(--ui-border)] bg-[var(--ui-bg-subtle)]/60 py-8 px-4 text-center text-muted text-xs font-medium"
                        >
                            No hay lapsos registrados en el año escolar activo.
                        </div>
                    </div>

                    <!-- Asistencia de Hoy (1 col) -->
                    <div class="card-modern rounded-2xl p-5 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-4">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-9 h-9 rounded-xl kpi-icon-primary flex items-center justify-center shrink-0">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2M8.5 11a4 4 0 100-8 4 4 0 000 8zM17 11l2 2 4-4" />
                                        </svg>
                                    </div>
                                    <div class="min-w-0">
                                        <h3 class="text-sm font-bold text-main truncate">Asistencia de Hoy</h3>
                                        <p class="text-xs text-muted truncate">Resumen del día</p>
                                    </div>
                                </div>
                                <Link
                                    v-if="can('attendance.coordinate') || can('attendance.view')"
                                    :href="can('attendance.coordinate') ? '/attendance/coordination' : '/attendance'"
                                    :title="can('attendance.coordinate') ? 'Ir a Control de Asistencia' : 'Ir a Asistencia'"
                                    class="p-1.5 rounded-lg text-inst hover:bg-[var(--inst-primary-soft)] transition shrink-0"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6M15 3h6v6M10 14L21 3" />
                                    </svg>
                                </Link>
                            </div>

                            <div v-if="todayAttendance.total > 0" class="space-y-2.5">
                                <div class="flex items-center justify-between p-2.5 rounded-xl bg-[var(--status-success-soft)] border border-[#28A745]/20">
                                    <div class="flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full bg-[#28A745]"></span>
                                        <span class="text-xs font-bold text-[var(--status-success-text)]">Presentes</span>
                                    </div>
                                    <span class="text-sm font-extrabold tabular-nums text-[var(--status-success-text)]">{{ todayAttendance.present }}</span>
                                </div>

                                <div class="flex items-center justify-between p-2.5 rounded-xl bg-[var(--status-danger-soft)] border border-[#DC3545]/20">
                                    <div class="flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full bg-[#DC3545]"></span>
                                        <span class="text-xs font-bold text-[var(--status-danger)]">Ausentes</span>
                                    </div>
                                    <span class="text-sm font-extrabold tabular-nums text-[var(--status-danger)]">{{ todayAttendance.absent }}</span>
                                </div>

                                <div class="flex items-center justify-between p-2.5 rounded-xl bg-[var(--status-warning-soft)] border border-[#FFC107]/25">
                                    <div class="flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full bg-[#FFC107]"></span>
                                        <span class="text-xs font-bold text-[var(--status-warning-text)]">Retardos</span>
                                    </div>
                                    <span class="text-sm font-extrabold tabular-nums text-[var(--status-warning-text)]">{{ todayAttendance.late }}</span>
                                </div>

                                <div class="flex items-center justify-between p-2.5 rounded-xl bg-[var(--inst-primary-soft)] border border-[#003399]/15 dark:border-[#7BA8FF]/20">
                                    <div class="flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full bg-[#0044CC] dark:bg-[#7BA8FF]"></span>
                                        <span class="text-xs font-bold text-inst">Justificados</span>
                                    </div>
                                    <span class="text-sm font-extrabold tabular-nums text-inst">{{ todayAttendance.excused }}</span>
                                </div>
                            </div>

                            <div
                                v-else
                                class="flex-1 rounded-xl border border-dashed border-[var(--ui-border)] bg-[var(--ui-bg-subtle)]/60 flex flex-col items-center justify-center text-center p-5 min-h-[180px]"
                            >
                                <div class="w-10 h-10 rounded-xl bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] text-muted flex items-center justify-center mb-2.5">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <rect x="3" y="4" width="18" height="18" rx="2" />
                                        <path d="M16 2v4M8 2v4M3 10h18" />
                                    </svg>
                                </div>
                                <p class="text-xs font-medium text-muted max-w-[210px] mb-2.5">
                                    No se ha registrado asistencia en el sistema el día de hoy.
                                </p>
                                <Link v-if="can('attendance.manage')" href="/attendance" class="text-xs font-semibold text-inst hover:underline">
                                    Registrar asistencia →
                                </Link>
                                <Link v-else-if="can('attendance.coordinate')" href="/attendance/coordination" class="text-xs font-semibold text-inst hover:underline">
                                    Ver control de asistencia →
                                </Link>
                            </div>
                        </div>

                        <div
                            v-if="todayAttendance.total > 0"
                            class="mt-4 pt-3 border-t border-[var(--ui-border-subtle)] flex items-center justify-between text-xs font-semibold text-muted"
                        >
                            <span>Total Evaluados:</span>
                            <span class="text-main font-extrabold text-sm tabular-nums">{{ todayAttendance.total }}</span>
                        </div>
                    </div>
                </div>

                <!-- Actividad Reciente del Sistema -->
                <div v-if="isAdminOrSuperAdmin" class="card-modern rounded-2xl p-5">
                    <div class="flex items-center justify-between gap-3 mb-4">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-9 h-9 rounded-xl kpi-icon-primary flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-sm font-bold text-main truncate">Actividad Reciente del Sistema</h3>
                                <p class="text-xs text-muted truncate">Registro de auditoría y operaciones clave</p>
                            </div>
                        </div>
                        <Link
                            v-if="can('audit.view')"
                            href="/admin/audit"
                            class="text-xs font-semibold text-inst px-3 py-1.5 rounded-lg hover:bg-[var(--inst-primary-soft)] transition shrink-0"
                        >
                            Ver Auditoría →
                        </Link>
                    </div>

                    <div v-if="recentActivity && recentActivity.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3.5">
                        <div
                            v-for="log in recentActivity"
                            :key="log.id"
                            class="p-3.5 rounded-xl bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] flex flex-col justify-between"
                        >
                            <div>
                                <div class="flex items-center justify-between gap-2 mb-2">
                                    <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md bg-[var(--inst-primary-soft)] text-inst">
                                        {{ log.module }}
                                    </span>
                                    <span class="text-[10px] text-muted font-medium">{{ log.time_ago }}</span>
                                </div>
                                <p class="text-xs font-semibold text-main line-clamp-2">{{ log.description }}</p>
                            </div>

                            <div class="mt-3 pt-2.5 border-t border-[var(--ui-border-subtle)] flex items-center gap-2">
                                <div class="w-5 h-5 rounded-full btn-inst flex items-center justify-center text-[9px] font-bold shrink-0">
                                    {{ log.user_name?.charAt(0)?.toUpperCase() ?? '?' }}
                                </div>
                                <span class="text-[11px] font-semibold text-muted truncate">{{ log.user_name }}</span>
                            </div>
                        </div>
                    </div>

                    <div v-else class="text-center py-6 text-muted text-xs font-medium">
                        No hay registros recientes de actividad.
                    </div>
                </div>
            </template>

            <!-- ============================================================= -->
            <!-- 2. BLOQUE DOCENTE                                             -->
            <!-- ============================================================= -->
            <template v-else-if="isDocenteOnly">
                <!-- Tarjetas KPI Docente -->
                <div class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4">
                    <div
                        v-for="card in teacherCards"
                        :key="card.title"
                        class="card-modern card-kpi rounded-xl p-3 sm:p-4 flex flex-col justify-between"
                        :class="card.cardAccent"
                    >
                        <div class="flex items-center justify-between mb-2 sm:mb-2.5">
                            <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl flex items-center justify-center" :class="card.iconClass">
                                <i :class="card.faIcon" class="text-sm"></i>
                            </div>
                            <span
                                class="px-1.5 sm:px-2 py-0.5 rounded-md text-[9px] sm:text-[10px] font-bold uppercase tracking-wider"
                                :class="card.badgeClass"
                            >
                                {{ card.badge }}
                            </span>
                        </div>
                        <div>
                            <div class="text-[11px] font-medium text-muted truncate">{{ card.title }}</div>
                            <div class="text-xl sm:text-2xl font-extrabold text-main tabular-nums mt-0.5 truncate">{{ card.value }}</div>
                        </div>
                        <div class="text-[10px] sm:text-[11px] font-semibold text-muted mt-2 sm:mt-2.5 pt-1.5 sm:pt-2 border-t border-[var(--ui-border-subtle)] truncate">
                            {{ card.subtitle }}
                        </div>
                    </div>
                </div>

                <!-- Secciones/Asignaturas + Asistencia de Hoy (Docente) -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- Mis Secciones y Asignaturas (2 cols) -->
                    <div class="lg:col-span-2 card-modern rounded-2xl p-5">
                        <div class="flex items-center gap-3 mb-5">
                            <div class="w-9 h-9 rounded-xl kpi-icon-primary flex items-center justify-center shrink-0">
                                <i class="fas fa-chalkboard-teacher text-sm"></i>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-main">Mis Secciones y Asignaturas</h3>
                                <p class="text-xs text-muted">Estado de carga de notas y asistencia de hoy</p>
                            </div>
                        </div>

                        <div v-if="teacherLoads && teacherLoads.length > 0" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div
                            v-for="load in teacherLoads"
                            :key="load.id"
                            class="p-4 rounded-xl bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] flex flex-col justify-between"
                        >
                            <div>
                                <div class="flex items-center justify-between gap-2 mb-2">
                                    <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-lg bg-[var(--inst-primary-soft)] text-inst">
                                        {{ load.grade_level }} — Sec. {{ load.section_name }}
                                    </span>
                                    <span class="text-[11px] font-semibold text-muted tabular-nums">
                                        {{ load.students_count }} Alumnos
                                    </span>
                                </div>

                                <h4 class="text-sm font-bold text-main mt-2">{{ load.subject_name }}</h4>

                                <div class="mt-3.5">
                                    <div class="flex items-center justify-between text-xs font-semibold mb-1.5">
                                        <span class="text-muted">Notas Lapso Activo:</span>
                                        <span
                                            class="tabular-nums font-bold"
                                            :class="load.percentage >= 100 ? 'text-[var(--status-success-text)]' : 'text-main'"
                                        >
                                            {{ load.grades_loaded }} / {{ load.students_count }} ({{ load.percentage }}%)
                                        </span>
                                    </div>
                                    <div class="w-full bg-[var(--ui-border)] rounded-full h-2 overflow-hidden">
                                        <div
                                            class="h-full rounded-full transition-all duration-500"
                                            :class="load.percentage >= 100
                                                ? 'bg-[#28A745]'
                                                : (load.percentage > 0 ? 'bg-gradient-to-r from-[#003399] to-[#2563EB]' : 'bg-[var(--text-secondary)]/40')"
                                            :style="{ width: `${Math.min(load.percentage, 100)}%` }"
                                        ></div>
                                    </div>
                                </div>

                                <!-- Estado de Asistencia de Hoy -->
                                <div class="mt-3 pt-2.5 border-t border-[var(--ui-border-subtle)] flex items-center justify-between gap-2">
                                    <span class="text-[11px] font-semibold text-muted">Asistencia Hoy:</span>
                                    <div v-if="load.attendance_today?.loaded" class="flex items-center gap-1 text-[10px] font-extrabold tabular-nums">
                                        <span class="px-1.5 py-0.5 rounded bg-[var(--status-success-soft)] text-[var(--status-success-text)]">{{ load.attendance_today.present }} P</span>
                                        <span v-if="load.attendance_today.absent > 0" class="px-1.5 py-0.5 rounded bg-[var(--status-danger-soft)] text-[var(--status-danger)]">{{ load.attendance_today.absent }} A</span>
                                        <span v-if="load.attendance_today.late > 0" class="px-1.5 py-0.5 rounded bg-[var(--status-warning-soft)] text-[var(--status-warning-text)]">{{ load.attendance_today.late }} T</span>
                                        <span v-if="load.attendance_today.excused > 0" class="px-1.5 py-0.5 rounded bg-[var(--inst-primary-soft)] text-inst">{{ load.attendance_today.excused }} J</span>
                                        <i v-if="load.attendance_today.locked" class="fas fa-lock text-[var(--status-success-text)] ml-0.5" title="Pase finalizado"></i>
                                    </div>
                                    <span v-else class="px-2 py-0.5 rounded-md bg-[var(--status-warning-soft)] text-[var(--status-warning-text)] text-[10px] font-bold uppercase">
                                        Pendiente
                                    </span>
                                </div>
                            </div>

                            <div class="mt-4 pt-3 border-t border-[var(--ui-border-subtle)] flex items-center gap-2">
                                <Link
                                    v-if="load.open_lapse_id"
                                    :href="`/grades/${load.section_id}/${load.subject_id}/${load.open_lapse_id}`"
                                    class="flex-1 py-2 px-3 rounded-xl btn-inst font-semibold text-xs text-center flex items-center justify-center gap-1.5"
                                >
                                    <i class="fas fa-file-signature"></i>
                                    <span>Calificar</span>
                                </Link>
                                <Link
                                    :href="`/attendance?section_id=${load.section_id}&subject_id=${load.subject_id}`"
                                    class="py-2 px-3 rounded-xl bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] hover:border-[#003399]/30 dark:hover:border-[#7BA8FF]/40 text-main hover:text-inst font-semibold text-xs transition flex items-center justify-center gap-1.5"
                                    title="Pasar Asistencia"
                                >
                                    <i class="fas fa-clipboard-check"></i>
                                </Link>
                            </div>
                        </div>
                    </div>

                    <div
                        v-else
                        class="rounded-xl border border-dashed border-[var(--ui-border)] bg-[var(--ui-bg-subtle)]/60 text-center py-8 text-muted font-medium text-xs"
                    >
                        No tienes asignaturas asignadas en el año escolar activo.
                    </div>
                </div>

                <!-- Asistencia de Hoy (Mis Materias, 1 col) -->
                <div class="card-modern rounded-2xl p-5 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-9 h-9 rounded-xl kpi-icon-primary flex items-center justify-center shrink-0">
                                    <i class="fas fa-clipboard-check text-sm"></i>
                                </div>
                                <div class="min-w-0">
                                    <h3 class="text-sm font-bold text-main truncate">Asistencia de Hoy</h3>
                                    <p class="text-xs text-muted truncate">Resumen de mis materias</p>
                                </div>
                            </div>
                            <Link
                                v-if="can('attendance.view')"
                                href="/attendance"
                                title="Ir a Pase de Lista"
                                class="p-1.5 rounded-lg text-inst hover:bg-[var(--inst-primary-soft)] transition shrink-0"
                            >
                                <i class="fas fa-external-link-alt text-xs"></i>
                            </Link>
                        </div>

                        <div v-if="todayAttendance.total > 0" class="space-y-2.5">
                            <div class="flex items-center justify-between p-2.5 rounded-xl bg-[var(--status-success-soft)] border border-[#28A745]/20">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-[#28A745]"></span>
                                    <span class="text-xs font-bold text-[var(--status-success-text)]">Presentes</span>
                                </div>
                                <span class="text-sm font-extrabold tabular-nums text-[var(--status-success-text)]">{{ todayAttendance.present }}</span>
                            </div>

                            <div class="flex items-center justify-between p-2.5 rounded-xl bg-[var(--status-danger-soft)] border border-[#DC3545]/20">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-[#DC3545]"></span>
                                    <span class="text-xs font-bold text-[var(--status-danger)]">Ausentes</span>
                                </div>
                                <span class="text-sm font-extrabold tabular-nums text-[var(--status-danger)]">{{ todayAttendance.absent }}</span>
                            </div>

                            <div class="flex items-center justify-between p-2.5 rounded-xl bg-[var(--status-warning-soft)] border border-[#FFC107]/25">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-[#FFC107]"></span>
                                    <span class="text-xs font-bold text-[var(--status-warning-text)]">Retardos</span>
                                </div>
                                <span class="text-sm font-extrabold tabular-nums text-[var(--status-warning-text)]">{{ todayAttendance.late }}</span>
                            </div>

                            <div class="flex items-center justify-between p-2.5 rounded-xl bg-[var(--inst-primary-soft)] border border-[#003399]/15 dark:border-[#7BA8FF]/20">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-[#0044CC] dark:bg-[#7BA8FF]"></span>
                                    <span class="text-xs font-bold text-inst">Justificados</span>
                                </div>
                                <span class="text-sm font-extrabold tabular-nums text-inst">{{ todayAttendance.excused }}</span>
                            </div>
                        </div>

                        <div
                            v-else
                            class="flex-1 rounded-xl border border-dashed border-[var(--ui-border)] bg-[var(--ui-bg-subtle)]/60 flex flex-col items-center justify-center text-center p-5 min-h-[180px]"
                        >
                            <div class="w-10 h-10 rounded-xl bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] text-muted flex items-center justify-center mb-2.5">
                                <i class="fas fa-calendar-day text-sm"></i>
                            </div>
                            <p class="text-xs font-medium text-muted max-w-[210px] mb-2.5">
                                No has registrado asistencia en tus materias el día de hoy.
                            </p>
                            <Link
                                v-if="can('attendance.view')"
                                href="/attendance"
                                class="text-xs font-bold text-inst hover:underline"
                            >
                                Ir a Pase de Lista &rarr;
                            </Link>
                        </div>
                    </div>

                    <div
                        v-if="todayAttendance.total > 0"
                        class="mt-4 pt-3 border-t border-[var(--ui-border-subtle)] flex items-center justify-between text-xs"
                    >
                        <span class="text-muted font-medium">Total registros hoy</span>
                        <span class="text-main font-extrabold text-sm tabular-nums">{{ todayAttendance.total }}</span>
                    </div>
                </div>
            </div>
            </template>

            <!-- ============================================================= -->
            <!-- 3. BLOQUE SECRETARÍA / OTROS                                  -->
            <!-- ============================================================= -->
            <template v-else>
                <div class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4">
                    <div
                        v-for="card in secretaryCards"
                        :key="card.title"
                        class="card-modern card-kpi rounded-xl p-3 sm:p-4 flex flex-col justify-between"
                        :class="card.cardAccent"
                    >
                        <div class="flex items-center justify-between mb-2 sm:mb-2.5">
                            <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl flex items-center justify-center" :class="card.iconClass">
                                <i :class="card.faIcon" class="text-sm"></i>
                            </div>
                            <span
                                class="px-1.5 sm:px-2 py-0.5 rounded-md text-[9px] sm:text-[10px] font-bold uppercase tracking-wider"
                                :class="card.badgeClass"
                            >
                                {{ card.badge }}
                            </span>
                        </div>
                        <div>
                            <div class="text-[11px] font-medium text-muted truncate">{{ card.title }}</div>
                            <div class="text-xl sm:text-2xl font-extrabold text-main tabular-nums mt-0.5 truncate">{{ card.value }}</div>
                        </div>
                        <div class="text-[10px] sm:text-[11px] font-semibold text-muted mt-2 sm:mt-2.5 pt-1.5 sm:pt-2 border-t border-[var(--ui-border-subtle)] truncate">
                            {{ card.subtitle }}
                        </div>
                    </div>
                </div>
            </template>

            <!-- ============================================================= -->
            <!-- ACCIONES RÁPIDAS (ADAPTADAS A PERMISOS)                        -->
            <!-- ============================================================= -->
            <section class="card-modern rounded-2xl p-5">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-9 h-9 rounded-xl kpi-icon-warning flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 2L3 14h9l-1 8 10-12h-9l1-8z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-main">Acciones Rápidas</h3>
                        <p class="text-xs text-muted">Accesos directos según tus permisos</p>
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
                    <Link
                        v-if="can('students.create') || can('students.view')"
                        href="/admin/students"
                        class="p-4 rounded-xl bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] hover:border-[#003399]/35 dark:hover:border-[#7BA8FF]/40 flex flex-col items-center gap-2.5 text-center group transition"
                    >
                        <div class="w-10 h-10 rounded-xl kpi-icon-primary flex items-center justify-center group-hover:scale-105 transition-transform">
                            <i class="fas fa-user-plus text-sm"></i>
                        </div>
                        <span class="font-semibold text-main text-xs">Directorio Estudiantes</span>
                    </Link>

                    <Link
                        v-if="can('enrollments.view') || can('enrollments.create')"
                        href="/admin/enrollments"
                        class="p-4 rounded-xl bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] hover:border-[#003399]/35 dark:hover:border-[#7BA8FF]/40 flex flex-col items-center gap-2.5 text-center group transition"
                    >
                        <div class="w-10 h-10 rounded-xl kpi-icon-success flex items-center justify-center group-hover:scale-105 transition-transform">
                            <i class="fas fa-user-check text-sm"></i>
                        </div>
                        <span class="font-semibold text-main text-xs">Inscripciones</span>
                    </Link>

                    <Link
                        v-if="can('grades.view') || can('grades.edit')"
                        href="/grades"
                        class="p-4 rounded-xl bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] hover:border-[#003399]/35 dark:hover:border-[#7BA8FF]/40 flex flex-col items-center gap-2.5 text-center group transition"
                    >
                        <div class="w-10 h-10 rounded-xl kpi-icon-primary flex items-center justify-center group-hover:scale-105 transition-transform">
                            <i class="fas fa-file-signature text-sm"></i>
                        </div>
                        <span class="font-semibold text-main text-xs">Registrar Notas</span>
                    </Link>

                    <Link
                        v-if="can('attendance.coordinate')"
                        href="/attendance/coordination"
                        class="p-4 rounded-xl bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] hover:border-[#003399]/35 dark:hover:border-[#7BA8FF]/40 flex flex-col items-center gap-2.5 text-center group transition"
                    >
                        <div class="w-10 h-10 rounded-xl kpi-icon-warning flex items-center justify-center group-hover:scale-105 transition-transform">
                            <i class="fas fa-clipboard-check text-sm"></i>
                        </div>
                        <span class="font-semibold text-main text-xs">Control de Asistencia</span>
                    </Link>

                    <Link
                        v-if="can('attendance.view') || can('attendance.manage')"
                        href="/attendance"
                        class="p-4 rounded-xl bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] hover:border-[#003399]/35 dark:hover:border-[#7BA8FF]/40 flex flex-col items-center gap-2.5 text-center group transition"
                    >
                        <div class="w-10 h-10 rounded-xl kpi-icon-warning flex items-center justify-center group-hover:scale-105 transition-transform">
                            <i class="fas fa-clipboard-check text-sm"></i>
                        </div>
                        <span class="font-semibold text-main text-xs">Tomar Asistencia</span>
                    </Link>

                    <Link
                        v-if="can('reports.boletines') || can('reports.sabanas') || can('reports.students_list')"
                        href="/reports"
                        class="p-4 rounded-xl bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] hover:border-[#003399]/35 dark:hover:border-[#7BA8FF]/40 flex flex-col items-center gap-2.5 text-center group transition"
                    >
                        <div class="w-10 h-10 rounded-xl kpi-icon-primary flex items-center justify-center group-hover:scale-105 transition-transform">
                            <i class="fas fa-file-pdf text-sm"></i>
                        </div>
                        <span class="font-semibold text-main text-xs">Boletines y Reportes</span>
                    </Link>
                </div>
            </section>

            <!-- Alerta si no hay año escolar activo -->
            <div v-if="!activeYear">
                <div class="card-modern rounded-2xl bg-[var(--status-warning-soft)] border border-[#FFC107]/30 p-4 sm:p-5 flex items-start gap-3.5">
                    <div class="w-10 h-10 rounded-xl kpi-icon-warning flex items-center justify-center shrink-0">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-[var(--status-warning-text)]">
                            Atención: No hay un año escolar activo
                        </h3>
                        <p class="text-xs text-muted mt-1">
                            Configure un año escolar activo desde el módulo de planificación para comenzar la gestión académica.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<script setup>
import AppLayout from '@/Components/Layout/AppLayout.vue'
import { computed } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'

const page = usePage()
const user = computed(() => page.props.auth?.user)
const userRoles = computed(() => page.props.auth?.roles ?? [])

function can(permission) {
    if (userRoles.value.includes('SuperAdmin')) return true
    const perms = page.props.auth?.permissions ?? []
    return perms.includes(permission)
}

const props = defineProps({
    stats: { type: Object, default: () => ({}) },
    activeYear: { type: Object, default: null },
    gradeProgress: { type: Array, default: () => [] },
    todayAttendance: { type: Object, default: () => ({ present: 0, absent: 0, late: 0, excused: 0, total: 0 }) },
    recentActivity: { type: Array, default: () => [] },
    teacherLoads: { type: Array, default: () => [] },
    teacherStats: { type: Object, default: () => ({}) },
    secretaryStats: { type: Object, default: () => ({}) },
})

const isAdminOrSuperAdmin = computed(() => {
    return [
        'SuperAdmin',
        'Administrador',
        'Director',
        'Subdirector Académico',
        'Subdirector Administrativo',
        'Coordinador de Evaluación y Control de Estudios',
    ].some(r => userRoles.value.includes(r))
})

const isCoordinatorOnly = computed(() => {
    return userRoles.value.includes('Coordinador de Año') && !isAdminOrSuperAdmin.value
})

const isDocenteOnly = computed(() => {
    return userRoles.value.includes('Docente') && !isAdminOrSuperAdmin.value && !isCoordinatorOnly.value
})

const primaryRoleName = computed(() => {
    if (userRoles.value.includes('SuperAdmin')) return 'Super Administrador'
    if (userRoles.value.includes('Administrador')) return 'Administrador'
    if (userRoles.value.includes('Director')) return 'Director'
    if (userRoles.value.includes('Subdirector Académico')) return 'Subdirector Académico'
    if (userRoles.value.includes('Subdirector Administrativo')) return 'Subdirector Administrativo'
    if (userRoles.value.includes('Coordinador de Evaluación y Control de Estudios')) return 'Control de Estudios'
    if (userRoles.value.includes('Coordinador de Año')) {
        return props.stats.coordinated_levels_label
            ? `Coordinador · ${props.stats.coordinated_levels_label}`
            : 'Coordinador de Año'
    }
    if (userRoles.value.includes('Docente')) return 'Portal Docente'
    if (userRoles.value.includes('Secretaria')) return 'Secretaría'
    return 'Usuario'
})

function getCardIconPaths(name) {
    const icons = {
        cap: [
            'M12 14l9-5-9-5-9 5 9 5z',
            'M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z',
        ],
        enroll: [
            'M16 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2',
            'M8.5 11a4 4 0 100-8 4 4 0 000 8z',
            'M20 8v6M23 11h-6',
        ],
        calendar: [
            'M5 4h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V6a2 2 0 012-2z',
            'M16 2v4M8 2v4M3 10h18',
        ],
        lapses: [
            'M13 4h3a2 2 0 012 2v14M2 20h3M13 20h9M10 12v.01',
            'M13 4.562v16.157a1 1 0 01-1.242.97L5 20V5.562a2 2 0 011.515-1.94l4-1A2 2 0 0113 4.561z',
        ],
    }
    return icons[name] || icons.cap
}

const enrollmentRate = computed(() => {
    const total = Number(props.stats.total_students ?? 0)
    const enrolled = Number(props.stats.total_enrollments ?? 0)
    if (!total) return 'Año'
    return `${Math.round((enrolled / total) * 1000) / 10}%`
})

// Tarjetas Admin (mismos datos, diseño institucional)
const adminCards = computed(() => [
    {
        title: 'Estudiantes Activos',
        value: props.stats.total_students ?? 0,
        icon: 'cap',
        badge: isCoordinatorOnly.value ? 'Año' : 'Total',
        badgeClass: 'bg-[var(--inst-primary-soft)] text-inst',
        iconClass: 'kpi-icon-primary',
        cardAccent: '',
        footerColor: 'text-inst',
        subtitle: isCoordinatorOnly.value ? (props.stats.coordinated_levels_label || 'Año asignado') : 'Matrícula general',
    },
    {
        title: 'Inscritos en Año',
        value: props.stats.total_enrollments ?? 0,
        icon: 'enroll',
        badge: enrollmentRate.value,
        badgeClass: 'bg-[var(--status-success-soft)] text-[var(--status-success-text)]',
        iconClass: 'kpi-icon-success',
        cardAccent: 'card-kpi-success',
        footerColor: 'text-[var(--status-success-text)]',
        subtitle: isCoordinatorOnly.value ? 'Matrícula del año' : 'Año activo',
    },
    {
        title: 'Año Escolar',
        value: props.stats.school_year ?? '—',
        icon: 'calendar',
        badge: 'Vigente',
        badgeClass: 'bg-[var(--status-warning-soft)] text-[var(--status-warning-text)]',
        iconClass: 'kpi-icon-warning',
        cardAccent: 'card-kpi-warning',
        footerColor: 'text-[var(--status-warning-text)]',
        subtitle: 'Período en curso',
    },
    {
        title: 'Lapsos Abiertos',
        value: props.stats.open_lapses ?? 0,
        icon: 'lapses',
        badge: 'Activo',
        badgeClass: 'bg-[var(--inst-primary-soft)] text-inst',
        iconClass: 'kpi-icon-primary',
        cardAccent: '',
        footerColor: 'text-inst',
        subtitle: 'Disponibles para carga',
    },
])

// Tarjetas Docente
const teacherCards = computed(() => [
    {
        title: 'Mis Secciones',
        value: props.teacherStats.total_sections ?? 0,
        faIcon: 'fas fa-users',
        badge: 'Activas',
        badgeClass: 'bg-[var(--inst-primary-soft)] text-inst',
        iconClass: 'kpi-icon-primary',
        cardAccent: '',
        subtitle: 'Secciones asignadas',
    },
    {
        title: 'Mis Asignaturas',
        value: props.teacherStats.total_subjects ?? 0,
        faIcon: 'fas fa-book',
        badge: 'Carga',
        badgeClass: 'bg-[var(--status-success-soft)] text-[var(--status-success-text)]',
        iconClass: 'kpi-icon-success',
        cardAccent: 'card-kpi-success',
        subtitle: 'Carga académica',
    },
    {
        title: 'Alumnos a Cargo',
        value: props.teacherStats.total_students_reach ?? 0,
        faIcon: 'fas fa-user-graduate',
        badge: 'Total',
        badgeClass: 'bg-[var(--status-warning-soft)] text-[var(--status-warning-text)]',
        iconClass: 'kpi-icon-warning',
        cardAccent: 'card-kpi-warning',
        subtitle: 'Total estudiantes',
    },
    {
        title: 'Lapso Activo',
        value: props.teacherStats.open_lapse_name ?? '—',
        faIcon: 'fas fa-clock',
        badge: 'Vigente',
        badgeClass: 'bg-[var(--inst-primary-soft)] text-inst',
        iconClass: 'kpi-icon-primary',
        cardAccent: '',
        subtitle: 'Período de evaluación',
    },
])

// Tarjetas Secretaría / Otros
const secretaryCards = computed(() => [
    {
        title: 'Estudiantes Activos',
        value: props.stats.total_students ?? 0,
        faIcon: 'fas fa-user-graduate',
        badge: 'Total',
        badgeClass: 'bg-[var(--inst-primary-soft)] text-inst',
        iconClass: 'kpi-icon-primary',
        cardAccent: '',
        subtitle: 'Matrícula general',
    },
    {
        title: 'Inscripciones Activas',
        value: props.stats.total_enrollments ?? 0,
        faIcon: 'fas fa-id-card',
        badge: 'Activas',
        badgeClass: 'bg-[var(--status-success-soft)] text-[var(--status-success-text)]',
        iconClass: 'kpi-icon-success',
        cardAccent: 'card-kpi-success',
        subtitle: 'Período en curso',
    },
    {
        title: 'Materias Pendientes',
        value: props.secretaryStats.pending_debts ?? 0,
        faIcon: 'fas fa-exclamation-circle',
        badge: 'Revisión',
        badgeClass: 'bg-[var(--status-warning-soft)] text-[var(--status-warning-text)]',
        iconClass: 'kpi-icon-warning',
        cardAccent: 'card-kpi-warning',
        subtitle: 'Estudiantes en revisión',
    },
    {
        title: 'Año Escolar',
        value: props.stats.school_year ?? '—',
        faIcon: 'fas fa-calendar-alt',
        badge: 'Vigente',
        badgeClass: 'bg-[var(--inst-primary-soft)] text-inst',
        iconClass: 'kpi-icon-primary',
        cardAccent: '',
        subtitle: 'Período activo',
    },
])
</script>
