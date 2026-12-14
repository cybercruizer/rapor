@php
    $itemsCollection = collect($items);
    $layout = $layout ?? $period->layoutConfig();
    $footerOffset = max(8, $layout['margin_bottom'] - 8);
    $semesterNumber = $period->semesterNumber($classroom->grade_level);
    $semesterWord = $period->semesterWord($classroom->grade_level);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rapor Murid</title>
    <style>
        @page {
            margin: {{ $layout['margin_top'] }}mm {{ $layout['margin_right'] }}mm {{ $layout['margin_bottom'] }}mm {{ $layout['margin_left'] }}mm;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            color: #111827;
            font-size: 9pt;
            line-height: 1.35;
        }
        .page-break {
            page-break-after: always;
        }
        .keep-together {
            page-break-inside: avoid;
        }
        .header {
            text-align: center;
            margin-bottom: 12px;
        }
        .header h1 {
            font-size: 12pt;
            font-weight: bold;
            margin: 0;
        }
        .header p {
            font-size: 9.5pt;
            margin: 2px 0 0 0;
        }
        table.meta {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            font-size: 8.8pt;
        }
        table.meta td {
            padding: 2px 3px;
            vertical-align: top;
        }
        .section-label {
            font-weight: bold;
            margin-bottom: 4px;
            font-size: 9pt;
            page-break-after: avoid;
        }
        table.grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            border: 1.5px solid #000000;
        }
        table.grid thead {
            display: table-header-group;
        }
        table.grid tbody tr {
            page-break-inside: avoid;
        }
        table.grid th,
        table.grid td {
            border: 1px solid #000000;
            padding: 3px 5px;
            vertical-align: top;
        }
        table.grid th {
            text-align: center;
            font-weight: bold;
        }
        .group-row {
            page-break-after: avoid;
        }
        .group-row td {
            font-weight: bold;
        }
        .box-body {
            border: 1.5px solid #000000;
            padding: 7px 8px;
            margin-bottom: 10px;
            min-height: 28px;
        }
        table.absence-grid {
            width: 48%;
            border-collapse: collapse;
            border: 1.5px solid #000000;
            margin-bottom: 14px;
        }
        table.absence-grid td {
            border: 1px solid #000000;
            padding: 4px 6px;
        }
        table.sign-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16px;
            page-break-inside: avoid;
            text-align: center;
        }
        .fixed-footer {
            position: fixed;
            bottom: -{{ $footerOffset }}mm;
            left: 0;
            right: 0;
            height: 9mm;
            font-size: 7.8pt;
            color: #374151;
            border-top: 1px solid #9ca3af;
            padding-top: 3px;
        }
        .fixed-footer table {
            width: 100%;
            border-collapse: collapse;
        }
    </style>
</head>
<body>
<div class="fixed-footer">
    <table>
        <tr>
            <td style="width: 18px; vertical-align: middle;">
                <div style="width: 12px; height: 18px; background-color: #9ca3af;"></div>
            </td>
            <td style="text-align: left; vertical-align: middle;">
                <div style="font-style: italic; font-weight: bold;">{{ strtoupper($school->name) }}</div>
                <div data-footer-student="1" style="font-style: italic;">
                    @if($itemsCollection->count() === 1)
                        Raport : {{ $itemsCollection->first()['student']->name }} - {{ $itemsCollection->first()['student']->nis }} / {{ $itemsCollection->first()['student']->nisn ?: '-' }}
                    @else
                        &nbsp;
                    @endif
                </div>
            </td>
            <td style="text-align: right; vertical-align: middle;">
                <div data-footer-page="1" class="page-number" style="font-style: italic;">&nbsp;</div>
                <div style="font-style: italic;">Semester {{ $semesterNumber }}</div>
            </td>
        </tr>
    </table>
</div>

