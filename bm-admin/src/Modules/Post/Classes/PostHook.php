<?php
namespace BmAdmin\Modules\Post\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Modules\Post\Models\PostModel;
use Illuminate\Support\Facades\View;

class PostHook {
    public static function init() {
        add_action('bm_ajax_add_category', [self::class, 'ajax_add_category']);
        add_action('bm_ajax_add-tag', [self::class, 'ajax_add_tag']);

        if(TAXONOMY == 'post') {
            self::initFields();
        }
    }

    public static function initFields() {
        $fields_right = ['attributes', 'category', 'tag'];

        // Lấy folder upload dự phòng nếu chưa có
        $folderUpload =  get_folder_upload(TAXONOMY);

        foreach($fields_right as $field) {
            // Thêm $folderUpload vào câu lệnh use của closure
            add_action(SCREEN_ID . '_metabox_right', function($object = null, $allPosts = []) use ($field, $folderUpload) {
                if (empty($object) || !is_object($object)) {
                    $object = new \stdClass();
                    $object->title = '';
                    $object->slug = '';
                    $object->content = '';
                    $object->excerpt = '';
                    $object->user_id = session('user_id') ?? 0;
                    $object->status = 'draft';
                    $object->post_password = '';
                }

                if (View::exists("post::metabox.$field")) {
                    // Lấy danh sách users nếu view attributes cần dùng
                    $users = \BmAdmin\Core\Services\PostPolicy::authors(TAXONOMY, $object->user_id ?? null);

                    echo View::make("post::metabox.$field", [
                        'object'       => $object,
                        'post'         => $object, // Truyền thêm biến $post để tương thích các file blade bạn mới tách
                        'users'        => $users,
                        'folderUpload' => $folderUpload,
                    ])->render();
                }
            }, 9, 2);
        } 
    }

    public static function ajax_add_category($request) {
        if ($denied = bm_ajax_guard([['post_category', 'create']])) return $denied;

        $categoryName = trim((string) $request->input('name'));
        if ($categoryName === '') {
            return response()->json(['success' => false, 'message' => 'Tên danh mục không được để trống'], 422);
        }

        $parentID = $request->input('parentid');
        $slug = \Str::slug($categoryName);

        // Kiểm tra slug trùng
        $slugBase = \Str::slug($categoryName);
        $slug = $slugBase;
        $counter = 1;

        while (\BmAdmin\Modules\Post\Models\PostCategoryModel::where('slug', $slug)->exists()) {
            $slug = $slugBase . '-' . $counter;
            $counter++;
        }

        $parentID = $request->input('parentid');
        if ($parentID === 'null' || $parentID === '' || $parentID === null) {
            $parentID = null;
        }

        $cat = \BmAdmin\Modules\Post\Models\PostCategoryModel::create([
            'title' => $categoryName,
            'slug' => $slug,
            'parent_id' => $parentID ?: null,
            'description' => null,
        ]);

        // Render lại danh sách select option
        $categories = \BmAdmin\Modules\Post\Models\PostCategoryModel::orderBy('title')->get();
        $listCatHtml = view('post::partials._category_select', [
            'categories' => $categories
        ])->render();

        return response()->json([
            'success' => true,
            'data' => [
                'cat_id' => $cat->id,
                'parent_id' => $cat->parent_id,
                'list_cat' => $listCatHtml
            ]
        ]);
    }

    public static function ajax_add_tag($request) {
        if ($denied = bm_ajax_guard([['post', 'create'], ['post', 'edit']])) return $denied;

        $type = $request->input('type', 'add'); // mặc định là thêm mới
        $tagIds = $request->input('tag_ids', []); // danh sách id thẻ đã chọn

        // Lấy view partials cho tag checklist
        $renderTagChecklist = function($selectedTags) {
            return view('post::partials._tag_checklist', [
                'tags' => $selectedTags
            ])->render();
        };

        // Nếu nó là string, ép thành mảng
        if (!is_array($tagIds)) {
            // Giả sử các id cách nhau bằng dấu phẩy
            $tagIds = explode(',', $tagIds);
            // Nếu có thể bị khoảng trắng, trim từng phần
            $tagIds = array_map('trim', $tagIds);
        }

        // ========== 1. Tìm kiếm thẻ ==========
        if ($type === 'search') {
            $keyword = trim($request->input('name', ''));
            $tags = \BmAdmin\Modules\Post\Models\TagModel::query()
                ->when($keyword, function($q) use ($keyword) {
                    $q->where('title', 'like', '%' . $keyword . '%');
                })
                ->whereNotIn('id', $tagIds)
                ->orderBy('title')
                ->limit(10)
                ->get();

            $listHtml = view('post::partials._tag_suggestion_list', [
                'tags' => $tags
            ])->render();

            return response()->json([
                'success' => true,
                'data' => [
                    'list' => $listHtml
                ]
            ]);
        }

        // ========== 2. Danh sách thẻ phổ biến ==========
        if ($type === 'list') {
            // Ví dụ: lấy theo số lần post gắn tag
            $tags = \BmAdmin\Modules\Post\Models\TagModel::withCount('posts')
                ->orderByDesc('posts_count')
                ->limit(20)
                ->get();

            $listHtml = view('post::partials._tag_cloud', [
                'tags' => $tags
            ])->render();

            return response()->json([
                'success' => true,
                'data' => [
                    'list' => $listHtml
                ]
            ]);
        }

        // ========== 3. Thêm mới hoặc chọn lại ==========
        $tagName = trim($request->input('name'));
        $tagName = trim($tagName, " \t\n\r\0\x0B,");
        
        if ($tagName === '') {
            return response()->json([
                'success' => false,
                'message' => 'Tên thẻ không được để trống'
            ]);
        }

        // Kiểm tra đã tồn tại chưa
        $tag = \BmAdmin\Modules\Post\Models\TagModel::where('title', $tagName)->first();
        if (! $tag) {
            // Tạo slug duy nhất
            $slugBase = \Str::slug($tagName);
            $slug = $slugBase;
            $counter = 1;
            while (\BmAdmin\Modules\Post\Models\TagModel::where('slug', $slug)->exists()) {
                $slug = $slugBase . '-' . $counter;
                $counter++;
            }

            $tag = \BmAdmin\Modules\Post\Models\TagModel::create([
                'title' => $tagName,
                'slug' => $slug,
                'description' => null,
            ]);
        }

        // Lấy lại toàn bộ tag đã chọn
        $selectedTags = \BmAdmin\Modules\Post\Models\TagModel::whereIn('id', array_merge($tagIds, [$tag->id]))->get();

        $listTagHtml = view('post::partials._tag_checklist_wrap', [
            'tags' => $selectedTags
        ])->render();

        return response()->json([
            'success' => true,
            'data' => [
                'tag_id' => $tag->id,
                'list_tag' => $listTagHtml
            ]
        ]);
    }
}