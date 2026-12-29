<?php
namespace BmAdmin\Modules\Options\Models;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;

class SmtpModel extends Model
{
    protected $table = 'bm_smtp';

    protected $fillable = [
        'smtp_host', 'protocol', 'encryption', 'smtp_port', 'smtp_user', 'smtp_pass', 'smtp_name'
    ];

    protected $hidden = ['smtp_pass'];

    /** Mật khẩu được mã hóa bằng APP_KEY. Dòng cũ còn ở dạng thường vẫn đọc được, và được mã hóa ở lần lưu sau */
    protected function smtpPass(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                try {
                    return $value ? Crypt::decryptString($value) : $value;
                } catch (\Illuminate\Contracts\Encryption\DecryptException $e) {
                    return $value;
                }
            },
            set: fn ($value) => $value ? Crypt::encryptString($value) : $value,
        );
    }

    /** Đưa cấu hình này vào bộ gửi mail của Laravel */
    public function applyToMailer(): void
    {
        Config::set('mail.mailers.smtp', [
            'transport'  => $this->protocol,
            'host'       => $this->smtp_host,
            'port'       => $this->smtp_port,
            'encryption' => $this->encryption,
            'username'   => $this->smtp_user,
            'password'   => $this->smtp_pass,
        ]);
        Config::set('mail.default', 'smtp');
        Config::set('mail.from.address', $this->smtp_user);
        Config::set('mail.from.name', $this->smtp_name);

        if (app()->resolved('mail.manager')) {
            Mail::purge('smtp');
        }
    }

}
