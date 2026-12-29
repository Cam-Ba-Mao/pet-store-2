<?php
namespace BmAdmin\Client\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Client\Controllers\BaseController;
use Illuminate\Http\Request;
use BmAdmin\Modules\Page\Models\PageModel;
use Illuminate\Support\Facades\DB;

class PageController extends BaseController
{
    public $template;

    function __construct()
    {
        parent::__construct();
    }

    public function show($slug)
    {
        // 1️⃣ Lấy page theo slug hiện tại
        $page = PageModel::where('slug', $slug)->first();

        // 4️⃣ Trang chưa xuất bản chỉ người sửa được trang đó mới xem thử được
        if ($page && request()->has('preview') && \BmAdmin\Core\Services\PostPolicy::canEdit('page', $page)) {
            // Bỏ qua kiểm tra trạng thái
        } else {
            // Chỉ lấy bài publish
            if (!$page || $page->status !== 'publish') {
                abort(404);
            }
        }

        // 5️⃣ Nếu không tìm thấy trang thì load 404
        if (!$page) {
            $page = PageModel::where('slug', '404-not-found')->first();

            if (!$page) {
                abort(404);
            }
        }

        $currentRouteLang = app()->getLocale();
        $isValidLang = apply_filters('validate_object_language', true, $page->id, 'page', $currentRouteLang);

        if (!$isValidLang) {
            abort(404);
        }

        if (get_option('page_on_front') == $page->id) {
            config(['is_front_page' => true]);
        }

        // 8️⃣ Chọn template
        $template = $page->template ?: 'default';
        $templatePath = get_template_directory() . "{$template}.php";

        // Cho phép plugin (như woocommerce) ghi đè đường dẫn file template
        $templatePath = apply_filters('bm_page_template_path', $templatePath, $template, $page);

        if (!file_exists($templatePath)) {
            $templatePath = get_template_directory() . "page.php";
        }

        // 🔑 KIỂM TRA MẬT KHẨU PAGE
        $isPasswordRequired = post_password_required($page, 'page');
        if ($isPasswordRequired) {
            // Nếu bị khóa, ép chuyển sang dùng file page.php mặc định
            $templatePath = get_template_directory() . "/page.php";
        } elseif (!file_exists($templatePath)) {
            $templatePath = get_template_directory() . "/page.php";
        }

        // 7️⃣ Cấu hình runtime flags
        config([
            'is_page'               => true,
            'current_page_id'       => $page->id,
            'current_page_template' => $template,
            'queried_object'        => $page,
        ]);
        config(['is_singular_' . $this->type => true]);

        $this->data = $page;
        $this->template = $template;

        // 🔔 Kích hoạt hook enqueue assets trước khi render view (trước bm_head)
        if (function_exists('do_action')) {
            do_action('bm_enqueue_scripts');
        }

        $data = $page->toArray();

        // 🔟 Render View
        $response = $this->render_php_view($templatePath, $data);

        // NẾU BÀI VIẾT ĐANG KHÓA: Đóng dấu No-Cache vào Response để BmPageCache bỏ qua
        if ($isPasswordRequired) {
            $response->headers->set('X-BM-No-Cache', '1');
        }

        return $response;
    }
}
