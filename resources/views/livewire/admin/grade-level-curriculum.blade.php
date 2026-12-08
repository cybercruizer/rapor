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
        <div class="px-4 py-2.5 border-b border-slate-100 bg-slate-50/60 text-xs text-slate-500">
            Seret dan lepas (<em>drag &amp; drop</em>) baris mata pelajaran untuk mengubah urutan tampil di rapor.
        </div>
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
            <tbody
                class="divide-y divide-slate-100"
                x-data="{
                    draggingId: null,
                    handleDrop(targetRow) {
                        if (!this.draggingId || this.draggingId === targetRow.dataset.id) return;
                        const tbody = targetRow.parentNode;
                        const draggedRow = tbody.querySelector(`tr[data-id='${this.draggingId}']`);
                        if (!draggedRow) return;
                        const rows = Array.from(tbody.querySelectorAll('tr[data-id]'));
                        const draggedIndex = rows.indexOf(draggedRow);
                        const targetIndex = rows.indexOf(targetRow);
                        if (draggedIndex < targetIndex) {
                            targetRow.after(draggedRow);
                        } else {
                            targetRow.before(draggedRow);
                        }
                        const orderedIds = Array.from(tbody.querySelectorAll('tr[data-id]')).map(r => Number(r.dataset.id));
                        this.draggingId = null;
                        $wire.reorderSubjects(orderedIds);
                    }
                }"
            >
                @forelse($assignedSubjects as $item)
                    <tr
                        wire:key="curriculum-{{ $item->id }}"
                        data-id="{{ $item->id }}"
                        draggable="true"
                        x-on:dragstart="draggingId = $el.dataset.id; $event.dataTransfer.effectAllowed = 'move';"
                        x-on:dragover.prevent
                        x-on:drop.prevent="handleDrop($el)"
                        x-on:dragend="draggingId = null"
                        :class="draggingId === '{{ $item->id }}' ? 'opacity-50 bg-blue-50' : 'hover:bg-slate-50'"
                        class="cursor-move transition-colors"
                    >
                        <td class="px-4 py-3">
                            <div class="inline-flex items-center gap-2 text-slate-500">
                                <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 8h16M4 16h16"/>
                                </svg>
                                <span class="font-mono text-xs font-semibold text-slate-700">{{ $item->sort_order }}</span>
                            </div>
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
                                title="Keluarkan / Hapus" aria-label="Keluarkan / Hapus"
                                class="p-1.5 rounded-lg text-red-600 hover:bg-red-50 transition">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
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
