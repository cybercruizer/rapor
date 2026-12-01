<?php

namespace App\Livewire\Admin;

use App\Models\SchoolProfile;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Profil Sekolah - Admin')]
class SchoolProfileManager extends Component
{
    public string $name = '';

    public string $npsn = '';

    public string $nss = '';

    public string $address = '';

    public string $postal_code = '';

    public string $phone = '';

    public string $village = '';

    public string $district = '';

    public string $city = '';

    public string $province = '';

    public string $website = '';

    public string $email = '';

    public string $principal_name = '';

    public string $principal_id_type = 'NIP';

    public string $principal_nip = '';

    public function mount(): void
    {
        $profile = SchoolProfile::first();
        if ($profile) {
            $this->name = $profile->name ?? '';
            $this->npsn = $profile->npsn ?? '';
            $this->nss = $profile->nss ?? '';
            $this->address = $profile->address ?? '';
            $this->postal_code = $profile->postal_code ?? '';
            $this->phone = $profile->phone ?? '';
            $this->village = $profile->village ?? '';
            $this->district = $profile->district ?? '';
            $this->city = $profile->city ?? '';
            $this->province = $profile->province ?? '';
            $this->website = $profile->website ?? '';
            $this->email = $profile->email ?? '';
            $this->principal_name = $profile->principal_name ?? '';
            $this->principal_id_type = $profile->principal_id_type ?: 'NIP';
            $this->principal_nip = $profile->principal_nip ?? '';
        }
    }

    public function save(): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'npsn' => ['nullable', 'string', 'max:30'],
            'nss' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'phone' => ['nullable', 'string', 'max:50'],
            'village' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'website' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'principal_name' => ['nullable', 'string', 'max:255'],
            'principal_id_type' => ['required', 'string', 'max:30'],
            'principal_nip' => ['nullable', 'string', 'max:50'],
        ]);

        $profile = SchoolProfile::first();
        if ($profile) {
            $profile->update($data);
        } else {
            SchoolProfile::create($data);
        }

        session()->flash('status', 'Profil sekolah berhasil disimpan.');
    }

    public function render()
    {
        return view('livewire.admin.school-profile-manager');
    }
}
