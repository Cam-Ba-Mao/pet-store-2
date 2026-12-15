<?php 
namespace BmContent\Plugins\BmOptimize\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use BmAdmin\Modules\Post\Models\PostModel;

class Client {
    public static function init() {            
        if(get_option('bm_optimaze_minify_enable')) {
            add_filter('frontend_html_output', [self::class, 'minifyHtml'], 20);
        }
            
        add_filter('bm_global_middlewares', [self::class, 'add_middleware_cache']);
        add_action('bm_admin_bar', [self::class, 'clear_cache']);

        // 1. Đăng ký Webp nếu được bật
        if (get_option('bm_optimaze_enable_webp')) {
            add_filter('the_content', [self::class, 'convertImagesToWebp'], 10);
        }
    }

    /**
     * Tìm tất cả thẻ <img> trong bài viết và thay thế bằng kết quả từ responsiveImage()
     */
    public static function convertImagesToWebp($content) {
        if (empty($content)) {
            return $content;
        }

        // Tìm tất cả các thẻ <img> có trong nội dung
        return preg_replace_callback('/<img\s+([^>]+)>/i', function ($matches) {
            $imgTag = $matches[0];
            $attributes = $matches[1];

            // Trích xuất src
            preg_match('/src=["\']([^"\']+)["\']/i', $attributes, $srcMatch);
            $src = $srcMatch[1] ?? '';

            if (empty($src)) {
                return $imgTag;
            }

            // Trích xuất alt và class gốc
            preg_match('/alt=["\']([^"\']*)["\']/i', $attributes, $altMatch);
            preg_match('/class=["\']([^"\']*)["\']/i', $attributes, $classMatch);

            $alt = $altMatch[1] ?? '';
            $originalClass = $classMatch[1] ?? '';

            // Nối thêm class nhận biết (ví dụ: bm-webp-converted) vào class gốc
            $customClass = trim($originalClass . ' bm-webp-converted');

            // Gọi hàm responsiveImage
            $newImgHtml = responsiveImage($src, [
                'alt'   => $alt,
                'class' => $customClass,
                'webp'  => true,
                'sizes'      => [400, 600, 800, 1200], // Các mốc độ rộng ảnh cần resize
                'sizes_attr' => '(max-width: 768px) 100vw, 800px', // Thuộc tính sizes cho HTML
            ]);

            return $newImgHtml ?: $imgTag;
        }, $content);
    }

    /**
     * Tự động tính toán & CẬP NHẬT TRỰC TIẾP attribute width, height 
     * cho thẻ <img> trong cột content của bảng bm_posts theo từng Batch/Offset.
     * 
     * @param int $limit Số lượng bài viết xử lý trong một đợt (Batch)
     * @param int $offset Vị trí bắt đầu lấy dữ liệu
     * @return array [total_processed, updated_count, total_posts]
     */
    public static function updatePostsImageDimensions($limit = 10, $offset = 0) {
        $maxWidth = (int) (get_option('bm_optimaze_max_width') ?: 932);

        // Tổng số bài viết trong CSDL
        $totalPosts = PostModel::query()->count();

        // Lấy danh sách bài viết theo Limit và Offset
        $posts = PostModel::query()
            ->select(['id', 'content'])
            ->orderBy('id', 'asc')
            ->skip($offset)
            ->take($limit)
            ->get();

        $updatedCount = 0;

        foreach ($posts as $post) {
            if (empty($post->content)) {
                continue;
            }

            $hasChanged = false;

            // Xử lý tất cả thẻ <img> trong nội dung content
            $newContent = preg_replace_callback('/<img\b([^>]*)>/i', function ($matches) use ($maxWidth, &$hasChanged) {
                $attributes = $matches[1];

                // 1. Lấy thuộc tính src
                if (!preg_match('/\bsrc\s*=\s*["\']([^"\']+)["\']/i', $attributes, $srcMatch)) {
                    return $matches[0];
                }

                $src = $srcMatch[1];

                // 2. Chuyển URL/Đường dẫn thành đường dẫn file thực tế trên máy chủ
                $uploadsBaseUrl = upload_url(''); // https://domain.com/uploads
                $relativePath = str_replace([$uploadsBaseUrl, url('/uploads'), '/uploads/'], '', $src);
                $relativePath = ltrim($relativePath, '/');

                $imagePath = upload_path($relativePath);

                // Kiểm tra file ảnh có tồn tại trên máy chủ hay không
                if (!file_exists($imagePath)) {
                    return $matches[0];
                }

                // 3. Lấy kích thước ảnh thực tế
                $imageSize = @getimagesize($imagePath);
                if (!$imageSize) {
                    return $matches[0];
                }

                $width  = $imageSize[0];
                $height = $imageSize[1];

                // 4. Tính lại tỷ lệ theo $maxWidth
                if ($width > $maxWidth) {
                    $newWidth  = $maxWidth;
                    $newHeight = round($height * ($maxWidth / $width));
                } else {
                    $newWidth  = $width;
                    $newHeight = $height;
                }

                // 5. Kiểm tra width & height cũ đã đúng chưa
                preg_match('/\bwidth\s*=\s*["\']?(\d+)["\']?/i', $attributes, $oldWidthMatch);
                preg_match('/\bheight\s*=\s*["\']?(\d+)["\']?/i', $attributes, $oldHeightMatch);

                $oldWidth  = $oldWidthMatch[1] ?? null;
                $oldHeight = $oldHeightMatch[1] ?? null;

                if ((int)$oldWidth === (int)$newWidth && (int)$oldHeight === (int)$newHeight) {
                    return $matches[0];
                }

                // Đánh dấu nội dung đã thay đổi
                $hasChanged = true;

                // 6. Xóa attribute width & height cũ (nếu có)
                $attributes = preg_replace('/\s+width\s*=\s*["\']?\d+(?:\.\d+)?["\']?/i', '', $attributes);
                $attributes = preg_replace('/\s+height\s*=\s*["\']?\d+(?:\.\d+)?["\']?/i', '', $attributes);

                // 7. Gán width & height mới
                $attributes .= ' width="' . $newWidth . '" height="' . $newHeight . '"';

                return '<img' . $attributes . '>';
            }, $post->content);

            // 8. Lưu lại trực tiếp vào bảng bm_posts nếu có thay đổi
            if ($hasChanged && $newContent !== $post->content) {
                DB::table('bm_posts')
                    ->where('id', $post->id)
                    ->update(['content' => $newContent]);

                $updatedCount++;
            }
        }

        return [
            'total_processed' => $posts->count(),
            'updated_count'   => $updatedCount,
            'total_posts'     => $totalPosts
        ];
    }

