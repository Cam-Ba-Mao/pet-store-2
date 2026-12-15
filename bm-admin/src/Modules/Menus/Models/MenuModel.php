<?php
namespace BmAdmin\Modules\Menus\Models;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Database\Eloquent\Model;

class MenuModel extends Model
{
    protected $table = 'bm_menus';
    protected $fillable = [
        'title', 'icon', 'class', 'target', 'slug', 'parent_id', 'menu_order', 
        'active', 'location', 'lang', 'type', 'object_id'
    ];

    public function children()
    {
        return $this->hasMany(MenuModel::class, 'parent_id')->orderBy('menu_order');
    }

    public function parent()
    {
        return $this->belongsTo(MenuModel::class, 'parent_id');
    }

    // Hàm sinh URL tự động theo kiểu WordPress (Đã đồng bộ Đa ngôn ngữ)
    public function getUrlAttribute()
    {
        // Lấy ngôn ngữ hiện tại của menu item này (hoặc fallback về frontend_locale)
        $useLang = $this->lang ?? (function_exists('frontend_locale') ? frontend_locale() : app()->getLocale());
        $originalSlug = $this->slug ?? '#';
        $hasTrailingSlash = str_ends_with($originalSlug, '/'); // Kiểm tra trong DB có kết thúc bằng / hay không

        $finalUrl = '#';

        switch ($this->type) {
            case 'page':
                $page = \BmAdmin\Modules\Page\Models\PageModel::find($this->object_id);
                $finalUrl = $page ? get_permalink($page, 'page') : '#';
                break;
                
            case 'post':
                $post = \BmAdmin\Modules\Post\Models\PostModel::find($this->object_id);
                $finalUrl = $post ? get_permalink($post, 'post') : '#';
                break;

            case 'category':
                $category = \BmAdmin\Modules\Post\Models\PostCategoryModel::find($this->object_id);
                $finalUrl = $category ? get_category_link($category, $useLang) : '#';
                break;
                
            case 'custom':
            default:
                if ($originalSlug !== '#' && !str_contains($originalSlug, '://') && function_exists('bm_apply_lang_prefix')) {
                    $finalUrl = url(bm_apply_lang_prefix($originalSlug, $useLang));
                } else {
                    $finalUrl = $originalSlug;
                }
                break;
        }

        // Nếu trong DB có slash cuối và URL sinh ra không phải '#' thì đảm bảo giữ lại dấu slash '/'
        if ($hasTrailingSlash && $finalUrl !== '#' && !str_ends_with($finalUrl, '/')) {
            $finalUrl .= '/';
        }

        return $finalUrl;
    }

}
