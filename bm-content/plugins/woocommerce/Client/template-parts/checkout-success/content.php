<section class="bm-checkout-success">
    <div class="container">
        <div class="bm-checkout-success__inner <?= $page['success'] ? 'is-success' : 'is-error' ?>">
            <div class="bm-checkout-success__icon" aria-hidden="true">
                <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="<?= $page['success'] ? 'M5 12.5l4.5 4.5L19 7.5' : 'M12 6v7M12 17.5v.01' ?>"/></svg>
            </div>
            <h1 class="bm-checkout-success__title"><?= e($page['title']) ?></h1>
            <?php if ($page['message']): ?>
            <p class="bm-checkout-success__desc"><?= e($page['message']) ?></p>
            <?php endif; ?>
            <div class="bm-bank-info" id="bank_transfer_info" style="display:none">
                <div>
                    <h2><?= __('woocommerce::global.Thông tin chuyển khoản') ?></h2>
                    <dl>
                        <?php foreach ([
                            'bank_name' => [__('woocommerce::global.Ngân hàng'), false],
                            'account_name' => [__('woocommerce::global.Chủ tài khoản'), false],
                            'account_number' => [__('woocommerce::global.Số tài khoản'), true],
                            'note' => [__('woocommerce::global.Nội dung chuyển khoản'), true],
                        ] as $id => [$label, $copy]): ?>
                        <dt><?= $label ?></dt>
                        <dd>
                            <span id="<?= $id ?>"></span>
                            <?php if ($copy): ?>
                            <button class="copy-btn" type="button" data-copy="<?= $id ?>" data-done="<?= __('woocommerce::global.Đã chép') ?>"><?= __('woocommerce::global.Chép') ?></button>
                            <?php endif; ?>
                        </dd>
                        <?php endforeach; ?>
                    </dl>
                </div>
                <div class="bm-bank-qr" id="vietqr_section" style="display:none">
                    <img id="vietqr_image" alt="<?= __('woocommerce::global.Mã QR chuyển khoản') ?>">
                    <p><?= __('woocommerce::global.Quét mã QR để chuyển khoản') ?></p>
                </div>
            </div>
            <div class="bm-checkout-success__cta">
                <?php if (!empty($page['cartUrl'])): ?>
                <a class="bm-btn bm-btn-primary" href="<?= $page['cartUrl'] ?>"><?= __('woocommerce::global.Quay lại giỏ hàng') ?></a>
                <?php endif; ?>
                <a class="bm-btn <?= empty($page['cartUrl']) ? 'bm-btn-primary' : 'bm-btn-outline-primary' ?>" href="<?= $page['shopUrl'] ?>"><?= __('woocommerce::global.Tiếp tục mua sắm') ?></a>
            </div>
        </div>
    </div>
</section>
