<a class="bm-account__back" href="<?= $url ?>">‹ <?= __('theme::my-account.my_order') ?></a>
<div class="bm-order-head">
    <h1 class="bm-account__title"><?= __('theme::my-account.order_no') ?> #<?= e($order->order_code) ?></h1>
    <span class="bm-status is-<?= e($order->status) ?>"><?= get_order_status_label($order->status) ?></span>
</div>
<p class="bm-account__desc"><?= __('theme::my-account.ordered_at') ?> <?= $order->created_at->format('d/m/Y H:i') ?></p>

<?php if ($canPay): ?>
<div class="bm-order-box is-pay">
    <p><?= __('theme::my-account.unpaid') ?></p>
    <a class="bm-btn bm-btn-primary" href="<?= $url . '&order_id=' . $order->id . '&action=pay' ?>"><?= __('theme::my-account.pay_now') ?></a>
</div>
<?php endif; ?>

<?php if ($bank): ?>
<div class="bm-order-box">
    <h2><?= __('theme::my-account.bank_transfer') ?></h2>
    <dl>
        <dt><?= __('theme::my-account.bank_name') ?></dt><dd><?= e($bank['bank_name']) ?></dd>
        <dt><?= __('theme::my-account.account_name') ?></dt><dd><?= e($bank['account_name']) ?></dd>
        <dt><?= __('theme::my-account.account_number') ?></dt><dd><?= e($bank['account_number']) ?></dd>
        <dt><?= __('theme::my-account.transfer_note') ?></dt><dd><?= e($bank['note']) ?></dd>
        <dt><?= __('theme::my-account.amount') ?></dt><dd><?= woocommerce_price($bank['amount']) ?></dd>
    </dl>
</div>
<?php endif; ?>

<div class="bm-order-box">
    <?php foreach ($order->items as $item): ?>
    <div class="bm-order-line">
        <?php if (!empty($item->product->thumbnail)): ?>
        <img src="<?= upload_url($item->product->thumbnail) ?>" alt="" width="64" height="64" loading="lazy">
        <?php endif; ?>
        <div>
            <?php if ($item->product): ?>
            <a href="<?= get_product_link($item->product->id) ?>"><?= e($item->product_title) ?></a>
            <?php else: ?>
            <?= e($item->product_title) ?>
            <?php endif; ?>
            <small><?= woocommerce_price($item->price) ?> × <?= (int) $item->quantity ?></small>
        </div>
        <strong><?= woocommerce_price($item->total) ?></strong>
    </div>
    <?php endforeach; ?>
    <dl class="bm-order-total">
        <dt><?= __('woocommerce::global.Tạm tính') ?></dt><dd><?= woocommerce_price($order->subtotal) ?></dd>
        <?php if ($order->discount_amount > 0): ?>
        <dt><?= __('woocommerce::global.Giảm giá') ?></dt><dd>-<?= woocommerce_price($order->discount_amount) ?></dd>
        <?php endif; ?>
        <dt><?= __('woocommerce::global.Giao hàng') ?></dt><dd><?= $order->shipping_fee > 0 ? woocommerce_price($order->shipping_fee) : __('woocommerce::global.Miễn phí') ?></dd>
        <dt class="is-final"><?= __('woocommerce::global.Tổng cộng') ?></dt><dd class="is-final"><?= woocommerce_price($order->total) ?></dd>
    </dl>
</div>

<div class="bm-order-box">
    <h2><?= __('theme::my-account.receiver') ?></h2>
    <dl>
        <dt><?= __('theme::my-account.fullname') ?></dt><dd><?= e($order->customer_name) ?></dd>
        <dt><?= __('theme::my-account.phone_number') ?></dt><dd><?= e($order->customer_phone) ?></dd>
        <dt><?= __('theme::contact.address_label') ?></dt><dd><?= e($order->customer_address) ?></dd>
        <?php if ($order->customer_note): ?>
        <dt><?= __('theme::my-account.note') ?></dt><dd><?= e($order->customer_note) ?></dd>
        <?php endif; ?>
        <dt><?= __('theme::my-account.payment') ?></dt><dd><?= e($order->paymentMethod->name ?? '') ?></dd>
    </dl>
</div>
