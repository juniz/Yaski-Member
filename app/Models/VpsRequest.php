<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VpsRequest extends Model
{
    use HasFactory;

    protected $table = 'vps_requests';

    protected $fillable = [
        'user_id',
        'order_id',
        'payment_order_id',
        'snap_token',
        'username_winbox',
        'password_winbox',
        'username_cpanel',
        'password_cpanel',
        'ip_tunnel',
        'trial_ends_at',
        'expired_at',
        'stts',
    ];

    protected $casts = [
        'trial_ends_at' => 'datetime',
        'expired_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function isEligibleForTrial()
    {
        return !self::where('user_id', $this->user_id)
            ->whereNotNull('trial_ends_at')
            ->exists();
    }

    public static function autoExpire()
    {
        self::where('stts', 'aktif')
            ->where(function ($q) {
                $q->where(function ($sq) {
                    $sq->whereNotNull('trial_ends_at')->where('trial_ends_at', '<', now());
                })->orWhere(function ($sq) {
                    $sq->whereNotNull('expired_at')->where('expired_at', '<', now());
                });
            })
            ->update(['stts' => 'kadaluarsa']);
    }
}
