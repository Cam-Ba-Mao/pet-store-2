<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
} 

if (!function_exists('get_product_link')) {
    function get_product_link($id)
    {
        return get_permalink($id, 'product');
    }
}

if (!function_exists('is_product_category')) {
    function is_product_category() {
        return config(__FUNCTION__) ?? false;
    }
}

if (!function_exists('get_product_meta')) {
    function get_product_meta($product_id, $key = null, $single = true)
    {
        if (!$product_id) return null;

        if ($key === null) {
            return \BmContent\Plugins\Woocommerce\Models\ProductMetaModel::where('product_id', $product_id)->pluck('meta_value', 'meta_key')->toArray();
        }

        $query = \BmContent\Plugins\Woocommerce\Models\ProductMetaModel::where('product_id', $product_id)->where('meta_key', $key);

        if ($single) {
            $record = $query->first();
            return $record ? $record->meta_value : null;
        }

        return $query->pluck('meta_value')->toArray();
    }
}

if (!function_exists('update_product_meta')) {
    function update_product_meta($product_id, $key, $value)
    {
        if (!$product_id || !$key) return false;

        return \BmContent\Plugins\Woocommerce\Models\ProductMetaModel::updateOrCreate(
            ['product_id' => $product_id, 'meta_key' => $key],
            ['meta_value' => $value]
        );
    }
}

if (!function_exists('delete_product_meta')) {
    function delete_product_meta($product_id, $key)
    {
        if (!$product_id || !$key) return false;

        return \BmContent\Plugins\Woocommerce\Models\ProductMetaModel::where('product_id', $product_id)->where('meta_key', $key)->delete();
    }
}

if (! function_exists('bm_cart')) {
    function bm_cart(): \BmContent\Plugins\Woocommerce\Services\CartManagerService
    {
        return \BmContent\Plugins\Woocommerce\Services\CartManagerService::instance();
    }
}

// Thêm vào hàm boot() của PluginServiceProvider hoặc file khởi tạo của plugin
add_filter('dashboard_stat_product_count', function($count) {
    // Chỉ khi plugin chạy thì dòng này mới thực thi, hoàn toàn an toàn
    return \BmContent\Plugins\Woocommerce\Models\ProductModel::count();
});

add_filter('dashboard_stat_order_count', function($count) {
    // Chỉ khi plugin chạy thì dòng này mới thực thi, hoàn toàn an toàn
    return \BmContent\Plugins\Woocommerce\Models\OrderModel::count();
});

if(!function_exists('metabox_product_gallery')) {
    function metabox_product_gallery($name, $value='', $folderUpload = null, $args = []) {
        // dd($value);
        return view('woocommerce::metabox._galleries', compact('name', 'value', 'folderUpload', 'args'));
    }
}

if (!function_exists('woocommerce_get_template')) {
    /**
     * Tương tự wc_get_template: Kiểm tra theme có ghi đè file không, 
     * nếu không thì load file mặc định bên trong plugin WooCommerce.
     */
    function woocommerce_get_template(string $template_name, array $data = [])
    {
        // 1. Đường dẫn thư mục ghi đè bên trong Theme hiện tại
        // Ví dụ: bm-content/themes/default-theme/woocommerce/cart.php
        $active_theme = get_option('active_theme', 'default-theme');
        $theme_file = base_path("bm-content/themes/{$active_theme}/woocommerce/{$template_name}.php");

        // 2. Đường dẫn file mặc định bên trong Plugin WooCommerce
        $plugin_file = __DIR__ . '/../Client/template-parts/' . $template_name . '.php'; // Điều chỉnh lại path tuỳ cấu trúc plugin của bạn

        // 3. Ưu tiên lấy file từ Theme trước
        $target_file = '';
        if (file_exists($theme_file)) {
            $target_file = $theme_file;
        } elseif (file_exists($plugin_file)) {
            $target_file = $plugin_file;
        } else {
            throw new \Exception("Không tìm thấy file giao diện WooCommerce: {$template_name}.php");
        }

        // 4. Truyền dữ liệu và include file
        if (!empty($data)) {
            extract($data);
        }

        include $target_file;
    }
}

if (!function_exists('woocommerce_locate_template')) {
    function woocommerce_locate_template(string $template_name): ?string
    {
        $active_theme = get_option('active_theme', 'default-theme');
        $clean_template = ltrim($template_name, '/\\');

        // 1. Ưu tiên template trong Theme
        $theme_file = base_path("bm-content/themes/{$active_theme}/woocommerce/{$clean_template}.php");
        if (is_file($theme_file)) {
            return $theme_file;
        }

        // 2. Fallback về template mặc định trong Plugin WooCommerce
        $plugin_file = plugin_path("woocommerce/Client/page-templates/{$clean_template}.php");
        if (is_file($plugin_file)) {
            return $plugin_file;
        }

        return null;
    }
}