<?php
$user = $data['user'];
$required = '<span class="bm-required-label">*</span>';
$fields = [
    'customer_name' => ['text', __('woocommerce::global.Họ tên'), $user['display_name'] ?? '', 'name', ''],
    'customer_phone' => ['tel', __('woocommerce::global.Số điện thoại'), $user['phone'] ?? '', 'tel', ''],
    'customer_email' => ['email', 'Email', $user['user_email'] ?? '', 'email', ''],
    'customer_address' => ['text', __('woocommerce::global.Địa chỉ nhận hàng'), $user['shipping_address'] ?? '', 'street-address', __('woocommerce::global.Số nhà, tên đường, phường/xã, tỉnh/thành phố')],
];
?>
<section class="bm-checkout">
    <div class="container">
        <div class="bm-page-head"><h1><?= e($data['title']) ?></h1></div>
        <div class="bm-checkout__row">
            <div class="bm-checkout__content">
                <h2><?= __('woocommerce::global.Thông tin giao hàng') ?></h2>
                <div class="bm-field-container">
                    <?php foreach ($fields as $id => [$type, $label, $value, $autocomplete, $placeholder]): ?>
                    <div class="bm-field is-<?= $id ?>">
                        <label class="bm-field-label" for="<?= $id ?>"><?= $label ?> <?= $required ?></label>
                        <input class="bm-form-control" type="<?= $type ?>" id="<?= $id ?>" value="<?= e($value) ?>" placeholder="<?= $placeholder ?>" autocomplete="<?= $autocomplete ?>" required>
                    </div>
                    <?php endforeach; ?>
                    <div class="bm-field is-customer_note">
                        <label class="bm-field-label" for="customer_note"><?= __('woocommerce::global.Ghi chú') ?></label>
                        <textarea class="bm-form-control" id="customer_note" placeholder="<?= __('woocommerce::global.Ví dụ: giao giờ hành chính') ?>"></textarea>
                    </div>
                </div>
            </div>
            <aside class="bm-checkout__side">
                <?php woocommerce_get_template('common/coupon-form'); ?>
                <div class="bm-checkout-detail">
                    <?php woocommerce_get_template('fragment-refresh/checkout-detail', [
                        'products' => $data['products'],
                        'paymentMethods' => $data['payment_methods'],
                    ]); ?>
                </div>
            </aside>
        </div>
    </div>
</section>
