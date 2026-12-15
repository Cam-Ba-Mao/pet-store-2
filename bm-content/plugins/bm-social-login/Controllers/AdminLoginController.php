<?php
namespace BmContent\Plugins\BmSocialLogin\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use BmAdmin\Modules\User\Models\BmUser;
use BmContent\Plugins\BmSocialLogin\Services\ZaloService;
use BmAdmin\Core\Services\BmAuth;

class AdminLoginController extends BaseController
{
    protected $zalo;

    public function __construct()
    {
        $enabled = (int) get_option('bm_sl_zalo_login_enabled') === 1;
        if ($enabled) {
            try {
                $this->zalo = new ZaloService();
            } catch (\Exception $e) {
                $this->zalo = null; 
            }
        }
    }

    /**
     * Xử lý Đăng nhập Google
     */
    public function onLoginGoogle(Request $request)
    {        
        try {
            if ($request->filled('credential')) {
                $parts = explode('.', $request->credential);
                if (count($parts) === 3) {
                    $payload = json_decode(base64_decode(strtr($parts[1], '-_', '+/')), true);
                    if ($payload) {
                        $request->merge([
                            'id'         => $payload['sub'] ?? null,
                            'email'      => $payload['email'] ?? null,
                            'login'      => $payload['email'] ?? null,
                            'first_name' => $payload['given_name'] ?? '',
                            'last_name'  => $payload['family_name'] ?? '',
                            'avatar'     => $payload['picture'] ?? '',
                        ]);
                    }
                }
            }

            $validator = Validator::make($request->all(), [
                'id'    => 'required|string',
                'email' => 'required|email',
            ]);

            if ($validator->fails()) {
                return Response::json([
                    'success' => false,
                    'message' => 'Dữ liệu không hợp lệ.'
                ]);
            }

            $user = BmUser::where('google_id', $request->id)->first();
            if (!$user) {
                $existingUser = BmUser::where('user_email', $request->email)->first();
                if ($existingUser) {
                    $existingUser->google_id = $request->id;
                    $existingUser->save();
                    $user = $existingUser;
                } else {
                    $errorMessage = 'Tài khoản không tồn tại trong hệ thống. Vui lòng liên hệ quản trị viên để được hỗ trợ.';

                    // Nếu là gọi qua AJAX từ Frontend thì mới trả về JSON
                    if ($request->expectsJson() || $request->ajax()) {
                        return Response::json([
                            'success' => false,
                            'message' => $errorMessage
                        ]);
                    }

                    // Nếu trình duyệt Redirect thẳng thì quay về trang Login kèm thông báo lỗi cho bm_admin_notice()
                    return redirect(url('bm-login'))->with('error', $errorMessage);
                }
            }

            $maintenancePass = get_option('protect_pass');
            if (!$maintenancePass) {
                $maintenancePass = str_random(8);
                update_option('protect_pass', $maintenancePass);
            }

            return $this->completeLogin($user, 'loginGoogle', $request->expectsJson() || $request->ajax(), true);

        } catch (ValidationException $e) {
            return Response::json([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        } catch (\Exception $e) {
            return Response::json([
                'success' => false,
                'message' => 'Đã xảy ra lỗi trong quá trình đăng nhập: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Redirect sang hệ thống Zalo
     */
    public function redirectToZalo()
    {
        if (!$this->zalo) {
            return redirect(url('bm-login'))->with('error', 'Chức năng đăng nhập Zalo chưa được cấu hình.');
        }

        $url = $this->zalo->getAuthUrl(url('bm-login/zalo/callback'));
        return redirect()->away($url);
    }

    /**
     * Nhận callback từ Zalo
     */
    public function handleZaloCallback(Request $request)
    {
        if (!$this->zalo) {
            return redirect(url('bm-login'))->with('error', 'Chức năng đăng nhập Zalo chưa được cấu hình.');
        }
        
        $code = $request->query('code');
        $state = $request->query('state');

        if (!$code || $state !== session('zalo_state')) {
            return redirect(url('bm-login'))->with('error', 'Xác thực không hợp lệ.');
        }

        $tokenData = $this->zalo->getAccessToken($code);
        $accessToken = $tokenData['access_token'] ?? null;

        if (!$accessToken) {
            return redirect(url('bm-login'))->with('error', 'Không lấy được access token từ Zalo.');
        }

        $userInfo = $this->zalo->getUserInfo($accessToken);

        if (!isset($userInfo['id'])) {
            return redirect(url('bm-login'))->with('error', 'Không lấy được thông tin người dùng từ Zalo.');
        }

        $user = BmUser::where('zalo_id', $userInfo['id'])->first();

        if (!$user) {
            return redirect(url('bm-login'))->with('error', 'Tài khoản Zalo chưa liên kết.');
        }

        return $this->completeLogin($user, 'loginZalo', false, true);
    }

    /**
     * Hàm helper hoàn tất đăng nhập (Tương tự như Core kế thừa)
     */
    protected function completeLogin($user, $action = 'login', $isAjax = false, $remember = false)
    {
        BmAuth::login($user, $remember);

        if (function_exists('bm_cart')) {
            bm_cart()->syncSessionToDb();
        }

        // Gọi hàm log hành động nếu core có hỗ trợ toàn cục, 
        // hoặc thay thế bằng phương thức log riêng của hệ thống bạn.
        log_admin_action($action, $user->id);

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