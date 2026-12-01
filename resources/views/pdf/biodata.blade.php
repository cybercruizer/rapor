<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Keterangan Tentang Diri Murid</title>
    <style>
        @page { margin: 11mm 16mm; }
        body { font-family: 'DejaVu Sans', sans-serif; color: #111827; font-size: 9pt; line-height: 1.22; }
        .page-break { page-break-after: always; }
        .header { text-align: center; margin-bottom: 10px; }
        .header h1 { font-size: 12pt; margin: 0; font-weight: bold; }
        table.bio { width: 100%; border-collapse: collapse; }
        table.bio td { padding: 2.2px 3px; vertical-align: bottom; }
        td.num { width: 4%; }
        td.lbl { width: 33%; }
        td.sub-lbl { width: 33%; padding-left: 14px; }
        td.col { width: 3%; text-align: center; }
        td.val { width: 60%; border-bottom: 1px solid #000000; }
        td.val-empty { width: 60%; }
        table.footer-sign { width: 100%; margin-top: 14px; border-collapse: collapse; page-break-inside: avoid; }
        .photo-box {
            width: 78px;
            height: 102px;
            border: 1px solid #6b7280;
            text-align: center;
            vertical-align: middle;
            font-size: 8.5pt;
        }
    </style>
</head>
<body>
@foreach($students as $student)
    @php
        $studentAddress = collect([$student->address, $student->village, $student->district, $student->city, $student->province])
            ->filter()->implode(', ');
        $parentAddress = collect([$student->parent_street, $student->parent_village, $student->parent_district, $student->parent_city, $student->parent_province])
            ->filter()->implode(', ');
        $ttl = trim(($student->birth_place ?: '-') . ', ' . ($student->birth_date ? $student->birth_date->translatedFormat('d F Y') : '-'));
    @endphp
    <div class="{{ !$loop->last ? 'page-break' : '' }}">
        <div class="header">
            <h1>KETERANGAN TENTANG DIRI MURID</h1>
        </div>
        <br>

        <table class="bio">
            <tr>
                <td class="num">1.</td>
                <td class="lbl">Nama Murid</td>
                <td class="col">:</td>
                <td class="val">{{ $student->name }}</td>
            </tr>
            <tr>
                <td class="num">2.</td>
                <td class="lbl">NIS / NISN</td>
                <td class="col">:</td>
                <td class="val">{{ $student->nis }} / {{ $student->nisn ?: '-' }}</td>
            </tr>
            <tr>
                <td class="num">3.</td>
                <td class="lbl">Tempat , Tanggal Lahir</td>
                <td class="col">:</td>
                <td class="val">{{ $ttl }}</td>
            </tr>
            <tr>
                <td class="num">4.</td>
                <td class="lbl">Jenis Kelamin</td>
                <td class="col">:</td>
                <td class="val">{{ $student->gender ?: '-' }}</td>
            </tr>
            <tr>
                <td class="num">5.</td>
                <td class="lbl">Agama</td>
                <td class="col">:</td>
                <td class="val">{{ $student->religion ?: '-' }}</td>
            </tr>
            <tr>
                <td class="num">6.</td>
                <td class="lbl">Status dalam Keluarga</td>
                <td class="col">:</td>
                <td class="val">{{ $student->family_status ?: 'Anak' }}</td>
            </tr>
            <tr>
                <td class="num">7.</td>
                <td class="lbl">Anak ke</td>
                <td class="col">:</td>
                <td class="val">{{ $student->child_order ?: '-' }}</td>
            </tr>
            <tr>
                <td class="num">8.</td>
                <td class="lbl">Alamat Murid</td>
                <td class="col">:</td>
                <td class="val">{{ $studentAddress ?: '-' }}</td>
            </tr>
            <tr>
                <td class="num">9.</td>
                <td class="lbl">Nomor Telepon Rumah</td>
                <td class="col">:</td>
                <td class="val">{{ $student->phone ?: '-' }}</td>
            </tr>
            <tr>
                <td class="num">10.</td>
                <td class="lbl">Sekolah Asal</td>
                <td class="col">:</td>
                <td class="val">{{ $student->previous_school ?: '-' }}</td>
            </tr>
            <tr>
                <td class="num">11.</td>
                <td class="lbl">Ijazah</td>
                <td class="col">:</td>
                <td class="val-empty"></td>
            </tr>
            <tr>
                <td class="num"></td>
                <td class="sub-lbl">Tahun</td>
                <td class="col">:</td>
                <td class="val">{{ $student->diploma_year ?: '-' }}</td>
            </tr>
            <tr>
                <td class="num"></td>
                <td class="sub-lbl">No</td>
                <td class="col">:</td>
                <td class="val">{{ $student->diploma_number ?: '-' }}</td>
            </tr>
            <tr>
                <td class="num">12.</td>
                <td class="lbl">Diterima di sekolah ini</td>
                <td class="col">:</td>
                <td class="val-empty"></td>
            </tr>
            <tr>
                <td class="num"></td>
                <td class="sub-lbl">Di kelas</td>
                <td class="col">:</td>
                <td class="val">{{ $student->accepted_class ?: 'X' }}</td>
            </tr>
            <tr>
                <td class="num"></td>
                <td class="sub-lbl">Pada tanggal</td>
                <td class="col">:</td>
                <td class="val">{{ $student->accepted_date ? $student->accepted_date->translatedFormat('d F Y') : '-' }}</td>
            </tr>
            <tr>
                <td class="num">13.</td>
                <td class="lbl">Nama Orang Tua</td>
                <td class="col">:</td>
                <td class="val-empty"></td>
            </tr>
            <tr>
                <td class="num"></td>
                <td class="sub-lbl">a. Ayah</td>
                <td class="col">:</td>
                <td class="val">{{ $student->father_name ?: '-' }}</td>
            </tr>
            <tr>
                <td class="num"></td>
                <td class="sub-lbl">b. Ibu</td>
                <td class="col">:</td>
                <td class="val">{{ $student->mother_name ?: '-' }}</td>
            </tr>
            <tr>
                <td class="num">14.</td>
                <td class="lbl">Alamat Orang Tua</td>
                <td class="col">:</td>
                <td class="val">{{ $parentAddress ?: ($studentAddress ?: '-') }}</td>
            </tr>
            <tr>
                <td class="num"></td>
                <td class="sub-lbl">Nomor Telepon Rumah</td>
                <td class="col">:</td>
                <td class="val">{{ $student->parent_phone ?: '-' }}</td>
            </tr>
            <tr>
                <td class="num">15.</td>
                <td class="lbl">Pekerjaan Orang Tua</td>
                <td class="col">:</td>
                <td class="val-empty"></td>
            </tr>
            <tr>
                <td class="num"></td>
                <td class="sub-lbl">a. Ayah</td>
                <td class="col">:</td>
                <td class="val">{{ $student->father_job ?: '-' }}</td>
            </tr>
            <tr>
                <td class="num"></td>
                <td class="sub-lbl">b. Ibu</td>
                <td class="col">:</td>
                <td class="val">{{ $student->mother_job ?: '-' }}</td>
            </tr>
            <tr>
                <td class="num">16.</td>
                <td class="lbl">Nama Wali Murid</td>
                <td class="col">:</td>
                <td class="val">{{ $student->guardian_name ?: '-' }}</td>
            </tr>
            <tr>
                <td class="num">17.</td>
                <td class="lbl">Alamat Wali Murid</td>
                <td class="col">:</td>
                <td class="val">{{ $student->guardian_address ?: '-' }}</td>
            </tr>
            <tr>
                <td class="num"></td>
                <td class="sub-lbl">Nomor Telepon Rumah</td>
                <td class="col">:</td>
                <td class="val">{{ $student->guardian_phone ?: '-' }}</td>
            </tr>
            <tr>
                <td class="num">18.</td>
                <td class="lbl">Pekerjaan Wali Murid</td>
                <td class="col">:</td>
                <td class="val">{{ $student->guardian_job ?: '-' }}</td>
            </tr>
        </table>

        <table class="footer-sign">
            <tr>
                <td style="width: 34%;"></td>
                <td style="width: 20%; vertical-align: middle;">
                    <table style="border-collapse: collapse;">
                        <tr>
                            <td class="photo-box">Foto<br><br>3 x 4</td>
                        </tr>
                    </table>
                </td>
                <td style="width: 46%; text-align: left; padding-left: 16px; vertical-align: top;">
                    <div>{{ $printPlace }}, {{ $printDate }}</div>
                    <div>Kepala Sekolah,</div>
                    <br><br>
                    <div style="height: 46px;"></div>
                    <div style="font-weight: bold; text-decoration: underline;">{{ $school->principal_name ?: '—' }}</div>
                    <div style="font-size: 8.5pt;">{{ $school->principal_nip ? ($school->principal_id_type ?: 'NIP').'. '.$school->principal_nip : '-' }}</div>
                </td>
            </tr>
        </table>
    </div>
@endforeach
</body>
</html>
