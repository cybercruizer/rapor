# Rencana Pengembangan Sistem Rapor SMK (Laravel 13 + Livewire + SQLite)

Dokumen ini berisi perencanaan arsitektur, desain database, alur fitur, dan tahapan implementasi **Sistem Informasi Rapor SMK** berbasis **Laravel 13**, **Livewire 4**, dan **SQLite**, dengan format cetak dokumen mengacu pada berkas di folder `referensi/` (`cover.pdf`, `biodata.pdf`, `rapor.pdf`) yang disesuaikan untuk jenjang **SMK** dengan dukungan **Multi Tahun Ajaran**, **Semester (Gasal & Genap)**, serta **2 Jenis Rapor (Tengah Semester & Akhir Semester)**.

---

## 1. Tech Stack & Kebutuhan Paket

- **Backend & Framework**: Laravel 13 (`^13.17`), PHP `^8.3`
- **Frontend Reaktif**: Livewire 4 (`livewire/livewire`) + Tailwind CSS (via Vite)
- **Database**: SQLite (`database/database.sqlite`)
  - Aktifkan `PRAGMA foreign_keys = ON;` dan mode `WAL` untuk performa baca/tulis bersamaan yang stabil.
- **Import / Export Excel**: `maatwebsite/excel` (atau `phpoffice/phpspreadsheet`) untuk unduh template dan unggah nilai format `.xlsx`/`.xls`.
- **Generator PDF**: `barryvdh/laravel-dompdf` untuk merender template Blade menjadi PDF cetak (Cover, Biodata, Rapor) dengan presisi layout dan nomor halaman (`Halaman: X / Y`).

---

## 2. Aktor & Hak Akses (Role-Based Access)

Satu akun guru (`users`) dapat memiliki peran ganda (misalnya sebagai **Guru Mapel** sekaligus **Wali Kelas** di kelas tertentu).

1. **Admin (Tata Usaha / Kurikulum)**
   - Mengelola **Profil Sekolah** (Nama SMK, NPSN, Alamat, Kode Pos, Desa/Kelurahan, Kecamatan, Kab/Kota, Provinsi, Website, Email, Nama & NIP Kepala Sekolah, Logo).
   - Mengelola **Tahun Ajaran & Periode Rapor** (tambah tahun ajaran, aktifkan tahun ajaran & periode rapor berjalan: *Tengah Semester Gasal*, *Akhir Semester Gasal*, *Tengah Semester Genap*, *Akhir Semester Genap*).
   - Mengelola **Data Guru / Pengguna** (Admin, Guru).
   - Mengelola **Data Induk Siswa** (biodata lengkap sesuai format `biodata.pdf`).
   - Mengelola **Kelas & Penempatan Siswa** per tahun ajaran (Tingkat X, XI, XII + penunjukan **Wali Kelas** + fitur kenaikan kelas ke tahun ajaran baru).
   - Mengelola **Kurikulum / Mata Pelajaran per Tingkat** (menambah, mengurangi, dan mengurutkan mapel secara dinamis untuk masing-masing tingkat X, XI, XII).
   - Mengelola **Penugasan Guru Mapel** (menentukan guru pengampu untuk kombinasi Tahun Ajaran + Kelas + Mata Pelajaran).

2. **Guru Mapel**
   - Melihat daftar kelas dan mata pelajaran yang diampunya pada Tahun Ajaran aktif (dan arsip tahun sebelumnya secara *read-only*).
   - Memilih periode rapor (**Tengah Semester Gasal**, **Akhir Semester Gasal**, **Tengah Semester Genap**, atau **Akhir Semester Genap**).
   - Mengunduh **Template Excel** per kelas & mapel (sudah berisi daftar `nis` dan `nama` siswa di kelas tersebut).
   - Mengunggah **Nilai Excel** dengan kolom `[nis, nama, nilai]`.
   - Melihat hasil validasi unggahan, pratinjau nilai, serta melakukan pembaruan nilai jika diperlukan.

3. **Wali Kelas**
   - Melihat daftar siswa pada kelas perwaliannya di Tahun Ajaran aktif.
   - Memantau progres kelengkapan nilai dari seluruh Guru Mapel di kelasnya per periode rapor.
   - Mengisi data pelengkap rapor per siswa per periode: **Kokurikuler**, **Ekstrakurikuler**, **Ketidakhadiran** (Sakit, Izin, Tanpa Keterangan), **Catatan Wali Kelas**, serta **Keterangan Kenaikan Kelas** (*Naik Kelas / Tidak Naik Kelas*) khusus untuk **Rapor Genap**.
   - Mencetak dokumen rapor siswa dalam format PDF (**Cover**, **Biodata**, serta **Rapor Tengah Semester** & **Rapor Akhir Semester** untuk Gasal/Genap), baik satuan per siswa maupun massal satu kelas.

