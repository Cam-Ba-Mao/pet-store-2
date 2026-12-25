<?php
namespace BmContent\Plugins\Woocommerce\Models\Concerns;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\DB;

/**
 * Lọc theo ngôn ngữ đang xem. Mục chưa gắn ngôn ngữ thì hiện ở mọi ngôn ngữ.
 */
trait InLang
{
    public function scopeInLang($query, $lang)
    {
        if (!$lang || !function_exists('pll_get_languages_data')) {
            return $query;
        }

        $table = $this->getTable();
        $type = $table === 'bm_products' ? 'product' : 'product_category';

        return $query->whereNotExists(fn ($sub) => $sub->select(DB::raw(1))
            ->from('bm_translations')
            ->whereColumn('bm_translations.object_id', $table . '.id')
            ->where('bm_translations.object_type', $type)
            ->where('bm_translations.lang', '!=', $lang));
    }
}
