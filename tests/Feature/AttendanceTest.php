<?php

namespace Tests\Feature;

use App\Livewire\Admin\AttendanceMonitor;
use App\Livewire\Homeroom\AttendanceManager;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_homeroom_teacher_can_input_and_update_daily_attendance(): void
    {
        $teacher = User::where('email', 'guru@smk.test')->firstOrFail();
        $year = AcademicYear::active();
        $classroom = Classroom::create([
            'academic_year_id' => $year->id,
            'name' => 'X TKJ 1',
            'grade_level' => 10,
            'homeroom_teacher_id' => $teacher->id,
        ]);

        $student1 = Student::create(['nis' => '70001', 'name' => 'Siswa Satu']);
        $student2 = Student::create(['nis' => '70002', 'name' => 'Siswa Dua']);
        $classroom->students()->attach($student1->id, ['academic_year_id' => $year->id]);
        $classroom->students()->attach($student2->id, ['academic_year_id' => $year->id]);

        Livewire::actingAs($teacher)
            ->test(AttendanceManager::class)
            ->set('selectedClassroomId', $classroom->id)
            ->set('date', '2026-12-10')
            ->set("entries.{$student1->id}.status", 'S')
            ->set("entries.{$student1->id}.note", 'Demam')
            ->set("entries.{$student2->id}.status", 'I')
            ->set("entries.{$student2->id}.note", 'Urusan keluarga')
            ->call('saveAttendance')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('attendances', [
            'classroom_id' => $classroom->id,
            'student_id' => $student1->id,
            'date' => '2026-12-10 00:00:00',
            'status' => 'S',
            'note' => 'Demam',
        ]);

        // Ubah siswa 2 menjadi Hadir ('') -> record harus dihapus
        Livewire::actingAs($teacher)
            ->test(AttendanceManager::class)
            ->set('selectedClassroomId', $classroom->id)
            ->set('date', '2026-12-10')
            ->set("entries.{$student2->id}.status", '')
            ->call('saveAttendance')
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('attendances', [
            'classroom_id' => $classroom->id,
            'student_id' => $student2->id,
            'date' => '2026-12-10 00:00:00',
        ]);
    }

    public function test_homeroom_teacher_cannot_save_attendance_for_other_classroom(): void
    {
        $teacher = User::where('email', 'guru@smk.test')->firstOrFail();
        $year = AcademicYear::active();

        $otherClassroom = Classroom::create([
            'academic_year_id' => $year->id,
            'name' => 'XII TKJ 9',
            'grade_level' => 12,
        ]);

        Livewire::actingAs($teacher)
            ->test(AttendanceManager::class)
            ->set('selectedClassroomId', $otherClassroom->id)
            ->call('saveAttendance')
            ->assertForbidden();
    }

    public function test_homeroom_teacher_can_view_recap_per_date_range(): void
    {
        $teacher = User::where('email', 'guru@smk.test')->firstOrFail();
        $year = AcademicYear::active();
        $classroom = Classroom::create([
            'academic_year_id' => $year->id,
            'name' => 'X TKJ 1',
            'grade_level' => 10,
            'homeroom_teacher_id' => $teacher->id,
        ]);

        $student = Student::create(['nis' => '70003', 'name' => 'Siswa Rekap']);
        $classroom->students()->attach($student->id, ['academic_year_id' => $year->id]);

        Attendance::create([
            'classroom_id' => $classroom->id,
            'student_id' => $student->id,
            'date' => '2026-12-02',
            'status' => 'S',
            'note' => 'Flu',
            'recorded_by' => $teacher->id,
        ]);
        Attendance::create([
            'classroom_id' => $classroom->id,
            'student_id' => $student->id,
            'date' => '2026-12-05',
            'status' => 'A',
            'note' => 'Tanpa kabar',
            'recorded_by' => $teacher->id,
        ]);
        // Di luar range
        Attendance::create([
            'classroom_id' => $classroom->id,
            'student_id' => $student->id,
            'date' => '2026-11-20',
            'status' => 'I',
            'note' => 'Luar range',
            'recorded_by' => $teacher->id,
        ]);

        Livewire::actingAs($teacher)
            ->test(AttendanceManager::class)
            ->set('selectedClassroomId', $classroom->id)
            ->call('setTab', 'recap')
            ->set('startDate', '2026-12-01')
            ->set('endDate', '2026-12-10')
            ->assertSee('SISWA REKAP')
            ->assertSee('Flu')
            ->assertSee('Tanpa kabar')
            ->assertDontSee('Luar range');
    }

    public function test_admin_can_monitor_all_classrooms_with_filters_and_non_admin_is_blocked(): void
    {
        $admin = User::where('email', 'admin@smk.test')->firstOrFail();
        $teacher = User::where('email', 'guru@smk.test')->firstOrFail();
        $year = AcademicYear::active();

        $this->actingAs($teacher)
            ->get(route('admin.attendance'))
            ->assertForbidden();

        $room10 = Classroom::create([
            'academic_year_id' => $year->id,
            'name' => 'X RPL 8',
            'grade_level' => 10,
        ]);
        $room11 = Classroom::create([
            'academic_year_id' => $year->id,
            'name' => 'XI RPL 8',
            'grade_level' => 11,
        ]);

        $student10 = Student::create(['nis' => '80010', 'name' => 'Murid Sepuluh']);
        $student11 = Student::create(['nis' => '80011', 'name' => 'Murid Sebelas']);

        Attendance::create([
            'classroom_id' => $room10->id,
            'student_id' => $student10->id,
            'date' => '2026-12-10',
            'status' => 'S',
            'note' => 'Sakit perut',
            'recorded_by' => $teacher->id,
        ]);
        Attendance::create([
            'classroom_id' => $room11->id,
            'student_id' => $student11->id,
            'date' => '2026-12-10',
            'status' => 'A',
            'note' => 'Alpa',
            'recorded_by' => $teacher->id,
        ]);

        Livewire::actingAs($admin)
            ->test(AttendanceMonitor::class)
            ->set('startDate', '2026-12-01')
            ->set('endDate', '2026-12-14')
            ->assertSee('MURID SEPULUH')
            ->assertSee('MURID SEBELAS')
            ->set('gradeLevel', '10')
            ->assertSee('MURID SEPULUH')
            ->assertDontSee('MURID SEBELAS')
            ->set('gradeLevel', '')
            ->set('statusFilter', 'A')
            ->assertSee('MURID SEBELAS')
            ->assertDontSee('MURID SEPULUH')
            ->set('statusFilter', '')
            ->set('search', '80010')
            ->assertSee('MURID SEPULUH')
            ->assertDontSee('MURID SEBELAS');
    }
}
