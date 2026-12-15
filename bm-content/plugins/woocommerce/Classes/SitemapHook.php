<?php
namespace BmContent\Plugins\Woocommerce\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmContent\Plugins\BmEcommerce\Models\ProductModel;
use BmContent\Plugins\BmEcommerce\Models\ProductCategoryModel;

class SitemapHook
{
    public static function init()
    {
        // 1. Đăng ký route sitemap sản phẩm
        add_filter('bm_sitemap_registered_routes', [self::class, 'registerSitemapRoute']);

        // 2. Thêm Checkbox cấu hình trong Admin BmSEO
        add_action('bm_sitemap_posttypes_settings_checkbox', [self::class, 'renderAdminCheckbox']);

        // 3. Thêm Product Sitemap vào Sitemap Index (/sitemap.xml)
        add_filter('bm_sitemap_index_items', [self::class, 'appendSitemapIndex'], 10, 2);

        // 4. Render nội dung URL cho /product-sitemap.xml
        add_filter('bm_sitemap_urls_product', [self::class, 'renderProductSitemapUrls'], 10, 2);

        // 5. Thêm danh sách sản phẩm vào /llms.txt
        add_filter('bm_llms_content', [self::class, 'appendLlmsContent']);
    }

    public static function registerSitemapRoute($routes)
    {
        $routes[] = '/product-sitemap.xml';
        return $routes;
    }

    public static function renderAdminCheckbox($enabledPosttypes)
    {
        $isChecked = in_array('product', $enabledPosttypes) ? 'checked' : '';
        echo '<li>
            <div>
                <input type="checkbox" name="posttypes[]" value="product" id="posttypes[product]" '.$isChecked.'>
                <label for="posttypes[product]">Sản phẩm</label>
            </div>
        </li>';
    }

    public static function appendSitemapIndex($sitemaps, $enabledPosttypes)
    {
        if (in_array('product', $enabledPosttypes) && class_exists(ProductModel::class)) {
            $lastProduct = ProductModel::where('status', 'publish')->latest('updated_at')->first();
            $sitemaps[] = [
                'loc' => url('/product-sitemap.xml'),
                'lastmod' => $lastProduct ? $lastProduct->updated_at->toAtomString() : now()->toAtomString(),
            ];
        }
        return $sitemaps;
    }

    public static function renderProductSitemapUrls($urls, $enabledPosttypes)
    {
        if (!in_array('product', $enabledPosttypes) || !class_exists(ProductModel::class)) {
            return $urls;
        }

        // 1. Lấy danh sách sản phẩm
        $products = ProductModel::where('status', 'publish')->get();
        foreach ($products as $product) {
            $isNoindex = get_product_meta($product->id, 'noindex', true);
            if ($isNoindex == '1') continue;

            $lang = function_exists('get_translation') ? optional(get_translation($product->id, 'product'))->lang : null;
            $permalink = $lang ? get_permalink($product, 'product', $lang) : get_permalink($product, 'product');

            $urls[] = [
                'loc' => $permalink,
                'lastmod' => $product->updated_at->toAtomString(),
                'changefreq' => 'weekly',
                'priority' => '0.7',
            ];
        }

        // 2. Lấy danh mục sản phẩm
        if (class_exists(ProductCategoryModel::class)) {
            $productCats = ProductCategoryModel::all();
            $prodCatBase = get_option('product_category_base', 'product-category');

            foreach ($productCats as $pCat) {
                $lang = function_exists('get_translation') ? optional(get_translation($pCat->id, 'product_category'))->lang : null;
                $path = $prodCatBase . '/' . $pCat->slug;

                if ($lang && function_exists('bm_apply_lang_prefix')) {
                    $path = bm_apply_lang_prefix($path, $lang);
                }

                $urls[] = [
                    'loc' => url($path),
                    'lastmod' => $pCat->updated_at->toAtomString(),
                    'changefreq' => 'weekly',
                    'priority' => '0.8',
                ];
            }
        }

        return $urls;
    }

    public static function appendLlmsContent($content)
    {
        if (class_exists(ProductModel::class)) {
            $products = ProductModel::where('status', 'publish')->latest()->get();
            if ($products->count() > 0) {
                $content .= "## Sản phẩm\n";
                foreach ($products as $product) {
                    $lang = function_exists('get_translation') ? optional(get_translation($product->id, 'product'))->lang : null;
                    $url = $lang ? get_permalink($product, 'product', $lang) : get_permalink($product, 'product');
                    $content .= "- [{$product->title}]($url)\n";
                }
                $content .= "\n";
            }
        }
        return $content;
    }
}