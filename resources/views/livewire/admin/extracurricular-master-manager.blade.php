<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Master Ekstrakurikuler per Tahun Ajaran</h1>
            <p class="text-sm text-slate-500 mt-1">Kelola jenis ekstrakurikuler per tahun ajaran agar dapat dipilih wali kelas.</p>
        </div>

        <div class="flex flex-wrap gap-2">
            <select wire:model.live="selectedYearId" class="rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                @foreach($years as $y)
                    <option value="{{ $y->id }}">TA {{ $y->name }} {{ $y->is_active ? '(Aktif)' : '' }}</option>
                @endforeach
            </select>
            <button type="button" wire:click="openCreateModal"
                class="rounded-lg bg-slate-900 text-white px-4 py-2 text-sm font-medium hover:bg-slate-800 whitespace-nowrap">
                + Tambah Ekstrakurikuler
            </button>
        </div>
    </div>

    @if(session('status'))
        <div class="rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif

    <div class="bg-white rounded-xl border border-slate-200 p-4 flex flex-col md:flex-row gap-3 md:items-center justify-between">
        <div class="text-xs text-slate-600">Salin daftar ekstrakurikuler dari tahun ajaran lain ke tahun ajaran terpilih:</div>
        <div class="flex gap-2">
            <select wire:model="copyFromYearId" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs bg-white">
                <option value="">-- Pilih Tahun Ajaran Sumber --</option>
                @foreach($years as $y)
                    @if($y->id !== $selectedYearId)
                        <option value="{{ $y->id }}">TA {{ $y->name }}</option>
                    @endif
                @endforeach
            </select>
            <button type="button" wire:click="copyFromYear" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-medium hover:bg-slate-50">
                Salin
            </button>
        </div>
    </div>

    @if($showFormModal)
        <div wire:click.self="closeModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4 transition-opacity">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-lg">
                <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                    <h2 class="text-base font-bold text-slate-900">
                        {{ $editingId ? 'Edit Ekstrakurikuler' : 'Tambah Ekstrakurikuler' }}
                    </h2>
                    <button type="button" wire:click="closeModal" class="text-slate-400 hover:text-slate-600 text-xl leading-none">&times;</button>
                </div>

                <form wire:submit="save" class="p-6 space-y-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Nama Ekstrakurikuler *</label>
                        <input type="text" wire:model="name" placeholder="Contoh: Pramuka" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @error('name') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Deskripsi Default (Opsional)</label>
                        <textarea rows="2" wire:model="description" placeholder="Keterangan kegiatan..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                    </div>
                    <label class="flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" wire:model="is_active" class="rounded border-slate-300">
                        Aktif (dapat dipilih di menu Ekstrakurikuler)
                    </label>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
                        <button type="button" wire:click="closeModal" class="px-4 py-2 rounded-lg border border-slate-300 text-sm hover:bg-slate-50">Batal</button>
                        <button type="submit" class="px-5 py-2 rounded-lg bg-slate-900 text-white text-sm font-medium hover:bg-slate-800">
                            {{ $editingId ? 'Simpan Perubahan' : 'Simpan' }}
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
                    <th class="px-4 py-3">Nama Ekstrakurikuler</th>
                    <th class="px-4 py-3">Deskripsi Default</th>
                    <th class="px-4 py-3 w-28">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($extracurriculars as $item)
                    <tr>
                        <td class="px-4 py-3 font-medium text-slate-900">{{ $item->name }}</td>
                        <td class="px-4 py-3 text-xs text-slate-600">{{ $item->description ?: '-' }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded text-xs {{ $item->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1">
                                <button wire:click="edit({{ $item->id }})" title="Edit" aria-label="Edit"
                                    class="p-1.5 rounded-lg text-blue-600 hover:bg-blue-50 transition">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                </button>
                                <button wire:click="delete({{ $item->id }})" wire:confirm="Hapus jenis ekstrakurikuler ini?"
                                    title="Hapus" aria-label="Hapus"
                                    class="p-1.5 rounded-lg text-red-600 hover:bg-red-50 transition">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-6 text-center text-slate-500">Belum ada jenis ekstrakurikuler pada tahun ajaran ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
