<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Tahun Ajaran & Periode Rapor</h1>
        <p class="text-sm text-slate-500 mt-1">Kelola multi tahun ajaran beserta 4 periode rapor (Tengah & Akhir Semester Gasal/Genap).</p>
    </div>

    @if(session('status'))
        <div class="rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <form wire:submit="createYear" class="bg-white rounded-xl border border-slate-200 p-6 flex flex-col md:flex-row gap-4 items-end">
        <div class="flex-1 w-full">
            <label class="block text-sm font-medium text-slate-700 mb-1">Tahun Ajaran Baru (contoh: 2027/2028)</label>
            <input type="text" wire:model="name" placeholder="2027/2028" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            @error('name') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
        </div>
        <div class="flex-1 w-full">
            <label class="block text-sm font-medium text-slate-700 mb-1">Salin Mapel per Tingkat dari (Opsional)</label>
            <select wire:model="copyFromYearId" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">-- Tidak menyalin --</option>
                @foreach($years as $y)
                    <option value="{{ $y->id }}">{{ $y->name }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="rounded-lg bg-slate-900 text-white px-5 py-2 text-sm font-medium hover:bg-slate-800 whitespace-nowrap">
            + Tambah Tahun Ajaran
        </button>
    </form>

    <div class="space-y-4">
        @foreach($years as $year)
            <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <h2 class="text-lg font-bold text-slate-900">{{ $year->name }}</h2>
                        @if($year->is_active)
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-800">Tahun Aktif</span>
                        @endif
                    </div>
                    @unless($year->is_active)
                        <button wire:click="activateYear({{ $year->id }})" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-medium hover:bg-slate-50">
                            Jadikan Tahun Aktif
                        </button>
                    @endunless
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left border-t border-slate-100">
                        <thead class="text-xs uppercase text-slate-500 bg-slate-50">
                            <tr>
                                <th class="px-3 py-2">Periode Rapor</th>
                                <th class="px-3 py-2">Aturan</th>
                                <th class="px-3 py-2">Tempat Cetak</th>
                                <th class="px-3 py-2">Tanggal Cetak Rapor</th>
                                <th class="px-3 py-2">Tanggal Cetak Biodata</th>
                                <th class="px-3 py-2 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($year->reportPeriods as $period)
                                <tr>
                                    <td class="px-3 py-2 font-medium text-slate-900">
                                        {{ $period->label() }}
                                        @if($period->is_active)
                                            <span class="ml-2 px-2 py-0.5 rounded text-xs bg-blue-100 text-blue-800">Aktif</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2 text-xs text-slate-500">
                                        {{ $period->requiresPrincipalSignature() ? 'TTD Kepsek + Naik Kelas' : 'Tanpa TTD Kepsek' }}
                                    </td>
                                    <td class="px-3 py-2">
                                        <input type="text" wire:model="periodPlaces.{{ $period->id }}" placeholder="Kota Contoh" class="rounded border border-slate-300 px-2 py-1 text-xs w-36">
                                    </td>
                                    <td class="px-3 py-2">
                                        <input type="date" wire:model="periodDates.{{ $period->id }}" class="rounded border border-slate-300 px-2 py-1 text-xs">
                                    </td>
                                    <td class="px-3 py-2">
                                        <div class="space-y-1">
                                            @foreach([10, 11, 12] as $gradeLevel)
                                                <div class="flex items-center gap-1.5">
                                                    <span class="text-[11px] text-slate-500 w-10">Tkt {{ $gradeLevel }}</span>
                                                    <input type="date" wire:model="periodBiodataDates.{{ $period->id }}.{{ $gradeLevel }}" class="rounded border border-slate-300 px-2 py-0.5 text-xs">
                                                </div>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="px-3 py-2 text-right space-x-2 whitespace-nowrap">
                                        <button wire:click="openLayoutSettings({{ $period->id }})" class="px-2.5 py-1 rounded bg-blue-50 text-blue-700 hover:bg-blue-100 text-xs font-medium">
                                            Seting Layout
                                        </button>
                                        <button wire:click="savePeriodMeta({{ $period->id }})" class="px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-xs">
                                            Simpan Tgl
                                        </button>
                                        @unless($period->is_active)
                                            <button wire:click="activatePeriod({{ $period->id }})" class="px-2.5 py-1 rounded bg-slate-900 text-white hover:bg-slate-800 text-xs">
                                                Aktifkan
                                            </button>
                                        @endunless
                                    </td>
                                </tr>
                                @if($editingLayoutPeriodId === $period->id)
                                    <tr class="bg-slate-50/80">
                                        <td colspan="6" class="px-4 py-4">
                                            <form wire:submit="saveLayoutSettings" class="space-y-4">
                                                <div class="text-xs font-semibold uppercase tracking-wider text-slate-700">
                                                    Seting Layout PDF Rapor — {{ $period->label() }}
                                                </div>
                                                <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
                                                    <div>
                                                        <label class="block text-xs text-slate-600 mb-1">Margin Atas (mm)</label>
                                                        <input type="number" min="5" max="50" wire:model="margin_top" class="w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs text-slate-600 mb-1">Margin Kanan (mm)</label>
                                                        <input type="number" min="5" max="50" wire:model="margin_right" class="w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs text-slate-600 mb-1">Margin Bawah (mm)</label>
                                                        <input type="number" min="12" max="50" wire:model="margin_bottom" class="w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs text-slate-600 mb-1">Margin Kiri (mm)</label>
                                                        <input type="number" min="5" max="50" wire:model="margin_left" class="w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs text-slate-600 mb-1">Break Setelah Mapel Ke-</label>
                                                        <input type="number" min="1" max="50" wire:model="break_after_subject_no" placeholder="Otomatis" class="w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                                    </div>
                                                </div>
                                                <div class="flex flex-wrap gap-5 text-xs text-slate-700">
                                                    <label class="flex items-center gap-2">
                                                        <input type="checkbox" wire:model="before_cocurricular" class="rounded border-slate-300">
                                                        Insert Break sebelum Kokurikuler
                                                    </label>
                                                    <label class="flex items-center gap-2">
                                                        <input type="checkbox" wire:model="before_extracurricular" class="rounded border-slate-300">
                                                        Insert Break sebelum Ekstrakurikuler
                                                    </label>
                                                    <label class="flex items-center gap-2">
                                                        <input type="checkbox" wire:model="before_attendance" class="rounded border-slate-300">
                                                        Insert Break sebelum Ketidakhadiran & Catatan
                                                    </label>
                                                    <label class="flex items-center gap-2">
                                                        <input type="checkbox" wire:model="before_signature" class="rounded border-slate-300">
                                                        Insert Break sebelum Tanda Tangan
                                                    </label>
                                                </div>
                                                <div class="pt-3 border-t border-slate-200 space-y-3">
                                                    <div class="text-xs font-semibold text-slate-700">Kustomisasi Header Rapor</div>
                                                    <div class="flex flex-wrap gap-5 text-xs text-slate-700">
                                                        <label class="flex items-center gap-2">
                                                            <input type="checkbox" wire:model="show_header_title" class="rounded border-slate-300">
                                                            Tampilkan Judul Header Rapor
                                                        </label>
                                                        <label class="flex items-center gap-2">
                                                            <input type="checkbox" wire:model="show_header_meta" class="rounded border-slate-300">
                                                            Tampilkan Identitas Murid & Sekolah di Header
                                                        </label>
                                                    </div>
                                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                                        <div>
                                                            <label class="block text-xs text-slate-600 mb-1">Judul Header Kustom (Opsional)</label>
                                                            <input type="text" wire:model="custom_header_title" placeholder="Default: LAPORAN HASIL BELAJAR" class="w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                                        </div>
                                                        <div>
                                                            <label class="block text-xs text-slate-600 mb-1">Subjudul Header Kustom (Opsional)</label>
                                                            <input type="text" wire:model="custom_header_subtitle" placeholder="Default: (RAPOR) / (TENGAH SEMESTER)" class="w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                                        </div>
                                                    </div>
                                                </div>
                                                @if($group_order !== [])
                                                    <div class="pt-3 border-t border-slate-200 space-y-2">
                                                        <div class="text-xs font-semibold text-slate-700">
                                                            Urutan Kelompok Mapel di Rapor <span class="font-normal text-slate-500">(seret &amp; lepas untuk mengurutkan)</span>
                                                        </div>
                                                        <ul
                                                            class="space-y-1.5 max-w-md"
                                                            x-data="{
                                                                draggingGroup: null,
                                                                dropGroup(targetEl) {
                                                                    if (!this.draggingGroup || this.draggingGroup === targetEl.dataset.group) return;
                                                                    const list = targetEl.parentNode;
                                                                    const draggedEl = Array.from(list.children).find(el => el.dataset.group === this.draggingGroup);
                                                                    if (!draggedEl) return;
                                                                    const items = Array.from(list.children);
                                                                    if (items.indexOf(draggedEl) < items.indexOf(targetEl)) {
                                                                        targetEl.after(draggedEl);
                                                                    } else {
                                                                        targetEl.before(draggedEl);
                                                                    }
                                                                    const ordered = Array.from(list.children).map(el => el.dataset.group);
                                                                    this.draggingGroup = null;
                                                                    $wire.reorderGroups(ordered);
                                                                }
                                                            }"
                                                        >
                                                            @foreach($group_order as $idx => $groupName)
                                                                <li
                                                                    wire:key="group-order-{{ md5($groupName) }}"
                                                                    data-group="{{ $groupName }}"
                                                                    draggable="true"
                                                                    x-on:dragstart="draggingGroup = $el.dataset.group; $event.dataTransfer.effectAllowed = 'move';"
                                                                    x-on:dragover.prevent
                                                                    x-on:drop.prevent="dropGroup($el)"
                                                                    x-on:dragend="draggingGroup = null"
                                                                    class="flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs cursor-move hover:bg-slate-50"
                                                                >
                                                                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 8h16M4 16h16"/></svg>
                                                                    <span class="font-mono text-slate-400">{{ $idx + 1 }}.</span>
                                                                    <span class="font-medium text-slate-800">{{ $groupName }}</span>
                                                                </li>
                                                            @endforeach
                                                        </ul>
                                                    </div>
                                                @endif
                                                <div class="flex justify-end gap-2">
                                                    <button type="button" wire:click="closeLayoutSettings" class="px-3 py-1.5 rounded border border-slate-300 text-xs bg-white">
                                                        Batal
                                                    </button>
                                                    <button type="submit" class="px-4 py-1.5 rounded bg-slate-900 text-white text-xs font-medium hover:bg-slate-800">
                                                        Simpan Layout
                                                    </button>
                                                </div>
                                            </form>
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach
    </div>
</div>
