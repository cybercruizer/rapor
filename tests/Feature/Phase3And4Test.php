<?php

namespace Tests\Feature;

use App\Exports\GradeTemplateExport;
use App\Imports\GradesImport;
use App\Livewire\Admin\AcademicYearManager;
use App\Livewire\Admin\GradeLevelCurriculum;
use App\Livewire\Teacher\GradeUploadManager;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Grade;
use App\Models\GradeLevelSubject;
use App\Models\ReportPeriod;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TeachingAssignment;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class Phase3And4Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_routes_require_admin_role(): void
    {
        $teacher = User::where('email', 'guru@smk.test')->firstOrFail();
        $admin = User::where('email', 'admin@smk.test')->firstOrFail();

        $this->actingAs($teacher)
            ->get(route('admin.curriculum'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.curriculum'))
            ->assertOk();
    }

    public function test_admin_can_create_academic_year_with_four_periods_and_copy_subjects(): void
    {
        $admin = User::where('email', 'admin@smk.test')->firstOrFail();
        $oldYear = AcademicYear::active();
        $subject = Subject::firstOrFail();

        GradeLevelSubject::create([
            'academic_year_id' => $oldYear->id,
            'grade_level' => 10,
            'subject_id' => $subject->id,
            'sort_order' => 1,
        ]);

        Livewire::actingAs($admin)
            ->test(AcademicYearManager::class)
            ->set('name', '2027/2028')
            ->set('copyFromYearId', $oldYear->id)
            ->call('createYear')
            ->assertHasNoErrors();

        $newYear = AcademicYear::where('name', '2027/2028')->firstOrFail();
        $this->assertCount(4, $newYear->reportPeriods);
        $this->assertDatabaseHas('grade_level_subjects', [
            'academic_year_id' => $newYear->id,
            'grade_level' => 10,
            'subject_id' => $subject->id,
        ]);
    }

    public function test_admin_can_add_and_remove_subjects_per_grade_level(): void
    {
        $admin = User::where('email', 'admin@smk.test')->firstOrFail();
        $year = AcademicYear::active();
        $subject = Subject::firstOrFail();

        Livewire::actingAs($admin)
            ->test(GradeLevelCurriculum::class)
            ->set('selectedYearId', $year->id)
            ->call('selectGradeLevel', 11)
            ->set('selectedSubjectId', $subject->id)
            ->set('sortOrder', 2)
            ->call('addSubject')
            ->assertHasNoErrors();

        $record = GradeLevelSubject::where('academic_year_id', $year->id)
            ->where('grade_level', 11)
            ->where('subject_id', $subject->id)
            ->firstOrFail();

        Livewire::actingAs($admin)
            ->test(GradeLevelCurriculum::class)
            ->set('selectedYearId', $year->id)
            ->call('selectGradeLevel', 11)
            ->call('removeSubject', $record->id);

        $this->assertDatabaseMissing('grade_level_subjects', ['id' => $record->id]);
    }

    public function test_grades_import_uses_nis_and_nilai_only_and_validates_rows(): void
    {
        $teacher = User::where('email', 'guru@smk.test')->firstOrFail();
        $year = AcademicYear::active();
        $period = ReportPeriod::active();
        $subject = Subject::firstOrFail();

        $classroom = Classroom::create([
            'academic_year_id' => $year->id,
            'grade_level' => 10,
            'name' => 'X RPL 1',
            'phase' => 'E',
            'homeroom_teacher_id' => $teacher->id,
        ]);

        $student1 = Student::create(['nis' => '1001', 'name' => 'Aditya Pranata']);
        $student2 = Student::create(['nis' => '1002', 'name' => 'Budi Santoso']);
        $classroom->students()->attach($student1->id, ['academic_year_id' => $year->id]);
        $classroom->students()->attach($student2->id, ['academic_year_id' => $year->id]);

        // Build temporary Excel file with mismatched 'nama' to verify only 'nis' and 'nilai' are processed
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['nis', 'nama', 'nilai'],
            ['1001', 'NAMA SALAH DI EXCEL', 88],
            ['1002', 'Budi Santoso', 105], // invalid > 100
            ['9999', 'Siswa Luar Kelas', 90], // invalid NIS
        ]);

        $tempPath = tempnam(sys_get_temp_dir(), 'grades_test_').'.xlsx';
        (new Xlsx($spreadsheet))->save($tempPath);

        $import = new GradesImport($period, $classroom, $subject, $teacher->id);
        Excel::import($import, $tempPath);
        @unlink($tempPath);

        $this->assertSame(1, $import->importedCount);
        $this->assertSame(2, $import->skippedCount);
        $this->assertCount(2, $import->errors);

        $grade = Grade::where('report_period_id', $period->id)
            ->where('student_id', $student1->id)
            ->firstOrFail();

        $this->assertSame(88.0, (float) $grade->score);
        $this->assertSame(
            'Mampu mengingat, mengetahui, menerapkan, menganalisis sebagian besar elemen pada Capaian Pembelajaran',
            (string) $grade->competency_description
        );
    }

    public function test_teacher_can_access_grade_upload_and_download_template(): void
    {
        $teacher = User::where('email', 'guru@smk.test')->firstOrFail();
        $year = AcademicYear::active();
        $subject = Subject::firstOrFail();

        $classroom = Classroom::create([
            'academic_year_id' => $year->id,
            'grade_level' => 10,
            'name' => 'X TKJ 1',
            'phase' => 'E',
        ]);

        $student = Student::create(['nis' => '2001', 'name' => 'Siti Aminah']);
        $classroom->students()->attach($student->id, ['academic_year_id' => $year->id]);

        TeachingAssignment::create([
            'academic_year_id' => $year->id,
            'classroom_id' => $classroom->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
        ]);

        $export = new GradeTemplateExport($classroom, $subject);
        $this->assertSame(['nis', 'nama', 'nilai'], $export->headings());
        $this->assertCount(1, $export->collection());

        Livewire::actingAs($teacher)
            ->test(GradeUploadManager::class)
            ->assertSee('X TKJ 1')
            ->assertSee('Siti Aminah')
            ->call('downloadTemplate')
            ->assertFileDownloaded();
    }
}
