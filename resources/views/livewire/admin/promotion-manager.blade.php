<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Kenaikan Kelas</h1>
        <p class="text-sm text-slate-500 mt-1">
            Proses kenaikan kelas murid dari kelas asal ke kelas tujuan pada tahun ajaran berikutnya.
        </p>
    </div>

    @if(session('status'))
        <div class="rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif

    <div class="bg-white rounded-xl border border-slate-200 p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="space-y-3">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Asal</div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Tahun Ajaran Asal</label>
                    <select wire:model.live="sourceYearId" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach($years as $y)
                            <option value="{{ $y->id }}">{{ $y->name }} {{ $y->is_active ? '(Aktif)' : '' }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Kelas Asal</label>
                    <select wire:model.live="sourceClassroomId" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">-- Pilih Kelas --</option>
                        @foreach($sourceClassrooms as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="space-y-3">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Tujuan</div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Tahun Ajaran Tujuan</label>
                    <select wire:model.live="targetYearId" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach($years as $y)
                            <option value="{{ $y->id }}">{{ $y->name }} {{ $y->is_active ? '(Aktif)' : '' }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Kelas Tujuan</label>
                    <select wire:model.live="targetClassroomId" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">-- Pilih Kelas --</option>
                        @foreach($targetClassrooms as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                    @error('targetClassroomId') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>
    </div>

    <form wire:submit="promote" class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="p-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <div class="text-sm font-medium text-slate-700">
                Daftar Murid {{ $sourceClassroom?->name ?? '' }}
                <span class="text-xs text-slate-500 ml-2">({{ count($selectedStudentIds) }} dipilih)</span>
            </div>
            <div class="flex gap-2">
                <button type="button" wire:click="selectAll" class="px-3 py-1.5 rounded border border-slate-300 text-xs hover:bg-slate-50">Pilih Semua</button>
                <button type="button" wire:click="clearSelection" class="px-3 py-1.5 rounded border border-slate-300 text-xs hover:bg-slate-50">Kosongkan</button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs uppercase text-slate-500 bg-slate-50 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3 w-12">Pilih</th>
                        <th class="px-4 py-3 w-28">NIS</th>
                        <th class="px-4 py-3">Nama Murid</th>
                        <th class="px-4 py-3">Status Rapor Genap</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($sourceClassroom?->students ?? [] as $student)
                        @php $report = $reportsByStudent->get($student->id); @endphp
                        <tr>
                            <td class="px-4 py-2.5">
                                <input type="checkbox" value="{{ $student->id }}" wire:model.live="selectedStudentIds" class="rounded border-slate-300">
                            </td>
                            <td class="px-4 py-2.5 font-mono text-xs">{{ $student->nis }}</td>
                            <td class="px-4 py-2.5 font-medium text-slate-900">{{ $student->name }}</td>
                            <td class="px-4 py-2.5 text-xs">
                                @if($report?->promotion_status === 'naik_kelas')
                                    <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800">Naik Kelas</span>
                                @elseif($report?->promotion_status === 'tidak_naik_kelas')
                                    <span class="px-2 py-0.5 rounded bg-red-100 text-red-800">Tidak Naik Kelas</span>
                                @elseif($report?->promotion_status)
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700">{{ str_replace('_', ' ', ucfirst($report->promotion_status)) }}</span>
                                @else
                                    <span class="text-slate-400">Belum diisi</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-6 text-center text-slate-500">Belum ada murid pada kelas asal.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-slate-200 bg-slate-50 flex items-center justify-between">
            @error('selectedStudentIds') <span class="text-xs text-red-600">{{ $message }}</span> @else <span></span> @enderror
            <button type="submit" class="rounded-lg bg-slate-900 text-white px-5 py-2 text-sm font-medium hover:bg-slate-800">
                Proses Naik Kelas
            </button>
        </div>
    </form>
</div>
