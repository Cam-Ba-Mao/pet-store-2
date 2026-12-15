<?php
    $pageCheckoutID = get_page_id_by_template('page-templates/checkout');

    if($pageCheckoutID) {
        $checkoutLink = get_page_link($pageCheckoutID);
    }
?>
<?php if($products['items']): ?>
<div class="container">
    <div class="bm-cart__wrap">
        <div class="bm-cart__header">
            <h1 class="bm-title"><?= __('theme::cart.title' ); ?></h1>
            <div class="bm-cart__coupon">
                <div class="bm-cart__coupon--text"><?= __('theme::cart.have_coupon' ); ?></div>
                <div class="bm-cart__coupon--form" style="display:none">
                    <div class="bm-cart-box-coupon">
                        <div class="bm-cart-box-coupon__inner">
                            <div class="bm-cart-box-coupon__input">
                                <input type="text" id="coupon-code" placeholder="<?= __('theme::cart.coupon_placeholder' ); ?>">
                            </div>
                            <div class="bm-cart-box-coupon__button">
                                <button type="button" id="apply-coupon-btn"><?= __('theme::cart.apply_button' ); ?></button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="bm-cart__body">
            <div class="bm-cart-box">
                <div class="bm-cart-box-products">
                    <div class="bm-cart-box-products__label"><?= __('theme::cart.items' ); ?></div>
                    <?php foreach ($products['items'] as $product): ?>
                    <?php get_template_part('template-parts/common/cart-box-products-item', ['product' => $product]); ?>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="bm-cart-box-summary">
                <div class="bm-cart-box-summary__inner">
                    <div class="bm-cart-box-summary__item">
                        <div class="bm-cart-box-summary__title"><?= __('theme::cart.subtotal' ); ?></div>
                        <div class="bm-cart-box-summary__content"><?= number_format($products['total_price']); ?>đ</div>
                    </div>
                    <?php if($products['discount'] > 0): ?>
                    <div class="bm-cart-box-summary__item">
                        <div class="bm-cart-box-summary__title"><?= __('theme::cart.discount' ); ?></div>
                        <div class="bm-cart-box-summary__content">
                            <?= $products['discount'] > 0 ? '-' . number_format($products['discount']) . 'đ' : '0đ'; ?>
                        </div>
                        <div class="bm-cart-box-summary__coupon-list">
                            <ul>
                                <li>
                                    <span class="code-coupon"><?= $products['coupon_code'] ?? '' ?></span>
                                    <button class="code-coupon-remove">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="16" height="16" role="img" class="wc-block-components-chip__remove-icon" aria-hidden="true" focusable="false">
                                            <path d="M12 13.06l3.712 3.713 1.061-1.06L13.061 12l3.712-3.712-1.06-1.06L12 10.938 8.288 7.227l-1.061 1.06L10.939 12l-3.712 3.712 1.06 1.061L12 13.061z"></path>
                                        </svg>
                                    </button>
                                </li>
                            </ul>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="bm-cart-box-total">
                <div class="bm-cart-box-total__inner">
                    <div class="bm-cart-box-total__title"><?= __('theme::cart.total' ); ?> (<?= $products['total_quantity']; ?> <?= __('theme::cart.items' ); ?>)</div>
                    <div class="bm-cart-box-total__content"><strong><?= number_format($products['final_total']); ?></strong><small class="includes_tax">đ</small></div>
                </div>
            </div>
        </div>
        <div class="bm-cart__footer">
            <div class="bm-cart-buttons">
                <div class="bm-cart-buttons__item">
                    <a class="bm-btn bm-btn-outline-primary" href="<?= home_url(); ?>"><?= __('theme::cart.continue_shopping' ); ?></a>
                </div>
                <?php 
                    $check = \BmAdmin\Core\Services\BmAuth::check();
                ?>
                <div class="bm-cart-buttons__item">
                    <?php if($check): ?>
                    <a class="bm-btn bm-btn-primary" href="<?= $checkoutLink ?? ''; ?>">
                        <?= __('theme::cart.checkout' ); ?>
                    </a>
                    <?php else: ?>
                    <a class="bm-btn bm-btn-primary" href="<?= get_page_link(get_page_id_by_template('page-templates/login')) ?>">
                        <?= __('theme::cart.login_to_checkout' ); ?>
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php else: ?>
<div class="bm-checkout-success">
    <div class="container">
        <div class="bm-checkout-success__inner">
            <div class="bm-checkout-success__desc"> 
                <p><?= __('theme::cart.empty' ); ?></p>
            </div>
            <div class="bm-checkout-success__cta">
                <a class="bm-btn bm-btn-primary" href="<?= home_url() ?>"><?= __('theme::cart.back_to_home' ); ?></a>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>