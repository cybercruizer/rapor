<div class="max-w-2xl space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Profil Saya</h1>
        <p class="text-sm text-slate-500 mt-1">
            Perbarui nama lengkap dan nomor identitas Anda (NIP, NBM, NIY, atau nomor organisasi/yayasan lainnya) yang akan tampil pada rapor.
        </p>
    </div>

    @if(session('status'))
        <div class="rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <form wire:submit="save" class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Email Akun</label>
            <input type="email" value="{{ $email }}" disabled
                class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-500">
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Nama Lengkap *</label>
            <input type="text" wire:model="name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            @error('name') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Jenis & Nomor Identitas (NIP / NBM / NIY / lainnya)</label>
            <div class="flex gap-2">
                <input type="text" list="profile-id-types" wire:model="identity_type" placeholder="NIP / NBM"
                    class="w-32 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <datalist id="profile-id-types">
                    <option value="NIP"></option>
                    <option value="NBM"></option>
                    <option value="NIY"></option>
                    <option value="NUPTK"></option>
                    <option value="NIGY"></option>
                </datalist>
                <input type="text" wire:model="nip" placeholder="Nomor identitas"
                    class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            @error('identity_type') <span class="text-xs text-red-600 block mt-1">{{ $message }}</span> @enderror
            @error('nip') <span class="text-xs text-red-600 block mt-1">{{ $message }}</span> @enderror
        </div>

        <div class="pt-2 flex justify-end">
            <button type="submit" class="rounded-lg bg-slate-900 text-white px-5 py-2 text-sm font-medium hover:bg-slate-800">
                Simpan Profil
            </button>
        </div>
    </form>
</div>
