<?php
use BmAdmin\Modules\User\Models\BmUser;
use BmAdmin\Modules\User\Models\BmUserMeta;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PageForgotPassword
{
    function __construct()
    {
        $this->index();
    }

    function index()
    {
        add_action('page_style_page-templates/forgot-password', [$this, "pageForgotPasswordStyle"]);
        add_action('page_script_page-templates/forgot-password', [$this, "pageForgotPasswordScript"]);
        add_action('bm_content_page_forgot-password', [$this, "contentPageForgotPassword"]);
    }

    function pageForgotPasswordStyle()
    {
        bm_enqueue_style('forgot', get_template_directory_uri() . '/html/dist/css/pages/login-form.min.css', true);
    }

    function pageForgotPasswordScript()
    {
        bm_enqueue_script('forgot', get_template_directory_uri() . '/html/dist/js/pages/register-form.min.js', true);
    }

    function contentPageForgotPassword($id)
    {
        $action = request()->query('action');

        if ($action === 'reset') {
            $this->showResetForm();
            return;
        }

        if (request()->isMethod('post')) {
            $this->handleForgotPassword();
            return;
        }

        get_template_part('template-parts/my-account/forgot-password/content');
    }

    /**
     * Gửi email reset mật khẩu
     */
    private function handleForgotPassword()
    {
        $email = trim(request()->input('email'));

        // ✅ Kiểm tra captcha
        if (!google_recaptcha_verify()) {
            bm_flash('error', 'Vui lòng xác minh bạn không phải là robot!');
            bm_redirect(request()->url());
        }

        // Kiểm tra email tồn tại
        $user = BmUser::where('user_email', $email)->first();
        if (!$user) {
            bm_flash('error', 'Không tìm thấy người dùng với email này!');
            bm_redirect(request()->url());
        }

        // Tạo token reset
        $token = sha1(Str::random(40));
        update_user_meta($user->id, 'reset_password_token', $token);
        update_user_meta($user->id, 'reset_password_expire', now()->addHours(1)->timestamp); // hết hạn 1 giờ

        // Gửi email reset
        $resetUrl = request()->url() . "?action=reset&token={$token}";
        sendEmailUsingTemplate('forgot_password', $user->user_email, [
            'fullname' => $user->display_name,
            'reset_url' => $resetUrl,
        ]);

        bm_flash('success', 'Liên kết đặt lại mật khẩu đã được gửi tới email của bạn.');
        bm_redirect(request()->url());
    }

    /**
     * Hiển thị form đặt lại mật khẩu
     */
    private function showResetForm()
    {
        $token = request()->query('token');
        if (request()->isMethod('post')) {
            $this->handleResetPassword($token);
            return;
        }

        // Kiểm tra token hợp lệ
        $meta = BmUserMeta::where('meta_key', 'reset_password_token')
            ->where('meta_value', $token)
            ->first();

        if (!$meta) {
            bm_flash('error', 'Liên kết không hợp lệ hoặc đã hết hạn!');
            bm_redirect(request()->url());
        }

        $user = BmUser::find($meta->user_id);
        if (!$user) {
            bm_flash('error', 'Người dùng không tồn tại!');
            bm_redirect(request()->url());
        }

        // Hiển thị form
        echo '
        <section class="bm-guest-login">
            <div class="container">
                <div class="bm-guest-login__title">Đặt lại mật khẩu</div>
                <form class="bm-frontend-form" action="?action=reset&token=' . $token . '" method="POST">
                    <input type="hidden" name="_token" value="' . csrf_token() . '">
                    <div class="bm-field-container">
                        <div class="bm-field">
                            <label class="bm-field-label" for="password">Mật khẩu mới<span class="bm-required-label">*</span></label>
                            <input class="bm-form-control" type="password" name="password" required>
                        </div>
                        <div class="bm-field">
                            <label class="bm-field-label" for="password_confirmation">Xác nhận mật khẩu<span class="bm-required-label">*</span></label>
                            <input class="bm-form-control" type="password" name="password_confirmation" required>
                        </div>
                    </div>
                    <div class="bm-submit-container">
                        <button class="bm-submit" type="submit">Đặt lại mật khẩu</button>
                    </div>
                </form>
            </div>
        </section>';
    }

    /**
     * Cập nhật mật khẩu mới
     */
    private function handleResetPassword($token)
    {
        $password = trim(request()->input('password'));
        $passwordConfirmation = trim(request()->input('password_confirmation'));

        if ($password !== $passwordConfirmation) {
            bm_flash('error', 'Mật khẩu xác nhận không khớp!');
            bm_redirect(request()->fullUrl());
        }

        $meta = BmUserMeta::where('meta_key', 'reset_password_token')
            ->where('meta_value', $token)
            ->first();

        if (!$meta) {
            bm_flash('error', 'Token không hợp lệ hoặc đã hết hạn!');
            bm_redirect(request()->url());
        }

        $user = BmUser::find($meta->user_id);
        if (!$user) {
            bm_flash('error', 'Người dùng không tồn tại!');
            bm_redirect(request()->url());
        }

        // Kiểm tra thời gian hết hạn
        $expire = get_user_meta($user->id, 'reset_password_expire');
        if ($expire && time() > (int) $expire) {
            bm_flash('error', 'Liên kết đặt lại mật khẩu đã hết hạn!');
            bm_redirect(request()->url());
        }

        // Cập nhật mật khẩu mới
        $user->user_pass = Hash::make($password);
        $user->save();

        // Xóa token
        BmUserMeta::where('user_id', $user->id)
            ->whereIn('meta_key', ['reset_password_token', 'reset_password_expire'])
            ->delete();

        bm_flash('success', 'Mật khẩu của bạn đã được cập nhật! Vui lòng đăng nhập.');
        bm_redirect(url('/dang-nhap'));
    }
}

new PageForgotPassword;
