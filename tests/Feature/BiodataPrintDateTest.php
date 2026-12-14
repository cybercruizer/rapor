<?php

namespace Tests\Feature;

use App\Livewire\Admin\AcademicYearManager;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\ReportPeriod;
use App\Models\Student;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BiodataPrintDateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_can_save_distinct_biodata_dates_per_grade_level(): void
    {
        $admin = User::where('email', 'admin@smk.test')->firstOrFail();
        $period = ReportPeriod::active();

        Livewire::actingAs($admin)
            ->test(AcademicYearManager::class)
            ->set("periodPlaces.{$period->id}", 'Magelang')
            ->set("periodDates.{$period->id}", '2026-12-18')
            ->set("periodBiodataDates.{$period->id}.10", '2026-07-15')
            ->set("periodBiodataDates.{$period->id}.11", '2026-07-16')
            ->set("periodBiodataDates.{$period->id}.12", '')
            ->call('savePeriodMeta', $period->id)
            ->assertHasNoErrors();

        $period->refresh();

        $this->assertSame('2026-12-18', $period->report_date?->format('Y-m-d'));
        $this->assertSame([
            '10' => '2026-07-15',
            '11' => '2026-07-16',
        ], $period->biodata_dates);

        $this->assertSame('2026-07-15', $period->biodataDateForGradeLevel(10)?->format('Y-m-d'));
        $this->assertSame('2026-07-16', $period->biodataDateForGradeLevel(11)?->format('Y-m-d'));
        // Fallback ke report_date jika tingkat 12 tidak diisi
        $this->assertSame('2026-12-18', $period->biodataDateForGradeLevel(12)?->format('Y-m-d'));
    }

    public function test_biodata_pdf_uses_grade_level_biodata_date_separate_from_rapor_date(): void
    {
        $teacher = User::where('email', 'guru@smk.test')->firstOrFail();
        $year = AcademicYear::active();
        $period = ReportPeriod::active();

        $period->update([
            'report_place' => 'Magelang',
            'report_date' => '2026-12-18',
            'biodata_dates' => [
                '10' => '2026-07-15',
                '11' => '2026-07-16',
            ],
        ]);

        $classroom10 = Classroom::create([
            'academic_year_id' => $year->id,
            'name' => 'X TKJ 9',
            'grade_level' => 10,
            'homeroom_teacher_id' => $teacher->id,
        ]);
        $student10 = Student::create([
            'nis' => '90010',
            'name' => 'Murid Tingkat 10',
        ]);
        $classroom10->students()->attach($student10->id, ['academic_year_id' => $year->id]);

        $classroom11 = Classroom::create([
            'academic_year_id' => $year->id,
            'name' => 'XI TKJ 9',
            'grade_level' => 11,
            'homeroom_teacher_id' => $teacher->id,
        ]);
        $student11 = Student::create([
            'nis' => '90011',
            'name' => 'Murid Tingkat 11',
        ]);
        $classroom11->students()->attach($student11->id, ['academic_year_id' => $year->id]);

        $capturedDates = [];
        $fakePdf = \Mockery::mock(\Barryvdh\DomPDF\PDF::class);
        $fakePdf->shouldReceive('setPaper')->andReturnSelf();
        $fakePdf->shouldReceive('stream')->andReturn(response('%PDF-FAKE%', 200, ['Content-Type' => 'application/pdf']));

        Pdf::shouldReceive('loadView')
            ->times(2)
            ->andReturnUsing(function (string $view, array $data) use (&$capturedDates, $fakePdf) {
                $capturedDates[] = [$view, $data['printDate']];

                return $fakePdf;
            });

        $this->actingAs($teacher)
            ->get(route('homeroom.print.single', [
                'classroom' => $classroom10->id,
                'period' => $period->id,
                'student' => $student10->id,
                'type' => 'biodata',
            ]))
            ->assertOk();

        $this->actingAs($teacher)
            ->get(route('homeroom.print.single', [
                'classroom' => $classroom11->id,
                'period' => $period->id,
                'student' => $student11->id,
                'type' => 'biodata',
            ]))
            ->assertOk();

        $expected10 = \Illuminate\Support\Carbon::parse('2026-07-15')->translatedFormat('d F Y');
        $expected11 = \Illuminate\Support\Carbon::parse('2026-07-16')->translatedFormat('d F Y');

        $this->assertSame([
            ['pdf.biodata', $expected10],
            ['pdf.biodata', $expected11],
        ], $capturedDates);
    }
}
