<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Mata Pelajaran per Tingkat & Jurusan</h1>
            <p class="text-sm text-slate-500 mt-1">Atur mapel umum maupun mapel pilihan yang dapat berbeda nama tiap tahun ajaran, tingkat, dan jurusan.</p>
        </div>

        <div class="flex flex-wrap gap-2">
            <select wire:model.live="selectedMajorId" class="rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                <option value="">Umum (Berlaku Semua Jurusan)</option>
                @foreach($majors as $m)
                    <option value="{{ $m->id }}">Khusus Jurusan: {{ $m->code }} - {{ $m->name }}</option>
                @endforeach
            </select>
            <select wire:model.live="selectedYearId" class="rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                @foreach($years as $y)
                    <option value="{{ $y->id }}">TA {{ $y->name }} {{ $y->is_active ? '(Aktif)' : '' }}</option>
                @endforeach
            </select>
        </div>
    </div>

    @if(session('status'))
        <div class="rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-lg bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
    @endif

    <div class="flex gap-2 border-b border-slate-200">
        @foreach([10 => 'Kelas X (10)', 11 => 'Kelas XI (11)', 12 => 'Kelas XII (12)'] as $level => $label)
            <button wire:click="selectGradeLevel({{ $level }})"
                class="px-4 py-2.5 text-sm font-medium border-b-2 transition {{ $selectedGradeLevel === $level ? 'border-slate-900 text-slate-900' : 'border-transparent text-slate-500 hover:text-slate-700' }}">
                {{ $label }}
            </button>
        @endforeach
    </div>

    <form wire:submit="addSubject" class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
            <div class="md:col-span-2">
                <label class="block text-xs font-medium text-slate-700 mb-1">Pilih Master Mata Pelajaran</label>
                <select wire:model="selectedSubjectId" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">-- Pilih Mapel --</option>
                    @foreach($availableSubjects as $subject)
                        <option value="{{ $subject->id }}">{{ $subject->code }} - {{ $subject->name }} ({{ $subject->group_name }})</option>
                    @endforeach
                </select>
                @error('selectedSubjectId') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Nama Kustom di Rapor (Opsional)</label>
                <input type="text" wire:model="customName" placeholder="Mis. Robotika / UI-UX"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Urutan</label>
                <input type="number" min="1" wire:model="sortOrder" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-4">
            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" wire:model="isElective" class="rounded border-slate-300">
                Tandai sebagai <strong>Mapel Pilihan</strong> (tampil di kelompok C. Mata Pelajaran Pilihan)
            </label>

            <button type="submit" class="rounded-lg bg-slate-900 text-white px-5 py-2 text-sm font-medium hover:bg-slate-800 whitespace-nowrap">
                + Tambah ke Tingkat {{ $selectedGradeLevel }}
            </button>
        </div>
    </form>

    <div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="text-xs uppercase text-slate-500 bg-slate-50 border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3 w-24">Urutan</th>
                    <th class="px-4 py-3">Kode</th>
                    <th class="px-4 py-3">Nama Tampil di Rapor</th>
                    <th class="px-4 py-3">Kelompok</th>
                    <th class="px-4 py-3">Lingkup</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($assignedSubjects as $item)
                    <tr>
                        <td class="px-4 py-3">
                            <input type="number" min="1" value="{{ $item->sort_order }}"
                                wire:change="updateOrder({{ $item->id }}, $event.target.value)"
                                class="w-16 rounded border border-slate-300 px-2 py-1 text-xs">
                        </td>
                        <td class="px-4 py-3 font-mono text-xs">{{ $item->subject->code }}</td>
                        <td class="px-4 py-3 font-medium text-slate-900">
                            {{ $item->displayName() }}
                            @if($item->custom_name)
                                <span class="block text-xs text-slate-400">Master: {{ $item->subject->name }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-slate-600">
                            {{ $item->displayGroupName() }}
                        </td>
                        <td class="px-4 py-3 text-xs">
                            <span class="px-2 py-0.5 rounded {{ $item->major ? 'bg-blue-100 text-blue-800' : 'bg-slate-100 text-slate-700' }}">
                                {{ $item->major ? $item->major->code : 'Semua Jurusan' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <button wire:click="removeSubject({{ $item->id }})" wire:confirm="Keluarkan mapel ini dari tingkat {{ $selectedGradeLevel }}?"
                                class="text-xs font-medium text-red-600 hover:underline">
                                Kurangi / Hapus
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada mata pelajaran untuk filter ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
