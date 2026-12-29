<?php
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use BmAdmin\Modules\User\Models\BmUser;
use BmAdmin\Core\Services\BmAuth;

class PageLogin
{
    function __construct()
    {
        $this->registerHooks();
    }
    
    protected function registerHooks()
    {
        add_action('page_style_page-templates/login', [$this, "pageLoginStyle"]);
        add_action('page_script_page-templates/login', [$this, "pageLoginScript"]);
        add_action('bm_content_page_login', [$this, "contentPageLogin"]);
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
                if ($user && $user->user_status !== 'suspended') {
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

    /* =========================================================
     *  HELPER FUNCTIONS
     * ========================================================= */
    protected function loginUser($user, $redirect, $isJson = false, $remember = false)
    {
        // Tài khoản bị khóa thì không đăng nhập được bằng bất kỳ cách nào
        if ($user->user_status === 'suspended') {
            if ($isJson) {
                return response()->json(['success' => false, 'message' => 'Tài khoản của bạn đã bị khóa.']);
            }

            $pageLoginID = get_page_id_by_template('page-templates/login');
            bm_flash('error', 'Tài khoản của bạn đã bị khóa.');
            bm_redirect($pageLoginID ? get_page_link($pageLoginID) : '/');
        }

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
