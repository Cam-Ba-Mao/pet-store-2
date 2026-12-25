<?php
namespace BmContent\Plugins\Woocommerce\Models;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Database\Eloquent\Model;

class ProductModel extends Model
{
    use Concerns\InLang;

    /**
     * Giá bán thật dùng để lọc và sắp xếp: giá khuyến mãi nếu có,
     * sản phẩm có phân loại thì lấy giá thấp nhất trong các phân loại còn hàng.
     */
    const PRICE_SQL = <<<'SQL'
        COALESCE(
            IF(bm_products.type = 'variable', (
                SELECT MIN(IF(v.price > 0,
                    IF(v.sale_price > 0 AND v.sale_price < v.price, v.sale_price, v.price),
                    IF(bm_products.sale_price > 0 AND bm_products.sale_price < bm_products.price, bm_products.sale_price, bm_products.price)
                ))
                FROM bm_product_variations v
                WHERE v.parent_product_id = bm_products.id
                    AND IF(v.manage_stock = 1, v.stock_quantity > 0, v.stock_status = 'instock')
            ), IF(bm_products.sale_price > 0 AND bm_products.sale_price < bm_products.price, bm_products.sale_price, bm_products.price)),
        0)
        SQL;

    protected $table = 'bm_products';
    protected $fillable = [
        'user_id', 'title', 'slug', 'content', 'excerpt', 'thumbnail', 'status',
        'sku', 'price', 'sale_price', 'manage_stock', 'stock_quantity',
        'stock_status',  'type'
    ];

    public function author()
    {
        return $this->belongsTo(\BmAdmin\Modules\User\Models\BmUser::class, 'user_id');
    }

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
            $this->loadMissing('variations');
        }

        return get_price_display_array($this->toArray());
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
}
