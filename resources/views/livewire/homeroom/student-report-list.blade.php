<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Kelola & Cetak Rapor</h1>
        <p class="text-sm text-slate-500 mt-1">Lengkapi data non-akademik murid dan cetak dokumen Cover, Keterangan Diri Murid, serta Rapor.</p>
    </div>

    @if($classrooms->isEmpty())
        <div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-sm text-slate-500">
            Anda belum ditugaskan sebagai Wali Kelas pada tahun ajaran aktif ({{ $activeYear?->name ?? '-' }}).
        </div>
    @else
        <div class="bg-white rounded-xl border border-slate-200 p-5 flex flex-col md:flex-row gap-4 md:items-end justify-between">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 flex-1">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Kelas Perwalian</label>
                    <select wire:model.live="selectedClassroomId" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach($classrooms as $classroom)
                            <option value="{{ $classroom->id }}">{{ $classroom->name }} (Tingkat {{ $classroom->grade_level }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Periode Rapor</label>
                    <select wire:model.live="selectedPeriodId" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach($periods as $period)
                            <option value="{{ $period->id }}">{{ $period->label() }} {{ $period->is_active ? '(Aktif)' : '' }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            @if($selectedClassroom && $selectedPeriod)
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('homeroom.print.batch', ['classroom' => $selectedClassroom->id, 'period' => $selectedPeriod->id, 'type' => 'cover']) }}" target="_blank"
                        class="px-3 py-2 rounded-lg border border-slate-300 text-xs font-medium hover:bg-slate-50">
                        Cetak Semua Cover
                    </a>
                    <a href="{{ route('homeroom.print.batch', ['classroom' => $selectedClassroom->id, 'period' => $selectedPeriod->id, 'type' => 'biodata']) }}" target="_blank"
                        class="px-3 py-2 rounded-lg border border-slate-300 text-xs font-medium hover:bg-slate-50">
                        Cetak Semua Biodata
                    </a>
                    <a href="{{ route('homeroom.print.batch', ['classroom' => $selectedClassroom->id, 'period' => $selectedPeriod->id, 'type' => 'rapor']) }}" target="_blank"
                        class="px-3 py-2 rounded-lg bg-slate-900 text-white text-xs font-medium hover:bg-slate-800">
                        Cetak Semua Rapor
                    </a>
                </div>
            @endif
        </div>

        @if($selectedPeriod)
            <div class="text-xs text-slate-600 bg-slate-100 rounded-lg px-4 py-2.5">
                Aturan periode <strong>{{ $selectedPeriod->label() }}</strong>:
                {{ $selectedPeriod->requiresPrincipalSignature() ? 'Menampilkan tanda tangan Kepala Sekolah dan keterangan Naik Kelas / Tidak Naik Kelas.' : 'Tanpa tanda tangan Kepala Sekolah (hanya Orang Tua/Wali dan Wali Kelas).' }}
            </div>
        @endif

        <div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs uppercase text-slate-500 bg-slate-50 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">NIS</th>
                        <th class="px-4 py-3">Nama Murid</th>
                        <th class="px-4 py-3">Kelengkapan Nilai</th>
                        <th class="px-4 py-3">Absensi (S/I/A)</th>
                        @if($selectedPeriod?->supportsPromotion())
                            <th class="px-4 py-3">Kenaikan</th>
                        @endif
                        <th class="px-4 py-3 text-right">Aksi & Cetak</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($students ?? [] as $student)
                        @php
                            $filled = $gradeCounts->get($student->id, 0);
                            $report = $reportsByStudent->get($student->id);
                        @endphp
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs">{{ $student->nis }}</td>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $student->name }}</td>
                            <td class="px-4 py-3 text-xs">
                                <span class="px-2 py-0.5 rounded {{ $totalSubjects > 0 && $filled >= $totalSubjects ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $filled }} / {{ $totalSubjects }} Mapel
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600">
                                {{ $report?->sick_days ?? 0 }} / {{ $report?->permission_days ?? 0 }} / {{ $report?->absent_days ?? 0 }}
                            </td>
                            @if($selectedPeriod?->supportsPromotion())
                                <td class="px-4 py-3 text-xs text-slate-700">
                                    {{ $report?->promotion_note ?: ($report?->promotion_status ? str_replace('_', ' ', ucfirst($report->promotion_status)) : '-') }}
                                </td>
                            @endif
                            <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                                @if($selectedPeriod)
                                    <a href="{{ route('homeroom.student.edit', ['classroom' => $selectedClassroom->id, 'period' => $selectedPeriod->id, 'student' => $student->id]) }}"
                                        class="text-xs font-medium text-blue-600 hover:underline">
                                        Isi Data
                                    </a>
                                    <a href="{{ route('homeroom.print.single', ['classroom' => $selectedClassroom->id, 'period' => $selectedPeriod->id, 'student' => $student->id, 'type' => 'cover']) }}" target="_blank"
                                        class="text-xs font-medium text-slate-700 hover:underline">
                                        Cover
                                    </a>
                                    <a href="{{ route('homeroom.print.single', ['classroom' => $selectedClassroom->id, 'period' => $selectedPeriod->id, 'student' => $student->id, 'type' => 'biodata']) }}" target="_blank"
                                        class="text-xs font-medium text-slate-700 hover:underline">
                                        Biodata
                                    </a>
                                    <a href="{{ route('homeroom.print.single', ['classroom' => $selectedClassroom->id, 'period' => $selectedPeriod->id, 'student' => $student->id, 'type' => 'rapor']) }}" target="_blank"
                                        class="text-xs font-semibold text-emerald-700 hover:underline">
                                        Rapor
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada murid di kelas ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
</div>
