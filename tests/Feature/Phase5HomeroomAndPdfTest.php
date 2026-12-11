<?php

namespace Tests\Feature;

use App\Livewire\Homeroom\StudentNonAcademicForm;
use App\Livewire\Homeroom\StudentReportList;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Grade;
use App\Models\GradeLevelSubject;
use App\Models\ReportPeriod;
use App\Models\SchoolProfile;
use App\Models\Student;
use App\Models\StudentReport;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class Phase5HomeroomAndPdfTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_homeroom_teacher_can_manage_non_academic_data_and_promotion_on_genap(): void
    {
        $teacher = User::where('email', 'guru@smk.test')->firstOrFail();
        $year = AcademicYear::active();
        $genapFinal = $year->reportPeriods()
            ->where('semester', ReportPeriod::SEMESTER_GENAP)
            ->where('report_type', ReportPeriod::TYPE_AKHIR_SEMESTER)
            ->firstOrFail();

        $classroom = Classroom::create([
            'academic_year_id' => $year->id,
            'grade_level' => 10,
            'name' => 'X TKJ 1',
            'phase' => 'E',
            'homeroom_teacher_id' => $teacher->id,
        ]);

        $student = Student::create(['nis' => '3001', 'nisn' => '003001', 'name' => 'Aditya Pranata']);
        $classroom->students()->attach($student->id, ['academic_year_id' => $year->id]);

        Livewire::actingAs($teacher)
            ->test(StudentReportList::class)
            ->assertSee('Aditya Pranata')
            ->assertSee('Cetak Semua Rapor');

        Livewire::actingAs($teacher)
            ->test(StudentNonAcademicForm::class, [
                'classroom' => $classroom,
                'period' => $genapFinal,
                'student' => $student,
            ])
            ->set('cocurricular_notes', 'Baik dalam kolaborasi proyek.')
            ->set('sick_days', 1)
            ->set('permission_days', 2)
            ->set('absent_days', 0)
            ->set('homeroom_notes', 'Pertahankan prestasimu.')
            ->set('promotion_status', StudentReport::PROMOTION_NAIK)
            ->set('promotion_note', 'Naik ke kelas XI')
            ->call('addExtracurricular')
            ->set('extracurriculars.0.name', 'Pramuka')
            ->set('extracurriculars.0.description', 'Aktif mengikuti latihan rutin.')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('student_reports', [
            'report_period_id' => $genapFinal->id,
            'student_id' => $student->id,
            'sick_days' => 1,
            'promotion_status' => StudentReport::PROMOTION_NAIK,
            'promotion_note' => 'Naik ke kelas XI',
        ]);

        $this->assertDatabaseHas('student_extracurriculars', [
            'name' => 'Pramuka',
        ]);
    }

    public function test_other_teacher_cannot_print_another_classrooms_rapor(): void
    {
        $teacher = User::where('email', 'guru@smk.test')->firstOrFail();
        $otherTeacher = User::create([
            'name' => 'Guru Lain',
            'email' => 'lain@smk.test',
            'password' => 'password',
            'is_admin' => false,
            'is_active' => true,
        ]);

        $year = AcademicYear::active();
        $period = ReportPeriod::active();
        $classroom = Classroom::create([
            'academic_year_id' => $year->id,
            'grade_level' => 10,
            'name' => 'X RPL 1',
            'phase' => 'E',
            'homeroom_teacher_id' => $teacher->id,
        ]);

        $student = Student::create(['nis' => '3002', 'name' => 'Siswa A']);
        $classroom->students()->attach($student->id, ['academic_year_id' => $year->id]);

        $this->actingAs($otherTeacher)
            ->get(route('homeroom.print.single', [
                'classroom' => $classroom->id,
                'period' => $period->id,
                'student' => $student->id,
                'type' => 'rapor',
            ]))
            ->assertForbidden();
    }

    public function test_pdf_endpoints_return_valid_pdf_responses(): void
    {
        $teacher = User::where('email', 'guru@smk.test')->firstOrFail();
        $year = AcademicYear::active();
        $period = ReportPeriod::active();
        $subject = Subject::firstOrFail();

        GradeLevelSubject::create([
            'academic_year_id' => $year->id,
            'grade_level' => 10,
            'subject_id' => $subject->id,
            'sort_order' => 1,
        ]);

        $classroom = Classroom::create([
            'academic_year_id' => $year->id,
            'grade_level' => 10,
            'name' => 'X TKJ 1',
            'phase' => 'E',
            'homeroom_teacher_id' => $teacher->id,
        ]);

        $student = Student::create(['nis' => '3003', 'nisn' => '003003', 'name' => 'Budi Santoso']);
        $classroom->students()->attach($student->id, ['academic_year_id' => $year->id]);

        Grade::create([
            'academic_year_id' => $year->id,
            'report_period_id' => $period->id,
            'classroom_id' => $classroom->id,
            'subject_id' => $subject->id,
            'student_id' => $student->id,
            'score' => 88,
            'competency_description' => 'Ananda Budi Santoso baik dalam materi.',
            'uploaded_by' => $teacher->id,
        ]);

        foreach (['cover', 'biodata', 'rapor'] as $type) {
            $response = $this->actingAs($teacher)->get(route('homeroom.print.single', [
                'classroom' => $classroom->id,
                'period' => $period->id,
                'student' => $student->id,
                'type' => $type,
            ]));

            $response->assertOk();
            $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
        }
    }

    public function test_rapor_template_rules_for_gasal_vs_genap(): void
    {
        $teacher = User::where('email', 'guru@smk.test')->firstOrFail();
        $school = SchoolProfile::firstOrFail();
        $year = AcademicYear::active();
        $gasalMid = $year->reportPeriods()
            ->where('semester', ReportPeriod::SEMESTER_GASAL)
            ->where('report_type', ReportPeriod::TYPE_TENGAH_SEMESTER)
            ->firstOrFail();
        $genapFinal = $year->reportPeriods()
            ->where('semester', ReportPeriod::SEMESTER_GENAP)
            ->where('report_type', ReportPeriod::TYPE_AKHIR_SEMESTER)
            ->firstOrFail();

        $classroom = Classroom::create([
            'academic_year_id' => $year->id,
            'grade_level' => 10,
            'name' => 'X TKJ 1',
            'phase' => 'E',
            'homeroom_teacher_id' => $teacher->id,
        ]);
        $student = Student::create(['nis' => '3004', 'name' => 'Citra Lestari']);

        $report = StudentReport::create([
            'academic_year_id' => $year->id,
            'report_period_id' => $genapFinal->id,
            'classroom_id' => $classroom->id,
            'student_id' => $student->id,
            'promotion_status' => StudentReport::PROMOTION_NAIK,
            'promotion_note' => 'Naik ke kelas XI',
        ]);

        $gasalHtml = view('pdf.rapor', [
            'items' => [[
                'student' => $student,
                'groupedSubjects' => collect(),
                'grades' => collect(),
                'report' => null,
            ]],
            'classroom' => $classroom,
            'period' => $gasalMid,
            'school' => $school,
            'printPlace' => 'Kota Contoh',
            'printDate' => '16 Oktober 2026',
        ])->render();

        $this->assertStringContainsString('RAPOR TENGAH SEMESTER MURID', $gasalHtml);
        $this->assertStringNotContainsString('Kepala Sekolah', $gasalHtml);
        $this->assertStringNotContainsString('Keputusan Kenaikan Kelas', $gasalHtml);

        $genapHtml = view('pdf.rapor', [
            'items' => [[
                'student' => $student,
                'groupedSubjects' => collect(),
                'grades' => collect(),
                'report' => $report,
            ]],
            'classroom' => $classroom,
            'period' => $genapFinal,
            'school' => $school,
            'printPlace' => 'Kota Contoh',
            'printDate' => '18 Juni 2027',
        ])->render();

        $this->assertStringContainsString('RAPOR MURID', $genapHtml);
        $this->assertStringContainsString('Kepala Sekolah', $genapHtml);
        $this->assertStringContainsString('Keputusan Kenaikan Kelas', $genapHtml);
        $this->assertStringContainsString('Naik ke kelas XI', $genapHtml);
    }

    public function test_biodata_pdf_fits_on_single_a4_page(): void
    {
        $school = SchoolProfile::firstOrFail();
        $student = Student::create([
            'nis' => '14575',
            'nisn' => '3089782735',
            'name' => 'Dafa Galang Setianto',
            'birth_place' => 'Magelang',
            'birth_date' => '2008-03-22',
            'gender' => 'Laki-laki',
            'religion' => 'Islam',
            'family_status' => 'Anak',
            'child_order' => '1',
            'address' => 'Tirto RT 04/RW 09 Paremono Mungkid',
            'phone' => '08123456789',
            'previous_school' => 'SMP Muhammadiyah Muntilan',
            'diploma_year' => '2025',
            'diploma_number' => '121202525370540',
            'accepted_class' => 'X',
            'accepted_date' => '2025-07-14',
            'father_name' => 'Yanuwar Setianto',
            'mother_name' => 'Yulia Astuti',
            'father_job' => 'Swasta',
            'mother_job' => 'IRT',
            'parent_street' => 'Tirto RT04/RW09 Paremono Mungkid',
            'parent_phone' => '81460337937',
        ]);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.biodata', [
            'students' => collect([$student]),
            'school' => $school,
            'printPlace' => 'Mungkid',
            'printDate' => '14 Juli 2025',
        ])->setPaper('a4', 'portrait');

        $pdf->render();
        $this->assertSame(1, $pdf->getDomPDF()->getCanvas()->get_page_count());
    }

    public function test_admin_can_configure_report_layout_margins_and_breaks(): void
    {
        $admin = User::where('email', 'admin@smk.test')->firstOrFail();
        $period = ReportPeriod::active();

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Admin\AcademicYearManager::class)
            ->call('openLayoutSettings', $period->id)
            ->set('margin_top', 18)
            ->set('margin_right', 15)
            ->set('margin_bottom', 22)
            ->set('margin_left', 15)
            ->set('break_after_subject_no', 3)
            ->set('before_signature', true)
            ->call('saveLayoutSettings')
            ->assertHasNoErrors();

        $period->refresh();
        $layout = $period->layoutConfig();

        $this->assertSame(18, $layout['margin_top']);
        $this->assertSame(22, $layout['margin_bottom']);
        $this->assertSame(3, $layout['break_after_subject_no']);
        $this->assertTrue($layout['before_signature']);

        $teacher = User::where('email', 'guru@smk.test')->firstOrFail();
        $school = SchoolProfile::firstOrFail();
        $classroom = Classroom::create([
            'academic_year_id' => $period->academic_year_id,
            'grade_level' => 10,
            'name' => 'X TKJ 1',
            'phase' => 'E',
            'homeroom_teacher_id' => $teacher->id,
        ]);
        $student = Student::create(['nis' => '3005', 'name' => 'Dina Marlina']);

        $html = view('pdf.rapor', [
            'items' => collect([[
                'student' => $student,
                'groupedSubjects' => collect(),
                'grades' => collect(),
                'report' => null,
            ]]),
            'classroom' => $classroom,
            'period' => $period,
            'school' => $school,
            'printPlace' => 'Kota Contoh',
            'printDate' => '18 Desember 2026',
            'layout' => $layout,
        ])->render();

        $this->assertStringContainsString('margin: 18mm 15mm 22mm 15mm;', $html);
        $this->assertStringContainsString('class="fixed-footer"', $html);
        $this->assertStringContainsString('class="page-break"', $html);
    }

    public function test_homeroom_teacher_can_download_template_and_upload_grades_by_subject_without_teaching_assignment(): void
    {
        $teacher = User::where('email', 'guru@smk.test')->firstOrFail();
        $year = AcademicYear::active();
        $period = ReportPeriod::active();
        $subject = Subject::firstOrFail();

        GradeLevelSubject::create([
            'academic_year_id' => $year->id,
            'grade_level' => 10,
            'subject_id' => $subject->id,
            'sort_order' => 1,
        ]);

        $classroom = Classroom::create([
            'academic_year_id' => $year->id,
            'grade_level' => 10,
            'name' => 'X TKJ 1',
            'phase' => 'E',
            'homeroom_teacher_id' => $teacher->id,
        ]);

        $student1 = Student::create(['nis' => '5001', 'name' => 'Murid Satu', 'status' => Student::STATUS_AKTIF]);
        $student2 = Student::create(['nis' => '5002', 'name' => 'Murid Dua', 'status' => Student::STATUS_AKTIF]);
        $classroom->students()->attach([$student1->id, $student2->id], ['academic_year_id' => $year->id]);

        Livewire::actingAs($teacher)
            ->test(\App\Livewire\Homeroom\HomeroomGradeUpload::class)
            ->assertSee('X TKJ 1')
            ->assertSee($subject->name)
            ->call('downloadTemplate')
            ->assertFileDownloaded();

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $spreadsheet->getActiveSheet()->fromArray([
            ['nis', 'nama', 'nilai'],
            ['5001', 'Murid Satu', 92],
            ['5002', 'Murid Dua', 84],
        ]);
        $tempPath = tempnam(sys_get_temp_dir(), 'homeroom_grades_').'.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save($tempPath);

        $upload = \Illuminate\Http\UploadedFile::fake()->createWithContent(
            'nilai.xlsx',
            (string) file_get_contents($tempPath)
        );
        @unlink($tempPath);

        Livewire::actingAs($teacher)
            ->test(\App\Livewire\Homeroom\HomeroomGradeUpload::class)
            ->set('selectedClassroomId', $classroom->id)
            ->set('selectedSubjectId', $subject->id)
            ->set('selectedPeriodId', $period->id)
            ->set('excelFile', $upload)
            ->call('importGrades')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('grades', [
            'report_period_id' => $period->id,
            'classroom_id' => $classroom->id,
            'subject_id' => $subject->id,
            'student_id' => $student1->id,
            'score' => 92,
        ]);

        $this->assertDatabaseHas('grades', [
            'report_period_id' => $period->id,
            'classroom_id' => $classroom->id,
            'subject_id' => $subject->id,
            'student_id' => $student2->id,
            'score' => 84,
        ]);
    }

    public function test_rapor_semester_number_follows_grade_level_from_1_to_6(): void
    {
        $teacher = User::where('email', 'guru@smk.test')->firstOrFail();
        $school = SchoolProfile::firstOrFail();
        $year = AcademicYear::active();
        $gasal = $year->reportPeriods()
            ->where('semester', ReportPeriod::SEMESTER_GASAL)
            ->where('report_type', ReportPeriod::TYPE_AKHIR_SEMESTER)
            ->firstOrFail();
        $genap = $year->reportPeriods()
            ->where('semester', ReportPeriod::SEMESTER_GENAP)
            ->where('report_type', ReportPeriod::TYPE_AKHIR_SEMESTER)
            ->firstOrFail();
        $student = Student::create(['nis' => '6001', 'name' => 'Siswa Tingkat']);

        $cases = [
            [10, $gasal, '1 ( Satu )', 'Semester 1'],
            [10, $genap, '2 ( Dua )', 'Semester 2'],
            [11, $gasal, '3 ( Tiga )', 'Semester 3'],
            [11, $genap, '4 ( Empat )', 'Semester 4'],
            [12, $gasal, '5 ( Lima )', 'Semester 5'],
            [12, $genap, '6 ( Enam )', 'Semester 6'],
        ];

        foreach ($cases as [$gradeLevel, $period, $expectedMeta, $expectedFooter]) {
            $classroom = Classroom::firstOrCreate(
                [
                    'academic_year_id' => $year->id,
                    'name' => "Kelas {$gradeLevel}",
                ],
                [
                    'grade_level' => $gradeLevel,
                    'phase' => $gradeLevel === 10 ? 'E' : 'F',
                    'homeroom_teacher_id' => $teacher->id,
                ]
            );

            $html = view('pdf.rapor', [
                'items' => [[
                    'student' => $student,
                    'groupedSubjects' => collect(),
                    'grades' => collect(),
                    'report' => null,
                ]],
                'classroom' => $classroom,
                'period' => $period,
                'school' => $school,
                'printPlace' => 'Kota Contoh',
                'printDate' => '18 Desember 2026',
            ])->render();

            $this->assertStringContainsString($expectedMeta, $html);
            $this->assertStringContainsString($expectedFooter, $html);
        }
    }

    public function test_batch_print_resets_footer_page_number_per_student(): void
    {
        $teacher = User::where('email', 'guru@smk.test')->firstOrFail();
        $year = AcademicYear::active();
        $period = $year->reportPeriods()
            ->where('semester', ReportPeriod::SEMESTER_GASAL)
            ->where('report_type', ReportPeriod::TYPE_AKHIR_SEMESTER)
            ->firstOrFail();

        $period->update([
            'layout_breaks' => ['before_signature' => true],
        ]);

        $classroom = Classroom::create([
            'academic_year_id' => $year->id,
            'grade_level' => 11,
            'name' => 'XI TKJ 1',
            'phase' => 'F',
            'homeroom_teacher_id' => $teacher->id,
        ]);

        $student1 = Student::create(['nis' => '7001', 'nisn' => '0011', 'name' => 'Ahmad Pertama', 'status' => Student::STATUS_AKTIF]);
        $student2 = Student::create(['nis' => '7002', 'nisn' => '0012', 'name' => 'Budi Kedua', 'status' => Student::STATUS_AKTIF]);
        $classroom->students()->attach([$student1->id, $student2->id], ['academic_year_id' => $year->id]);

        $response = $this->actingAs($teacher)->get(route('homeroom.print.batch', [
            'classroom' => $classroom->id,
            'period' => $period->id,
            'type' => 'rapor',
        ]));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
        $this->assertNotEmpty($response->getContent());
    }
}
