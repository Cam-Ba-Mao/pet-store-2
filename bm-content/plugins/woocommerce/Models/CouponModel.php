<?php
namespace BmContent\Plugins\Woocommerce\Models;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Database\Eloquent\Model;

class CouponModel extends Model
{
    protected $table = 'bm_coupons';

    protected $fillable = [
        'code',
        'title',
        'discount_type',
        'discount_amount',
        'min_order_amount',
        'max_usage',
        'start_at',
        'end_at',
    ];

    // Khai báo ép kiểu DATE
    protected $casts = [
        'start_at' => 'date',
        'end_at' => 'date',
    ];

    public function isValid($totalOrder)
    {
        $today = now()->toDateString(); // Lấy ngày hôm nay

        return $this->start_at->toDateString() <= $today &&
               $this->end_at->toDateString() >= $today &&
               $totalOrder >= $this->min_order_amount &&
               $this->max_usage > 0;
    }

    public function calculateDiscount($total)
    {
        if ($this->discount_type === 'percent') {
            return ($total * $this->discount_amount) / 100;
        }

        return min($this->discount_amount, $total);
    }
}
