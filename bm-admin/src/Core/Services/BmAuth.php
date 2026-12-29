<?php
namespace BmAdmin\Core\Services;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Modules\User\Models\BmUser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

class BmAuth
{
    // ✨ THÊM MEMORY CACHE
    protected static ?BmUser $cachedUser = null;

    // Thử đăng nhập bằng login + password
    public static function attempt(array $credentials, $remember = false, callable $afterLogin = null)
    {
        $login = $credentials['login'] ?? null;
        $password = $credentials['password'] ?? null;

        if (!$login || !$password) return false;

        $user = BmUser::where('user_login', $login)
            ->orWhere('user_email', $login)
            ->first();

        if (!$user || !Hash::check($password, $user->user_pass) || $user->user_status === 'suspended') {
            return false;
        }

        return static::login($user, $remember, $afterLogin);
    }

    // Đăng nhập user + set session + cookie
    public static function login(BmUser $user, $remember = false, callable $afterLogin = null)
    {
        // Gán user vào memory cache ngay khi login
        static::$cachedUser = $user;
        $user->last_login = now();
        $userData = [
            'user_id' => $user->id,
            'user_name' => $user->user_login,
            'user_role' => $user->role->role_key ?? null,
        ];

        // Đổi mã phiên khi đăng nhập, để mã phiên có từ trước không dùng được nữa
        Session::regenerate(true);
        Session::put($userData);

        static::setMultipleDevices($user);
        static::setCookieUserRFM($user);

        static::setPublicLoggedInCookie(true);

        if ($remember) {
            // 1️⃣ Tạo token ngẫu nhiên
            $plainToken = Str::random(60);
            $hashedToken = hash('sha256', $plainToken);

            // 2️⃣ Lưu bản hash vào DB (không lưu bản gốc)
            $user->remember_token = $hashedToken;
            $user->save();

            // 3️⃣ Gắn thêm user_id vào cookie để xác định người dùng
            $cookieValue = base64_encode(json_encode([
                'id' => $user->id,
                'token' => $plainToken,
            ]));

            static::setCookie('bm_remember', $cookieValue, 30); // 30 ngày
        } else {
            $user->save();
        }

        if (is_callable($afterLogin)) {
            $afterLogin($user);
        }

        return true;
    }

    public static function logout()
    {
        // Reset memory cache
        static::$cachedUser = null;

        $userId = session('user_id');

        // Xóa token trong DB
        if ($userId) {
            $user = \BmAdmin\Modules\User\Models\BmUser::find($userId);
            if ($user) {
                $user->remember_token = null;
                $user->save();
            }
        }

        $sessionId = session('session_id');

        if (BmAuth::check() && $sessionId) {
            $user = BmAuth::user();
            if ($user) {
                $sessions = json_decode($user->getMeta('session_ids', '[]'), true);
                // Xóa phiên hiện tại khỏi danh sách
                $sessions = array_filter((array) $sessions, fn($s) => ($s['id'] ?? null) !== $sessionId);
                $user->setMeta('session_ids', json_encode(array_values($sessions)));
            }
        }

        // THÊM DÒNG NÀY: Xóa cookie công khai
        static::setPublicLoggedInCookie(false);

        // Xóa session
        Session::forget(['user_id', 'user_name', 'user_role', 'session_id']);
        Session::regenerate(true);

        // Xóa cookie remember và cookie Responsive FileManager
        static::forgetCookie('bm_remember');
        setcookie('bm_rfm_access_token', '', time() - 3600, "/");
    }

    // Lấy user hiện tại
    public static function user()
    {
        // 1. Trả về ngay lập tức nếu đã lưu trong bộ nhớ tạm của Request
        if (static::$cachedUser !== null) {
            return static::$cachedUser;
        }

        $id = Session::get('user_id');

        if ($id) {
            // ✨ SỬA LỖI: Gán kết quả vào static::$cachedUser trước khi trả về
            static::$cachedUser = BmUser::find($id);
            return static::$cachedUser;
        }

        // Nếu không có session, thử lấy từ cookie remember
        $cookie = static::getCookie('bm_remember');
        if ($cookie) {
            $decoded = json_decode(base64_decode($cookie), true);
            if (isset($decoded['id'], $decoded['token'])) {
                $user = BmUser::find($decoded['id']);
                if ($user && $user->user_status !== 'suspended' && $user->remember_token && hash_equals($user->remember_token, hash('sha256', $decoded['token']))) {
                    static::$cachedUser = $user;
                    static::login($user, true);
                    return static::$cachedUser;
                }
            }
        }

        return null;
    }

