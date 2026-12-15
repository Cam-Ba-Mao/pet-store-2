<?php
namespace BmAdmin\Modules\Post\Models;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Database\Eloquent\Model;

class PostMetaModel extends Model
{
    protected $table = 'bm_post_meta';

    protected $fillable = [
        'post_id',
        'meta_key',
        'meta_value',
    ];

    public $timestamps = false;

    public function post()
    {
        return $this->belongsTo(PostModel::class, 'post_id');
    }

    public function metas()
    {
        return $this->hasMany(PostMetaModel::class, 'post_id');
    }
}
