<?php
namespace BmAdmin\Modules\Post\Models;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class TagModel extends Model
{
    protected $table = 'bm_post_tags'; // chỉ định đúng bảng

    protected $fillable = ['title', 'slug', 'description', 'created_at', 'updated_at'];

    public function posts()
    {
        return $this->belongsToMany(PostModel::class, 'bm_post_tag', 'tag_id', 'post_id');
    }
}