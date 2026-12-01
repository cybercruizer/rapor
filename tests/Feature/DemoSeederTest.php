<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Grade;
use App\Models\Student;
use App\Models\StudentReport;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_populates_complete_demo_data_idempotently(): void
    {
        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);

        $this->assertSame(2, AcademicYear::count());
        $this->assertSame(3, Classroom::count());
        $this->assertSame(15, Student::count());
        $this->assertGreaterThan(0, Grade::count());
        $this->assertGreaterThan(0, StudentReport::count());
    }
}
