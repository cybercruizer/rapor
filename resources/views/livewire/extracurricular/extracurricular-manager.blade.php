<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Input Nilai Ekstrakurikuler</h1>
        <p class="text-sm text-slate-500 mt-1">
            Murid yang memiliki nilai ekstrakurikuler pada menu ini akan otomatis muncul di bagian Ekstrakurikuler pada rapor.
        </p>
    </div>

    @if(session('status'))
        <div class="rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <div class="bg-white rounded-xl border border-slate-200 p-6 grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Periode Rapor</label>
            <select wire:model.live="selectedPeriodId" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @foreach($periods as $period)
                    <option value="{{ $period->id }}">{{ $period->label() }} {{ $period->is_active ? '(Aktif)' : '' }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Kelas</label>
            <select wire:model.live="selectedClassroomId" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @foreach($classrooms as $classroom)
                    <option value="{{ $classroom->id }}">{{ $classroom->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Jenis Ekstrakurikuler</label>
            <select wire:model.live="extracurricularName" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                <option value="">-- Pilih Ekstrakurikuler --</option>
                @foreach($existingNames as $ekskulName)
                    <option value="{{ $ekskulName }}">{{ $ekskulName }}</option>
                @endforeach
            </select>
            @unless($hasMasterExtracurriculars)
                <span class="text-[11px] text-amber-700">Admin belum menambahkan daftar ekstrakurikuler untuk tahun ajaran aktif.</span>
            @endunless
            @error('extracurricularName') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
        </div>
    </div>

    <form wire:submit="save" class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs uppercase text-slate-500 bg-slate-50 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3 w-12">No</th>
                        <th class="px-4 py-3 w-28">NIS</th>
                        <th class="px-4 py-3">Nama Murid</th>
                        <th class="px-4 py-3 w-36">Nilai / Predikat</th>
                        <th class="px-4 py-3">Keterangan (Opsional)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($students ?? [] as $idx => $student)
                        <tr>
                            <td class="px-4 py-2.5 text-slate-500">{{ $idx + 1 }}</td>
                            <td class="px-4 py-2.5 font-mono text-xs">{{ $student->nis }}</td>
                            <td class="px-4 py-2.5 font-medium text-slate-900">{{ $student->name }}</td>
                            <td class="px-4 py-2.5">
                                <input type="text" wire:model="entries.{{ $student->id }}.score" placeholder="A / Baik / 90"
                                    class="w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs">
                            </td>
                            <td class="px-4 py-2.5">
                                <input type="text" wire:model="entries.{{ $student->id }}.description" placeholder="Kosongkan untuk keterangan otomatis"
                                    class="w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs">
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-6 text-center text-slate-500">Belum ada murid di kelas ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-slate-200 bg-slate-50 flex justify-end">
            <button type="submit" class="rounded-lg bg-slate-900 text-white px-5 py-2 text-sm font-medium hover:bg-slate-800">
                Simpan Nilai Ekstrakurikuler
            </button>
        </div>
    </form>
</div>
