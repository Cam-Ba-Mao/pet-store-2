<?php
namespace BmContent\Plugins\Woocommerce\Client\Pages;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmContent\Plugins\Woocommerce\Models\ProductCategoryModel;
use BmContent\Plugins\Woocommerce\Models\ProductModel;

class Archive
{
    public static function init()
    {
        add_action('bm_content_product_category', [self::class, 'contentCategory']);
        add_action('bm_enqueue_scripts', [self::class, 'enqueueAssets']);
    }

    public static function enqueueAssets()
    {
        if (is_product_category() || is_page_template('page-templates/shop')) {
            bm_enqueue_style('category-product', plugin_url('woocommerce/html/dist/css/pages/category-product.min.css'), true);
            bm_enqueue_script('category-product', plugin_url('woocommerce/html/dist/js/pages/category-product.min.js'), true);
        }
    }

    public static function contentCategory($id)
    {
        $lang = frontend_locale();
        $activeCategory = is_product_category() ? get_queried_object() : null;
        $priceRanges = self::priceRanges();

        $filters = [];
        foreach (['q', 'price', 'sort'] as $key) {
            $value = request()->query($key);
            $filters[$key] = is_string($value) ? trim($value) : '';
        }
        if (!isset($priceRanges[$filters['price']])) {
            $filters['price'] = '';
        }

        $query = ProductModel::where('bm_products.status', 'publish')
            ->with('variations')
            ->inLang($lang)
            ->when($activeCategory, fn ($q) => $q->whereHas('categories', fn ($c) => $c->where('id', $activeCategory->id)))
            ->when($filters['q'] !== '', function ($q) use ($filters) {
                $like = '%' . addcslashes($filters['q'], '%_\\') . '%';
                $q->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('sku', 'like', $like));
            });

        if ($filters['price'] !== '') {
            [$min, $max] = explode('-', $filters['price']);
            $query->whereRaw(ProductModel::PRICE_SQL . ' >= ?', [(int) $min]);
            if ($max !== '') {
                $query->whereRaw(ProductModel::PRICE_SQL . ' <= ?', [(int) $max]);
            }
        }

        match ($filters['sort']) {
            'price_asc'  => $query->orderByRaw(ProductModel::PRICE_SQL . ' asc'),
            'price_desc' => $query->orderByRaw(ProductModel::PRICE_SQL . ' desc'),
            'name'       => $query->orderBy('title'),
            default      => null,
        };

        woocommerce_get_template('category/content', [
            'products'       => $query->orderByDesc('id')->paginate(max(1, (int) get_option('product_per_page') ?: 12))->appends(array_filter($filters)),
            'categories'     => ProductCategoryModel::inLang($lang)
                ->whereHas('products', fn ($q) => $q->where('status', 'publish'))
                ->orderBy('title')->get(),
            'activeCategory' => $activeCategory,
            'filters'        => $filters,
            'priceRanges'    => $priceRanges,
        ]);
    }

    /**
     * Các khoảng giá để lọc: 'từ-đến' => nhãn. Đổi bằng filter woocommerce_price_steps.
     */
    private static function priceRanges(): array
    {
        $steps = apply_filters('woocommerce_price_steps', [100000, 300000, 500000]);
        $first = $steps[0];
        $last = end($steps);

        $ranges = ["0-$first" => __('woocommerce::global.Dưới :price', ['price' => woocommerce_price($first)])];
        for ($i = 1; $i < count($steps); $i++) {
            $ranges[$steps[$i - 1] . '-' . $steps[$i]] = woocommerce_price($steps[$i - 1]) . ' – ' . woocommerce_price($steps[$i]);
        }
        $ranges["$last-"] = __('woocommerce::global.Trên :price', ['price' => woocommerce_price($last)]);

        return $ranges;
    }
}
