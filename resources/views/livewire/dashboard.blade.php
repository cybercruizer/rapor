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
</div>
