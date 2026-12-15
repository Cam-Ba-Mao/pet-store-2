<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Modules\Post\Models\PostModel;
use BmAdmin\Modules\Post\Models\PostCategoryModel;

if (!function_exists('get_posts')) {
    /**
     * Lấy danh sách bài viết (có thể phân trang).
     *
     * @param array $args
     *     - posts_per_page: int|null
     *     - category: int|string|null
     *     - order: 'asc'|'desc'
     *     - orderby: string
     *     - with_categories: bool
     *     - search: string|null
     *     - paginate: bool
     *     - lang: string|null (ngôn ngữ cần lọc, mặc định là ngôn ngữ hiện tại)
     * @return \Illuminate\Support\Collection|\Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    function get_posts(array $args = [])
    {
        $defaults = [
            'posts_per_page' => null,
            'category'       => null,
            'tag'            => null, // 🟢 Thêm default tag
            'order'          => 'desc',
            'orderby'        => 'created_at',
            'with_categories'=> false,
            'search'         => null,
            'paginate'       => false,
            'lang'           => frontend_locale(),
        ];

        $args = array_merge($defaults, $args);

        $query = PostModel::query()
            ->select('bm_posts.*')
            ->where('bm_posts.status', 'publish');
        
        // 🟢 Đẩy logic lọc ngôn ngữ cho plugin móc vô thông qua filter
        $query = apply_filters('posts_filter_by_lang', $query, $args);

        if ($args['with_categories']) {
            $query->with('categories');
        }

        if ($args['category']) {
            $query->whereHas('categories', function ($q) use ($args) {
                if (is_numeric($args['category'])) {
                    $q->where('id', $args['category']);
                } else {
                    $q->where('slug', $args['category']);
                }
            });
        }

        if ($args['tag']) {
            $query->whereHas('tags', function ($q) use ($args) {
                if (is_numeric($args['tag'])) {
                    $q->where('bm_post_tags.id', $args['tag']);
                } else {
                    $q->where('bm_post_tags.slug', $args['tag']);
                }
            });
        }

        if ($args['search']) {
            $keyword = $args['search'];
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'LIKE', "%$keyword%")
                ->orWhere('content', 'LIKE', "%$keyword%");
            });
        }

        $query->orderBy($args['orderby'], $args['order']);

        if ($args['paginate']) {
            $perPage = is_numeric($args['posts_per_page']) && $args['posts_per_page'] > 0
                ? (int) $args['posts_per_page']
                : 10;
            return $query->paginate($perPage);
        } elseif (!is_null($args['posts_per_page'])) {
            $query->limit($args['posts_per_page']);
        }

        return $query->get();
    }
}

if (!function_exists('get_post')) {
    /**
     * Lấy dữ liệu của một bài viết cụ thể.
     * Nếu không truyền tham số, tự động lấy bài viết hiện tại trong Global State (is_single).
     *
     * @param int|string|\BmAdmin\Modules\Post\Models\PostModel|null $post
     * @return \BmAdmin\Modules\Post\Models\PostModel|null
     */
    function get_post($post = null)
    {
        // 1. Nếu không truyền gì vào, cố gắng lấy từ Global State
        if (is_null($post)) {
            if (config('is_single') && config('current_post_id')) {
                if (config()->has('queried_object')) {
                    return config('queried_object');
                }
                $post = config('current_post_id');
            } else {
                return null;
            }
        }

        // 2. Nếu $post truyền vào đã là một Instance của PostModel
        if ($post instanceof PostModel) {
            if (empty($post->url)) {
                $post->url = get_post_link($post);
            }
            return $post;
        }

        // 3. Nếu truyền vào ID (Số) hoặc Slug (Chuỗi) thì Query database
        $postResult = null;
        if (is_numeric($post)) {
            $postResult = PostModel::with('categories', 'author')->find($post);
        } elseif (is_string($post)) {
            $postResult = PostModel::with('categories', 'author')->where('slug', $post)->first();
        }

        // 4. Gán URL động thông qua helper get_post_link()
        if ($postResult) {
            $postResult->url = get_post_link($postResult);
            return $postResult;
        }

        return null;
    }
}

if (!function_exists('get_post_link')) {
    function get_post_link($id)
    {
        return get_permalink($id, 'post');
    }
}

