<?php

namespace App\Livewire\Admin;

use App\Models\AcademicYear;
use App\Models\Grade;
use App\Models\GradeLevelSubject;
use App\Models\Major;
use App\Models\Subject;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Mapel per Tingkat - Admin')]
class GradeLevelCurriculum extends Component
{
    public ?int $selectedYearId = null;

    public int $selectedGradeLevel = 10;

    public ?int $selectedMajorId = null;

    public ?int $selectedSubjectId = null;

    public bool $isElective = false;

    public string $customName = '';

    public int $sortOrder = 1;

    public function mount(): void
    {
        $this->selectedYearId = AcademicYear::active()?->id ?? AcademicYear::first()?->id;
    }

    public function selectGradeLevel(int $level): void
    {
        $this->selectedGradeLevel = $level;
    }

    public function addSubject(): void
    {
        $this->validate([
            'selectedYearId' => ['required', 'exists:academic_years,id'],
            'selectedGradeLevel' => ['required', 'in:10,11,12'],
            'selectedMajorId' => ['nullable', 'exists:majors,id'],
            'selectedSubjectId' => ['required', 'exists:subjects,id'],
            'isElective' => ['boolean'],
            'customName' => ['nullable', 'string', 'max:255'],
            'sortOrder' => ['required', 'integer', 'min:1'],
        ]);

        $majorId = $this->selectedMajorId ?: null;

        $existing = GradeLevelSubject::query()
            ->where('academic_year_id', $this->selectedYearId)
            ->where('grade_level', $this->selectedGradeLevel)
            ->when($majorId, fn ($q) => $q->where('major_id', $majorId), fn ($q) => $q->whereNull('major_id'))
            ->where('subject_id', $this->selectedSubjectId)
            ->first();

        $payload = [
            'is_elective' => $this->isElective,
            'custom_name' => trim($this->customName) ?: null,
            'sort_order' => $this->sortOrder,
        ];

        if ($existing) {
            $existing->update($payload);
        } else {
            GradeLevelSubject::create([
                'academic_year_id' => $this->selectedYearId,
                'grade_level' => $this->selectedGradeLevel,
                'major_id' => $majorId,
                'subject_id' => $this->selectedSubjectId,
                ...$payload,
            ]);
        }

        $this->reset(['selectedSubjectId', 'isElective', 'customName']);
        $this->sortOrder++;
        session()->flash('status', 'Mata pelajaran berhasil ditambahkan ke tingkat '.$this->selectedGradeLevel.'.');
    }

    public function removeSubject(int $id): void
    {
        $item = GradeLevelSubject::findOrFail($id);

        $hasGrades = Grade::where('academic_year_id', $item->academic_year_id)
            ->where('subject_id', $item->subject_id)
            ->whereHas('classroom', function ($q) use ($item): void {
                $q->where('grade_level', $item->grade_level);
                if ($item->major_id) {
                    $q->where('major_id', $item->major_id);
                }
            })
            ->exists();

        if ($hasGrades) {
            session()->flash('error', 'Mapel tidak dapat dihapus karena sudah memiliki data nilai pada tingkat ini.');

            return;
        }

        $item->delete();
        session()->flash('status', 'Mata pelajaran berhasil dihapus dari tingkat '.$this->selectedGradeLevel.'.');
    }

    public function updateOrder(int $id, int $order): void
    {
        GradeLevelSubject::whereKey($id)->update(['sort_order' => max(1, $order)]);
    }

    /**
     * @param  array<int, int|string>  $orderedIds
     */
    public function reorderSubjects(array $orderedIds): void
    {
        DB::transaction(function () use ($orderedIds): void {
            foreach (array_values($orderedIds) as $index => $id) {
                GradeLevelSubject::whereKey((int) $id)->update(['sort_order' => $index + 1]);
            }
        });

        session()->flash('status', 'Urutan mata pelajaran berhasil diperbarui.');
    }

    public function render()
    {
        $majorId = $this->selectedMajorId ?: null;

        $assigned = $this->selectedYearId
            ? GradeLevelSubject::with(['subject', 'major'])
                ->where('academic_year_id', $this->selectedYearId)
                ->where('grade_level', $this->selectedGradeLevel)
                ->when($majorId, fn ($q) => $q->where('major_id', $majorId), fn ($q) => $q->whereNull('major_id'))
                ->orderBy('sort_order')
                ->get()
            : collect();

        $assignedIds = $assigned->pluck('subject_id')->all();
        $availableSubjects = Subject::whereNotIn('id', $assignedIds)->orderBy('name')->get();

        return view('livewire.admin.grade-level-curriculum', [
            'years' => AcademicYear::orderByDesc('name')->get(),
            'majors' => Major::orderBy('code')->get(),
            'assignedSubjects' => $assigned,
            'availableSubjects' => $availableSubjects,
        ]);
    }
}
