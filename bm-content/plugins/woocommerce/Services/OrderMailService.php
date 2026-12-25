<?php
namespace BmContent\Plugins\Woocommerce\Services;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmContent\Plugins\Woocommerce\Models\OrderModel;

/**
 * Email báo đơn hàng mới. Nội dung sửa ở Email Template: order-to-customer, order-to-admin
 */
class OrderMailService
{
    /**
     * Gửi sau khi đã trả kết quả về trình duyệt, để máy chủ mail chậm hoặc lỗi không ảnh hưởng việc đặt hàng
     */
    public static function newOrder(OrderModel $order): void
    {
        app()->terminating(function () use ($order) {
            ignore_user_abort(true);

            try {
                $data = self::variables($order);

                if (get_option('order_email_customer', '1') == '1') {
                    sendEmailUsingTemplate('order-to-customer', $order->customer_email, $data);
                }
                if ($recipients = self::shopEmails()) {
                    sendEmailUsingTemplate('order-to-admin', $recipients, $data);
                }
            } catch (\Throwable $e) {
                report($e);
            }
        });
    }

    /**
     * Email nhận đơn mới, cách nhau bằng dấu phẩy. Để trống thì dùng email quản trị.
     */
    public static function shopEmails(): array
    {
        $emails = array_map('trim', explode(',', get_option('order_notify_email') ?: (string) get_option('admin_email')));
        return array_values(array_unique(array_filter($emails, fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL))));
    }

    /**
     * Các biến dùng được trong mẫu email, ví dụ [order_code]
     */
    private static function variables(OrderModel $order): array
    {
        $order->load(['items.variation.variationValues.attribute', 'items.variation.variationValues.attributeValue', 'paymentMethod']);

        $payment = $order->paymentMethod->name ?? '';
        if (($order->paymentMethod->code ?? '') === 'vnpay') {
            $payment .= ' (đã thanh toán)';
        }

        return array_map('e', [
            'order_code'       => $order->order_code,
            'order_date'       => $order->created_at->format('d/m/Y H:i'),
            'order_total'      => self::money($order->total),
            'customer_name'    => $order->customer_name,
            'customer_phone'   => $order->customer_phone,
            'customer_email'   => $order->customer_email,
            'customer_address' => $order->customer_address,
            'customer_note'    => $order->customer_note ?: 'Không có',
            'payment_method'   => $payment,
            'order_url'        => admin_url('order', 'edit', $order->id),
        ]) + [
            // Hai biến này là HTML dựng sẵn, bên trong đã được escape
            'order_items'  => view('woocommerce::emails.order-items', ['order' => $order])->render(),
            'payment_info' => view('woocommerce::emails.payment-info', ['bank' => OrderService::bankInfo($order)])->render(),
        ];
    }

    public static function money($amount): string
    {
        return number_format((int) $amount) . 'đ';
    }
}
