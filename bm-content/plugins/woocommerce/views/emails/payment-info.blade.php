@if ($bank)
<p>
    <strong>Thông tin chuyển khoản</strong><br>
    Ngân hàng: {{ $bank['bank_name'] }}<br>
    Chủ tài khoản: {{ $bank['account_name'] }}<br>
    Số tài khoản: <strong>{{ $bank['account_number'] }}</strong><br>
    Số tiền: <strong>{{ \BmContent\Plugins\Woocommerce\Services\OrderMailService::money($bank['amount']) }}</strong><br>
    Nội dung: <strong>{{ $bank['note'] }}</strong>
</p>
@endif
