<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Master Mata Pelajaran</h1>
            <p class="text-sm text-slate-500 mt-1">Kelola daftar mata pelajaran SMK beserta kelompok dan ringkasan capaian kompetensi.</p>
        </div>
        <button type="button" wire:click="openCreateModal"
            class="rounded-lg bg-slate-900 text-white px-4 py-2 text-sm font-medium hover:bg-slate-800 whitespace-nowrap">
            + Tambah Mapel
        </button>
    </div>

    @if(session('status'))
        <div class="rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Import Excel Mata Pelajaran</h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Format kolom: <code class="bg-slate-100 px-1 rounded">kode, nama, kelompok, ringkasan_kompetensi</code>. Update otomatis berdasarkan <strong>kode</strong>.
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
                <span wire:loading.remove wire:target="importExcel">Import Data Mapel</span>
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
            <div class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-2xl">
                <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                    <h2 class="text-base font-bold text-slate-900">
                        {{ $editingId ? 'Edit Mata Pelajaran' : 'Tambah Mata Pelajaran Baru' }}
                    </h2>
                    <button type="button" wire:click="closeModal" class="text-slate-400 hover:text-slate-600 text-xl leading-none">&times;</button>
                </div>

                <form wire:submit="save" class="p-6 space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Kode Mapel *</label>
                            <input type="text" wire:model="code" placeholder="MTK" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @error('code') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Nama Mata Pelajaran *</label>
                            <input type="text" wire:model="name" placeholder="Matematika" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @error('name') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Kelompok di Rapor *</label>
                            <input type="text" list="subject-groups" wire:model="group_name" placeholder="Pilih atau ketik kelompok"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <datalist id="subject-groups">
                                <option value="A. Mata Pelajaran Umum"></option>
                                <option value="B. Mata Pelajaran Kejuruan"></option>
                                <option value="C. Mata Pelajaran Pilihan"></option>
                                <option value="D. Muatan Lokal"></option>
                            </datalist>
                        </div>
                        <div class="md:col-span-3">
                            <label class="block text-xs font-medium text-slate-700 mb-1">Template Ringkasan Kompetensi</label>
                            <input type="text" wire:model="competency_summary" placeholder="memahami konsep dan menerapkan keterampilan..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
                        <button type="button" wire:click="closeModal" class="px-4 py-2 rounded-lg border border-slate-300 text-sm hover:bg-slate-50">Batal</button>
                        <button type="submit" class="px-5 py-2 rounded-lg bg-slate-900 text-white text-sm font-medium hover:bg-slate-800">
                            {{ $editingId ? 'Simpan Perubahan' : 'Simpan Mapel' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="text-xs uppercase text-slate-500 bg-slate-50 border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">Kode</th>
                    <th class="px-4 py-3">Mata Pelajaran</th>
                    <th class="px-4 py-3">Kelompok</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($subjects as $subject)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs">{{ $subject->code }}</td>
                        <td class="px-4 py-3 font-medium text-slate-900">{{ $subject->name }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $subject->group_name }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1">
                                <button wire:click="edit({{ $subject->id }})" title="Edit" aria-label="Edit"
                                    class="p-1.5 rounded-lg text-blue-600 hover:bg-blue-50 transition">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                </button>
                                <button wire:click="delete({{ $subject->id }})" wire:confirm="Hapus mata pelajaran ini?"
                                    title="Hapus" aria-label="Hapus"
                                    class="p-1.5 rounded-lg text-red-600 hover:bg-red-50 transition">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
