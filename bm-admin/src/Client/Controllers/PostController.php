<?php
namespace BmAdmin\Client\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Client\Controllers\BaseController;
use Illuminate\Http\Request;
use BmAdmin\Modules\Post\Models\PostModel;

class PostController extends BaseController
{
    function __construct() {
        parent::__construct();
    }

    public function show($slug, $fullSlug = null)
    {
        // 1. Lấy bài viết kèm categories
        $query = PostModel::with('categories', 'author')->where('slug', $slug);

        if (request()->has('preview') && session()->has('user_id')) {
            // Cho phép xem mọi trạng thái nếu có preview và đăng nhập
        } else {
            // Chỉ lấy bài viết đã publish
            $query->where('status', 'publish');
        }

        $post = $query->first();

        if (!$post) {
            abort(404);
        }

        $currentRouteLang = app()->getLocale();
        $isValidLang = apply_filters('validate_object_language', true, $post->id, 'post', $currentRouteLang);

        if (!$isValidLang) {
            abort(404);
        }

        // 2. ÉP KHỚP CẤU TRÚC ĐƯỜNG DẪN TRONG ADMIN
        $structure = get_option('permalink_structure', '/%postname%/');

        if (str_contains($structure, '%category%')) {
            
            // Lấy danh sách slug danh mục của bài viết
            $postCategorySlugs = $post->categories->pluck('slug')->toArray();

            // 🔥 NẾU BÀI VIẾT CÓ DANH MỤC: Bắt buộc URL phải đúng phân cấp /danh-muc/bai-viet
            if (!empty($postCategorySlugs)) {
                if (!$fullSlug || !str_contains($fullSlug, '/')) {
                    abort(404);
                }

                $segments = explode('/', trim($fullSlug, '/'));
                array_pop($segments);
                $categorySlugInUrl = end($segments);

                if (!in_array($categorySlugInUrl, $postCategorySlugs)) {
                    abort(404);
                }

                if ($currentCategory = $post->categories->where('slug', $categorySlugInUrl)->first()) {
                    config(['current_category_id' => $currentCategory->id]);
                }
            } 
            // 🔥 NẾU BÀI VIẾT KHÔNG CÓ DANH MỤC MÀ TRUY CẬP CÓ DẤU / KHÔNG ĐÚNG -> CHẶN 404
            else {
                if ($fullSlug && str_contains($fullSlug, '/')) {
                    abort(404);
                }
            }
        }

        $prev_post = null;
        $next_post = null;

        if (function_exists('get_translation')) {
            // ==========================================
            // TRƯỜNG HỢP 1: CÓ PLUGIN LANG (LỌC THEO LANG)
            // ==========================================
            
            // 1. Tìm bản dịch của bài viết hiện tại để xác định nhóm (translation_group)
            $currentTranslation = get_translation($post->id, 'post');
            
            if ($currentTranslation) {
                $currentLang = $currentTranslation->lang; // Hoặc dùng app()->getLocale() tùy hệ thống của bạn

                // Lấy ID bài viết TIẾP THEO có CÙNG NGÔN NGỮ
                $nextPostId = \DB::table('bm_translations')
                    ->where('object_type', 'post')
                    ->where('lang', $currentLang)
                    ->where('object_id', '>', $post->id)
                    ->orderBy('object_id', 'asc')
                    ->value('object_id');

                // Lấy ID bài viết TRƯỚC ĐÓ có CÙNG NGÔN NGỮ
                $prevPostId = \DB::table('bm_translations')
                    ->where('object_type', 'post')
                    ->where('lang', $currentLang)
                    ->where('object_id', '<', $post->id)
                    ->orderBy('object_id', 'desc')
                    ->value('object_id');

                // Map ID tìm được thành Model Post tương ứng
                $next_post = $nextPostId ? PostModel::find($nextPostId) : null;
                $prev_post = $prevPostId ? PostModel::find($prevPostId) : null;
            }
        }

        // ==========================================
        // TRƯỜNG HỢP 2: KHÔNG CÓ PLUGIN (FALLBACK LẤY HẾT)
        // ==========================================
        // Nếu không tìm thấy $next_post/$prev_post ở trên (hoặc do không có plugin)
        if (!$next_post) {
            $next_post = PostModel::where('id', '>', $post->id)
                ->orderBy('id', 'asc')
                ->first();
        }

        if (!$prev_post) {
            $prev_post = PostModel::where('id', '<', $post->id)
                ->orderBy('id', 'desc')
                ->first();
        }

        $post->next_post = $next_post;
        $post->prev_post = $prev_post;
        
        // 🔑 KIỂM TRA MẬT KHẨU POST
        $isPasswordRequired = post_password_required($post, 'post');
        
        $this->data = $post;

        // Đường dẫn template single
        $templatePath = get_template_directory(). "/single.php";

        if (!file_exists($templatePath)) {
            abort(500, 'Missing single post template');
        }

        // Single post config
        config([
            'is_single' => true,
            'current_post_id' => $post->id,
            'queried_object' => $post,
        ]);
        config(['is_singular_'.$this->type => true]);

        // 🔟 Render View
        $response = $this->render_php_view($templatePath, [
            'post' => $post,
        ]);

        // NẾU BÀI VIẾT ĐANG KHÓA: Đóng dấu No-Cache vào Response để BmPageCache bỏ qua
        if ($isPasswordRequired) {
            $response->headers->set('X-BM-No-Cache', '1');
        }

        return $response;
    }
}
