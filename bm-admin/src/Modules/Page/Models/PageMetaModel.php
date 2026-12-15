<?php
namespace BmAdmin\Modules\Page\Models;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Database\Eloquent\Model;
use BmAdmin\Modules\Page\Models\PageModel;

class PageMetaModel extends Model
{
    protected $table = 'bm_page_meta';

    protected $fillable = [
        'page_id',
        'meta_key',
        'meta_value',
    ];

    public $timestamps = false;

    public function page()
    {
        return $this->belongsTo(PageModel::class, 'page_id');
    }

    public function metas()
    {
        return $this->hasMany(PageMetaModel::class, 'page_id');
    }
}
