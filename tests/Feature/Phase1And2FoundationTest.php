<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\ReportPeriod;
use App\Models\Subject;
use App\Models\TeachingAssignment;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Phase1And2FoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_sqlite_foreign_keys_are_enabled(): void
    {
        $result = DB::selectOne('PRAGMA foreign_keys');

        $this->assertSame(1, (int) ($result->foreign_keys ?? 0));
    }

    public function test_database_seeder_populates_core_smk_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('users', [
            'email' => 'admin@smk.test',
            'is_admin' => true,
        ]);

        $this->assertDatabaseHas('school_profiles', [
            'name' => 'SMK MUHAMMADIYAH MUNGKID',
        ]);

        $academicYear = AcademicYear::active();
        $this->assertNotNull($academicYear);
        $this->assertSame('2026/2027', $academicYear->name);
        $this->assertCount(4, $academicYear->reportPeriods);
    }

    public function test_report_period_rules_for_gasal_and_genap(): void
    {
        $this->seed(DatabaseSeeder::class);
        $year = AcademicYear::active();

        $midGasal = $year->reportPeriods()
            ->where('semester', ReportPeriod::SEMESTER_GASAL)
            ->where('report_type', ReportPeriod::TYPE_TENGAH_SEMESTER)
            ->firstOrFail();

        $finalGasal = $year->reportPeriods()
            ->where('semester', ReportPeriod::SEMESTER_GASAL)
            ->where('report_type', ReportPeriod::TYPE_AKHIR_SEMESTER)
            ->firstOrFail();

        $finalGenap = $year->reportPeriods()
            ->where('semester', ReportPeriod::SEMESTER_GENAP)
            ->where('report_type', ReportPeriod::TYPE_AKHIR_SEMESTER)
            ->firstOrFail();

        $this->assertFalse($midGasal->requiresPrincipalSignature());
        $this->assertFalse($midGasal->supportsPromotion());
        $this->assertSame('Tengah Semester Gasal', $midGasal->label());

        $this->assertFalse($finalGasal->requiresPrincipalSignature());
        $this->assertFalse($finalGasal->supportsPromotion());
        $this->assertSame('Akhir Semester Gasal', $finalGasal->label());

        $this->assertTrue($finalGenap->requiresPrincipalSignature());
        $this->assertTrue($finalGenap->supportsPromotion());
        $this->assertSame('Akhir Semester Genap', $finalGenap->label());
    }

    public function test_user_role_helpers_detect_admin_homeroom_and_subject_teacher(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@smk.test')->firstOrFail();
        $teacher = User::where('email', 'guru@smk.test')->firstOrFail();
        $year = AcademicYear::active();
        $subject = Subject::firstOrFail();

        $classroom = Classroom::create([
            'academic_year_id' => $year->id,
            'grade_level' => 10,
            'name' => 'X TKJ 1',
            'phase' => 'E',
            'homeroom_teacher_id' => $teacher->id,
        ]);

        TeachingAssignment::create([
            'academic_year_id' => $year->id,
            'classroom_id' => $classroom->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
        ]);

        $this->assertTrue($admin->isAdmin());
        $this->assertFalse($teacher->isAdmin());
        $this->assertTrue($teacher->isHomeroomTeacher($year->id));
        $this->assertTrue($teacher->isSubjectTeacher($year->id));
    }
}
