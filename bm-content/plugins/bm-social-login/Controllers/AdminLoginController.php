<?php
namespace BmContent\Plugins\BmSocialLogin\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Response;
use BmAdmin\Modules\User\Models\BmUser;
use BmContent\Plugins\BmSocialLogin\Services\ZaloService;
use BmAdmin\Core\Services\BmAuth;
use BmAdmin\Core\Services\GoogleLogin;
use DomainException;

class AdminLoginController extends BaseController
{
    /**
     * Xử lý Đăng nhập Google. Trang đăng nhập của khách gọi với ?from=site
     */
    public function onLoginGoogle(Request $request)
    {        
        $isAjax = $request->expectsJson() || $request->ajax();
        $fromSite = $request->query('from') === 'site';

        try {
            if ((int) get_option('bm_sl_google_login_enabled') !== 1) {
                throw new DomainException('Đăng nhập bằng Google đang tắt.');
            }

            $user = GoogleLogin::user($request, get_option('bm_sl_google_client_id'));

            return $this->completeLogin($user, 'loginGoogle', $isAjax, true, $fromSite ? $this->sitePage('my-account') : null);
        } catch (DomainException $e) {
            $message = $e->getMessage();
        } catch (\Throwable $e) {
            report($e);
            $message = 'Đã xảy ra lỗi khi đăng nhập bằng Google.';
        }

        return $isAjax
            ? Response::json(['success' => false, 'message' => $message])
            : redirect($fromSite ? $this->sitePage('login') : url('bm-login'))->with('error', $message);
    }

    /**
     * Redirect sang hệ thống Zalo. Trang đăng nhập của khách gọi với ?from=site
     */
    public function redirectToZalo(Request $request)
    {
        $flow = $request->query('from') === 'site' ? 'site' : 'admin';
        if (!ZaloService::enabled()) {
            return $this->zaloError($flow, 'Chức năng đăng nhập Zalo chưa được cấu hình.');
        }

        return redirect()->away((new ZaloService())->getAuthUrl($flow));
    }

    /**
     * Nhận callback từ Zalo, dùng chung cho đăng nhập và liên kết tài khoản
     */
    public function handleZaloCallback(Request $request)
    {
        $flow = session('zalo_flow', 'admin');
        $state = $request->query('state');
        $code = $request->query('code');

        if (!$state || $state !== session()->pull('zalo_state') || !$code || !is_string($code)) {
            return $this->zaloError($flow, 'Bạn chưa cho phép đăng nhập Zalo hoặc phiên đã hết hạn. Vui lòng thử lại.');
        }
        if (!ZaloService::enabled()) {
            return $this->zaloError($flow, 'Chức năng đăng nhập Zalo chưa được cấu hình.');
        }

        try {
            $zalo = new ZaloService();
            $token = $zalo->getAccessToken($code);
            $info = empty($token['access_token']) ? $token : $zalo->getUserInfo($token['access_token']);
        } catch (\Throwable $e) {
            report($e);
            return $this->zaloError($flow, 'Không kết nối được với Zalo. Vui lòng thử lại.');
        }

        if (empty($info['id'])) {
            // Zalo báo lỗi bằng nội dung trả về, mã HTTP vẫn là 200
            Log::error('Zalo login error', array_intersect_key((array) $info, array_flip(['error', 'error_name', 'error_description', 'error_reason', 'message'])));
            return $this->zaloError($flow, 'Không lấy được thông tin người dùng từ Zalo.');
        }

        $owner = BmUser::where('zalo_id', (string) $info['id'])->first();

        if ($flow === 'connect') {
            $user = BmAuth::user();
            if (!$user) {
                return $this->zaloError($flow, 'Vui lòng đăng nhập trước khi liên kết Zalo.');
            }
            if ($owner && $owner->id !== $user->id) {
                return $this->zaloError($flow, 'Tài khoản Zalo này đã liên kết với một tài khoản khác.');
            }

            $user->zalo_id = (string) $info['id'];
            $user->save();

            return redirect($this->zaloBack($flow))->with('success', 'Liên kết Zalo thành công.');
        }

        if (!$owner) {
            return $this->zaloError($flow, 'Tài khoản Zalo này chưa liên kết. Vui lòng đăng nhập bằng mật khẩu, rồi bấm Liên kết Zalo trong trang tài khoản.');
        }
        if ($owner->user_status === 'suspended') {
            return $this->zaloError($flow, 'Tài khoản của bạn đã bị khóa.');
        }

        return $this->completeLogin($owner, 'loginZalo', false, true, $flow === 'site' ? $this->sitePage('my-account') : null);
    }

    protected function zaloError(string $flow, string $message)
    {
        return redirect($this->zaloBack($flow))->with('error', $message);
    }

    /** Trang hiện kết quả của từng luồng */
    protected function zaloBack(string $flow): string
    {
        return match ($flow) {
            'site' => $this->sitePage('login'),
            'connect' => session()->pull('zalo_back') ?: $this->sitePage('my-account'),
            default => url('bm-login'),
        };
    }

    protected function sitePage(string $template): string
    {
        $id = get_page_id_by_template('page-templates/' . $template);

        return ($id ? get_page_link($id) : '') ?: url('/');
    }

    /**
     * Hàm helper hoàn tất đăng nhập (Tương tự như Core kế thừa)
     */
    protected function completeLogin($user, $action = 'login', $isAjax = false, $remember = false, $siteUrl = null)
    {
        BmAuth::login($user, $remember);

        if (function_exists('bm_cart')) {
            bm_cart()->syncSessionToDb();
        }

        // Gọi hàm log hành động nếu core có hỗ trợ toàn cục, 
        // hoặc thay thế bằng phương thức log riêng của hệ thống bạn.
        if (!$siteUrl) {
            log_admin_action($action, $user->id);
        }

        // Khách đăng nhập từ giao diện thì không qua bước OTP của trang quản trị.
        // Người có quyền quản trị vẫn bị plugin OTP chặn khi mở bm-admin
        if ($siteUrl) {
            return $isAjax
                ? Response::json(['success' => true, 'redirect' => $siteUrl, 'message' => 'Đăng nhập thành công.'])
                : redirect($siteUrl)->with('success', 'Đăng nhập thành công');
        }

        if ($isAjax) {
            $defaultResponse = Response::json([
                'success'  => true,
                'redirect' => admin_url(),
                'message'  => 'Đăng nhập thành công.'
            ]);
        } else {
            $defaultResponse = redirect(admin_url())->with('success', 'Đăng nhập thành công');
        }

        if (function_exists('apply_filters')) {
            return apply_filters('bm_after_login_response', $defaultResponse, $user, $isAjax);
        }

        return $defaultResponse;
    }
}