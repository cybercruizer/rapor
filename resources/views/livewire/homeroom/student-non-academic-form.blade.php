<div class="max-w-4xl space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Data Pelengkap Rapor</h1>
            <p class="text-sm text-slate-500 mt-1">
                {{ $student->name }} ({{ $student->nis }}) · {{ $classroom->name }} · {{ $period->label() }}
            </p>
        </div>
        <a href="{{ route('homeroom.reports') }}" class="px-4 py-2 rounded-lg border border-slate-300 text-sm hover:bg-slate-50">
            ← Kembali
        </a>
    </div>

    @if(session('status'))
        <div class="rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif

    <form wire:submit="save" class="bg-white rounded-xl border border-slate-200 p-6 space-y-6">
        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Kokurikuler</label>
            <textarea rows="3" wire:model="cocurricular_notes" placeholder="Catatan capaian kokurikuler murid..."
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
        </div>

        <div class="space-y-3">
            <div class="flex items-center justify-between">
                <label class="block text-sm font-medium text-slate-700">Ekstrakurikuler</label>
                <button type="button" wire:click="addExtracurricular" class="text-xs font-medium text-blue-600 hover:underline">
                    + Tambah Ekstrakurikuler
                </button>
            </div>
            @if(count($extracurriculars) > 0)
                <div class="hidden md:grid md:grid-cols-12 gap-3 text-xs font-medium text-slate-500">
                    <div class="md:col-span-3">Jenis Ekstrakurikuler</div>
                    <div class="md:col-span-3">Nilai / Predikat</div>
                    <div class="md:col-span-5">Keterangan (Opsional)</div>
                    <div class="md:col-span-1"></div>
                </div>
            @endif
            @forelse($extracurriculars as $index => $ekskul)
                <div wire:key="ekskul-{{ $index }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-start">
                    <div class="md:col-span-3">
                        <label class="block md:hidden text-xs font-medium text-slate-600 mb-1">Jenis Ekstrakurikuler</label>
                        @if($masterExtracurriculars->isNotEmpty())
                            <select wire:model="extracurriculars.{{ $index }}.name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                                <option value="">-- Pilih Ekskul --</option>
                                @foreach($masterExtracurriculars as $ekskulOption)
                                    <option value="{{ $ekskulOption }}">{{ $ekskulOption }}</option>
                                @endforeach
                                @if(!empty($ekskul['name']) && !$masterExtracurriculars->contains($ekskul['name']))
                                    <option value="{{ $ekskul['name'] }}">{{ $ekskul['name'] }}</option>
                                @endif
                            </select>
                        @else
                            <input type="text" wire:model="extracurriculars.{{ $index }}.name" placeholder="Nama Ekskul (mis. Pramuka)"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @endif
                    </div>
                    <div class="md:col-span-3">
                        <label class="block md:hidden text-xs font-medium text-slate-600 mb-1">Nilai / Predikat</label>
                        <input type="text" wire:model="extracurriculars.{{ $index }}.score" placeholder="A / Baik / 90"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @error("extracurriculars.{$index}.score") <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                    </div>
                    <div class="md:col-span-5">
                        <label class="block md:hidden text-xs font-medium text-slate-600 mb-1">Keterangan (Opsional)</label>
                        <input type="text" wire:model="extracurriculars.{{ $index }}.description" placeholder="Kosongkan untuk keterangan otomatis"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="md:col-span-1 text-right">
                        <button type="button" wire:click="removeExtracurricular({{ $index }})" class="text-xs text-red-600 hover:underline py-2">
                            Hapus
                        </button>
                    </div>
                </div>
            @empty
                <p class="text-xs text-slate-500">Belum ada ekstrakurikuler ditambahkan.</p>
            @endforelse
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Sakit (Hari)</label>
                <input type="number" min="0" wire:model="sick_days" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Izin (Hari)</label>
                <input type="number" min="0" wire:model="permission_days" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Tanpa Keterangan (Hari)</label>
                <input type="number" min="0" wire:model="absent_days" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Catatan Wali Kelas</label>
            <textarea rows="3" wire:model="homeroom_notes" placeholder="Catatan perkembangan murid..."
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
        </div>

        @if($period->supportsPromotion())
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                <div class="text-sm font-semibold text-slate-900">Keputusan Kenaikan Kelas (Semester Genap)</div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Status</label>
                        <select wire:model="promotion_status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                            <option value="">-- Pilih Keputusan --</option>
                            <option value="naik_kelas">Naik Kelas</option>
                            <option value="tidak_naik_kelas">Tidak Naik Kelas</option>
                            <option value="lulus">Lulus</option>
                            <option value="tidak_lulus">Tidak Lulus</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Keterangan Tambahan (opsional)</label>
                        <input type="text" wire:model="promotion_note" placeholder="Contoh: Naik ke kelas XI"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                    </div>
                </div>
            </div>
        @endif

        <div class="flex justify-end">
            <button type="submit" class="rounded-lg bg-slate-900 text-white px-5 py-2 text-sm font-medium hover:bg-slate-800">
                Simpan Data Rapor
            </button>
        </div>
    </form>
</div>
