<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Data Guru & Admin</h1>
        <p class="text-sm text-slate-500 mt-1">Kelola akun Admin, Guru Mapel, dan Wali Kelas.</p>
    </div>

    @if(session('status'))
        <div class="rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif
    @if(session('error'))
        <div class="rounded-lg bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800">
            {{ session('error') }}
        </div>
    @endif

    <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Import Excel Data Guru / Admin</h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Format kolom: <code class="bg-slate-100 px-1 rounded">nama, email, jenis_identitas, nomor_identitas, admin, aktif, password</code>. Update otomatis berdasarkan <strong>email</strong> (password default: <code class="bg-slate-100 px-1 rounded">password</code>).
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
                <span wire:loading.remove wire:target="importExcel">Import Data Guru</span>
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

    <form wire:submit="save" class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nama *</label>
                <input type="text" wire:model="name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @error('name') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Email *</label>
                <input type="email" wire:model="email" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @error('email') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nomor Identitas (NIP/NBM/NIY)</label>
                <div class="flex gap-2">
                    <input type="text" list="teacher-id-types" wire:model="identity_type" placeholder="NIP / NBM"
                        class="w-24 rounded-lg border border-slate-300 px-2.5 py-2 text-sm">
                    <datalist id="teacher-id-types">
                        <option value="NIP"></option>
                        <option value="NBM"></option>
                        <option value="NIY"></option>
                        <option value="NUPTK"></option>
                        <option value="NIGY"></option>
                    </datalist>
                    <input type="text" wire:model="nip" placeholder="Nomor" class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">
                    Kata Sandi {{ $editingId ? '(Opsional)' : '*' }}
                </label>
                <input type="password" wire:model="password" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @error('password') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-6">
            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" wire:model="is_admin" class="rounded border-slate-300">
                Hak Akses Admin
            </label>
            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" wire:model="is_active" class="rounded border-slate-300">
                Akun Aktif
            </label>

            <div class="ml-auto flex gap-2">
                @if($editingId)
                    <button type="button" wire:click="resetForm" class="px-4 py-2 rounded-lg border border-slate-300 text-sm">
                        Batal
                    </button>
                @endif
                <button type="submit" class="px-5 py-2 rounded-lg bg-slate-900 text-white text-sm font-medium hover:bg-slate-800">
                    {{ $editingId ? 'Simpan Perubahan' : '+ Tambah Pengguna' }}
                </button>
            </div>
        </div>
    </form>

    <div class="bg-white rounded-xl border border-slate-200 p-4 space-y-4">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari nama, email, atau nomor identitas..."
            class="w-full md:w-80 rounded-lg border border-slate-300 px-3 py-2 text-sm">

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
            <thead class="text-xs uppercase text-slate-500 bg-slate-50 border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">Nama</th>
                    <th class="px-4 py-3">Email</th>
                    <th class="px-4 py-3">Nomor Identitas</th>
                    <th class="px-4 py-3">Role</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($users as $user)
                    <tr>
                        <td class="px-4 py-3 font-medium text-slate-900">{{ $user->name }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $user->email }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $user->nip ? ($user->identity_type ?: 'NIP').'. '.$user->nip : '-' }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded text-xs {{ $user->is_admin ? 'bg-purple-100 text-purple-800' : 'bg-slate-100 text-slate-700' }}">
                                {{ $user->is_admin ? 'Admin' : 'Guru' }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded text-xs {{ $user->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
                                {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1">
                                <button wire:click="edit({{ $user->id }})" title="Edit" aria-label="Edit"
                                    class="p-1.5 rounded-lg text-blue-600 hover:bg-blue-50 transition">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                </button>
                                @if($user->id !== auth()->id())
                                    <button wire:click="toggleActive({{ $user->id }})"
                                        title="{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}"
                                        aria-label="{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}"
                                        class="p-1.5 rounded-lg {{ $user->is_active ? 'text-amber-600 hover:bg-amber-50' : 'text-emerald-600 hover:bg-emerald-50' }} transition">
                                        @if($user->is_active)
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                        @else
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        @endif
                                    </button>
                                    <button wire:click="delete({{ $user->id }})" wire:confirm="Hapus akun {{ $user->name }}?"
                                        title="Hapus" aria-label="Hapus"
                                        class="p-1.5 rounded-lg text-red-600 hover:bg-red-50 transition">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        </div>

        <div>
            {{ $users->links() }}
        </div>
    </div>
</div>
