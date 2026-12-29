<?php
namespace BmAdmin\Modules\Options\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use BmAdmin\Modules\Options\Models\OptionsModel;
use BmAdmin\Modules\Options\Models\SmtpModel;
use BmAdmin\Modules\Page\Models\PageModel;
use BmAdmin\Modules\Post\Models\PostCategoryModel;
use BmAdmin\Modules\User\Models\BmUser;
use BmAdmin\Core\Services\BmAuth;
use Illuminate\Support\Facades\Cache;

class OptionsController extends BaseController
{
    public function index() {
        $logo = get_option('logo');
        $favicon = get_option('favicon');

        return view('options::general', [
            'options' => OptionsModel::all(),
            'logo' => $logo,
            'favicon' => $favicon,
        ]);
    }

    /**
     * Người không phải quản trị viên chỉ lưu được đúng các ô của trang đó, không ghi được option khác.
     * Plugin thêm ô vào trang cài đặt thì khai báo qua filter bm_allowed_options.
     */
    protected function onlyAllowed(array $settings, string $page, array $allowed): array
    {
        if (session('user_role') === 'administrator') {
            return $settings;
        }

        return array_intersect_key($settings, array_flip(apply_filters('bm_allowed_options', $allowed, $page)));
    }

    // Trong OptionsController
    public function general(Request $request)
    {
        $request->validate([
            'blogname' => 'required|max:191',
            'blogdescription' => 'nullable|max:191',
            'admin_email' => 'required|email',
            'users_can_register' => 'boolean',
            'default_role' => 'required|in:administrator,editor,author,contributor,subscriber',
            'logo' => 'nullable|string',
            'favicon' => 'nullable|string',
            'blog_public' => 'boolean',
            'protect_pass' => 'nullable|string|max:191',
            'maintenance' => 'boolean',
            'maintenance_pass' => 'nullable|string|max:191',
            'admin_editor' => 'sometimes|in:' . implode(',', array_keys(admin_editors())),
        ]);

        // Lưu các ô khác trước, vì phần đổi email bên dưới kết thúc sớm để chờ xác nhận
        foreach ($request->except(['_token', 'submitted', 'admin_email']) as $key => $value) {
            update_option($key, $value ?? ''); // Chuyển null thành chuỗi rỗng
        }

        if ($request->has('bm_lang_admin')) {
            session()->forget('admin_locale');
        }

        if ($request->has('admin_email')) {
            $newEmail = $request->input('admin_email');
            $currentEmail = get_option('admin_email');

            if ($newEmail !== $currentEmail) {
                $token = bin2hex(random_bytes(32));
                update_option('new_admin_email', $newEmail);
                update_option('new_admin_email_token', hash('sha256', $token), 'no');

                $confirmUrl = admin_url(TAXONOMY, 'confirmEmail', ['token' => $token]);

                $emailBody = "Bạn đã yêu cầu thay đổi địa chỉ email quản trị thành <strong>$newEmail</strong>.<br>
                            Nếu đây đúng là yêu cầu của bạn, vui lòng <a href='$confirmUrl'>nhấn vào đây để xác nhận</a>.";

                $result = send_email(
                    $newEmail,
                    "[" . get_option('blogname') . "] Xác nhận thay đổi email quản trị",
                    $emailBody
                );

                if ($result === true) {
                    return back()->with('success', 'Email xác nhận đã được gửi tới địa chỉ mới. Vui lòng kiểm tra hộp thư.');
                } else {
                    return back()->with('error', 'Không thể gửi email xác nhận: ' . $result);
                }
            }
        }

        $response = redirect()->back()->with('success', 'Cập nhật thành công!');

        // Nếu tắt bảo trì thì xóa cookie
        if ($request->maintenance == '0') {
            $response->withCookie(cookie()->forget('bm_maintenance'));
        }

        return $response;
    }

    public function confirmEmail(Request $request)
    {
        $newEmail = get_option('new_admin_email');
        $token = $request->query('token');

        $savedToken = (string) get_option('new_admin_email_token');

        if (!$newEmail || !$savedToken || !is_string($token) || !hash_equals($savedToken, hash('sha256', $token))) {
            return redirect()->back()->with('error', 'Liên kết không hợp lệ hoặc đã hết hạn.');
        }

        update_option('admin_email', $newEmail);
        delete_option('new_admin_email');
        delete_option('new_admin_email_token');

        return redirect()->back()->with('success', 'Đã xác nhận và cập nhật email quản trị thành công!');
    }

    public function cancelPendingEmail()
    {
        if (get_option('new_admin_email')) {
            delete_option('new_admin_email');
            delete_option('new_admin_email_token');
        }

        return redirect()->back()->with('success', 'Đã hủy yêu cầu thay đổi email quản trị.');
    }

