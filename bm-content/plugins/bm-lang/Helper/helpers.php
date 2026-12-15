<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\DB;

if (!function_exists('ensure_single_default_translation')) {
    /**
     * Đảm bảo trong mỗi nhóm dịch chỉ có 1 bản is_default = 1
     *
     * @param string $objectType (vd: 'post')
     * @param int|null $groupId (nếu null → check toàn bộ)
     */
    function ensure_single_default_translation(string $objectType = 'post', $groupId = null)
    {
        $query = DB::table('bm_translations')
            ->where('object_type', $objectType);

        if ($groupId) {
            $query->where('translation_group', $groupId);
        }

        $groups = $query->select('translation_group')->distinct()->get();

        foreach ($groups as $group) {
            $translations = DB::table('bm_translations')
                ->where('object_type', $objectType)
                ->where('translation_group', $group->translation_group)
                ->orderBy('id')
                ->get();

            if ($translations->isEmpty()) continue;

            // Kiểm tra có bao nhiêu bản is_default = 1
            $defaultCount = $translations->where('is_default', 1)->count();

            if ($defaultCount == 0) {
                // ❗ Không có bản nào default → gán bản đầu tiên làm default
                DB::table('bm_translations')
                    ->where('id', $translations->first()->id)
                    ->update(['is_default' => 1]);
            } elseif ($defaultCount > 1) {
                // ❗ Có nhiều bản default → giữ bản đầu tiên, tắt các bản còn lại
                $firstDefaultId = $translations->where('is_default', 1)->first()->id;
                DB::table('bm_translations')
                    ->where('object_type', $objectType)
                    ->where('translation_group', $group->translation_group)
                    ->where('id', '!=', $firstDefaultId)
                    ->update(['is_default' => 0]);
            }
        }
    }
}

if (!function_exists('get_translation')) {
    /**
     * Lấy bản dịch của 1 object (post, page, category, ...)
     */
    function get_translation($object_id, $object_type, $lang = null)
    {
        if (
            (is_array($object_id) && empty($object_id)) ||
            ($object_id instanceof \Illuminate\Support\Collection && $object_id->isEmpty())
        ) {
            return null;
        }

        $query = DB::table('bm_translations')
            ->where('object_type', $object_type); // VD: post, page,...

        // Dùng được 1 id hoặc nhiều id (array / Collection)
        if (is_array($object_id) || $object_id instanceof \Illuminate\Support\Collection) {
            $query->whereIn('object_id', $object_id);
        } else {
            $query->where('object_id', $object_id);
        }

        if ($lang) {
            $query->where('lang', $lang);
        } else {
            $query->orderByDesc('is_default');
        }

        return $query->first();
    }
}

