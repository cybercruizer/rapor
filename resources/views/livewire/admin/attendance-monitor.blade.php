<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Monitoring Presensi Seluruh Rombel</h1>
            <p class="text-sm text-slate-500 mt-1">Pantau rekap dan catatan ketidakhadiran murid (Sakit, Ijin, Alpha) lintas rombel dengan filter.</p>
        </div>
        <button type="button" wire:click="resetFilters" class="px-3 py-2 rounded-lg border border-slate-300 text-xs font-medium text-slate-700 hover:bg-slate-50 self-start md:self-auto">
            Reset Filter
        </button>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Tahun Ajaran</label>
            <select wire:model.live="academicYearId" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua Tahun</option>
                @foreach($academicYears as $year)
                    <option value="{{ $year->id }}">{{ $year->name }}{{ $year->is_active ? ' (Aktif)' : '' }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Tingkat</label>
            <select wire:model.live="gradeLevel" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua Tingkat</option>
                <option value="10">Tingkat 10</option>
                <option value="11">Tingkat 11</option>
                <option value="12">Tingkat 12</option>
            </select>
        </div>

        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Rombel / Kelas</label>
            <select wire:model.live="classroomId" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua Rombel</option>
                @foreach($classrooms as $classroom)
                    <option value="{{ $classroom->id }}">{{ $classroom->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Status</label>
            <select wire:model.live="statusFilter" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua (S / I / A)</option>
                <option value="S">S (Sakit)</option>
                <option value="I">I (Ijin)</option>
                <option value="A">A (Alpha)</option>
            </select>
        </div>

        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Dari Tanggal</label>
            <input type="date" wire:model.live="startDate" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm">
        </div>

        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Sampai Tanggal</label>
            <input type="date" wire:model.live="endDate" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm">
        </div>

        <div class="sm:col-span-2 lg:col-span-6">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari NIS atau Nama Murid..." class="w-full md:w-80 rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Total Sakit (S)</div>
            <div class="text-2xl font-bold text-amber-600 mt-1">{{ $totals['S'] }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Total Ijin (I)</div>
            <div class="text-2xl font-bold text-blue-600 mt-1">{{ $totals['I'] }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Total Alpha (A)</div>
            <div class="text-2xl font-bold text-red-600 mt-1">{{ $totals['A'] }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Total Ketidakhadiran</div>
            <div class="text-2xl font-bold text-slate-900 mt-1">{{ $totals['total'] }}</div>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
        <div class="px-4 py-3 border-b border-slate-200 bg-slate-50/70">
            <h2 class="text-sm font-semibold text-slate-800">Ringkasan Per Rombel</h2>
        </div>
        <table class="w-full text-sm text-left">
            <thead class="text-xs uppercase text-slate-500 bg-slate-50 border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">Rombel</th>
                    <th class="px-4 py-3">Tingkat</th>
                    <th class="px-4 py-3">Wali Kelas</th>
                    <th class="px-4 py-3 text-center">S</th>
                    <th class="px-4 py-3 text-center">I</th>
                    <th class="px-4 py-3 text-center">A</th>
                    <th class="px-4 py-3 text-center">Total</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($filteredClassrooms as $classroom)
                    @php
                        $stats = $classroomStats->get($classroom->id, collect())->keyBy('status');
                        $sCount = (int) ($stats->get('S')?->total ?? 0);
                        $iCount = (int) ($stats->get('I')?->total ?? 0);
                        $aCount = (int) ($stats->get('A')?->total ?? 0);
                    @endphp
                    <tr wire:key="mon-room-{{ $classroom->id }}">
                        <td class="px-4 py-3 font-medium text-slate-900">{{ $classroom->name }}</td>
                        <td class="px-4 py-3 text-slate-600">Tingkat {{ $classroom->grade_level }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $classroom->homeroomTeacher?->name ?: '-' }}</td>
                        <td class="px-4 py-3 text-center font-medium text-amber-700">{{ $sCount }}</td>
                        <td class="px-4 py-3 text-center font-medium text-blue-700">{{ $iCount }}</td>
                        <td class="px-4 py-3 text-center font-medium text-red-700">{{ $aCount }}</td>
                        <td class="px-4 py-3 text-center font-bold text-slate-900">{{ $sCount + $iCount + $aCount }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-6 text-center text-slate-500">Tidak ada rombel yang sesuai filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
        <div class="px-4 py-3 border-b border-slate-200 bg-slate-50/70">
            <h2 class="text-sm font-semibold text-slate-800">Detail Catatan Presensi</h2>
        </div>
        <table class="w-full text-sm text-left">
            <thead class="text-xs uppercase text-slate-500 bg-slate-50 border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">Tanggal</th>
                    <th class="px-4 py-3">Rombel</th>
                    <th class="px-4 py-3">NIS</th>
                    <th class="px-4 py-3">Nama Murid</th>
                    <th class="px-4 py-3 text-center">Status</th>
                    <th class="px-4 py-3">Keterangan</th>
                    <th class="px-4 py-3">Diinput Oleh</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($records as $record)
                    <tr wire:key="mon-rec-{{ $record->id }}">
                        <td class="px-4 py-3 whitespace-nowrap text-slate-700">{{ $record->date->format('d/m/Y') }}</td>
                        <td class="px-4 py-3 font-medium text-slate-900">{{ $record->classroom?->name ?: '-' }}</td>
                        <td class="px-4 py-3 font-mono text-xs">{{ $record->student?->nis ?: '-' }}</td>
                        <td class="px-4 py-3 font-medium text-slate-900">{{ $record->student?->name ?: '-' }}</td>
                        <td class="px-4 py-3 text-center">
                            <span class="px-2 py-0.5 rounded text-xs font-semibold {{ $record->status === 'S' ? 'bg-amber-100 text-amber-800' : ($record->status === 'I' ? 'bg-blue-100 text-blue-800' : 'bg-red-100 text-red-800') }}">
                                {{ $record->status }} ({{ $record->statusLabel() }})
                            </span>
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $record->note ?: '-' }}</td>
                        <td class="px-4 py-3 text-xs text-slate-500">{{ $record->recorder?->name ?: '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-slate-500">
                            Belum ada catatan ketidakhadiran yang sesuai filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if($records->hasPages())
            <div class="px-4 py-3 border-t border-slate-200">
                {{ $records->links() }}
            </div>
        @endif
    </div>
</div>
