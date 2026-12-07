<?php

namespace Tests\Feature;

use App\Exports\StudentTemplateExport;
use App\Imports\StudentsImport;
use App\Livewire\Admin\StudentManager;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class StudentImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_can_import_from_reference_excel_file_and_update_by_nis(): void
    {
        $path = base_path('referensi/revisi/Input data siswa.xlsx');
        $this->assertFileExists($path);

        $import = new StudentsImport;
        Excel::import($import, $path);

        $this->assertGreaterThan(0, $import->createdCount);
        $this->assertSame(0, $import->updatedCount);

        $student = Student::where('nis', '14570')->firstOrFail();
        $this->assertSame('Andrean Maulana Yusuf', $student->name);
        $this->assertSame('3094473895', $student->nisn);
        $this->assertSame('Laki-laki', $student->gender);
        $this->assertSame('Magelang', $student->birth_place);
        $this->assertSame('2009-12-07', $student->birth_date?->format('Y-m-d'));
        $this->assertSame('Anak Kandung', $student->family_status);
        $this->assertSame('2', $student->child_order);
        $this->assertSame('SMPN 2 Candimulyo', $student->previous_school);
        $this->assertSame('X', $student->accepted_class);
        $this->assertSame('2025-07-14', $student->accepted_date?->format('Y-m-d'));
        $this->assertSame('Budi Priyatno', $student->father_name);
        $this->assertSame('Paryati', $student->mother_name);
        $this->assertSame('85729819435', $student->parent_phone);
        $this->assertSame('2025', $student->diploma_year);
        $this->assertSame('121202525411126', $student->diploma_number);

        // Re-import with updated data for existing NIS 14570
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['Data Murid'],
            ['NO', 'NAMA', 'NIS', 'NISN', 'Laki-laki/Perempuan', 'Tmp. Lahir', 'Tgl Lahir', 'Agama', 'Status', 'Anak ke', 'Alamat Murid'],
            [1, 'Andrean Maulana Yusuf Updated', '14570', '3094473895', 'Laki-laki', 'Magelang', '7 Desember 2009', 'Islam', 'Anak Kandung', '2', 'Alamat Baru'],
        ]);

        $tempPath = tempnam(sys_get_temp_dir(), 'student_update_').'.xlsx';
        (new Xlsx($spreadsheet))->save($tempPath);

        $updateImport = new StudentsImport;
        Excel::import($updateImport, $tempPath);
        @unlink($tempPath);

        $this->assertSame(0, $updateImport->createdCount);
        $this->assertSame(1, $updateImport->updatedCount);

        $student->refresh();
        $this->assertSame('Andrean Maulana Yusuf Updated', $student->name);
        $this->assertSame('Alamat Baru', $student->address);
    }

    public function test_admin_can_download_student_import_template(): void
    {
        $admin = User::where('email', 'admin@smk.test')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(StudentManager::class)
            ->call('downloadTemplate')
            ->assertFileDownloaded('template-data-murid.xlsx');
    }

    public function test_student_manager_lists_students_without_classroom_assignment(): void
    {
        $admin = User::where('email', 'admin@smk.test')->firstOrFail();
        Student::create([
            'nis' => 'NIS-UNASSIGNED',
            'name' => 'Murid Belum Ditempatkan',
        ]);

        Livewire::actingAs($admin)
            ->test(StudentManager::class)
            ->assertSee('Murid Belum Ditempatkan');
    }

    public function test_student_import_assigns_roster_and_skips_unknown_roster(): void
    {
        $academicYear = AcademicYear::query()->where('is_active', true)->firstOrFail();
        $firstClassroom = Classroom::create([
            'academic_year_id' => $academicYear->id,
            'grade_level' => 10,
            'name' => 'X RPL 1',
            'phase' => 'E',
        ]);
        $secondClassroom = Classroom::create([
            'academic_year_id' => $academicYear->id,
            'grade_level' => 10,
            'name' => 'X RPL 2',
            'phase' => 'E',
        ]);

        $header = array_fill(0, 32, '');
        $header[1] = 'NAMA';
        $header[2] = 'NIS';
        $header[31] = 'Rombel';

        $firstRow = array_fill(0, 32, '');
        $firstRow[1] = 'Murid Satu';
        $firstRow[2] = 'NIS-001';
        $firstRow[31] = $firstClassroom->name;

        $secondRow = array_fill(0, 32, '');
        $secondRow[1] = 'Murid Dua';
        $secondRow[2] = 'NIS-002';
        $secondRow[31] = $secondClassroom->name;

        $invalidRow = array_fill(0, 32, '');
        $invalidRow[1] = 'Murid Tanpa Rombel Valid';
        $invalidRow[2] = 'NIS-003';
        $invalidRow[31] = 'X RPL 99';

        $import = new StudentsImport;
        $import->collection(collect([
            ['Data Murid'],
            $header,
            $firstRow,
            $secondRow,
            $invalidRow,
        ]));

        $this->assertSame(2, $import->createdCount);
        $this->assertSame(1, $import->skippedCount);
        $this->assertSame(1, count($import->errors));
        $this->assertDatabaseHas('classroom_student', [
            'academic_year_id' => $academicYear->id,
            'classroom_id' => $firstClassroom->id,
            'student_id' => Student::where('nis', 'NIS-001')->value('id'),
        ]);
        $this->assertDatabaseHas('classroom_student', [
            'academic_year_id' => $academicYear->id,
            'classroom_id' => $secondClassroom->id,
            'student_id' => Student::where('nis', 'NIS-002')->value('id'),
        ]);
        $this->assertDatabaseMissing('students', ['nis' => 'NIS-003']);
        $this->assertStringContainsString('X RPL 99', $import->errors[0]);

        $movedRow = $firstRow;
        $movedRow[31] = $secondClassroom->name;
        $reimport = new StudentsImport;
        $reimport->collection(collect([
            ['Data Murid'],
            $header,
            $movedRow,
        ]));

        $this->assertSame(1, $reimport->updatedCount);
        $this->assertDatabaseMissing('classroom_student', [
            'academic_year_id' => $academicYear->id,
            'classroom_id' => $firstClassroom->id,
            'student_id' => Student::where('nis', 'NIS-001')->value('id'),
        ]);
        $this->assertDatabaseHas('classroom_student', [
            'academic_year_id' => $academicYear->id,
            'classroom_id' => $secondClassroom->id,
            'student_id' => Student::where('nis', 'NIS-001')->value('id'),
        ]);
    }

    public function test_student_template_includes_roster_column_without_shifting_existing_columns(): void
    {
        $template = (new StudentTemplateExport)->array();

        $this->assertSame('ASAL SEKOLAH', $template[1][30]);
        $this->assertSame('Rombel', $template[1][31]);
    }
}
