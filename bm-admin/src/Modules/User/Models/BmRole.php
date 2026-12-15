<?php
namespace BmAdmin\Modules\User\Models;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Database\Eloquent\Model;
use BmAdmin\Modules\User\Models\BmUser;

class BmRole extends Model
{
    protected $table = 'bm_roles';
    public $timestamps = false;
    protected $fillable = ['id', 'role_key', 'role_name', 'is_default'];

    public function users()
    {
        return $this->hasMany(BmUser::class, 'role_key', 'role_key');
    }

    public function isProtected()
    {
        return $this->is_default == 1;
    }

}
