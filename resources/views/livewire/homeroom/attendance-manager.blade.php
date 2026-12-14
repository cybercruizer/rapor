<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Presensi Murid</h1>
            <p class="text-sm text-slate-500 mt-1">Input ketidakhadiran harian (Sakit, Ijin, Alpha, Keterangan) dan lihat rekap per rentang tanggal.</p>
        </div>

        <div class="inline-flex rounded-lg border border-slate-200 bg-white p-1">
            <button
                type="button"
                wire:click="setTab('input')"
                class="px-3 py-1.5 rounded-md text-xs font-medium transition {{ $activeTab === 'input' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100' }}"
            >
                Input Harian
            </button>
            <button
                type="button"
                wire:click="setTab('recap')"
                class="px-3 py-1.5 rounded-md text-xs font-medium transition {{ $activeTab === 'recap' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100' }}"
            >
                Rekap Rentang Tanggal
            </button>
        </div>
    </div>

    @if(session('status'))
        <div class="rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    @if($classrooms->isEmpty())
        <div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-sm text-slate-500">
            Anda belum ditetapkan sebagai wali kelas pada tahun ajaran aktif.
        </div>
    @else
        <div class="bg-white rounded-xl border border-slate-200 p-5 grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Kelas Perwalian</label>
                <select wire:model.live="selectedClassroomId" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach($classrooms as $classroom)
                        <option value="{{ $classroom->id }}">{{ $classroom->name }} (Tingkat {{ $classroom->grade_level }})</option>
                    @endforeach
                </select>
            </div>

            @if($activeTab === 'input')
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Tanggal Presensi</label>
                    <input type="date" wire:model.live="date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="px-2.5 py-1.5 rounded-lg bg-amber-50 text-amber-800 font-medium">S: {{ $dailySummary['S'] }}</span>
                    <span class="px-2.5 py-1.5 rounded-lg bg-blue-50 text-blue-800 font-medium">I: {{ $dailySummary['I'] }}</span>
                    <span class="px-2.5 py-1.5 rounded-lg bg-red-50 text-red-800 font-medium">A: {{ $dailySummary['A'] }}</span>
                </div>
            @else
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Rentang Tanggal</label>
                    <div class="flex items-center gap-2">
                        <input type="date" wire:model.live="startDate" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm">
                        <span class="text-xs text-slate-400">s/d</span>
                        <input type="date" wire:model.live="endDate" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Cari Murid</label>
                    <input type="text" wire:model.live.debounce.300ms="search" placeholder="Nama atau NIS..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            @endif
        </div>

        @if($activeTab === 'input')
            <form wire:submit="saveAttendance" class="bg-white rounded-xl border border-slate-200 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="text-xs uppercase text-slate-500 bg-slate-50 border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-3 w-12">No</th>
                                <th class="px-4 py-3 w-28">NIS</th>
                                <th class="px-4 py-3">Nama Murid</th>
                                <th class="px-4 py-3">Status Presensi</th>
                                <th class="px-4 py-3">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($students as $index => $student)
                                @php
                                    $currentStatus = $entries[$student->id]['status'] ?? '';
                                @endphp
                                <tr wire:key="att-input-{{ $student->id }}">
                                    <td class="px-4 py-3 text-slate-500">{{ $index + 1 }}</td>
                                    <td class="px-4 py-3 font-mono text-xs">{{ $student->nis }}</td>
                                    <td class="px-4 py-3 font-medium text-slate-900">{{ $student->name }}</td>
                                    <td class="px-4 py-3">
                                        <div class="inline-flex flex-wrap gap-1.5">
                                            <label class="cursor-pointer">
                                                <input type="radio" wire:model.live="entries.{{ $student->id }}.status" value="" class="sr-only">
                                                <span class="px-2.5 py-1 rounded text-xs font-medium border {{ $currentStatus === '' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-600 border-slate-300 hover:bg-slate-50' }}">
                                                    Hadir
                                                </span>
                                            </label>
                                            <label class="cursor-pointer">
                                                <input type="radio" wire:model.live="entries.{{ $student->id }}.status" value="S" class="sr-only">
                                                <span class="px-2.5 py-1 rounded text-xs font-medium border {{ $currentStatus === 'S' ? 'bg-amber-500 text-white border-amber-500' : 'bg-white text-slate-600 border-slate-300 hover:bg-slate-50' }}">
                                                    S (Sakit)
                                                </span>
                                            </label>
                                            <label class="cursor-pointer">
                                                <input type="radio" wire:model.live="entries.{{ $student->id }}.status" value="I" class="sr-only">
                                                <span class="px-2.5 py-1 rounded text-xs font-medium border {{ $currentStatus === 'I' ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-slate-600 border-slate-300 hover:bg-slate-50' }}">
                                                    I (Ijin)
                                                </span>
                                            </label>
                                            <label class="cursor-pointer">
                                                <input type="radio" wire:model.live="entries.{{ $student->id }}.status" value="A" class="sr-only">
                                                <span class="px-2.5 py-1 rounded text-xs font-medium border {{ $currentStatus === 'A' ? 'bg-red-600 text-white border-red-600' : 'bg-white text-slate-600 border-slate-300 hover:bg-slate-50' }}">
                                                    A (Alpha)
                                                </span>
                                            </label>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <input
                                            type="text"
                                            wire:model="entries.{{ $student->id }}.note"
                                            placeholder="Keterangan (opsional)..."
                                            class="w-full min-w-[180px] rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs"
                                        >
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-slate-500">
                                        Belum ada murid di kelas ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($students->isNotEmpty())
                    <div class="px-4 py-3 bg-slate-50 border-t border-slate-200 flex justify-end">
                        <button type="submit" class="rounded-lg bg-slate-900 text-white px-5 py-2 text-sm font-medium hover:bg-slate-800">
                            Simpan Presensi
                        </button>
                    </div>
                @endif
            </form>
        @else
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="bg-white rounded-xl border border-slate-200 p-4">
                    <div class="text-xs text-slate-500">Total Sakit (S)</div>
                    <div class="text-2xl font-bold text-amber-600 mt-1">{{ $recapTotals['S'] }}</div>
                </div>
                <div class="bg-white rounded-xl border border-slate-200 p-4">
                    <div class="text-xs text-slate-500">Total Ijin (I)</div>
                    <div class="text-2xl font-bold text-blue-600 mt-1">{{ $recapTotals['I'] }}</div>
                </div>
                <div class="bg-white rounded-xl border border-slate-200 p-4">
                    <div class="text-xs text-slate-500">Total Alpha (A)</div>
                    <div class="text-2xl font-bold text-red-600 mt-1">{{ $recapTotals['A'] }}</div>
                </div>
                <div class="bg-white rounded-xl border border-slate-200 p-4">
                    <div class="text-xs text-slate-500">Total Ketidakhadiran</div>
                    <div class="text-2xl font-bold text-slate-900 mt-1">{{ $recapTotals['total'] }}</div>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs uppercase text-slate-500 bg-slate-50 border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-3 w-12">No</th>
                            <th class="px-4 py-3 w-28">NIS</th>
                            <th class="px-4 py-3">Nama Murid</th>
                            <th class="px-4 py-3 text-center w-16">S</th>
                            <th class="px-4 py-3 text-center w-16">I</th>
                            <th class="px-4 py-3 text-center w-16">A</th>
                            <th class="px-4 py-3 text-center w-20">Total</th>
                            <th class="px-4 py-3">Rincian Tanggal &amp; Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($students as $index => $student)
                            @php
                                $recap = $recapByStudent->get($student->id);
                            @endphp
                            <tr wire:key="att-recap-{{ $student->id }}">
                                <td class="px-4 py-3 text-slate-500">{{ $index + 1 }}</td>
                                <td class="px-4 py-3 font-mono text-xs">{{ $student->nis }}</td>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $student->name }}</td>
                                <td class="px-4 py-3 text-center font-medium text-amber-700">{{ $recap['S'] ?? 0 }}</td>
                                <td class="px-4 py-3 text-center font-medium text-blue-700">{{ $recap['I'] ?? 0 }}</td>
                                <td class="px-4 py-3 text-center font-medium text-red-700">{{ $recap['A'] ?? 0 }}</td>
                                <td class="px-4 py-3 text-center font-bold text-slate-900">{{ $recap['total'] ?? 0 }}</td>
                                <td class="px-4 py-3 text-xs text-slate-600">
                                    @if($recap && $recap['details']->isNotEmpty())
                                        <div class="space-y-0.5">
                                            @foreach($recap['details'] as $detail)
                                                <div>
                                                    <span class="font-medium">{{ $detail->date->format('d/m/Y') }}</span>
                                                    <span class="px-1.5 py-0.5 rounded text-[11px] font-semibold {{ $detail->status === 'S' ? 'bg-amber-100 text-amber-800' : ($detail->status === 'I' ? 'bg-blue-100 text-blue-800' : 'bg-red-100 text-red-800') }}">
                                                        {{ $detail->status }}
                                                    </span>
                                                    @if($detail->note)
                                                        — {{ $detail->note }}
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-8 text-center text-slate-500">
                                    Tidak ada data murid yang sesuai.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    @endif
</div>
