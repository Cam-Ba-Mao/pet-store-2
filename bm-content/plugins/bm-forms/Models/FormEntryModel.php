<?php
namespace BmContent\Plugins\BMForms\Models;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Database\Eloquent\Model;

class FormEntryModel extends Model
{
    protected $table = 'bm_form_entries';
    protected $fillable = ['form_id', 'data', 'ip_address', 'user_agent'];
    protected $casts = [
        'data' => 'array'
    ];

    public function form()
    {
        return $this->belongsTo(FormModel::class, 'form_id');
    }
}
