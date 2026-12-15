<?php
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use BmAdmin\Modules\User\Models\BmUser;
use BmAdmin\Core\Services\ZaloService;
use BmAdmin\Core\Services\BmAuth;

class PageLogin
{
    protected $zalo;

    function __construct()
    {
        $enabled = (int) get_option('zalo_login_enabled') === 1;

        if ($enabled) {
            $this->zalo = new ZaloService();
        }

        $this->registerHooks();
    }
    
    protected function registerHooks()
    {
        add_action('page_style_page-templates/login', [$this, "pageLoginStyle"]);
        add_action('page_script_page-templates/login', [$this, "pageLoginScript"]);
        add_action('bm_content_page_login', [$this, "contentPageLogin"]);
        add_action('bm_ajax_login-google', [$this, "onLoginGoogle"]);
    }

    function pageLoginStyle() {
        bm_enqueue_style('login', get_template_directory_uri() . '/html/dist/css/pages/login-form.min.css', true);
    }

    function pageLoginScript() {
        bm_enqueue_script('register-js', get_template_directory_uri() . '/html/dist/js/pages/register-form.min.js', true);
        bm_enqueue_script('login-js', get_template_directory_uri() . '/html/dist/js/pages/login-form.min.js', true);
    }

    function contentPageLogin($id)
    {
        $data = \BmAdmin\Modules\Page\Models\PageModel::findOrFail($id)->toArray();
        $dataACF = get_fields($id) ?: [];
        $data = array_merge($data, $dataACF);

        $userId = session('user_id');
        $linkLogin    = get_page_link(get_page_id_by_template('page-templates/login'));
        $linkAccount  = get_page_link(get_page_id_by_template('page-templates/my-account'));
        $data['linkRegister']      = get_page_link(get_page_id_by_template('page-templates/register'));
        $data['linkForgotPassword'] = get_page_link(get_page_id_by_template('page-templates/forgot-password'));

        // ✅ Tự động đăng nhập nếu có cookie bm_remember
        if (!$userId && isset($_COOKIE['bm_remember'])) {
            $cookieData = json_decode(base64_decode($_COOKIE['bm_remember']), true);

            if (!empty($cookieData['id']) && !empty($cookieData['token'])) {
                $user = BmUser::find($cookieData['id']);
                if ($user) {
                    $hashed = hash('sha256', $cookieData['token']);
                    if (!empty($user->remember_token) && hash_equals($user->remember_token, $hashed)) {                        
                        // ✅ Cookie hợp lệ → đăng nhập
                        return $this->loginUser($user, $linkAccount);
                    }
                }
            }
        }

        // Nếu đã đăng nhập thì về trang tài khoản
        if ($userId) bm_redirect($linkAccount);

        // ✅ Xử lý login theo provider
        $provider = request()->query('provider');
        if (request()->isMethod('post') && $provider === 'google') return $this->onLoginGoogle();
        if ($provider === 'zalo') {
            return (request()->query('sub') === 'callback')
                ? $this->handleZaloCallback()
                : $this->onLoginZalo();
        }

        // ✅ Xử lý đăng nhập POST
        if (request()->isMethod('post')) {
            $username = request()->input('username');
            $userpass = request()->input('password');
            $remember = request()->input('remember-me');

            // ✅ Kiểm tra captcha
            if (session('show_recaptcha') && !google_recaptcha_verify()) {
                session()->flash('bm_old', request()->except(['_token']));
                bm_flash('error', 'Vui lòng xác minh bạn không phải là robot!');
                bm_redirect(request()->url());
            }

            $user = BmUser::where(function ($query) use ($username) {
                $query->where('user_login', $username)
                      ->orWhere('user_email', $username);
            })->first();

            if (!$user || !Hash::check($userpass, $user->user_pass)) {
                session()->flash('bm_old', request()->except(['_token']));
                bm_flash('error', 'Sai thông tin đăng nhập.');
                session()->put('show_recaptcha', true); // <-- Thêm dòng này
                bm_redirect($linkLogin);
            }

            return $this->loginUser($user, $linkAccount, false, $remember);
        }
        
        get_template_part('template-parts/my-account/login/content', ['data' => $data]);
    }

