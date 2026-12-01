<?php

namespace App\Livewire\Admin;

use App\Models\Major;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Data Jurusan - Admin')]
class MajorManager extends Component
{
    public bool $showFormModal = false;

    public ?int $editingId = null;

    public string $code = '';

    public string $name = '';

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
        $major = Major::findOrFail($id);
        $this->editingId = $major->id;
        $this->code = $major->code;
        $this->name = $major->name;
        $this->showFormModal = true;
    }

    public function resetForm(): void
    {
        $this->reset(['editingId', 'code', 'name']);
    }

    public function save(): void
    {
        $validated = $this->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('majors', 'code')->ignore($this->editingId)],
            'name' => ['required', 'string', 'max:255'],
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['name'] = trim($validated['name']);

        if ($this->editingId) {
            Major::whereKey($this->editingId)->update($validated);
            session()->flash('status', 'Data jurusan berhasil diperbarui.');
        } else {
            Major::create($validated);
            session()->flash('status', 'Jurusan baru berhasil ditambahkan.');
        }

        $this->resetForm();
        $this->showFormModal = false;
    }

    public function delete(int $id): void
    {
        Major::whereKey($id)->delete();
        session()->flash('status', 'Data jurusan berhasil dihapus.');
    }

    public function render()
    {
        return view('livewire.admin.major-manager', [
            'majors' => Major::withCount('classrooms')->orderBy('code')->get(),
        ]);
    }
}
