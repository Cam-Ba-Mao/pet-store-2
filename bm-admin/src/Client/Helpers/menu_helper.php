<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Modules\Menus\Classes\NavMenu;
use BmAdmin\Modules\Menus\Models\MenuModel; // 🟢 Thêm khai báo Model ở đầu file helper nếu chưa có

if (!function_exists('normalizeUrl')) {
    function normalizeUrl($url) {
        if (empty($url)) return null;

        // Neo (#), tel:, mailto: và liên kết sang trang khác không bao giờ là trang đang xem
        if (str_starts_with($url, '#')) return null;
        if (preg_match('~^([a-z][a-z0-9+.-]*:|//)~i', $url)) {
            $host = parse_url($url, PHP_URL_HOST);
            if (!$host || strcasecmp($host, (string) parse_url(url('/'), PHP_URL_HOST)) !== 0) return null;
        }

        // Nếu là URL tuyệt đối đầy đủ (có http/https)
        if (filter_var($url, FILTER_VALIDATE_URL)) {
            $path = parse_url($url, PHP_URL_PATH);
        } else {
            // Nếu là URL tương đối (/page/about)
            $path = parse_url(url($url), PHP_URL_PATH);
        }

        if ($path === false) return null;
        $path ??= '/'; // Trang chủ không có dấu / cuối

        $path = '/' . trim($path, '/');
        return $path === '/' ? '/' : rtrim($path, '/');
    }
}

if (!function_exists('renderMenu')) {
    function renderMenu($items, $currentUrl = null) {
        // Kiểm tra xem danh sách items truyền vào có thực sự có phần tử nào không
        // Nếu $items trống (mảng rỗng hoặc Collection rỗng), dừng lại ngay không render <ul> rỗng
        if (empty($items) || (is_countable($items) && count($items) === 0)) {
            return;
        }

        echo '<ul class="' . (isset($items[0]->parent_id) && $items[0]->parent_id ? 'sub-menu' : 'bm-navbar-nav') . '">';
        
        foreach ($items as $item) {
            // Kiểm tra chính xác xem biến children có thực sự chứa phần tử nào không
            $hasChildren = !empty($item->children) && count($item->children) > 0;
            $isParentOfActive = $hasChildren && hasActiveChild($item->children, $currentUrl);

            // Gọi Accessor sinh URL tự động
            $menuUrl = $item->url; 

            // Khởi tạo danh sách class cho thẻ li
            $liClass = [];

            // So sánh URL để kích hoạt trạng thái Active
            if (normalizeUrl($currentUrl) === normalizeUrl($menuUrl)) {
                $liClass[] = apply_filters('menu_current_item_class', 'current-menu-item');
            }

            // CHỈ THÊM CLASS KHI THỰC SỰ CÓ CON
            if ($hasChildren) {
                $liClass[] = apply_filters('menu_has_children_class', 'menu-item-has-children');
            }
            if ($isParentOfActive) {
                $liClass[] = apply_filters('menu_current_parent_class', 'current-menu-parent');
            }

            // 🟢 Thêm custom class do người dùng nhập trong quản trị vào mảng class của <li>
            if (!empty($item->class)) {
                // Tách theo khoảng trắng để hỗ trợ nhập nhiều class cùng lúc (vd: "menu-highlight bold")
                $customClasses = explode(' ', trim($item->class));
                foreach ($customClasses as $cClass) {
                    if (!empty($cClass)) {
                        $liClass[] = $cClass;
                    }
                }
            }

            $liClass = apply_filters('nav_menu_css_class', $liClass, $item);
            $liClassAttr = _stringify_attributes(['class' => implode(' ', $liClass)]);

            // 2. XỬ LÝ TARGET CHO THẺ <a>
            $targetAttr = '';
            if (!empty($item->target)) {
                $targetAttr = ' target="' . htmlspecialchars($item->target) . '"';
            }

            // rel: giá trị nhập trong quản trị, thêm noopener noreferrer khi mở thẻ mới
            $rel = preg_split('/\s+/', trim((string) $item->rel), -1, PREG_SPLIT_NO_EMPTY);
            if ($item->target === '_blank') {
                $rel = array_unique(array_merge($rel, ['noopener', 'noreferrer']));
            }
            if ($rel) {
                $targetAttr .= ' rel="' . htmlspecialchars(implode(' ', $rel)) . '"';
            }
            if (!empty($item->attr_title)) {
                $targetAttr .= ' title="' . htmlspecialchars($item->attr_title) . '"';
            }

            // 3. XỬ LÝ ICON (Hỗ trợ cả dạng Class font như FontAwesome hoặc Ảnh upload)
            $iconHtml = '';
            if (!empty($item->icon)) {
                // Nếu icon là chuỗi class CSS (ví dụ: fa-solid fa-house)
                if (str_contains($item->icon, 'fa-') || str_contains($item->icon, 'icon-') || !str_contains($item->icon, '.')) {
                    $iconHtml = '<i class="' . htmlspecialchars($item->icon) . '"></i> ';
                } else {
                    // Nếu icon là file ảnh được upload qua form_field_upload
                    $iconHtml = '<img src="' . upload_url($item->icon) . '" alt="" class="menu-icon" /> ';
                }
            }

            echo '<li' . $liClassAttr . '>';
            // Render thẻ <a> gồm: URL, Target, Icon đứng trước, và Tiêu đề
            echo '<a href="' . htmlspecialchars($menuUrl, ENT_QUOTES, 'UTF-8', false) . '"' . $targetAttr . '>' . $iconHtml . htmlspecialchars($item->title) . '</a>';

            if ($hasChildren) {
                renderMenu($item->children, $currentUrl);
            }

            echo '</li>';
        }

        echo '</ul>';
    }
}

