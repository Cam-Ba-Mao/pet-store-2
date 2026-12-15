<?php
namespace BmAdmin\Modules\Options\Models;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Database\Eloquent\Model;

class SmtpModel extends Model
{
    protected $table = 'bm_smtp';

    protected $fillable = [
        'smtp_host', 'protocol', 'encryption', 'smtp_port', 'smtp_user', 'smtp_pass', 'smtp_name'
    ];

}
