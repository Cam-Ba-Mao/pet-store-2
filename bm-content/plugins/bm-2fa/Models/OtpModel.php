<?php
namespace BmContent\Plugins\Bm2FA\Models;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Database\Eloquent\Model;

class OtpModel extends Model
{
    protected $table = 'bm_user_otps';
    protected $fillable = ['identifier', 'type', 'otp', 'expires_at'];
    public $timestamps = true;

    protected $casts = [
        'expires_at' => 'datetime',
    ];
}