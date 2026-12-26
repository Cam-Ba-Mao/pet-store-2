<?php

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}
    
    if (!function_exists('get_fields')) {
        function get_fields($objectID, $objectType = 'page') {
            static $acf_runtime_cache = [];

            $isOptionPage = false; // Thêm biến cờ để đánh dấu

            // 🌟 BƯỚC 1: XỬ LÝ NẾU LÀ OPTION PAGE
            if ($objectID === 'option' || $objectID === 'options') {
                $isOptionPage = true;
                
                if ($objectType === 'page') {
                    $objectType = 'option_page/' . (request()->segment(count(request()->segments())) ?: 'general');
                } elseif (!str_starts_with($objectType, 'option_page/')) {
                    $objectType = 'option_page/' . $objectType;
                }
            }

            // Tạo cache key định danh duy nhất cho request này
            $cacheKey = "{$objectID}_{$objectType}";
            if (isset($acf_runtime_cache[$cacheKey])) {
                return $acf_runtime_cache[$cacheKey];
            }

            $field_data = [];

            // 🌟 BƯỚC 2: TRUY VẤN DATABASE
            $query = \Illuminate\Support\Facades\DB::table('bm_cf_data')->where('object_type', $objectType);
            
            // Bỏ kiểm tra object_id nếu đây là Option Page
            if (!$isOptionPage) {
                $query->where('object_id', $objectID);
            }

            $fieldRow = $query->first();

            if ($fieldRow && !empty($fieldRow->field_data)) {
                $decodedJson = json_decode($fieldRow->field_data, true);

                if (json_last_error() === JSON_ERROR_NONE && is_array($decodedJson)) {
                    $field_data = $decodedJson;
                }
            }

            $acf_runtime_cache[$cacheKey] = $field_data;

            return $field_data;
        }
    }

    if (!function_exists('get_field')) {
        function get_field($fieldName, $objectID, $objectType = 'page') {
            $field_data = get_fields($objectID, $objectType);
            return $field_data[$fieldName] ?? '';
        }
    }

    if (!function_exists('normalize_url')) {
        function normalize_url($value) {
            if (empty($value) || !is_string($value)) return $value;

            $siteUrl = rtrim(get_option('siteurl'), '/');

            // Nếu là full URL thì cắt domain (không cắt nhầm tên miền chỉ giống phần đầu)
            if ($siteUrl !== '' && preg_match('~^' . preg_quote($siteUrl, '~') . '(?=[/?#]|$)~', $value)) {
                $path = substr($value, strlen($siteUrl));
                return '/' . ltrim($path, '/');
            }

            return $value;
        }
    }

    if (!function_exists('full_url')) {
        function full_url($path) {
            if (empty($path)) return '';

            // Link ngoài, #neo, tel:, mailto: thì giữ nguyên, chỉ ghép tên miền vào đường dẫn nội bộ
            if (preg_match('~^(#|//|[a-z][a-z0-9+.-]*:)~i', $path)) {
                return $path;
            }

            return rtrim(get_option('siteurl'), '/') . '/' . ltrim($path, '/');
        }
    }

    if (!function_exists('get_taxonomy_map')) {
        function get_taxonomy_map() {
            return [
                'page'              => 'bm_pages',
                'post'              => 'bm_posts',
                'post_category'     => 'bm_post_categories',
                'post_tag'          => 'bm_post_tags',
                'product'           => 'bm_products',
                'product_category'  => 'bm_product_categories',
            ];
        }
    }