if (!function_exists('get_primary_category')) {
    /**
     * Lấy chuyên mục chính (primary category) của bài viết
     *
     * @param int $post_id
     * @param string|null $lang
     * @return \BmAdmin\Modules\Post\Models\PostCategoryModel|object
     */
    function get_primary_category($post_id, $lang = null)
    {
        $useLang = $lang ?? frontend_locale();

        $post = \BmAdmin\Modules\Post\Models\PostModel::with('categories')->find($post_id);

        if ($post && $post->categories->isNotEmpty()) {
            // Tìm category có pivot is_primary == 1 trong Collection
            $category = $post->categories->firstWhere('pivot.is_primary', 1) 
                        ?? $post->categories->first();

            $category->url = get_category_link($category, $useLang);
            return $category;
        }

        return (object) [
            'title' => __('theme::global.Chưa có chuyên mục'),
            'url' => url('/'),
        ];
    }
}

if (!function_exists('get_post_categories')) {
    /**
     * Lấy tất cả danh mục của bài viết
     *
     * @param int $post_id
     * @param string|null $lang
     * @return \Illuminate\Support\Collection
     */
    function get_post_categories($post_id, $lang = null)
    {
        $useLang = $lang ?? frontend_locale();

        $post = \BmAdmin\Modules\Post\Models\PostModel::with('categories')->find($post_id);

        if (!$post || $post->categories->isEmpty()) {
            return collect();
        }

        return $post->categories->map(function ($category) use ($useLang) {
            $category->url = get_category_link($category, $useLang);
            return $category;
        });
    }
}

if (!function_exists('post_password_required')) {
    function post_password_required($post = null, $type = 'post') {
        if (is_numeric($post)) {
            $modelClass = ($type === 'page') 
                ? \BmAdmin\Modules\Page\Models\PageModel::class 
                : \BmAdmin\Modules\Post\Models\PostModel::class;
            $post = $modelClass::find($post);
        }

        // Nếu bài viết không tồn tại hoặc không cài pass -> Cho xem luôn
        if (!$post || empty($post->post_password)) {
            return false;
        }

        $key = $type . '_' . $post->id;
        $unlocked = session()->get('unlocked_posts', []);

        // 🔍 SO SÁNH: Pass trong Session của user CÓ BẰNG Pass hiện tại trong DB không?
        if (isset($unlocked[$key]) && $unlocked[$key] === $post->post_password) {
            return false; // Trùng khớp -> Cho phép xem
        }

        return true; // Không trùng (hoặc chưa nhập) -> Khóa lại
    }
}

if (!function_exists('get_the_password_form')) {
    /**
     * Trả về HTML Form nhập mật khẩu
     *
     * @param  object  $item
     * @param  string  $type
     * @return string
     */
    function get_the_password_form($item, string $type = 'post'): string
    {
        // Lấy prefix ngôn ngữ hiện tại (vd: 'de', 'en')
        $currentLang = app()->getLocale(); 
        
        // Tạo action URL có chứa prefix ngôn ngữ (vd: /de/post-password-verify)
        $actionUrl = url($currentLang . '/post-password-verify');

        // $csrfToken = csrf_token();

        // Lấy thông báo lỗi an toàn
        $errorMsg = '';
        if (session()->has('errors')) {
            $errorMsg = session('errors')->first('post_password');
        }

        $errorHtml = $errorMsg 
            ? '<p style="color: red; font-size: 14px; margin-bottom: 10px;">' . e($errorMsg) . '</p>' 
            : '';

        $title = __('client::global.Nội dung này được bảo mật');
        $description = __('client::global.Vui lòng nhập mật khẩu để xem tiếp.');
        $buttonText = __('client::global.Xác nhận'); 

        return '
        <div class="bm-post-password-form-wrapper" style="max-width: 500px; margin: 40px auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;">
            <h3 style="margin-top: 0;">' . e($title) . '</h3>
            <p style="margin-bottom: 12px; color: #555;">' . e($description) . '</p>
            ' . $errorHtml . '
            <form action="' . e($actionUrl) . '" method="POST">
                <input type="hidden" name="id" value="' . e($item->id) . '">
                <input type="hidden" name="type" value="' . e($type) . '">
                
                <div style="margin-bottom: 15px;">
                    <input type="password" name="password" required style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box;">
                </div>
                <button type="submit" style="padding: 10px 20px; background-color: #007bff; color: #fff; border: none; border-radius: 4px; cursor: pointer;">
                    ' . e($buttonText) . '
                </button>
            </form>
        </div>';
    }
}