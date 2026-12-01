<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Upload Nilai per Mapel (Wali Kelas)</h1>
        <p class="text-sm text-slate-500 mt-1">
            Unggah nilai seluruh murid di kelas perwalian Anda berdasarkan mata pelajaran menggunakan kolom <code class="bg-slate-100 px-1.5 py-0.5 rounded text-xs">[nis, nama, nilai]</code>.
        </p>
    </div>

    @if(session('status'))
        <div class="rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-lg bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
    @endif

    @if($classrooms->isEmpty())
        <div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-sm text-slate-500">
            Anda belum ditugaskan sebagai Wali Kelas pada tahun ajaran aktif ({{ $activeYear?->name ?? '-' }}).
        </div>
    @else
        <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-5">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Kelas Perwalian</label>
                    <select wire:model.live="selectedClassroomId" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach($classrooms as $classroom)
                            <option value="{{ $classroom->id }}">{{ $classroom->name }} (Tingkat {{ $classroom->grade_level }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Mata Pelajaran</label>
                    <select wire:model.live="selectedSubjectId" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @forelse($subjects as $gls)
                            <option value="{{ $gls->subject_id }}">{{ $gls->displayName() }}{{ $gls->is_elective ? ' (Pilihan)' : '' }}</option>
                        @empty
                            <option value="">-- Belum ada mapel di tingkat ini --</option>
                        @endforelse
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

            <div class="flex flex-col md:flex-row md:items-end gap-4 pt-2 border-t border-slate-100">
                <div>
                    <button type="button" wire:click="downloadTemplate"
                        class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        ↓ Unduh Template Excel
                    </button>
                </div>

                <form wire:submit="importGrades" class="flex-1 flex flex-col md:flex-row gap-3 md:items-end">
                    <div class="flex-1">
                        <label class="block text-xs font-medium text-slate-700 mb-1">Pilih File Excel (.xlsx / .xls)</label>
                        <input type="file" wire:model="excelFile" accept=".xlsx,.xls"
                            class="w-full text-sm text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
                        @error('excelFile') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                    </div>
                    <button type="submit" wire:loading.attr="disabled"
                        class="rounded-lg bg-slate-900 text-white px-5 py-2 text-sm font-medium hover:bg-slate-800 disabled:opacity-50">
                        <span wire:loading.remove wire:target="importGrades">Upload & Simpan Nilai</span>
                        <span wire:loading wire:target="importGrades">Memproses...</span>
                    </button>
                </form>
            </div>

            @if($importedCount !== null)
                <div class="rounded-lg bg-slate-50 border border-slate-200 p-4 text-sm space-y-2">
                    <div class="font-medium text-slate-900">
                        Ringkasan Import: <span class="text-emerald-700">{{ $importedCount }} berhasil</span>,
                        <span class="text-amber-700">{{ $skippedCount }} dilewati/gagal</span>.
                    </div>
                    @if($importErrors !== [])
                        <ul class="list-disc list-inside text-xs text-red-600 space-y-1">
                            @foreach($importErrors as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endif
        </div>

        <div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs uppercase text-slate-500 bg-slate-50 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3 w-12">No</th>
                        <th class="px-4 py-3">NIS</th>
                        <th class="px-4 py-3">Nama Murid</th>
                        <th class="px-4 py-3 w-28">Nilai</th>
                        <th class="px-4 py-3">Capaian Kompetensi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($students as $index => $student)
                        @php $grade = $gradesByStudent->get($student->id); @endphp
                        <tr>
                            <td class="px-4 py-3 text-slate-500">{{ $index + 1 }}</td>
                            <td class="px-4 py-3 font-mono text-xs">{{ $student->nis }}</td>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $student->name }}</td>
                            <td class="px-4 py-3 font-semibold">{{ $grade ? number_format((float) $grade->score, 0) : '-' }}</td>
                            <td class="px-4 py-3 text-xs text-slate-600">{{ $grade?->competency_description ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-6 text-center text-slate-500">Belum ada murid di kelas ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
</div>