    /**
     * Đăng xuất tài khoản khỏi các thiết bị khác, gọi sau khi đổi mật khẩu.
     * Phiên đang dùng được giữ lại nếu $user là người đang đăng nhập.
     */
    public static function revokeSessions(BmUser $user): void
    {
        $current = (int) session('user_id') === (int) $user->id ? session('session_id') : null;
        $sessions = json_decode($user->getMeta('session_ids', '[]'), true) ?: [];
        $sessions = array_filter($sessions, fn($s) => $current && ($s['id'] ?? null) === $current);

        $user->setMeta('session_ids', json_encode(array_values($sessions)));
        $user->remember_token = null;
        $user->save();
    }

    public static function check()
    {
        return static::user() !== null;
    }

    /* ============================================================
     *  PHP & LARAVEL COMPATIBLE HELPERS
     * ============================================================ */

    /**
     * Set hoặc Xóa cookie công khai để JavaScript có thể đọc trạng thái đăng nhập
     */
    protected static function setPublicLoggedInCookie($active = true)
    {
        $name = 'bm_logged_in';
        $value = 'yes';
        $expire = $active ? time() + (86400 * 30) : time() - 3600;
        $secure = function_exists('request') ? request()->secure() : !empty($_SERVER['HTTPS']);

        setcookie($name, $active ? $value : '', [
            'expires'  => $expire,
            'path'     => '/',
            'secure'   => $secure,
            'httponly' => false, // QUAN TRỌNG: Để false để JS đọc được
            'samesite' => 'Lax',
        ]);
    }

    protected static function laravelCookieActive(): bool
    {
        return function_exists('response')
            && class_exists(\Illuminate\Support\Facades\Cookie::class)
            && empty($GLOBALS['bm_rendering_php_view']);
    }

