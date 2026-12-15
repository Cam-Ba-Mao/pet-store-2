<section class="bm-account">
    <div class="container">
        <div class="bm-account__row">
            <div class="bm-account__left">
                <?php get_template_part('template-parts/my-account/tab', ['data' => $data['user']]); ?>
            </div>
            <div class="bm-account__right">
                <?php if(session('success')): ?>
                <div class="bm-account-confirm-notification">
                    <div class="bm-account-confirm-notification__icon">
                        <svg xmlns="http://www.w3.org/2000/svg" height="24" width="24" viewBox="0 0 640 640">
                        <path fill="#27A376" d="M320 64C334.7 64 348.2 72.1 355.2 85L571.2 485C577.9 497.4 577.6 512.4 570.4 524.5C563.2 536.6 550.1 544 536 544L104 544C89.9 544 76.9 536.6 69.6 524.5C62.3 512.4 62.1 497.4 68.8 485L284.8 85C291.8 72.1 305.3 64 320 64zM320 232C306.7 232 296 242.7 296 256L296 368C296 381.3 306.7 392 320 392C333.3 392 344 381.3 344 368L344 256C344 242.7 333.3 232 320 232zM346.7 448C347.3 438.1 342.4 428.7 333.9 423.5C325.4 418.4 314.7 418.4 306.2 423.5C297.7 428.7 292.8 438.1 293.4 448C292.8 457.9 297.7 467.3 306.2 472.5C314.7 477.6 325.4 477.6 333.9 472.5C342.4 467.3 347.3 457.9 346.7 448z"/>
                        </svg>
                    </div>
                    <div class="bm-account-confirm-notification__text">
                        <span><?= session('success'); ?></span>
                    </div>
                </div>
                <?php endif; ?>
                <?php if(session('error')): ?>
                    <div class="bm-account-confirm-notification">
                        <div class="bm-account-confirm-notification__icon">
                            <svg xmlns="http://www.w3.org/2000/svg" height="24" width="24" viewBox="0 0 640 640">
                            <path fill="#dc3545" d="M320 64C334.7 64 348.2 72.1 355.2 85L571.2 485C577.9 497.4 577.6 512.4 570.4 524.5C563.2 536.6 550.1 544 536 544L104 544C89.9 544 76.9 536.6 69.6 524.5C62.3 512.4 62.1 497.4 68.8 485L284.8 85C291.8 72.1 305.3 64 320 64zM320 232C306.7 232 296 242.7 296 256L296 368C296 381.3 306.7 392 320 392C333.3 392 344 381.3 344 368L344 256C344 242.7 333.3 232 320 232zM346.7 448C347.3 438.1 342.4 428.7 333.9 423.5C325.4 418.4 314.7 418.4 306.2 423.5C297.7 428.7 292.8 438.1 293.4 448C292.8 457.9 297.7 467.3 306.2 472.5C314.7 477.6 325.4 477.6 333.9 472.5C342.4 467.3 347.3 457.9 346.7 448z"/>
                            </svg>
                        </div>
                        <div class="bm-account-confirm-notification__text">
                            <span><?= session('error'); ?></span>
                        </div>
                    </div>
                <?php endif; ?>
                <div class="bm-my-account">
                    <div class="bm-my-account__title">Đơn hàng của tôi</div>
                    <div class="bm-notification-tab" data-tabs>
                        <div class="bm-tabs-wrapper">
                            <ul class="bm-tabs">
                                <li class="bm-tab active" data-tab-target="#tab-all"><span>Tất cả</span></li>
                                <li class="bm-tab" data-tab-target="#tab-pending"><span>Chờ xử lý</span></li>
                                <li class="bm-tab" data-tab-target="#tab-processing"><span>Đang vận chuyển</span></li>
                                <li class="bm-tab" data-tab-target="#tab-completed"><span>Hoàn thành</span></li>
                                <li class="bm-tab" data-tab-target="#tab-cancelled"><span>Đã hủy</span></li>
                            </ul>
                        </div>

                        <div class="bm-tab-content">

                            <!-- Tất cả -->
                            <div class="show" id="tab-all" data-tab-content>
                                <?php get_template_part('template-parts/my-account/my-orders/loop-order-item', ['orders' => $data['orders_all']]); ?>
                            </div>

                            <div id="tab-pending" data-tab-content>
                                <?php get_template_part('template-parts/my-account/my-orders/loop-order-item', ['orders' => $data['orders_pending']]); ?>
                            </div>

                            <div id="tab-processing" data-tab-content>
                                <?php get_template_part('template-parts/my-account/my-orders/loop-order-item', ['orders' => $data['orders_processing']]); ?>
                            </div>

                            <div id="tab-completed" data-tab-content>
                                <?php get_template_part('template-parts/my-account/my-orders/loop-order-item', ['orders' => $data['orders_completed']]); ?>
                            </div>

                            <div id="tab-cancelled" data-tab-content>
                                <?php get_template_part('template-parts/my-account/my-orders/loop-order-item', ['orders' => $data['orders_cancelled']]); ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>