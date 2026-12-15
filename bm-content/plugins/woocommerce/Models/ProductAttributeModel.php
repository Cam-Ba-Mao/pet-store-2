<?php
namespace BmContent\Plugins\Woocommerce\Models;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Database\Eloquent\Model;

class ProductAttributeModel extends Model
{
    protected $table = 'bm_product_attributes';

    protected $fillable = ['title', 'label', 'slug'];

    public function values()
    {
        return $this->hasMany(ProductAttributeValueModel::class, 'attribute_id');
    }
}