---

## 3. Desain Database (SQLite)

### Ringkasan Tabel

1. `school_profiles`
   - `id`, `name`, `npsn`, `address`, `postal_code`, `village`, `district`, `city`, `province`, `website`, `email`, `principal_name`, `principal_nip`, `logo_path`, `timestamps`.

2. `academic_years`
   - `id`, `name` (contoh: `2026/2027`, unique), `is_active` (boolean), `timestamps`.

3. `report_periods` *(Periode Penilaian & Cetak Rapor per Tahun Ajaran)*
   - `id`, `academic_year_id` (FK -> `academic_years`), `semester` (`gasal` | `genap`), `report_type` (`tengah_semester` | `akhir_semester`), `is_active` (boolean), `report_place` (contoh: `Kota Contoh`), `report_date` (date), `timestamps`.
   - Unique constraint: `(academic_year_id, semester, report_type)` — menghasilkan 4 periode resmi per tahun ajaran:
     1. Tengah Semester Gasal
     2. Akhir Semester Gasal
     3. Tengah Semester Genap
     4. Akhir Semester Genap

3. `users`
   - `id`, `name`, `email` (unique), `nip` (nullable), `password`, `is_admin` (boolean), `is_active` (boolean), `timestamps`.

4. `students`
   - `id`, `nis` (unique), `nisn` (nullable, unique), `name`, `birth_place`, `birth_date`, `gender` (`Laki-laki` / `Perempuan`), `religion`, `previous_school`, `address`, `village`, `district`, `city`, `province`, `father_name`, `mother_name`, `father_job`, `mother_job`, `parent_street`, `parent_village`, `parent_district`, `parent_city`, `parent_province`, `guardian_name`, `guardian_job`, `guardian_address`, `photo_path` (nullable), `timestamps`.

5. `classrooms`
   - `id`, `academic_year_id` (FK -> `academic_years`), `grade_level` (integer: `10`, `11`, `12`), `name` (contoh: `X TKJ 1`, `XI RPL 2`), `phase` (contoh: `E` untuk kelas 10, `F` untuk kelas 11–12), `homeroom_teacher_id` (FK -> `users`, nullable), `timestamps`.

6. `classroom_student`
   - `id`, `academic_year_id` (FK), `classroom_id` (FK), `student_id` (FK), `timestamps`.
   - Unique constraint: `(academic_year_id, student_id)` agar setiap siswa hanya terdaftar di 1 kelas pada satu tahun ajaran.

7. `subjects`
   - `id`, `code` (unique), `name`, `group_name` (contoh: `A. Mata Pelajaran Umum`, `B. Mata Pelajaran Kejuruan`), `competency_summary` (text nullable — template deskripsi materi untuk otomatis generate Capaian Kompetensi), `timestamps`.

8. `grade_level_subjects` *(Kurikulum Dinamis per Tingkat)*
   - `id`, `academic_year_id` (FK), `grade_level` (integer: `10`, `11`, `12`), `subject_id` (FK), `sort_order` (integer), `timestamps`.
   - Unique constraint: `(academic_year_id, grade_level, subject_id)`.
   - Memungkinkan Admin menambah atau mengurangi mata pelajaran untuk masing-masing tingkat (`10`, `11`, `12`) pada suatu tahun ajaran tanpa merusak arsip nilai tahun ajaran lain.

9. `teaching_assignments` *(Penugasan Guru Mapel)*
   - `id`, `academic_year_id` (FK), `classroom_id` (FK), `subject_id` (FK), `teacher_id` (FK -> `users`), `timestamps`.
   - Unique constraint: `(classroom_id, subject_id)`.

10. `grades` *(Nilai Siswa per Periode Rapor)*
    - `id`, `academic_year_id` (FK -> `academic_years`), `report_period_id` (FK -> `report_periods`), `classroom_id` (FK -> `classrooms`), `subject_id` (FK -> `subjects`), `student_id` (FK -> `students`), `score` (decimal 5,2 atau integer 0–100), `competency_description` (text nullable), `uploaded_by` (FK -> `users`), `timestamps`.
    - Unique constraint: `(report_period_id, classroom_id, subject_id, student_id)`.

