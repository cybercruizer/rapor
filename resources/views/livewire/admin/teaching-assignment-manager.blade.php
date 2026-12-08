<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Penugasan Guru Mapel</h1>
            <p class="text-sm text-slate-500 mt-1">Tentukan guru pengampu untuk masing-masing kelas dan mata pelajaran.</p>
        </div>

        <select wire:model.live="selectedYearId" class="rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
            @foreach($years as $y)
                <option value="{{ $y->id }}">TA {{ $y->name }} {{ $y->is_active ? '(Aktif)' : '' }}</option>
            @endforeach
        </select>
    </div>

    @if(session('status'))
        <div class="rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif

    <form wire:submit="save" class="bg-white rounded-xl border border-slate-200 p-6 grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Kelas</label>
            <select wire:model.live="classroom_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">-- Pilih Kelas --</option>
                @foreach($classrooms as $classroom)
                    <option value="{{ $classroom->id }}">{{ $classroom->name }} (Tingkat {{ $classroom->grade_level }})</option>
                @endforeach
            </select>
            @error('classroom_id') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Mata Pelajaran</label>
            <select wire:model="subject_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">-- Pilih Mapel --</option>
                @foreach($availableSubjects as $gls)
                    <option value="{{ $gls->subject_id }}">{{ $gls->displayName() }}{{ $gls->is_elective ? ' (Pilihan)' : '' }}</option>
                @endforeach
            </select>
            @error('subject_id') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Guru Pengampu</label>
            <select wire:model="teacher_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">-- Pilih Guru --</option>
                @foreach($teachers as $teacher)
                    <option value="{{ $teacher->id }}">{{ $teacher->name }}</option>
                @endforeach
            </select>
            @error('teacher_id') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
        </div>
        <button type="submit" class="rounded-lg bg-slate-900 text-white px-4 py-2 text-sm font-medium hover:bg-slate-800">
            + Simpan Penugasan
        </button>
    </form>

    <div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="text-xs uppercase text-slate-500 bg-slate-50 border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">Kelas</th>
                    <th class="px-4 py-3">Mata Pelajaran</th>
                    <th class="px-4 py-3">Guru Pengampu</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($assignments as $assignment)
                    <tr>
                        <td class="px-4 py-3 font-medium text-slate-900">{{ $assignment->classroom->name }}</td>
                        <td class="px-4 py-3 text-slate-700">{{ $assignment->subject->name }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $assignment->teacher->name }}</td>
                        <td class="px-4 py-3 text-right">
                            <button wire:click="delete({{ $assignment->id }})" wire:confirm="Hapus penugasan ini?"
                                title="Hapus" aria-label="Hapus"
                                class="p-1.5 rounded-lg text-red-600 hover:bg-red-50 transition">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-6 text-center text-slate-500">Belum ada penugasan guru mapel.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
