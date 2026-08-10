<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class CheckinToken extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'checkin_tokens';

    protected $fillable = [
        'peserta_id',
        'workshop_id',
        'token',
        'used_at',
        'checked_in_by',
    ];

    protected $casts = [
        'used_at' => 'datetime',
    ];

    public function peserta()
    {
        return $this->belongsTo(Peserta::class);
    }

    public function workshop()
    {
        return $this->belongsTo(Workshop::class);
    }

    public function checkedInBy()
    {
        return $this->belongsTo(User::class, 'checked_in_by');
    }

    public static function generateFor(int $pesertaId, int $workshopId): self
    {
        return static::firstOrCreate(
            [
                'peserta_id' => $pesertaId,
                'workshop_id' => $workshopId,
            ],
            [
                'token' => Str::random(64),
            ]
        );
    }
}