11. `student_reports` *(Data Non-Nilai & Kenaikan Kelas dari Wali Kelas)*
    - `id`, `academic_year_id` (FK), `report_period_id` (FK -> `report_periods`), `classroom_id` (FK), `student_id` (FK), `cocurricular_notes` (text nullable), `sick_days` (integer default 0), `permission_days` (integer default 0), `absent_days` (integer default 0), `homeroom_notes` (text nullable), `promotion_status` (string nullable: `naik_kelas`, `tidak_naik_kelas`, `lulus`, `tidak_lulus` — khusus Semester Genap), `promotion_note` (string nullable, contoh: `Naik ke kelas XI`), `timestamps`.
    - Unique constraint: `(report_period_id, student_id)`.

12. `student_extracurriculars`
    - `id`, `student_report_id` (FK -> `student_reports` cascade delete), `name`, `description` (text), `timestamps`.

---

## 4. Rincian Fitur Utama

### A. Multi Tahun Ajaran, Semester, & Jenis Rapor
- Admin dapat membuat tahun ajaran baru (misal `2026/2027`, `2027/2028`) dan menetapkan satu tahun ajaran aktif.
- Setiap tahun ajaran otomatis memiliki 4 periode rapor (`report_periods`):
  - **Rapor Tengah Semester Gasal**
  - **Rapor Akhir Semester Gasal**
  - **Rapor Tengah Semester Genap**
  - **Rapor Akhir Semester Genap**
- Saat membuat tahun ajaran baru, tersedia opsi **Salin Struktur Mapel per Tingkat** dari tahun ajaran sebelumnya agar Admin tidak perlu input ulang dari nol.
- Seluruh input nilai, data non-nilai wali kelas, dan cetak rapor terikat pada `academic_year_id` dan `report_period_id`.

### B. Manajemen Mapel per Tingkat oleh Admin
- Halaman khusus dengan tab tingkat: **Kelas X (10)**, **Kelas XI (11)**, **Kelas XII (12)**.
- Admin dapat menambahkan mapel dari master `subjects` ke tingkat tertentu, mengubah urutan tampil di rapor (`sort_order`), atau menghapus mapel dari tingkat tersebut.
- Saat mapel dihapus dari tingkat tertentu, sistem memvalidasi apakah sudah ada nilai tersimpan (memberi peringatan konfirmasi jika ada data terkait).

### C. Upload Nilai Excel oleh Guru Mapel (`[nis, nama, nilai]`)
- Guru mapel memilih **Periode Rapor** (*Tengah Semester Gasal*, *Akhir Semester Gasal*, *Tengah Semester Genap*, atau *Akhir Semester Genap*), **Kelas**, dan **Mata Pelajaran** yang diampunya (berdasarkan `teaching_assignments`).
- Tersedia tombol **Unduh Template Excel** yang menghasilkan file `.xlsx` dengan header kolom:
  `nis` | `nama` | `nilai`
  *(Kolom `nis` dan `nama` sudah terisi otomatis sesuai daftar siswa di kelas tersebut).*
- Saat guru mengunggah file Excel:
  1. Sistem membaca kolom `nis` dan `nilai` saja untuk diolah; kolom `nama` diabaikan pada proses penyimpanan (hanya berfungsi sebagai referensi agar guru tidak salah mengisi nilai siswa).
  2. Validasi per baris:
     - `nis` wajib ada dan terdaftar sebagai siswa di kelas & tahun ajaran yang dipilih.
     - `nilai` wajib numerik pada rentang `0` sampai `100` (baris dengan nilai kosong dapat dilewati atau ditandai peringatan sesuai opsi).
  3. Sistem menampilkan ringkasan hasil import (jumlah berhasil, jumlah dilewati/gagal beserta nomor baris & alasan error).
  4. Data disimpan ke tabel `grades` dengan metode *upsert* berdasarkan `(report_period_id, classroom_id, subject_id, student_id)`.
  5. **Capaian Kompetensi** otomatis dibentuk dari template deskripsi mapel + predikat nilai (misal: *Sangat Baik*, *Baik*, *Cukup Mampu*, *Perlu Bimbingan*) dan nama siswa, sehingga format kolom `Capaian Kompetensi` pada cetak rapor tetap terisi rapi.

### D. Cetak Dokumen Rapor oleh Wali Kelas (Mengacu `referensi/`)
Wali kelas dapat mencetak 3 jenis dokumen PDF (per siswa maupun batch seluruh kelas):

