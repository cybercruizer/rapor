<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Sistem Rapor SMK' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    @auth
        @php
            $user = auth()->user();
            $activeYear = \App\Models\AcademicYear::active();
            $activePeriod = \App\Models\ReportPeriod::active();
        @endphp
        <div
            class="min-h-screen flex flex-col md:flex-row"
            x-data="{ sidebarOpen: false }"
            @keydown.escape.window="sidebarOpen = false"
        >
            <header class="flex items-center gap-3 p-4 border-b border-slate-200 bg-white md:hidden">
                <button
                    type="button"
                    class="inline-flex items-center justify-center rounded-lg p-2 text-slate-700 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-slate-500"
                    aria-controls="app-sidebar"
                    :aria-expanded="sidebarOpen"
                    :aria-label="sidebarOpen ? 'Tutup menu' : 'Buka menu'"
                    @click="sidebarOpen = !sidebarOpen"
                >
                    <svg x-show="!sidebarOpen" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    <svg x-show="sidebarOpen" x-cloak class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
                <span class="font-bold text-lg tracking-tight">Rapor SMK</span>
            </header>

            <aside
                id="app-sidebar"
                class="hidden flex-col md:flex md:w-64 md:min-h-screen bg-slate-900 text-slate-100 flex-shrink-0"
                :class="{ '!flex': sidebarOpen }"
            >
                <div class="p-4 border-b border-slate-800">
                    <div class="font-bold text-lg tracking-tight">Rapor SMK</div>
                    <div class="text-xs text-slate-400 mt-1">
                        TA: {{ $activeYear?->name ?? 'Belum diatur' }}
                        @if($activePeriod)
                            <span class="block text-emerald-400">{{ $activePeriod->label() }}</span>
                        @endif
                    </div>
                </div>

                <nav class="p-3 space-y-1 text-sm" @click="sidebarOpen = false">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('dashboard') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        <span>Dashboard</span>
                    </a>
                    <a href="{{ route('profile') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('profile') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0zm6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Profil Saya</span>
                    </a>

                    @if($user->isAdmin())
                        <div class="pt-3 pb-1 px-3 text-xs font-semibold uppercase tracking-wider text-slate-400">Admin</div>
                        <a href="{{ route('admin.school-profile') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.school-profile') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                            <span>Profil Sekolah</span>
                        </a>
                        <a href="{{ route('admin.academic-years') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.academic-years') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <span>Tahun Ajaran & Periode</span>
                        </a>
                        <a href="{{ route('admin.teachers') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.teachers') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            <span>Data Guru & Admin</span>
                        </a>
                        <a href="{{ route('admin.students') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.students') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            <span>Data Murid</span>
                        </a>
                        <a href="{{ route('admin.mutations') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.mutations') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                            <span>Mutasi / Keluar Murid</span>
                        </a>
                        <a href="{{ route('admin.majors') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.majors') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                            <span>Data Jurusan</span>
                        </a>
                        <a href="{{ route('admin.classrooms') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.classrooms') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                            <span>Kelas & Penempatan</span>
                        </a>
                        <a href="{{ route('admin.subjects') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.subjects') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                            <span>Master Mata Pelajaran</span>
                        </a>
                        <a href="{{ route('admin.curriculum') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.curriculum') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                            <span>Mapel per Tingkat</span>
                        </a>
                        <a href="{{ route('admin.extracurriculars') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.extracurriculars') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg>
                            <span>Master Ekstrakurikuler</span>
                        </a>
                        <a href="{{ route('admin.assignments') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.assignments') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"/></svg>
                            <span>Penugasan Guru Mapel</span>
                        </a>
                        <a href="{{ route('admin.promotions') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.promotions') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                            <span>Kenaikan Kelas</span>
                        </a>
                        <a href="{{ route('admin.grades.cleanup') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.grades.cleanup') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            <span>Hapus Nilai</span>
                        </a>
                        <a href="{{ route('legger') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('legger') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                            <span>Legger Nilai</span>
                        </a>
                        <a href="{{ route('admin.attendance') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.attendance') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                            <span>Monitoring Presensi</span>
                        </a>
                    @endif

                    <div class="pt-3 pb-1 px-3 text-xs font-semibold uppercase tracking-wider text-slate-400">Kegiatan</div>
                    <a href="{{ route('extracurriculars') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('extracurriculars') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg>
                        <span>Ekstrakurikuler</span>
                    </a>

                    @if($user->isSubjectTeacher())
                        <div class="pt-3 pb-1 px-3 text-xs font-semibold uppercase tracking-wider text-slate-400">Guru Mapel</div>
                        <a href="{{ route('teacher.grades') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('teacher.*') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                            <span>Upload Nilai Excel</span>
                        </a>
                    @endif

                    @if($user->isHomeroomTeacher())
                        <div class="pt-3 pb-1 px-3 text-xs font-semibold uppercase tracking-wider text-slate-400">Wali Kelas</div>
                        <a href="{{ route('homeroom.reports') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('homeroom.reports') || request()->routeIs('homeroom.student.*') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                            <span>Kelola & Cetak Rapor</span>
                        </a>
                        <a href="{{ route('homeroom.attendance') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('homeroom.attendance') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                            <span>Presensi Murid</span>
                        </a>
                        <a href="{{ route('homeroom.grades') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('homeroom.grades') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                            <span>Upload Nilai per Mapel</span>
                        </a>
                        @unless($user->isAdmin())
                            <a href="{{ route('admin.students') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.students') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">
                                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                <span>Data Murid Kelas</span>
                            </a>
                            <a href="{{ route('admin.mutations') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.mutations') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">
                                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                                <span>Mutasi / Keluar Murid</span>
                            </a>
                            <a href="{{ route('legger') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('legger') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">
                                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                <span>Legger Nilai</span>
                            </a>
                        @endunless
                    @endif
                </nav>

                <div class="p-4 border-t border-slate-800 mt-auto text-xs">
                    <div class="font-medium text-white truncate">{{ $user->name }}</div>
                    <div class="text-slate-400 truncate">{{ $user->email }}</div>
                    <form method="POST" action="{{ route('logout') }}" class="mt-3">
                        @csrf
                        <button type="submit" class="w-full flex items-center gap-2 px-3 py-1.5 rounded bg-slate-800 hover:bg-slate-700 text-slate-200 transition">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                            <span>Keluar</span>
                        </button>
                    </form>
                </div>
            </aside>

            <main class="flex-1 p-6 md:p-8 overflow-y-auto">
                {{ $slot }}
            </main>
        </div>
    @else
        <main class="min-h-screen flex items-center justify-center p-4">
            {{ $slot }}
        </main>
    @endauth

    @livewireScripts
</body>
</html>
