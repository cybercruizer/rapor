<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Legger Nilai per Kelas</h1>
            <p class="text-sm text-slate-500 mt-1">
                Rekapitulasi nilai seluruh mata pelajaran, jumlah, rata-rata, dan peringkat murid per kelas.
            </p>
        </div>

        @if($selectedClassroom && $selectedPeriod)
            <button type="button" wire:click="downloadExcel"
                class="rounded-lg bg-emerald-700 text-white px-4 py-2 text-sm font-medium hover:bg-emerald-800 whitespace-nowrap">
                ↓ Download Legger Excel
            </button>
        @endif
    </div>

    @if(session('error'))
        <div class="rounded-lg bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
    @endif

    <div class="bg-white rounded-xl border border-slate-200 p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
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
                @foreach($periods as $p)
                    <option value="{{ $p->id }}">{{ $p->label() }} {{ $p->is_active ? '(Aktif)' : '' }}</option>
                @endforeach
            </select>
        </div>

        @if($user->isAdmin())
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Filter Jurusan</label>
                <select wire:model.live="filterMajorId" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                    <option value="">Semua Jurusan</option>
                    @foreach($majors as $m)
                        <option value="{{ $m->id }}">{{ $m->code }} - {{ $m->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Filter Tingkat</label>
                <select wire:model.live="filterGradeLevel" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                    <option value="">Semua Tingkat</option>
                    <option value="10">Kelas X (10)</option>
                    <option value="11">Kelas XI (11)</option>
                    <option value="12">Kelas XII (12)</option>
                </select>
            </div>
        @endif

        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Pilih Kelas</label>
            <select wire:model.live="selectedClassroomId" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                @forelse($classrooms as $c)
                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                @empty
                    <option value="">-- Tidak ada kelas --</option>
                @endforelse
            </select>
        </div>
    </div>

    @if(! $selectedClassroom || ! $selectedPeriod)
        <div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-sm text-slate-500">
            Pilih kelas dan periode rapor untuk menampilkan legger nilai.
        </div>
    @else
        <div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
            <div class="px-4 py-3 border-b border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600">
                <div>
                    Kelas: <strong class="text-slate-900">{{ $selectedClassroom->name }}</strong>
                    @if($selectedClassroom->major)
                        · Jurusan: <strong class="text-slate-900">{{ $selectedClassroom->major->name }}</strong>
                    @endif
                    · Wali Kelas: <strong class="text-slate-900">{{ $selectedClassroom->homeroomTeacher?->name ?? '-' }}</strong>
                </div>
                <div>
                    Periode: <strong class="text-slate-900">{{ $selectedPeriod->label() }}</strong>
                </div>
            </div>

            <table class="w-full text-xs text-left">
                <thead class="uppercase text-slate-600 bg-slate-50 border-b border-slate-200">
                    <tr>
                        <th class="px-3 py-3 text-center w-14">Rank</th>
                        <th class="px-3 py-3 w-24">NIS</th>
                        <th class="px-3 py-3 min-w-[160px]">Nama Murid</th>
                        @foreach($subjects as $gls)
                            <th class="px-2 py-3 text-center min-w-[60px]" title="{{ $gls->displayName() }}">
                                {{ $gls->subject->code }}
                            </th>
                        @endforeach
                        <th class="px-3 py-3 text-center bg-slate-100 font-bold">Jumlah</th>
                        <th class="px-3 py-3 text-center bg-slate-100 font-bold">Rata-rata</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($rows as $row)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-3 py-2.5 text-center font-bold">
                                <span class="inline-flex items-center justify-center w-6 h-6 rounded-full {{ $row['rank'] <= 3 ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-700' }}">
                                    {{ $row['rank'] }}
                                </span>
                            </td>
                            <td class="px-3 py-2.5 font-mono text-slate-500">{{ $row['student']->nis }}</td>
                            <td class="px-3 py-2.5 font-medium text-slate-900">{{ $row['student']->name }}</td>
                            @foreach($subjects as $gls)
                                @php $val = $row['scores'][$gls->subject_id] ?? null; @endphp
                                <td class="px-2 py-2.5 text-center {{ $val !== null && $val < 75 ? 'text-red-600 font-semibold' : 'text-slate-700' }}">
                                    {{ $val !== null ? number_format((float) $val, 0) : '-' }}
                                </td>
                            @endforeach
                            <td class="px-3 py-2.5 text-center font-bold bg-slate-50 text-slate-900">
                                {{ number_format((float) $row['total'], 0) }}
                            </td>
                            <td class="px-3 py-2.5 text-center font-bold bg-slate-50 text-emerald-700">
                                {{ number_format((float) $row['average'], 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 5 + $subjects->count() }}" class="px-4 py-6 text-center text-slate-500">
                                Belum ada murid pada kelas dan periode ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
</div>
