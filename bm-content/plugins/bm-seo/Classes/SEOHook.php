<?php
namespace BmContent\Plugins\BmSEO\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;

class SEOHook
{
    public static function init()
    {
        // 1. Cấu hình luật validate và loại bỏ chúng khỏi mảng dữ liệu update của Core
        add_filter(TAXONOMY . '_validation_rules', [self::class, 'extendValidationRules']);

        // 2. Lắng nghe hành động lưu dữ liệu (Cả Store và Update)
        add_action('save_post', [self::class, 'saveSEOData'], 10, 3);
        // Lắng nghe action save cho taxonomy/category
        add_action('save_category', [self::class, 'saveCategoryTagSEOData'], 10, 2);
        add_action('save_tag', [self::class, 'saveCategoryTagSEOData'], 10, 2);

        // 3. Lắng nghe hành động xóa dữ liệu để dọn dẹp bảng phẳng
        add_action('delete_post_language', [self::class, 'deleteSEOData'], 10, 2);
        add_action('delete_page_language', [self::class, 'deleteSEOData'], 10, 2);

        // 4. Hook hiển thị Metabox SEO
        add_action(SCREEN_ID . '_metabox_left', [self::class, 'metaboxSEO']);
        add_action(SCREEN_ID . '_attributes_fields', [self::class, 'addattributeNoIndex']);
        // 🔥 Tách riêng 2 hook dành cho Add (Div) và Edit (Table Row)
        add_action(TAXONOMY . '_add_form_fields', [self::class, 'renderCategoryAddSEOFields']);
        add_action(TAXONOMY . '_edit_form_fields', [self::class, 'renderCategoryEditSEOFields']);
    }

    public static function addattributeNoIndex($object) {
        if (View::exists("bm-seo::metabox")) {
            if (is_array($object)) {
                $object = (object) $object; 
            }
            
            echo View::make("bm-seo::admin.fields.robots-noindex", [
                'object' => $object,
            ])->render();
        }
    }

    /**
     * Render SEO dạng <div class="bm-form-field"> khi THÊM MỚI Category
     */
    public static function renderCategoryAddSEOFields() 
    {
        if (View::exists("bm-seo::admin.fields.category-add-fields")) {
            echo View::make("bm-seo::admin.fields.category-add-fields")->render();
        }
    }

    /**
     * Render SEO dạng <tr></tr> khi CHỈNH SỬA Category
     */
    public static function renderCategoryEditSEOFields($object = null) 
    {
        if ($object && isset($object->id)) {
            $seoData = DB::table('bm_seo_indexable')
                ->where('object_id', $object->id)
                ->where('object_type', TAXONOMY)
                ->first();

            if ($seoData) {
                $object->seo_title = $seoData->seo_title;
                $object->meta_desc = $seoData->meta_desc;
                $object->is_robots_noindex = $seoData->is_robots_noindex;
            }
        }

        if (View::exists("bm-seo::admin.fields.category-fields")) {
            echo View::make("bm-seo::admin.fields.category-fields", ['object' => $object])->render();
        }
    }

    /**
     * Hiển thị Metabox ngoài view edit/create (Dùng duy nhất 1 hàm này)
     */
    public static function metaboxSEO($object = null) {
        if (View::exists("bm-seo::metabox")) {
            if ($object && isset($object->id)) {
                // Nhận diện loại object (post, page, hay category)
                $objectType = defined('TAXONOMY') && TAXONOMY === 'post_category' ? 'post_category' : ((TAXONOMY === 'post') ? 'post' : 'page');

                $seoData = DB::table('bm_seo_indexable')
                    ->where('object_id', $object->id)
                    ->where('object_type', $objectType)
                    ->first();

                if ($seoData) {
                    $object->seo_title = $seoData->seo_title;
                    $object->meta_desc = $seoData->meta_desc;
                    $object->is_robots_noindex = $seoData->is_robots_noindex;
                }
            }

            echo View::make("bm-seo::metabox", ['object' => $object])->render();
        }
    }
    
    /**
     * Đồng bộ cấu hình luật validation
     */
    public static function extendValidationRules($rules)
    {
        $rules['seo_title'] = 'nullable|string|max:255';
        $rules['meta_desc'] = 'nullable|string|max:300';
        return $rules;
    }

    /**
     * Tự động bứng và lưu trữ dữ liệu bài viết/trang vào bảng bm_seo_indexable
     */
    public static function saveSEOData($objectId, $modelInstance, $isNew = false)
    {
        $request = request();
        
        $className = get_class($modelInstance);
        $objectType = 'post';
        if (str_contains($className, 'PageModel')) {
            $objectType = 'page';
        }

        $seoTitle = $request->input('seo_title') ?: $modelInstance->title;
        $metaDesc = $request->input('meta_desc') ?: (
            $request->input('excerpt') ?: \Illuminate\Support\Str::limit(strip_tags($modelInstance->content), 160)
        );

        $isRobotsNoindex = $request->has('noindex') ? 1 : 0;

        DB::table('bm_seo_indexable')->updateOrInsert(
            [
                'object_id'   => $objectId,
                'object_type' => $objectType
            ],
            [
                'seo_title'          => $seoTitle,
                'meta_desc'          => $metaDesc,
                'is_robots_noindex'  => $isRobotsNoindex,
                'updated_at'         => now(),
                'created_at'         => DB::raw($isNew ? 'NOW()' : 'created_at') 
            ]
        );

        if (isset($modelInstance->seo_title)) { unset($modelInstance->seo_title); }
        if (isset($modelInstance->meta_desc)) { unset($modelInstance->meta_desc); }
    }

    /**
     * Tự động lưu dữ liệu Category, Tag vào bảng bm_seo_indexable
     */
    public static function saveCategoryTagSEOData($categoryId, $categoryModel)
    {
        $request = request();

        $seoTitle = $request->input('seo_title') ?: $categoryModel->title;
        $metaDesc = $request->input('meta_desc') ?: \Illuminate\Support\Str::limit(strip_tags($categoryModel->description), 160);
        $isRobotsNoindex = $request->has('noindex') ? 1 : 0;

        DB::table('bm_seo_indexable')->updateOrInsert(
            [
                'object_id'   => $categoryId,
                'object_type' => TAXONOMY
            ],
            [
                'seo_title'         => $seoTitle,
                'meta_desc'         => $metaDesc,
                'is_robots_noindex' => $isRobotsNoindex,
                'updated_at'        => now(),
                'created_at'        => now()
            ]
        );
    }

    /**
     * Xóa dữ liệu SEO khi bài viết/trang bị xóa hẳn
     */
    public static function deleteSEOData($objectId, $taxonomy)
    {
        DB::table('bm_seo_indexable')
            ->where('object_id', $objectId)
            ->where('object_type', $taxonomy)
            ->delete();
    }
}