1. **Cover (`referensi/cover.pdf` -> disesuaikan SMK)**
   - **Halaman 1**: Judul `LAPORAN HASIL BELAJAR MURID`, Nama Sekolah SMK, Logo Tut Wuri Handayani di tengah, kotak `Nama Murid`, kotak `NISN / NIS`, footer `KEMENTERIAN PENDIDIKAN DASAR DAN MENENGAH REPUBLIK INDONESIA`.
   - **Halaman 2**: Judul `LAPORAN HASIL BELAJAR MURID` - `SEKOLAH MENENGAH KEJURUAN (SMK)`, daftar identitas sekolah (Nama Sekolah, NPSN, Alamat Sekolah, Kode Pos, Desa/Kelurahan, Kecamatan, Kabupaten/Kota, Provinsi, Website, E-mail) dengan watermark logo Tut Wuri Handayani transparan di tengah.

2. **Biodata (`referensi/biodata.pdf` -> disesuaikan SMK)**
   - Judul `IDENTITAS MURID` + Nama SMK.
   - 11 poin terstruktur:
     1. Nama Murid
     2. NIS / NISN
     3. Tempat / Tanggal Lahir
     4. Jenis Kelamin
     5. Agama
     6. Pendidikan Sebelumnya
     7. Alamat Murid
     8. Nama Orang Tua (`a. Ayah`, `b. Ibu`)
     9. Pekerjaan Orang Tua (`a. Ayah`, `b. Ibu`)
     10. Alamat Orang Tua (`a. Jalan`, `b. Kelurahan/Desa`, `c. Kecamatan`, `d. Kabupaten/Kota`, `e. Provinsi`)
     11. Wali Murid (`a. Nama Wali`, `b. Pekerjaan Wali`, `c. Alamat Wali`)
   - Kotak `PAS FOTO 3x4` di kiri bawah dan blok tanda tangan `Kepala Sekolah` (Kota, Tanggal, Nama & NIP Kepala Sekolah) di kanan bawah.

3. **Rapor (`referensi/rapor.pdf` -> disesuaikan SMK, 2 Jenis Rapor & Aturan Semester)**
   - **Jenis Rapor yang Didukung**:
     1. **Rapor Tengah Semester (Gasal & Genap)**: Judul `LAPORAN HASIL BELAJAR TENGAH SEMESTER`.
     2. **Rapor Akhir Semester (Gasal & Genap)**: Judul `LAPORAN HASIL BELAJAR (RAPOR)`.
   - **Header Identitas**:
     - Kiri: `Nama Murid`, `NIS / NISN`, `Sekolah`, `Alamat`
     - Kanan: `Kelas`, `Fase` (`E`/`F`), `Semester` (`Gasal` / `Genap`), `Tahun Ajaran`
   - **Tabel Nilai Akademik**: Dikelompokkan berdasarkan kelompok mapel (mis. `A. Mata Pelajaran Umum`, `B. Mata Pelajaran Kejuruan`) dengan kolom `No`, `Mata Pelajaran`, `Nilai Akhir`, `Capaian Kompetensi`.
   - **Blok Kokurikuler**: Narasi capaian kokurikuler siswa.
   - **Tabel Ekstrakurikuler**: `No`, `Ekstrakurikuler`, `Keterangan`.
   - **Blok Ketidakhadiran & Catatan Wali Kelas** (berdampingan 2 kolom):
     - Ketidakhadiran: `Sakit (X Hari)`, `Izin (X Hari)`, `Tanpa Keterangan (X Hari)`.
     - Catatan Wali Kelas.
   - **Blok Keputusan Kenaikan Kelas (Khusus Rapor Semester Genap)**:
     - Ditampilkan pada **Rapor Semester Genap** (khususnya Akhir Semester Genap) berupa kotak keterangan: **Naik Kelas** (mis. *Naik ke kelas XI / XII*) atau **Tidak Naik Kelas** (mis. *Tinggal di kelas X / XI*) / *Lulus* (untuk kelas XII).
     - Tidak ditampilkan pada Rapor Semester Gasal.
   - **Blok Tanggapan Orang Tua / Wali** (kotak isian manual).
   - **Blok Tanda Tangan (Kondisional per Semester)**:
     - **Rapor Semester Gasal (Tengah & Akhir Semester)**: **Tanpa tanda tangan Kepala Sekolah** — hanya menampilkan `Orang Tua / Wali Murid` (kiri) dan `Wali Kelas` beserta Kota & Tanggal (kanan).
     - **Rapor Semester Genap (Tengah & Akhir Semester)**: Menampilkan `Orang Tua / Wali Murid` (kiri), `Wali Kelas` beserta Kota & Tanggal (kanan), dan `Kepala Sekolah` (tengah bawah).
   - **Footer Halaman**: Kiri `Kelas | Nama Murid | NIS`, Kanan `Halaman: X / Y`.

---

## 5. Rencana Struktur Aplikasi

