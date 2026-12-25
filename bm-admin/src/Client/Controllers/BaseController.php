<?php
namespace BmAdmin\Client\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Routing\Controller;
use BmAdmin\Modules\Seo\Models\SeoModel;
use Illuminate\Support\Str;

abstract class BaseController extends Controller
{
    public $type;   // post, page, category...
    public $data;   // dữ liệu hiện tại (post, page, category)
    public $search_query;

    public function __construct($type = null)
    {
        if (!$type) {
            // Cắt chữ 'Controller' -> còn 'PostCategory'
            $className = str_replace('Controller', '', class_basename(static::class));
            
            // Chèn dấu gạch dưới trước các chữ hoa (trừ chữ đầu) -> 'Post_Category'
            $type = preg_replace('/(?<!^)[A-Z]/', '_$0', $className);
        }
        $this->type = strtolower($type);
    }

    protected function registerHooks()
    {
        add_action('bm_head', [$this, 'contentHead']);
        add_filter('body_class', [$this, 'contentBodyClass']);  
        add_action('bm_admin_bar', [$this, 'contentAdminBar'], 9);
        add_filter('nav_menu_css_class', [$this, 'contentMenuNav'], 10, 2);
    }

    /**
     * 🟢 HÀM MỚI: Tự động chạy các hook nạp CSS/JS riêng của từng Controller/Page
     */
    protected function loadPageAssets()
    {
        // Kích hoạt các hook nạp style/script theo type (vd: page_style_home, post_script,...)
        $this->runHook('style');
        $this->runHook('script');
    }

    // =============== Các hàm mặc định ===============   
    public function contentHead() {
        ob_start();
        
        // 1. Khởi tạo tiêu đề mặc định từ cấu hình hệ thống
        $site_name = get_option('blogname');
        $site_desc = get_option('blogdescription');
        
        // Tự động xây dựng tiêu đề dựa trên context hiện tại
        if ($this->type == 'search' && !empty($this->search_query)) {
            $titleTag = 'Kết quả tìm kiếm cho: "' . $this->search_query . '" - ' . $site_name;
        } elseif (!empty($this->data) && isset($this->data->title)) {
            // Ghép tiêu đề bài viết/trang/danh mục với tên website
            $titleTag = $this->data->title . ' - ' . $site_name;
        } else {
            // Trang chủ hoặc trang không có data cụ thể
            $titleTag = $site_name . (!empty($site_desc) ? ' - ' . $site_desc : '');
        }

        // Áp dụng bộ lọc cho phép custom tiêu đề từ bên ngoài
        $titleTag = apply_filters('bm_title_tag', $titleTag, $this);
        
        // SỬA TẠI ĐÂY: Sử dụng dấu ngoặc kép "\n" hoặc PHP_EOL để xuống dòng
        echo '<title>' . htmlspecialchars($titleTag) . '</title>' . "\n";

        // 1. Thẻ hệ thống mặc định (Luôn có)
        // Cấu hình Robots Index / Noindex mặc định của hệ thống
        $robots = get_option('blog_public') == 1 ? 'index,follow' : 'noindex,nofollow';

        // 🔍 TỰ ĐỘNG NOINDEX NẾU DỮ LIỆU CHƯA PUBLISH (Dành cho bản nháp, riêng tư...)
        if (!empty($this->data)) {
            // Kiểm tra nếu object có thuộc tính status và khác publish
            if (isset($this->data->status) && $this->data->status !== 'publish') {
                $robots = 'noindex,nofollow';
            }
        }
        
        // 🔥 ĐẶT FILTER TẠI ĐÂY: Cho phép Plugin SEO hoặc các module khác thay đổi thuộc tính robots
        $robots = apply_filters('bm_robots_meta', $robots, $this);
        
        echo bm_meta_tag(['name' => 'robots', 'content' => $robots]);
        echo bm_meta_tag(['charset' => 'UTF-8']);
        echo bm_meta_tag(['http-equiv' => 'X-UA-Compatible', 'content' => 'IE=edge']);
        echo bm_meta_tag(['name' => 'viewport', 'content' => 'width=device-width, initial-scale=1, shrink-to-fit=no']);
        echo bm_meta_tag(['name' => 'theme-color', 'content' => apply_filters('bm_theme_color', '#b35a00')]);
        echo bm_meta_tag(['name' => 'format-detection', 'content' => 'telephone=no']);

        // 2. Điểm neo giao việc cho Plugin SEO xử lý (Chỉ bắn Context $this qua)
        do_action('bm_seo_meta', $this);

        // 3. Thẻ Favicon mặc định (Luôn có)
        echo "<!-- Favicon -->\n";
        echo '<link rel="icon" type="image/png" href="' . upload_url(get_option('favicon')) . '">' . "\n";
        echo '<link rel="apple-touch-icon" type="image/png" href="' . upload_url(get_option('favicon')) . '">' . "\n";
        echo "<!-- Favicon END -->\n";
        
        $heads = ob_get_clean();
        
        if($this->type == 'page') {
            echo apply_filters($this->type.'_head_'. $this->template, $heads, $this->data);
        } 
        elseif($this->type == 'search') {
            echo apply_filters($this->type.'_head', $heads, $this->search_query);
        }
        else {
            echo apply_filters($this->type.'_head', $heads, $this->data);
        }
    }

