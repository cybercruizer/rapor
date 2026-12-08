<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Data Jurusan / Konsentrasi Keahlian</h1>
            <p class="text-sm text-slate-500 mt-1">Kelompokkan rombongan belajar dan mata pelajaran pilihan berdasarkan jurusan.</p>
        </div>
        <button type="button" wire:click="openCreateModal"
            class="rounded-lg bg-slate-900 text-white px-4 py-2 text-sm font-medium hover:bg-slate-800 whitespace-nowrap">
            + Tambah Jurusan
        </button>
    </div>

    @if(session('status'))
        <div class="rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif

    @if($showFormModal)
        <div wire:click.self="closeModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4 transition-opacity">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-lg">
                <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                    <h2 class="text-base font-bold text-slate-900">
                        {{ $editingId ? 'Edit Jurusan' : 'Tambah Jurusan Baru' }}
                    </h2>
                    <button type="button" wire:click="closeModal" class="text-slate-400 hover:text-slate-600 text-xl leading-none">&times;</button>
                </div>

                <form wire:submit="save" class="p-6 space-y-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Kode Jurusan *</label>
                        <input type="text" wire:model="code" placeholder="TKJ" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @error('code') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Nama Jurusan *</label>
                        <input type="text" wire:model="name" placeholder="Teknik Komputer dan Jaringan" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @error('name') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
                        <button type="button" wire:click="closeModal" class="px-4 py-2 rounded-lg border border-slate-300 text-sm hover:bg-slate-50">Batal</button>
                        <button type="submit" class="px-5 py-2 rounded-lg bg-slate-900 text-white text-sm font-medium hover:bg-slate-800">
                            {{ $editingId ? 'Simpan Perubahan' : 'Simpan Jurusan' }}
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
                    <th class="px-4 py-3 w-28">Kode</th>
                    <th class="px-4 py-3">Nama Jurusan</th>
                    <th class="px-4 py-3 w-32">Jumlah Rombel</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($majors as $major)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs font-semibold">{{ $major->code }}</td>
                        <td class="px-4 py-3 font-medium text-slate-900">{{ $major->name }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $major->classrooms_count }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1">
                                <button wire:click="edit({{ $major->id }})" title="Edit" aria-label="Edit"
                                    class="p-1.5 rounded-lg text-blue-600 hover:bg-blue-50 transition">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                </button>
                                <button wire:click="delete({{ $major->id }})" wire:confirm="Hapus jurusan ini?"
                                    title="Hapus" aria-label="Hapus"
                                    class="p-1.5 rounded-lg text-red-600 hover:bg-red-50 transition">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-6 text-center text-slate-500">Belum ada data jurusan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
