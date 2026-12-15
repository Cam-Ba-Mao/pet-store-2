<?php
namespace BmContent\Plugins\BmToc\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;

class Client {
    public static function init() {            
        // 1. Móc hàm insert_toc_to_content vào filter 'the_content'
        // Độ ưu tiên (priority) là 5 để gán ID và chèn ToC trước khi các filter khác chạy
        add_filter('the_content', [self::class, 'insert_toc_to_content'], 5);
        add_shortcode('bm_toc', [self::class, 'shortcode_toc']);
    }

    /**
     * Hàm Filter chính nhận $content từ bm_the_content()
     */
    public static function insert_toc_to_content($content) {
        if (empty($content)) {
            return $content;
        }

        // 1. Kiểm tra Post Type có được phép hiển thị không (bm_toc_posttypes)
        $allowedPostTypes = (array) get_option('bm_toc_posttypes', []);

        // 🔴 NẾU MẢNG RỖNG -> ẨN TOC LUÔN
        if (empty($allowedPostTypes)) {
            return $content;
        }

        // Xác định post_type hiện tại bằng helper is_single() và is_page()
        $currentPostType = null;
        if (function_exists('is_single') && is_single()) {
            $currentPostType = 'post';
        } elseif (function_exists('is_page') && is_page()) {
            $currentPostType = 'page';
        }

        // Nếu không xác định được post_type hoặc $currentPostType không nằm trong các key được phép
        if (!$currentPostType || !in_array($currentPostType, $allowedPostTypes)) {
            return $content; // Không thuộc Post Type được bật -> Trả về bài viết gốc
        }

        // 2. Gán ID cho Headings TRƯỚC (Để shortcode [bm_toc] vẫn hoạt động nếu dùng thủ công)
        if (function_exists('settingHeadingID')) {
            $content = settingHeadingID($content);
        }

        // 3. Kiểm tra thuộc tính bật/tắt ToC của riêng Bài viết/Trang này
        $objectId = function_exists('get_queried_object_id') ? get_queried_object_id() : null;

        if ($objectId) {
            $isEnabled = is_page() 
                ? get_page_meta($objectId, 'bm_toc_enable_post', true) 
                : get_post_meta($objectId, 'bm_toc_enable_post', true);

            // Nếu đã lưu và cố tình TẮT (giá trị bằng 0 hoặc '0') -> Không hiển thị ToC
            if ($isEnabled !== null && $isEnabled !== '' && (int) $isEnabled === 0) {
                return $content;
            }
        }

        // 4. Nếu bài viết đã chèn Shortcode [bm_toc] rồi thì trả về content (vì shortcode sẽ tự render)
        if (str_contains($content, '[bm_toc]')) {
            return $content;
        }

        // 5. Kiểm tra điều kiện số lượng Headings tối thiểu (bm_toc_start)
        $headings = function_exists('getHeadings') ? getHeadings($content) : [];
        $minHeadings = (int) get_option('bm_toc_start', 2);
        
        if (count($headings) < $minHeadings) {
            return $content; // Không đủ số lượng tiêu đề tối thiểu -> Không hiển thị ToC
        }

        // Lấy HTML ToC
        $tocHtml = getToc($content);
        if (empty($tocHtml)) {
            return $content;
        }

        $renderedToc = view('bm-toc::frontend._toc', ['toc' => $tocHtml])->render();
        $position = get_option('bm_toc_position', 'top');

        switch ($position) {
            case 'bottom':
                return $content . $renderedToc;
            case 'before_first_heading':
                if (preg_match('/<h2/i', $content)) {
                    return preg_replace('/<h2/i', $renderedToc . '<h2', $content, 1);
                }
                return $renderedToc . $content;
            case 'after_first_heading':
                if (preg_match('/<\/h2>/i', $content)) {
                    return preg_replace('/<\/h2>/i', '</h2>' . $renderedToc, $content, 1);
                }
                return $renderedToc . $content;
            case 'top':
            default:
                return $renderedToc . $content;
        }
    }

    public static function shortcode_toc() {
        // Lấy thông tin post hiện tại trong scope hiển thị
        $post = function_exists('get_post') ? get_post() : null;

        if (!$post || empty($post->content)) {
            return '';
        }

        // Tự động gán ID cho heading và tạo HTML cho ToC
        $contentWithIDs = settingHeadingID($post->content);
        $toc = getToc($contentWithIDs);

        if (empty($toc)) {
            return '';
        }

        // Trả về giao diện ToC (Truyền $toc vào View nếu cần)
        return view('bm-toc::frontend._toc', compact('toc'))->render();
    }
}