// Cập nhật lại hàm hỗ trợ kiểm tra active để đồng bộ điều kiện đếm phần tử con
if (!function_exists('hasActiveChild')) {
    function hasActiveChild($children, $currentUrl) {
        if (empty($children) || (is_countable($children) && count($children) === 0)) {
            return false;
        }

        foreach ($children as $child) {
            if (normalizeUrl($currentUrl) === normalizeUrl($child->url)) {
                return true;
            }
            
            // Kiểm tra con của con thực sự có phần tử mới đệ quy tiếp
            $childHasChildren = !empty($child->children) && count($child->children) > 0;
            if ($childHasChildren && hasActiveChild($child->children, $currentUrl)) {
                return true;
            }
        }
        return false;
    }
}

if (!function_exists('buildMenuTree')) {
    function buildMenuTree($items, $parentId = null) {
        $branch = [];
        foreach ($items as $item) {
            if ($item->parent_id == $parentId) {
                $children = buildMenuTree($items, $item->id);
                if ($children) {
                    $item->children = $children;
                }
                $branch[] = $item;
            }
        }
        return $branch;
    }
}

if (!function_exists('bm_nav_menu')) {
    function bm_nav_menu($args = []) {
        $themeLocation = $args['theme_location'] ?? '';
        if (empty($themeLocation)) return;

        // Lấy ngôn ngữ hiện tại từ app() hoặc session
        $lang = app()->getLocale() ?? 'vi';

        // 🔴 ĐÃ SỬA: Chuyển đổi từ DB::table sang Eloquent MenuModel để sử dụng được hàm getUrlAttribute()
        $menus = MenuModel::where('active', 1)
            ->where('location', NavMenu::forLocation($themeLocation, $lang))
            ->where('lang', $lang)
            ->orderBy('menu_order')
            ->get(); // Không dùng ->toArray() nữa, giữ nguyên Collection chứa các Instance Object của Model

        $menuTree = buildMenuTree($menus);
        
        ob_start(); // bắt đầu ghi bộ đệm
        // Truyền đầy đủ URL hiện tại (bao gồm cả domain hoặc path đầy đủ) để khớp với link tuyệt đối của hệ thống
        renderMenu($menuTree, request()->url()); 
        $menuHtml = ob_get_clean(); // lấy nội dung đã render
        return $menuHtml;
    }
}