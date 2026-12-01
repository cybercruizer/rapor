<div class="max-w-4xl space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Profil Sekolah</h1>
        <p class="text-sm text-slate-500 mt-1">Identitas SMK yang ditampilkan pada Cover, Biodata, dan Rapor.</p>
    </div>

    @if(session('status'))
        <div class="rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <form wire:submit="save" class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nama Sekolah *</label>
                <input type="text" wire:model="name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @error('name') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">NPSN</label>
                <input type="text" wire:model="npsn" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">NIS / NSS / NDS</label>
                <input type="text" wire:model="nss" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Alamat Sekolah</label>
                <input type="text" wire:model="address" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Kode Pos</label>
                <input type="text" wire:model="postal_code" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Telepon Sekolah</label>
                <input type="text" wire:model="phone" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Desa / Kelurahan</label>
                <input type="text" wire:model="village" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Kecamatan</label>
                <input type="text" wire:model="district" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Kabupaten / Kota</label>
                <input type="text" wire:model="city" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Provinsi</label>
                <input type="text" wire:model="province" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Website</label>
                <input type="text" wire:model="website" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                <input type="email" wire:model="email" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @error('email') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nama Kepala Sekolah</label>
                <input type="text" wire:model="principal_name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nomor Identitas Kepala Sekolah</label>
                <div class="flex gap-2">
                    <input type="text" list="principal-id-types" wire:model="principal_id_type" placeholder="NIP / NBM / NIY"
                        class="w-28 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <datalist id="principal-id-types">
                        <option value="NIP"></option>
                        <option value="NBM"></option>
                        <option value="NIY"></option>
                        <option value="NUPTK"></option>
                        <option value="NIGY"></option>
                    </datalist>
                    <input type="text" wire:model="principal_nip" placeholder="Nomor identitas"
                        class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
        </div>

        <div class="pt-2">
            <button type="submit" class="rounded-lg bg-slate-900 text-white px-5 py-2 text-sm font-medium hover:bg-slate-800">
                Simpan Profil Sekolah
            </button>
        </div>
    </form>
</div>
