<?php
namespace BmAdmin\Modules\Options\Models;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class OptionsModel extends Model
{
    protected $table = 'bm_options'; 
    protected $primaryKey = 'option_id';
    public $incrementing = true;
    public $timestamps = false; // Nếu bảng không có `created_at` và `updated_at`

    protected $fillable = [
        'option_id',
        'option_name',
        'option_value',
        'autoload',
    ];
}