if (!function_exists('create_language_object_type')) {
    /**
     * Tạo bản ghi translation khi tạo mới bài viết (hoặc category, page...) + Đồng bộ nhóm
     */
    function create_language_object_type(int $objectId, string $objectType, string $lang, $groupId = null)
    {
        // Lấy thông tin cấu hình ngôn ngữ hệ thống từ hàm có sẵn
        $langData = pll_get_languages_data(true);
        $defaultLangCode = $langData['default_code'] ?? 'vi';

        // 1. Xác định Group ID gốc
        if ($groupId) {
            $origin = DB::table('bm_translations')
                ->where('object_type', $objectType)
                ->where('object_id', $groupId)
                ->first();

            $originGroup = $origin ? $origin->translation_group : $groupId;
        } else {
            // Kiểm tra xem bài viết này đã từng có bản ghi dịch/group nào chưa
            $existing = DB::table('bm_translations')
                ->where('object_type', $objectType)
                ->where('object_id', $objectId)
                ->first();

            $originGroup = $existing ? $existing->translation_group : $objectId;
        }

        // Xóa bản cũ phòng hờ xung đột
        DB::table('bm_translations')
            ->where('object_type', $objectType)
            ->where('object_id', $objectId)
            ->delete();

        // 2. Thêm mới bản dịch cho chính đối tượng vừa tạo
        // 🔥 THAY ĐỔI: is_default dựa vào ngôn ngữ mặc định của hệ thống
        DB::table('bm_translations')->insert([
            'object_id'         => $objectId,
            'object_type'       => $objectType,
            'lang'              => $lang,
            'translation_group' => $originGroup,
            'is_default'        => ($lang === $defaultLangCode) ? 1 : 0, 
            'created_at'        => now(),
            'updated_at'        => now(),
        ]);

        // 3. 🔥 ĐỒNG BỘ CÁC BÀI ĐƯỢC CHỌN TỪ DANH SÁCH NGÔN NGỮ PHỤ VÀO CHUNG GROUP
        $translationsInput = request()->input('translations', []);

        if (is_array($translationsInput) && !empty($translationsInput)) {
            // Lọc bỏ các ô để trống
            $linkedIds = array_filter($translationsInput);

            foreach ($linkedIds as $postLang => $linkedObjectId) {
                // Kiểm tra xem bài được liên kết đã có trong bảng dịch thuật chưa
                $checkLinked = DB::table('bm_translations')
                    ->where('object_type', $objectType)
                    ->where('object_id', $linkedObjectId)
                    ->first();

                // 🔥 THAY ĐỔI: Xác định xem ngôn ngữ của bài liên kết có phải mặc định không
                $isLinkedDefault = ($postLang === $defaultLangCode) ? 1 : 0;

                if ($checkLinked) {
                    // Nếu có rồi -> Ép buộc đưa nó về chung group với bài mới tạo này và cập nhật lại is_default đúng chuẩn
                    DB::table('bm_translations')
                        ->where('id', $checkLinked->id)
                        ->update([
                            'translation_group' => $originGroup,
                            'is_default'        => $isLinkedDefault,
                            'updated_at'        => now()
                        ]);
                } else {
                    // Nếu chưa có -> Tạo mới và ném vào chung group
                    DB::table('bm_translations')->insert([
                        'object_id'         => $linkedObjectId,
                        'object_type'       => $objectType,
                        'lang'              => $postLang,
                        'translation_group' => $originGroup,
                        'is_default'        => $isLinkedDefault,
                        'created_at'        => now(),
                        'updated_at'        => now(),
                    ]);
                }
            }
        }

        // 4. Đảm bảo cấu trúc chỉ có duy nhất 1 bản ghi làm mặc định phòng trường hợp lỗi dữ liệu đầu vào
        ensure_single_default_translation($objectType, $originGroup);
    }
}

