<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Kelas & Penempatan Murid</h1>
            <p class="text-sm text-slate-500 mt-1">Atur rombongan belajar, wali kelas, dan anggota murid per tahun ajaran.</p>
        </div>

        <div class="flex flex-wrap gap-2">
            <select wire:model.live="filterMajorId" class="rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                <option value="">Semua Jurusan</option>
                @foreach($majors as $m)
                    <option value="{{ $m->id }}">{{ $m->code }} - {{ $m->name }}</option>
                @endforeach
            </select>
            <select wire:model.live="selectedYearId" class="rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                @foreach($years as $y)
                    <option value="{{ $y->id }}">TA {{ $y->name }} {{ $y->is_active ? '(Aktif)' : '' }}</option>
                @endforeach
            </select>
            <button type="button" wire:click="openCreateModal"
                class="rounded-lg bg-slate-900 text-white px-4 py-2 text-sm font-medium hover:bg-slate-800 whitespace-nowrap">
                + Tambah Kelas
            </button>
        </div>
    </div>

    @if(session('status'))
        <div class="rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Import Excel Data Kelas</h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Format kolom: <code class="bg-slate-100 px-1 rounded">nama_kelas, tingkat, kode_jurusan, fase, email_wali_kelas</code>. Diimpor ke tahun ajaran terpilih.
                </p>
            </div>
            <button type="button" wire:click="downloadTemplate"
                class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50 whitespace-nowrap">
                ↓ Unduh Template Excel
            </button>
        </div>

        <form wire:submit="importExcel" class="flex flex-col md:flex-row gap-3 md:items-end">
            <div class="flex-1">
                <input type="file" wire:model="excelFile" accept=".xlsx,.xls"
                    class="w-full text-sm text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
                @error('excelFile') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>
            <button type="submit" wire:loading.attr="disabled"
                class="rounded-lg bg-slate-900 text-white px-5 py-2 text-sm font-medium hover:bg-slate-800 disabled:opacity-50 whitespace-nowrap">
                <span wire:loading.remove wire:target="importExcel">Import Data Kelas</span>
                <span wire:loading wire:target="importExcel">Mengimpor...</span>
            </button>
        </form>

        @if($createdCount !== null)
            <div class="rounded-lg bg-slate-50 border border-slate-200 p-3 text-xs space-y-1">
                <div class="font-medium text-slate-800">
                    Hasil Import: <span class="text-emerald-700">{{ $createdCount }} baru</span>,
                    <span class="text-blue-700">{{ $updatedCount }} diperbarui</span>,
                    <span class="text-amber-700">{{ $skippedCount }} dilewati</span>.
                </div>
                @if($importErrors !== [])
                    <ul class="list-disc list-inside text-red-600 space-y-0.5">
                        @foreach($importErrors as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endif
    </div>

    @if($showFormModal)
        <div wire:click.self="closeModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4 transition-opacity">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-xl">
                <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                    <h2 class="text-base font-bold text-slate-900">
                        {{ $editingId ? 'Edit Kelas' : 'Tambah Kelas Baru' }}
                    </h2>
                    <button type="button" wire:click="closeModal" class="text-slate-400 hover:text-slate-600 text-xl leading-none">&times;</button>
                </div>

                <form wire:submit="createClassroom" class="p-6 space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Jurusan</label>
                            <select wire:model="major_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="">-- Umum / Tanpa Jurusan --</option>
                                @foreach($majors as $m)
                                    <option value="{{ $m->id }}">{{ $m->code }} - {{ $m->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Tingkat</label>
                            <select wire:model.live="grade_level" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="10">Kelas X (10)</option>
                                <option value="11">Kelas XI (11)</option>
                                <option value="12">Kelas XII (12)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Nama Kelas *</label>
                            <input type="text" wire:model="name" placeholder="X TKJ 1" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @error('name') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Fase</label>
                            <input type="text" wire:model="phase" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-medium text-slate-700 mb-1">Wali Kelas</label>
                            <select wire:model="homeroom_teacher_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="">-- Pilih Wali Kelas --</option>
                                @foreach($teachers as $teacher)
                                    <option value="{{ $teacher->id }}">{{ $teacher->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
                        <button type="button" wire:click="closeModal" class="px-4 py-2 rounded-lg border border-slate-300 text-sm hover:bg-slate-50">Batal</button>
                        <button type="submit" class="px-5 py-2 rounded-lg bg-slate-900 text-white text-sm font-medium hover:bg-slate-800">
                            {{ $editingId ? 'Simpan Perubahan' : 'Simpan Kelas' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs uppercase text-slate-500 bg-slate-50 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">Kelas</th>
                        <th class="px-4 py-3">Wali Kelas</th>
                        <th class="px-4 py-3">Murid</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($classrooms as $classroom)
                        <tr class="{{ $managingClassroomId === $classroom->id ? 'bg-blue-50/50' : '' }}">
                            <td class="px-4 py-3 font-medium text-slate-900">
                                {{ $classroom->name }}
                                <span class="text-xs text-slate-500 block">
                                    {{ $classroom->major ? $classroom->major->code.' · ' : '' }}Tingkat {{ $classroom->grade_level }} · Fase {{ $classroom->phase }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $classroom->homeroomTeacher?->name ?? '-' }}</td>
                            <td class="px-4 py-3">{{ $classroom->students->count() }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    <button wire:click="manageStudents({{ $classroom->id }})" title="Kelola Anggota Kelas" aria-label="Anggota"
                                        class="p-1.5 rounded-lg text-indigo-600 hover:bg-indigo-50 transition">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    </button>
                                    <button wire:click="editClassroom({{ $classroom->id }})" title="Edit" aria-label="Edit"
                                        class="p-1.5 rounded-lg text-blue-600 hover:bg-blue-50 transition">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    </button>
                                    <button wire:click="deleteClassroom({{ $classroom->id }})" wire:confirm="Hapus kelas ini?"
                                        title="Hapus" aria-label="Hapus"
                                        class="p-1.5 rounded-lg text-red-600 hover:bg-red-50 transition">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-6 text-center text-slate-500">Belum ada kelas pada tahun ajaran ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
            @if($managingClassroom)
                <h2 class="font-bold text-slate-900">Anggota Kelas: {{ $managingClassroom->name }}</h2>
                <div class="flex gap-2">
                    <select wire:model="selectedStudentId" class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">-- Pilih Murid Belum Punya Kelas --</option>
                        @foreach($availableStudents as $student)
                            <option value="{{ $student->id }}">{{ $student->nis }} - {{ $student->name }}</option>
                        @endforeach
                    </select>
                    <button wire:click="assignStudent" class="rounded-lg bg-slate-900 text-white px-4 py-2 text-sm font-medium hover:bg-slate-800">
                        Masukkan
                    </button>
                </div>

                <ul class="divide-y divide-slate-100 text-sm">
                    @forelse($managingClassroom->students as $student)
                        <li class="py-2 flex items-center justify-between">
                            <span><span class="font-mono text-xs text-slate-500 mr-2">{{ $student->nis }}</span>{{ $student->name }}</span>
                            <button wire:click="removeStudent({{ $student->id }})" class="text-xs text-red-600 hover:underline">Keluarkan</button>
                        </li>
                    @empty
                        <li class="py-4 text-center text-slate-500">Belum ada murid di kelas ini.</li>
                    @endforelse
                </ul>
            @else
                <div class="py-12 text-center text-sm text-slate-500">
                    Klik <strong>Anggota</strong> pada salah satu kelas untuk menambahkan atau mengeluarkan murid.
                </div>
            @endif
        </div>
    </div>
</div>
