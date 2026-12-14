<?php

namespace App\Livewire\Admin;

use App\Models\AcademicYear;
use App\Models\GradeLevelSubject;
use App\Models\ReportPeriod;
use App\Models\Subject;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Tahun Ajaran & Periode Rapor - Admin')]
class AcademicYearManager extends Component
{
    public string $name = '';

    public ?int $copyFromYearId = null;

    public array $periodDates = [];

    public array $periodBiodataDates = [];

    public array $periodPlaces = [];

    public ?int $editingLayoutPeriodId = null;

    public int $margin_top = 14;

    public int $margin_right = 16;

    public int $margin_bottom = 20;

    public int $margin_left = 16;

    public ?int $break_after_subject_no = null;

    public bool $before_cocurricular = false;

    public bool $before_extracurricular = false;

    public bool $before_attendance = false;

    public bool $before_signature = false;

    public bool $show_header_title = true;

    public bool $show_header_meta = true;

    public string $custom_header_title = '';

    public string $custom_header_subtitle = '';

    /** @var array<int, string> */
    public array $group_order = [];

    public function mount(): void
    {
        $this->loadPeriodInputs();
    }

    public function loadPeriodInputs(): void
    {
        foreach (ReportPeriod::all() as $period) {
            $this->periodDates[$period->id] = $period->report_date?->format('Y-m-d') ?? '';
            $this->periodPlaces[$period->id] = $period->report_place ?? '';
            $biodataDates = $period->biodata_dates ?? [];
            $this->periodBiodataDates[$period->id] = [
                '10' => $biodataDates['10'] ?? '',
                '11' => $biodataDates['11'] ?? '',
                '12' => $biodataDates['12'] ?? '',
            ];
        }
    }