if (!function_exists('update_language_object_type')) {
    /**
     * Cập nhật hoặc thêm bản dịch cho object khi sửa + Đồng bộ nhóm
     */
    function update_language_object_type(int $objectId, string $objectType, string $lang, $groupId = null)
    {
        // Lấy thông tin cấu hình ngôn ngữ hệ thống từ hàm có sẵn
        $langData = pll_get_languages_data(true);
        $defaultLangCode = $langData['default_code'] ?? 'vi';

        // 1. Tìm bản dịch hiện tại của bài viết đang sửa
        $translation = get_translation($objectId, $objectType);

        // 2. Xác định Group ID chung duy nhất
        if ($groupId) {
            $origin = DB::table('bm_translations')
                ->where('object_type', $objectType)
                ->where('object_id', $groupId)
                ->first();
            $originGroup = $origin ? $origin->translation_group : $groupId;
        } else {
            // Ưu tiên lấy group hiện tại của bài viết, nếu chưa có thì lấy objectId
            $originGroup = $translation ? $translation->translation_group : $objectId;
        }

        // 🔥 THAY ĐỔI: Xác định is_default của bài viết hiện tại theo config hệ thống
        $isCurrentDefault = ($lang === $defaultLangCode) ? 1 : 0;

        // 3. Cập nhật hoặc chèn mới ngôn ngữ cho chính BÀI VIẾT HIỆN TẠI
        if ($translation) {
            DB::table('bm_translations')
                ->where('id', $translation->id)
                ->update([
                    'lang'              => $lang,
                    'translation_group' => $originGroup,
                    'is_default'        => $isCurrentDefault, // Cập nhật lại đề phòng đổi ngôn ngữ bài viết
                    'updated_at'        => now(),
                ]);
        } else {
            DB::table('bm_translations')->insert([
                'object_id'         => $objectId,
                'object_type'       => $objectType,
                'lang'              => $lang,
                'translation_group' => $originGroup,
                'is_default'        => $isCurrentDefault, 
                'created_at'        => now(),
                'updated_at'        => now(),
            ]);
        }

        // 4. 🔥 CẬP NHẬT HOẶC TẠO MỚI CÁC BẢN DỊCH ĐƯỢC CHỌN TỪ FORM
        $translationsInput = request()->input('translations', []);

        if (is_array($translationsInput) && !empty($translationsInput)) {
            $linkedIds = array_filter($translationsInput);

            foreach ($linkedIds as $postLang => $linkedObjectId) {

                // 🔥 BƯỚC MỚI: Nếu group hiện tại đang có 1 bài khác (ví dụ 596) làm bản dịch 'ja',
                // hãy đẩy bài đó ra khỏi group trước để tránh trùng 2 bài cùng 1 ngôn ngữ trong 1 group.
                DB::table('bm_translations')
                    ->where('object_type', $objectType)
                    ->where('translation_group', $originGroup)
                    ->where('lang', $postLang)
                    ->where('object_id', '!=', $linkedObjectId)
                    ->update([
                        'translation_group' => DB::raw('object_id'), // Đẩy bài cũ (596) về group riêng của nó
                        'is_default'        => 0,
                        'updated_at'        => now()
                    ]);

                // Cập nhật bài được chọn (595) vào group mới (591)
                $checkLinked = DB::table('bm_translations')
                    ->where('object_type', $objectType)
                    ->where('object_id', $linkedObjectId)
                    ->first();

                $isLinkedDefault = ($postLang === $defaultLangCode) ? 1 : 0;

                if ($checkLinked) {
                    DB::table('bm_translations')
                        ->where('id', $checkLinked->id)
                        ->update([
                            'translation_group' => $originGroup,
                            'is_default'        => $isLinkedDefault,
                            'updated_at'        => now()
                        ]);
                } else {
                    DB::table('bm_translations')->insert([
                        'object_id'         => $linkedObjectId,
                        'object_type'       => $objectType,
                        'lang'              => $postLang,
                        'translation_group' => $originGroup,
                        'is_default'        => $isLinkedDefault,
                        'created_at'        => now(),
                        'updated_at'        => now(),
                    ]);
                }
            }
        }

        // 5. Kiểm tra và đảm bảo chỉ có duy nhất 1 bản ghi làm default trong nhóm này
        ensure_single_default_translation($objectType, $originGroup);
    }
}

if (!function_exists('delete_language_object_type')) {
    function delete_language_object_type(int $objectId, string $objectType = 'post') {
        // 1. Lấy thông tin bản dịch trước khi xóa để biết nó thuộc group nào và có phải default không
        $translation = DB::table('bm_translations')
            ->where('object_id', $objectId)
            ->where('object_type', $objectType)
            ->first();

        if (!$translation) {
            return;
        }

        $groupId = $translation->translation_group;
        $isDefault = $translation->is_default;

        // 2. Thực hiện xóa
        DB::table('bm_translations')
            ->where('object_id', $objectId)
            ->where('object_type', $objectType)
            ->delete();

        // 3. 🛡️ NẾU BÀI VỪA XÓA LÀ DEFAULT -> Tự động chọn bài khác trong nhóm lên làm default
        if ($isDefault == 1) {
            ensure_single_default_translation($objectType, $groupId);
        }
    }
}

