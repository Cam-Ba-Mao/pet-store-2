<?php
namespace BmContent\Plugins\Woocommerce\Models;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Database\Eloquent\Model;

class ProductModel extends Model
{
    protected $table = 'bm_products';
    protected $fillable = [
        'title', 'slug', 'content', 'excerpt', 'thumbnail', 'status', 'seo_title', 'seo_desc', 
        'sku', 'price', 'sale_price', 'manage_stock', 'stock_quantity',
        'stock_status',  'type'
    ];

    public function metas()
    {
        return $this->hasMany(ProductMetaModel::class, 'product_id');
    }

    public function categories()
    {
        return $this->belongsToMany(ProductCategoryModel::class, 'bm_product_category', 'product_id', 'category_id');
    }

    public function images()
    {
        return $this->hasMany(ProductImageModel::class, 'product_id')->orderBy('sort_order');
    }

    // giá trị thuộc tính đã gán cho sản phẩm cha
    public function attributeValues()
    {
        return $this->belongsToMany(
            ProductAttributeValueModel::class,
            'bm_product_attribute_product',
            'product_id',
            'attribute_value_id'
        )->with('attribute');
    }

    // các biến thể (variations) thuộc sản phẩm
    public function variations()
    {
        return $this->hasMany(ProductVariationModel::class, 'parent_product_id');
    }

    public function isVariable()
    {
        return $this->type === 'variable';
    }

    public function isOutOfStock(): bool
    {
        // Nếu là variable, kiểm tra từng biến thể
        if ($this->isVariable()) {
            return !$this->variations->contains(function ($variation) {
                return !$variation->isOutOfStock(); // Gọi từ biến thể
            });
        }

        // Ngược lại (sản phẩm đơn giản), check theo stock rule riêng
        return !$this->isInStockByRule();
    }

    public function isInStockByRule(): bool
    {
        if ($this->manage_stock) {
            return $this->stock_quantity > 0;
        }

        return $this->stock_status === 'instock';
    }

    public function getPriceDisplay(): string
    {
        if ($this->isVariable()) {
            $variations = $this->variations->filter(fn($v) => $v->stock_status === 'instock');

            // Lấy giá khuyến mãi nếu có
            $salePrices = $variations->filter(fn($v) => $v->sale_price && $v->sale_price < $v->price)
                                    ->pluck('sale_price')->filter();

            if ($salePrices->count()) {
                $minSale = $salePrices->min();
                $maxSale = $salePrices->max();

                return sprintf(
                    '<span class="price-new">%s%s<span class="bm-currency-symbol">đ</span></span>',
                    number_format($minSale, 0, ',', '.'),
                    $minSale != $maxSale ? ' – ' . number_format($maxSale, 0, ',', '.') : ''
                );
            }

            // Nếu không có giá khuyến mãi → lấy giá gốc
            $regularPrices = $variations->pluck('price')->filter();
            if ($regularPrices->count()) {
                $minPrice = $regularPrices->min();
                $maxPrice = $regularPrices->max();

                return sprintf(
                    '<span class="price-new">%s%s<span class="bm-currency-symbol">đ</span></span>',
                    number_format($minPrice, 0, ',', '.'),
                    $minPrice != $maxPrice ? ' – ' . number_format($maxPrice, 0, ',', '.') : ''
                );
            }

            return '<span class="price-new">Liên hệ</span>';
        }

        // Đơn giản
        if ($this->sale_price && $this->sale_price < $this->price) {
            return sprintf(
                '<del class="price-old">%s<span class="bm-currency-symbol">đ</span></del>
                <span class="price-new">%s<span class="bm-currency-symbol">đ</span></span>',
                number_format($this->price, 0, ',', '.'),
                number_format($this->sale_price, 0, ',', '.')
            );
        } elseif ($this->price) {
            return sprintf(
                '<span class="price-new">%s<span class="bm-currency-symbol">đ</span></span>',
                number_format($this->price, 0, ',', '.')
            );
        }

        return '<span class="price-new">Liên hệ</span>';
    }

    public function getMinMaxPrice(): ?array
    {
        if (!$this->isVariable()) {
            return null;
        }

        $prices = $this->variations->pluck('sale_price')
            ->map(fn($v) => $v ?: null) // ưu tiên sale_price nếu có
            ->filter();

        if ($prices->isEmpty()) {
            $prices = $this->variations->pluck('price')->filter();
        }

        if ($prices->isEmpty()) {
            return null; // không có giá
        }

        return [
            'min' => $prices->min(),
            'max' => $prices->max(),
        ];
    }

    // Trong ProductModel.php
    public function getMaxPurchaseQuantity(): int
    {
        if (!$this->manage_stock) {
            // Không quản lý tồn kho → không giới hạn
            return 999;
        }

        return max(1, (int) $this->stock_quantity);
    }

    public function translations()
    {
        return $this->hasMany(ProductModel::class, 'translation_group', 'translation_group');
    }

    public function getTranslation($lang)
    {
        return $this->translations()->where('lang', $lang)->first();
    }
}
