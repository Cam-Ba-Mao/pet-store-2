<?php
namespace BmContent\Plugins\BmSocialLogin\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Routing\Controller;
use BmContent\Plugins\BmSocialLogin\Services\ZaloService;
use BmAdmin\Core\Services\BmAuth;

class ZaloController extends Controller
{
    /** Bắt đầu liên kết Zalo với tài khoản đang đăng nhập. Kết quả do AdminLoginController::handleZaloCallback() xử lý */
    public function redirectToZaloConnectLink()
    {
        // Chỉ quay về một trong hai trang có nút liên kết
        $accountId = get_page_id_by_template('page-templates/my-account');
        $back = str_contains((string) url()->previous(), '/bm-admin/profile')
            ? (string) admin_url('profile')
            : (($accountId ? get_page_link($accountId) : '') ?: url('/'));

        if (!BmAuth::check()) {
            return redirect(url('bm-login'))->with('error', 'Vui lòng đăng nhập trước khi liên kết Zalo.');
        }
        if (!ZaloService::enabled()) {
            return redirect($back)->with('error', 'Chức năng đăng nhập Zalo chưa được cấu hình.');
        }

        return redirect()->away((new ZaloService())->getAuthUrl('connect', $back));
    }
}
