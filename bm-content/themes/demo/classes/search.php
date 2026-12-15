<?php
class PageSearch
{
    public static function init()
    {
        add_action('bm_content_page_search', [self::class, "contentPageSearch"]);
        add_filter('form_search_args', [self::class, "customFormSearchArgs"]);
    }

    public static function contentPageSearch($id = null)
    {
        $keyword = request('s');
        $perPage = get_option('posts_per_page');

        $postsQuery = \BmAdmin\Modules\Post\Models\PostModel::where('status', 'publish');

        // Kiểm tra Plugin BmLang có bật & bảng bm_translations có tồn tại không
        $hasTranslationPlugin = function_exists('frontend_locale') && \Illuminate\Support\Facades\Schema::hasTable('bm_translations');

        if ($keyword) {
            // Xử lý loại bỏ khoảng trắng và dấu gạch chéo dư thừa
            $trimmedKeyword = trim($keyword, " \t\n\r\0\x0B/");

            // Nếu keyword chứa đường dẫn (vd: en/philosophy-and-spirituality/human-agency)
            // Lấy phần tử cuối cùng làm slug (vd: human-agency)
            $slug = basename($trimmedKeyword); 

            // 1. Tìm kiếm theo tiêu đề HOẶC theo slug
            $postsQuery->where(function ($query) use ($keyword, $slug) {
                $query->where('title', 'LIKE', "%{$keyword}%")
                      ->orWhere('slug', $slug)
                      ->orWhere('slug', 'LIKE', "%{$keyword}%"); 
                      // ->orWhere('content', 'LIKE', "%{$keyword}%");
            });

            // 2. Nếu có plugin đa ngôn ngữ -> Lọc chỉ lấy những bài thuộc ngôn ngữ hiện tại
            if ($hasTranslationPlugin) {
                $currentLang = frontend_locale();

                // Lấy danh sách post_id thuộc ngôn ngữ hiện tại trong bảng translations
                $validPostIds = \Illuminate\Support\Facades\DB::table('bm_translations')
                    ->where('object_type', 'post')
                    ->where('lang', $currentLang)
                    ->pluck('object_id')
                    ->toArray();

                $postsQuery->whereIn('id', $validPostIds);
            }
        }

        // Phân trang & giữ query string
        $posts = $postsQuery->with('categories')
            ->latest()
            ->paginate($perPage)
            ->appends(request()->query());

        get_template_part('template-parts/search/content', [
            'keyword' => $keyword, 
            'posts'   => $posts, 
            'id'      => $id
        ]);
    }

    public static function customFormSearchArgs($args) {
        $pageID = get_page_id_by_template('page-templates/search');
        if($pageID) {
            // Nếu hàm get_translated_url hoặc get_page_link khả dụng
            $link = get_page_link($pageID);
            if (function_exists('get_translated_url')) {
                $translatedLink = get_translated_url(frontend_locale());
                if ($translatedLink) {
                    $link = $translatedLink;
                }
            }
            $args['formAction'] = $link;   
        }
        
        return $args;           
    }
}

PageSearch::init();