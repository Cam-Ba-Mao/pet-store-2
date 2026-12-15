<?php
namespace BmContent\Plugins\Woocommerce\Models;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Database\Eloquent\Model;

class ProductAttributeValueModel extends Model
{
    protected $table = 'bm_product_attribute_values';
    public $timestamps = false;

    protected $fillable = ['attribute_id', 'value', 'sort_order'];

    public function attribute()
    {
        return $this->belongsTo(ProductAttributeModel::class, 'attribute_id');
    }

    public function products()
    {
        return $this->belongsToMany(ProductModel::class, 'bm_product_attribute_product', 'attribute_value_id', 'product_id');
    }
}
