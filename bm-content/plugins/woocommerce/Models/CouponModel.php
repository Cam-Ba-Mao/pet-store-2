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

    /**
     * Lý do mã không dùng được cho đơn có giá trị $totalOrder, null nếu dùng được.
     * Để trống ngày bắt đầu / kết thúc nghĩa là không giới hạn.
     */
    public function error($totalOrder): ?string
    {
        if ($this->start_at && $this->start_at->startOfDay()->isFuture()) {
            return 'Mã giảm giá chưa bắt đầu.';
        }

        // Mã còn dùng được đến hết ngày kết thúc
        if ($this->end_at && $this->end_at->endOfDay()->isPast()) {
            return 'Mã giảm giá đã hết hạn.';
        }

        if ($totalOrder < $this->min_order_amount) {
            return 'Đơn hàng của bạn chưa đủ ' . number_format($this->min_order_amount) . 'đ để sử dụng mã này.';
        }

        if ($this->max_usage <= 0) {
            return 'Mã giảm giá này đã được sử dụng hết.';
        }

        return null;
    }

    public function calculateDiscount($total): int
    {
        $discount = $this->discount_type === 'percent'
            ? round($total * $this->discount_amount / 100)
            : $this->discount_amount;

        return (int) max(0, min($discount, $total));
    }
}
