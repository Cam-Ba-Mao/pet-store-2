<?php
namespace BmAdmin\Modules\Menus\Models;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Modules\Menus\Classes\NavMenu;
use Illuminate\Database\Eloquent\Model;

class MenuModel extends Model
{
    protected $table = 'bm_menus';
    protected $fillable = [
        'title', 'icon', 'class', 'target', 'slug', 'parent_id', 'menu_order', 
        'active', 'location', 'lang', 'type', 'object_id',
        'attr_title', 'rel', 'description'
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

        if ($this->type !== 'custom') {
            return NavMenu::objectUrl($this->type, $this->object_id, $useLang);
        }

        // Neo (#abc), tel:, mailto:, //cdn... giữ nguyên, không thêm tên miền hay tiền tố ngôn ngữ
        if (preg_match('~^(#|//|[a-z][a-z0-9+.-]*:)~i', $originalSlug)) {
            return $originalSlug;
        }

        $finalUrl = function_exists('bm_apply_lang_prefix')
            ? url(bm_apply_lang_prefix($originalSlug, $useLang))
            : $originalSlug;

        // Nếu trong DB có slash cuối và URL sinh ra không phải '#' thì đảm bảo giữ lại dấu slash '/'
        if ($hasTrailingSlash && $finalUrl !== '#' && !str_ends_with($finalUrl, '/')) {
            $finalUrl .= '/';
        }

        return $finalUrl;
    }

}
