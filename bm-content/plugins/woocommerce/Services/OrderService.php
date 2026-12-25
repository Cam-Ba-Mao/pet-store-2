<?php
namespace BmContent\Plugins\Woocommerce\Services;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use BmContent\Plugins\Woocommerce\Models\CouponModel;
use BmContent\Plugins\Woocommerce\Models\OrderModel;
use BmContent\Plugins\Woocommerce\Models\PaymentMethodModel;
use BmContent\Plugins\Woocommerce\Models\ProductModel;
use BmContent\Plugins\Woocommerce\Models\ProductVariationModel;

class OrderService
{
    // Đơn ở các trạng thái này không giữ hàng trong kho và lượt dùng mã giảm giá
    const RELEASED = ['cancelled', 'failed'];

    /**
     * Kiểm tra thông tin giao hàng, trả về lỗi đầu tiên hoặc null
     */
    public static function customerError(array $input): ?string
    {
        return Validator::make($input, [
            'customer_name'    => 'required|string|max:255',
            'customer_phone'   => ['required', 'string', 'regex:/^\+?[0-9][0-9 .\-]{7,18}$/'],
            'customer_email'   => 'required|email|max:255',
            'customer_address' => 'required|string|max:1000',
            'customer_note'    => 'nullable|string|max:2000',
        ], [
            'required' => 'Vui lòng nhập :attribute.',
            'string'   => 'Trường :attribute không hợp lệ.',
            'max'      => 'Trường :attribute quá dài.',
            'regex'    => 'Số điện thoại không hợp lệ.',
            'email'    => 'Email không hợp lệ.',
        ], [
            'customer_name'    => 'họ tên',
            'customer_phone'   => 'số điện thoại',
            'customer_email'   => 'email',
            'customer_address' => 'địa chỉ nhận hàng',
            'customer_note'    => 'ghi chú',
        ])->errors()->first() ?: null;
    }

    /**
     * Tạo đơn từ giỏ hàng của người đang đăng nhập, trừ kho và lượt dùng mã giảm giá.
     *
     * @throws \DomainException khi không đặt được, nội dung dùng để báo cho khách
     */
    public static function place(array $input, PaymentMethodModel $method): OrderModel
    {
        $cart = bm_cart();

        return DB::transaction(function () use ($input, $method, $cart) {
            // Khóa theo thứ tự giỏ hàng → sản phẩm → biến thể → mã giảm giá, để hai người
            // mua cùng lúc không trừ kho quá số còn lại và bấm đúp không tạo hai đơn
            $rows = DB::table('bm_cart_items')->where('user_id', session('user_id'))->lockForUpdate()->get();
            ProductModel::whereIn('id', $rows->pluck('product_id'))->orderBy('id')->lockForUpdate()->get(['id']);
            ProductVariationModel::whereIn('id', $rows->pluck('variation_id')->filter())->orderBy('id')->lockForUpdate()->get(['id']);

            $couponCode = session('cart_coupon');
            if ($couponCode) {
                CouponModel::where('code', $couponCode)->lockForUpdate()->first();
            }

            $summary = $cart->getCartSummary();

            if (empty($summary['items'])) {
                throw new \DomainException('Giỏ hàng trống.');
            }

            foreach ($summary['items'] as $item) {
                if ($item['error']) {
                    throw new \DomainException($item['error']);
                }
            }

            if ($couponCode && !$summary['coupon_code']) {
                $cart->removeCoupon();
                throw new \DomainException('Mã giảm giá "' . $couponCode . '" không còn dùng được nên đã được gỡ, vui lòng xem lại tổng tiền.');
            }

            do {
                $orderCode = strtoupper(Str::random(10));
            } while (OrderModel::where('order_code', $orderCode)->exists());

            $order = OrderModel::create([
                'order_code'        => $orderCode,
                'customer_name'     => trim($input['customer_name']),
                'customer_phone'    => trim($input['customer_phone']),
                'customer_email'    => trim($input['customer_email']),
                'customer_address'  => trim($input['customer_address']),
                'customer_note'     => $input['customer_note'] ?? null,
                'status'            => 'pending',
                'subtotal'          => $summary['total_price'],
                'shipping_fee'      => $summary['shipping_fee'],
                'tax'               => 0,
                'total'             => $summary['final_total'],
                'coupon_code'       => $summary['coupon_code'],
                'discount_amount'   => $summary['discount'],
                'payment_method_id' => $method->id,
                'user_id'           => session('user_id'),
            ]);

            foreach ($summary['items'] as $item) {
                $order->items()->create([
                    'product_id'    => $item['id'],
                    'variation_id'  => $item['variation_id'] ?: null,
                    'product_title' => $item['title'],
                    'quantity'      => $item['quantity'],
                    'price'         => $item['unit_price'],
                    'total'         => $item['total'],
                ]);
            }

            self::holdStock($order);

            $cart->clear();
            $cart->removeCoupon();

            return $order;
        });
    }

