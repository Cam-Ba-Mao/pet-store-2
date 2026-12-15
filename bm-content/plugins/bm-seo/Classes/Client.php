<?php
namespace BmContent\Plugins\BmSEO\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmContent\Plugins\BmSEO\Controllers\SitemapController;
use Illuminate\Support\Str;
use BmContent\Plugins\BmSEO\Models\SEOModel;
use BmContent\Plugins\BmSEO\Classes\SchemaBuilder;

class Client
{   
    public static function init() {
        add_action('init', [self::class, 'viewSiteMap']);

        // Lắng nghe điểm neo SEO từ Core phát ra
        add_action('bm_seo_meta', [self::class, 'renderSeoMetaTags']);
        add_filter('bm_title_tag', [self::class, 'renderTitleTag'], 10, 2);

        // 🔥 ĐĂNG KÝ FILTER GIÚP XỬ LÝ NOINDEX
        add_filter('bm_robots_meta', [self::class, 'handleRobotsNoIndex'], 10, 2);

        add_action('head_scripts', [self::class, 'addScriptClearCache301']);
    }

    public static function addScriptClearCache301() {
        // 1. Truy vấn các URL cũ của bản ghi 301 đang bị TẮT (is_active = 0)
        $disabled301Urls = \Illuminate\Support\Facades\DB::table('bm_redirects')
            ->where('status_code', 301)
            ->where('is_active', 0)
            ->pluck('old_url')
            ->toArray();

        // Nếu không có URL nào bị tắt thì không cần in script
        if (empty($disabled301Urls)) {
            return;
        }

        // Chuyển mảng PHP sang mảng JavaScript
        $jsonUrls = json_encode(array_values($disabled301Urls));

        echo <<<HTML
        <script>
            function clearCache301() {
                // Danh sách các slug URL cũ lấy tự động từ DB
                const urlsToClear = {$jsonUrls};

                // Chạy vòng lặp ép trình duyệt gọi ngầm để xóa cache
                urlsToClear.forEach(function(path) {
                    // Xử lý loại bỏ dấu / thừa ở đầu nếu có
                    const cleanPath = path.replace(/^\//, '');
                    const targetUrl = window.location.origin + '/' + cleanPath;

                    fetch(targetUrl, {
                        method: 'GET',
                        cache: 'reload',
                        mode: 'cors'
                    })
                    .then(() => {
                        console.log('Đã xoá cache 301 cho URL: ' + cleanPath);
                    })
                    .catch(err => console.log('Không gọi được tới server:', err));
                });
            }

            document.addEventListener("DOMContentLoaded", function() {
                clearCache301();
            });
        </script>
        HTML;
    }

    public static function handleRobotsNoIndex($robots, $context) {
        if (!$context || !$context->data || !self::check_seo_visibility()) {
            return $robots;
        }

        // 🎯 Truy vấn trực tiếp trạng thái từ bảng bm_seo_indexable của Plugin[cite: 5, 6]
        $seoIndexable = \Illuminate\Support\Facades\DB::table('bm_seo_indexable')
            ->where('object_id', $context->data->id)
            ->where('object_type', $context->type) // Dùng luôn type từ core truyền sang
            ->first();

        // Nếu bài viết/trang này được đánh dấu là noindex thì đè giá trị meta hệ thống
        if ($seoIndexable && $seoIndexable->is_robots_noindex == 1) {
            return 'noindex,nofollow';
        }

        return $robots;
    }

    public static function viewSiteMap() {
        $uri = request()->getRequestUri();
        
        // Đăng ký danh sách route sitemap chuẩn
        $sitemapRoutes = [
            '/sitemap.xml',
            '/page-sitemap.xml',
            '/post-sitemap.xml',
            '/category-sitemap.xml', // 🎯 Đăng ký thêm route category-sitemap
        ];

        // 🎯 [HOOK]: Cho phép plugin đăng ký thêm route sitemap (VD: /product-sitemap.xml)
        $sitemapRoutes = apply_filters('bm_sitemap_registered_routes', $sitemapRoutes);

        if (in_array($uri, $sitemapRoutes) || $uri === '/robots.txt' || $uri === '/llms.txt') {
            $controller = app(SitemapController::class);
            
            if ($uri === '/sitemap.xml') {
                $response = $controller->renderSitemapIndex();
            } elseif ($uri === '/robots.txt') {
                $response = $controller->renderRobots();
            } elseif ($uri === '/llms.txt') {
                $response = $controller->renderLLMS();
            } else {
                // Tách kiểu "category" từ "/category-sitemap.xml"
                $type = str_replace(['/', '-sitemap.xml'], '', $uri);
                $response = $controller->renderSubSitemap($type);
            }

            $response->send();
            exit;
        }
    }

    // 🟢 Plugin bây giờ CHỈ render đúng phần SEO Meta mà thôi
    public static function renderSeoMetaTags($context) {
        if (!self::check_seo_visibility()) return;

        $seo = self::getSeoData($context);
        extract($seo);

        if($context->type == 'search' && empty($metaDesc)) {
            $metaDesc = 'Tìm thấy các kết quả liên quan đến từ khóa: '. $context->search_query;
        }

        $canonical_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";

        echo "<!-- SEO meta -->\n";

        
        echo bm_meta_tag(['name' => 'title', 'content' => $seoTitle]);
        if(!empty($metaDesc)) { echo bm_meta_tag(['name' => 'description', 'content' => $metaDesc]); }
        echo bm_meta_tag(['name' => 'keywords', 'content' => '']);
        echo bm_meta_tag(['property' => 'og:url', 'content' => htmlspecialchars($canonical_url, ENT_QUOTES, 'UTF-8')]);
        echo bm_meta_tag(['property' => 'og:type', 'content' => 'website']);
        echo bm_meta_tag(['property' => 'og:site_name', 'content' => get_option('blogname')]);
        echo bm_meta_tag(['property' => 'og:title', 'content' => $seoTitle]);
        echo bm_meta_tag(['property' => 'og:locale', 'content' => frontend_html_locale()]);
        if(!empty($metaDesc)) { echo bm_meta_tag(['property' => 'og:description', 'content' => $metaDesc]); }

        // Cấu hình Og:Image
        $ogImage = url('images/default.jpg');
        if (!empty($context->data)) {
            if (is_object($context->data) && !empty($context->data->thumbnail)) {
                $ogImage = Str::startsWith($context->data->thumbnail, ['http://', 'https://']) ? $context->data->thumbnail : upload_url($context->data->thumbnail);
            } 
            if (is_array($context->data)) {
                $catThumb = $context->data['thumbnail'] ?? ($context->data['image'] ?? '');
                if (!empty($catThumb)) {
                    $ogImage = Str::startsWith($catThumb, ['http://', 'https://']) ? $catThumb : upload_url($catThumb);
                }
            }
        }

        echo bm_meta_tag(['property' => 'og:image', 'content' => $ogImage]);
        echo bm_meta_tag(['property' => 'og:url', 'content' => htmlspecialchars($canonical_url, ENT_QUOTES, 'UTF-8')]);
        echo '<link rel="canonical" href="' . htmlspecialchars($canonical_url, ENT_QUOTES, 'UTF-8') . '">' . "\n";

        // 🟢 BỔ SUNG: Render Schema JSON-LD
        echo "<!-- SEO Schema JSON-LD -->\n";
        echo SchemaBuilder::generate($context) . "\n";

        echo "<!-- SEO END -->\n";
    }

    // Xử lý bộ lọc tiêu đề trang (Title Tag)
    public static function renderTitleTag($title_tag, $context = null) {
        // Nếu không có context thì không can thiệp
        if (!$context || !self::check_seo_visibility()) {
            return $title_tag;
        }

        if ($context->type == 'search') {
            return 'Kết quả tìm kiếm cho: ' . $context->search_query . ' - ' . get_option('blogname');
        }

        // Lấy dữ liệu SEO từ DB
        $seo = self::getSeoData($context);

        // Trả về seoTitle (Đã được ưu tiên lấy từ $seoIndexable->seo_title nếu có)
        return !empty($seo['seoTitle']) ? $seo['seoTitle'] : $title_tag;
    }

    // Các hàm Logic hỗ trợ chuyển đổi dữ liệu SEO
    protected static function getSeoData($context)
    {
        // Gọi bảng cấu hình lưu trữ cấu trúc SEO trong DB của plugin
        $setting = \Illuminate\Support\Facades\DB::table('bm_seo_settings')->first();
        $sep = self::get_separator_character($setting->separator ?? 'sc-pipe');
        
        // Khởi tạo giá trị mặc định an toàn cho trang 404 hoặc không có data
        $seoTitle = '404 Not Found';
        $metaDesc = '';

        // 1. Chỉ xử lý truy vấn nếu context có dữ liệu đối tượng hợp lệ
        if (!empty($context->data) && is_object($context->data)) {
            // Giá trị mặc định lấy từ thuộc tính tiêu đề của đối tượng (hỗ trợ cả title hoặc name)
            $seoTitle = $context->data->title ?? ($context->data->name ?? '');
            $metaDesc = '';

            // 🎯 Đọc trực tiếp từ bảng phẳng bm_seo_indexable (giữ nguyên $context->type theo ý bạn)
            $seoIndexable = \Illuminate\Support\Facades\DB::table('bm_seo_indexable')
                ->where('object_id', $context->data->id ?? 0)
                ->where('object_type', $context->type)
                ->first();
        
            if ($seoIndexable) {
                $seoTitle = !empty($seoIndexable->seo_title) ? $seoIndexable->seo_title : $seoTitle;
                $metaDesc = $seoIndexable->meta_desc ?? '';
            }

            // Xử lý thêm Tiền tố / Hậu tố cho Title (Luôn chạy)
            if (!empty($setting->before_title_tag) && !empty($setting->before_title_tag_text)) {
                $seoTitle = $setting->before_title_tag_text . " $sep " . $seoTitle;
            }
            if (!empty($setting->after_title_tag) && !empty($setting->after_title_tag_text)) {
                $seoTitle = $seoTitle . " $sep " . $setting->after_title_tag_text;
            }

            // 🎯 FIX LỖI: Chỉ thêm tiền/hậu tố cho Meta Description NẾU nội dung mô tả không rỗng
            if (!empty($metaDesc)) {
                if (!empty($setting->before_metadesc_tag) && !empty($setting->before_metadesc_tag_text)) {
                    $metaDesc = $setting->before_metadesc_tag_text . " $sep " . $metaDesc;
                }
                if (!empty($setting->after_metadesc_tag) && !empty($setting->after_metadesc_tag_text)) {
                    $metaDesc = $metaDesc . " $sep " . $setting->after_metadesc_tag_text;
                }
            }
        } 
        // 2. Xử lý riêng biệt cho ngữ cảnh trang tìm kiếm để không dính lỗi cố truy cập data->title
        elseif (isset($context->type) && $context->type === 'search') {
            $seoTitle = 'Kết quả tìm kiếm cho: "' . ($context->search_query ?? '') . '"';
            $metaDesc = 'Tìm thấy các kết quả liên quan đến từ khóa: ' . ($context->search_query ?? '');
            
            // Trang search thường chỉ ăn theo hậu tố tên thương hiệu
            if (!empty($setting->after_title_tag) && !empty($setting->after_title_tag_text)) {
                $seoTitle = $seoTitle . " $sep " . $setting->after_title_tag_text;
            }
        }

        return compact('seoTitle', 'metaDesc', 'setting', 'sep');
    }

    protected static function get_separator_character($key)
    {
        return [
            'sc-dash' => '-',
            'sc-ndash' => '–',
            'sc-mdash' => '—',
            'sc-colon' => ':',
            'sc-middot' => '·',
            'sc-bull' => '•',
            'sc-star' => '*',
            'sc-smstar' => '⋆',
            'sc-pipe' => '|',
            'sc-tilde' => '~',
            'sc-laquo' => '«',
            'sc-raquo' => '»',
            'sc-lt' => '<',
            'sc-gt' => '>',
        ][$key] ?? '|';
    }

    protected static function check_seo_visibility(): bool
    {
        $setting = SEOModel::first();
        if (!$setting) return true;

        $currentUrl = request()->path(); // VD: 'tin-tuc/bai-viet-abc'

        // 1. BLACKLIST: Không hiển thị nếu trùng mẫu
        $blacklist = array_filter(array_map('trim', explode("\n", $setting->blacklist)));
        foreach ($blacklist as $pattern) {
            if (Str::contains($currentUrl, $pattern)) {
                return false;
            }
        }

        // 2. URLTYPES: Nếu được khai báo thì chỉ hiển thị nếu trùng mẫu
        $urltypes = array_filter(array_map('trim', explode("\n", $setting->urltypes)));
        if (!empty($urltypes)) {
            foreach ($urltypes as $pattern) {
                if (Str::contains($currentUrl, $pattern)) {
                    return true;
                }
            }
            return false;
        }

        return true; // Không có URLTYPES thì luôn hiển thị
    }
}
