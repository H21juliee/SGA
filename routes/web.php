<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordSetupController;
use App\Http\Controllers\Auth\PasswordRecoveryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GradeController;
use App\Http\Controllers\RevisionController;
use App\Http\Controllers\Admin\AuditController;
use App\Http\Controllers\Admin\SchoolSettingController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\CouncilAdjustmentController;
use App\Http\Controllers\Import\ImportController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas de Autenticación
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);

    // Password Recovery (no auth needed)
    Route::get('/password/recover', [PasswordRecoveryController::class, 'show'])->name('password.recover');
    Route::post('/password/recover/find', [PasswordRecoveryController::class, 'findUser'])->name('password.recover.find');
    Route::post('/password/recover/reset', [PasswordRecoveryController::class, 'verifyAndReset'])->name('password.recover.reset');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// Password Setup (first login - auth required but NO password.changed middleware)
Route::middleware('auth')->group(function () {
    Route::get('/password/setup', [PasswordSetupController::class, 'show'])->name('password.setup');
    Route::post('/password/setup', [PasswordSetupController::class, 'store']);
});

/*
|--------------------------------------------------------------------------
| Rutas Protegidas
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'password.changed'])->group(function () {
    // Dashboard
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/dashboard', DashboardController::class);

    // Notas
    Route::prefix('grades')->name('grades.')->middleware(['permission:grades.view'])->group(function () {
        Route::get('/', [GradeController::class, 'index'])->name('index');
        Route::get('/creation-group/{creationGroup}/{lapse}', [GradeController::class, 'creationGroupDatagrid'])->name('creation-group.datagrid');
        Route::get('/{section}/{subject}/{lapse}', [GradeController::class, 'datagrid'])->name('datagrid');
        Route::patch('/', [GradeController::class, 'update'])->name('update')->middleware('permission:grades.edit');
        Route::post('/batch', [GradeController::class, 'batchUpdate'])->name('batch')->middleware('permission:grades.edit');
    });

    // Revisiones
    Route::prefix('revisions')->name('revisions.')->middleware(['permission:revisions.view'])->group(function () {
        Route::get('/', [RevisionController::class, 'index'])->name('index');
        Route::get('/{section}/{subject}', [RevisionController::class, 'datagrid'])->name('datagrid');
        Route::patch('/', [RevisionController::class, 'update'])->name('update')->middleware('permission:revisions.edit');
        Route::post('/batch', [RevisionController::class, 'batchUpdate'])->name('batch')->middleware('permission:revisions.edit');
    });

    // Asistencia
    Route::prefix('attendance')->name('attendance.')->group(function () {
        Route::middleware(['permission:attendance.coordinate'])->group(function () {
            Route::get('/coordination', [AttendanceController::class, 'coordination'])->name('coordination');
            Route::get('/coordination/subject-detail', [AttendanceController::class, 'coordinationSubjectDetail'])->name('coordination.subject-detail');
        });

        Route::delete('/lock', [AttendanceController::class, 'unlock'])->name('unlock')->middleware('permission:attendance.unlock');

        Route::patch('/history-adjust', [AttendanceController::class, 'adjustFromHistory'])
            ->name('history-adjust')
            ->middleware('permission:attendance.unlock');

        Route::get('/history/{section}/{subject}/{lapse}', [AttendanceController::class, 'history'])
            ->name('history')
            ->middleware('permission:attendance.view|attendance.coordinate');

        Route::middleware(['permission:attendance.view'])->group(function () {
            Route::get('/', [AttendanceController::class, 'index'])->name('index');
            Route::get('/{section}', [AttendanceController::class, 'datagrid'])->name('datagrid');
            Route::patch('/', [AttendanceController::class, 'update'])->name('update')->middleware('permission:attendance.manage');
            Route::post('/batch', [AttendanceController::class, 'batchUpdate'])->name('batch')->middleware('permission:attendance.manage');
            Route::post('/lock', [AttendanceController::class, 'lock'])->name('lock')->middleware('permission:attendance.manage');
        });
    });

    // Documentos PDF (Boletas, Sábanas y Nóminas)
    Route::prefix('reports')->name('reports.')->middleware(['permission:reports.boletines|reports.sabanas|reports.students_list'])->group(function () {
        Route::get('/', [\App\Http\Controllers\ReportController::class, 'index'])->name('index');
        Route::get('/download/{enrollment}', [\App\Http\Controllers\ReportController::class, 'downloadReportCard'])->name('download');
        Route::get('/download-batch/{section}', [\App\Http\Controllers\ReportController::class, 'downloadBatchReportCards'])->name('download-batch');
        Route::get('/print-students/{year}/{section}', [\App\Http\Controllers\ReportController::class, 'printStudents'])->name('students.print');
        Route::get('/print-sabana/{section}/{lapse}', [\App\Http\Controllers\ReportController::class, 'printSabana'])->name('sabana.print');
    });

    // Estadísticas y Dashboard Analítico (Configurable vía STATISTICS_MODULE_ENABLED)
    Route::prefix('analytics')->name('analytics.')->middleware(['statistics.enabled', 'permission:analytics.view'])->group(function () {
        Route::get('/', [\App\Http\Controllers\AnalyticsController::class, 'index'])->name('index');
        Route::get('/export/excel', [\App\Http\Controllers\AnalyticsController::class, 'exportExcel'])->name('export.excel')->middleware('permission:analytics.export');
        Route::get('/export/pdf', [\App\Http\Controllers\AnalyticsController::class, 'exportPdf'])->name('export.pdf')->middleware('permission:analytics.export');
    });

    // Módulo de Administración (Solo roles autorizados)
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::resource('users', \App\Http\Controllers\Admin\UserController::class)->except(['create', 'edit']);
        Route::post('users/{user}/reset-password', [\App\Http\Controllers\Admin\UserController::class, 'resetPassword'])->name('users.reset-password');
        Route::post('users/{user}/transfer-superadmin', [\App\Http\Controllers\Admin\UserController::class, 'transferSuperAdmin'])->name('users.transfer-superadmin');
        Route::get('guardians', [\App\Http\Controllers\GuardianController::class, 'index'])->name('guardians.index');
        Route::get('guardians/search', [\App\Http\Controllers\GuardianController::class, 'search'])->name('guardians.search');
        Route::post('guardians', [\App\Http\Controllers\GuardianController::class, 'store'])->name('guardians.store');
        Route::get('guardians/{guardian}', [\App\Http\Controllers\GuardianController::class, 'show'])->name('guardians.show');
        Route::put('guardians/{guardian}', [\App\Http\Controllers\GuardianController::class, 'update'])->name('guardians.update');
        Route::get('geo/states', [\App\Http\Controllers\GeoController::class, 'states'])->name('geo.states');
        Route::get('geo/states/{state}/municipalities', [\App\Http\Controllers\GeoController::class, 'municipalities'])->name('geo.municipalities');
        Route::get('geo/municipalities/{municipality}/parishes', [\App\Http\Controllers\GeoController::class, 'parishes'])->name('geo.parishes');
        Route::get('geo/parishes/{parish}', [\App\Http\Controllers\GeoController::class, 'parish'])->name('geo.parish');
        Route::get('students/check-cedula', [\App\Http\Controllers\Admin\StudentController::class, 'checkCedula'])->name('students.check-cedula');
        Route::get('students/{student}/ficha-pdf', [\App\Http\Controllers\Admin\StudentController::class, 'downloadFicha'])->name('students.ficha-pdf');
        Route::resource('students', \App\Http\Controllers\Admin\StudentController::class)->except(['edit']);
        Route::resource('school-years', \App\Http\Controllers\Admin\SchoolYearController::class)->except(['create', 'show', 'edit']);
        Route::post('school-years/{school_year}/toggle', [\App\Http\Controllers\Admin\SchoolYearController::class, 'toggleActive'])->name('school-years.toggle');
        Route::post('school-years/{school_year}/promote', [\App\Http\Controllers\Admin\SchoolYearController::class, 'closeAndPromote'])->name('school-years.promote');
        Route::post('lapses/{lapse}/toggle', [\App\Http\Controllers\Admin\SchoolYearController::class, 'toggleLapse'])->name('lapses.toggle');
        Route::resource('sections', \App\Http\Controllers\Admin\SectionController::class)->except(['create', 'show', 'edit']);
        Route::post('grade-levels/{gradeLevel}/coordinator', [\App\Http\Controllers\Admin\SectionController::class, 'assignCoordinator'])->name('grade-levels.coordinator');
        Route::get('subjects', fn () => redirect()->route('admin.pensum.index'))->name('subjects.index');
        Route::resource('subjects', \App\Http\Controllers\Admin\SubjectController::class)->only(['store', 'update', 'destroy']);
        Route::get('pensum', [\App\Http\Controllers\Admin\PensumController::class, 'index'])->name('pensum.index');
        Route::post('pensum/plans', [\App\Http\Controllers\Admin\PensumController::class, 'storePlan'])->name('pensum.plans.store');
        Route::patch('pensum/plans/{studyPlan}', [\App\Http\Controllers\Admin\PensumController::class, 'updatePlan'])->name('pensum.plans.update');
        Route::delete('pensum/plans/{studyPlan}', [\App\Http\Controllers\Admin\PensumController::class, 'destroyPlan'])->name('pensum.plans.destroy');
        Route::post('pensum/subjects', [\App\Http\Controllers\Admin\PensumController::class, 'storeSubject'])->name('pensum.subjects.store');
        Route::patch('pensum/subjects/{subject}', [\App\Http\Controllers\Admin\PensumController::class, 'updateSubject'])->name('pensum.subjects.update');
        Route::delete('pensum/subjects/{subject}', [\App\Http\Controllers\Admin\PensumController::class, 'destroySubject'])->name('pensum.subjects.destroy');
        Route::post('academic-loads/assign', [\App\Http\Controllers\Admin\AcademicLoadController::class, 'assign'])->name('academic-loads.assign');
        Route::post('academic-loads/assign-batch', [\App\Http\Controllers\Admin\AcademicLoadController::class, 'assignBatch'])->name('academic-loads.assign-batch');
        Route::resource('academic-loads', \App\Http\Controllers\Admin\AcademicLoadController::class)->except(['create', 'show', 'edit']);
        Route::get('creation-groups', [\App\Http\Controllers\Admin\CreationGroupController::class, 'index'])->name('creation-groups.index');
        Route::post('creation-groups', [\App\Http\Controllers\Admin\CreationGroupController::class, 'store'])->name('creation-groups.store');
        Route::patch('creation-groups/{creationGroup}', [\App\Http\Controllers\Admin\CreationGroupController::class, 'update'])->name('creation-groups.update');
        Route::delete('creation-groups/{creationGroup}', [\App\Http\Controllers\Admin\CreationGroupController::class, 'destroy'])->name('creation-groups.destroy');
        Route::put('creation-groups/{creationGroup}/enrollments', [\App\Http\Controllers\Admin\CreationGroupController::class, 'syncEnrollments'])->name('creation-groups.enrollments.sync');
        Route::patch('enrollments/students/{student}/guardian', [\App\Http\Controllers\Admin\EnrollmentController::class, 'assignGuardian'])->name('enrollments.assign-guardian');
        Route::post('enrollments/auto-preview', [\App\Http\Controllers\Admin\EnrollmentController::class, 'autoPreview'])->name('enrollments.auto-preview');
        Route::post('enrollments/auto-commit', [\App\Http\Controllers\Admin\EnrollmentController::class, 'autoCommit'])->name('enrollments.auto-commit');
        Route::resource('enrollments', \App\Http\Controllers\Admin\EnrollmentController::class)->except(['create', 'show', 'edit']);
        Route::patch('enrollments/{enrollment}/status', [\App\Http\Controllers\Admin\EnrollmentController::class, 'updateStatus'])->name('enrollments.status');
        Route::patch('enrollments/{enrollment}/transfer', [\App\Http\Controllers\Admin\EnrollmentController::class, 'transfer'])->name('enrollments.transfer');
        // Materias Pendientes
        Route::post('students/{student}/subject-debts', [\App\Http\Controllers\Admin\SubjectDebtController::class, 'store'])->name('subject-debts.store');
        Route::patch('subject-debts/{subjectDebt}', [\App\Http\Controllers\Admin\SubjectDebtController::class, 'update'])->name('subject-debts.update');
        Route::delete('subject-debts/{subjectDebt}', [\App\Http\Controllers\Admin\SubjectDebtController::class, 'destroy'])->name('subject-debts.destroy');
        // Configuración institucional
        Route::get('settings', [SchoolSettingController::class, 'index'])->name('settings.index');
        Route::put('settings', [SchoolSettingController::class, 'update'])->name('settings.update');
        Route::post('settings/logo', [SchoolSettingController::class, 'uploadLogo'])->name('settings.logo');

        // Catálogo de Comunidades y Sectores
        Route::get('communities', [\App\Http\Controllers\Admin\CommunityController::class, 'index'])->name('communities.index');
        Route::post('communities/quick', [\App\Http\Controllers\Admin\CommunityController::class, 'quickStore'])->name('communities.quick');
        Route::post('communities', [\App\Http\Controllers\Admin\CommunityController::class, 'store'])->name('communities.store');
        Route::put('communities/{community}', [\App\Http\Controllers\Admin\CommunityController::class, 'update'])->name('communities.update');
        Route::patch('communities/{community}/toggle', [\App\Http\Controllers\Admin\CommunityController::class, 'toggle'])->name('communities.toggle');

        // Roles y Permisos
        Route::resource('roles', RoleController::class)->except(['create', 'edit']);

        // Ajuste de Consejo
        Route::get('council-adjustments', [CouncilAdjustmentController::class, 'index'])->name('council-adjustments.index');
        Route::patch('council-adjustments', [CouncilAdjustmentController::class, 'update'])->name('council-adjustments.update');
        Route::post('council-adjustments/batch', [CouncilAdjustmentController::class, 'batchUpdate'])->name('council-adjustments.batch');

        // Auditoría y Trazabilidad
        Route::get('audit', [AuditController::class, 'index'])->name('audit.index');
    });

    // -----------------------------------------------------------------------
    // Importación de Datos — módulo independiente de Administración
    // -----------------------------------------------------------------------
    Route::prefix('import')->name('import.')->group(function () {
        // Estudiantes
        Route::get('students',  [ImportController::class, 'students'])->name('students');
        Route::post('students', [ImportController::class, 'importStudents'])->name('students.process');

        // Materias
        Route::get('subjects',  [ImportController::class, 'subjects'])->name('subjects');
        Route::post('subjects', [ImportController::class, 'importSubjects'])->name('subjects.process');

        // Docentes
        Route::get('teachers',  [ImportController::class, 'teachers'])->name('teachers');
        Route::post('teachers', [ImportController::class, 'importTeachers'])->name('teachers.process');
    });

    // Ruta oculta de documentación técnica (solo desarrolladores mediante clave en .env)
    Route::prefix('_dev/docs')->name('dev.docs.')->group(function () {
        Route::post('/unlock', [\App\Http\Controllers\Dev\DocumentationController::class, 'unlock'])->name('unlock');
        Route::post('/lock', [\App\Http\Controllers\Dev\DocumentationController::class, 'lock'])->name('lock');
        Route::post('/regenerate', [\App\Http\Controllers\Dev\DocumentationController::class, 'regenerate'])->name('regenerate');
        Route::get('/{section?}', [\App\Http\Controllers\Dev\DocumentationController::class, 'index'])->name('index');
    });
});