@foreach($itemsCollection as $item)
    @php
        $student = $item['student'];
        $groupedSubjects = $item['groupedSubjects'];
        $grades = $item['grades'];
        $report = $item['report'];
        $subjectCounter = 0;
        $breakAfterSubjectNo = $layout['break_after_subject_no'];
        $studentFooterLabel = 'Raport : '.$student->name.' - '.$student->nis.' / '.($student->nisn ?: '-');
    @endphp
    <div
        class="{{ !$loop->last ? 'page-break' : '' }}"
        data-student-id="{{ $student->id }}"
        data-student-label="{{ $studentFooterLabel }}"
    >
        @if($layout['show_header_title'])
            <div class="header">
                <h1>{{ $layout['custom_header_title'] ?: ($period->isMidterm() ? 'RAPOR TENGAH SEMESTER MURID' : 'RAPOR MURID') }}</h1>
                @if($layout['custom_header_subtitle'])
                    <p>{{ $layout['custom_header_subtitle'] }}</p>
                @endif
            </div>
        @endif

        @if($layout['show_header_meta'])
            <table class="meta">
                <tr>
                    <td style="width: 15%;">Nama Murid</td>
                    <td style="width: 2%;">:</td>
                    <td colspan="4" style="font-weight: bold;">{{ $student->name }}</td>
                </tr>
                <tr>
                    <td style="width: 15%;">NIS/NISN</td>
                    <td style="width: 2%;">:</td>
                    <td style="width: 36%;">{{ $student->nis }} / {{ $student->nisn ?: '-' }}</td>
                    <td style="width: 16%;">Semester</td>
                    <td style="width: 2%;">:</td>
                    <td style="width: 29%;">{{ $semesterNumber }} ( {{ $semesterWord }} )</td>
                </tr>
                <tr>
                    <td>Kelas</td>
                    <td>:</td>
                    <td>{{ $classroom->name }}</td>
                    <td>Tahun Ajaran</td>
                    <td>:</td>
                    <td>{{ $period->academicYear->name }}</td>
                </tr>
            </table>
        @endif

        <div class="section-label">A. Nilai Akademik</div>
        <table class="grid">
            <thead>
                <tr>
                    <th style="width: 6%;">No</th>
                    <th style="width: 32%;">Mata Pelajaran</th>
                    <th style="width: 10%;">Nilai<br>Akhir</th>
                    <th style="width: 52%;">CAPAIAN KOMPETENSI</th>
                </tr>
            </thead>
            <tbody>
                @forelse($groupedSubjects as $groupName => $subjects)
                    <tr class="group-row">
                        <td colspan="4">{{ $groupName }}:</td>
                    </tr>
                    @foreach($subjects as $idx => $subjectItem)
                        @php
                            $subjectId = $subjectItem instanceof \App\Models\GradeLevelSubject
                                ? $subjectItem->subject_id
                                : $subjectItem->id;
                            $subjectDisplayName = $subjectItem instanceof \App\Models\GradeLevelSubject
                                ? $subjectItem->displayName()
                                : $subjectItem->name;
                            $grade = $grades->get($subjectId);
                            $subjectCounter++;
                        @endphp
                        <tr>
                            <td style="text-align: center;">{{ $idx + 1 }}</td>
                            <td>{{ $subjectDisplayName }}</td>
                            <td style="text-align: center; font-weight: bold;">
                                {{ $grade ? number_format((float) $grade->score, 0) : '-' }}
                            </td>
                            <td style="font-size: smaller">{{ $grade?->competency_description ?: '-' }}</td>
                        </tr>
                        @if($breakAfterSubjectNo && $subjectCounter === $breakAfterSubjectNo)
                            </tbody>
                            </table>
                            <div class="page-break"></div>
                            <table class="grid">
                                <thead>
                                    <tr>
                                        <th style="width: 6%;">No</th>
                                        <th style="width: 32%;">Mata Pelajaran</th>
                                        <th style="width: 10%;">Nilai<br>Akhir</th>
                                        <th style="width: 52%;">CAPAIAN KOMPETENSI</th>
                                    </tr>
                                </thead>
                                <tbody>
                        @endif
                    @endforeach
                @empty
                    <tr>
                        <td colspan="4" style="text-align: center;">Belum ada mata pelajaran pada tingkat ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if($layout['before_cocurricular'])
            <div class="page-break"></div>
        @endif

        <div class="keep-together">
            <div class="section-label">B. Kokurikuler</div>
            <div class="box-body">{{ $report?->cocurricular_notes ?: '—' }}</div>
        </div>

        @if($layout['before_attendance'])
            <div class="page-break"></div>
        @endif

        <div class="keep-together">
            <div class="section-label">C. Catatan Wali Kelas</div>
            <div class="box-body" style="min-height: 44px;">{{ $report?->homeroom_notes ?: '—' }}</div>
        </div>

        @if($layout['before_extracurricular'])
            <div class="page-break"></div>
        @endif

        <div class="keep-together">
            <div class="section-label">D. Ekstrakurikuler</div>
            <table class="grid">
                <thead>
                    <tr>
                        <th style="width: 6%;">No</th>
                        <th style="width: 32%;">Kegiatan Ekstrakurikuler</th>
                        <th style="width: 62%;">Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($report?->extracurriculars ?? [] as $idx => $ekskul)
                        <tr>
                            <td style="text-align: center;">{{ $idx + 1 }}</td>
                            <td>{{ $ekskul->name }}{{ $ekskul->score ? ' ('.$ekskul->score.')' : '' }}</td>
                            <td>{{ $ekskul->description ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td style="text-align: center;">1</td>
                            <td>—</td>
                            <td>—</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="keep-together">
            <div class="section-label">E. Ketidakhadiran</div>
            <table class="absence-grid">
                <tr>
                    <td style="width: 12%; text-align: center;">1</td>
                    <td style="width: 48%;">Sakit</td>
                    <td style="width: 40%;">: {{ $report?->sick_days ?? 0 }} hari</td>
                </tr>
                <tr>
                    <td style="text-align: center;">2</td>
                    <td>Izin</td>
                    <td>: {{ $report?->permission_days ?? 0 }} hari</td>
                </tr>
                <tr>
                    <td style="text-align: center;">3</td>
                    <td>Tanpa Keterangan</td>
                    <td>: {{ $report?->absent_days ?? 0 }} hari</td>
                </tr>
            </table>
        </div>

        @if($period->supportsPromotion())
            @php
                $statusLabels = [
                    'naik_kelas' => 'Naik Kelas',
                    'tidak_naik_kelas' => 'Tidak Naik Kelas',
                    'lulus' => 'Lulus',
                    'tidak_lulus' => 'Tidak Lulus',
                ];
                $statusText = $report?->promotion_status
                    ? ($statusLabels[$report->promotion_status] ?? $report->promotion_status)
                    : '—';
            @endphp
            <div class="keep-together">
                <div class="section-label">F. Keputusan Kenaikan Kelas</div>
                <div class="box-body">
                    <strong>{{ $statusText }}</strong>
                    @if($report?->promotion_note)
                        — {{ $report->promotion_note }}
                    @endif
                </div>
            </div>
        @endif

        <div class="keep-together">
            <div class="section-label">
               {{ $period->supportsPromotion()?'G. ' : 'F. ' }}Tanggapan Orang Tua / Wali Murid</div>
            <div class="box-body" style="min-height: 36px;"></div>
        </div>

        @if($layout['before_signature'])
            <div class="page-break"></div>
        @endif

        <table class="sign-table">
            <tr>
                <td style="width: 45%; vertical-align: top;">
                    <div>Mengetahui :</div>
                    <div>Orang Tua/Wali</div><br><br>
                    <div style="height: 50px;"></div>
                    <div> ........................... </div>
                </td>
                <td style="width: 10%;"></td>
                <td style="width: 45%; vertical-align: top;">
                    <div>{{ $printPlace }}, {{ $printDate }}</div>
                    <div>Wali Kelas</div><br><br>
                    <div style="height: 50px;"></div>
                    <div style="font-weight: bold;">{{ $classroom->homeroomTeacher?->name ?: '—' }}</div>
                    <div style="font-size: 8.5pt;">{{ $classroom->homeroomTeacher?->nip ? ($classroom->homeroomTeacher->identity_type ?: 'NIP').'. '.$classroom->homeroomTeacher->nip : '-' }}</div>
                </td>
            </tr>
            @if($period->requiresPrincipalSignature())
                <tr>
                    <td colspan="3" style="padding-top: 16px;">
                        <div>Mengetahui,</div>
                        <div>Kepala Sekolah</div><br><br>
                        <div style="height: 50px;"></div>
                        <div style="font-weight: bold; text-decoration: underline;">{{ $school->principal_name ?: '—' }}</div>
                        <div style="font-size: 8.5pt;">{{ $school->principal_nip ? ($school->principal_id_type ?: 'NIP').'. '.$school->principal_nip : '-' }}</div>
                    </td>
                </tr>
            @endif
        </table>
    </div>
@endforeach
</body>
</html>
