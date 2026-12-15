<?php
namespace BmContent\Plugins\BmSEO\Models;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Database\Eloquent\Model;

class SEOModel extends Model
{
    protected $table = 'bm_seo_settings';

    protected $guarded = [];
}