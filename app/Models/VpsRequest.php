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
        'snap_token',
        'username_winbox',
        'password_winbox',
        'username_cpanel',
        'password_cpanel',
        'ip_tunnel',
        'stts',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
