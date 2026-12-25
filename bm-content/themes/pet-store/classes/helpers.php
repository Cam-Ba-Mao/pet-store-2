<?php
/**
 * Đường dẫn file trong html/dist
 */
function petstore_dist($path)
{
    return get_template_directory_uri() . '/html/dist/' . $path;
}

/**
 * Đường dẫn trang theo mẫu trang, chuỗi rỗng nếu chưa tạo trang đó
 */
function petstore_page_url($template)
{
    $id = get_page_id_by_template('page-templates/' . $template);
    return $id ? get_page_link($id) : '';
}

/**
 * Trang đăng nhập của giao diện, chưa tạo thì dùng trang đăng nhập của quản trị
 */
function petstore_login_url()
{
    return petstore_page_url('login') ?: url('bm-login');
}

function petstore_has_shop()
{
    return function_exists('bm_cart');
}

/**
 * Dữ liệu của trang kèm các trường BM ACF
 */
function petstore_page_data($id)
{
    $page = \BmAdmin\Modules\Page\Models\PageModel::find($id);
    return array_merge($page ? $page->toArray() : [], get_fields($id) ?: []);
}

/**
 * Các mục trong trang tài khoản: mã => [đường dẫn, tên, biểu tượng]
 */
function petstore_account_tabs()
{
    $url = petstore_page_url('my-account');
    if (!$url) {
        return [];
    }

    $vi = frontend_locale() === 'vi';
    $tabs = ['profile' => [$url, __('theme::my-account.personal_profile'), 'user']];

    if (petstore_has_shop()) {
        $tabs['orders'] = [$url . '?page=' . ($vi ? 'don-hang-cua-toi' : 'my-order'), __('theme::my-account.my_order'), 'bag'];
    }

    return $tabs + [
        'address'  => [$url . '?page=' . ($vi ? 'dia-chi-giao-hang' : 'address'), __('theme::my-account.address'), 'pin'],
        'password' => [$url . '?page=' . ($vi ? 'doi-mat-khau' : 'change-password'), __('theme::my-account.change_password'), 'lock'],
    ];
}

/**
 * Mục đang mở trong trang tài khoản, dùng được cả đường dẫn tiếng Việt và tiếng Anh
 */
function petstore_account_current()
{
    if (!is_page_template('page-templates/my-account')) {
        return null;
    }

    return [
        '' => 'profile',
        'don-hang-cua-toi' => 'orders',
        'my-order' => 'orders',
        'dia-chi-giao-hang' => 'address',
        'address' => 'address',
        'doi-mat-khau' => 'password',
        'change-password' => 'password',
    ][(string) request()->query('page')] ?? null;
}

function petstore_avatar_url($avatar)
{
    return $avatar && is_file(upload_path($avatar)) ? upload_url($avatar) : bm_admin_directory_uri('html/dist/images/default-avatar.png');
}

/**
 * Thông báo lưu bằng bm_flash() ở lần tải trang trước
 */
function petstore_notices()
{
    foreach (['error' => 'error', 'success' => 'success', 'info' => 'info'] as $key => $type) {
        if ($message = session($key)) {
            printf('<div class="bm-admin-notice notice-%s" role="status">%s</div>', $type, e($message));
        }
    }
}

/**
 * Các trang mạng xã hội đã điền trong Giao diện → Tùy chỉnh
 */
function petstore_socials()
{
    $socials = [];
    foreach (['facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube'] as $key => $label) {
        if ($url = get_theme_option($key)) {
            $socials[] = ['icon' => $key, 'label' => $label, 'url' => $url];
        }
    }
    return $socials;
}

function petstore_phones()
{
    return array_filter([get_theme_option('hotline'), get_theme_option('hotline_2')]);
}

function petstore_tel($phone)
{
    return 'tel:' . preg_replace('/[^0-9+]/', '', $phone);
}

/**
 * Biểu tượng nét mảnh, lấy màu theo chữ
 */
function petstore_icon($name)
{
    $paths = [
        'search'    => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
        'menu'      => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'close'     => '<path d="M6 6l12 12M18 6 6 18"/>',
        'bag'       => '<path d="M5 8h14l1 13H4L5 8Z"/><path d="M8.5 10.5V7a3.5 3.5 0 0 1 7 0v3.5"/>',
        'user'      => '<circle cx="12" cy="8" r="4"/><path d="M4 21c.8-4.2 4-6 8-6s7.2 1.8 8 6"/>',
        'home'      => '<path d="m3 11 9-7 9 7"/><path d="M5.5 9.5V20h13V9.5"/><path d="M10 20v-6h4v6"/>',
        'shop'      => '<path d="M4 10v10h16V10"/><path d="M3 10l2-6h14l2 6a3 3 0 0 1-6 0 3 3 0 0 1-6 0 3 3 0 0 1-6 0Z"/>',
        'news'      => '<path d="M4 5h13v14H6a2 2 0 0 1-2-2V5Z"/><path d="M17 9h3v8a2 2 0 0 1-2 2h-1"/><path d="M7.5 9h6M7.5 12.5h6M7.5 16h4"/>',
        'phone'     => '<path d="M6 3h3l1.5 5-2 1.5a12 12 0 0 0 6 6l1.5-2 5 1.5v3a2.5 2.5 0 0 1-2.7 2.5C10.5 20 4 13.5 3.5 5.7A2.5 2.5 0 0 1 6 3Z"/>',
        'mail'      => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/>',
        'pin'       => '<path d="M12 21s7-6.2 7-11a7 7 0 0 0-14 0c0 4.8 7 11 7 11Z"/><circle cx="12" cy="10" r="2.5"/>',
        'clock'     => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/>',
        'lock'      => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7.5a4 4 0 0 1 8 0V11"/>',
        'logout'    => '<path d="M14 4H6a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h8"/><path d="M10 12h11M17.5 8.5 21 12l-3.5 3.5"/>',
        'mic'       => '<rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5.5 11.5a6.5 6.5 0 0 0 13 0M12 18v3"/>',
        'camera'    => '<path d="M4 8h3l1.5-3h7L17 8h3a1 1 0 0 1 1 1v9a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V9a1 1 0 0 1 1-1Z"/><circle cx="12" cy="13" r="3.5"/>',
        'eye'       => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
        'up'        => '<path d="M12 20V5M6 11l6-6 6 6"/>',
        'prev'      => '<path d="m14.5 5-7 7 7 7"/>',
        'next'      => '<path d="m9.5 5 7 7-7 7"/>',
        'facebook'  => '<path d="M14 21v-8h3l.5-3.5H14V7.5c0-1.2.5-2 2-2h1.5V2.3A17 17 0 0 0 15.2 2C12.6 2 11 3.6 11 6.7v2.8H8V13h3v8"/>',
        'instagram' => '<rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="4"/><path d="M17 7h.01"/>',
        'youtube'   => '<rect x="2.5" y="5.5" width="19" height="13" rx="4"/><path d="m10 9 5 3-5 3V9Z"/>',
    ];

    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . ($paths[$name] ?? '') . '</svg>';
}
