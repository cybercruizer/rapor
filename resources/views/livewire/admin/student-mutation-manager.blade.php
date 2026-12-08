<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Manajemen Mutasi / Keluar Murid</h1>
            <p class="text-sm text-slate-500 mt-1">
                Catat tanggal dan periode terakhir saat murid keluar/mutasi. Pada event rapor selanjutnya, murid tersebut otomatis tidak muncul di daftar kelas.
            </p>
        </div>
        <button type="button" wire:click="openCreateModal"
            class="rounded-lg bg-slate-900 text-white px-4 py-2 text-sm font-medium hover:bg-slate-800 whitespace-nowrap">
            + Catat Mutasi / Keluar
        </button>
    </div>

    @if(session('status'))
        <div class="rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif

    @if($showFormModal)
        <div wire:click.self="closeModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4 transition-opacity">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
                <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between sticky top-0 bg-white">
                    <h2 class="text-base font-bold text-slate-900">
                        {{ $editingId ? 'Edit Data Mutasi / Keluar Murid' : 'Catat Mutasi / Keluar Murid' }}
                    </h2>
                    <button type="button" wire:click="closeModal" class="text-slate-400 hover:text-slate-600 text-xl leading-none">&times;</button>
                </div>

                <form wire:submit="recordMutation" class="p-6 space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="md:col-span-2">
                            <label class="block text-xs font-medium text-slate-700 mb-1">Pilih Murid *</label>
                            <select wire:model="student_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="">-- Pilih Murid --</option>
                                @foreach($activeStudents as $student)
                                    <option value="{{ $student->id }}">{{ $student->nis }} - {{ $student->name }}</option>
                                @endforeach
                            </select>
                            @error('student_id') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Jenis *</label>
                            <select wire:model="mutation_type" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="mutasi">Mutasi (Pindah Sekolah)</option>
                                <option value="keluar">Keluar / Putus Sekolah</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Tanggal Mutasi / Keluar *</label>
                            <input type="date" wire:model="mutation_date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @error('mutation_date') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-medium text-slate-700 mb-1">Periode Rapor Terakhir Murid Ini</label>
                            <select wire:model="report_period_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="">-- Mulai Berlaku Sekarang --</option>
                                @foreach($periods as $period)
                                    <option value="{{ $period->id }}">{{ $period->label() }} ({{ $period->academicYear?->name }})</option>
                                @endforeach
                            </select>
                            <span class="text-[11px] text-slate-500">Murid tidak akan muncul lagi pada event rapor setelah periode ini.</span>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-medium text-slate-700 mb-1">Sekolah Tujuan (Jika Mutasi)</label>
                            <input type="text" wire:model="destination_school" placeholder="Nama sekolah tujuan..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-medium text-slate-700 mb-1">Alasan / Keterangan</label>
                            <input type="text" wire:model="reason" placeholder="Alasan pindah atau keluar..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
                        <button type="button" wire:click="closeModal" class="px-4 py-2 rounded-lg border border-slate-300 text-sm hover:bg-slate-50">Batal</button>
                        <button type="submit" class="rounded-lg bg-slate-900 text-white px-5 py-2 text-sm font-medium hover:bg-slate-800">
                            {{ $editingId ? 'Simpan Perubahan' : 'Simpan Mutasi' }}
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
                    <th class="px-4 py-3">Tanggal</th>
                    <th class="px-4 py-3">NIS / Nama Murid</th>
                    <th class="px-4 py-3">Kelas</th>
                    <th class="px-4 py-3">Jenis</th>
                    <th class="px-4 py-3">Periode Terakhir</th>
                    <th class="px-4 py-3">Sekolah Tujuan / Alasan</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($mutations as $m)
                    <tr>
                        <td class="px-4 py-3 text-xs whitespace-nowrap">{{ $m->mutation_date?->format('d/m/Y') }}</td>
                        <td class="px-4 py-3">
                            <div class="font-medium text-slate-900">{{ $m->student->name }}</div>
                            <div class="font-mono text-xs text-slate-500">{{ $m->student->nis }}</div>
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $m->classroom?->name ?? '-' }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded text-xs font-medium {{ $m->mutation_type === 'keluar' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800' }}">
                                {{ ucfirst($m->mutation_type) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-600">
                            {{ $m->reportPeriod ? $m->reportPeriod->label() : '-' }}
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-600">
                            {{ $m->destination_school ?: '-' }}
                            @if($m->reason)
                                <div class="text-slate-400">{{ $m->reason }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1">
                                <button wire:click="edit({{ $m->id }})" title="Edit" aria-label="Edit"
                                    class="p-1.5 rounded-lg text-blue-600 hover:bg-blue-50 transition">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                </button>
                                @if(! $m->student->isActive())
                                    <button wire:click="reactivate({{ $m->student_id }})" wire:confirm="Aktifkan kembali murid ini?"
                                        title="Aktifkan Kembali" aria-label="Aktifkan Kembali"
                                        class="p-1.5 rounded-lg text-emerald-600 hover:bg-emerald-50 transition">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                    </button>
                                @else
                                    <span class="p-1.5 text-emerald-600" title="Sudah Aktif">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    </span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-6 text-center text-slate-500">Belum ada riwayat mutasi atau murid keluar.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
