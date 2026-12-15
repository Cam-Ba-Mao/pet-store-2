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

        // $token = sha1(Str::random(40));
        $token = bin2hex(random_bytes(32)); // Tạo chuỗi 64 ký tự hex an toàn
        $user->setMeta('reset_token', $token);
        $user->setMeta('reset_token_expire', Carbon::now()->addMinutes(30));
        $user->save();

        $confirmUrl = url('bm-login/reset-password?token=' . $token);
        $blogName = get_option('blogname');

        $emailBody = "Một ai đó vừa yêu cầu đặt lại mật khẩu cho tài khoản sau:<br>
            Tên trang: {$blogName}<br>
            Tên người dùng: {$user->user_login}<br>
            Nếu điều này là một thao tác nhầm, chỉ cần bỏ qua email này.<br>
            Để thiết lập lại mật khẩu, truy cập vào <a href='{$confirmUrl}'>liên kết này</a>.";

        $result = send_email($user->user_email, "[$blogName] Thiết lập lại mật khẩu", $emailBody);

        if ($result === true) {
            // return back()->with('success', 'Email khôi phục mật khẩu đã được gửi. Vui lòng kiểm tra hộp thư.', ['status' => 'sent']);
            return redirect(url('bm-login/lostpassword'))->with('status', 'sent');
        } else {
            return back()->with('error', 'Không thể gửi email xác nhận: ' . $result);
        }
    }

    public function showResetForm(Request $request)
    {
        $status = session('status', 'form');

        if ($status === 'sent') {
            return view('lostpassword::reset-password', compact('status'));
        }
        
        $token = $request->get('token');
        $user = BmUser::whereHas('metas', function ($query) use ($token) {
            $query->where('meta_key', 'reset_token')->where('meta_value', $token);
        })->first();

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
            'reset_pwd' => 'required|min:6', // bạn nên thêm điều kiện độ dài
        ]);

        // Tìm user có token
        $user = BmUser::whereHas('metas', function ($query) use ($request) {
            $query->where('meta_key', 'reset_token')
                ->where('meta_value', $request->reset_token);
        })->first();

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

        return redirect(url('bm-login/reset-password'))->with('status', 'sent');
    }
}