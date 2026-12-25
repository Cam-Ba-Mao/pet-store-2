<div class="bm-quantity">
    <button class="bm-quantity__minus" type="button" aria-label="<?= __('woocommerce::global.Giảm số lượng') ?>">−</button>
    <input type="number" name="quantity" min="1" max="<?= $max ?>" value="<?= $value ?? 1 ?>" aria-label="<?= __('woocommerce::global.Số lượng') ?>"<?= isset($key) ? ' cart-item-key="' . e($key) . '"' : '' ?>>
    <button class="bm-quantity__plus" type="button" aria-label="<?= __('woocommerce::global.Tăng số lượng') ?>">+</button>
</div>