    public function reading(Request $request)
    {
        $pages = PageModel::all(); // Lấy tất cả pages
        $showOnFront = get_option('show_on_front', 'posts'); // mặc định là posts
        $pageOnFront = get_option('page_on_front', null);

        if ($request->isMethod('post')) {
            $request->validate([
                'show_on_front' => 'required|in:posts,page',
                'page_on_front' => 'nullable|exists:bm_pages,id',
            ]);

            // Cập nhật show_on_front
            update_option('show_on_front', $request->show_on_front);

            // Cập nhật page_on_front
            if ($request->show_on_front === 'page') {
                if (empty($request->page_on_front)) {
                    return redirect()->back()
                        ->withErrors(['page_on_front' => 'Vui lòng chọn một trang để làm trang chủ.']);
                }
                update_option('page_on_front', $request->page_on_front);
            } else {
                // Nếu hiển thị bài viết mới nhất, xóa page_on_front
                update_option('page_on_front', '');
            }

            return redirect()->back()->with('success', 'Cập nhật thành công!');
        }

        return view('options::reading', compact('pages', 'showOnFront', 'pageOnFront'));
    }

    public function smtp(Request $request)
    {
        $smtp = SmtpModel::first();
        $user = BmAuth::user();

        if ($request->isMethod('post')) {
            $data = $request->only(['smtp_host', 'protocol', 'encryption', 'smtp_port', 'smtp_user', 'smtp_name']);

            // Trang không hiện mật khẩu đã lưu, nên ô để trống nghĩa là giữ mật khẩu cũ
            if ($request->filled('smtp_pass')) {
                $data['smtp_pass'] = $request->input('smtp_pass');
            }

            $smtp = SmtpModel::updateOrCreate(['id' => 1], $data);

            // Dùng cấu hình vừa lưu ngay, kể cả cho email thử bên dưới
            Cache::forget('bm_smtp_config');
            $smtp->applyToMailer();

            if ($request->has('testmail')) {          
                $result = send_email(
                    $request->smtp_test_to,
                    'Test gửi mail',
                    $request->smtp_test_mess
                );

                if ($result === true) {
                    return back()->with('success', 'Đã gửi thử email thành công!');
                } else {
                    return back()->with('error', 'Lỗi khi gửi email: ' . $result);
                }
            }

            return back()->with('success', 'Lưu cấu hình SMTP thành công!');
        }
       
        return view('options::smtp', compact('smtp', 'user'));
    }

    public function post(Request $request)
    {
        $category = PostCategoryModel::withCount('posts')->withCount('children')->get();
        $postsPerPage = get_option('posts_per_page', 2);
        $categoryBase = get_option('category_base', '');
        $postBase = get_option('post_slug', '');
        $folderUpload = get_option('folder_upload', 'none');
        $picNoPhoto = get_option('pic_nophoto');
        $fUpload = get_folder_upload();

        if ($request->isMethod('post')) {
            $settings = $request->input();
            // Loại bỏ các trường không cần thiết
            $settings = array_diff_key($settings, array('_token' => true, 'submitted' => true));
            
            // bướC SỬA LỖI: Kiểm tra nếu KHÔNG CÓ checkbox trong request thì gán nó bằng 0
            if (!isset($settings['strip_category_base_active'])) {
                $settings['strip_category_base_active'] = 0;
            }
            
            $settings = $this->onlyAllowed($settings, 'post', [
                'posts_per_page', 'n_related', 'folder_upload', 'category_default', 'category_base', 'post_slug',
                'strip_category_base_active', 'permalink_structure', 'pic_nophoto',
            ]);

            // Cập nhật các option
            foreach ($settings as $key => $value) {            
                update_option($key, $value);
            }

            return redirect()->back()->with('success', 'Cập nhật thành công!');
        }
        
        return view('options::post-setting', compact('postsPerPage', 'category', 'categoryBase', 'postBase', 'folderUpload', 'picNoPhoto', 'fUpload'));
    }

    public function comment(Request $request)
    {        
        if ($request->isMethod('post')) {
            $settings = $request->input();
            $settings = array_diff_key($settings, array('_token' => true, 'submitted' => true));

            // Ô không được tích thì trình duyệt không gửi lên, nên phải tự ghi 0
            $settings['comment_enabled'] = $settings['comment_enabled'] ?? 0;

            $settings = $this->onlyAllowed($settings, 'comment', [
                'comment_enabled', 'comment_per_page', 'avatar_width', 'avatar_height', 'avatar_type',
                'comment_send_email', 'avatar_qtv', 'comment_limit', 'blacklist_ips',
            ]);

            // Cập nhật các option
            foreach ($settings as $key => $value) {            
                update_option($key, $value);
            }

            return redirect()->back()->with('success', 'Cập nhật thành công!');
        }

        return view('options::comment');
    }
}