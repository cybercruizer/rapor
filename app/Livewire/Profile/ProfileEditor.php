<?php

namespace App\Livewire\Profile;

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Profil Saya - Sistem Rapor SMK')]
class ProfileEditor extends Component
{
    public string $name = '';

    public string $email = '';

    public string $identity_type = 'NIP';

    public string $nip = '';

    public function mount(): void
    {
        $user = Auth::user();
        $this->name = $user->name;
        $this->email = $user->email;
        $this->identity_type = $user->identity_type ?: 'NIP';
        $this->nip = $user->nip ?? '';
    }

    public function save(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'identity_type' => ['required', 'string', 'max:30'],
            'nip' => ['nullable', 'string', 'max:50'],
        ]);

        Auth::user()->update([
            'name' => trim($validated['name']),
            'identity_type' => trim($validated['identity_type']) ?: 'NIP',
            'nip' => trim((string) ($validated['nip'] ?? '')) ?: null,
        ]);

        session()->flash('status', 'Profil berhasil diperbarui.');
    }

    public function render()
    {
        return view('livewire.profile.profile-editor');
    }
}
