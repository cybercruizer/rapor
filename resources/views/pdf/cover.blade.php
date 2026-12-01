<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Cover Rapor Murid</title>
    <style>
        @page { margin: 16mm 18mm; }
        body { font-family: 'DejaVu Sans', sans-serif; color: #111827; font-size: 11pt; line-height: 1.4; }
        .page-break { page-break-after: always; }
        .center { text-align: center; }
        .cover-frame {
            border: 4px double #374151;
            padding: 24px 26px;
            height: 245mm;
            box-sizing: border-box;
        }
        .cover-title { font-size: 15pt; font-weight: bold; margin-top: 14px; }
        .cover-subtitle { font-size: 13.5pt; font-weight: bold; margin-top: 10px; }
        .cover-smk { font-size: 13.5pt; font-weight: bold; margin-top: 10px; letter-spacing: 2px; }
        .logo-wrap { margin: 48px auto 48px auto; text-align: center; }
        .box-label { font-size: 10.5pt; margin-top: 22px; margin-bottom: 6px; }
        .box-label-spaced { font-size: 10.5pt; margin-top: 20px; margin-bottom: 6px; letter-spacing: 2px; }
        .student-box {
            border: 1.5px solid #000000;
            padding: 8px 12px;
            width: 82%;
            margin: 0 auto;
            font-weight: bold;
            font-size: 12pt;
            text-align: center;
        }
        .footer-ministry {
            margin-top: 68px;
            font-size: 11pt;
            font-weight: bold;
            text-align: center;
            line-height: 1.6;
        }
        .data-sekolah-title {
            text-align: center;
            font-size: 12pt;
            font-weight: bold;
            line-height: 1.6;
            margin-top: 14px;
            margin-bottom: 28px;
        }
        table.school-table { width: 100%; border-collapse: collapse; font-size: 10.5pt; }
        table.school-table td { padding: 7px 4px; vertical-align: bottom; }
        td.s-label { width: 30%; }
        td.s-colon { width: 4%; text-align: center; }
        td.s-val { width: 66%; border-bottom: 1px solid #000000; }
    </style>
</head>
<body>
@foreach($students as $student)
    {{-- Halaman 1: COVER --}}
    <div class="page-break">
        <div class="cover-frame center">
            <div class="cover-title">RAPOR MURID</div>
            <div class="cover-subtitle">SEKOLAH MENENGAH KEJURUAN</div>
            <div class="cover-smk">( S M K )</div>

            <div class="logo-wrap">
                <img src="{{ public_path('images/tut-wuri.png') }}" alt="Logo Tut Wuri Handayani" style="width: 250px; height: auto;">
            </div>

            <div class="box-label">NAMA MURID</div>
            <div class="student-box">{{ Str::upper($student->name) }}</div>

            <div class="box-label-spaced">NIS / NISN</div>
            <div class="student-box" style="font-weight: normal;">{{ $student->nis }} / {{ $student->nisn ?: '-' }}</div>

            <div class="footer-ministry">
                KEMENTERIAN PENDIDIKAN DASAR DAN MENENGAH<br>
                REPUBLIK INDONESIA
            </div>
        </div>
    </div>

    {{-- Halaman 2: DATA SEKOLAH --}}
    <div class="{{ !$loop->last ? 'page-break' : '' }}">
        <div class="data-sekolah-title">
            RAPOR MURID<br>
            SEKOLAH MENENGAH KEJURUAN<br>
            <span style="letter-spacing: 2px;">( S M K )</span>
        </div>

        <table class="school-table">
            <tr>
                <td class="s-label">Nama Sekolah</td>
                <td class="s-colon">:</td>
                <td class="s-val">{{ $school->name }}</td>
            </tr>
            <tr>
                <td class="s-label">NPSN</td>
                <td class="s-colon">:</td>
                <td class="s-val">{{ $school->npsn ?: '—' }}</td>
            </tr>
            {{-- <tr>
                <td class="s-label">NIS/NSS/NDS</td>
                <td class="s-colon">:</td>
                <td class="s-val">{{ $school->nss ?: '—' }}</td>
            </tr> --}}
            <tr>
                <td class="s-label">Alamat</td>
                <td class="s-colon">:</td>
                <td class="s-val">{{ $school->address ?: '—' }}</td>
            </tr>
            <tr>
                <td class="s-label">Satuan Pendidikan</td>
                <td class="s-colon"></td>
                <td class="s-val">Kode Pos {{ $school->postal_code ?: '—' }} &nbsp;&nbsp;&nbsp; Telp. {{ $school->phone ?: '—' }}</td>
            </tr>
            <tr>
                <td class="s-label">Kelurahan/Desa</td>
                <td class="s-colon">:</td>
                <td class="s-val">{{ $school->village ?: '—' }}</td>
            </tr>
            <tr>
                <td class="s-label">Kecamatan</td>
                <td class="s-colon">:</td>
                <td class="s-val">{{ $school->district ?: '—' }}</td>
            </tr>
            <tr>
                <td class="s-label">Kota/Kabupaten</td>
                <td class="s-colon">:</td>
                <td class="s-val">{{ $school->city ?: '—' }}</td>
            </tr>
            <tr>
                <td class="s-label">Provinsi</td>
                <td class="s-colon">:</td>
                <td class="s-val">{{ $school->province ?: '—' }}</td>
            </tr>
            <tr>
                <td class="s-label">Website</td>
                <td class="s-colon">:</td>
                <td class="s-val">{{ $school->website ?: '—' }}</td>
            </tr>
            <tr>
                <td class="s-label">E-mail</td>
                <td class="s-colon">:</td>
                <td class="s-val">{{ $school->email ?: '—' }}</td>
            </tr>
        </table>
    </div>
@endforeach
</body>
</html>
