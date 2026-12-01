<?php

namespace Tests\Feature;

use App\Imports\StudentsImport;
use App\Livewire\Admin\StudentManager;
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

        $import = new StudentsImport();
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
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['Data Murid'],
            ['NO', 'NAMA', 'NIS', 'NISN', 'Laki-laki/Perempuan', 'Tmp. Lahir', 'Tgl Lahir', 'Agama', 'Status', 'Anak ke', 'Alamat Murid'],
            [1, 'Andrean Maulana Yusuf Updated', '14570', '3094473895', 'Laki-laki', 'Magelang', '7 Desember 2009', 'Islam', 'Anak Kandung', '2', 'Alamat Baru'],
        ]);

        $tempPath = tempnam(sys_get_temp_dir(), 'student_update_').'.xlsx';
        (new Xlsx($spreadsheet))->save($tempPath);

        $updateImport = new StudentsImport();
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
}
