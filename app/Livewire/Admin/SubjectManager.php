<?php

namespace App\Livewire\Admin;

use App\Exports\SubjectTemplateExport;
use App\Imports\SubjectsImport;
use App\Models\Subject;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Maatwebsite\Excel\Facades\Excel;

#[Layout('components.layouts.app')]
#[Title('Master Mata Pelajaran - Admin')]
class SubjectManager extends Component
{
    use WithFileUploads;

    public bool $showFormModal = false;

    public $excelFile = null;

    public ?int $createdCount = null;

    public ?int $updatedCount = null;

    public ?int $skippedCount = null;

    /** @var array<int, string> */
    public array $importErrors = [];

    public ?int $editingId = null;

    public string $code = '';

    public string $name = '';

    public string $group_name = 'A. Mata Pelajaran Umum';

    public string $competency_summary = '';

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->showFormModal = true;
    }

    public function closeModal(): void
    {
        $this->resetForm();
        $this->showFormModal = false;
    }

    public function edit(int $id): void
    {
        $subject = Subject::findOrFail($id);
        $this->editingId = $subject->id;
        $this->code = $subject->code;
        $this->name = $subject->name;
        $this->group_name = $subject->group_name;
        $this->competency_summary = $subject->competency_summary ?? '';
        $this->showFormModal = true;
    }

    public function resetForm(): void
    {
        $this->reset(['editingId', 'code', 'name', 'competency_summary']);
        $this->group_name = 'A. Mata Pelajaran Umum';
    }

    public function save(): void
    {
        $validated = $this->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('subjects', 'code')->ignore($this->editingId)],
            'name' => ['required', 'string', 'max:255'],
            'group_name' => ['required', 'string', 'max:255'],
            'competency_summary' => ['nullable', 'string'],
        ]);

        if ($this->editingId) {
            Subject::whereKey($this->editingId)->update($validated);
            session()->flash('status', 'Mata pelajaran berhasil diperbarui.');
        } else {
            Subject::create($validated);
            session()->flash('status', 'Mata pelajaran berhasil ditambahkan.');
        }

        $this->resetForm();
        $this->showFormModal = false;
    }

    public function delete(int $id): void
    {
        Subject::whereKey($id)->delete();
        session()->flash('status', 'Mata pelajaran berhasil dihapus.');
    }

    public function downloadTemplate()
    {
        return Excel::download(new SubjectTemplateExport(), 'template-data-mapel.xlsx');
    }

    public function importExcel(): void
    {
        $this->validate([
            'excelFile' => ['required', 'file', 'mimes:xlsx,xls', 'max:5120'],
        ]);

        $import = new SubjectsImport();
        Excel::import($import, $this->excelFile->getRealPath());

        $this->createdCount = $import->createdCount;
        $this->updatedCount = $import->updatedCount;
        $this->skippedCount = $import->skippedCount;
        $this->importErrors = $import->errors;
        $this->reset('excelFile');

        session()->flash(
            'status',
            "Import mapel selesai: {$import->createdCount} baru, {$import->updatedCount} diperbarui."
        );
    }

    public function render()
    {
        return view('livewire.admin.subject-manager', [
            'subjects' => Subject::orderBy('group_name')->orderBy('name')->get(),
        ]);
    }
}