    /**
     * Thông tin chuyển khoản của đơn, null nếu đơn không thanh toán bằng chuyển khoản
     */
    public static function bankInfo(OrderModel $order): ?array
    {
        if (($order->paymentMethod->code ?? '') !== 'bank_transfer') {
            return null;
        }

        $settings = (array) $order->paymentMethod->settings;
        return [
            'bank_name'      => $settings['bank_name'] ?? '',
            'account_name'   => $settings['account_name'] ?? '',
            'account_number' => $settings['account_number'] ?? '',
            'note'           => str_replace('{order_code}', $order->order_code, $settings['note_format'] ?? $order->order_code),
            'amount'         => $order->total,
        ];
    }

    /**
     * Đổi trạng thái đơn. Đơn bị hủy / thanh toán lỗi thì trả hàng về kho, mở lại thì trừ kho lại.
     */
    public static function changeStatus(OrderModel $order, string $status, array $only = []): bool
    {
        return DB::transaction(function () use ($order, $status, $only) {
            $locked = OrderModel::lockForUpdate()->findOrFail($order->id);

            if ($only && !in_array($locked->status, $only, true)) {
                return false;
            }

            $wasReleased = in_array($locked->status, self::RELEASED, true);
            $isReleased  = in_array($status, self::RELEASED, true);

            if ($isReleased) {
                self::releaseStock($locked);
            } elseif ($wasReleased) {
                self::holdStock($locked);
            }

            $locked->status = $status;
            $locked->save();
            $order->setRawAttributes($locked->getAttributes(), true);

            return true;
        });
    }

    /**
     * Xóa đơn. Đơn chưa giao thì trả hàng về kho.
     */
    public static function delete(OrderModel $order): void
    {
        DB::transaction(function () use ($order) {
            $locked = OrderModel::lockForUpdate()->findOrFail($order->id);
            if ($locked->status !== 'completed') {
                self::releaseStock($locked);
            }
            $locked->delete();
        });
    }

    // Cột stock_held cho biết đơn đang giữ hàng, nên trả kho không bao giờ chạy hai lần
    private static function holdStock(OrderModel $order): void
    {
        if (!$order->stock_held) {
            self::moveStock($order, -1);
            $order->forceFill(['stock_held' => 1])->save();
        }
    }

    private static function releaseStock(OrderModel $order): void
    {
        if ($order->stock_held) {
            self::moveStock($order, 1);
            $order->forceFill(['stock_held' => 0])->save();
        }
    }

    private static function moveStock(OrderModel $order, int $sign): void
    {
        foreach ($order->items()->get() as $item) {
            $query = $item->variation_id
                ? ProductVariationModel::where('id', $item->variation_id)
                : ProductModel::where('id', $item->product_id);

            $query->where('manage_stock', 1)->increment('stock_quantity', $sign * $item->quantity);
        }

        if ($order->coupon_code) {
            CouponModel::where('code', $order->coupon_code)->increment('max_usage', $sign);
        }
    }
}
