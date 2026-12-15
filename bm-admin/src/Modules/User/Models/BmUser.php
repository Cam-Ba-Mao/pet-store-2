<?php
namespace BmAdmin\Modules\User\Models;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use BmAdmin\Modules\User\Models\BmRole;

class BmUser extends Authenticatable
{
    use Notifiable;

    protected $table = 'bm_users';
    protected $primaryKey = 'id';

    public $timestamps = false;

    // ✨ THÊM DÒNG NÀY: Tự động Eager Load 'role' và 'metas' mỗi khi load BmUser
    // Giúp loại bỏ hoàn toàn các câu query trùng lặp vào bm_roles và bm_user_meta
    protected $with = ['role', 'metas'];

    protected $fillable = [
        'user_login',
        'user_pass',
        'user_email',
        'display_name',
        'phone',
        'user_status',
        'role_key',
        'user_registered',
        'last_login',
        'google_id',
        'avatar',
        'remember_token',
        'zalo_id'
    ];

    protected $hidden = [
        'user_pass',
    ];

    public function getAuthIdentifierName()
    {
        return 'user_login';
    }

    public function getAuthPassword()
    {
        return $this->user_pass;
    }

    // Quan hệ role bằng role_key
    public function role()
    {
        return $this->belongsTo(BmRole::class, 'role_key', 'role_key');
    }

    public function metas()
    {
        return $this->hasMany(BmUserMeta::class, 'user_id');
    }

    // Lấy 1 meta (Sử dụng Collection từ quan hệ đã eager-load)
    public function getMeta($key, $default = null)
    {
        $meta = $this->metas->firstWhere('meta_key', $key);
        return $meta ? $meta->meta_value : $default;
    }

    // Set/update meta
    public function setMeta($key, $value)
    {
        $result = $this->metas()->updateOrCreate(
            ['meta_key' => $key],
            ['meta_value' => $value]
        );

        // Reset lại relation metas để bộ nhớ đồng bộ ngay lập tức
        $this->load('metas');

        return $result;
    }

    public function deleteMeta($key)
    {
        $deleted = $this->metas()->where('meta_key', $key)->delete();
        $this->load('metas');
        return $deleted;
    }

    public function hasMeta($key)
    {
        return $this->metas->contains('meta_key', $key);
    }

    public function getAllMeta()
    {
        return $this->metas->pluck('meta_value', 'meta_key')->toArray();
    }

    public function posts() {
        return $this->hasMany(PostModel::class, 'user_id');
    }

    public function pages() {
        return $this->hasMany(PageModel::class, 'user_id');
    }
}