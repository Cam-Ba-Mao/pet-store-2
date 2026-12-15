<?php
    use BmContent\Plugins\Woocommerce\Models\OrderModel;

    $avatar_url = $data['avatar'] ? upload_url($data['avatar']) : bm_admin_directory_uri('html/dist/images/default-avatar.png');
    $gender   = get_user_meta($data['id'], 'gender', true);
    $birthday = get_user_meta($data['id'], 'birthday', true);

    // === Lấy thống kê đơn hàng ===
    $total_orders = OrderModel::where('user_id', $data['id'])->count();

    $total_paid = OrderModel::where('user_id', $data['id'])
        ->where('status', 'completed')
        ->sum('total'); // hoặc 'total' tùy tên cột bạn dùng
?>

<div class="bm-account-info">
    <div class="bm-account-rank">
        <div class="bm-account-rank__icon">
            <label for="avatar_logo">
                <img class="avatar-preview" src="<?= $avatar_url; ?>" alt="">
                <span>
                    <img src="<?= get_template_directory_uri().'/html/dist/images/account/icon-camera.png'; ?>" alt="Chọn ảnh đại diện">
                </span>
            </label>
            <input class="d-none" type="file" id="avatar_logo" name="avatar" accept="image/*">
        </div>
        <div class="bm-account-rank__info">
            <div class="bm-account-rank__info--background">
                <span><?= $data['display_name'] ?? 'Khách';  ?></span>
            </div>
        </div>
    </div>
    <div class="user-rank-promotions-mobile">
        <div class="user-rank-promotions-mobile__column">
            <span><?= __('theme::my-account.order_number') ?></span>
            <span><?= number_format($total_orders) ?> <?= __('theme::my-account.order') ?></span>
        </div>
        <div style="border-right: 1px solid #E0E0E0; min-height: 50px;"></div>
        <div class="user-rank-promotions-mobile__column">
            <span><?= __('theme::my-account.paid') ?></span>
            <span><?= number_format($total_paid, 0, ',', '.') ?> đ</span>
        </div>
    </div>
    <hr class="hr-mobile">
    <div class="bm-account-tab">
        <ul>
            <?php
            $pageAccount = get_page_by_template('page-templates/my-account');
            $link = $pageAccount ? get_page_link($pageAccount['id']) : '/tai-khoan';
            $lang = frontend_locale();

            $pages = [
                [
                    'img'  => 'orders',
                    'query_string'=> $lang === 'vi' ? 'don-hang-cua-toi' : 'my-order',
                    'title'=> __('theme::my-account.my_order'),
                ],
                [
                    'img'  => 'address',
                    'query_string'=> $lang === 'vi' ? 'dia-chi-giao-hang' : 'address',
                    'title'=> __('theme::my-account.address'),
                ],
                [
                    'img'  => 'password',
                    'query_string'=> $lang === 'vi' ? 'doi-mat-khau' : 'change-password',
                    'title'=> __('theme::my-account.change_password'),
                ],
            ];

            // Lấy tham số hiện tại
            $currentPage = $_GET['page'] ?? null;
            $currentUrl  = strtok($_SERVER['REQUEST_URI'], '?'); // URL không có query
            ?>

            <li class="<?= !$currentPage && is_current_page($pageAccount['id']) ? 'active' : '' ?>">
                <a href="<?= $link; ?>">
                    <div class="bm-tab-icon">
                        <img src="<?= get_template_directory_uri().'/html/dist/images/account/icon-tab/account.svg'; ?>" alt="">
                    </div><?= $pageAccount['title'] ?>
                </a>
            </li>

            <?php foreach($pages as $p): ?>
                <li class="<?= $currentPage === $p['query_string'] ? 'active' : '' ?>">
                    <a href="<?= $link.'?page='.$p['query_string']; ?>">
                        <div class="bm-tab-icon">
                            <img src="<?= get_template_directory_uri().'/html/dist/images/account/icon-tab/'.$p['img'].'.svg'; ?>" alt="">
                        </div><?= $p['title'] ?>
                    </a>
                </li>
            <?php endforeach; ?>

            <!-- <li>
                <a href="./my-order.html">
                    <div class="bm-tab-icon">
                        <img src="<?= get_template_directory_uri().'/html/dist/images/account/icon-tab/orders.svg'; ?>" alt="">
                    </div>Đơn hàng của tôi
                </a>
            </li>
            <li>
                <a href="./shipping-address.html">
                    <div class="bm-tab-icon">
                        <img src="<?= get_template_directory_uri().'/html/dist/images/account/icon-tab/account.svg'; ?>" alt="">
                    </div>Địa chỉ giao hàng
                </a>
            </li>
            <?php
                $pageID = get_page_id_by_template('page-templates/change-password');
                $link = $pageID ? get_page_link($pageID) : '/tai-khoan';
            ?>
            <li>
                <a href="<?= $link; ?>">
                    <div class="bm-tab-icon">
                        <img src="<?= get_template_directory_uri().'/html/dist/images/account/icon-tab/account.svg'; ?>" alt="">
                    </div>Đổi mật khẩu
                </a>
            </li>
            <li>
                <a href="/notifications.html">
                    <div class="bm-tab-icon">
                        <img src="<?= get_template_directory_uri().'/html/dist/images/account/icon-tab/notification.svg'; ?>" alt="">
                    </div>Thông báo
                </a>
            </li> -->
        </ul>
    </div>
</div>