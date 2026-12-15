<?php 
namespace BmAdmin\Modules\User\Models;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Database\Eloquent\Model;
use BmAdmin\Modules\User\Models\BmUser;

class BmUserMeta extends Model
{
    protected $table = 'bm_user_meta';
    public $timestamps = false;

    protected $fillable = [
        'user_id', 'meta_key', 'meta_value'
    ];

    public function user()
    {
        return $this->belongsTo(BmUser::class, 'user_id');
    }
}