    public static function clear_cache() {
        if (!is_admin()) {
            $enable = get_option('bm_optimaze_cache_enable');

            if ((int) $enable === 1) {
                // 1. URL xóa cache trang hiện tại (truyền thêm query param 'url')
                $currentPageUrl = request()->fullUrl();
                $clearCurrentPageUrl = route('admin.system.clear_cache', ['url' => $currentPageUrl]);

                // 2. URL xóa toàn bộ cache (truyền query param 'type' = 'all')
                $clearAllCacheUrl = route('admin.system.clear_cache', ['type' => 'all']); 
                
                echo '<li>
                        <a href="javascript:void(0)" title="Xóa bộ nhớ tạm">
                            <svg height="16" id="svg4316" version="1.1" viewBox="0 0 16 16" width="16" xmlns="http://www.w3.org/2000/svg" xmlns:cc="http://creativecommons.org/ns#" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#" xmlns:svg="http://www.w3.org/2000/svg"><defs id="defs4318"></defs><metadata id="metadata4321"><rdf:rdf><cc:work rdf:about=""><dc:format>image/svg+xml</dc:format><dc:type rdf:resource="http://purl.org/dc/dcmitype/StillImage"></dc:type><dc:title></dc:title></cc:work></rdf:rdf></metadata><g id="layer1"><path class="st17" d="m 10.768809,6.7616051 0,0 c -0.01688,-0.016878 -0.02531,-0.042181 -0.03374,-0.067499 -0.0084,-0.00839 -0.0084,-0.016878 -0.01688,-0.033743 C 9.9926112,5.1923366 8.2208557,4.5848781 6.7443912,5.2935797 5.6729005,5.8082328 5.0570043,6.8881613 5.065442,8.0018365 4.4579822,7.3100076 3.6986584,6.7953545 2.8549642,6.4916253 3.2683743,5.0657831 4.255496,3.8171166 5.6897746,3.1252878 8.3642832,1.8344368 11.570319,2.9396744 12.886481,5.5888726 13.451755,6.7278596 14.649801,7.3521921 15.847846,7.234075 15.763482,6.33976 15.518805,5.4370086 15.105396,4.5764404 13.215521,0.6870134 8.5330226,-0.94131627 4.6435943,0.94012179 2.323437,2.0622334 0.80478814,4.1799044 0.35763132,6.5338098 2.4162438,6.424129 4.4326717,7.5040574 5.4366662,9.4361167 l 0.00839,0 c 0.7593192,1.3752203 2.4720178,1.9404953 3.906296,1.2486673 1.0461798,-0.506218 1.6536408,-1.5355238 1.6789508,-2.6154512 0.582148,0.7087018 1.333035,1.2486668 2.159856,1.5777064 -0.438721,1.3583478 -1.400533,2.5479548 -2.792627,3.2144788 -2.5901387,1.248658 -5.6780574,0.253104 -7.0617151,-2.227357 l 0,0 C 2.7621048,9.4529894 1.5134383,8.8202191 0.28164592,8.9720844 0.38288765,9.7989046 0.61912331,10.617287 0.9987852,11.401922 c 1.8814368,3.897864 6.563937,5.526198 10.4618008,3.64476 2.244226,-1.088369 3.737562,-3.104796 4.235342,-5.3743323 -1.999554,0.042181 -3.948486,-1.0293063 -4.92717,-2.9107433 z" id="path57" style="fill:#ffffff"></path></g></svg>
                            <span class="title">BM Optimize</span>
                        </a>
                        <ul class="dropdown-menu" style="display: none;">
                            <li>
                                <a href="' . e($clearCurrentPageUrl) . '">Xóa Cache Trang này</a>
                            </li>
                            <li>
                                <a href="' . e($clearAllCacheUrl) . '">Xóa Cache Tất cả</a>
                            </li>
                        </ul>
                    </li>';
            }
        }
    }

    public static function minifyHtml(string $html): string
    {
        // Bỏ khoảng trắng giữa các tag
        $html = preg_replace('/>\s+</', '><', $html);

        // Bỏ comment HTML (trừ IE conditional)
        $html = preg_replace('/<!--(?!\[if).*?-->/', '', $html);

        return $html;
    }

    public static function add_middleware_cache($middlewares)
    {
        if (!get_option('bm_optimaze_cache_enable')) {
            return $middlewares;
        }

        // Đưa Cache Middleware lên ĐẦU DÂN
        array_unshift($middlewares, \BmContent\Plugins\BmOptimize\Middleware\BmPageCache::class);
        return $middlewares;
    }
}