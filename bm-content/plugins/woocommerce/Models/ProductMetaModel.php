<?php
namespace BmContent\Plugins\Woocommerce\Models;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Database\Eloquent\Model;

class ProductMetaModel extends Model
{
    protected $table = 'bm_product_meta';

    protected $fillable = [
        'product_id',
        'meta_key',
        'meta_value',
    ];

    public $timestamps = false;

    public function product()
    {
        return $this->belongsTo(ProductModel::class);
    }
}
