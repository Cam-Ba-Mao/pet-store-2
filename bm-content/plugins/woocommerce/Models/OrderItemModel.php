<?php
namespace BmContent\Plugins\Woocommerce\Models;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use BmContent\Plugins\Woocommerce\Models\ProductModel;
use BmContent\Plugins\Woocommerce\Models\ProductVariationModel;
use BmContent\Plugins\Woocommerce\Models\ProductVariationValueModel;

class OrderItemModel extends Model
{
    use HasFactory;

    protected $table = 'bm_order_items';
    public $timestamps = false;
    protected $fillable = [
        'order_id',
        'product_id',
        'variation_id',
        'product_title',
        'quantity',
        'price',
        'total',
    ];

    public function order()
    {
        return $this->belongsTo(OrderModel::class, 'order_id');
    }

    public function product()
    {
        return $this->belongsTo(ProductModel::class, 'product_id');
    }

    public function variation()
    {
        return $this->belongsTo(ProductVariationModel::class, 'variation_id')->with('variationValues');
    }

    public function variationValues()
    {
        return $this->hasMany(ProductVariationValueModel::class, 'variation_id')
                    ->with(['attribute', 'attributeValue']);
    }
}