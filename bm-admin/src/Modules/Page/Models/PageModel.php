<?php
namespace BmAdmin\Modules\Page\Models;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use BmAdmin\Modules\User\Models\BmUser;

class PageModel extends Model
{
    protected $table = 'bm_pages'; 
    protected $primaryKey = 'id';

    protected $fillable = [
        'user_id','title','slug','content','excerpt','thumbnail','status','post_password','template','parent_id','created_at','updated_at'
    ];

    public function parent()
    {
        return $this->belongsTo(PageModel::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(PageModel::class, 'parent_id');
    }

    public function author() {
        return $this->belongsTo(BmUser::class, 'user_id');
    }
}