<section class="bm-account">
    <div class="container">
        <div class="bm-account__row">
            <div class="bm-account__left">
                <?php get_template_part('template-parts/my-account/tab', ['data' => $data['user']]); ?>
            </div>
            <div class="bm-account__right">
                <div class="bm-my-account">
                    <div class="bm-my-account__image">
                        <img src="<?= get_template_directory_uri().'/html/dist/images/account/background_silver.webp'; ?>" alt="">
                    </div>
                    <div class="bm-benefits user-detail">
                        <div class="bm-benefits-parent">
                            <div class="bm-benefits-parent__title"><?= __('theme::my-account.achievements') . ' ' . date('Y') ?></div>
                            <div class="bm-benefits">
                                <div class="bm-benefits-child">
                                    <span class="bm-benefits-child__title"><?= __('theme::my-account.order_number') ?></span>
                                    <span class="bm-benefits-child__value"><?= number_format($data['total_orders']) ?> <?= __('theme::my-account.order') ?></span>
                                </div>
                                <div class="bm-benefits-child">
                                    <span class="bm-benefits-child__title"><?= __('theme::my-account.paid') ?></span>
                                    <span class="bm-benefits-child__value"><?= number_format($data['total_paid'], 0, ',', '.') ?> đ</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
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
                <?php $pendingEmail = get_user_meta($data['user']['id'], 'pending_email'); ?>
                <?php if ($pendingEmail && $pendingEmail !== $data['user']['user_email']): ?>
                    <div class="bm-account-confirm-notification">
                        <div class="bm-account-confirm-notification__icon">
                            <svg xmlns="http://www.w3.org/2000/svg" height="24" width="24" viewBox="0 0 640 640">
                            <path fill="#dc3545" d="M320 64C334.7 64 348.2 72.1 355.2 85L571.2 485C577.9 497.4 577.6 512.4 570.4 524.5C563.2 536.6 550.1 544 536 544L104 544C89.9 544 76.9 536.6 69.6 524.5C62.3 512.4 62.1 497.4 68.8 485L284.8 85C291.8 72.1 305.3 64 320 64zM320 232C306.7 232 296 242.7 296 256L296 368C296 381.3 306.7 392 320 392C333.3 392 344 381.3 344 368L344 256C344 242.7 333.3 232 320 232zM346.7 448C347.3 438.1 342.4 428.7 333.9 423.5C325.4 418.4 314.7 418.4 306.2 423.5C297.7 428.7 292.8 438.1 293.4 448C292.8 457.9 297.7 467.3 306.2 472.5C314.7 477.6 325.4 477.6 333.9 472.5C342.4 467.3 347.3 457.9 346.7 448z"/>
                            </svg>
                        </div>
                        <div class="bm-account-confirm-notification__text">
                            Email mới (<code><?= $pendingEmail ?></code>) đang chờ xác nhận.
                            <a href="<?= current_url() . '?action=cancel-email' ?>">Hủy</a>
                        </div>
                    </div>
                <?php endif; ?>
                <div class="bm-my-account user-detail">
                    <div class="bm-my-account__title"><?= __('theme::my-account.personal_profile') ?></div>
                    <?php
                        $gender   = get_user_meta($data['user']['id'], 'gender', true);
                        $birthday = get_user_meta($data['user']['id'], 'birthday', true);
                    ?>
                    <form class="bm-frontend-form" action="<?= current_url() ?>" method="POST">
                        <input type="hidden" name="_token" value="<?= csrf_token(); ?>">
                        <div class="bm-field-container">
                            <div class="bm-field">
                                <label class="bm-field-label" for="username"><?= __('theme::my-account.username') ?> <span class="bm-required-label">&nbsp;*</span></label>
                                <input class="bm-form-control" type="text" placeholder="Nhập tên đăng nhập" id="username" name="username" autocomplete="off" disabled value="<?= session('user_name') ?? 'Khách' ?>">
                                <p class="bm-description"><?= __('theme::my-account.username_not_allowed') ?></p>
                            </div>
                            <div class="bm-field">
                                <label class="bm-field-label" for="email">Email</label>
                                <input class="bm-form-control" type="email" placeholder="Nhập email" id="email" name="email" autocomplete="off" required value="<?= $data['user']['user_email'] ?? '';  ?>">
                                <p class="bm-description"><?= __('theme::my-account.change_email') ?></p>
                            </div>
                            <div class="bm-field">
                                <label class="bm-field-label" for="phone-number"><?= __('theme::my-account.phone_number') ?></label>
                                <input class="bm-form-control" type="tel" placeholder="Nhập Số điện thoại" id="phone-number" name="phone-number" autocomplete="off" value="<?= $data['user']['phone'] ?? '';  ?>">
                            </div>
                            <div class="bm-field">
                                <label class="bm-field-label" for="full-name"><?= __('theme::my-account.fullname') ?><span class="bm-required-label">&nbsp;*</span></label>
                                <input class="bm-form-control" type="text" placeholder="Nhập Số điện thoại" id="full-name" name="full-name" autocomplete="off" required value="<?= $data['user']['display_name'] ?? '';  ?>">
                            </div>
                            <div class="bm-field field-radio style-inline">
                                <div class="bm-field-label"><?= __('theme::my-account.gender') ?></div>
                                <ul>
                                    <li>
                                        <input class="bm-form-control-inline" type="radio" id="male" name="gender" value="Male" 
                                            <?= $gender === 'Male' ? 'checked' : '' ?>>
                                        <label class="bm-field-label-inline" for="male"><?= __('theme::my-account.male') ?></label>
                                    </li>
                                    <li>
                                        <input class="bm-form-control-inline" type="radio" id="female" name="gender" value="Female"
                                            <?= $gender === 'Female' ? 'checked' : '' ?>>
                                        <label class="bm-field-label-inline" for="female"><?= __('theme::my-account.female') ?></label>
                                    </li>
                                </ul>
                            </div>
                            <div class="bm-field field-birthday">
                                <label class="bm-field-label" for="birthday"><?= __('theme::my-account.birth') ?></label>
                                <div class="field-birthday__wrap">
                                    <input class="bm-form-control hasDatepicker" type="text" placeholder="Nhập ngày sinh" id="birthday" name="birthday" autocomplete="off" value="<?= $birthday ?>">
                                    <div class="field-birthday__icon">
                                        <svg xmlns="http://www.w3.org/2000/svg" height="24" width="24" viewBox="0 0 640 640">
                                        <path fill="#212121" d="M216 64C229.3 64 240 74.7 240 88L240 128L400 128L400 88C400 74.7 410.7 64 424 64C437.3 64 448 74.7 448 88L448 128L480 128C515.3 128 544 156.7 544 192L544 480C544 515.3 515.3 544 480 544L160 544C124.7 544 96 515.3 96 480L96 192C96 156.7 124.7 128 160 128L192 128L192 88C192 74.7 202.7 64 216 64zM480 496C488.8 496 496 488.8 496 480L496 416L408 416L408 496L480 496zM496 368L496 288L408 288L408 368L496 368zM360 368L360 288L280 288L280 368L360 368zM232 368L232 288L144 288L144 368L232 368zM144 416L144 480C144 488.8 151.2 496 160 496L232 496L232 416L144 416zM280 416L280 496L360 496L360 416L280 416zM216 176L160 176C151.2 176 144 183.2 144 192L144 240L496 240L496 192C496 183.2 488.8 176 480 176L216 176z"/>
                                        </svg>     
                                    </div>
                                </div>
                            </div>
                            <?php $zaloClass = '\\BmContent\\Plugins\\BmSocialLogin\\Services\\ZaloService'; ?>
                            <?php if(class_exists($zaloClass) && $zaloClass::enabled()): ?>
                            <div class="bm-field">
                                <label class="bm-field-label" for="full-name">Liên kết Zalo</label>
                                <?php if($data['user']['zalo_id']): ?>
                                    <span class="text-success" data-id="<?= $data['user']['zalo_id']; ?>">Đã liên kết</span>
                                <?php else: ?>
                                    <a href="<?= url('zalo-connect') ?>" class="bm-connect-zalo">Liên kết Zalo</a>
                                <?php endif;?>
                                <p class="bm-description">Liên kết tài khoản Zalo để đăng nhập nhanh hơn.</p>
                            </div>
                            <?php endif; ?>
                        </div>
                        <div class="bm-submit-container">
                            <button class="bm-submit" type="submit"><?= __('theme::my-account.submit') ?></button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
<style>
    .bm-connect-zalo {
        /* text-decoration: underline; */
        padding: 6px;
        white-space: nowrap;
        font-weight: 500;
        font-size: 14px;
        color: #2271b1;
        border: 1px solid #2271b1;
        border-radius: 4px;
        background: #f6f7f7;
    }
    .text-success {
        font-weight: bold;
        color: green;
    }
</style>