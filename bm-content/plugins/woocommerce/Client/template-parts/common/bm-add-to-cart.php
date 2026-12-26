<!-- Sản phẩm đơn giản còn hàng -->
<div class="bm-add-to-cart">
    <div class="bm-quantity">
        <div class="bm-quantity__inner">
            <button class="bm-quantity__minus" type="button" aria-label="button minus">-</button>
            <input type="number" name="quantity" value="1" maxlength="2" min="1" max="<?= $product->getMaxPurchaseQuantity(); ?>" aria-label="quantity">
            <button class="bm-quantity__plus" type="button" aria-label="button plus">+</button>
        </div>
    </div>
    <div class="bm-add-to-cart__cta" name="add-to-cart" quantity="1" product_id="<?= $product->id ?>"><?= __('woocommerce::global.Thêm vào giỏ hàng' )?></div>
</div>