<?php
namespace BmAdmin\Modules\Post\Models;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use BmAdmin\Modules\User\Models\BmUser;
use BmAdmin\Modules\Post\Models\PostMetaModel;

class PostModel extends Model
{
    protected $table = 'bm_posts'; // chỉ định đúng bảng
    protected $fillable = [
        'user_id', 'title', 'slug', 'content', 'excerpt', 'thumbnail', 'status', 'post_password', 'created_at', 'updated_at'
    ];

    public function categories()
    {
        return $this->belongsToMany(PostCategoryModel::class, 'bm_post_category', 'post_id', 'category_id')
            ->withPivot('is_primary');
    }

    public function tags()
    {
        return $this->belongsToMany(TagModel::class, 'bm_post_tag', 'post_id', 'tag_id');
    }

    public function author() {
        return $this->belongsTo(BmUser::class, 'user_id');
    }

    public function meta()
    {
        return $this->hasMany(PostMetaModel::class, 'post_id');
    }
}