    function onLoginGoogle()
    {        
        try {
            // Login Mode Redirect
            // 1. Nếu có credential (JWT) thì decode ra thông tin user
            if (request()->filled('credential')) {
                $parts = explode('.', request()->credential);
                if (count($parts) === 3) {
                    $payload = json_decode(base64_decode(strtr($parts[1], '-_', '+/')), true);
                    if ($payload) {
                        request()->merge([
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

            // 2. Validate dữ liệu
            $validator = Validator::make(request()->all(), [
                'id'    => 'required|string',
                'email' => 'required|email',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Dữ liệu không hợp lệ.'
                ]);
            }

            // 3. Tìm user theo google_id hoặc email
            $user = BmUser::where('google_id', request()->id)->first();
            if (!$user) {
                $existingUser = BmUser::where('user_email', request()->email)->first();
                
                if ($existingUser) {
                    // Nếu email đã tồn tại, cập nhật google_id
                    $existingUser->google_id = request()->id;
                    $existingUser->save();
                    $user = $existingUser;
                } else {
                    $pageLoginID = get_page_id_by_template('page-templates/login');
                    $linkLogin = $pageLoginID ? get_page_link($pageLoginID) : '/';
                    
                    // ❌ Không cho phép tự tạo tài khoản mới ở đây (chỉ liên kết tài khoản sẵn có)                    
                    if (request()->ajax() || request()->expectsJson() || request()->wantsJson()) {
                        return response()->json([
                            'success' => false,
                            'redirect' => $linkLogin,
                            'message' => 'Tài khoản Google của bạn chưa được liên kết với tài khoản nào. Vui lòng đăng ký trước.'
                        ]);
                    }
                   
                    bm_flash('error', 'Tài khoản Google của bạn chưa được liên kết với tài khoản nào. Vui lòng đăng ký trước.');
                    bm_redirect($linkLogin);
                }
            }

            $user->google_id = request()->id;
            $user->last_login = now();
            $user->save();

            $pageAccountID = get_page_id_by_template('page-templates/my-account');
            $linkAccount = $pageAccountID ? get_page_link($pageAccountID) : '/';

            if (request()->ajax() || request()->expectsJson() || request()->wantsJson()) {
                return $this->loginUser($user, $linkAccount, true, true); // Thêm return ở đây
            }

            return $this->loginUser($user, $linkAccount, false, true); // Thêm return ở đây

        } catch (\Throwable $e) {
            \Log::error('Google login error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi đăng nhập Google.'
            ]);
        }
    }

    // Đăng nhập bằng zalo khi có zalo_id
    // Bắt đầu login bằng Zalo
    function onLoginZalo()
    {
        if (!$this->zalo) {
            return; // hoặc báo lỗi
        }

        $pageID = get_page_id_by_template('page-templates/login');
        $linkLogin = $pageID ? get_page_link($pageID) : '';

        $url = $this->zalo->getAuthUrl($linkLogin.'?provider=zalo&sub=callback');
        bm_redirect($url);
    }

    // Xử lý callback
    function handleZaloCallback()
    {
        if (!$this->zalo) {
            bm_flash('error', 'Zalo login chưa được bật.');
            return;
        }

        $code = request()->query('code');
        $state = request()->query('state');
        $pageID = get_page_id_by_template('page-templates/login');
        $linkLogin = $pageID ? get_page_link($pageID) : '';

        if (!$code || $state !== session('zalo_state')) {
            bm_flash('error', 'Xác thực không hợp lệ.');
            bm_redirect($linkLogin);
        }

        $tokenData = $this->zalo->getAccessToken($code);
        $accessToken = $tokenData['access_token'] ?? null;

        if (!$accessToken) {
            bm_flash('error', 'Không lấy được access token từ Zalo.');
            bm_redirect($linkLogin);
        }

        $userInfo = $this->zalo->getUserInfo($accessToken);

        if (!isset($userInfo['id'])) {
            bm_flash('error', 'Không lấy được thông tin người dùng từ Zalo.');
            bm_redirect($linkLogin);
        }

        // ✅ Luồng login: tìm user bằng zalo_id
        $user = BmUser::where('zalo_id', $userInfo['id'])->first();

        if (!$user) {
            bm_flash('error', 'Tài khoản Zalo chưa liên kết.');
            bm_redirect($linkLogin);
        }

        // 5. Cập nhật thông tin người dùng
        $user->last_login = now();
        $user->save();

        $linkAccount = get_page_link(get_page_id_by_template('page-templates/my-account')) ?: '/';
        return $this->loginUser($user, $linkAccount, false, true);
    }

    /* =========================================================
     *  HELPER FUNCTIONS
     * ========================================================= */
    protected function loginUser($user, $redirect, $isJson = false, $remember = false)
    {
        BmAuth::login($user, $remember);

        // Đồng bộ cart & thiết bị
        bm_cart()->syncSessionToDb();
        
        if ($isJson) {
            return response()->json(['success' => true, 'redirect' => $redirect, 'message' => 'Đăng nhập thành công.']);
        }

        session()->forget('show_recaptcha');

        bm_redirect($redirect);
    }
}

new PageLogin;
