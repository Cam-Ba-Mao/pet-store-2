<?php
namespace BmContent\Plugins\BmSEO\Models;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Database\Eloquent\Model;

class NotFoundLogModel extends Model
{
    protected $table = 'bm_seo_404_logs';

    protected $fillable = [
        'url',
        'ip_address',
        'user_agent',
        'hit_count',
    ];
}