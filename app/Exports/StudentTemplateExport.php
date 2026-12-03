<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;

class StudentTemplateExport implements FromArray
{
    /**
     * @return array<int, array<int, string>>
     */
    public function array(): array
    {
        return [
            [
                'Data Murid', '', '', '', '', '', '', '', '', '', '', '', '',
                'Diterima', '',
                'Orang Tua', '', '', '', '', '',
                'Wali', '', '', '',
                'No. Seri Raport', 'NIS / NISN', 'Tmpt ttl', '', '', '',
                '',
            ],
            [
                'NO', 'NAMA', 'NIS', 'NISN', 'Laki-laki/Perempuan', 'Tmp. Lahir', 'Tgl Lahir',
                'Agama', 'Status', 'Anak ke', 'Alamat Murid', 'No.Telp.Rumah', 'Sekolah Asal',
                'Di kls.', 'Tanggal', 'Nama Ayah', 'Nama Ibu', 'Alamat', 'Telepon',
                'Kerja Ayah', 'Kerja Ibu', 'Nama Wali', 'Alamat Wali', 'Pekerjaan Wali',
                'No. Telp', 'Boleh dikosongi', '', '', 'TAHUN IJAZAH', 'NO IJAZAH', 'ASAL SEKOLAH',
                'Rombel',
            ],
        ];
    }
}
