<?php
namespace BmAdmin\Modules\EmailTemplate\Models;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Database\Eloquent\Model;

class EmailTemplateModel extends Model
{
    protected $table = 'bm_email_templates';
    protected $fillable = ['title', 'name', 'subject', 'body', 'layout'];
}
