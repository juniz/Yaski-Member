<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DaftarHadir extends Model
{
    use HasFactory;

    protected $table = "daftar_hadir";
    protected $fillable = [
        'peserta_id',
        'workshop_id',
        'stts',
        'keterangan',
        'tgl_hadir',
    ];

    protected $casts = [
        'tgl_hadir' => 'datetime',
    ];

    public function peserta()
    {
        return $this->belongsTo(Peserta::class);
    }

    public function workshop()
    {
        return $this->belongsTo(Workshop::class);
    }
}
