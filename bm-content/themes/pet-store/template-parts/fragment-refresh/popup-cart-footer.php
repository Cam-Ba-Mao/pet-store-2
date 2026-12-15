<?php
    $pageCartID = get_page_id_by_template('page-templates/cart');
    $pageCheckoutID = get_page_id_by_template('page-templates/checkout');
    $check = \BmAdmin\Core\Services\BmAuth::check();

    if($pageCartID) {
        $cartLink = get_page_link($pageCartID);
    }
    if($pageCheckoutID) {
        $checkoutLink = get_page_link($pageCheckoutID);
    }
    // \Log::error('Lỗi: ' . $cartLink);
    // \Log::error('Lỗi: ' . $checkoutLink);
    // logger('Giá trị biến X: ' . $x);
    // Log::debug('Dữ liệu request:', request()->all());
    // dd($cartLink, $checkoutLink);
?>
<?php if (!empty($cart['items']) && count($cart['items'])): ?>
<div class="bm-cart-box-total">
    <div class="bm-cart-box-total__inner">
        <div class="bm-cart-box-total__title"><?= __('theme::cart-mini.total' ); ?> (<?= $cart['total_quantity'] ?> <?= __('theme::cart-mini.items' ); ?>)</div>
        <div class="bm-cart-box-total__content"><?= number_format($cart['total_price']) ?>đ</div>
        <div class="bm-cart-box-total__desc"><?= __('theme::cart-mini.shipping_and_discounts' ); ?></div>
    </div>
</div>
<?php if($check): ?>
<a class="bm-btn bm-btn-primary" href="<?= $checkoutLink ?? ''; ?>"><?= __('theme::cart-mini.checkout' ); ?></a>
<?php else: ?>
    <a class="bm-btn bm-btn-primary" href="<?= get_page_link(get_page_id_by_template('page-templates/login')); ?>"><?= __('theme::cart-mini.login_to_checkout' ); ?></a>
<?php endif; ?>
<a class="bm-btn bm-btn-outline-primary" href="<?= $cartLink ?? ''; ?>"><?= __('theme::cart-mini.view_cart' ); ?></a>
<?php endif; ?>
