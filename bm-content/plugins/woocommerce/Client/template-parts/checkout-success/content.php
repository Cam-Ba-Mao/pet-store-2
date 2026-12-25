<div class="bm-checkout-success">
    <div class="container">
        <div class="bm-checkout-success__inner">
            <?php if ($page['success']): ?>
            <div class="bm-checkout-success__image">
                <img src='<?= plugin_url('woocommerce/html/dist/images/checkout/checkout-success.svg'); ?>' alt="checkout-success">
            </div>
            <?php endif; ?>
            <h1 class="bm-checkout-success__title"><?= e($page['title']); ?></h1>
            <div class="bm-checkout-success__desc"> 
                <p><?= e($page['message']); ?></p>
            </div>
            <div class="bm-bank-info" id="bank_transfer_info" style="display:none;">
                <div class="bm-bank-info__row">
                    <div class="bm-bank-info__content">
                        <h2>Thông tin chuyển khoản</h2>
                        <ul>
                            <li>
                                <strong>Ngân hàng:</strong> 
                                <span id="bank_name"></span>
                            </li>
                            <li>
                                <strong>Chủ tài khoản:</strong> 
                                <span id="account_name"></span>
                            </li>
                            <li>
                                <strong>Số tài khoản:</strong>
                                <div class="info-wrap">
                                    <span id="account_number"></span>
                                    <button class="copy-btn" data-copy="account_number">Copy</button>
                                </div>
                            </li>
                            <li>
                                <strong>Nội dung chuyển khoản:</strong>
                                <div class="info-wrap">
                                    <span id="note"></span>
                                    <button class="copy-btn" data-copy="note">Copy</button>
                                </div>
                            </li>
                        </ul>
                    </div>
                    <div class="bm-bank-qr" id="vietqr_section">
                        <div class="bm-bank-qr__title">Hoặc quét mã QR để chuyển khoản:</div>
                        <div class="bm-bank-qr__image">
                            <img id="vietqr_image" src="" alt="QR chuyển khoản">
                        </div>
                    </div>
                </div>
            </div>
            <div class="bm-checkout-success__cta">
                <?php if (!empty($page['cartUrl'])): ?>
                <a class="bm-btn bm-btn-primary" href="<?= $page['cartUrl'] ?>">Quay lại giỏ hàng</a>
                <?php endif; ?>
                <a class="bm-btn bm-btn-primary" href="<?= $page['shopUrl'] ?>">Tiếp tục mua hàng</a>
            </div>
        </div>
    </div>
</div>