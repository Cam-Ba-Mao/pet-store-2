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

            // Nếu là full URL thì cắt domain
            if (str_starts_with($value, $siteUrl)) {
                return substr($value, strlen($siteUrl));
            }

            return $value;
        }
    }

    if (!function_exists('normalize_fields_recursive')) {
        function normalize_fields_recursive($data) {
            if (is_array($data)) {
                foreach ($data as $key => $value) {

                    if (in_array($key, ['url', 'image', 'link'])) {
                        $data[$key] = normalize_url($value);
                    } else {
                        $data[$key] = normalize_fields_recursive($value);
                    }

                }
                return $data;
            }

            return $data;
        }
    }

    if (!function_exists('full_url')) {
        function full_url($path) {
            if (empty($path)) return '';

            if (filter_var($path, FILTER_VALIDATE_URL)) {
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
                'product_attributes'=> 'bm_product_attributes',
            ];
        }
    }

    if (!function_exists('get_category_tree_options')) {
        function get_category_tree_options($parentId = null, $prefix = '', &$result = []) {
            $items = \Illuminate\Support\Facades\DB::table('bm_product_categories')
                ->where('parent_id', $parentId)
                ->orderBy('title')
                ->get();

            foreach ($items as $item) {
                $result[] = [
                    'id' => $item->id,
                    'title' => $prefix . $item->title,
                ];
                // Đệ quy gọi con của category hiện tại
                get_category_tree_options($item->id, $prefix . '-- ', $result);
            }

            return $result;
        }
    }