<?php
namespace BmContent\Plugins\Woocommerce\Models;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use BmContent\Plugins\Woocommerce\Models\OrderModel;

class PaymentMethodModel extends Model
{
    use HasFactory;

    protected $table = 'bm_payment_methods';

    protected $fillable = [
        'code',
        'name',
        'description',
        'enabled',
        'icon',
        'settings',
        'sort_order',
        'is_default',
    ];

    protected $casts = [
        'enabled' => 'boolean',
        'settings' => 'array', // tự decode JSON thành mảng khi dùng
    ];

    public function isProtected()
    {
        return $this->is_default == 1;
    }

    public function orders()
    {
        return $this->hasMany(OrderModel::class, 'payment_method_id');
    }
}
