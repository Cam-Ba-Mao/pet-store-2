<?php 
namespace BmAdmin\Modules\LostPassword\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Support\Facades\RateLimiter;
use BmAdmin\Core\Services\BmAuth;
use BmAdmin\Modules\User\Models\BmUser;

class LostPasswordController extends BaseController
{
    public function showForm()
    {
        $status = session('status', 'form');
        return view('lostpassword::lost-password', ['status' => $status]);
    }

    public function sendResetEmail(Request $request)
    {
        $request->validate(['log' => 'required']);
        
        // Tạo key giới hạn theo IP + log
        $key = 'reset-password:' . Str::lower($request->ip() . '|' . $request->log);

        // Kiểm tra xem có bị giới hạn không
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            return back()->with('error', "Bạn đã gửi quá nhiều yêu cầu. Vui lòng thử lại sau {$seconds} giây.");
        }

        // Ghi nhận 1 lần thử
        RateLimiter::hit($key, 900); // 900 giây = 15 phút
        
        // Tìm user
        $user = BmUser::where('user_login', $request->log)
            ->orWhere('user_email', $request->log)
            ->first();
        // Nếu không tìm thấy user hoặc tài khoản bị khoá
        if (!$user || $user->user_status === 'suspended') {
            // Trả về thông báo mơ hồ, tránh lộ thông tin
            return back()->with('success', 'Nếu thông tin hợp lệ, bạn sẽ nhận được email reset.');
        }

        $confirmUrl = static::createResetUrl($user);
        $blogName = get_option('blogname');

        $emailBody = "Một ai đó vừa yêu cầu đặt lại mật khẩu cho tài khoản sau:<br>
            Tên trang: {$blogName}<br>
            Tên người dùng: {$user->user_login}<br>
            Nếu điều này là một thao tác nhầm, chỉ cần bỏ qua email này.<br>
            Để thiết lập lại mật khẩu, truy cập vào <a href='{$confirmUrl}'>liên kết này</a>.";

        $result = send_email($user->user_email, "[$blogName] Thiết lập lại mật khẩu", $emailBody);

        if ($result !== true) {
            // Không báo lỗi gửi mail ra ngoài, vì lỗi chỉ xảy ra khi tài khoản có thật
            \Log::error('Không gửi được email đặt lại mật khẩu: ' . $result);
        }

        return back()->with('success', 'Nếu thông tin hợp lệ, bạn sẽ nhận được email reset.');
    }

    /** Tạo liên kết đặt mật khẩu. Database chỉ giữ bản băm của token */
    public static function createResetUrl(BmUser $user, int $minutes = 30): string
    {
        $token = bin2hex(random_bytes(32));
        $user->setMeta('reset_token', hash('sha256', $token));
        $user->setMeta('reset_token_expire', Carbon::now()->addMinutes($minutes));

        return url('bm-login/reset-password?token=' . $token);
    }

    protected function findByToken($token): ?BmUser
    {
        if (!is_string($token) || $token === '') {
            return null;
        }

        return BmUser::whereHas('metas', function ($query) use ($token) {
            $query->where('meta_key', 'reset_token')->where('meta_value', hash('sha256', $token));
        })->where('user_status', '!=', 'suspended')->first();
    }

    public function showResetForm(Request $request)
    {
        $status = session('status', 'form');

        if ($status === 'sent') {
            return view('lostpassword::reset-password', compact('status'));
        }
        
        $token = $request->get('token');
        $user = $this->findByToken($token);

        if (!$user) {
            return redirect('bm-login/lostpassword')->with('error', 'Liên kết không hợp lệ.');
        }

        // Kiểm tra thời hạn
        $expire = $user->getMeta('reset_token_expire');
        if (!$expire || Carbon::parse($expire)->lt(Carbon::now())) {
            return redirect('bm-login/lostpassword')->with('error', 'Liên kết đã hết hạn.');
        }

        return view('lostpassword::reset-password', compact('token', 'status'));
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'reset_token' => 'required',
            'reset_pwd' => 'required|string|min:8',
        ]);

        // Tìm user có token
        $user = $this->findByToken($request->reset_token);

        // Nếu không tìm thấy user
        if (!$user) {
            return redirect(url('bm-login/lostpassword'))->with('error', 'Liên kết không hợp lệ hoặc đã được sử dụng.');
        }

        // Kiểm tra hạn sử dụng
        $expire = $user->getMeta('reset_token_expire');
        if (!$expire) {
            return redirect(url('bm-login/lostpassword'))->with('error', 'Liên kết không hợp lệ.');
        }

        if (Carbon::parse($expire)->lt(now())) {
            return redirect(url('bm-login/lostpassword'))->with('error', 'Liên kết đã hết hạn.');
        }

        // Đặt lại mật khẩu
        $user->user_pass = bcrypt($request->reset_pwd);
        $user->save();

        // Xóa token sau khi đặt lại
        $user->deleteMeta('reset_token');
        $user->deleteMeta('reset_token_expire');

        // Đổi mật khẩu xong thì các thiết bị đang đăng nhập phải đăng nhập lại
        BmAuth::revokeSessions($user);

        return redirect(url('bm-login/reset-password'))->with('status', 'sent');
    }
}