<?php

namespace Tests\Feature;

use App\Livewire\Admin\AcademicYearManager;
use App\Livewire\Admin\PromotionManager;
use App\Livewire\Extracurricular\ExtracurricularManager;
use App\Livewire\Homeroom\StudentNonAcademicForm;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\ReportPeriod;
use App\Models\SchoolProfile;
use App\Models\Student;
use App\Models\StudentReport;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdditionalFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_extracurricular_manager_saves_scores_and_appears_in_rapor(): void
    {
        $teacher = User::where('email', 'guru@smk.test')->firstOrFail();
        $year = AcademicYear::active();
        $period = ReportPeriod::active();
        $school = SchoolProfile::firstOrFail();

        $classroom = Classroom::create([
            'academic_year_id' => $year->id,
            'grade_level' => 10,
            'name' => 'X TKJ 1',
            'phase' => 'E',
            'homeroom_teacher_id' => $teacher->id,
        ]);

        $studentWithEkskul = Student::create(['nis' => '4001', 'name' => 'Siswa Ekskul']);
        $studentWithoutEkskul = Student::create(['nis' => '4002', 'name' => 'Siswa Biasa']);
        $classroom->students()->attach([$studentWithEkskul->id, $studentWithoutEkskul->id], ['academic_year_id' => $year->id]);

        Livewire::actingAs($teacher)
            ->test(ExtracurricularManager::class)
            ->set('selectedPeriodId', $period->id)
            ->set('selectedClassroomId', $classroom->id)
            ->set('extracurricularName', 'Paskibra')
            ->set("entries.{$studentWithEkskul->id}.score", 'A')
            ->set("entries.{$studentWithEkskul->id}.description", 'Sangat disiplin dalam baris-berbaris.')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('student_extracurriculars', [
            'name' => 'Paskibra',
            'score' => 'A',
            'description' => 'Sangat disiplin dalam baris-berbaris.',
        ]);

        $report = StudentReport::with('extracurriculars')
            ->where('report_period_id', $period->id)
            ->where('student_id', $studentWithEkskul->id)
            ->firstOrFail();

        $html = view('pdf.rapor', [
            'items' => collect([[
                'student' => $studentWithEkskul,
                'groupedSubjects' => collect(),
                'grades' => collect(),
                'report' => $report,
            ]]),
            'classroom' => $classroom,
            'period' => $period,
            'school' => $school,
            'printPlace' => 'Kota Contoh',
            'printDate' => '18 Desember 2026',
        ])->render();

        $this->assertStringContainsString('Paskibra (A)', $html);
        $this->assertStringContainsString('Sangat disiplin dalam baris-berbaris.', $html);
    }

    public function test_homeroom_non_academic_form_saves_and_loads_extracurricular_scores(): void
    {
        $teacher = User::where('email', 'guru@smk.test')->firstOrFail();
        $year = AcademicYear::active();
        $period = ReportPeriod::active();

        $classroom = Classroom::create([
            'academic_year_id' => $year->id,
            'grade_level' => 10,
            'name' => 'X TKJ 1',
            'phase' => 'E',
            'homeroom_teacher_id' => $teacher->id,
        ]);

        $student = Student::create(['nis' => '4010', 'name' => 'Siswa Wali Kelas']);
        $classroom->students()->attach($student->id, ['academic_year_id' => $year->id]);

        Livewire::actingAs($teacher)
            ->test(StudentNonAcademicForm::class, [
                'classroom' => $classroom,
                'period' => $period,
                'student' => $student,
            ])
            ->call('addExtracurricular')
            ->set('extracurriculars.0.name', 'Pramuka')
            ->set('extracurriculars.0.score', 'A')
            ->set('extracurriculars.0.description', 'Aktif mengikuti latihan rutin.')
            ->call('addExtracurricular')
            ->set('extracurriculars.1.name', 'PMR')
            ->set('extracurriculars.1.score', 'Baik')
            ->set('extracurriculars.1.description', '')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('student_extracurriculars', [
            'name' => 'Pramuka',
            'score' => 'A',
            'description' => 'Aktif mengikuti latihan rutin.',
        ]);

        $this->assertDatabaseHas('student_extracurriculars', [
            'name' => 'PMR',
            'score' => 'Baik',
            'description' => 'Aktif mengikuti kegiatan PMR dengan nilai Baik.',
        ]);

        Livewire::actingAs($teacher)
            ->test(StudentNonAcademicForm::class, [
                'classroom' => $classroom,
                'period' => $period,
                'student' => $student,
            ])
            ->assertSet('extracurriculars.0.score', 'A')
            ->assertSet('extracurriculars.1.score', 'Baik');
    }

    public function test_report_header_can_be_hidden_or_customized(): void
    {
        $admin = User::where('email', 'admin@smk.test')->firstOrFail();
        $teacher = User::where('email', 'guru@smk.test')->firstOrFail();
        $period = ReportPeriod::active();
        $school = SchoolProfile::firstOrFail();

        Livewire::actingAs($admin)
            ->test(AcademicYearManager::class)
            ->call('openLayoutSettings', $period->id)
            ->set('show_header_title', false)
            ->set('show_header_meta', false)
            ->call('saveLayoutSettings')
            ->assertHasNoErrors();

        $period->refresh();
        $classroom = Classroom::create([
            'academic_year_id' => $period->academic_year_id,
            'grade_level' => 10,
            'name' => 'X TKJ 1',
            'phase' => 'E',
            'homeroom_teacher_id' => $teacher->id,
        ]);
        $student = Student::create(['nis' => '4003', 'name' => 'Siswa Header']);

        $htmlHidden = view('pdf.rapor', [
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
            'layout' => $period->layoutConfig(),
        ])->render();

        $this->assertStringNotContainsString('RAPOR MURID', $htmlHidden);
        $this->assertStringNotContainsString('Nama Murid', $htmlHidden);

        Livewire::actingAs($admin)
            ->test(AcademicYearManager::class)
            ->call('openLayoutSettings', $period->id)
            ->set('show_header_title', true)
            ->set('show_header_meta', true)
            ->set('custom_header_title', 'RAPOR KHUSUS SMK')
            ->set('custom_header_subtitle', '(EVALUASI)')
            ->call('saveLayoutSettings')
            ->assertHasNoErrors();

        $period->refresh();
        $htmlCustom = view('pdf.rapor', [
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
            'layout' => $period->layoutConfig(),
        ])->render();

        $this->assertStringContainsString('RAPOR KHUSUS SMK', $htmlCustom);
        $this->assertStringContainsString('(EVALUASI)', $htmlCustom);
        $this->assertStringContainsString('Nama Murid', $htmlCustom);
    }

    public function test_admin_can_promote_students_to_next_academic_year_classroom(): void
    {
        $admin = User::where('email', 'admin@smk.test')->firstOrFail();
        $sourceYear = AcademicYear::active();
        $targetYear = AcademicYear::create(['name' => '2027/2028', 'is_active' => false]);

        $sourceClass = Classroom::create([
            'academic_year_id' => $sourceYear->id,
            'grade_level' => 10,
            'name' => 'X TKJ 1',
            'phase' => 'E',
        ]);
        $targetClass = Classroom::create([
            'academic_year_id' => $targetYear->id,
            'grade_level' => 11,
            'name' => 'XI TKJ 1',
            'phase' => 'F',
        ]);

        $student1 = Student::create(['nis' => '4004', 'name' => 'Siswa Naik']);
        $student2 = Student::create(['nis' => '4005', 'name' => 'Siswa Tinggal']);
        $sourceClass->students()->attach([$student1->id, $student2->id], ['academic_year_id' => $sourceYear->id]);

        Livewire::actingAs($admin)
            ->test(PromotionManager::class)
            ->set('sourceYearId', $sourceYear->id)
            ->set('sourceClassroomId', $sourceClass->id)
            ->set('targetYearId', $targetYear->id)
            ->set('targetClassroomId', $targetClass->id)
            ->set('selectedStudentIds', [$student1->id])
            ->call('promote')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('classroom_student', [
            'academic_year_id' => $targetYear->id,
            'classroom_id' => $targetClass->id,
            'student_id' => $student1->id,
        ]);

        $this->assertDatabaseMissing('classroom_student', [
            'academic_year_id' => $targetYear->id,
            'student_id' => $student2->id,
        ]);
    }

    public function test_principal_and_homeroom_identity_types_can_be_customized(): void
    {
        $admin = User::where('email', 'admin@smk.test')->firstOrFail();
        $teacher = User::where('email', 'guru@smk.test')->firstOrFail();
        $year = AcademicYear::active();
        $genapPeriod = $year->reportPeriods()
            ->where('semester', ReportPeriod::SEMESTER_GENAP)
            ->where('report_type', ReportPeriod::TYPE_AKHIR_SEMESTER)
            ->firstOrFail();

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Admin\SchoolProfileManager::class)
            ->set('principal_name', 'Marzuni, M.Pd.')
            ->set('principal_id_type', 'NBM')
            ->set('principal_nip', '1017472')
            ->call('save')
            ->assertHasNoErrors();

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Admin\TeacherManager::class)
            ->call('edit', $teacher->id)
            ->set('identity_type', 'NIY')
            ->set('nip', '99887766')
            ->call('save')
            ->assertHasNoErrors();

        $school = SchoolProfile::firstOrFail();
        $teacher->refresh();

        $classroom = Classroom::create([
            'academic_year_id' => $year->id,
            'grade_level' => 10,
            'name' => 'X TKJ 1',
            'phase' => 'E',
            'homeroom_teacher_id' => $teacher->id,
        ]);
        $student = Student::create(['nis' => '4006', 'name' => 'Murid Identitas']);

        $biodataHtml = view('pdf.biodata', [
            'students' => collect([$student]),
            'school' => $school,
            'printPlace' => 'Mungkid',
            'printDate' => '14 Juli 2025',
        ])->render();

        $raporHtml = view('pdf.rapor', [
            'items' => collect([[
                'student' => $student,
                'groupedSubjects' => collect(),
                'grades' => collect(),
                'report' => null,
            ]]),
            'classroom' => $classroom,
            'period' => $genapPeriod,
            'school' => $school,
            'printPlace' => 'Mungkid',
            'printDate' => '18 Juni 2027',
        ])->render();

        $this->assertStringContainsString('NBM. 1017472', $biodataHtml);
        $this->assertStringContainsString('NBM. 1017472', $raporHtml);
        $this->assertStringContainsString('NIY. 99887766', $raporHtml);
    }

    public function test_admin_can_manage_and_filter_student_status(): void
    {
        $admin = User::where('email', 'admin@smk.test')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Admin\StudentManager::class)
            ->set('nis', '6001')
            ->set('name', 'Murid Mutasi')
            ->set('status', Student::STATUS_MUTASI)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('students', [
            'nis' => '6001',
            'status' => Student::STATUS_MUTASI,
        ]);

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Admin\StudentManager::class)
            ->set('statusFilter', Student::STATUS_AKTIF)
            ->assertDontSee('Murid Mutasi')
            ->set('statusFilter', Student::STATUS_MUTASI)
            ->assertSee('Murid Mutasi');
    }

    public function test_mutated_student_is_excluded_from_subsequent_report_events(): void
    {
        $admin = User::where('email', 'admin@smk.test')->firstOrFail();
        $teacher = User::where('email', 'guru@smk.test')->firstOrFail();
        $year = AcademicYear::active();

        $midGasal = $year->reportPeriods()
            ->where('semester', ReportPeriod::SEMESTER_GASAL)
            ->where('report_type', ReportPeriod::TYPE_TENGAH_SEMESTER)
            ->firstOrFail();

        $finalGasal = $year->reportPeriods()
            ->where('semester', ReportPeriod::SEMESTER_GASAL)
            ->where('report_type', ReportPeriod::TYPE_AKHIR_SEMESTER)
            ->firstOrFail();

        $classroom = Classroom::create([
            'academic_year_id' => $year->id,
            'grade_level' => 10,
            'name' => 'X TKJ 1',
            'phase' => 'E',
            'homeroom_teacher_id' => $teacher->id,
        ]);

        $stayingStudent = Student::create(['nis' => '7001', 'name' => 'Murid Bertahan', 'status' => Student::STATUS_AKTIF]);
        $leavingStudent = Student::create(['nis' => '7002', 'name' => 'Murid Pindah', 'status' => Student::STATUS_AKTIF]);
        $classroom->students()->attach([$stayingStudent->id, $leavingStudent->id], ['academic_year_id' => $year->id]);

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Admin\StudentMutationManager::class)
            ->set('student_id', $leavingStudent->id)
            ->set('mutation_type', Student::STATUS_MUTASI)
            ->set('mutation_date', '2026-10-20')
            ->set('report_period_id', $midGasal->id)
            ->set('destination_school', 'SMK Negeri 2 Contoh')
            ->set('reason', 'Pindah domisili')
            ->call('recordMutation')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('student_mutations', [
            'student_id' => $leavingStudent->id,
            'mutation_type' => Student::STATUS_MUTASI,
            'report_period_id' => $midGasal->id,
            'destination_school' => 'SMK Negeri 2 Contoh',
        ]);

        $this->assertDatabaseHas('students', [
            'id' => $leavingStudent->id,
            'status' => Student::STATUS_MUTASI,
        ]);

        // Pada periode mutasi (Tengah Semester Gasal), masih muncul
        $this->assertCount(2, $classroom->studentsForPeriod($midGasal));

        // Pada event rapor selanjutnya (Akhir Semester Gasal), sudah tidak muncul
        $nextPeriodStudents = $classroom->studentsForPeriod($finalGasal);
        $this->assertCount(1, $nextPeriodStudents);
        $this->assertSame($stayingStudent->id, $nextPeriodStudents->first()->id);

        Livewire::actingAs($teacher)
            ->test(\App\Livewire\Homeroom\StudentReportList::class)
            ->set('selectedPeriodId', $finalGasal->id)
            ->assertSee('Murid Bertahan')
            ->assertDontSee('Murid Pindah');
    }

    public function test_student_manager_uses_modal_for_create_and_edit(): void
    {
        $admin = User::where('email', 'admin@smk.test')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Admin\StudentManager::class)
            ->assertSet('showFormModal', false)
            ->call('openCreateModal')
            ->assertSet('showFormModal', true)
            ->set('nis', '8001')
            ->set('name', 'Murid Modal')
            ->call('save')
            ->assertSet('showFormModal', false);

        $student = Student::where('nis', '8001')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Admin\StudentManager::class)
            ->call('edit', $student->id)
            ->assertSet('showFormModal', true)
            ->set('name', 'Murid Modal Updated')
            ->call('save')
            ->assertSet('showFormModal', false);

        $this->assertSame('Murid Modal Updated', $student->fresh()->name);
    }

    public function test_admin_can_download_teacher_template_and_import_teachers_from_excel(): void
    {
        $admin = User::where('email', 'admin@smk.test')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Admin\TeacherManager::class)
            ->call('downloadTemplate')
            ->assertFileDownloaded('template-data-guru.xlsx');

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $spreadsheet->getActiveSheet()->fromArray([
            ['nama', 'email', 'jenis_identitas', 'nomor_identitas', 'admin', 'aktif', 'password'],
            ['Guru Baru', 'gurubaru@smk.test', 'NBM', '11223344', 'tidak', 'ya', 'rahasia123'],
            ['Arif Santoso Updated', 'guru@smk.test', 'NIY', '998877', 'ya', 'ya', ''],
        ]);
        $tempPath = tempnam(sys_get_temp_dir(), 'teachers_import_').'.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save($tempPath);

        $upload = \Illuminate\Http\UploadedFile::fake()->createWithContent(
            'guru.xlsx',
            (string) file_get_contents($tempPath)
        );
        @unlink($tempPath);

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Admin\TeacherManager::class)
            ->set('excelFile', $upload)
            ->call('importExcel')
            ->assertSet('createdCount', 1)
            ->assertSet('updatedCount', 1)
            ->assertHasNoErrors();

        $this->assertDatabaseHas('users', [
            'email' => 'gurubaru@smk.test',
            'name' => 'Guru Baru',
            'identity_type' => 'NBM',
            'nip' => '11223344',
            'is_admin' => false,
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'guru@smk.test',
            'name' => 'Arif Santoso Updated',
            'identity_type' => 'NIY',
            'nip' => '998877',
            'is_admin' => true,
        ]);
    }

    public function test_admin_can_import_subjects_from_excel(): void
    {
        $admin = User::where('email', 'admin@smk.test')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Admin\SubjectManager::class)
            ->call('downloadTemplate')
            ->assertFileDownloaded('template-data-mapel.xlsx');

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $spreadsheet->getActiveSheet()->fromArray([
            ['kode', 'nama', 'kelompok', 'ringkasan_kompetensi'],
            ['PIL', 'Mata Pelajaran Pilihan', 'C. Mata Pelajaran Pilihan', 'menguasai kompetensi pilihan kejuruan'],
            ['MTK', 'Matematika Terapan', 'B. Mata Pelajaran Kejuruan', ''],
        ]);
        $tempPath = tempnam(sys_get_temp_dir(), 'subjects_import_').'.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save($tempPath);

        $upload = \Illuminate\Http\UploadedFile::fake()->createWithContent(
            'mapel.xlsx',
            (string) file_get_contents($tempPath)
        );
        @unlink($tempPath);

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Admin\SubjectManager::class)
            ->set('excelFile', $upload)
            ->call('importExcel')
            ->assertSet('createdCount', 1)
            ->assertSet('updatedCount', 1)
            ->assertHasNoErrors();

        $this->assertDatabaseHas('subjects', [
            'code' => 'PIL',
            'name' => 'Mata Pelajaran Pilihan',
            'group_name' => 'C. Mata Pelajaran Pilihan',
        ]);
        $this->assertDatabaseHas('subjects', [
            'code' => 'MTK',
            'name' => 'Matematika Terapan',
        ]);
    }

    public function test_elective_subjects_can_differ_by_major_grade_level_and_academic_year(): void
    {
        $admin = User::where('email', 'admin@smk.test')->firstOrFail();
        $year = AcademicYear::active();
        $period = ReportPeriod::active();
        $school = SchoolProfile::firstOrFail();

        $tkj = \App\Models\Major::create(['code' => 'TKJ', 'name' => 'Teknik Komputer dan Jaringan']);
        $rpl = \App\Models\Major::create(['code' => 'RPL', 'name' => 'Rekayasa Perangkat Lunak']);
        $pilSubject = \App\Models\Subject::create(['code' => 'PIL', 'name' => 'Mapel Pilihan', 'group_name' => 'C. Mata Pelajaran Pilihan']);

        $classTkj = Classroom::create([
            'academic_year_id' => $year->id,
            'major_id' => $tkj->id,
            'grade_level' => 10,
            'name' => 'X TKJ 1',
            'phase' => 'E',
        ]);
        $classRpl = Classroom::create([
            'academic_year_id' => $year->id,
            'major_id' => $rpl->id,
            'grade_level' => 10,
            'name' => 'X RPL 1',
            'phase' => 'E',
        ]);

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Admin\GradeLevelCurriculum::class)
            ->set('selectedYearId', $year->id)
            ->call('selectGradeLevel', 10)
            ->set('selectedMajorId', $tkj->id)
            ->set('selectedSubjectId', $pilSubject->id)
            ->set('isElective', true)
            ->set('customName', 'Robotika')
            ->set('sortOrder', 1)
            ->call('addSubject')
            ->assertHasNoErrors();

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Admin\GradeLevelCurriculum::class)
            ->set('selectedYearId', $year->id)
            ->call('selectGradeLevel', 10)
            ->set('selectedMajorId', $rpl->id)
            ->set('selectedSubjectId', $pilSubject->id)
            ->set('isElective', true)
            ->set('customName', 'UI/UX Design')
            ->set('sortOrder', 1)
            ->call('addSubject')
            ->assertHasNoErrors();

        $student = Student::create(['nis' => '9001', 'name' => 'Murid Pilihan']);

        $htmlTkj = view('pdf.rapor', [
            'items' => collect([[
                'student' => $student,
                'groupedSubjects' => $classTkj->curriculumSubjects()->groupBy(fn ($gls) => $gls->displayGroupName()),
                'grades' => collect(),
                'report' => null,
            ]]),
            'classroom' => $classTkj,
            'period' => $period,
            'school' => $school,
            'printPlace' => 'Kota Contoh',
            'printDate' => '18 Desember 2026',
        ])->render();

        $htmlRpl = view('pdf.rapor', [
            'items' => collect([[
                'student' => $student,
                'groupedSubjects' => $classRpl->curriculumSubjects()->groupBy(fn ($gls) => $gls->displayGroupName()),
                'grades' => collect(),
                'report' => null,
            ]]),
            'classroom' => $classRpl,
            'period' => $period,
            'school' => $school,
            'printPlace' => 'Kota Contoh',
            'printDate' => '18 Desember 2026',
        ])->render();

        $this->assertStringContainsString('Robotika', $htmlTkj);
        $this->assertStringNotContainsString('UI/UX Design', $htmlTkj);
        $this->assertStringContainsString('UI/UX Design', $htmlRpl);
        $this->assertStringNotContainsString('Robotika', $htmlRpl);
    }

    public function test_major_and_classroom_managers_use_modals_for_create_and_edit(): void
    {
        $admin = User::where('email', 'admin@smk.test')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Admin\MajorManager::class)
            ->assertSet('showFormModal', false)
            ->call('openCreateModal')
            ->assertSet('showFormModal', true)
            ->set('code', 'MM')
            ->set('name', 'Multimedia')
            ->call('save')
            ->assertSet('showFormModal', false);

        $major = \App\Models\Major::where('code', 'MM')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Admin\ClassroomManager::class)
            ->assertSet('showFormModal', false)
            ->call('openCreateModal')
            ->assertSet('showFormModal', true)
            ->set('major_id', $major->id)
            ->set('grade_level', 10)
            ->set('name', 'X MM 1')
            ->call('createClassroom')
            ->assertSet('showFormModal', false);

        $this->assertDatabaseHas('classrooms', [
            'name' => 'X MM 1',
            'major_id' => $major->id,
        ]);
    }

    public function test_teacher_can_update_own_profile_name_and_identity_number(): void
    {
        $teacher = User::where('email', 'guru@smk.test')->firstOrFail();

        $this->actingAs($teacher)
            ->get(route('profile'))
            ->assertOk();

        Livewire::actingAs($teacher)
            ->test(\App\Livewire\Profile\ProfileEditor::class)
            ->set('name', 'Arif Santoso, M.Pd.')
            ->set('identity_type', 'NBM')
            ->set('nip', '1099887')
            ->call('save')
            ->assertHasNoErrors();

        $teacher->refresh();
        $this->assertSame('Arif Santoso, M.Pd.', $teacher->name);
        $this->assertSame('NBM', $teacher->identity_type);
        $this->assertSame('1099887', $teacher->nip);
    }

    public function test_mutation_manager_uses_modal_for_create_and_edit(): void
    {
        $admin = User::where('email', 'admin@smk.test')->firstOrFail();
        $student = Student::create(['nis' => '9501', 'name' => 'Murid Mutasi Modal']);

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Admin\StudentMutationManager::class)
            ->assertSet('showFormModal', false)
            ->call('openCreateModal')
            ->assertSet('showFormModal', true)
            ->set('student_id', $student->id)
            ->set('mutation_type', Student::STATUS_MUTASI)
            ->set('mutation_date', '2026-10-15')
            ->set('destination_school', 'SMK Awal')
            ->call('recordMutation')
            ->assertSet('showFormModal', false);

        $mutation = \App\Models\StudentMutation::where('student_id', $student->id)->firstOrFail();

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Admin\StudentMutationManager::class)
            ->call('edit', $mutation->id)
            ->assertSet('showFormModal', true)
            ->set('destination_school', 'SMK Revisi')
            ->call('recordMutation')
            ->assertSet('showFormModal', false);

        $this->assertSame('SMK Revisi', $mutation->fresh()->destination_school);
    }

    public function test_grade_upload_shows_confirmation_warning_with_filename_subject_and_classroom(): void
    {
        $teacher = User::where('email', 'guru@smk.test')->firstOrFail();
        $year = AcademicYear::active();
        $period = ReportPeriod::active();
        $subject = \App\Models\Subject::create(['code' => 'PKN2', 'name' => 'PKn']);

        \App\Models\GradeLevelSubject::create([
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

        $student = Student::create(['nis' => '9502', 'name' => 'Murid PKn']);
        $classroom->students()->attach($student->id, ['academic_year_id' => $year->id]);

        $assignment = \App\Models\TeachingAssignment::create([
            'academic_year_id' => $year->id,
            'classroom_id' => $classroom->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
        ]);

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $spreadsheet->getActiveSheet()->fromArray([
            ['nis', 'nama', 'nilai'],
            ['9502', 'Murid PKn', 90],
        ]);
        $tempPath = tempnam(sys_get_temp_dir(), 'confirm_grade_').'.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save($tempPath);

        $upload = \Illuminate\Http\UploadedFile::fake()->createWithContent(
            'nilai-pkn-x.xlsx',
            (string) file_get_contents($tempPath)
        );
        @unlink($tempPath);

        Livewire::actingAs($teacher)
            ->test(\App\Livewire\Teacher\GradeUploadManager::class)
            ->set('selectedAssignmentId', $assignment->id)
            ->set('selectedPeriodId', $period->id)
            ->set('excelFile', $upload)
            ->call('confirmImport')
            ->assertSet('showConfirmImportModal', true)
            ->assertSet('confirmFileName', 'nilai-pkn-x.xlsx')
            ->assertSee('nilai-pkn-x.xlsx')
            ->assertSee('PKn')
            ->assertSee('X TKJ 1')
            ->call('importGrades')
            ->assertSet('showConfirmImportModal', false);

        $this->assertDatabaseHas('grades', [
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'score' => 90,
        ]);
    }

    public function test_admin_can_manage_extracurriculars_per_academic_year_for_selection(): void
    {
        $admin = User::where('email', 'admin@smk.test')->firstOrFail();
        $teacher = User::where('email', 'guru@smk.test')->firstOrFail();
        $year = AcademicYear::active();

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Admin\ExtracurricularMasterManager::class)
            ->set('selectedYearId', $year->id)
            ->call('openCreateModal')
            ->set('name', 'Robotik Club')
            ->set('description', 'Ekskul robotika SMK')
            ->set('is_active', true)
            ->call('save')
            ->assertHasNoErrors();

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Admin\ExtracurricularMasterManager::class)
            ->set('selectedYearId', $year->id)
            ->call('openCreateModal')
            ->set('name', 'Nonaktif Club')
            ->set('is_active', false)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('extracurriculars', [
            'academic_year_id' => $year->id,
            'name' => 'Robotik Club',
            'is_active' => true,
        ]);

        Livewire::actingAs($teacher)
            ->test(ExtracurricularManager::class)
            ->assertSee('Robotik Club')
            ->assertDontSee('Nonaktif Club');
    }

    public function test_subject_manager_uses_modal_with_overlay_for_create_and_edit(): void
    {
        $admin = User::where('email', 'admin@smk.test')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Admin\SubjectManager::class)
            ->assertSet('showFormModal', false)
            ->call('openCreateModal')
            ->assertSet('showFormModal', true)
            ->set('code', 'IOT')
            ->set('name', 'Internet of Things')
            ->call('save')
            ->assertSet('showFormModal', false);

        $subject = \App\Models\Subject::where('code', 'IOT')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Admin\SubjectManager::class)
            ->call('edit', $subject->id)
            ->assertSet('showFormModal', true)
            ->set('name', 'IoT Terapan')
            ->call('save')
            ->assertSet('showFormModal', false);

        $this->assertSame('IoT Terapan', $subject->fresh()->name);
    }

    public function test_dashboard_displays_classroom_and_subject_average_charts_for_admin_and_teacher(): void
    {
        $admin = User::where('email', 'admin@smk.test')->firstOrFail();
        $teacher = User::where('email', 'guru@smk.test')->firstOrFail();
        $year = AcademicYear::active();
        $period = ReportPeriod::active();
        $subject = \App\Models\Subject::firstOrFail();

        $classroom = Classroom::create([
            'academic_year_id' => $year->id,
            'grade_level' => 10,
            'name' => 'X TKJ 1',
            'phase' => 'E',
            'homeroom_teacher_id' => $teacher->id,
        ]);

        $student1 = Student::create(['nis' => '9801', 'name' => 'Murid Chart 1']);
        $student2 = Student::create(['nis' => '9802', 'name' => 'Murid Chart 2']);
        $classroom->students()->attach([$student1->id, $student2->id], ['academic_year_id' => $year->id]);

        \App\Models\Grade::create([
            'academic_year_id' => $year->id,
            'report_period_id' => $period->id,
            'classroom_id' => $classroom->id,
            'subject_id' => $subject->id,
            'student_id' => $student1->id,
            'score' => 80,
            'uploaded_by' => $teacher->id,
        ]);
        \App\Models\Grade::create([
            'academic_year_id' => $year->id,
            'report_period_id' => $period->id,
            'classroom_id' => $classroom->id,
            'subject_id' => $subject->id,
            'student_id' => $student2->id,
            'score' => 90,
            'uploaded_by' => $teacher->id,
        ]);

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Dashboard::class)
            ->assertSee('Rata-rata Nilai Kelas')
            ->assertSee('Rata-rata Nilai per Mata Pelajaran')
            ->assertSee('X TKJ 1')
            ->assertSee($subject->name)
            ->assertSee('85.0');

        Livewire::actingAs($teacher)
            ->test(\App\Livewire\Dashboard::class)
            ->assertSee('Rata-rata Nilai Kelas')
            ->assertSee('Rata-rata Nilai per Mata Pelajaran')
            ->assertSee('X TKJ 1')
            ->assertSee($subject->name)
            ->assertSee('85.0');
    }

    public function test_teacher_manager_hashes_password_when_updating_existing_user(): void
    {
        $admin = User::where('email', 'admin@smk.test')->firstOrFail();
        $teacher = User::where('email', 'guru@smk.test')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Admin\TeacherManager::class)
            ->call('edit', $teacher->id)
            ->set('password', 'RahasiaBaru2026!')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertTrue(\Illuminate\Support\Facades\Auth::attempt([
            'email' => $teacher->email,
            'password' => 'RahasiaBaru2026!',
        ]));
    }

    public function test_legger_viewer_and_export_rank_students_and_enforce_homeroom_access(): void
    {
        $admin = User::where('email', 'admin@smk.test')->firstOrFail();
        $teacher = User::where('email', 'guru@smk.test')->firstOrFail();
        $otherTeacher = User::create([
            'name' => 'Guru Lain',
            'email' => 'gurulain@smk.test',
            'password' => 'password',
            'is_admin' => false,
            'is_active' => true,
        ]);

        $year = AcademicYear::active();
        $period = ReportPeriod::active();
        $school = SchoolProfile::firstOrFail();
        $subject1 = \App\Models\Subject::where('code', 'MTK')->firstOrFail();
        $subject2 = \App\Models\Subject::where('code', 'BIND')->firstOrFail();

        \App\Models\GradeLevelSubject::create([
            'academic_year_id' => $year->id,
            'grade_level' => 10,
            'subject_id' => $subject1->id,
            'sort_order' => 1,
        ]);
        \App\Models\GradeLevelSubject::create([
            'academic_year_id' => $year->id,
            'grade_level' => 10,
            'subject_id' => $subject2->id,
            'sort_order' => 2,
        ]);

        $class1 = Classroom::create([
            'academic_year_id' => $year->id,
            'grade_level' => 10,
            'name' => 'X TKJ 1',
            'phase' => 'E',
            'homeroom_teacher_id' => $teacher->id,
        ]);
        $class2 = Classroom::create([
            'academic_year_id' => $year->id,
            'grade_level' => 10,
            'name' => 'X TKJ 2',
            'phase' => 'E',
            'homeroom_teacher_id' => $otherTeacher->id,
        ]);

        $s1 = Student::create(['nis' => '9901', 'name' => 'Murid Juara']);
        $s2 = Student::create(['nis' => '9902', 'name' => 'Murid Kedua']);
        $class1->students()->attach([$s1->id, $s2->id], ['academic_year_id' => $year->id]);

        \App\Models\Grade::create([
            'academic_year_id' => $year->id,
            'report_period_id' => $period->id,
            'classroom_id' => $class1->id,
            'subject_id' => $subject1->id,
            'student_id' => $s1->id,
            'score' => 95,
            'uploaded_by' => $teacher->id,
        ]);
        \App\Models\Grade::create([
            'academic_year_id' => $year->id,
            'report_period_id' => $period->id,
            'classroom_id' => $class1->id,
            'subject_id' => $subject2->id,
            'student_id' => $s1->id,
            'score' => 90,
            'uploaded_by' => $teacher->id,
        ]);
        \App\Models\Grade::create([
            'academic_year_id' => $year->id,
            'report_period_id' => $period->id,
            'classroom_id' => $class1->id,
            'subject_id' => $subject1->id,
            'student_id' => $s2->id,
            'score' => 80,
            'uploaded_by' => $teacher->id,
        ]);

        // Wali kelas hanya melihat kelasnya sendiri (X TKJ 1), tidak melihat X TKJ 2
        Livewire::actingAs($teacher)
            ->test(\App\Livewire\LeggerViewer::class)
            ->assertSee('X TKJ 1')
            ->assertDontSee('X TKJ 2')
            ->assertSee('Murid Juara')
            ->assertSee('185')
            ->assertSee('92.50')
            ->call('downloadExcel')
            ->assertFileDownloaded();

        // Admin dapat melihat semua kelas
        Livewire::actingAs($admin)
            ->test(\App\Livewire\LeggerViewer::class)
            ->assertSee('X TKJ 1')
            ->assertSee('X TKJ 2');

        // Cek Tanggapan Orang Tua / Wali Murid pada rapor PDF
        $raporHtml = view('pdf.rapor', [
            'items' => collect([[
                'student' => $s1,
                'groupedSubjects' => collect(),
                'grades' => collect(),
                'report' => null,
            ]]),
            'classroom' => $class1,
            'period' => $period,
            'school' => $school,
            'printPlace' => 'Kota Contoh',
            'printDate' => '18 Desember 2026',
        ])->render();

        $this->assertStringContainsString('Tanggapan Orang Tua / Wali Murid', $raporHtml);
    }

    public function test_admin_can_toggle_active_and_delete_teacher_but_not_self(): void
    {
        $admin = User::where('email', 'admin@smk.test')->firstOrFail();
        $teacher = User::where('email', 'guru@smk.test')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Admin\TeacherManager::class)
            ->call('toggleActive', $admin->id)
            ->call('delete', $admin->id);

        $this->assertTrue($admin->fresh()->is_active);
        $this->assertDatabaseHas('users', ['id' => $admin->id]);

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Admin\TeacherManager::class)
            ->call('toggleActive', $teacher->id);

        $this->assertFalse($teacher->fresh()->is_active);

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Admin\TeacherManager::class)
            ->call('delete', $teacher->id);

        $this->assertDatabaseMissing('users', ['id' => $teacher->id]);
    }

    public function test_admin_can_download_classroom_template_and_import_classrooms_from_excel(): void
    {
        $admin = User::where('email', 'admin@smk.test')->firstOrFail();
        $teacher = User::where('email', 'guru@smk.test')->firstOrFail();
        $year = AcademicYear::active();
        $major = \App\Models\Major::create(['code' => 'TKJ', 'name' => 'Teknik Komputer dan Jaringan']);

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Admin\ClassroomManager::class)
            ->call('downloadTemplate')
            ->assertFileDownloaded('template-data-kelas.xlsx');

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $spreadsheet->getActiveSheet()->fromArray([
            ['nama_kelas', 'tingkat', 'kode_jurusan', 'fase', 'email_wali_kelas'],
            ['X TKJ 1', '10', 'TKJ', 'E', $teacher->email],
            ['XI TKJ 1', 'XI', 'TKJ', '', ''],
        ]);
        $tempPath = tempnam(sys_get_temp_dir(), 'classrooms_import_').'.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save($tempPath);

        $upload = \Illuminate\Http\UploadedFile::fake()->createWithContent(
            'kelas.xlsx',
            (string) file_get_contents($tempPath)
        );
        @unlink($tempPath);

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Admin\ClassroomManager::class)
            ->set('selectedYearId', $year->id)
            ->set('excelFile', $upload)
            ->call('importExcel')
            ->assertSet('createdCount', 2)
            ->assertSet('updatedCount', 0)
            ->assertHasNoErrors();

        $this->assertDatabaseHas('classrooms', [
            'academic_year_id' => $year->id,
            'name' => 'X TKJ 1',
            'grade_level' => 10,
            'major_id' => $major->id,
            'phase' => 'E',
            'homeroom_teacher_id' => $teacher->id,
        ]);

        $this->assertDatabaseHas('classrooms', [
            'academic_year_id' => $year->id,
            'name' => 'XI TKJ 1',
            'grade_level' => 11,
            'major_id' => $major->id,
            'phase' => 'F',
        ]);
    }

    public function test_grade_level_curriculum_can_reorder_subjects_via_drag_and_drop(): void
    {
        $admin = User::where('email', 'admin@smk.test')->firstOrFail();
        $year = AcademicYear::active();
        $sub1 = \App\Models\Subject::where('code', 'PAI')->firstOrFail();
        $sub2 = \App\Models\Subject::where('code', 'MTK')->firstOrFail();
        $sub3 = \App\Models\Subject::where('code', 'BIND')->firstOrFail();

        $g1 = \App\Models\GradeLevelSubject::create([
            'academic_year_id' => $year->id,
            'grade_level' => 10,
            'subject_id' => $sub1->id,
            'sort_order' => 1,
        ]);
        $g2 = \App\Models\GradeLevelSubject::create([
            'academic_year_id' => $year->id,
            'grade_level' => 10,
            'subject_id' => $sub2->id,
            'sort_order' => 2,
        ]);
        $g3 = \App\Models\GradeLevelSubject::create([
            'academic_year_id' => $year->id,
            'grade_level' => 10,
            'subject_id' => $sub3->id,
            'sort_order' => 3,
        ]);

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Admin\GradeLevelCurriculum::class)
            ->call('reorderSubjects', [$g3->id, $g1->id, $g2->id])
            ->assertHasNoErrors();

        $this->assertSame(1, $g3->fresh()->sort_order);
        $this->assertSame(2, $g1->fresh()->sort_order);
        $this->assertSame(3, $g2->fresh()->sort_order);
    }

    public function test_bulk_students_and_grades_import_handle_large_datasets_efficiently(): void
    {
        $teacher = User::where('email', 'guru@smk.test')->firstOrFail();
        $year = AcademicYear::active();
        $period = ReportPeriod::active();
        $subject = \App\Models\Subject::firstOrFail();

        $classroom = Classroom::create([
            'academic_year_id' => $year->id,
            'grade_level' => 10,
            'name' => 'X TKJ 1',
            'phase' => 'E',
            'homeroom_teacher_id' => $teacher->id,
        ]);

        // 1. Test bulk student import (550 students)
        $studentRows = [
            ['Data Murid'],
            ['NO', 'NAMA', 'NIS', 'NISN', 'Laki-laki/Perempuan'],
        ];
        for ($i = 1; $i <= 550; $i++) {
            $nis = 'BULK'.str_pad((string) $i, 4, '0', STR_PAD_LEFT);
            $studentRows[] = [$i, "Murid Bulk {$i}", $nis, "0099{$i}", 'Laki-laki'];
        }

        $studentSpreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $studentSpreadsheet->getActiveSheet()->fromArray($studentRows);
        $studentPath = tempnam(sys_get_temp_dir(), 'bulk_students_').'.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($studentSpreadsheet))->save($studentPath);

        $studentsImport = new \App\Imports\StudentsImport();
        \Maatwebsite\Excel\Facades\Excel::import($studentsImport, $studentPath);
        @unlink($studentPath);

        $this->assertSame(550, $studentsImport->createdCount);
        $this->assertSame(550, Student::where('nis', 'like', 'BULK%')->count());

        // Enroll all 550 students to classroom
        $studentIds = Student::where('nis', 'like', 'BULK%')->pluck('id');
        $attachData = $studentIds->mapWithKeys(fn ($id) => [$id => ['academic_year_id' => $year->id]])->all();
        $classroom->students()->attach($attachData);

        // 2. Test bulk grades import (550 rows -> crosses 500 chunk boundary)
        $gradeRows = [['nis', 'nama', 'nilai']];
        for ($i = 1; $i <= 550; $i++) {
            $nis = 'BULK'.str_pad((string) $i, 4, '0', STR_PAD_LEFT);
            $gradeRows[] = [$nis, "Murid Bulk {$i}", 80 + ($i % 20)];
        }

        $gradeSpreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $gradeSpreadsheet->getActiveSheet()->fromArray($gradeRows);
        $gradePath = tempnam(sys_get_temp_dir(), 'bulk_grades_').'.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($gradeSpreadsheet))->save($gradePath);

        $gradesImport = new \App\Imports\GradesImport($period, $classroom, $subject, $teacher->id);
        \Maatwebsite\Excel\Facades\Excel::import($gradesImport, $gradePath);
        @unlink($gradePath);

        $this->assertSame(550, $gradesImport->importedCount);
        $this->assertSame(0, $gradesImport->skippedCount);
        $this->assertSame(550, \App\Models\Grade::where('classroom_id', $classroom->id)->count());
    }

    public function test_teacher_and_student_managers_paginate_and_filter_by_major_and_classroom(): void
    {
        $admin = User::where('email', 'admin@smk.test')->firstOrFail();
        $year = AcademicYear::active();

        $tkj = \App\Models\Major::create(['code' => 'TKJ', 'name' => 'Teknik Komputer dan Jaringan']);
        $rpl = \App\Models\Major::create(['code' => 'RPL', 'name' => 'Rekayasa Perangkat Lunak']);

        $classTkj = Classroom::create(['academic_year_id' => $year->id, 'major_id' => $tkj->id, 'grade_level' => 10, 'name' => 'X TKJ 1', 'phase' => 'E']);
        $classRpl = Classroom::create(['academic_year_id' => $year->id, 'major_id' => $rpl->id, 'grade_level' => 10, 'name' => 'X RPL 1', 'phase' => 'E']);

        $sTkj = Student::create(['nis' => 'PG-001', 'name' => 'Murid TKJ']);
        $sRpl = Student::create(['nis' => 'PG-002', 'name' => 'Murid RPL']);
        $classTkj->students()->attach($sTkj->id, ['academic_year_id' => $year->id]);
        $classRpl->students()->attach($sRpl->id, ['academic_year_id' => $year->id]);

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Admin\StudentManager::class)
            ->set('majorFilter', $tkj->id)
            ->assertSee('Murid TKJ')
            ->assertDontSee('Murid RPL')
            ->set('majorFilter', null)
            ->set('classroomFilter', $classRpl->id)
            ->assertSee('Murid RPL')
            ->assertDontSee('Murid TKJ');

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Admin\TeacherManager::class)
            ->set('search', 'Arif')
            ->assertSee('Arif Santoso')
            ->assertDontSee('Administrator Sekolah');
    }

    public function test_admin_can_reorder_subject_groups_for_rapor_printing(): void
    {
        $admin = User::where('email', 'admin@smk.test')->firstOrFail();
        $year = AcademicYear::active();
        $period = ReportPeriod::active();
        $school = SchoolProfile::firstOrFail();

        $mulok = \App\Models\Subject::create([
            'code' => 'MULOK1',
            'name' => 'Bahasa Jawa',
            'group_name' => 'Muatan Lokal',
        ]);
        $umum = \App\Models\Subject::where('code', 'BIND')->firstOrFail();
        $kejuruan = \App\Models\Subject::where('code', 'MTK')->firstOrFail();

        $classroom = Classroom::create([
            'academic_year_id' => $year->id,
            'grade_level' => 10,
            'name' => 'X TKJ 1',
            'phase' => 'E',
        ]);
        $student = Student::create(['nis' => 'GRP-001', 'name' => 'Murid Kelompok']);
        $classroom->students()->attach($student->id, ['academic_year_id' => $year->id]);

        \App\Models\GradeLevelSubject::create(['academic_year_id' => $year->id, 'grade_level' => 10, 'subject_id' => $umum->id, 'sort_order' => 1]);
        \App\Models\GradeLevelSubject::create(['academic_year_id' => $year->id, 'grade_level' => 10, 'subject_id' => $kejuruan->id, 'sort_order' => 2]);
        \App\Models\GradeLevelSubject::create(['academic_year_id' => $year->id, 'grade_level' => 10, 'subject_id' => $mulok->id, 'sort_order' => 3]);

        $customOrder = [
            'Muatan Lokal',
            'B. Mata Pelajaran Kejuruan',
            'A. Mata Pelajaran Umum',
        ];

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Admin\AcademicYearManager::class)
            ->call('openLayoutSettings', $period->id)
            ->call('reorderGroups', $customOrder)
            ->call('saveLayoutSettings')
            ->assertHasNoErrors();

        $period->refresh();
        $layout = $period->layoutConfig();
        $this->assertSame($customOrder, $layout['group_order']);

        $groupOrder = $layout['group_order'];
        $groupedSubjects = $classroom->curriculumSubjects()
            ->groupBy(fn ($gls) => $gls->displayGroupName())
            ->sortBy(function ($items, string $groupName) use ($groupOrder): int {
                $pos = array_search($groupName, $groupOrder, true);

                return $pos === false ? 9999 : $pos;
            });

        $html = view('pdf.rapor', [
            'items' => collect([[
                'student' => $student,
                'groupedSubjects' => $groupedSubjects,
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

        $posMulok = strpos($html, 'Muatan Lokal');
        $posKejuruan = strpos($html, 'B. Mata Pelajaran Kejuruan');
        $posUmum = strpos($html, 'A. Mata Pelajaran Umum');

        $this->assertNotFalse($posMulok);
        $this->assertNotFalse($posKejuruan);
        $this->assertNotFalse($posUmum);
        $this->assertTrue($posMulok < $posKejuruan && $posKejuruan < $posUmum);
    }

    public function test_homeroom_teacher_can_edit_own_class_students_and_manage_own_class_mutations_only(): void
    {
        $homeroom = User::where('email', 'guru@smk.test')->firstOrFail();
        $otherTeacher = User::create([
            'name' => 'Wali Lain',
            'email' => 'walilain@smk.test',
            'password' => 'password',
            'is_admin' => false,
            'is_active' => true,
        ]);

        $year = AcademicYear::active();
        $ownClass = Classroom::create([
            'academic_year_id' => $year->id,
            'grade_level' => 10,
            'name' => 'X TKJ 1',
            'phase' => 'E',
            'homeroom_teacher_id' => $homeroom->id,
        ]);
        $otherClass = Classroom::create([
            'academic_year_id' => $year->id,
            'grade_level' => 10,
            'name' => 'X TKJ 2',
            'phase' => 'E',
            'homeroom_teacher_id' => $otherTeacher->id,
        ]);

        $ownStudent = Student::create(['nis' => 'WK-001', 'name' => 'Murid Perwalian']);
        $otherStudent = Student::create(['nis' => 'WK-002', 'name' => 'Murid Kelas Lain']);
        $ownClass->students()->attach($ownStudent->id, ['academic_year_id' => $year->id]);
        $otherClass->students()->attach($otherStudent->id, ['academic_year_id' => $year->id]);

        // Dapat mengakses daftar murid & mutasi kelasnya
        $this->actingAs($homeroom)->get(route('admin.students'))->assertOk();
        $this->actingAs($homeroom)->get(route('admin.mutations'))->assertOk();

        // Bisa edit murid kelasnya, tidak bisa hapus atau edit murid kelas lain
        Livewire::actingAs($homeroom)
            ->test(\App\Livewire\Admin\StudentManager::class)
            ->assertSee('Murid Perwalian')
            ->assertDontSee('Murid Kelas Lain')
            ->call('edit', $ownStudent->id)
            ->set('name', 'Murid Perwalian Revisi')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Murid Perwalian Revisi', $ownStudent->fresh()->name);

        Livewire::actingAs($homeroom)
            ->test(\App\Livewire\Admin\StudentManager::class)
            ->call('edit', $otherStudent->id)
            ->assertForbidden();

        Livewire::actingAs($homeroom)
            ->test(\App\Livewire\Admin\StudentManager::class)
            ->call('delete', $ownStudent->id)
            ->assertForbidden();

        // Bisa mutasi murid kelasnya, tidak bisa mutasi murid kelas lain
        Livewire::actingAs($homeroom)
            ->test(\App\Livewire\Admin\StudentMutationManager::class)
            ->call('openCreateModal')
            ->set('student_id', $ownStudent->id)
            ->set('mutation_type', Student::STATUS_MUTASI)
            ->set('mutation_date', '2026-10-20')
            ->call('recordMutation')
            ->assertHasNoErrors();

        $this->assertSame(Student::STATUS_MUTASI, $ownStudent->fresh()->status);

        Livewire::actingAs($homeroom)
            ->test(\App\Livewire\Admin\StudentMutationManager::class)
            ->call('openCreateModal')
            ->set('student_id', $otherStudent->id)
            ->set('mutation_type', Student::STATUS_MUTASI)
            ->set('mutation_date', '2026-10-20')
            ->call('recordMutation')
            ->assertForbidden();
    }

    public function test_admin_can_delete_grades_by_year_classroom_and_subject(): void
    {
        $admin = User::where('email', 'admin@smk.test')->firstOrFail();
        $teacher = User::where('email', 'guru@smk.test')->firstOrFail();
        $year = AcademicYear::active();
        $period = ReportPeriod::active();
        $mtk = \App\Models\Subject::where('code', 'MTK')->firstOrFail();
        $bind = \App\Models\Subject::where('code', 'BIND')->firstOrFail();

        $c1 = Classroom::create(['academic_year_id' => $year->id, 'grade_level' => 10, 'name' => 'X TKJ 1', 'phase' => 'E']);
        $c2 = Classroom::create(['academic_year_id' => $year->id, 'grade_level' => 10, 'name' => 'X TKJ 2', 'phase' => 'E']);
        $student = Student::create(['nis' => 'DEL-01', 'name' => 'Murid Nilai']);

        \App\Models\Grade::create([
            'academic_year_id' => $year->id,
            'report_period_id' => $period->id,
            'classroom_id' => $c1->id,
            'subject_id' => $mtk->id,
            'student_id' => $student->id,
            'score' => 85,
            'uploaded_by' => $teacher->id,
        ]);
        \App\Models\Grade::create([
            'academic_year_id' => $year->id,
            'report_period_id' => $period->id,
            'classroom_id' => $c1->id,
            'subject_id' => $bind->id,
            'student_id' => $student->id,
            'score' => 90,
            'uploaded_by' => $teacher->id,
        ]);
        \App\Models\Grade::create([
            'academic_year_id' => $year->id,
            'report_period_id' => $period->id,
            'classroom_id' => $c2->id,
            'subject_id' => $mtk->id,
            'student_id' => $student->id,
            'score' => 88,
            'uploaded_by' => $teacher->id,
        ]);

        // Non-admin tidak boleh akses
        $this->actingAs($teacher)->get(route('admin.grades.cleanup'))->assertForbidden();

        // Hapus hanya MTK di X TKJ 1 pada tahun ajaran aktif
        Livewire::actingAs($admin)
            ->test(\App\Livewire\Admin\GradeCleanupManager::class)
            ->set('selectedYearId', $year->id)
            ->set('selectedClassroomId', $c1->id)
            ->set('selectedSubjectId', $mtk->id)
            ->call('deleteFiltered')
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('grades', [
            'classroom_id' => $c1->id,
            'subject_id' => $mtk->id,
        ]);
        $this->assertDatabaseHas('grades', [
            'classroom_id' => $c1->id,
            'subject_id' => $bind->id,
        ]);
        $this->assertDatabaseHas('grades', [
            'classroom_id' => $c2->id,
            'subject_id' => $mtk->id,
        ]);
    }
}
