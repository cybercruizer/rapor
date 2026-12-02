<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Extracurricular;
use App\Models\Grade;
use App\Models\GradeLevelSubject;
use App\Models\Major;
use App\Models\ReportPeriod;
use App\Models\Student;
use App\Models\StudentExtracurricular;
use App\Models\StudentReport;
use App\Models\Subject;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call(DatabaseSeeder::class);

        $teacher1 = User::where('email', 'guru@smk.test')->firstOrFail();

        $teacher2 = User::query()->updateOrCreate(
            ['email' => 'guru2@smk.test'],
            [
                'name' => 'Siti Rahmawati, S.Kom',
                'nip' => '198808172014022003',
                'password' => 'password',
                'is_admin' => false,
                'is_active' => true,
            ]
        );

        $teacher3 = User::query()->updateOrCreate(
            ['email' => 'guru3@smk.test'],
            [
                'name' => 'Budi Hartono, S.T',
                'nip' => '198311052009011004',
                'password' => 'password',
                'is_admin' => false,
                'is_active' => true,
            ]
        );

        // Tahun ajaran arsip (2025/2026)
        $previousYear = AcademicYear::query()->updateOrCreate(
            ['name' => '2025/2026'],
            ['is_active' => false]
        );

        foreach ([
            [ReportPeriod::SEMESTER_GASAL, ReportPeriod::TYPE_TENGAH_SEMESTER, '2025-10-17'],
            [ReportPeriod::SEMESTER_GASAL, ReportPeriod::TYPE_AKHIR_SEMESTER, '2025-12-19'],
            [ReportPeriod::SEMESTER_GENAP, ReportPeriod::TYPE_TENGAH_SEMESTER, '2026-03-20'],
            [ReportPeriod::SEMESTER_GENAP, ReportPeriod::TYPE_AKHIR_SEMESTER, '2026-06-19'],
        ] as [$semester, $type, $date]) {
            ReportPeriod::query()->updateOrCreate(
                [
                    'academic_year_id' => $previousYear->id,
                    'semester' => $semester,
                    'report_type' => $type,
                ],
                [
                    'is_active' => false,
                    'report_place' => 'Kota Contoh',
                    'report_date' => $date,
                ]
            );
        }

        // Tambahan mata pelajaran kejuruan & pilihan SMK
        $extraSubjects = [
            ['code' => 'PBO', 'name' => 'Pemrograman Berorientasi Objek', 'group_name' => 'B. Mata Pelajaran Kejuruan'],
            ['code' => 'ASJ', 'name' => 'Administrasi Sistem Jaringan', 'group_name' => 'B. Mata Pelajaran Kejuruan'],
            ['code' => 'PKK', 'name' => 'Produk Kreatif dan Kewirausahaan', 'group_name' => 'B. Mata Pelajaran Kejuruan'],
            ['code' => 'PIL', 'name' => 'Mata Pelajaran Pilihan', 'group_name' => 'C. Mata Pelajaran Pilihan'],
        ];

        $majorTkj = Major::query()->updateOrCreate(['code' => 'TKJ'], ['name' => 'Teknik Komputer dan Jaringan']);
        $majorRpl = Major::query()->updateOrCreate(['code' => 'RPL'], ['name' => 'Rekayasa Perangkat Lunak']);

        foreach ($extraSubjects as $subject) {
            Subject::query()->updateOrCreate(
                ['code' => $subject['code']],
                [
                    'name' => $subject['name'],
                    'group_name' => $subject['group_name'],
                    'competency_summary' => 'memahami konsep dan menerapkan praktik pada mata pelajaran '.$subject['name'],
                ]
            );
        }

        $activeYear = AcademicYear::active();

        foreach (['Pramuka', 'Paskibra', 'PMR', 'Futsal', 'Seni Musik', 'Rohis'] as $ekskulName) {
            Extracurricular::query()->updateOrCreate(
                [
                    'academic_year_id' => $activeYear->id,
                    'name' => $ekskulName,
                ],
                [
                    'description' => "Kegiatan ekstrakurikuler {$ekskulName}",
                    'is_active' => true,
                ]
            );
        }

        $subjects = Subject::all()->keyBy('code');

        // Kurikulum dinamis per tingkat
        $curriculumByLevel = [
            10 => ['PAI', 'PPKN', 'BIND', 'MTK', 'BING', 'INF', 'DPK'],
            11 => ['PAI', 'PPKN', 'BIND', 'MTK', 'BING', 'PBO', 'PKK'],
            12 => ['PAI', 'PPKN', 'BIND', 'MTK', 'BING', 'ASJ', 'PKK'],
        ];

        foreach ($curriculumByLevel as $level => $codes) {
            foreach ($codes as $order => $code) {
                $subject = $subjects->get($code);
                if ($subject) {
                    $existingGls = GradeLevelSubject::query()
                        ->where('academic_year_id', $activeYear->id)
                        ->where('grade_level', $level)
                        ->whereNull('major_id')
                        ->where('subject_id', $subject->id)
                        ->first();

                    if ($existingGls) {
                        $existingGls->update(['sort_order' => $order + 1]);
                    } else {
                        GradeLevelSubject::create([
                            'academic_year_id' => $activeYear->id,
                            'grade_level' => $level,
                            'major_id' => null,
                            'subject_id' => $subject->id,
                            'sort_order' => $order + 1,
                        ]);
                    }
                }
            }
        }

        // Mapel pilihan berbeda per tingkat & jurusan
        if ($pilSubject = $subjects->get('PIL')) {
            GradeLevelSubject::query()->updateOrCreate(
                [
                    'academic_year_id' => $activeYear->id,
                    'grade_level' => 10,
                    'major_id' => $majorTkj->id,
                    'subject_id' => $pilSubject->id,
                ],
                ['is_elective' => true, 'custom_name' => 'Robotika Dasar', 'sort_order' => 8]
            );
            GradeLevelSubject::query()->updateOrCreate(
                [
                    'academic_year_id' => $activeYear->id,
                    'grade_level' => 11,
                    'major_id' => $majorRpl->id,
                    'subject_id' => $pilSubject->id,
                ],
                ['is_elective' => true, 'custom_name' => 'UI/UX Design', 'sort_order' => 8]
            );
            GradeLevelSubject::query()->updateOrCreate(
                [
                    'academic_year_id' => $activeYear->id,
                    'grade_level' => 12,
                    'major_id' => $majorTkj->id,
                    'subject_id' => $pilSubject->id,
                ],
                ['is_elective' => true, 'custom_name' => 'Keamanan Jaringan Lanjut', 'sort_order' => 8]
            );
        }

        // Rombongan belajar dikelompokkan dalam jurusan
        $classX = Classroom::query()->updateOrCreate(
            ['academic_year_id' => $activeYear->id, 'name' => 'X TKJ 1'],
            ['major_id' => $majorTkj->id, 'grade_level' => 10, 'phase' => 'E', 'homeroom_teacher_id' => $teacher1->id]
        );
        $classXI = Classroom::query()->updateOrCreate(
            ['academic_year_id' => $activeYear->id, 'name' => 'XI RPL 1'],
            ['major_id' => $majorRpl->id, 'grade_level' => 11, 'phase' => 'F', 'homeroom_teacher_id' => $teacher2->id]
        );
        $classXII = Classroom::query()->updateOrCreate(
            ['academic_year_id' => $activeYear->id, 'name' => 'XII TKJ 1'],
            ['major_id' => $majorTkj->id, 'grade_level' => 12, 'phase' => 'F', 'homeroom_teacher_id' => $teacher3->id]
        );

        // Siswa demo per kelas (5 siswa per kelas)
        $demoStudents = [
            [$classX, '261001', '0081000001', 'Aditya Pranata', 'Laki-laki', 'SMPN 1 Contoh'],
            [$classX, '261002', '0081000002', 'Alya Putri Maharani', 'Perempuan', 'SMPN 2 Contoh'],
            [$classX, '261003', '0081000003', 'Bagus Setiawan', 'Laki-laki', 'MTsN 1 Contoh'],
            [$classX, '261004', '0081000004', 'Citra Lestari', 'Perempuan', 'SMPN 1 Contoh'],
            [$classX, '261005', '0081000005', 'Dimas Pratama', 'Laki-laki', 'SMPN 3 Contoh'],

            [$classXI, '251101', '0071000001', 'Eko Saputra', 'Laki-laki', 'SMPN 1 Contoh'],
            [$classXI, '251102', '0071000002', 'Fitriani Nurhaliza', 'Perempuan', 'SMPN 2 Contoh'],
            [$classXI, '251103', '0071000003', 'Gilang Ramadhan', 'Laki-laki', 'SMPN 4 Contoh'],
            [$classXI, '251104', '0071000004', 'Hana Kartika', 'Perempuan', 'MTsN 1 Contoh'],
            [$classXI, '251105', '0071000005', 'Indra Wijaya', 'Laki-laki', 'SMPN 1 Contoh'],

            [$classXII, '241201', '0061000001', 'Joko Susilo', 'Laki-laki', 'SMPN 2 Contoh'],
            [$classXII, '241202', '0061000002', 'Kurnia Sari', 'Perempuan', 'SMPN 1 Contoh'],
            [$classXII, '241203', '0061000003', 'Lukman Hakim', 'Laki-laki', 'MTsN 2 Contoh'],
            [$classXII, '241204', '0061000004', 'Maya Anggraini', 'Perempuan', 'SMPN 3 Contoh'],
            [$classXII, '241205', '0061000005', 'Naufal Azhar', 'Laki-laki', 'SMPN 1 Contoh'],
        ];

        foreach ($demoStudents as $idx => [$classroom, $nis, $nisn, $name, $gender, $prevSchool]) {
            $student = Student::query()->updateOrCreate(
                ['nis' => $nis],
                [
                    'nisn' => $nisn,
                    'name' => $name,
                    'birth_place' => 'Kota Contoh',
                    'birth_date' => '2009-05-'.str_pad((string) (($idx % 20) + 1), 2, '0', STR_PAD_LEFT),
                    'gender' => $gender,
                    'religion' => 'Islam',
                    'family_status' => 'Anak',
                    'child_order' => (string) (($idx % 3) + 1),
                    'previous_school' => $prevSchool,
                    'diploma_year' => '2026',
                    'accepted_class' => $classroom->grade_level === 10 ? 'X' : ($classroom->grade_level === 11 ? 'XI' : 'XII'),
                    'accepted_date' => '2026-07-13',
                    'address' => 'Jalan Merdeka No. '.($idx + 10),
                    'village' => 'Desa Contoh',
                    'district' => 'Kecamatan Contoh',
                    'city' => 'Kota Contoh',
                    'province' => 'Provinsi Contoh',
                    'father_name' => 'Bapak '.explode(' ', $name)[0],
                    'mother_name' => 'Ibu '.explode(' ', $name)[0],
                    'father_job' => 'Wiraswasta',
                    'mother_job' => 'Ibu Rumah Tangga',
                ]
            );

            DB::table('classroom_student')->updateOrInsert(
                [
                    'academic_year_id' => $activeYear->id,
                    'student_id' => $student->id,
                ],
                [
                    'classroom_id' => $classroom->id,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }

        // Penugasan guru mapel
        $teachersCycle = [$teacher1, $teacher2, $teacher3];
        foreach ([$classX, $classXI, $classXII] as $classroom) {
            $codes = $curriculumByLevel[$classroom->grade_level];
            foreach ($codes as $i => $code) {
                $subject = $subjects->get($code);
                if (! $subject) {
                    continue;
                }

                // Pastikan guru@smk.test (teacher1) mengampu beberapa mapel di setiap kelas untuk demo
                $assignedTeacher = $i < 3 ? $teacher1 : $teachersCycle[$i % 3];

                TeachingAssignment::query()->updateOrCreate(
                    [
                        'classroom_id' => $classroom->id,
                        'subject_id' => $subject->id,
                    ],
                    [
                        'academic_year_id' => $activeYear->id,
                        'teacher_id' => $assignedTeacher->id,
                    ]
                );
            }
        }

        // Isi nilai & data non-akademik demo untuk X TKJ 1 pada Gasal & Genap
        $periodsToSeed = $activeYear->reportPeriods()
            ->whereIn('report_type', [ReportPeriod::TYPE_AKHIR_SEMESTER, ReportPeriod::TYPE_TENGAH_SEMESTER])
            ->get();

        $classXStudents = $classX->students()->get();
        $classXSubjects = GradeLevelSubject::with('subject')
            ->where('academic_year_id', $activeYear->id)
            ->where('grade_level', 10)
            ->get()
            ->pluck('subject');

        foreach ($periodsToSeed as $period) {
            foreach ($classXStudents as $sIdx => $student) {
                foreach ($classXSubjects as $subIdx => $subject) {
                    $score = 78 + (($sIdx * 3 + $subIdx * 2) % 18); // rentang 78 - 95
                    $competency = match (true) {
                        $score > 89 => 'Mampu mengingat, mengetahui, menerapkan, menganalisis, dan mengevaluasi semua elemen pada Capaian Pembelajaran',
                        $score > 79 => 'Mampu mengingat, mengetahui, menerapkan, menganalisis sebagian besar elemen pada Capaian Pembelajaran',
                        $score >= 75 => 'Mampu mengingat, mengetahui sebagian kompetensi dasar,tetapi kurang bisa menerapkan, menganalisis dan mengevaluasi beberapa elemen pada Capaian Pembelajaran',
                        $score > 0 => 'BELUM TUNTAS',
                        default => '0',
                    };

                    Grade::query()->updateOrCreate(
                        [
                            'report_period_id' => $period->id,
                            'classroom_id' => $classX->id,
                            'subject_id' => $subject->id,
                            'student_id' => $student->id,
                        ],
                        [
                            'academic_year_id' => $activeYear->id,
                            'score' => $score,
                            'competency_description' => $competency,
                            'uploaded_by' => $teacher1->id,
                        ]
                    );
                }

                $report = StudentReport::query()->updateOrCreate(
                    [
                        'report_period_id' => $period->id,
                        'student_id' => $student->id,
                    ],
                    [
                        'academic_year_id' => $activeYear->id,
                        'classroom_id' => $classX->id,
                        'cocurricular_notes' => "Ananda {$student->name} baik dalam kolaborasi, kreativitas, dan kemandirian pada kegiatan projek penguatan profil pelajar.",
                        'sick_days' => $sIdx % 2,
                        'permission_days' => ($sIdx + 1) % 2,
                        'absent_days' => 0,
                        'homeroom_notes' => 'Terus tingkatkan kedisiplinan dan semangat belajar di kompetensi kejuruan.',
                        'promotion_status' => $period->supportsPromotion() ? StudentReport::PROMOTION_NAIK : null,
                        'promotion_note' => $period->supportsPromotion() ? 'Naik ke kelas XI' : null,
                    ]
                );

                $report->extracurriculars()->delete();
                StudentExtracurricular::create([
                    'student_report_id' => $report->id,
                    'name' => 'Pramuka',
                    'description' => "Ananda {$student->name} aktif berpartisipasi dalam kegiatan pramuka dan kerja sama kelompok.",
                ]);
            }
        }
    }
}
