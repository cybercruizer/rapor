<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Hapus Nilai</h1>
            <p class="text-sm text-slate-500 mt-1">
                Hapus data nilai murid per tahun ajaran, periode rapor, kelas, dan mata pelajaran.
            </p>
        </div>

        @if($totalMatchingGrades > 0)
            <button type="button" wire:click="deleteFiltered"
                wire:confirm="Apakah Anda yakin ingin menghapus {{ $totalMatchingGrades }} data nilai sesuai filter?"
                class="rounded-lg bg-red-600 text-white px-4 py-2 text-sm font-medium hover:bg-red-700 whitespace-nowrap">
                Hapus Nilai Terfilter ({{ $totalMatchingGrades }})
            </button>
        @endif
    </div>

    @if(session('status'))
        <div class="rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <div class="bg-white rounded-xl border border-slate-200 p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Tahun Ajaran</label>
            <select wire:model.live="selectedYearId" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                @foreach($years as $y)
                    <option value="{{ $y->id }}">{{ $y->name }} {{ $y->is_active ? '(Aktif)' : '' }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Periode Rapor</label>
            <select wire:model.live="selectedPeriodId" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                <option value="">Semua Periode</option>
                @foreach($periods as $p)
                    <option value="{{ $p->id }}">{{ $p->label() }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Kelas</label>
            <select wire:model.live="selectedClassroomId" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                <option value="">Semua Kelas</option>
                @foreach($classrooms as $c)
                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Mata Pelajaran</label>
            <select wire:model.live="selectedSubjectId" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                <option value="">Semua Mata Pelajaran</option>
                @foreach($subjects as $s)
                    <option value="{{ $s->id }}">{{ $s->code }} - {{ $s->name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="text-xs uppercase text-slate-500 bg-slate-50 border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">Periode Rapor</th>
                    <th class="px-4 py-3">Kelas</th>
                    <th class="px-4 py-3">Mata Pelajaran</th>
                    <th class="px-4 py-3 text-center w-32">Jumlah Nilai</th>
                    <th class="px-4 py-3 text-right w-24">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($groupedGrades as $row)
                    @php
                        $periodLabel = ($row->report_type === 'tengah_semester' ? 'Tengah Semester ' : 'Akhir Semester ')
                            .($row->semester === 'gasal' ? 'Gasal' : 'Genap');
                    @endphp
                    <tr>
                        <td class="px-4 py-3 text-xs text-slate-600">{{ $periodLabel }}</td>
                        <td class="px-4 py-3 font-medium text-slate-900">{{ $row->classroom_name }}</td>
                        <td class="px-4 py-3 text-slate-700">
                            <span class="font-mono text-xs text-slate-500 mr-1.5">{{ $row->subject_code }}</span>
                            {{ $row->subject_name }}
                        </td>
                        <td class="px-4 py-3 text-center font-semibold text-slate-900">{{ $row->total_grades }}</td>
                        <td class="px-4 py-3 text-right">
                            <button
                                wire:click="deleteGroup({{ $row->report_period_id }}, {{ $row->classroom_id }}, {{ $row->subject_id }})"
                                wire:confirm="Hapus {{ $row->total_grades }} nilai untuk mapel {{ $row->subject_name }} di kelas {{ $row->classroom_name }}?"
                                title="Hapus Nilai" aria-label="Hapus Nilai"
                                class="p-1.5 rounded-lg text-red-600 hover:bg-red-50 transition">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-6 text-center text-slate-500">Tidak ada data nilai yang sesuai filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
