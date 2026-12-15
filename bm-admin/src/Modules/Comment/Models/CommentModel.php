<?php
namespace BmAdmin\Modules\Comment\Models;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Database\Eloquent\Model;
use BmAdmin\Modules\Post\Models\PostModel;

class CommentModel extends Model
{
    protected $table = 'bm_comments';
    public $timestamps = true;

    protected $fillable = [
        'post_id', 'post_type', 'user_id',
        'author', 'author_gender', 'author_phone', 'author_email', 'author_IP',
        'content', 'hvote', 'status', 'agent', 'parent_id'
    ];

    // Ép kiểu tự động
    protected $casts = [
        'hvote' => 'integer',
        'status' => 'string',
    ];

    // Quan hệ comment con
    public function replies()
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('created_at');
    }

    // Quan hệ comment cha
    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function post()
    {
        return $this->belongsTo(PostModel::class, 'post_id');
    }

}
