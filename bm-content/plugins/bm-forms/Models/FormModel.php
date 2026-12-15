<?php
namespace BmContent\Plugins\BMForms\Models;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class FormModel extends Model
{
    protected $table = 'bm_forms';
    protected $fillable = ['title', 'shortcode', 'fields', 'recaptcha', 'notification_emails', 'google_sheet_enable', 'google_sheet_id', 'google_sheet_tab_name'];
    protected $casts = [
        'fields' => 'array'
    ];

    public function entries()
    {
        return $this->hasMany(FormEntry::class);
    }
}
