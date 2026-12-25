<?php
namespace BmContent\Plugins\Woocommerce\Models;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Database\Eloquent\Model;

class ProductCategoryModel extends Model
{
    use Concerns\InLang;

    protected $table = 'bm_product_categories';
    protected $fillable = ['parent_id', 'title', 'slug', 'thumbnail', 'description'];

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function products()
    {
        return $this->belongsToMany(ProductModel::class, 'bm_product_category', 'category_id', 'product_id');
    }
}

