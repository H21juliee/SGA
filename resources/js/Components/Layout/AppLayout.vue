<template>
    <div class="min-h-screen flex bg-[var(--ui-bg-main)] text-[var(--text-primary)] font-sans antialiased">
        <!-- Sidebar (Escritorio / Tablet) -->
        <aside
            id="sidebar"
            class="hidden md:flex md:sticky md:top-0 md:h-screen bg-[var(--ui-bg-surface)] border-r border-[var(--ui-border)] flex-col justify-between shrink-0 transition-[width] duration-250 ease-out z-30"
            :class="isSidebarCollapsed ? 'w-[76px] sidebar-collapsed' : 'w-64'"
        >
            <div class="flex flex-col min-h-0 flex-1">
                <!-- Logo Institucional + Botón Contraer/Expandir (identidad conservada) -->
                <div
                    class="px-5 pt-4 pb-3.5 flex items-center gap-2 shrink-0"
                    :class="isSidebarCollapsed ? 'justify-center px-3' : 'justify-between'"
                >
                    <Link
                        v-show="!isSidebarCollapsed"
                        href="/dashboard"
                        class="flex items-center gap-3 min-w-0"
                    >
                        <template v-if="$page.props.school?.logo_path">
                            <div class="w-9 h-9 flex items-center justify-center shrink-0">
                                <img
                                    :src="'/storage/' + $page.props.school.logo_path"
                                    alt="Logo Plantel"
                                    class="w-full h-full object-contain"
                                />
                            </div>
                        </template>
                        <template v-else>
                            <LembraLogo size-class="w-9 h-9 shrink-0" />
                        </template>
                        <div class="min-w-0">
                            <div class="font-extrabold text-main text-base leading-none tracking-tight">LEMBRA</div>
                            <div class="text-[10px] font-semibold text-muted tracking-wider uppercase mt-1 truncate">
                                Registro y Control Académico
                            </div>
                        </div>
                    </Link>

                    <button
                        type="button"
                        @click="toggleSidebarCollapse"
                        :title="isSidebarCollapsed ? 'Expandir menú' : 'Contraer menú'"
                        class="hidden lg:inline-flex w-8 h-8 rounded-lg border border-[var(--ui-border)] bg-[var(--ui-bg-subtle)] text-muted hover:text-inst hover:border-[#003399]/30 dark:hover:border-[#7BA8FF]/40 items-center justify-center transition shrink-0 cursor-pointer"
                    >
                        <svg
                            class="w-4 h-4 transition-transform duration-200"
                            :class="isSidebarCollapsed ? 'rotate-180' : ''"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            viewBox="0 0 24 24"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 19l-7-7 7-7m8 14l-7-7 7-7" />
                        </svg>
                    </button>
                </div>

                <!-- Menú de navegación por secciones -->
                <nav v-if="!needsCoordinatorAssignment" class="flex-1 overflow-y-auto custom-scrollbar px-3.5 space-y-4 text-[13.5px] font-medium mt-2 pb-4">
                    <div v-for="section in navigationSections" :key="section.label">
                        <div
                            v-show="!isSidebarCollapsed"
                            class="px-3 mb-1 text-[10px] font-bold uppercase tracking-widest text-[var(--text-secondary)]/70"
                        >
                            {{ section.label }}
                        </div>

                        <div class="space-y-0.5">
                            <template v-for="item in section.items" :key="item.name">
                                <!-- Enlace directo -->
                                <Link
                                    v-if="!item.children"
                                    :href="item.href"
                                    :title="item.name"
                                    class="flex items-center gap-3 py-2 rounded-xl transition-all"
                                    :class="[
                                        isSidebarCollapsed ? 'justify-center px-3' : 'px-3.5',
                                        isStandardActive(item) ? 'nav-active' : 'nav-item'
                                    ]"
                                >
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                        <path
                                            v-for="(d, idx) in getIconPaths(item.icon)"
                                            :key="idx"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            :d="d"
                                        />
                                    </svg>
                                    <span v-show="!isSidebarCollapsed" class="truncate">{{ item.name }}</span>
                                </Link>

                                <!-- Menú desplegable -->
                                <div v-else class="space-y-0.5">
                                    <button
                                        type="button"
                                        @click="handleParentClick(item)"
                                        :title="item.name"
                                        class="w-full flex items-center py-2 rounded-xl transition-all cursor-pointer"
                                        :class="[
                                            isSidebarCollapsed ? 'justify-center px-3' : 'justify-between px-3.5',
                                            isParentActive(item) ? 'nav-active' : 'nav-item'
                                        ]"
                                    >
                                        <span class="flex items-center gap-3 min-w-0">
                                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                                <path
                                                    v-for="(d, idx) in getIconPaths(item.icon)"
                                                    :key="idx"
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    :d="d"
                                                />
                                            </svg>
                                            <span v-show="!isSidebarCollapsed" class="truncate">{{ item.name }}</span>
                                        </span>
                                        <svg
                                            v-show="!isSidebarCollapsed"
                                            class="w-3.5 h-3.5 opacity-60 transition-transform duration-200 shrink-0"
                                            :class="openMenu === item.name ? 'rotate-180' : ''"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="2"
                                            viewBox="0 0 24 24"
                                        >
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6" />
                                        </svg>
                                    </button>

                                    <div
                                        class="grid transition-[grid-template-rows,opacity] duration-250 ease-out"
                                        :class="openMenu === item.name && !isSidebarCollapsed ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0 pointer-events-none'"
                                    >
                                        <div class="overflow-hidden">
                                            <div class="ml-5 pl-3.5 border-l border-[var(--ui-border)] space-y-0.5 py-1">
                                                <Link
                                                    v-for="child in item.children"
                                                    :key="child.name"
                                                    :href="child.href"
                                                    class="block px-3 py-1.5 rounded-lg text-[12.5px] font-medium transition-colors"
                                                    :class="isChildActive(child, item)
                                                        ? 'text-inst bg-[var(--inst-primary-soft)] font-bold'
                                                        : 'text-muted hover:text-main hover:bg-[var(--ui-bg-subtle)]'"
                                                >
                                                    {{ child.name }}
                                                </Link>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </nav>
            </div>

            <!-- Pie del Sidebar: Cerrar sesión rápido -->
            <div class="p-3.5 border-t border-[var(--ui-border-subtle)] shrink-0">
                <button
                    type="button"
                    @click="logout"
                    title="Cerrar Sesión"
                    class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-xl text-xs font-semibold text-muted hover:text-[#DC3545] dark:hover:text-[#F87171] hover:bg-[#DC3545]/10 transition cursor-pointer"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9" />
                    </svg>
                    <span v-show="!isSidebarCollapsed">Cerrar Sesión</span>
                </button>
            </div>
        </aside>

        <!-- Contenido Principal -->
        <div class="flex-1 min-w-0 flex flex-col pt-4 px-4 pb-28 sm:px-5 md:pb-6 lg:pt-3 lg:px-7">
            <!-- Barra Principal Integrada -->
            <header class="card-modern rounded-2xl overflow-hidden mb-4 sm:mb-5">
                <div class="px-3.5 py-2.5 sm:px-5 sm:py-3 flex items-center justify-between gap-2 sm:gap-4">
                    <!-- Izquierda: Indicador institucional + Título de vista -->
                    <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                        <div class="w-1 sm:w-1.5 h-7 sm:h-8 rounded-full bg-[#003399] dark:bg-[#3B76F6] shrink-0"></div>
                        <div class="min-w-0">
                            <h1 class="text-sm sm:text-base font-bold text-main leading-tight truncate">
                                {{ title || 'LEMBRA' }}
                            </h1>
                            <p class="text-[11px] sm:text-xs text-muted mt-0.5 truncate">
                                {{ subtitle || 'Registro y Control Académico' }}
                            </p>
                        </div>
                    </div>

                    <!-- Derecha: Año Activo + Online + Selector Tema + Usuario Logueado -->
                    <div class="flex items-center gap-1.5 sm:gap-2.5 shrink-0">
                        <div
                            v-if="$page.props.activeYear"
                            class="hidden md:flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] text-xs font-medium text-muted"
                        >
                            <svg class="w-3.5 h-3.5 text-inst" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <rect x="3" y="4" width="18" height="18" rx="2" />
                                <path d="M16 2v4M8 2v4M3 10h18" />
                            </svg>
                            <span>Año: <strong class="text-main">{{ $page.props.activeYear.name }}</strong></span>
                        </div>

                        <!-- Estado del sistema: Online -->
                        <div
                            class="px-2 sm:px-3 py-1 sm:py-1.5 rounded-full bg-[var(--status-success-soft)] text-[var(--status-success-text)] border border-[#28A745]/25 flex items-center gap-1 sm:gap-1.5 text-[10px] sm:text-[11px] font-bold tracking-wide uppercase"
                        >
                            <span class="relative flex h-1.5 w-1.5 sm:h-2 sm:w-2">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#28A745] opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-1.5 w-1.5 sm:h-2 sm:w-2 bg-[#28A745]"></span>
                            </span>
                            <span>Online</span>
                        </div>

                        <!-- Selector Modo Claro / Oscuro -->
                        <button
                            type="button"
                            @click="toggleTheme"
                            :title="theme === 'dark' ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro'"
                            class="w-8 h-8 rounded-xl bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] text-muted hover:text-inst hover:border-[#003399]/30 dark:hover:border-[#7BA8FF]/40 flex items-center justify-center transition cursor-pointer"
                        >
                            <!-- Sol (visible en oscuro) -->
                            <svg v-if="theme === 'dark'" class="w-4 h-4 text-[#FFD43B]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <circle cx="12" cy="12" r="4" />
                                <path stroke-linecap="round" d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41" />
                            </svg>
                            <!-- Luna (visible en claro) -->
                            <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z" />
                            </svg>
                        </button>

                        <!-- Logotipo del sistema en móvil -->
                        <img
                            v-if="$page.props.school?.logo_path"
                            :src="'/storage/' + $page.props.school.logo_path"
                            alt="LEMBRA"
                            class="md:hidden w-8 h-8 object-contain shrink-0"
                        />
                        <LembraLogo v-else size-class="md:hidden w-8 h-8 shrink-0" />

                        <!-- Usuario Logueado (solo escritorio) -->
                        <div
                            :title="`${user?.name ?? ''} (${roles[0] ?? 'Usuario'})`"
                            class="hidden md:flex items-center gap-2 pl-2 pr-3 py-1 rounded-full bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)]"
                        >
                            <div class="w-7 h-7 rounded-full btn-inst text-xs font-bold flex items-center justify-center shrink-0">
                                {{ user?.name?.charAt(0)?.toUpperCase() ?? '?' }}
                            </div>
                            <div class="leading-tight max-w-[140px]">
                                <div class="text-xs font-bold text-main truncate">{{ user?.name }}</div>
                                <div class="text-[10px] font-semibold text-muted uppercase tracking-wider truncate">
                                    {{ roles[0] ?? '' }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Cintillo tricolor institucional con 8 estrellas -->
                <div class="tricolor-ribbon">
                    <span></span>
                    <span>
                        <i class="tricolor-star"></i>
                        <i class="tricolor-star"></i>
                        <i class="tricolor-star"></i>
                        <i class="tricolor-star"></i>
                        <i class="tricolor-star"></i>
                        <i class="tricolor-star"></i>
                        <i class="tricolor-star"></i>
                        <i class="tricolor-star"></i>
                    </span>
                    <span></span>
                </div>
            </header>

            <!-- Contenido de la Vista -->
            <main class="flex-1">
                <div v-if="needsCoordinatorAssignment" class="min-h-[70vh] flex items-center justify-center p-4">
                    <div class="card-modern rounded-3xl max-w-lg w-full p-8 text-center space-y-5 border border-[var(--ui-border)]">
                        <div class="w-16 h-16 mx-auto rounded-2xl bg-[var(--status-warning-soft)] text-[var(--status-warning-text)] flex items-center justify-center text-2xl border border-[#FFC107]/25">
                            <i class="fas fa-user-clock"></i>
                        </div>
                        <div class="space-y-2">
                            <h2 class="text-xl font-extrabold text-main">Asignación de Año Pendiente</h2>
                            <p class="text-sm text-muted font-medium leading-relaxed">
                                Tu cuenta tiene el perfil de <strong class="text-main">Coordinador de Año</strong>, pero aún no tienes un año académico asignado para el período escolar activo.
                            </p>
                            <p class="text-xs text-muted leading-relaxed">
                                Solicita a <strong>Dirección</strong> o <strong>Control de Estudios</strong> que te asigne como coordinador en el módulo de <em>Planificación → Años y Secciones</em>. Una vez asignado, recarga esta página para comenzar a operar.
                            </p>
                        </div>
                        <div class="pt-2 flex flex-col sm:flex-row items-center justify-center gap-3">
                            <button
                                type="button"
                                @click="router.reload()"
                                class="w-full sm:w-auto px-5 py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider btn-inst flex items-center justify-center gap-2 cursor-pointer"
                            >
                                <i class="fas fa-sync-alt"></i>
                                Verificar Asignación
                            </button>
                            <button
                                type="button"
                                @click="logout"
                                class="w-full sm:w-auto px-5 py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider bg-[#DC3545]/10 text-[#DC3545] dark:text-[#F87171] hover:bg-[#DC3545]/20 transition flex items-center justify-center gap-2 cursor-pointer"
                            >
                                <i class="fas fa-sign-out-alt"></i>
                                Cerrar Sesión
                            </button>
                        </div>
                    </div>
                </div>
                <slot v-else />
            </main>
        </div>

        <!-- BOTÓN FLOTANTE DE ACCIÓN RÁPIDA (Solo móvil — oculto temporalmente) -->
        <Link
            v-if="false && mobileQuickAction"
            :href="mobileQuickAction.href"
            :title="mobileQuickAction.title"
            class="md:hidden fixed bottom-20 right-4 w-12 h-12 btn-inst rounded-full flex items-center justify-center z-40 active:scale-95 transition-transform"
        >
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14" />
            </svg>
        </Link>

        <!-- NAVEGACIÓN INFERIOR MÓVIL (Dock fijo sólido) -->
        <nav v-if="!needsCoordinatorAssignment" class="md:hidden fixed bottom-0 left-0 right-0 mobile-dock-nav px-3 py-2 z-40 flex justify-around items-center">
            <Link
                href="/dashboard"
                class="mobile-tab flex flex-col items-center justify-center gap-0.5 py-1.5 px-3 w-16"
                :class="isDashboardActive ? 'mobile-tab-active' : 'text-muted hover:text-main'"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" :stroke-width="isDashboardActive ? 2.2 : 1.9" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z" />
                </svg>
                <span class="text-[10px]" :class="isDashboardActive ? 'font-bold' : 'font-medium'">Inicio</span>
            </Link>

            <Link
                v-if="can('students.view')"
                href="/admin/students"
                class="mobile-tab flex flex-col items-center justify-center gap-0.5 py-1.5 px-3 w-16"
                :class="isStudentsMobileActive ? 'mobile-tab-active' : 'text-muted hover:text-main'"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" :stroke-width="isStudentsMobileActive ? 2.2 : 1.9" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8z" />
                </svg>
                <span class="text-[10px]" :class="isStudentsMobileActive ? 'font-bold' : 'font-medium'">Alumnos</span>
            </Link>

            <Link
                v-if="can('grades.view')"
                href="/grades"
                class="mobile-tab flex flex-col items-center justify-center gap-0.5 py-1.5 px-3 w-16"
                :class="isGradesMobileActive ? 'mobile-tab-active' : 'text-muted hover:text-main'"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" :stroke-width="isGradesMobileActive ? 2.2 : 1.9" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
                <span class="text-[10px]" :class="isGradesMobileActive ? 'font-bold' : 'font-medium'">Notas</span>
            </Link>

            <button
                type="button"
                @click="openMobileMenu"
                class="mobile-tab flex flex-col items-center justify-center gap-0.5 py-1.5 px-3 text-muted hover:text-inst w-16 cursor-pointer"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
                <span class="text-[10px] font-medium">Menú</span>
            </button>
        </nav>

        <!-- OVERLAY Y DRAWER DEL MENÚ MÓVIL -->
        <div
            v-if="isMobileMenuOpen"
            @click="closeMobileMenu"
            class="md:hidden fixed inset-0 bg-black/50 backdrop-blur-sm z-[60] transition-opacity"
        ></div>

        <div
            class="md:hidden fixed inset-y-0 right-0 w-4/5 max-w-[320px] bg-[var(--ui-bg-surface)] border-l border-[var(--ui-border)] shadow-2xl z-[70] transform transition-transform duration-300 flex flex-col rounded-l-3xl overflow-hidden"
            :class="isMobileMenuOpen ? 'translate-x-0' : 'translate-x-full'"
        >
            <!-- Header del Menú Móvil -->
            <div class="bg-[var(--ui-bg-surface)] shrink-0">
                <div class="p-5 flex justify-between items-center gap-2">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-full btn-inst text-sm font-bold flex items-center justify-center shrink-0">
                            {{ user?.name?.charAt(0)?.toUpperCase() ?? '?' }}
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-main truncate">{{ user?.name }}</p>
                            <p class="text-[11px] font-semibold text-muted uppercase tracking-wider truncate">
                                {{ roles[0] ?? '' }}
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="closeMobileMenu"
                        class="w-8 h-8 rounded-full bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] text-muted hover:text-main flex items-center justify-center transition shrink-0"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Cintillo tricolor institucional -->
                <div class="tricolor-ribbon">
                    <span></span>
                    <span>
                        <i class="tricolor-star"></i>
                        <i class="tricolor-star"></i>
                        <i class="tricolor-star"></i>
                        <i class="tricolor-star"></i>
                        <i class="tricolor-star"></i>
                        <i class="tricolor-star"></i>
                        <i class="tricolor-star"></i>
                        <i class="tricolor-star"></i>
                    </span>
                    <span></span>
                </div>
            </div>

            <!-- Contenido del Menú Móvil -->
            <div class="flex-1 overflow-y-auto p-5 space-y-6">
                <!-- Accesos rápidos en cuadrícula -->
                <section v-if="!needsCoordinatorAssignment && mobileQuickGrid.length > 0">
                    <h3 class="text-[11px] font-bold text-muted uppercase tracking-wider mb-3 flex items-center gap-2">
                        <span class="w-1.5 h-3.5 rounded-full bg-[#003399] dark:bg-[#3B76F6]"></span>
                        Gestión Académica
                    </h3>
                    <div class="grid grid-cols-2 gap-2.5">
                        <Link
                            v-for="card in mobileQuickGrid"
                            :key="card.name"
                            :href="card.href"
                            @click="closeMobileMenu"
                            class="bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] p-3 rounded-2xl flex flex-col items-center justify-center gap-2 text-center hover:border-[#003399]/30 dark:hover:border-[#7BA8FF]/40 transition"
                        >
                            <div
                                class="w-9 h-9 bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] rounded-xl flex items-center justify-center"
                                :class="card.colorClass ?? 'text-inst'"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path
                                        v-for="(d, idx) in getIconPaths(card.icon)"
                                        :key="idx"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        :d="d"
                                    />
                                </svg>
                            </div>
                            <span class="text-xs font-semibold text-main">{{ card.name }}</span>
                        </Link>
                    </div>
                </section>

                <!-- Secciones completas de navegación -->
                <template v-if="!needsCoordinatorAssignment">
                    <section v-for="section in navigationSections" :key="'mob-' + section.label">
                    <h3 class="text-[11px] font-bold text-muted uppercase tracking-wider mb-2 flex items-center gap-2">
                        <span class="w-1.5 h-3.5 rounded-full bg-[#003399] dark:bg-[#3B76F6]"></span>
                        {{ section.label }}
                    </h3>
                    <div class="space-y-1 text-sm font-medium text-muted">
                        <template v-for="item in section.items" :key="'mob-item-' + item.name">
                            <Link
                                v-if="!item.children"
                                :href="item.href"
                                @click="closeMobileMenu"
                                class="flex items-center gap-3 px-3 py-2 rounded-xl transition"
                                :class="isStandardActive(item) ? 'nav-active' : 'hover:bg-[var(--ui-bg-subtle)] hover:text-main'"
                            >
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                    <path
                                        v-for="(d, idx) in getIconPaths(item.icon)"
                                        :key="idx"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        :d="d"
                                    />
                                </svg>
                                <span>{{ item.name }}</span>
                            </Link>

                            <div v-else class="space-y-0.5">
                                <button
                                    type="button"
                                    @click="toggleMenu(item.name)"
                                    class="w-full flex items-center justify-between gap-3 px-3 py-2 rounded-xl transition"
                                    :class="isParentActive(item) ? 'text-inst font-bold bg-[var(--inst-primary-soft)]' : 'hover:bg-[var(--ui-bg-subtle)] hover:text-main'"
                                >
                                    <span class="flex items-center gap-3">
                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                            <path
                                                v-for="(d, idx) in getIconPaths(item.icon)"
                                                :key="idx"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                :d="d"
                                            />
                                        </svg>
                                        <span>{{ item.name }}</span>
                                    </span>
                                    <svg
                                        class="w-3.5 h-3.5 opacity-60 transition-transform duration-200"
                                        :class="openMenu === item.name ? 'rotate-180' : ''"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        viewBox="0 0 24 24"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6" />
                                    </svg>
                                </button>
                                <div
                                    class="grid transition-[grid-template-rows,opacity] duration-250 ease-out"
                                    :class="openMenu === item.name ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0 pointer-events-none'"
                                >
                                    <div class="overflow-hidden">
                                        <div class="ml-7 pl-3 border-l border-[var(--ui-border)] space-y-0.5 py-0.5">
                                            <Link
                                                v-for="child in item.children"
                                                :key="'mob-child-' + child.name"
                                                :href="child.href"
                                                @click="closeMobileMenu"
                                                class="block px-3 py-1.5 rounded-lg text-xs font-medium"
                                                :class="isChildActive(child, item) ? 'text-inst font-bold' : 'text-muted hover:text-main'"
                                            >
                                                {{ child.name }}
                                            </Link>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </section>
                </template>

                <section class="border-t border-[var(--ui-border)] pt-4">
                    <button
                        type="button"
                        @click="logout"
                        class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-[#DC3545]/10 text-[#DC3545] dark:text-[#F87171] transition text-sm font-semibold"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9" />
                        </svg>
                        <span>Cerrar Sesión</span>
                    </button>
                </section>
            </div>
        </div>

        <!-- PWA Install Banner -->
        <PwaInstallBanner />
    </div>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { usePage, router, Link } from '@inertiajs/vue3'
import Swal from 'sweetalert2'
import PwaInstallBanner from '@/Components/UI/PwaInstallBanner.vue'
import LembraLogo from '@/Components/UI/LembraLogo.vue'
import { useTheme } from '@/Composables/useTheme'

const page = usePage()
const user = computed(() => page.props.auth?.user)
const roles = computed(() => page.props.auth?.roles ?? [])

const Toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 3500,
    timerProgressBar: true,
    didOpen: (toast) => {
        toast.onmouseenter = Swal.stopTimer
        toast.onmouseleave = Swal.resumeTimer
    },
})

watch(
    () => page.props.flash,
    (nextFlash) => {
        if (!nextFlash) return
        if (nextFlash.success && !nextFlash.temp_credentials) {
            Toast.fire({ icon: 'success', title: nextFlash.success })
        }
        if (nextFlash.error) {
            Toast.fire({ icon: 'error', title: nextFlash.error })
        }
    },
    { immediate: true }
)

const { theme, toggleTheme } = useTheme()

defineProps({
    title: { type: String, default: '' },
    subtitle: { type: String, default: '' },
})

const isSidebarCollapsed = ref(false)
const isMobileMenuOpen = ref(false)
const openMenu = ref(null)
const needsCoordinatorAssignment = computed(() => Boolean(page.props.needs_coordinator_assignment))

onMounted(() => {
    try {
        isSidebarCollapsed.value = localStorage.getItem('sga-sidebar-collapsed') === '1'
    } catch {
        isSidebarCollapsed.value = false
    }
})

onUnmounted(() => {
    document.body.style.overflow = ''
})

function toggleSidebarCollapse() {
    isSidebarCollapsed.value = !isSidebarCollapsed.value
    try {
        localStorage.setItem('sga-sidebar-collapsed', isSidebarCollapsed.value ? '1' : '0')
    } catch {
        // Ignorar errores de almacenamiento
    }
}

function openMobileMenu() {
    isMobileMenuOpen.value = true
    document.body.style.overflow = 'hidden'
}

function closeMobileMenu() {
    isMobileMenuOpen.value = false
    document.body.style.overflow = ''
}

function can(permission) {
    if (roles.value.includes('SuperAdmin')) return true
    const perms = page.props.auth?.permissions ?? []
    return perms.includes(permission)
}

const navigationSections = computed(() => {
    const sections = [
        {
            label: 'Principal',
            items: [
                { name: 'Dashboard', href: '/dashboard', icon: 'dashboard', show: true },
                {
                    name: 'Estudiantes',
                    icon: 'students',
                    show: can('students.view') || can('students.create') || can('enrollments.view'),
                    children: [
                        { name: 'Directorio', href: '/admin/students', show: can('students.view') },
                        { name: 'Padres y Representantes', href: '/admin/guardians', show: can('students.view') },
                        { name: 'Nueva Inscripción', href: '/admin/students/create', show: can('students.create') },
                        { name: 'Matriculación', href: '/admin/enrollments', show: can('enrollments.view') },
                    ],
                },
                {
                    name: 'Asistencias',
                    icon: 'attendance',
                    show: can('attendance.view') || can('attendance.coordinate'),
                    children: [
                        { name: 'Pase de Lista', href: '/attendance', show: can('attendance.view') },
                        { name: 'Control', href: '/attendance/coordination', show: can('attendance.coordinate'), activePrefixes: can('attendance.view') ? [] : ['/attendance/history'] },
                    ],
                },
                {
                    name: 'Calificaciones',
                    icon: 'grades',
                    show: can('grades.view') || can('revisions.view') || can('council.view'),
                    children: [
                        { name: 'Notas', href: '/grades', show: can('grades.view') },
                        { name: 'Ajuste de Consejo', href: '/admin/council-adjustments', show: can('council.view') },
                        { name: 'Revisiones', href: '/revisions', show: can('revisions.view') },
                    ],
                },
            ],
        },
        {
            label: 'Académico',
            items: [
                {
                    name: 'Planificación',
                    icon: 'calendar',
                    show: can('school_years.view') || can('sections.view') || can('subjects.view') || can('subjects.manage') || can('pensum.manage') || can('academic_load.view') || can('creation_groups.view') || can('creation_groups.manage') || can('creation_groups.enroll') || can('creation_groups.delete'),
                    children: [
                        { name: 'Períodos Escolares', href: '/admin/school-years', show: can('school_years.view') },
                        { name: 'Años y Secciones', href: '/admin/sections', show: can('sections.manage') || can('sections.view') },
                        { name: 'Pensum y Materias', href: '/admin/pensum', show: can('subjects.manage') || can('subjects.view') || can('pensum.manage') },
                        { name: 'Carga Académica', href: '/admin/academic-loads', show: can('academic_load.view') },
                        { name: 'Grupos de Creación', href: '/admin/creation-groups', show: can('creation_groups.view') || can('creation_groups.manage') || can('creation_groups.enroll') || can('creation_groups.delete') },
                    ],
                },
                { name: 'Documentos PDF', href: '/reports', icon: 'reports', show: can('reports.boletines') || can('reports.sabanas') || can('reports.students_list') },
                {
                    name: 'Estadísticas',
                    href: '/analytics',
                    icon: 'analytics',
                    show: Boolean(page.props.statistics_module_enabled) && can('analytics.view'),
                },
            ],
        },
        {
            label: 'Sistema',
            items: [
                {
                    name: 'Importación',
                    icon: 'import',
                    show: can('students.import') || can('teachers.import'),
                    children: [
                        { name: 'Estudiantes', href: '/import/students', show: can('students.import') },
                        // Oculto temporalmente: se validará desde el pensum de estudio
                        { name: 'Materias', href: '/import/subjects', show: false },
                        { name: 'Docentes', href: '/import/teachers', show: can('teachers.import') },
                    ],
                },
                {
                    name: 'Administración',
                    icon: 'admin',
                    show: can('users.view') || can('roles.view') || can('audit.view'),
                    children: [
                        { name: 'Usuarios', href: '/admin/users', show: can('users.manage') || can('users.view') },
                        { name: 'Roles y Permisos', href: '/admin/roles', show: can('roles.manage') || can('roles.view') },
                        { name: 'Auditoría', href: '/admin/audit', show: can('audit.view') },
                    ],
                },
                {
                    name: 'Configuración',
                    icon: 'settings',
                    show: can('settings.manage'),
                    children: [
                        { name: 'Plantel', href: '/admin/settings', show: can('settings.manage') },
                        { name: 'Comunidades y Sectores', href: '/admin/communities', show: can('settings.manage') },
                    ],
                },
            ],
        },
    ]

    return sections
        .map((section) => ({
            ...section,
            items: section.items
                .map((item) => {
                    if (item.children) {
                        const visibleChildren = item.children.filter((c) => c.show)
                        return visibleChildren.length > 0 ? { ...item, children: visibleChildren } : null
                    }
                    return item.show ? item : null
                })
                .filter(Boolean),
        }))
        .filter((section) => section.items.length > 0)
})

const allNavigationItems = computed(() =>
    navigationSections.value.flatMap((section) => section.items)
)

const mobileQuickAction = computed(() => {
    if (can('students.create')) {
        return { href: '/admin/students/create', title: 'Nueva Inscripción' }
    }
    if (can('grades.view')) {
        return { href: '/grades', title: 'Calificaciones' }
    }
    if (can('attendance.coordinate')) {
        return { href: '/attendance/coordination', title: 'Control de Asistencias' }
    }
    if (can('attendance.view')) {
        return { href: '/attendance', title: 'Pase de Asistencia' }
    }
    return null
})

const mobileQuickGrid = computed(() => {
    return [
        { name: 'Estudiantes', href: '/admin/students', icon: 'students', show: can('students.view') },
        { name: 'Calificaciones', href: '/grades', icon: 'grades', show: can('grades.view') },
        {
            name: 'Asistencia',
            href: can('attendance.coordinate') && !can('attendance.view') ? '/attendance/coordination' : '/attendance',
            icon: 'attendance',
            show: can('attendance.view') || can('attendance.coordinate'),
            colorClass: 'text-[var(--status-success-text)]',
        },
        { name: 'Documentos PDF', href: '/reports', icon: 'reports', show: can('reports.view') || can('reports.sabanas') || can('reports.students_list') || can('reports.boletines') || can('reports.generate') },
    ].filter((item) => item.show)
})

function getIconPaths(name) {
    const icons = {
        dashboard: ['M4 4h6v6H4z', 'M14 4h6v6h-6z', 'M4 14h6v6H4z', 'M14 14h6v6h-6z'],
        students: ['M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2', 'M9 11a4 4 0 100-8 4 4 0 000 8z'],
        attendance: ['M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
        grades: ['M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2', 'M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'],
        calendar: ['M5 4h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V6a2 2 0 012-2z', 'M16 2v4M8 2v4M3 10h18'],
        reports: ['M18 20V10M12 20V4M6 20v-6'],
        analytics: ['M3 3v18h18', 'M7 16l4-4 4 4 5-6'],
        import: ['M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1', 'M16 8l-4-4-4 4', 'M12 4v12'],
        admin: ['M12 4.354a4 4 0 110 5.292', 'M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197'],
        settings: [
            'M12 15a3 3 0 100-6 3 3 0 000 6z',
            'M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83-2.83l.06-.06a1.65 1.65 0 00.33-1.82 1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 012.83-2.83l.06.06a1.65 1.65 0 001.82.33H9a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 2.83l-.06.06a1.65 1.65 0 00-.33 1.82V9a1.65 1.65 0 001.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z',
        ],
    }
    return icons[name] || ['M12 12m-3 0a3 3 0 106 0 3 3 0 10-6 0']
}

function getCurrentPath() {
    return page.url.split('?')[0].split('#')[0]
}

const isDashboardActive = computed(() => {
    const current = getCurrentPath()
    return current === '/' || current === '/dashboard'
})

const isStudentsMobileActive = computed(() => {
    const current = getCurrentPath()
    return current.startsWith('/admin/students') || current.startsWith('/admin/enrollments')
})

const isGradesMobileActive = computed(() => {
    const current = getCurrentPath()
    return current.startsWith('/grades') || current.startsWith('/revisions')
})

function isStandardActive(item) {
    const current = getCurrentPath()
    if (item.href === '/dashboard' && (current === '/' || current === '/dashboard')) {
        return true
    }
    return current === item.href || current.startsWith(item.href + '/')
}

function isChildActive(child, parentItem) {
    if (child.show === false) {
        return false
    }
    const current = getCurrentPath()
    if (current === child.href) {
        return true
    }
    if (child.activePrefixes?.some((prefix) => current === prefix || current.startsWith(prefix + '/'))) {
        return true
    }
    if (current.startsWith(child.href + '/')) {
        const hasMoreSpecificSibling = parentItem.children?.some(
            (sibling) =>
                sibling.show !== false &&
                sibling.href !== child.href &&
                sibling.href.length > child.href.length &&
                (current === sibling.href || current.startsWith(sibling.href + '/'))
        )
        return !hasMoreSpecificSibling
    }
    return false
}

function isParentActive(item) {
    if (!item.children) {
        return isStandardActive(item)
    }
    return item.children.some((child) => isChildActive(child, item))
}

watch(
    () => page.url,
    () => {
        closeMobileMenu()
        const parentItem = allNavigationItems.value.find((item) => item.children && isParentActive(item))
        if (parentItem) {
            openMenu.value = parentItem.name
        }
    },
    { immediate: true }
)

function handleParentClick(item) {
    if (isSidebarCollapsed.value) {
        isSidebarCollapsed.value = false
        openMenu.value = item.name
        return
    }
    toggleMenu(item.name)
}

function toggleMenu(name) {
    openMenu.value = openMenu.value === name ? null : name
}

function logout() {
    const isDark = theme.value === 'dark'
    Swal.fire({
        title: '¿Cerrar Sesión?',
        text: '¿Está seguro de que desea salir del sistema?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Sí, salir',
        cancelButtonText: 'Cancelar',
        background: isDark ? '#26292E' : '#FFFFFF',
        color: isDark ? '#E8EAED' : '#212529',
        buttonsStyling: false,
        customClass: {
            popup: 'rounded-2xl border border-[var(--ui-border)] shadow-2xl p-6',
            title: 'text-xl font-extrabold text-main',
            htmlContainer: 'text-muted font-medium text-sm mt-2',
            confirmButton: 'px-5 py-2.5 bg-[#DC3545] text-white text-xs font-bold uppercase tracking-wider rounded-xl hover:opacity-90 transition mx-1.5 cursor-pointer',
            cancelButton: 'px-5 py-2.5 bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] text-main text-xs font-bold uppercase tracking-wider rounded-xl hover:opacity-80 transition mx-1.5 cursor-pointer',
        },
    }).then((result) => {
        if (result.isConfirmed) {
            router.post('/logout')
        }
    })
}
</script>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
    width: 4px;
}
.custom-scrollbar::-webkit-scrollbar-track {
    background: transparent;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
    background: var(--ui-border);
    border-radius: 10px;
}
</style>