if (!function_exists('pp_get_taxonomy_map')) {
    function pp_get_taxonomy_map() {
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

if (!function_exists('get_table_by_taxonomy')) {
    function get_table_by_taxonomy($taxonomy) {
        $map = pp_get_taxonomy_map();
        return $map[$taxonomy] ?? null;
    }
}

use BmAdmin\Modules\Page\Models\PageModel;
use BmAdmin\Modules\Post\Models\PostModel;
use BmAdmin\Modules\Product\Models\ProductModel;
use BmAdmin\Modules\Post\Models\PostCategoryModel;
use BmAdmin\Modules\Product\Models\ProductCategoryModel;
use BmAdmin\Modules\Post\Models\TagModel;

if (!function_exists('get_translated_url')) {
    /**
     * Trả về URL bản dịch tương ứng của trang hiện tại một cách ĐỘNG (Đã đồng bộ chuẩn hóa dấu / ở cuối)
     *
     * @param string $lng Mã ngôn ngữ đích cần chuyển tới (ví dụ: 'vi', 'en', 'ja')
     * @return string|null
     */
    function get_translated_url($lng)
    {
        // Hàm phụ trợ chuẩn hóa cấu trúc dấu / cuối link giống get_permalink
        $normalize_trailing_slash = function($url) {
            if (empty($url) || $url === url('/')) {
                return $url; // Giữ nguyên trang chủ gốc http://domain.com
            }
            // Nếu có tham số query (?) hoặc hashtag (#) thì giữ nguyên, ngược lại thêm dấu / vào cuối
            if (str_contains($url, '?') || str_contains($url, '#')) {
                return $url;
            }
            return rtrim($url, '/') . '/';
        };

        // Hàm phụ trợ: Lấy dòng dịch từ bảng `bm_translations`
        $findTranslated = function($objectType, $objectId) use ($lng) {
            $translation = \DB::table('bm_translations')
                ->where('object_type', $objectType)
                ->where('object_id', $objectId)
                ->first();

            if (!$translation) return null;

            return \DB::table('bm_translations')
                ->where('translation_group', $translation->translation_group)
                ->where('object_type', $objectType)
                ->where('lang', $lng)
                ->first();
        };

        // --- 1. XỬ LÝ TRANG CHỦ ---
        if (is_front_page()) {
            // Lấy ID trang chủ gốc được cấu hình trong hệ thống
            $defaultFrontPageId = (int) \Illuminate\Support\Facades\Cache::rememberForever("raw_option_page_on_front", function() {
                $option = \BmAdmin\Modules\Options\Models\OptionsModel::where('option_name', 'page_on_front')->first();
                return $option ? (int)$option->option_value : 0;
            });

            if ($defaultFrontPageId > 0) {
                // Tìm xem trang chủ gốc này đã có bản dịch cho ngôn ngữ đang check ($lng) chưa
                $translated = $findTranslated('page', $defaultFrontPageId);
                
                // 🛑 NẾU KHÔNG CÓ BẢN DỊCH: Trả về null để giao diện ẩn ngôn ngữ này đi
                if (!$translated) {
                    return null;
                }
            }

            // Nếu có bản dịch thì mới tiếp tục xử lý trả về URL trang chủ hệ thống
            if (function_exists('bm_apply_lang_prefix')) {
                $url = url('/' . ltrim(bm_apply_lang_prefix('', $lng), '/'));
            } else {
                $url = url($lng === 'vi' ? '/' : $lng);
            }
            return $normalize_trailing_slash($url); // 🌟 Chuẩn hóa dấu / cho trang chủ đa ngôn ngữ (ví dụ: /en/)
        }

        // --- 2. XỬ LÝ TRANG TĨNH (PAGE) ---
        if (is_page() && $pageId = get_queried_object_id()) {
            $translated = $findTranslated('page', $pageId);
            if (!$translated) return null;

            $translatedPage = PageModel::find($translated->object_id);
            if ($translatedPage) {
                $translatedPage->lang = $lng; 
                return get_permalink($translatedPage, 'page'); // Đã có / sẵn từ get_permalink
            }
            return null;
        }

        // --- 3. XỬ LÝ CHI TIẾT BÀI VIẾT (SINGLE POST) ---
        if (is_single() && !is_singular('product') && $postId = get_queried_object_id()) {
            $translated = $findTranslated('post', $postId);
            if (!$translated) return null;

            // $translatedPost = PostModel::find($translated->object_id);
            // Lấy bài viết và kiểm tra trạng thái publish
            $translatedPost = PostModel::where('id', $translated->object_id)
                                    ->where('status', 'publish') // 🔥 Chỉ lấy bài đã xuất bản
                                    ->first();

            if ($translatedPost) {
                $translatedPost->lang = $lng; 
                return get_permalink($translatedPost, 'post'); // Đã có / sẵn từ get_permalink
            }
            return null;
        }

        // --- 4. XỬ LÝ CHI TIẾT SẢN PHẨM (SINGLE PRODUCT) ---
        if (is_singular('product') && $productId = get_queried_object_id()) {
            $translated = $findTranslated('product', $productId);
            if (!$translated) return null;

            $translatedProduct = ProductModel::find($translated->object_id);
            if ($translatedProduct) {
                $translatedProduct->lang = $lng; 
                return get_permalink($translatedProduct, 'product'); // Đã có / sẵn từ get_permalink
            }
            return null;
        }

        // --- 5. XỬ LÝ DANH MỤC BÀI VIẾT (POST CATEGORY) ---
        if (is_category() && $catId = get_queried_object_id()) {
            $translated = $findTranslated('post_category', $catId); 
            if (!$translated) return null;

            $translatedCategory = PostCategoryModel::find($translated->object_id);
            if ($translatedCategory) {
                $url = get_category_link($translatedCategory, $lng);
                return $normalize_trailing_slash($url); // 🌟 Đảm bảo có dấu / cuối link
            }
            return null;
        }

        // --- 6.5. XỬ LÝ THẺ BÀI VIẾT (POST TAG) ---
        if (function_exists('is_tag') && is_tag() && $tagId = get_queried_object_id()) {
            // 🎯 Truy vấn bản dịch với object_type chuẩn là 'post_tag'
            $translated = $findTranslated('post_tag', $tagId); 
            if (!$translated) return null;

            $translatedTag = TagModel::find($translated->object_id);
            if ($translatedTag) {
                // Lấy đường dẫn của Tag theo ngôn ngữ truyền vào
                $url = get_tag_link($translatedTag, $lng);
                return $normalize_trailing_slash($url); // 🌟 Đảm bảo chuẩn hóa dấu / ở cuối link
            }
            return null;
        }

        // --- 6. XỬ LÝ DANH MỤC SẢN PHẨM (PRODUCT CATEGORY) ---
        if (function_exists('is_product_category')) {
            if (is_product_category() && $catId = get_queried_object_id()) {
                $translated = $findTranslated('product_category', $catId);
                if (!$translated) return null;

                $translatedCat = ProductCategoryModel::find($translated->object_id);
                if ($translatedCat) {
                    $url = get_category_link($translatedCat, $lng);
                    return $normalize_trailing_slash($url); // 🌟 Đảm bảo có dấu / cuối link
                }
                return null;
            }
        }

        // --- 7. XỬ LÝ TRANG TÌM KIẾM ---
        if (is_search()) {
            // 1. Kiểm tra tham số từ khóa 's' hoặc 'q'
            $queryKey = request()->has('s') ? 's' : (request()->has('q') ? 'q' : 's');
            $query = request()->get($queryKey, '');

            // 2. Dự phòng lấy từ Query String nếu request() không bắt được
            if (empty($query)) {
                $queryString = request()->getQueryString();
                parse_str($queryString, $queryParams);
                $query = $queryParams['s'] ?? $queryParams['q'] ?? '';
            }

            // 3. Tạo chuỗi Query String (Không chứa dấu / ở cuối)
            $queryString = $query ? '?' . $queryKey . '=' . urlencode($query) : '';

            // 4. Build URL theo ngôn ngữ
            if (function_exists('bm_apply_lang_prefix')) {
                $baseUrl = url('/' . ltrim(bm_apply_lang_prefix('', $lng), '/'));
            } else {
                $baseUrl = url($lng === 'vi' ? '/' : $lng);
            }

            // Đảm bảo baseUrl có dấu / ở cuối trước khi nối tham số ?s=...
            $baseUrl = rtrim($baseUrl, '/') . '/';

            // 🌟 TRẢ VỀ TRỰC TIẾP (Bỏ qua $normalize_trailing_slash để không bị dính / ở cuối)
            return $baseUrl . $queryString;
        }

        return null;
    }
}

if (!function_exists('pll_get_languages_data')) {
    /**
     * Lấy dữ liệu cấu hình ngôn ngữ (Bọc Static RAM Cache + Cache Forever)
     *
     * @param bool $all Nếu true sẽ lấy toàn bộ ngôn ngữ (cho Admin), false chỉ lấy ngôn ngữ đang bật (cho Frontend)
     * @return array
     */
    function pll_get_languages_data($all = false) {
        // Lưu cache RAM riêng cho 2 trường hợp ($all = true và $all = false)
        static $staticPllCache = [];

        $cacheKey = $all ? 'all' : 'active';

        if (isset($staticPllCache[$cacheKey])) {
            return $staticPllCache[$cacheKey];
        }

        $dbCacheKey = $all ? 'pll_languages_data_all' : 'pll_languages_data_active';

        $staticPllCache[$cacheKey] = cache()->rememberForever($dbCacheKey, function () use ($all) {
            $query = \Illuminate\Support\Facades\DB::table('bm_languages');

            // Nếu không phải lấy tất cả ($all = false) thì chỉ lọc các ngôn ngữ đang hoạt động
            if (!$all) {
                $query->where('status', 1);
            }

            $languages = $query->orderBy('is_default', 'desc')->get();

            $defaultLangObj = $languages->where('is_default', 1)->first();
            $defaultCode = $defaultLangObj?->code ?? 'vi';

            // Tạo chuỗi regex cho ngôn ngữ phụ
            $otherRegex = $languages->where('is_default', 0)->pluck('code')->implode('|');

            // Tạo chuỗi regex cho tất cả ngôn ngữ trong danh sách
            $activeRegex = $languages->pluck('code')->implode('|');

            // Mảng chứa danh sách mã code mặc định
            $defaultCodesArray = $languages->where('is_default', 1)->pluck('code')->toArray();

            return [
                'collection'   => $languages,
                'default_code' => $defaultCode,
                'other_codes'  => $languages->where('is_default', 0)->pluck('code')->toArray(),
                'other_regex'  => $otherRegex ?: 'd-u-m-m-y',
                'active_regex' => $activeRegex ?: 'vi',
                'defaults_map' => $defaultCodesArray
            ];
        });

        return $staticPllCache[$cacheKey];
    }
}

if (!function_exists('pll_clear_languages_cache')) {
    /**
     * Hàm duy nhất dùng để xóa sạch bộ nhớ đệm khi thay đổi DB
     */
    function pll_clear_languages_cache() {
        cache()->forget('pll_languages_data_active');
        cache()->forget('pll_languages_data_all');
    }
}

function getFlagList()
{
    $flags = [
        ['icon' => 'vn.png', 'name' => 'Tiếng Việt'],
        ['icon' => 'us.png', 'name' => 'English (US)'],
        // ['icon' => 'gb.png', 'name' => 'English (UK)'],
        ['icon' => 'jp.png', 'name' => '日本語'],
        // ['icon' => 'kr.png', 'name' => '한국어'],
        ['icon' => 'cn.png', 'name' => '简体中文'],
        ['icon' => 'de.png', 'name' => 'Tiếng Đức'],
        // ['icon' => 'fr.png', 'name' => 'Français'],
    ];

    // Chuyển đổi mảng các mảng thành mảng các đối tượng (object) để khớp với cú pháp $language->name
    return collect($flags)->map(function ($flag) {
        return (object) $flag;
    });
}

if (!function_exists('pll_the_languages')) {
    /**
     * Trả về hoặc hiển thị bộ chuyển đổi ngôn ngữ ngoài giao diện
     *
     * @param array $args Cấu hình tùy chọn hiển thị switcher
     * @return array|string|void
     */
    function pll_the_languages($args = [])
    {
        if (!function_exists('get_translated_url') || !function_exists('pll_get_languages_data')) {
            return;
        }

        // Cấu hình mặc định khớp với tài liệu đặc tả
        $defaults = [
            'dropdown'               => 0,
            'show_names'             => 1,
            'show_flags'             => 0,
            'echo'                   => 1,
            'hide_current'           => 0,
            'raw'                    => 0,
        ];
        $args = array_merge($defaults, $args);

        $pllData = pll_get_languages_data();
        $activeLanguages = $pllData['collection'] ?? [];
        $currentLang = frontend_locale(); // Mã ngôn ngữ hiện tại (vi, en...)

        if (empty($activeLanguages)) {
            return $args['raw'] ? [] : '';
        }

        // --- BƯỚC 1: XỬ LÝ DỮ LIỆU RAW ---
        $rawTranslations = [];
        foreach ($activeLanguages as $langObj) {
            $lng = $langObj->code;
            $translatedUrl = get_translated_url($lng);

            // Xác định xem có bản dịch hay không
            $noTranslation = empty($translatedUrl);

            // 🌟 Tính toán URL trang chủ chuẩn theo từng ngôn ngữ khi không có bài dịch
            if ($noTranslation) {
                if (function_exists('bm_apply_lang_prefix')) {
                    $fallbackHomeUrl = url('/' . ltrim(bm_apply_lang_prefix('', $lng), '/')) . '/';
                } else {
                    $fallbackHomeUrl = url($lng === 'vi' ? '/' : '/' . $lng . '/');
                }
            } else {
                $fallbackHomeUrl = $translatedUrl;
            }

            $rawTranslations[$lng] = [
                'id'             => $langObj->id,
                'slug'           => $lng,
                'name'           => $langObj->name,
                'url'            => $fallbackHomeUrl, // ✅ Đã trỏ đúng về Trang chủ của ngôn ngữ tương ứng
                'flag'           => get_template_directory_uri() . '/html/dist/images/language-' . $lng . '.png',
                'current_lang'   => ($lng === $currentLang),
                'no_translation' => $noTranslation,
            ];
        }

        // Nếu người dùng yêu cầu dữ liệu raw để tự xử lý giao diện bên ngoài
        if ($args['raw']) {
            return $rawTranslations;
        }

        // Lọc bỏ ngôn ngữ hiện tại nếu cấu hình hide_current được kích hoạt
        $renderLanguages = $rawTranslations;
        if ($args['hide_current']) {
            unset($renderLanguages[$currentLang]);
        }

        // --- BƯỚC 2: BUILD HTML THEO CONFIG COI ĐƯỢC ---
        ob_start();

        if ($args['dropdown']) {
            // Render giao diện dạng Dropdown (Dạng Select hoặc bọc HTML Custom)
            ?>
            <div class="bm-dropdown">
                <button class="bm-dropdown-toggle" type="button">
                    <?php if ($args['show_flags']): ?>
                        <img src="<?= $rawTranslations[$currentLang]['flag'] ?>" alt="<?= strtoupper($currentLang) ?>" width="28" height="20">
                    <?php endif; ?>
                    <?php if ($args['show_names']): ?>
                        <span><?= $rawTranslations[$currentLang]['name'] ?></span>
                    <?php endif; ?>
                </button>
                
                <ul class="bm-dropdown-menu">
                    <?php foreach ($renderLanguages as $lang): ?>
                        <?php if ($lang['slug'] !== $currentLang): ?>
                            <li class="bm-dropdown-item lang-item-<?= $lang['slug'] ?>">
                                <a href="<?= e($lang['url']) ?>">
                                    <?php if ($args['show_flags']): ?>
                                        <img src="<?= $lang['flag'] ?>" alt="<?= strtoupper($lang['slug']) ?>" width="28" height="20">
                                    <?php endif; ?>
                                    <?php if ($args['show_names']): ?>
                                        <span><?= $lang['name'] ?></span>
                                    <?php endif; ?>
                                </a>
                            </li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php
        } else {
            // Render giao diện danh sách thông thường (Chỉ in các thẻ <li> theo chuẩn Polylang)
            foreach ($renderLanguages as $lang) {
                $activeClass = $lang['current_lang'] ? ' current-lang' : '';
                ?>
                <li class="lang-item lang-item-<?= $lang['slug'] ?><?= $activeClass ?>">
                    <a href="<?= e($lang['url']) ?>">
                        <?php if ($args['show_flags']): ?>
                            <img src="<?= $lang['flag'] ?>" alt="<?= strtoupper($lang['slug']) ?>" width="28px" height="20px" style="margin-right: 5px; vertical-align: middle;">
                        <?php endif; ?>
                        <?php if ($args['show_names']): ?>
                            <?= $lang['name'] ?>
                        <?php endif; ?>
                    </a>
                </li>
                <?php
            }
        }

        $html = ob_get_clean();

        // Xuất dữ liệu ra màn hình dựa trên tham số echo
        if ($args['echo']) {
            echo $html;
        } else {
            return $html;
        }
    }
}

if (!function_exists('theme_lang_path')) {
    function theme_lang_path(string $lang, string $file): ?string
    {
        $path = get_template_directory() . "lang/{$lang}/{$file}.php";
        return file_exists($path) ? $path : null;
    }
}