<?php
namespace BmContent\Plugins\Bm2FA\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Response;

use BmAdmin\Core\Controllers\BaseController;
use BmAdmin\Modules\User\Models\BmUser;
use BmContent\Plugins\Bm2FA\Models\OtpModel;
use BmContent\Plugins\Bm2FA\Services\OtpService;
use BmAdmin\Core\Services\BmAuth; 

class OtpController extends BaseController
{
    public function index()
    {
        // 1. Nếu hệ thống tắt OTP toàn cục -> Cho vào Admin luôn
        if ((int) get_option('otp_enabled', 1) === 0) {
            session()->put('otp_verified', true);
            return redirect(admin_url());
        }

        // 2. Nếu ĐÃ XÁC THỰC OTP rồi -> Đẩy vào thẳng Admin Dashboard
        if (session('otp_verified') === true) {
            return redirect(admin_url());
        }

        $user = BmAuth::user(); 

        // 3. KIỂM TRA LUỒNG: 
        // Bỏ check 'otp_flow_active' ở đây hoặc giữ nó mà KHÔNG ĐƯỢC FORGET ở hàm index
        if (!$user || !session('otp_flow_active')) {
            BmAuth::logout();
            session()->forget(['otp_verified', 'otp_flow_active']);
            
            return redirect(url('bm-login'))->with('error', 'Phiên làm việc không hợp lệ hoặc đã bị hủy. Vui lòng đăng nhập lại.');
        }

        // ❌ BỎ DÒNG NÀY (Không forget ở đây để user có thể nhập sai/gửi lại mã thoải mái):
        // session()->forget('otp_flow_active');

        $userEmail = $user?->user_email;
        $otp = null;
        if ($userEmail) {
            $otp = OtpModel::where('identifier', $userEmail)
                ->latest()
                ->first();
        }
        
        $remainingSeconds = 0;
        if ($otp && now()->lt($otp->expires_at)) {
            $now = now()->startOfSecond();
            $remainingSeconds = $now->diffInSeconds($otp->expires_at->startOfSecond());
            $remainingSeconds = (int)($remainingSeconds);
        }

        return view('bm-2fa::otp.index', [
            'remainingSeconds' => $remainingSeconds,
        ]);
    }

    public function checkOtp(Request $request)
    {
        if ((int) get_option('otp_enabled', 1) === 0) {
            session()->put('otp_verified', true);
            return redirect(admin_url());
        }

        $request->validate([
            'otp'   => 'required|array',
            'otp.*' => 'required|numeric',
        ]);

        // Gộp mảng ['1','2','3','4','5','6'] thành chuỗi "123456"
        $otpValue = is_array($request->otp) ? implode('', $request->otp) : $request->otp;

        $user = BmAuth::user(); 
        if (!$user) {
            return redirect(url('bm-login'))->with('error', 'Phiên đăng nhập không hợp lệ.');
        }
            
        $record = OtpModel::where('identifier', $user->user_email)
                        ->where('type', 'email')
                        ->where('otp', $otpValue)
                        ->first();

        if (!$record || now()->gte($record->expires_at)) {
            return back()->with('error', 'Mã OTP đã hết hạn hoặc không đúng. Vui lòng thử lại.');
        }

        session()->put('otp_verified', true);
        session()->forget('otp_flow_active');
        $record->delete(); 

        return redirect(admin_url());
    }

    public function resend(Request $request)
    {
        // 🔥 THÊM: Nếu hệ thống đã TẮT OTP, chặn không cho gửi lại mã qua API Ajax
        if ((int) get_option('otp_enabled', 1) === 0) {
            return Response::json(['success' => false, 'message' => 'Tính năng xác thực OTP hiện đang tắt.'], 403);
        }

        $user = BmAuth::user(); 

        if (!$user) {
            return Response::json(['success' => false, 'message' => 'Phiên đã hết hạn, vui lòng đăng nhập lại.'], 401);
        }

        OtpService::sendOtp($user, 'email-otp-resend', true);

        return Response::json(['success' => true, 'message' => 'Mã OTP đã được gửi lại.']);
    }
}