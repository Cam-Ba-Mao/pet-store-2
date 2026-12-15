<?php
namespace BmContent\Plugins\BmSecurity\Models;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Database\Eloquent\Model;

class SecurityLogModel extends Model
{
    protected $table = 'bm_security_logs';

    protected $fillable = [
        'event_type',
        'url',
        'ip_address',
        'user_agent',
        'details',
    ];
}