    public function createYear(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:20', 'unique:academic_years,name'],
            'copyFromYearId' => ['nullable', 'exists:academic_years,id'],
        ]);

        DB::transaction(function (): void {
            $year = AcademicYear::create([
                'name' => trim($this->name),
                'is_active' => AcademicYear::count() === 0,
            ]);

            $combinations = [
                [ReportPeriod::SEMESTER_GASAL, ReportPeriod::TYPE_TENGAH_SEMESTER],
                [ReportPeriod::SEMESTER_GASAL, ReportPeriod::TYPE_AKHIR_SEMESTER],
                [ReportPeriod::SEMESTER_GENAP, ReportPeriod::TYPE_TENGAH_SEMESTER],
                [ReportPeriod::SEMESTER_GENAP, ReportPeriod::TYPE_AKHIR_SEMESTER],
            ];

            foreach ($combinations as [$semester, $type]) {
                ReportPeriod::create([
                    'academic_year_id' => $year->id,
                    'semester' => $semester,
                    'report_type' => $type,
                    'is_active' => false,
                ]);
            }

            if ($this->copyFromYearId) {
                $items = GradeLevelSubject::where('academic_year_id', $this->copyFromYearId)->get();
                foreach ($items as $item) {
                    GradeLevelSubject::create([
                        'academic_year_id' => $year->id,
                        'grade_level' => $item->grade_level,
                        'major_id' => $item->major_id,
                        'subject_id' => $item->subject_id,
                        'is_elective' => $item->is_elective,
                        'custom_name' => $item->custom_name,
                        'sort_order' => $item->sort_order,
                    ]);
                }
            }
        });

        $this->reset(['name', 'copyFromYearId']);
        $this->loadPeriodInputs();
        session()->flash('status', 'Tahun ajaran dan 4 periode rapor berhasil dibuat.');
    }

    public function activateYear(int $yearId): void
    {
        DB::transaction(function () use ($yearId): void {
            AcademicYear::query()->update(['is_active' => false]);
            AcademicYear::whereKey($yearId)->update(['is_active' => true]);

            $hasActivePeriod = ReportPeriod::where('academic_year_id', $yearId)
                ->where('is_active', true)
                ->exists();

            if (! $hasActivePeriod) {
                ReportPeriod::query()->update(['is_active' => false]);
                ReportPeriod::where('academic_year_id', $yearId)->limit(1)->update(['is_active' => true]);
            }
        });

        session()->flash('status', 'Tahun ajaran aktif diperbarui.');
    }

    public function activatePeriod(int $periodId): void
    {
        $period = ReportPeriod::findOrFail($periodId);

        DB::transaction(function () use ($period): void {
            AcademicYear::query()->update(['is_active' => false]);
            AcademicYear::whereKey($period->academic_year_id)->update(['is_active' => true]);

            ReportPeriod::query()->update(['is_active' => false]);
            $period->update(['is_active' => true]);
        });

        session()->flash('status', 'Periode rapor aktif diperbarui ke '.$period->label().'.');
    }

    public function savePeriodMeta(int $periodId): void
    {
        $period = ReportPeriod::findOrFail($periodId);

        $this->validate([
            "periodPlaces.{$periodId}" => ['nullable', 'string', 'max:100'],
            "periodDates.{$periodId}" => ['nullable', 'date'],
            "periodBiodataDates.{$periodId}.10" => ['nullable', 'date'],
            "periodBiodataDates.{$periodId}.11" => ['nullable', 'date'],
            "periodBiodataDates.{$periodId}.12" => ['nullable', 'date'],
        ]);

        $biodataDates = collect([
            '10' => $this->periodBiodataDates[$periodId]['10'] ?? null,
            '11' => $this->periodBiodataDates[$periodId]['11'] ?? null,
            '12' => $this->periodBiodataDates[$periodId]['12'] ?? null,
        ])->filter(fn (?string $date) => filled($date))->all();

        $period->update([
            'report_place' => ($this->periodPlaces[$periodId] ?? '') ?: null,
            'report_date' => ($this->periodDates[$periodId] ?? '') ?: null,
            'biodata_dates' => $biodataDates !== [] ? $biodataDates : null,
        ]);

        session()->flash('status', 'Tempat dan tanggal cetak '.$period->label().' diperbarui.');
    }

    public function openLayoutSettings(int $periodId): void
    {
        $period = ReportPeriod::findOrFail($periodId);
        $config = $period->layoutConfig();

        $this->editingLayoutPeriodId = $period->id;
        $this->margin_top = $config['margin_top'];
        $this->margin_right = $config['margin_right'];
        $this->margin_bottom = $config['margin_bottom'];
        $this->margin_left = $config['margin_left'];
        $this->break_after_subject_no = $config['break_after_subject_no'];
        $this->before_cocurricular = $config['before_cocurricular'];
        $this->before_extracurricular = $config['before_extracurricular'];
        $this->before_attendance = $config['before_attendance'];
        $this->before_signature = $config['before_signature'];
        $this->show_header_title = $config['show_header_title'];
        $this->show_header_meta = $config['show_header_meta'];
        $this->custom_header_title = $config['custom_header_title'] ?? '';
        $this->custom_header_subtitle = $config['custom_header_subtitle'] ?? '';

        $allGroups = Subject::query()
            ->distinct()
            ->pluck('group_name')
            ->merge([
                'A. Mata Pelajaran Umum',
                'B. Mata Pelajaran Kejuruan',
                'C. Mata Pelajaran Pilihan',
                'D. Muatan Lokal',
            ])
            ->filter()
            ->unique()
            ->values()
            ->all();

        $savedOrder = array_values(array_intersect($config['group_order'], $allGroups));
        $remaining = array_values(array_diff($allGroups, $savedOrder));
        $this->group_order = array_merge($savedOrder, $remaining);
    }

    /**
     * @param  array<int, string>  $orderedGroups
     */
    public function reorderGroups(array $orderedGroups): void
    {
        $this->group_order = array_values(array_filter($orderedGroups, fn ($g) => is_string($g) && trim($g) !== ''));
    }

    public function saveLayoutSettings(): void
    {
        if (! $this->editingLayoutPeriodId) {
            return;
        }

        $this->validate([
            'margin_top' => ['required', 'integer', 'min:5', 'max:50'],
            'margin_right' => ['required', 'integer', 'min:5', 'max:50'],
            'margin_bottom' => ['required', 'integer', 'min:12', 'max:50'],
            'margin_left' => ['required', 'integer', 'min:5', 'max:50'],
            'break_after_subject_no' => ['nullable', 'integer', 'min:1', 'max:50'],
            'custom_header_title' => ['nullable', 'string', 'max:255'],
            'custom_header_subtitle' => ['nullable', 'string', 'max:255'],
        ]);

        $period = ReportPeriod::findOrFail($this->editingLayoutPeriodId);
        $period->update([
            'margin_top' => $this->margin_top,
            'margin_right' => $this->margin_right,
            'margin_bottom' => $this->margin_bottom,
            'margin_left' => $this->margin_left,
            'layout_breaks' => [
                'break_after_subject_no' => $this->break_after_subject_no ?: null,
                'before_cocurricular' => $this->before_cocurricular,
                'before_extracurricular' => $this->before_extracurricular,
                'before_attendance' => $this->before_attendance,
                'before_signature' => $this->before_signature,
                'show_header_title' => $this->show_header_title,
                'show_header_meta' => $this->show_header_meta,
                'custom_header_title' => trim($this->custom_header_title) ?: null,
                'custom_header_subtitle' => trim($this->custom_header_subtitle) ?: null,
                'group_order' => array_values($this->group_order),
            ],
        ]);

        $this->editingLayoutPeriodId = null;
        session()->flash('status', 'Seting layout rapor untuk '.$period->label().' berhasil disimpan.');
    }

    public function closeLayoutSettings(): void
    {
        $this->editingLayoutPeriodId = null;
    }

    public function render()
    {
        return view('livewire.admin.academic-year-manager', [
            'years' => AcademicYear::with('reportPeriods')->orderByDesc('name')->get(),
        ]);
    }
}