```text
app/
├── Exports/
│   └── GradeTemplateExport.php          # Generate Excel [nis, nama, nilai] per kelas
├── Imports/
│   └── GradesImport.php                 # Parse & validasi kolom nis & nilai saja
├── Http/Controllers/
│   └── ReportPrintController.php        # Endpoint stream/download PDF Cover, Biodata, Rapor
├── Livewire/
│   ├── Admin/
│   │   ├── SchoolProfileManager.php
│   │   ├── AcademicYearManager.php
│   │   ├── TeacherManager.php
│   │   ├── StudentManager.php
│   │   ├── ClassroomManager.php
│   │   ├── SubjectManager.php
│   │   ├── GradeLevelCurriculum.php     # Tambah/kurangi mapel per tingkat X, XI, XII
│   │   └── TeachingAssignmentManager.php
│   ├── Teacher/
│   │   ├── AssignedClassList.php
│   │   └── GradeUploadManager.php       # Download template & upload Excel nilai
│   └── Homeroom/
│       ├── StudentReportList.php        # Monitoring nilai & aksi cetak Cover/Biodata/Rapor
│       └── StudentNonAcademicForm.php   # Input kokurikuler, ekskul, absensi, catatan
└── Models/
    ├── SchoolProfile.php
    ├── AcademicYear.php
    ├── ReportPeriod.php
    ├── User.php
    ├── Student.php
    ├── Classroom.php
    ├── Subject.php
    ├── GradeLevelSubject.php
    ├── TeachingAssignment.php
    ├── Grade.php
    ├── StudentReport.php
    └── StudentExtracurricular.php

resources/views/
├── pdf/
│   ├── cover.blade.php
│   ├── biodata.blade.php
│   └── rapor.blade.php
└── livewire/
    ├── admin/...
    ├── teacher/...
    └── homeroom/...
```

---

## 6. Tahapan Implementasi (Roadmap)

### Fase 1: Setup Paket, Database SQLite, & Autentikasi
1. Install `livewire/livewire`, `maatwebsite/excel`, dan `barryvdh/laravel-dompdf` via Composer.
2. Konfigurasi SQLite (`foreign_keys = ON`, WAL mode) di `AppServiceProvider` atau `config/database.php`.
3. Siapkan sistem login & middleware hak akses (`Admin`, `Guru Mapel`, `Wali Kelas`).

### Fase 2: Migrasi Database, Model, & Seeder Awal
1. Buat seluruh migrasi sesuai skema pada Bagian 3.
2. Definisikan relasi Eloquent pada seluruh Model.
3. Buat seeder awal: 1 akun Admin, 1 Tahun Ajaran aktif, Profil Sekolah SMK contoh, dan contoh Mata Pelajaran SMK.

### Fase 3: Modul Admin
1. CRUD Profil Sekolah & Tahun Ajaran (aktivasi + salin mapel antar tahun ajaran).
2. CRUD Guru, Siswa (biodata lengkap), Kelas & Penempatan Siswa.
3. Manajemen Kurikulum per Tingkat (`GradeLevelCurriculum`) untuk tingkat X, XI, XII.
4. Manajemen Penugasan Guru Mapel (`TeachingAssignmentManager`).

### Fase 4: Modul Guru Mapel (Upload Nilai Excel)
1. Daftar kelas & mapel yang diampu pada tahun ajaran aktif.
2. Fitur unduh template `.xlsx` `[nis, nama, nilai]`.
3. Fitur unggah & validasi Excel (`nis` dan `nilai` diproses, `nama` diabaikan saat simpan) + generator otomatis `Capaian Kompetensi`.

### Fase 5: Modul Wali Kelas & Cetak PDF
1. Form input Kokurikuler, Ekstrakurikuler, Ketidakhadiran, Catatan Wali Kelas, serta Status Kenaikan Kelas (khusus Semester Genap) per periode rapor.
2. Implementasi Blade PDF `cover.blade.php`, `biodata.blade.php`, dan `rapor.blade.php` sesuai referensi visual di `referensi/` (disesuaikan jenjang SMK, jenis rapor Tengah/Akhir Semester, blok kenaikan kelas untuk Genap, dan aturan tanda tangan tanpa Kepala Sekolah pada Semester Gasal).
3. Fitur cetak satuan per siswa dan cetak massal per kelas.

### Fase 6: Pengujian & Verifikasi
1. Feature test Livewire untuk manajemen mapel per tingkat oleh Admin.
2. Unit/Feature test import Excel `[nis, nama, nilai]` (skenario valid, NIS tidak ditemukan di kelas, nilai di luar 0–100, nama berbeda tetap memakai NIS).
3. Test render PDF untuk Cover, Biodata, dan Rapor agar tidak error dan layout sesuai.
