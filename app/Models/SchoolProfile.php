<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolProfile extends Model
{
    protected $fillable = [
        'name',
        'npsn',
        'nss',
        'address',
        'postal_code',
        'phone',
        'village',
        'district',
        'city',
        'province',
        'website',
        'email',
        'principal_name',
        'principal_id_type',
        'principal_nip',
        'logo_path',
    ];
}
