<?php

namespace App\Livewire\Admin;

use App\Exports\TeacherTemplateExport;
use App\Imports\TeachersImport;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

#[Layout('components.layouts.app')]
#[Title('Data Guru & Admin - Admin')]
class TeacherManager extends Component
{
    use WithFileUploads;
    use WithPagination;

    public string $search = '';

    public $excelFile = null;

    public ?int $createdCount = null;

    public ?int $updatedCount = null;

    public ?int $skippedCount = null;

    /** @var array<int, string> */
    public array $importErrors = [];

    public ?int $editingId = null;

    public string $name = '';

    public string $email = '';

    public string $identity_type = 'NIP';

    public string $nip = '';

    public string $password = '';

    public bool $is_admin = false;

    public bool $is_active = true;

    public function edit(int $id): void
    {
        $user = User::findOrFail($id);
        $this->editingId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->identity_type = $user->identity_type ?: 'NIP';
        $this->nip = $user->nip ?? '';
        $this->password = '';
        $this->is_admin = (bool) $user->is_admin;
        $this->is_active = (bool) $user->is_active;
    }

    public function resetForm(): void
    {
        $this->reset(['editingId', 'name', 'email', 'nip', 'password', 'is_admin']);
        $this->identity_type = 'NIP';
        $this->is_active = true;
    }

    public function save(): void
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($this->editingId)],
            'identity_type' => ['required', 'string', 'max:30'],
            'nip' => ['nullable', 'string', 'max:50'],
            'is_admin' => ['boolean'],
            'is_active' => ['boolean'],
            'password' => [$this->editingId ? 'nullable' : 'required', 'string', 'min:6'],
        ];

        $validated = $this->validate($rules);

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'identity_type' => trim($validated['identity_type']) ?: 'NIP',
            'nip' => $validated['nip'] ?: null,
            'is_admin' => $validated['is_admin'],
            'is_active' => $validated['is_active'],
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = $validated['password'];
        }

        if ($this->editingId) {
            User::findOrFail($this->editingId)->update($payload);
            session()->flash('status', 'Data pengguna berhasil diperbarui.');
        } else {
            User::create($payload);
            session()->flash('status', 'Pengguna baru berhasil ditambahkan.');
        }

        $this->resetForm();
    }

    public function toggleActive(int $id): void
    {
        if ($id === (int) Auth::id()) {
            session()->flash('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');

            return;
        }

        $user = User::findOrFail($id);
        $user->update(['is_active' => ! $user->is_active]);

        $statusText = $user->is_active ? 'diaktifkan kembali' : 'dinonaktifkan';
        session()->flash('status', "Akun {$user->name} berhasil {$statusText}.");
    }

    public function delete(int $id): void
    {
        if ($id === (int) Auth::id()) {
            session()->flash('error', 'Anda tidak dapat menghapus akun Anda sendiri.');

            return;
        }

        $user = User::findOrFail($id);
        $user->delete();

        if ($this->editingId === $id) {
            $this->resetForm();
        }

        session()->flash('status', "Akun {$user->name} berhasil dihapus.");
    }

    public function downloadTemplate()
    {
        return Excel::download(new TeacherTemplateExport(), 'template-data-guru.xlsx');
    }

    public function importExcel(): void
    {
        $this->validate([
            'excelFile' => ['required', 'file', 'mimes:xlsx,xls', 'max:5120'],
        ]);

        $import = new TeachersImport();
        Excel::import($import, $this->excelFile->getRealPath());

        $this->createdCount = $import->createdCount;
        $this->updatedCount = $import->updatedCount;
        $this->skippedCount = $import->skippedCount;
        $this->importErrors = $import->errors;
        $this->reset('excelFile');

        session()->flash(
            'status',
            "Import selesai: {$import->createdCount} guru baru, {$import->updatedCount} diperbarui."
        );
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $users = User::query()
            ->when($this->search !== '', function ($q): void {
                $q->where(function ($sub): void {
                    $sub->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('email', 'like', '%'.$this->search.'%')
                        ->orWhere('nip', 'like', '%'.$this->search.'%');
                });
            })
            ->orderBy('name')
            ->paginate(15);

        return view('livewire.admin.teacher-manager', [
            'users' => $users,
        ]);
    }
}
