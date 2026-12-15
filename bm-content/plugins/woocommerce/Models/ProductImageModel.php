<?php
namespace BmContent\Plugins\Woocommerce\Models;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Database\Eloquent\Model;

class ProductImageModel extends Model
{
    protected $table = 'bm_product_images';

    protected $fillable = [
        'product_id',
        'image_url',
        'title',
        'sort_order'
    ];

    public $timestamps = false;

    public function product()
    {
        return $this->belongsTo(ProductModel::class);
    }
}
