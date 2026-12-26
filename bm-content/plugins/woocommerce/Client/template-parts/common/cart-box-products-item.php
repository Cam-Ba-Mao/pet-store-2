<div class="bm-cart-box-products__item">
    <div class="bm-cart-box-products__image">
        <a href="<?= get_product_link($product['id']) ?>">
            <img src="<?= upload_url($product['thumbnail']); ?>" alt="<?= $product['title'] ?>">
        </a>
    </div>
    <div class="bm-cart-box-products__content">
        <div class="bm-cart-box-products__header">
            <div class="bm-cart-box-products__information">
                <a class="bm-cart-box-products__name" href="<?= get_product_link($product['id']) ?>">
                    <?= $product['title'] ?>
                </a>
                <div class="bm-cart-box-products__description">
                    <p><?= $product['attribute_summary'] ?></p>
                    <?php if (!empty($product['error'])): ?>
                    <p style="color: #d63638"><?= e($product['error']) ?></p>
                    <?php endif; ?>
                </div>
            </div>
            <div class="bm-cart-box-products__price">
                <?php if ($product['sale_price'] && $product['sale_price'] < $product['price']): ?>
                    <del class="price-old"><?= number_format($product['price']) ?><span class="currencySymbol">đ</span></del>
                    <span class="price-new"><?= number_format($product['sale_price']) ?><span class="currencySymbol">đ</span></span>
                <?php else: ?>
                    <span class="price-new"><?= number_format($product['price']) ?><span class="currencySymbol">đ</span></span>
                <?php endif; ?>
                <?php if(!isset($isQuantity)): ?>
                <button class="bm-cart-box-products__remove" type="button" aria-label="Xóa sản phẩm" data-product-id="<?= $product['id'] ?>" data-variation-id="<?= $product['variation_id'] ?? 0 ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" height="24" width="24" viewBox="0 0 640 640">
                        <path fill="#212121" d="M262.2 48C248.9 48 236.9 56.3 232.2 68.8L216 112L120 112C106.7 112 96 122.7 96 136C96 149.3 106.7 160 120 160L520 160C533.3 160 544 149.3 544 136C544 122.7 533.3 112 520 112L424 112L407.8 68.8C403.1 56.3 391.2 48 377.8 48L262.2 48zM128 208L128 512C128 547.3 156.7 576 192 576L448 576C483.3 576 512 547.3 512 512L512 208L464 208L464 512C464 520.8 456.8 528 448 528L192 528C183.2 528 176 520.8 176 512L176 208L128 208zM288 280C288 266.7 277.3 256 264 256C250.7 256 240 266.7 240 280L240 456C240 469.3 250.7 480 264 480C277.3 480 288 469.3 288 456L288 280zM400 280C400 266.7 389.3 256 376 256C362.7 256 352 266.7 352 280L352 456C352 469.3 362.7 480 376 480C389.3 480 400 469.3 400 456L400 280z"/>
                    </svg>
                </button>
                <?php endif; ?>
            </div>
        </div>
        <div class="bm-cart-box-products__footer">
            <div class="bm-quantity">
                <?php if(!empty($product['quantity']) && isset($isQuantity)): ?>
                <div class="bm-quantity__text">x<?= $product['quantity']; ?></div>
                <?php else: ?>
                <div class="bm-quantity__inner">
                    <button class="bm-quantity__minus" type="button" aria-label="button minus">-</button>
                    <input
                            type="number" name="quantity"
                            min="1"
                            max="<?= $product['max_quantity'] ?? 999 ?>"
                            value="<?= $product['quantity'] ?>"
                            cart-item-key="<?= $product['id'] . '_' . ($product['variation_id'] ?? 0) ?>">
                    <button class="bm-quantity__plus" type="button" aria-label="button plus">+</button>
                </div>
                <?php endif; ?>
            </div>
            <?php if(!isset($isQuantity)): ?>
            <button class="bm-cart-box-products__remove" type="button" aria-label="Xóa sản phẩm" data-product-id="<?= $product['id'] ?>" data-variation-id="<?= $product['variation_id'] ?? 0 ?>">
                <svg xmlns="http://www.w3.org/2000/svg" height="24" width="24" viewBox="0 0 640 640">
                    <path fill="#212121" d="M262.2 48C248.9 48 236.9 56.3 232.2 68.8L216 112L120 112C106.7 112 96 122.7 96 136C96 149.3 106.7 160 120 160L520 160C533.3 160 544 149.3 544 136C544 122.7 533.3 112 520 112L424 112L407.8 68.8C403.1 56.3 391.2 48 377.8 48L262.2 48zM128 208L128 512C128 547.3 156.7 576 192 576L448 576C483.3 576 512 547.3 512 512L512 208L464 208L464 512C464 520.8 456.8 528 448 528L192 528C183.2 528 176 520.8 176 512L176 208L128 208zM288 280C288 266.7 277.3 256 264 256C250.7 256 240 266.7 240 280L240 456C240 469.3 250.7 480 264 480C277.3 480 288 469.3 288 456L288 280zM400 280C400 266.7 389.3 256 376 256C362.7 256 352 266.7 352 280L352 456C352 469.3 362.7 480 376 480C389.3 480 400 469.3 400 456L400 280z"/>
                </svg>
            </button>
            <?php endif; ?>
        </div>
    </div>
</div>