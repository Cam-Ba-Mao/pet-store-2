<?php
namespace BmAdmin\Modules\Sidebar\Models;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Database\Eloquent\Model;

class SidebarModel extends Model
{
    protected $table = 'bm_sidebars';
    protected $guarded = [];
}
