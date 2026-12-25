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

if(!function_exists('metabox_product_gallery')) {
    function metabox_product_gallery($name, $value='', $folderUpload = null, $args = []) {
        return view('woocommerce::metabox._galleries', compact('name', 'value', 'folderUpload', 'args'));
    }
}

if (!function_exists('woocommerce_page_url')) {
    /**
     * Đường dẫn trang của cửa hàng: shop, cart, checkout, checkout-success, login.
     * Chưa có trang nào dùng mẫu đó thì trả về đường dẫn mặc định.
     */
    function woocommerce_page_url(string $page): string
    {
        $id = get_page_id_by_template('page-templates/' . $page);
        return $id ? get_page_link($id) : url($page === 'login' ? 'bm-login' : $page);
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

if (!function_exists('woocommerce_finish_json')) {
    /**
     * Trả JSON và đóng kết nối ngay, để bên gọi không phải chờ việc chạy nền phía sau (gửi email).
     * Cần độ dài chính xác nên phải tắt nén gzip của Apache cho riêng response này.
     */
    function woocommerce_finish_json(array $data)
    {
        if (function_exists('apache_setenv')) {
            @apache_setenv('no-gzip', '1');
        }

        $response = response()->json($data);
        return $response->withHeaders([
            'Content-Length' => strlen($response->getContent()),
            'Connection'     => 'close',
        ]);
    }
}

if (!function_exists('woocommerce_category_url')) {
    /**
     * Đường dẫn danh mục sản phẩm theo ngôn ngữ đang xem
     *
     * @param array|object $category có slug
     */
    function woocommerce_category_url($category): string
    {
        $path = (get_option('product_category_base') ?: 'product-category') . '/' . data_get($category, 'slug');
        return url(bm_apply_lang_prefix($path, frontend_locale())) . '/';
    }
}

if (!function_exists('woocommerce_placeholder')) {
    /**
     * Ảnh thay thế khi sản phẩm chưa có ảnh, đặt trong Sản phẩm → Cài đặt
     */
    function woocommerce_placeholder(): string
    {
        $image = get_option('product_pic_nophoto');
        return $image ? upload_url($image) : plugin_url('woocommerce/html/dist/images/no-thumbnail.png');
    }
}
