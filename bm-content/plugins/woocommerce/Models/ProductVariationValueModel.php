<?php
namespace BmContent\Plugins\Woocommerce\Models;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Database\Eloquent\Model;

class ProductVariationValueModel extends Model
{
    protected $table = 'bm_product_variation_values';
    public $timestamps = false;
    public $incrementing = false; // Vì không có cột ID, dùng composite key

    protected $fillable = [
        'variation_id',
        'attribute_id',
        'attribute_value_id',
    ];

    public function variation()
    {
        return $this->belongsTo(ProductVariationModel::class, 'variation_id');
    }

    public function attribute()
    {
        return $this->belongsTo(ProductAttributeModel::class, 'attribute_id');
    }

    public function attributeValue()
    {
        return $this->belongsTo(ProductAttributeValueModel::class, 'attribute_value_id');
    }
}
