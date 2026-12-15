<?php
namespace BmAdmin\Modules\Post\Models;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class PostCategoryModel extends Model
{
    protected $table = 'bm_post_categories'; // chỉ định đúng bảng

    protected $fillable = ['title', 'slug', 'parent_id', 'description', 'thumbnail', 'created_at', 'updated_at'];

    public function posts()
    {
        return $this->belongsToMany(PostModel::class, 'bm_post_category', 'category_id', 'post_id')
            ->withPivot('is_primary');
    }

    public function children()
    {
        return $this->hasMany(PostCategoryModel::class, 'parent_id');
    }

    public function parent()
    {
        return $this->belongsTo(PostCategoryModel::class, 'parent_id');
    }
}