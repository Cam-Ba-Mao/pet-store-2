<?php 
namespace BmContent\Plugins\BMHFCM\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\DB;

class Client {
    public static function init() {            
        self::bm_insert_header_footer_frontend_hooks();

        // 🎯 Đăng ký hook hiển thị Script riêng từng Post/Page ngoài Client
        add_action('bm_head', [self::class, 'render_single_meta_script']);
    }

    public static function bm_insert_header_footer_frontend_hooks() {
        // 1. Lấy tất cả snippet đang hoạt động
        // Sử dụng get() vì chúng ta cần lặp qua toàn bộ danh sách để đăng ký hook
        $snippets = DB::table('bm_hfcm_scripts')
            ->where('status', 'active')
            ->get();

        if ($snippets->isEmpty()) {
            return;
        }

        // 2. Lặp qua từng snippet và gắn vào hook tương ứng
        foreach ($snippets as $snippet) {
            
            // Xác định tên hook dựa trên giá trị của cột location
            $hook_name = '';
            switch ($snippet->location) {
                case 'header':
                    $hook_name = 'bm_head';
                    break;
                case 'body':
                    $hook_name = 'bm_body_open';
                    break;
                case 'footer':
                    $hook_name = 'bm_footer';
                    break;
                case 'footer_copyright_after':
                    // Đặt snippet nằm trong thanh copyright (Rất hợp với DMCA badge)
                    $hook_name = 'bm_footer_copyright_after';
                    break;
            }

            // 3. Nếu tìm thấy hook phù hợp, tiến hành add_action
            if (!empty($hook_name)) {
                // Sử dụng closure để truyền nội dung snippet vào hook
                add_action($hook_name, function() use ($snippet) {
                    echo "\n<!-- HFCM Plugin -->\n";
                    echo "<!-- Snippet: {$snippet->name} -->\n";
                    echo $snippet->snippet . "\n";
                });
            }
        }
    }

    public static function render_single_meta_script() {
        // 1. Kiểm tra xem có đang ở trang chi tiết Post/Page hay không
        // Giả sử hệ thống sử dụng config 'is_single' hoặc 'current_post_id' / 'current_page_id'
        
        $script = null;

        // Nếu là Post
        if (config('is_single') && $postId = config('current_post_id')) {
            $script = get_post_meta($postId, 'snippet', true);
        }

        // Nếu là Page (dùng helper get_current_page() trong code của bạn)
        if (config('is_page') && $pageId = config('current_page_id')) {
            $script = get_page_meta($pageId, 'snippet', true);
        }

        // 2. Nếu tìm thấy script custom riêng thì in ra HTML Client
        if (!empty($script)) {
            echo "<!-- HFCM Plugin -->";
            echo "\n<!-- Single Custom Post/Page Script -->\n";
            echo $script . "\n";
        }
    }
}