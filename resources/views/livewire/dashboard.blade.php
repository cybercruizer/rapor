<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Dashboard</h1>
        <p class="text-sm text-slate-500 mt-1">
            Selamat datang, <span class="font-medium text-slate-700">{{ $user->name }}</span>.
        </p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-400">Tahun Ajaran Aktif</div>
            <div class="text-xl font-bold text-slate-900 mt-1">{{ $activeYear?->name ?? 'Belum Diatur' }}</div>
            <div class="text-xs text-emerald-700 mt-1">
                Periode Rapor: {{ $activePeriod?->label() ?? 'Belum Diatur' }}
            </div>
        </div>

        @if($user->isAdmin())
            <div class="bg-white rounded-xl border border-slate-200 p-5">
                <div class="text-xs font-medium uppercase tracking-wider text-slate-400">Total Murid / Mapel</div>
                <div class="text-xl font-bold text-slate-900 mt-1">{{ $studentCount }} Murid · {{ $subjectCount }} Mapel</div>
                <div class="text-xs text-slate-500 mt-1">{{ $classroomCount }} Kelas di tahun ajaran aktif</div>
            </div>
        @endif

        @if($user->isSubjectTeacher())
            <div class="bg-white rounded-xl border border-slate-200 p-5">
                <div class="text-xs font-medium uppercase tracking-wider text-slate-400">Penugasan Guru Mapel</div>
                <div class="text-xl font-bold text-slate-900 mt-1">{{ $assignmentCount }} Kelas/Mapel</div>
                <a href="{{ route('teacher.grades') }}" class="inline-block text-xs text-blue-600 hover:underline mt-2">
                    Upload Nilai Excel →
                </a>
            </div>
        @endif

        @if($user->isHomeroomTeacher())
            <div class="bg-white rounded-xl border border-slate-200 p-5">
                <div class="text-xs font-medium uppercase tracking-wider text-slate-400">Perwalian Kelas</div>
                <div class="text-xl font-bold text-slate-900 mt-1">{{ $homeroomCount }} Kelas</div>
                <a href="{{ route('homeroom.reports') }}" class="inline-block text-xs text-blue-600 hover:underline mt-2">
                    Kelola & Cetak Rapor →
                </a>
            </div>
        @endif
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Grafik Bar Vertikal: Rata-rata Nilai Kelas pada Event Ujian Tahun Ajaran Berjalan --}}
        <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Rata-rata Nilai Kelas</h2>
                    <p class="text-xs text-slate-500">Event ujian pada TA {{ $activeYear?->name ?? '-' }}</p>
                </div>
                @if($periods->isNotEmpty())
                    <select wire:model.live="selectedPeriodId" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                        @foreach($periods as $period)
                            <option value="{{ $period->id }}">{{ $period->label() }}</option>
                        @endforeach
                    </select>
                @endif
            </div>

            @if($classroomAverages->isEmpty())
                <div class="h-48 flex items-center justify-center text-sm text-slate-400 border border-dashed border-slate-200 rounded-lg">
                    Belum ada data nilai untuk event ujian ini.
                </div>
            @else
                <div class="pt-4">
                    <div class="h-52 flex items-end gap-4 border-b border-l border-slate-200 px-4 pb-2 pt-6 relative">
                        @foreach($classroomAverages as $row)
                            @php
                                $avg = (float) $row->avg_score;
                                $heightPercent = min(100, max(4, $avg));
                            @endphp
                            <div class="flex-1 flex flex-col items-center justify-end h-full min-w-[48px]">
                                <span class="text-xs font-semibold text-slate-700 mb-1">{{ number_format($avg, 1) }}</span>
                                <div class="w-full max-w-[48px] bg-slate-800 hover:bg-slate-700 rounded-t-md transition-all"
                                     style="height: {{ $heightPercent }}%"
                                     title="{{ $row->classroom_name }}: {{ number_format($avg, 2) }} ({{ $row->grade_count }} nilai)">
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="flex gap-4 px-4 pt-2">
                        @foreach($classroomAverages as $row)
                            <div class="flex-1 text-center text-xs font-medium text-slate-600 truncate min-w-[48px]" title="{{ $row->classroom_name }}">
                                {{ $row->classroom_name }}
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        {{-- Grafik Horizontal Bar: Rata-rata Nilai per Mapel Tahun Ajaran Berjalan --}}
        <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
            <div>
                <h2 class="text-base font-bold text-slate-900">Rata-rata Nilai per Mata Pelajaran</h2>
                <p class="text-xs text-slate-500">Akumulasi nilai TA {{ $activeYear?->name ?? '-' }}</p>
            </div>

            @if($subjectAverages->isEmpty())
                <div class="h-48 flex items-center justify-center text-sm text-slate-400 border border-dashed border-slate-200 rounded-lg">
                    Belum ada data nilai mata pelajaran pada tahun ajaran ini.
                </div>
            @else
                <div class="space-y-3 pt-1">
                    @foreach($subjectAverages as $row)
                        @php
                            $avg = (float) $row->avg_score;
                            $widthPercent = min(100, max(2, $avg));
                        @endphp
                        <div class="space-y-1">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-medium text-slate-700 truncate pr-2" title="{{ $row->subject_name }}">
                                    {{ $row->subject_name }}
                                </span>
                                <span class="font-semibold text-slate-900 shrink-0">{{ number_format($avg, 1) }}</span>
                            </div>
                            <div class="w-full bg-slate-100 rounded-full h-3 overflow-hidden">
                                <div class="bg-emerald-600 h-3 rounded-full transition-all"
                                     style="width: {{ $widthPercent }}%"
                                     title="{{ $row->subject_name }}: {{ number_format($avg, 2) }}">
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
