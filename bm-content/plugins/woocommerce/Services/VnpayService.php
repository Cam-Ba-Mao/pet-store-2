<?php
namespace BmContent\Plugins\Woocommerce\Services;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmContent\Plugins\Woocommerce\Models\OrderModel;
use BmContent\Plugins\Woocommerce\Models\PaymentMethodModel;
use Illuminate\Support\Facades\Log;

/**
 * Cấu hình lấy từ Phương thức thanh toán → VNPay: vnp_TmnCode, vnp_HashSecret, vnp_Url
 */
class VnpayService
{
    public static function isConfigured(PaymentMethodModel $method): bool
    {
        $settings = (array) $method->settings;
        return !empty($settings['vnp_TmnCode']) && !empty($settings['vnp_HashSecret']) && !empty($settings['vnp_Url']);
    }

    public static function paymentUrl(OrderModel $order, PaymentMethodModel $method, string $returnUrl): string
    {
        $settings = $method->settings;

        $query = self::query([
            'vnp_Version'    => '2.1.0',
            'vnp_TmnCode'    => $settings['vnp_TmnCode'],
            'vnp_Amount'     => (int) $order->total * 100,
            'vnp_Command'    => 'pay',
            'vnp_CreateDate' => now('Asia/Ho_Chi_Minh')->format('YmdHis'), // VNPay dùng giờ GMT+7
            'vnp_CurrCode'   => 'VND',
            'vnp_IpAddr'     => request()->ip(),
            'vnp_Locale'     => 'vn',
            'vnp_OrderInfo'  => 'Thanh toan don hang ' . $order->order_code,
            'vnp_OrderType'  => 'billpayment',
            'vnp_ReturnUrl'  => $returnUrl,
            'vnp_TxnRef'     => $order->order_code,
        ]);

        return $settings['vnp_Url'] . '?' . $query . '&vnp_SecureHash=' . self::sign($query, $settings['vnp_HashSecret']);
    }

    /**
     * Khách được VNPay chuyển về trang đặt hàng thành công.
     *
     * @return array [đơn hàng hoặc null, đã thanh toán hay chưa]. Đơn null nghĩa là dữ liệu không hợp lệ.
     */
    public static function handleReturn(array $input): array
    {
        [$code, $order] = self::process($input);

        if (!in_array($code, ['00', '02'], true)) {
            return [null, false];
        }

        // Đọc lại trạng thái vì IPN có thể đã xử lý đơn này trước
        $status = $order->fresh()->status;

        // Trả hàng lại giỏ để khách đặt lại, chỉ làm một lần trên trình duyệt đã đặt đơn
        if (session('vnpay_order') === $order->order_code) {
            session()->forget('vnpay_order');

            if ($status === 'failed') {
                foreach ($order->items as $item) {
                    bm_cart()->add($item->product_id, $item->quantity, (int) $item->variation_id);
                }
            }
        }

        // Mở lại đường dẫn hủy cũ của đơn đã thanh toán thì vẫn là đã thanh toán
        return [$order, self::isPaid($input) || in_array($status, ['processing', 'completed'], true)];
    }

    /**
     * VNPay gọi thẳng vào server (IPN), kể cả khi khách đã đóng trình duyệt.
     * Mã trả về theo tài liệu VNPay: 00 và 02 là đã nhận, các mã khác VNPay sẽ gọi lại.
     */
    public static function ipn()
    {
        try {
            // $_GET giữ nguyên giá trị VNPay gửi để kiểm tra chữ ký
            [$code] = self::process($_GET);
        } catch (\Throwable $e) {
            report($e);
            $code = '99';
        }

        return woocommerce_finish_json(['RspCode' => $code, 'Message' => [
            '00' => 'Confirm Success',
            '01' => 'Order not found',
            '02' => 'Order already confirmed',
            '04' => 'Invalid amount',
            '97' => 'Invalid signature',
            '99' => 'Unknown error',
        ][$code]]);
    }

    /**
     * Kiểm tra dữ liệu VNPay gửi và cập nhật đơn. IPN và trang khách quay về có thể chạy cùng lúc,
     * OrderService khóa đơn nên chỉ một bên cập nhật được.
     *
     * @return array [mã kết quả theo tài liệu VNPay, đơn hàng hoặc null]
     */
    private static function process(array $input): array
    {
        $method = PaymentMethodModel::where('code', 'vnpay')->first();
        $secret = $method->settings['vnp_HashSecret'] ?? '';
        $data   = array_filter($input, fn ($value, $key) => str_starts_with($key, 'vnp_') && is_string($value), ARRAY_FILTER_USE_BOTH);
        $hash   = $data['vnp_SecureHash'] ?? '';
        unset($data['vnp_SecureHash'], $data['vnp_SecureHashType']);

        if ($secret === '' || !hash_equals(self::sign(self::query($data), $secret), strtolower($hash))) {
            return ['97', null];
        }

        $order = OrderModel::where('order_code', $data['vnp_TxnRef'] ?? '')->first();

        if (!$order) {
            return ['01', null];
        }
        if ((int) ($data['vnp_Amount'] ?? 0) !== (int) $order->total * 100) {
            return ['04', $order];
        }

        if (!self::isPaid($data)) {
            return [OrderService::changeStatus($order, 'failed', ['pending']) ? '00' : '02', $order];
        }

        // 'failed': khách hủy rồi quay lại thanh toán tiếp
        if (OrderService::changeStatus($order, 'processing', ['pending', 'failed'])) {
            OrderMailService::newOrder($order);
            return ['00', $order];
        }

        if ($order->fresh()->status === 'cancelled') {
            Log::warning('VNPay: đơn đã hủy nhưng khách vừa thanh toán', ['order_code' => $order->order_code]);
        }

        return ['02', $order];
    }

    private static function isPaid(array $data): bool
    {
        return ($data['vnp_ResponseCode'] ?? '') === '00' && ($data['vnp_TransactionStatus'] ?? '00') === '00';
    }

    private static function query(array $data): string
    {
        ksort($data);
        return http_build_query($data);
    }

    private static function sign(string $query, string $secret): string
    {
        return hash_hmac('sha512', $query, $secret);
    }
}
