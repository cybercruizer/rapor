<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Data Murid</h1>
            <p class="text-sm text-slate-500 mt-1">Kelola data induk dan biodata lengkap murid untuk cetak Cover, Keterangan Diri Murid, dan Rapor.</p>
        </div>
        @if($isAdmin)
            <button type="button" wire:click="openCreateModal"
                class="rounded-lg bg-slate-900 text-white px-4 py-2 text-sm font-medium hover:bg-slate-800 whitespace-nowrap">
                + Tambah Murid
            </button>
        @endif
    </div>

    @if(session('status'))
        <div class="rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    @if($isAdmin)
        <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Import Excel Data Murid</h2>
                <p class="text-xs text-slate-500 mt-0.5">Unggah file Excel sesuai format template. Data akan dibuat atau diperbarui berdasarkan <strong>NIS</strong>.</p>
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
                <span wire:loading.remove wire:target="importExcel">Import Data Murid</span>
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
    @endif

    @if($showFormModal)
        <div wire:click.self="closeModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4 transition-opacity">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-4xl max-h-[90vh] overflow-y-auto">
                <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between sticky top-0 bg-white">
                    <h2 class="text-base font-bold text-slate-900">
                        {{ $editingId ? 'Edit Data Murid' : 'Tambah Murid Baru' }}
                    </h2>
                    <button type="button" wire:click="closeModal" class="text-slate-400 hover:text-slate-600 text-xl leading-none">&times;</button>
                </div>

                <form wire:submit="save" class="p-6 space-y-5">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">NIS *</label>
                <input type="text" wire:model="nis" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @error('nis') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">NISN</label>
                <input type="text" wire:model="nisn" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @error('nisn') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Nama Lengkap *</label>
                <input type="text" wire:model="name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @error('name') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Status Murid *</label>
                <select wire:model="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="aktif">Aktif</option>
                    <option value="keluar">Keluar</option>
                    <option value="mutasi">Mutasi</option>
                </select>
                @error('status') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Tempat Lahir</label>
                <input type="text" wire:model="birth_place" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Tanggal Lahir</label>
                <input type="date" wire:model="birth_date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Jenis Kelamin</label>
                <select wire:model="gender" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="Laki-laki">Laki-laki</option>
                    <option value="Perempuan">Perempuan</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Agama</label>
                <input type="text" wire:model="religion" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Status dalam Keluarga</label>
                <input type="text" wire:model="family_status" placeholder="Anak" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Anak ke</label>
                <input type="text" wire:model="child_order" placeholder="1" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Nomor Telepon Rumah Murid</label>
                <input type="text" wire:model="phone" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Sekolah Asal (SMP/MTs)</label>
                <input type="text" wire:model="previous_school" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Tahun Ijazah</label>
                <input type="text" wire:model="diploma_year" placeholder="2025" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Nomor Ijazah</label>
                <input type="text" wire:model="diploma_number" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Diterima di Kelas</label>
                <input type="text" wire:model="accepted_class" placeholder="X" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Diterima Pada Tanggal</label>
                <input type="date" wire:model="accepted_date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Alamat Jalan Murid</label>
                <input type="text" wire:model="address" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Desa/Kelurahan Murid</label>
                <input type="text" wire:model="village" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Kecamatan Murid</label>
                <input type="text" wire:model="district" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Kabupaten/Kota Murid</label>
                <input type="text" wire:model="city" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Provinsi Murid</label>
                <input type="text" wire:model="province" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Nama Ayah</label>
                <input type="text" wire:model="father_name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Nama Ibu</label>
                <input type="text" wire:model="mother_name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Pekerjaan Ayah</label>
                <input type="text" wire:model="father_job" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Pekerjaan Ibu</label>
                <input type="text" wire:model="mother_job" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Nama Wali Murid</label>
                <input type="text" wire:model="guardian_name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Telepon Orang Tua</label>
                <input type="text" wire:model="parent_phone" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Telepon Wali Murid</label>
                <input type="text" wire:model="guardian_phone" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-4 border-t border-slate-200">
                        <button type="button" wire:click="closeModal" class="px-4 py-2 rounded-lg border border-slate-300 text-sm hover:bg-slate-50">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2 rounded-lg bg-slate-900 text-white text-sm font-medium hover:bg-slate-800">
                            {{ $editingId ? 'Simpan Perubahan' : 'Simpan Murid' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <div class="bg-white rounded-xl border border-slate-200 p-4 space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari NIS, NISN, atau Nama Murid..."
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <select wire:model.live="statusFilter" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua Status</option>
                <option value="aktif">Aktif</option>
                <option value="keluar">Keluar</option>
                <option value="mutasi">Mutasi</option>
            </select>
            @if($isAdmin)
                <select wire:model.live="majorFilter" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Semua Jurusan</option>
                    @foreach($majors as $major)
                        <option value="{{ $major->id }}">{{ $major->code }} - {{ $major->name }}</option>
                    @endforeach
                </select>
            @endif
            <select wire:model.live="classroomFilter" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua Kelas</option>
                @foreach($classrooms as $classroom)
                    <option value="{{ $classroom->id }}">{{ $classroom->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs uppercase text-slate-500 bg-slate-50 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">NIS</th>
                        <th class="px-4 py-3">NISN</th>
                        <th class="px-4 py-3">Nama Murid</th>
                        <th class="px-4 py-3">Kelas / Jurusan</th>
                        <th class="px-4 py-3">JK</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($students as $student)
                        @php $activeClass = $student->classrooms->first(); @endphp
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs">{{ $student->nis }}</td>
                            <td class="px-4 py-3 font-mono text-xs text-slate-500">{{ $student->nisn ?? '-' }}</td>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $student->name }}</td>
                            <td class="px-4 py-3 text-xs text-slate-600">
                                @if($activeClass)
                                    <span class="font-medium text-slate-800">{{ $activeClass->name }}</span>
                                    @if($activeClass->major)
                                        <span class="text-slate-400">· {{ $activeClass->major->code }}</span>
                                    @endif
                                @else
                                    -
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $student->gender ?? '-' }}</td>
                            <td class="px-4 py-3">
                                @php
                                    $badgeClass = match($student->status) {
                                        'keluar' => 'bg-red-100 text-red-800',
                                        'mutasi' => 'bg-amber-100 text-amber-800',
                                        default => 'bg-emerald-100 text-emerald-800',
                                    };
                                @endphp
                                <span class="px-2 py-0.5 rounded text-xs font-medium {{ $badgeClass }}">
                                    {{ ucfirst($student->status ?? 'aktif') }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    <button wire:click="edit({{ $student->id }})" title="Edit" aria-label="Edit"
                                        class="p-1.5 rounded-lg text-blue-600 hover:bg-blue-50 transition">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    </button>
                                    @if($isAdmin)
                                        <button wire:click="delete({{ $student->id }})" wire:confirm="Hapus data murid ini?"
                                            title="Hapus" aria-label="Hapus"
                                            class="p-1.5 rounded-lg text-red-600 hover:bg-red-50 transition">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-6 text-center text-slate-500">Belum ada data murid.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>
            {{ $students->links() }}
        </div>
    </div>
</div>
