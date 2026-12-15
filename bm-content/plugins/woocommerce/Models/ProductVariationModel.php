<?php
namespace BmContent\Plugins\Woocommerce\Models;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Database\Eloquent\Model;

class ProductVariationModel extends Model
{
    protected $table = 'bm_product_variations';

    protected $fillable = [
        'parent_product_id',
        'sku',
        'price',
        'sale_price',
        'manage_stock',
        'stock_quantity',
        'stock_status',
        'thumbnail',
    ];

    public function parentProduct()
    {
        return $this->belongsTo(ProductModel::class, 'parent_product_id');
    }

    public function variationValues()
    {
        return $this->hasMany(ProductVariationValueModel::class, 'variation_id')
                    ->with(['attribute', 'attributeValue']); // <-- THÊM attributeValue ở đây
    }

    public function attributeValues()
    {
        return $this->belongsToMany(
            ProductAttributeValueModel::class,
            'bm_product_variation_values',
            'variation_id',
            'attribute_value_id'
        )->with('attribute');
    }

    public function isOutOfStock(): bool
    {
        return !$this->isInStockByRule();
    }

    public function isInStockByRule(): bool
    {
        if ($this->manage_stock) {
            return $this->stock_quantity > 0;
        }

        return $this->stock_status === 'instock';
    }

}
