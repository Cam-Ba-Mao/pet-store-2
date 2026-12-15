<?php
namespace BmAdmin\Modules\Dashboard\Models;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class StatisticsVisit extends Model
{
    protected $table = 'bm_statistics_visit'; // chỉ định đúng bảng

    protected $fillable = ['date', 'guest', 'visit'];
}
