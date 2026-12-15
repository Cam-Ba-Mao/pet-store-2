<script>
    window.productVariations = <?= json_encode($data['variations_data'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
</script>
<?php
    // dd($data);
?>
<section class="bm-product-summary">
    <div class="container">
        <div class="bm-product-summary__row">
            <div class="bm-product-summary__gallery">
                <div class="bm-product-summary__gallery--list swiper">
                    <!-- Gallery chính -->
                    <div class="swiper-wrapper">
                        <?php foreach ($data['images'] as $image): ?>
                            <div class="swiper-slide bm-product-summary__gallery--item">
                                <div class="bm-product-summary__gallery--inner">
                                    <img src="<?= upload_url($image['image_url']); ?>" alt="<?= $image['title'] ?? $data['title'] ?>">
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="swiper bm-product-summary__gallery--nav">
                    <!-- Gallery nav (thumbnail) -->
                    <div class="swiper-wrapper">
                        <?php foreach ($data['images'] as $image): ?>
                            <div class="swiper-slide bm-product-summary__gallery--item">
                                <div class="bm-product-summary__gallery--inner">
                                    <div class="bm-product-summary__gallery--image bm-img-drop">
                                        <img src="<?= upload_url($image['image_url']); ?>" alt="<?= $image['title'] ?? $data['title'] ?>">
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="bm-product-summary__wrap"> 
                <div class="bm-product-summary__header">
                    <h1 class="bm-title"><?= $data['title']; ?></h1>
                    <div class="bm-product-summary__price">
                        <div class="bm-product-summary__price">
                            <?= get_price_display_array($data); ?>
                        </div>
                    </div>
                </div>
                <div class="bm-product-summary__body">
                    <?php if (!empty($data['grouped_variations'])): ?>
                        <?php foreach ($data['grouped_variations'] as $label => $values): ?>
                            <div class="bm-product-summary__variable">
                                <div class="bm-product-summary__variable--header">
                                    <label><?= $label ?></label>
                                </div>
                                <div class="bm-product-summary__variable--body">
                                    <ul>
                                        <?php foreach ($values as $index => $value): ?>
                                            <li>
                                                <button
                                                    type="button"
                                                    data-attribute="<?= $label ?>"
                                                    data-value="<?= $value ?>"
                                                    class="<?= $index === 0 ? 'is-active' : '' ?>"
                                                >
                                                    <?= $value ?>
                                                </button>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    <?php if($data['stock_status'] == 'instock'): ?>
                    <form class="cart" action="<?= get_product_link($id); ?>" method="POST" enctype="multipart/form-data">
                        <div class="bm-add-to-cart">
                            <div class="bm-quantity">
                                <div class="bm-quantity__inner">
                                    <button class="bm-quantity__minus" type="button" aria-label="button minus">-</button>
                                    <input type="number" name="quantity" value="1" maxlength="2" min="1" max="<?= get_max_purchase_quantity_array($data) ?>" aria-label="quantity">
                                    <button class="bm-quantity__plus" type="button" aria-label="button plus">+</button>
                                </div>
                            </div>
                            <div class="bm-add-to-cart__cta" name="add-to-cart" quantity="1" product_id="<?= $data['id'] ?>" data-variation-id="">Thêm vào giỏ hàng</div>
                        </div>
                    </form>
                    <?php elseif($data['stock_status'] == 'outofstock'): ?>
                        <a class="bm-btn bm-btn-primary" href="<?= get_product_link($data['id']) ?>">Hết hàng</a>
                    <?php endif; ?>
                </div>
                <div class="bm-product-summary__footer">
                    <h2>Thông tin chi tiết</h2>
                    <p class="bm-product-summary__sku">Mã sản phẩm: <strong class="sku-value"><?= $data['sku']; ?></strong></p>
                    <p><?= $data['excerpt']; ?></p>
                    <!-- Các thuộc tính cho sản phẩm đơn giản -->
                    <?php if (!empty($data['grouped_attributes'])): ?>
                        <?php foreach ($data['grouped_attributes'] as $label => $values): ?>
                            <p>
                                <span><?= $label ?>:</span> 
                                <?php foreach ($values as $value): ?>
                                <span><?= $value ?></span>
                                <?php endforeach; ?>
                            </p>                               
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>