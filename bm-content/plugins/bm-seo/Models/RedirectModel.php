<?php
namespace BmContent\Plugins\BmSEO\Models;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Database\Eloquent\Model;

class RedirectModel extends Model
{
    protected $table = 'bm_redirects';
    protected $casts = [
        'is_active' => 'boolean',
    ];
    protected $fillable = [
        'old_url', 'new_url', 'method', 'status_code', 'is_active', 'hit_count', 
        // 'browser',    // ví dụ: Chrome (120.0)
        // 'os_device',  // ví dụ: Windows 10 (Desktop)[cite: 3]
        // 'user_agent', // Lưu thêm chuỗi gốc để phòng trường hợp cần debug sâu
    ];
}
