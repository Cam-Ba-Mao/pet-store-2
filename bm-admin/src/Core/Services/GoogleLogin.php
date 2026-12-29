<?php
namespace BmAdmin\Core\Services;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Modules\User\Models\BmUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use DomainException;

/**
 * Đăng nhập bằng Google, dùng chung cho trang quản trị và giao diện.
 * Mọi thông tin đều lấy từ ID token đã kiểm tra chữ ký của Google, không lấy từ dữ liệu trình duyệt gửi lên.
 */
class GoogleLogin
{
    const CERTS_URL = 'https://www.googleapis.com/oauth2/v3/certs';
    const LEEWAY = 60;

    /**
     * Tìm tài khoản ứng với yêu cầu đăng nhập. Lỗi trong DomainException là câu hiện cho người dùng.
     */
    public static function user(Request $request, ?string $clientId): BmUser
    {
        static::checkOrigin($request);

        $google = static::verify($request->input('credential'), $clientId);
        if (!$google) {
            throw new DomainException('Không xác minh được tài khoản Google. Vui lòng tải lại trang và thử lại.');
        }

        // Tìm theo email Google đã xác minh. Không tìm theo google_id đang lưu, vì trước đây ô này có thể bị ghi giả
        $user = BmUser::where('user_email', $google['email'])->first();
        if (!$user) {
            throw new DomainException('Email Google này chưa có tài khoản trên website. Vui lòng đăng ký hoặc liên hệ quản trị viên.');
        }
        if ($user->user_status === 'suspended') {
            throw new DomainException('Tài khoản của bạn đã bị khóa.');
        }
        if ($user->user_status === 'suspend') { // Trang đăng ký dùng giá trị này cho tài khoản chưa xác nhận email
            throw new DomainException('Tài khoản chưa được kích hoạt. Vui lòng bấm liên kết xác nhận trong email đăng ký.');
        }

        // Google chỉ bảo đảm chủ hộp thư với Gmail và Google Workspace. Email khác chỉ dùng được cho khách hàng
        $role = $user->role->role_key ?? $user->role_key;
        if ($role && $role !== 'subscriber' && !$google['authoritative']) {
            throw new DomainException('Tài khoản quản trị chỉ đăng nhập được bằng Gmail hoặc Google Workspace. Vui lòng dùng mật khẩu.');
        }

        if ($user->google_id !== $google['id']) {
            $user->google_id = $google['id'];
            $user->save();
        }

        return $user;
    }

    /** Chặn website khác gửi token của người khác vào trình duyệt của khách */
    protected static function checkOrigin(Request $request): void
    {
        // Chế độ popup gửi JSON, website khác không gửi được nếu không được cho phép
        if ($request->isJson()) return;

        // Chế độ chuyển trang: Google gửi cùng một mã trong cookie và trong form. Cookie này không do Laravel mã hóa
        $cookie = $_COOKIE['g_csrf_token'] ?? '';
        $posted = $request->input('g_csrf_token');
        if (!is_string($cookie) || $cookie === '' || !is_string($posted) || !hash_equals($cookie, $posted)) {
            throw new DomainException('Phiên đăng nhập Google không hợp lệ. Vui lòng thử lại.');
        }
    }

    /**
     * Kiểm tra ID token của Google. Trả về null nếu token giả, hết hạn hoặc cấp cho website khác.
     */
    public static function verify($token, ?string $clientId): ?array
    {
        $clientId = trim((string) $clientId);
        if ($clientId === '' || !is_string($token) || strlen($token) > 8192 || substr_count($token, '.') !== 2) return null;

        [$head, $body, $signature] = explode('.', $token);
        $header = json_decode(static::decode($head), true);
        if (!is_array($header) || ($header['alg'] ?? null) !== 'RS256' || !is_string($header['kid'] ?? null)) return null;

        $key = static::publicKey($header['kid']);
        if (!$key || openssl_verify("{$head}.{$body}", static::decode($signature), $key, OPENSSL_ALGO_SHA256) !== 1) return null;

        $claims = json_decode(static::decode($body), true);
        $now = time();
        if (!is_array($claims)
            || !in_array($claims['iss'] ?? null, ['https://accounts.google.com', 'accounts.google.com'], true)
            || ($claims['aud'] ?? null) !== $clientId
            || (int) ($claims['exp'] ?? 0) < $now - self::LEEWAY
            || (int) ($claims['iat'] ?? PHP_INT_MAX) > $now + self::LEEWAY
            || !in_array($claims['email_verified'] ?? false, [true, 'true'], true)
            || empty($claims['sub']) || !filter_var($claims['email'] ?? '', FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        return [
            'id' => (string) $claims['sub'],
            'email' => $claims['email'],
            'authoritative' => !empty($claims['hd']) || str_ends_with(strtolower($claims['email']), '@gmail.com'),
        ];
    }

    protected static function decode(string $value): string
    {
        return (string) base64_decode(strtr($value, '-_', '+/'));
    }

    /** Khóa công khai của Google. Google đổi khóa thường xuyên, nên gặp mã khóa lạ thì tải lại */
    protected static function publicKey(string $kid): ?string
    {
        $keys = Cache::get('bm_google_certs');
        if (!isset($keys[$kid]) && Cache::add('bm_google_certs_fetch', 1, $keys ? 60 : 5)) {
            try {
                $response = Http::timeout(10)->get(self::CERTS_URL);
                $fresh = [];
                foreach ($response->successful() ? (array) $response->json('keys') : [] as $jwk) {
                    if (($jwk['kty'] ?? '') === 'RSA' && isset($jwk['kid'], $jwk['n'], $jwk['e'])) {
                        $fresh[$jwk['kid']] = static::pem($jwk['n'], $jwk['e']);
                    }
                }
                if ($fresh) Cache::put('bm_google_certs', $keys = $fresh, now()->addHours(6));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $keys[$kid] ?? null;
    }

    /** Đổi khóa RSA dạng JWK (n, e) sang PEM */
    protected static function pem(string $n, string $e): string
    {
        $der = function (int $tag, string $data): string {
            $length = strlen($data);
            $size = $length < 128 ? chr($length) : (function ($bytes) {
                return chr(0x80 | strlen($bytes)) . $bytes;
            })(ltrim(pack('N', $length), "\0"));

            return chr($tag) . $size . $data;
        };
        $integer = function (string $value) use ($der): string {
            $value = ltrim(static::decode($value), "\0");
            return $der(0x02, (ord($value[0] ?? "\0") > 0x7F ? "\0" : '') . $value);
        };

        $algorithm = hex2bin('300d06092a864886f70d0101010500'); // rsaEncryption
        $key = $der(0x30, $integer($n) . $integer($e));

        return "-----BEGIN PUBLIC KEY-----\n"
            . chunk_split(base64_encode($der(0x30, $algorithm . $der(0x03, "\0" . $key))), 64, "\n")
            . "-----END PUBLIC KEY-----\n";
    }
}