    protected static function setCookie($name, $value, $days)
    {
        $minutes = $days * 24 * 60;

        if (static::laravelCookieActive()) {
            \Illuminate\Support\Facades\Cookie::queue($name, $value, $minutes);
        } else {
            setcookie($name, $value, [
                'expires'  => time() + ($days * 86400),
                'path'     => '/',
                'secure'   => !empty($_SERVER['HTTPS']),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
    }

    protected static function getCookie($name)
    {
        if (static::laravelCookieActive()) {
            return \Illuminate\Support\Facades\Cookie::get($name);
        }
        return $_COOKIE[$name] ?? null;
    }

    protected static function forgetCookie($name)
    {
        if (static::laravelCookieActive()) {
            \Illuminate\Support\Facades\Cookie::queue(
                \Illuminate\Support\Facades\Cookie::forget($name)
            );
        } else {
            setcookie($name, '', [
                'expires'  => time() - 3600,
                'path'     => '/',
                'secure'   => !empty($_SERVER['HTTPS']),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }

        unset($_COOKIE[$name]);
    }

    protected static function setMultipleDevices($user) {
        // Phiên đăng nhập (Đăng xuất khỏi những nơi khác)
        // Nhiều phiên
        // Lấy danh sách sessions hiện tại
        $allSessions = json_decode($user->getMeta('session_ids', '[]'), true) ?: [];
        $allSessions = array_values(array_filter($allSessions, fn($s) => isset($s['id'], $s['ip'], $s['user_agent'])));
        $sessionId = Str::random(40);
        $ip = request()->ip();
        $userAgent = request()->userAgent();
        $uaData = parse_user_agent($userAgent);
        $textUserAgent = "{$uaData['browser']} ({$uaData['browser_version']}) - {$uaData['platform']}";

        $found = false;

        // Kiểm tra session trùng
        foreach ($allSessions as &$session) {
            if (
                $session['ip'] === $ip &&
                $session['user_agent'] === substr($textUserAgent, 0, 255)
            ) {
                // Update id + thời gian
                $session['id'] = $sessionId;
                $session['created_at'] = now()->toDateTimeString();
                $found = true;
                break;
            }
        }
        unset($session);

        // Nếu chưa tồn tại thì thêm mới
        if (!$found) {
            $allSessions[] = [
                'id' => $sessionId,
                'ip' => $ip,
                'user_agent' => substr($textUserAgent, 0, 255),
                'created_at' => now()->toDateTimeString(),
            ];
        }

        // Lưu lại
        $user->setMeta('session_ids', json_encode($allSessions));
        session(['session_id' => $sessionId]);

        return $sessionId;
    }

    // Cookie của FileManager chỉ sống 12 tiếng, ngắn hơn phiên đăng nhập, nên còn dưới 6 tiếng thì cấp lại
    public static function refreshCookieUserRFM(BmUser $user): void
    {
        [$encoded, $signature] = explode('.', (string) ($_COOKIE['bm_rfm_access_token'] ?? '') . '.');
        $json = (string) base64_decode($encoded);
        $payload = json_decode($json, true);

        if (
            !hash_equals(hash_hmac('sha256', $json, static::rfmSecretKey()), $signature)
            || ($payload['exp'] ?? 0) < time() + 60 * 60 * 6
            || ($payload['user_id'] ?? null) !== $user->id
            || ($payload['user_role'] ?? null) !== ($user->role->role_key ?? null)
            || ($payload['media'] ?? null) !== static::mediaPermissions($user)
            || ($payload['iat'] ?? 0) < (int) @filemtime(static::rfmStampFile())
            || ($payload['display_name'] ?? null) !== ($user->display_name ?: $user->user_login)
        ) {
            static::setCookieUserRFM($user);
        }
    }

    // Quyền của module Media trong trang phân quyền. FileManager chạy riêng, không đọc database, nên nhận qua cookie
    protected static function mediaPermissions(BmUser $user): array
    {
        $role = $user->role->role_key ?? null;
        $actions = ['index', 'create', 'edit', 'delete'];
        if ($role === 'administrator') return $actions;
        if (!$role || $role === 'subscriber') return []; // subscriber không vào được trang quản trị

        $allowed = DB::table('bm_permissions')
            ->where(['role_key' => $role, 'module' => 'media', 'allowed' => 1])
            ->pluck('action')->all();

        return array_values(array_intersect($actions, $allowed));
    }

    protected static function rfmStampFile(): string
    {
        return storage_path('app/media/permissions.stamp');
    }

    /** Gọi khi đổi phân quyền, vai trò hoặc khóa tài khoản: cookie FileManager đã cấp trước đó hết hiệu lực ngay */
    public static function expireCookieRFM(): void
    {
        File::ensureDirectoryExists(dirname(static::rfmStampFile()));
        touch(static::rfmStampFile());
    }

    // Khóa ký cookie của FileManager. filemanager/config/config.php (fm_secret_key) phải tính giống vậy
    protected static function rfmSecretKey(): string
    {
        return hash_hmac('sha256', 'bm-filemanager', (string) config('app.key'));
    }

    // Cái này để xài cho Responsive FileManager
    protected static function setCookieUserRFM(BmUser $user) {
        $userData = [
            'user_id' => $user->id,
            'user_name' => $user->user_login,
            'user_role' => $user->role->role_key ?? null,
            'display_name' => $user->display_name ?: $user->user_login,
            'media' => static::mediaPermissions($user),
            'iat' => time(),
        ];
        // Thêm thời gian hết hạn vào payload (ví dụ: khớp 12h của Session hoặc tùy chỉnh)
        $userData['exp'] = time() + (60 * 60 * 12); // 60 giây × 60 phút × 12 giờ = 43,200 giây (nữa ngày)
        $payload = json_encode($userData);
        $signature = hash_hmac('sha256', $payload, static::rfmSecretKey());
        $cookieValue = base64_encode($payload) . '.' . $signature;
        $secure = function_exists('request')
            ? request()->secure()
            : !empty($_SERVER['HTTPS']);

        // Set cookie an toàn
        setcookie(
            'bm_rfm_access_token',
            $cookieValue,
            [
                'expires' => $userData['exp'], // Cookie trình duyệt cũng sống 12 tiếng
                'path' => '/',
                'secure' => $secure, // tự động true nếu là HTTPS
                'httponly' => true,
                'samesite' => 'Lax' // hoặc 'Strict' nếu muốn chặt hơn
            ]
        );
    }
}