    public function contentBodyClass($bodyClass)
    {
        switch ($this->type) {
            case 'page':
                if(!empty($this->data && $this->template)) {
                    if(get_option('page_on_front') == $this->data->id) {
                        array_unshift($bodyClass, 'home');
                    }
                    array_push($bodyClass, 'page-template', 'page', 'page-id-'.$this->data->id, 'page-template-'.$this->data->slug);
                    if(strpos($this->template, '/')) {
                        $temp = explode('/', $this->template);
                        // dd($temp);
                        foreach ($temp as $value) {
                            array_push($bodyClass, 'page-template-'.$value);
                        }
                    }
                } else {
                    array_unshift($bodyClass, 'error404');
                } 
                break;

            case 'post':
            case 'product':
                if (!empty($this->data))  // nếu không có bài viết thì bỏ qua
                {
                    array_unshift($bodyClass, 'single single-'.$this->type, $this->type.'id-'.$this->data->id);        
                } else {
                    $bodyClass = array('404-not-found');
                }
                break;

            case 'post_category':
            case 'product_category':
                if (!empty($this->data))
                {
                    array_unshift($bodyClass, 'archive category category-'.$this->data->slug, $this->type.'-'.$this->data->id);        
                } else {
                    $bodyClass = array('404-not-found');
                }
                break;

            case 'search':
                array_unshift($bodyClass, $this->type, $this->type. '-results');
                break;
        }

        return $bodyClass;
    }

    public function contentAdminBar()
    {
        if (empty($this->data)) return;

        $titles = [
            'page'            => __('admin::global.Sửa trang'),
            'post'            => __('admin::global.Sửa bài viết'),
            'post_category'        => __('admin::global.Sửa danh mục'),
            'post_tag'        => __('admin::global.Sửa thẻ'),
            'product'         => 'Sửa sản phẩm',
            'product_category' => 'Sửa danh mục',
        ];

        if (!isset($titles[$this->type])) return;

        // ✅ Xử lý đường dẫn đặc biệt cho các submodule
        switch ($this->type) {
            case 'post_category':
                // Danh mục bài viết
                $url = url('bm-admin/post/category/edit/' . $this->data->id);
                break;

            case 'post_tag':
                // Danh mục bài viết
                $url = url('bm-admin/post/tag/edit/' . $this->data->id);
                break;

            case 'product_category':
                // Danh mục sản phẩm
                $url = url('bm-admin/product/category/edit/' . $this->data->id);
                break;

            default:
                // Các module thông thường
                $url = url('bm-admin/' . $this->type . '/edit/' . $this->data->id);
                break;
        }

        printf(
            '<li><a class="bm-adminbar-edit" href="%s"><i class="fa-solid fa-pen"></i><span class="title">%s</span></a></li>',
            e($url),
            e($titles[$this->type])
        );
    }
 
    public function contentMenuNav($classes, $menu) {
        // Khởi tạo hook mặc định dựa theo type
        $hook = sprintf('nav_menu_css_class_%s', $this->type);

        if($this->type == 'page') {
            $currentUrl = get_page_link($this->data);
            $menuUrl = get_page_link($menu->slug);
            if($currentUrl == $menuUrl) {
                array_push($classes, 'current-menu-item');
            }
            $hook = sprintf('nav_menu_css_class_%s', $this->template);
        } 
        else if($this->type == 'post') {
            $page = get_page_by_template('page-templates/blog');
            if($page && $menu->slug == $page->slug && is_single()) {
                array_push($classes, 'current-menu-item');
            }
            // Xóa dòng gán trùng lặp ở đây đi nếu muốn gọn code
        }
        else if($this->type == 'post_category') {
            $page = get_page_by_template('page-templates/blog');
            if($page && $menu->slug == $page->slug && is_category()) {
                array_push($classes, 'current-menu-item');
            }
        } 
        else if($this->type == 'search' || $this->type == 'product' || $this->type == 'product_category') {
            return $classes;
        }
                
        return apply_filters($hook, $classes, $menu, $this->data);
    }

    // =============== Các hàm Helper ===============   
    protected function runHook($position)
    {
        $suffix = $this->type;

        if (in_array($this->type, ['page', 'post', 'product', 'post_category', 'product_category', 'search'])) {
            $isArchive = in_array($this->type, ['post_category', 'product_category']);
            $action = $isArchive ? "archive_{$suffix}_{$position}" : "{$suffix}_{$position}";
            $data = $this->type === 'search' ? $this->search_query : $this->data;

            if ($this->type === 'page' && !empty($this->template)) {
                $action .= "_{$this->template}";
            }

            if (!empty($data)) {
                do_action($action, $data->id ?? null, $data);
            } else {
                do_action('default404_' . $position);
            }
        }
    }

    // Render file PHP như view, truyền biến vào.
    public function render_php_view(string $viewPath, array $data = [])
    {
        // Đăng ký các hook dùng chung
        $this->registerHooks();

        // CHẠY NẠP ASSET VÀO QUEUE TẠI ĐÂY!
        // Khi gọi hàm này, các hook do_action(...) sẽ chạy và nạp CSS/JS vào BM_Assets::$styles / $scripts
        $this->loadPageAssets();

        // Kích hoạt hook thông báo cho theme/plugin
        do_action('template_redirect');

        $GLOBALS['bm_rendering_php_view'] = true;

        extract($data);
        ob_start();
        include $viewPath;
        $content = ob_get_clean();

        unset($GLOBALS['bm_rendering_php_view']);

        return response($content);
    }

}