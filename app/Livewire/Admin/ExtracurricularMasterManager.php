<?php

namespace App\Livewire\Admin;

use App\Models\AcademicYear;
use App\Models\Extracurricular;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Master Ekstrakurikuler per Tahun Ajaran - Admin')]
class ExtracurricularMasterManager extends Component
{
    public bool $showFormModal = false;

    public ?int $editingId = null;

    public ?int $selectedYearId = null;

    public ?int $copyFromYearId = null;

    public string $name = '';

    public string $description = '';

    public bool $is_active = true;

    public function mount(): void
    {
        $this->selectedYearId = AcademicYear::active()?->id ?? AcademicYear::first()?->id;
    }

    public function openCreateModal(): void
    {
        $this->reset(['editingId', 'name', 'description']);
        $this->is_active = true;
        $this->showFormModal = true;
    }

    public function edit(int $id): void
    {
        $item = Extracurricular::findOrFail($id);
        $this->editingId = $item->id;
        $this->selectedYearId = $item->academic_year_id;
        $this->name = $item->name;
        $this->description = $item->description ?? '';
        $this->is_active = (bool) $item->is_active;
        $this->showFormModal = true;
    }

    public function closeModal(): void
    {
        $this->reset(['editingId', 'name', 'description']);
        $this->is_active = true;
        $this->showFormModal = false;
    }

    public function save(): void
    {
        $validated = $this->validate([
            'selectedYearId' => ['required', 'exists:academic_years,id'],
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('extracurriculars', 'name')
                    ->where('academic_year_id', $this->selectedYearId)
                    ->ignore($this->editingId),
            ],
            'description' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        $payload = [
            'academic_year_id' => $this->selectedYearId,
            'name' => trim($validated['name']),
            'description' => trim((string) ($validated['description'] ?? '')) ?: null,
            'is_active' => $validated['is_active'],
        ];

        if ($this->editingId) {
            Extracurricular::whereKey($this->editingId)->update($payload);
            session()->flash('status', 'Jenis ekstrakurikuler berhasil diperbarui.');
        } else {
            Extracurricular::create($payload);
            session()->flash('status', 'Jenis ekstrakurikuler berhasil ditambahkan.');
        }

        $this->closeModal();
    }

    public function copyFromYear(): void
    {
        if (! $this->selectedYearId || ! $this->copyFromYearId || $this->selectedYearId === $this->copyFromYearId) {
            return;
        }

        $items = Extracurricular::where('academic_year_id', $this->copyFromYearId)->get();
        foreach ($items as $item) {
            Extracurricular::updateOrCreate(
                [
                    'academic_year_id' => $this->selectedYearId,
                    'name' => $item->name,
                ],
                [
                    'description' => $item->description,
                    'is_active' => $item->is_active,
                ]
            );
        }

        $this->copyFromYearId = null;
        session()->flash('status', 'Daftar ekstrakurikuler berhasil disalin ke tahun ajaran terpilih.');
    }

    public function delete(int $id): void
    {
        Extracurricular::whereKey($id)->delete();
        session()->flash('status', 'Jenis ekstrakurikuler berhasil dihapus.');
    }

    public function render()
    {
        $years = AcademicYear::orderByDesc('name')->get();
        $extracurriculars = $this->selectedYearId
            ? Extracurricular::where('academic_year_id', $this->selectedYearId)->orderBy('name')->get()
            : collect();

        return view('livewire.admin.extracurricular-master-manager', [
            'years' => $years,
            'extracurriculars' => $extracurriculars,
        ]);
    }
}
