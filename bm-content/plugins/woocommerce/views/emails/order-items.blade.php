@php
    $money = [\BmContent\Plugins\Woocommerce\Services\OrderMailService::class, 'money'];
    $cell = 'padding:8px;border-bottom:1px solid #e5e5e5;font-size:14px;line-height:22px;';
    $rows = ['Tạm tính' => $money($order->subtotal)];
    if ($order->discount_amount > 0) {
        $rows['Giảm giá' . ($order->coupon_code ? ' (' . $order->coupon_code . ')' : '')] = '-' . $money($order->discount_amount);
    }
    $rows['Giao hàng'] = $order->shipping_fee > 0 ? $money($order->shipping_fee) : 'Miễn phí';
@endphp
<table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;width:100%;margin:12px 0;">
    <tr>
        <th align="left" style="{{ $cell }}">Sản phẩm</th>
        <th align="center" style="{{ $cell }}">SL</th>
        <th align="right" style="{{ $cell }}">Thành tiền</th>
    </tr>
    @foreach ($order->items as $item)
        <tr>
            <td style="{{ $cell }}">
                {{ $item->product_title }}
                @foreach ($item->variation->variationValues ?? [] as $value)
                    <br><small>{{ $value->attribute->label ?? '' }}: {{ $value->attributeValue->value ?? '' }}</small>
                @endforeach
            </td>
            <td align="center" style="{{ $cell }}">{{ $item->quantity }}</td>
            <td align="right" style="{{ $cell }}">{{ $money($item->total) }}</td>
        </tr>
    @endforeach
    @foreach ($rows as $label => $value)
        <tr>
            <td colspan="2" align="right" style="{{ $cell }}">{{ $label }}</td>
            <td align="right" style="{{ $cell }}">{{ $value }}</td>
        </tr>
    @endforeach
    <tr>
        <td colspan="2" align="right" style="{{ $cell }}"><strong>Tổng cộng</strong></td>
        <td align="right" style="{{ $cell }}"><strong>{{ $money($order->total) }}</strong></td>
    </tr>
</table>
