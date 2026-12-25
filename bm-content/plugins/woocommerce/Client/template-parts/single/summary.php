<?php
$title = e($data['title']);
$images = $data['images'];
$category = $data['categories'][0] ?? null;
$canBuy = $data['in_stock'] && $data['has_price'];
?>
<?php if ($data['variations_data']): ?>
<script>
    window.productVariations = <?= json_encode($data['variations_data'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
</script>
<?php endif; ?>
<section class="bm-product-summary">
    <div class="container">
        <nav class="bm-breadcrumb">
            <ul>
                <li><a href="<?= home_url() ?>"><?= __('woocommerce::global.Trang chủ') ?></a></li>
                <li><a href="<?= woocommerce_page_url('shop') ?>"><?= __('woocommerce::global.Cửa hàng') ?></a></li>
                <?php if ($category): ?>
                <li><a href="<?= woocommerce_category_url($category) ?>"><?= e($category['title']) ?></a></li>
                <?php endif; ?>
            </ul>
        </nav>
        <div class="bm-product-summary__row">
            <div class="bm-product-summary__gallery">
                <div class="bm-product-summary__gallery--list swiper">
                    <div class="swiper-wrapper">
                        <?php foreach ($images ?: [['image_url' => null]] as $index => $image): ?>
                        <div class="swiper-slide">
                            <?= responsiveImage(upload_url($image['image_url']), [
                                'alt' => e(($image['title'] ?? '') ?: $data['title']),
                                'sizes' => [480, 768, 1024, 1440],
                                'sizes_attr' => '(max-width: 991px) 100vw, 640px',
                                'quality' => 85,
                                'loading' => $index === 0 ? 'eager' : 'lazy',
                                'fetchpriority' => $index === 0 ? 'high' : 'auto',
                                'placeholder' => woocommerce_placeholder(),
                            ]) ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php if (count($images) > 1): ?>
                <div class="bm-product-summary__gallery--nav swiper">
                    <div class="swiper-wrapper">
                        <?php foreach ($images as $image): ?>
                        <div class="swiper-slide">
                            <?= responsiveImage(upload_url($image['image_url']), ['sizes' => [160, 240], 'sizes_attr' => '110px', 'quality' => 78]) ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <div class="bm-product-summary__wrap">
                <h1><?= $title ?></h1>
                <div class="bm-product-summary__price"><?= get_price_display_array($data) ?></div>
                <?php if (trim(strip_tags((string) $data['excerpt'])) !== ''): ?>
                <div class="bm-product-summary__excerpt"><?= $data['excerpt'] ?></div>
                <?php endif; ?>

                <?php foreach ($data['grouped_variations'] as $label => $values): ?>
                <div class="bm-product-summary__variable">
                    <div class="bm-product-summary__label"><?= e($label) ?></div>
                    <ul>
                        <?php foreach ($values as $value): ?>
                        <?php $active = ($data['default_attributes'][$label] ?? null) === $value; ?>
                        <li><button type="button" data-attribute="<?= e($label) ?>" data-value="<?= e($value) ?>" class="<?= $active ? 'is-active' : '' ?>" aria-pressed="<?= $active ? 'true' : 'false' ?>"><?= e($value) ?></button></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endforeach; ?>

                <?php if ($canBuy): ?>
                <div class="bm-add-to-cart">
                    <?php woocommerce_get_template('common/quantity', ['max' => get_max_purchase_quantity_array($data)]); ?>
                    <button class="bm-btn bm-btn-outline-primary bm-add-to-cart__cta" type="button" quantity="1" product_id="<?= $data['id'] ?>" data-variation-id=""
                        data-text="<?= __('woocommerce::global.Thêm vào giỏ') ?>" data-out="<?= __('woocommerce::global.Hết hàng') ?>"><?= __('woocommerce::global.Thêm vào giỏ') ?></button>
                    <button class="bm-btn bm-btn-primary bm-add-to-cart__cta is-buy" type="button" quantity="1" product_id="<?= $data['id'] ?>" data-variation-id="" data-checkout="1"><?= __('woocommerce::global.Mua ngay') ?></button>
                </div>
                <?php elseif (!$data['in_stock']): ?>
                <button class="bm-btn" type="button" disabled><?= __('woocommerce::global.Hết hàng') ?></button>
                <?php endif; ?>
                <p class="bm-product-summary__stock" data-text="<?= __('woocommerce::global.Chỉ còn :count sản phẩm') ?>"><?= $data['stock_note'] ?></p>

                <dl class="bm-product-summary__info">
                    <dt><?= __('woocommerce::global.Giao hàng') ?></dt>
                    <dd><?= ($fee = bm_cart()->shippingFee()) > 0 ? woocommerce_price($fee) . ' ' . __('woocommerce::global.mỗi đơn') : __('woocommerce::global.Miễn phí') ?></dd>
                    <?php if ($data['sku'] || $data['variations_data']): ?>
                    <dt><?= __('woocommerce::global.Mã sản phẩm') ?></dt>
                    <dd class="bm-product-summary__sku"><span class="sku-value"><?= e($data['sku'] ?: '---') ?></span></dd>
                    <?php endif; ?>
                    <?php foreach ($data['grouped_attributes'] as $label => $values): ?>
                    <?php if (!isset($data['grouped_variations'][$label])): ?>
                    <dt><?= e($label) ?></dt>
                    <dd><?= e(implode(', ', $values)) ?></dd>
                    <?php endif; ?>
                    <?php endforeach; ?>
                </dl>
            </div>
        </div>
    </div>
</section>
