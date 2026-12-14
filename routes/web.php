<?php

use App\Http\Controllers\ReportPrintController;
use App\Livewire\Admin\AcademicYearManager;
use App\Livewire\Admin\AttendanceMonitor;
use App\Livewire\Admin\ClassroomManager;
use App\Livewire\Admin\ExtracurricularMasterManager;
use App\Livewire\Admin\GradeCleanupManager;
use App\Livewire\Admin\GradeLevelCurriculum;
use App\Livewire\Admin\MajorManager;
use App\Livewire\Admin\PromotionManager;
use App\Livewire\Admin\SchoolProfileManager;
use App\Livewire\Admin\StudentManager;
use App\Livewire\Admin\StudentMutationManager;
use App\Livewire\Admin\SubjectManager;
use App\Livewire\Admin\TeacherManager;
use App\Livewire\Admin\TeachingAssignmentManager;
use App\Livewire\Auth\Login;
use App\Livewire\Dashboard;
use App\Livewire\Extracurricular\ExtracurricularManager;
use App\Livewire\Homeroom\AttendanceManager;
use App\Livewire\Homeroom\HomeroomGradeUpload;
use App\Livewire\Homeroom\StudentNonAcademicForm;
use App\Livewire\Homeroom\StudentReportList;
use App\Livewire\LeggerViewer;
use App\Livewire\Profile\ProfileEditor;
use App\Livewire\Teacher\GradeUploadManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => Auth::check() ? redirect()->route('dashboard') : redirect()->route('login'));

Route::middleware('guest')->group(function (): void {
    Route::get('/login', Login::class)->name('login');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    })->name('logout');

    Route::get('/dashboard', Dashboard::class)->name('dashboard');
    Route::get('/profil', ProfileEditor::class)->name('profile');

    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function (): void {
        Route::get('/profil-sekolah', SchoolProfileManager::class)->name('school-profile');
        Route::get('/tahun-ajaran', AcademicYearManager::class)->name('academic-years');
        Route::get('/guru', TeacherManager::class)->name('teachers');
        Route::get('/jurusan', MajorManager::class)->name('majors');
        Route::get('/kelas', ClassroomManager::class)->name('classrooms');
        Route::get('/mapel', SubjectManager::class)->name('subjects');
        Route::get('/kurikulum-tingkat', GradeLevelCurriculum::class)->name('curriculum');
        Route::get('/ekstrakurikuler', ExtracurricularMasterManager::class)->name('extracurriculars');
        Route::get('/penugasan-guru', TeachingAssignmentManager::class)->name('assignments');
        Route::get('/kenaikan-kelas', PromotionManager::class)->name('promotions');
        Route::get('/presensi', AttendanceMonitor::class)->name('attendance');
        Route::get('/hapus-nilai', GradeCleanupManager::class)->name('grades.cleanup');
    });

    Route::prefix('admin')->name('admin.')->middleware('role:admin,homeroom')->group(function (): void {
        Route::get('/siswa', StudentManager::class)->name('students');
        Route::get('/mutasi-murid', StudentMutationManager::class)->name('mutations');
    });

    Route::get('/ekstrakurikuler', ExtracurricularManager::class)->name('extracurriculars');
    Route::get('/legger', LeggerViewer::class)->name('legger')->middleware('role:admin,homeroom');

    Route::prefix('guru')->name('teacher.')->middleware('role:teacher')->group(function (): void {
        Route::get('/nilai', GradeUploadManager::class)->name('grades');
    });

    Route::prefix('wali-kelas')->name('homeroom.')->middleware('role:homeroom')->group(function (): void {
        Route::get('/rapor', StudentReportList::class)->name('reports');
        Route::get('/presensi', AttendanceManager::class)->name('attendance');
        Route::get('/nilai-mapel', HomeroomGradeUpload::class)->name('grades');
        Route::get('/rapor/{classroom}/{period}/{student}', StudentNonAcademicForm::class)->name('student.edit');
        Route::get('/cetak/{classroom}/{period}/{student}/{type}', [ReportPrintController::class, 'printSingle'])->name('print.single');
        Route::get('/cetak-kelas/{classroom}/{period}/{type}', [ReportPrintController::class, 'printBatch'])->name('print.batch');
    });
});
