<?php
use BmAdmin\Modules\User\Models\BmUser;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PageRegister
{
    function __construct()
    {
        $this->index();
    }

    function index()
    {
        add_action('page_style_page-templates/register', [$this, "pageRegisterStyle"]);
        add_action('page_script_page-templates/register', [$this, "pageRegisterScript"]);
        add_action('bm_content_page_register', [$this, "contentPageRegister"]);
    }

    function pageRegisterStyle() {
        bm_enqueue_style('pikaday', petstore_dist('css/pikaday.css'), true);
        bm_enqueue_style('register', petstore_dist('css/pages/login-form.min.css'), true);
    }

    function pageRegisterScript($id) {
        bm_enqueue_script('pikaday-js', petstore_dist('js/pikaday.js'), true);
        bm_enqueue_script('register-js', petstore_dist('js/pages/register-form.min.js'), true);
    }

    function contentPageRegister($id)
    {
        $data = \BmAdmin\Modules\Page\Models\PageModel::findOrFail($id)->toArray() ?? [];

        $action = request()->query('action');

        if ($action === 'confirm') {
            $this->confirmEmail(request());
            return;
        }

        if (request()->isMethod('post')) {
            $username = trim(request()->input('username'));
            $fullname = trim(request()->input('fullname'));
            $email = trim(request()->input('email'));
            $gender = request()->input('gender');
            $phone = request()->input('phonenumber');
            $birthday = request()->input('birthday');

            // ✅ Kiểm tra captcha
            if (function_exists('google_recaptcha_verify') && !google_recaptcha_verify()) {
                session()->flash('bm_old', request()->except(['_token']));
                bm_flash('error', 'Vui lòng xác minh bạn không phải là robot!');
                bm_redirect(request()->url());
            }

            // Kiểm tra trùng username / email
            if (BmUser::where('user_login', $username)->exists()) {
                session()->flash('bm_old', request()->except(['_token']));
                bm_flash('error', 'Tên đăng nhập đã tồn tại!');
                bm_redirect(request()->url());
            }
            if (BmUser::where('user_email', $email)->exists()) {
                session()->flash('bm_old', request()->except(['_token']));
                bm_flash('error', 'Email đã tồn tại!');
                bm_redirect(request()->url());
            }

            // Tạo user tạm
            $user = BmUser::create([
                'user_login'      => $username,
                'display_name'    => $fullname,
                'user_email'      => $email,
                'phone'      => $phone,
                'role_key'        => 'subscriber',
                'user_pass'       => '', // Sẽ tạo sau khi xác nhận
                'user_status'     => 'suspend',  // Chưa kích hoạt
                'user_registered' => now(),
            ]);

            // Lưu meta bổ sung
            update_user_meta($user->id, 'gender', $gender);
            update_user_meta($user->id, 'birthday', $birthday);

            // Tạo token xác minh email
            $token = sha1(Str::random(40));
            update_user_meta($user->id, 'register_token', $token);

            // Gửi mail xác nhận
            $confirmUrl = request()->url() . "?action=confirm&token={$token}";
            sendEmailUsingTemplate('register_confirm', $email, [
                'fullname' => $fullname,
                'confirm_url' => $confirmUrl,
            ]);

            bm_flash('success', 'Vui lòng kiểm tra email để xác nhận đăng ký.');
            bm_redirect(request()->url());
        }

        get_template_part('template-parts/my-account/register/content', ['data' => $data]);
    }

    function confirmEmail($request)
    {
        $token = $request->query('token');
        if (!$token) {
            bm_flash('error', 'Liên kết không hợp lệ!');
            bm_redirect(request()->url());
        }

        $userMeta = \BmAdmin\Modules\User\Models\BmUserMeta::where('meta_key', 'register_token')
            ->where('meta_value', $token)
            ->first();

        if (!$userMeta) {
            bm_flash('error', 'Liên kết xác minh không hợp lệ hoặc đã hết hạn!');
            bm_redirect(request()->url());
        }

        $user = BmUser::find($userMeta->user_id);
        if (!$user) {
            bm_flash('error', 'Không tìm thấy người dùng!');
            bm_redirect(request()->url());
        }

        // Sinh mật khẩu ngẫu nhiên
        $password = Str::random(10);
        $hashed = Hash::make($password);

        $user->user_pass = $hashed;
        $user->user_status = 'active';
        $user->save();

        // Xóa token
        \BmAdmin\Modules\User\Models\BmUserMeta::where('user_id', $user->id)
            ->where('meta_key', 'register_token')
            ->delete();

        // Gửi mail thông báo đăng ký thành công + mật khẩu
        sendEmailUsingTemplate('register_success', $user->user_email, [
            'fullname' => $user->display_name,
            'username' => $user->user_login,
            'password' => $password,
            'login_url' => petstore_login_url(),
        ]);

        bm_flash('success', 'Tài khoản đã được kích hoạt! Mật khẩu đã gửi vào email của bạn.');
        bm_redirect(petstore_login_url());
    }
}

new PageRegister;
