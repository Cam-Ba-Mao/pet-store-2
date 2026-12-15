<?php
namespace BmContent\Plugins\BmSocialLogin\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Routing\Controller;
use Illuminate\Http\Request;
use BmAdmin\Modules\User\Models\BmUser;
use BmContent\Plugins\BmSocialLogin\Services\ZaloService;
use BmAdmin\Core\Services\BmAuth;

class ZaloController extends Controller
{
    protected $zalo;

    public function __construct(ZaloService $zalo)
    {
        $this->zalo = $zalo;
    }

    public function redirectToZaloConnectLink()
    {
        // Lưu lại URL gốc mà người dùng đang ở
        session(['zalo_redirect_from' => url()->previous()]); // hoặc $request->headers->get('referer')
        $url = $this->zalo->getAuthUrl(url('/zalo-connect/callback'));
        return redirect()->away($url);
    }

    public function handleZaloConnectCallback(Request $request)
    {
        $redirectFrom = session('zalo_redirect_from');
        session()->forget('zalo_redirect_from'); // clear sau khi dùng
        // Kiểm tra nếu đang ở trang profile
        $pageAccountID = get_page_id_by_template('page-templates/my-account');
        $linkAccount = $pageAccountID ? get_page_link($pageAccountID) : '';
        $code = $request->query('code');
        $state = $request->query('state');

        if (!$code || $state !== session('zalo_state')) {
            if (str_contains($redirectFrom, '/bm-admin/profile')) {
                return redirect(admin_url('profile'))->with('error', 'Xác thực không hợp lệ.');
            } 
            if (str_contains($redirectFrom, $linkAccount)) {
                bm_flash('error', 'Xác thực không hợp lệ.');
                bm_redirect($linkAccount);
            }
        }

        $accessTokenData = $this->zalo->getAccessToken($code);
        $accessToken = $accessTokenData['access_token'] ?? null;

        if (!$accessToken) {
            if (str_contains($redirectFrom, '/bm-admin/profile')) {
                return redirect(admin_url('profile'))->with('error', 'Không lấy được access token từ Zalo');
            } 
            if (str_contains($redirectFrom, $linkAccount)) {
                bm_flash('error', 'Không lấy được access token từ Zalo.');
                bm_redirect($linkAccount);
            }
        }

        $userInfo = $this->zalo->getUserInfo($accessToken);

        if (!$userInfo) {
            if (str_contains($redirectFrom, '/bm-admin/profile')) {
                return redirect(admin_url('profile'))->with('error', 'Không lấy được thông tin từ Zalo');
            } 
            if (str_contains($redirectFrom, $linkAccount)) {
                bm_flash('error', 'Không lấy được thông tin từ Zalo.');
                bm_redirect($linkAccount);
            }
        }

        // Gán zalo_id vào user đang đăng nhập
        $user = BmAuth::user();
        if (!$user) {
            if (str_contains($redirectFrom, '/bm-admin/profile')) {
                return redirect(admin_url('profile'))->with('error', 'Không xác định được người dùng.');
            } 
            if (str_contains($redirectFrom, $linkAccount)) {
                bm_flash('error', 'Không xác định được người dùng.');
                bm_redirect($linkAccount);
            }
        }

        $user->zalo_id = $userInfo['id'] ?? null;
        $user->save();
        
        if (str_contains($redirectFrom, '/bm-admin/profile')) {
            return redirect(admin_url('profile'))->with('success', 'Liên kết Zalo thành công.');
        } 
        if (str_contains($redirectFrom, $linkAccount)) {
            bm_flash('success', 'Liên kết Zalo thành công.');
            bm_redirect($linkAccount);
        }
    }
}
