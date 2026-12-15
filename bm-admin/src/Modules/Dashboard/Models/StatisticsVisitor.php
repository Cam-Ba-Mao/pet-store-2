<?php
namespace BmAdmin\Modules\Dashboard\Models;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class StatisticsVisitor extends Model
{
    protected $table = 'bm_statistics_visitor'; // chỉ định đúng bảng

    protected $fillable = ['ip_address', 'browser', 'os', 'version', 'total_visit', 'last_visit_at'];
}
