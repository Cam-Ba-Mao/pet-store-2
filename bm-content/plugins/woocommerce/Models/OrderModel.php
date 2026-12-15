<?php
namespace BmContent\Plugins\Woocommerce\Models;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use BmContent\Plugins\Woocommerce\Models\PaymentMethodModel;

class OrderModel extends Model
{
    use HasFactory;

    protected $table = 'bm_orders';

    protected $fillable = [
        'order_code',
        'customer_name',
        'customer_phone',
        'customer_email',
        'customer_address',
        'customer_note',
        'status',
        'subtotal',
        'shipping_fee',
        'tax',
        'total',
        'coupon_code',
        'discount_amount',
        'payment_method_id',
        'user_id',
    ];

    public function items()
    {
        return $this->hasMany(OrderItemModel::class, 'order_id');
    }

    public function paymentMethod()
    {
        return $this->belongsTo(PaymentMethodModel::class, 'payment_method_id');
    }

    public function user() {
        return $this->belongsTo(\BmAdmin\Modules\User\Models\BmUser::class, 'user_id');
    }
}