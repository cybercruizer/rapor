<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\ReportPeriod;
use App\Models\SchoolProfile;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@smk.test'],
            [
                'name' => 'Administrator Sekolah',
                'nip' => '198001012005011001',
                'password' => 'password',
                'is_admin' => true,
                'is_active' => true,
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'guru@smk.test'],
            [
                'name' => 'Arif Santoso, S.Pd',
                'nip' => '198505122010011002',
                'password' => 'password',
                'is_admin' => false,
                'is_active' => true,
            ]
        );

        SchoolProfile::query()->firstOrCreate(
            ['npsn' => '20000001'],
            [
                'name' => 'SMK CONTOH NUSANTARA',
                'address' => 'Jalan Pendidikan No. 1',
                'postal_code' => '12345',
                'village' => 'Desa Contoh',
                'district' => 'Kecamatan Contoh',
                'city' => 'Kota Contoh',
                'province' => 'Provinsi Contoh',
                'website' => 'https://smkcontoh.sch.id',
                'email' => 'sekolah@smkcontoh.sch.id',
                'principal_name' => 'Ratna Pertiwi, M.Pd',
                'principal_nip' => '197503152000032001',
            ]
        );

        $academicYear = AcademicYear::query()->updateOrCreate(
            ['name' => '2026/2027'],
            ['is_active' => true]
        );

        $periods = [
            [
                'semester' => ReportPeriod::SEMESTER_GASAL,
                'report_type' => ReportPeriod::TYPE_TENGAH_SEMESTER,
                'is_active' => false,
                'report_date' => '2026-10-16',
            ],
            [
                'semester' => ReportPeriod::SEMESTER_GASAL,
                'report_type' => ReportPeriod::TYPE_AKHIR_SEMESTER,
                'is_active' => true,
                'report_date' => '2026-12-18',
            ],
            [
                'semester' => ReportPeriod::SEMESTER_GENAP,
                'report_type' => ReportPeriod::TYPE_TENGAH_SEMESTER,
                'is_active' => false,
                'report_date' => '2027-03-19',
            ],
            [
                'semester' => ReportPeriod::SEMESTER_GENAP,
                'report_type' => ReportPeriod::TYPE_AKHIR_SEMESTER,
                'is_active' => false,
                'report_date' => '2027-06-18',
            ],
        ];

        foreach ($periods as $period) {
            ReportPeriod::query()->updateOrCreate(
                [
                    'academic_year_id' => $academicYear->id,
                    'semester' => $period['semester'],
                    'report_type' => $period['report_type'],
                ],
                [
                    'is_active' => $period['is_active'],
                    'report_place' => 'Kota Contoh',
                    'report_date' => $period['report_date'],
                ]
            );
        }

        $subjects = [
            ['code' => 'PAI', 'name' => 'Pendidikan Agama dan Budi Pekerti', 'group_name' => 'A. Mata Pelajaran Umum'],
            ['code' => 'PPKN', 'name' => 'Pendidikan Pancasila', 'group_name' => 'A. Mata Pelajaran Umum'],
            ['code' => 'BIND', 'name' => 'Bahasa Indonesia', 'group_name' => 'A. Mata Pelajaran Umum'],
            ['code' => 'MTK', 'name' => 'Matematika', 'group_name' => 'B. Mata Pelajaran Kejuruan'],
            ['code' => 'BING', 'name' => 'Bahasa Inggris', 'group_name' => 'B. Mata Pelajaran Kejuruan'],
            ['code' => 'INF', 'name' => 'Informatika', 'group_name' => 'B. Mata Pelajaran Kejuruan'],
            ['code' => 'DPK', 'name' => 'Dasar-Dasar Program Keahlian', 'group_name' => 'B. Mata Pelajaran Kejuruan'],
        ];

        foreach ($subjects as $subject) {
            Subject::query()->updateOrCreate(
                ['code' => $subject['code']],
                [
                    'name' => $subject['name'],
                    'group_name' => $subject['group_name'],
                    'competency_summary' => 'memahami konsep dan menerapkan keterampilan pada mata pelajaran '.$subject['name'],
                ]
            );
        }
    }
}
