<?php 
namespace BmContent\Plugins\Woocommerce\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Admin {
    public static function init() {            
        add_filter('admin_menu', [self::class, 'register_admin_menu']);               
        add_filter('bm_admin_modules_default_actions', [self::class, 'modules_default_actions']);
        add_filter('dashboard_stat_counters', [self::class, 'dashboard_stat_counters']);               
        add_filter('bm_admin_notice_stream_hooks', [self::class, 'bm_admin_notice_stream_hooks'], 10, 2);   
                 
    }

    /** Thêm quyền vào trang Cài đặt sản phẩm */
    public static function modules_default_actions($actions) {
        $actions['product'][] = 'setting';
        return $actions;
    }

    public static function bm_admin_notice_stream_hooks($hooks, $userId) {
        // Kiểm tra xem bảng có tồn tại không trước khi query để tránh lỗi crash stream nếu chưa migrate
        if (!bm_has_table('bm_orders')) {
            return $hooks;
        }
        
        $wooCount = cache()->remember('pending_orders_count', 2, function() {
            return DB::table('bm_orders')->where('status', 'pending')->count();
        });

        $hooks[] = [
            'hook'   => 'order',
            'notice' => ($wooCount > 0) ? '<small class="bm-badge">'.$wooCount.'</small>' : '',
            'count'  => $wooCount // Truyền thêm biến này để bên Controller tự tính tổng title
        ];

        return $hooks;
    }   

    public static function dashboard_stat_counters($stats) {
        $productCount = 0;
        $orderCount = 0;

        // Đếm sản phẩm và đơn hàng từ DB của WooCommerce
        if (bm_has_table('bm_products') && bm_has_table('bm_orders')) {
            $productCount = DB::table('bm_products')->count(); 
            $orderCount = DB::table('bm_orders')->count();
        }

        // Định nghĩa 2 item mới của WooCommerce
        $wooStats = [
            'product' => [
                'count' => $productCount,
                'label' => 'Sản phẩm',
                'bg_class' => 'bg-aqua',
                'icon' => 'fa-brands fa-product-hunt',
                'url' => admin_url('product', 'index'),
            ],
            'order' => [
                'count' => $orderCount,
                'label' => 'Đơn hàng',
                'bg_class' => 'bg-red',
                'icon' => 'fa-shopping-cart',
                'url' => admin_url('order', 'index'),
            ]
        ];

        // Cách 1: Nếu muốn Sản phẩm, Đơn hàng đè lên vị trí số 3 và số 4 (Thay thế hoàn toàn Bình luận, User)
        return array_merge(array_slice($stats, 0, 2), $wooStats);

        // Cách 2: Đẩy Sản phẩm, Đơn hàng lên đầu bảng luôn, các cái cũ tự lùi về sau
        // return array_merge($wooStats, $stats);
    }

    public static function register_admin_menu($menus) {
        // 1. Tách phần tử cuối (Cấu hình/Cài đặt) ra để luôn đảm bảo nó nằm dưới cùng sau khi merge
        $optionMenu = array_pop($menus);

        // 📦 2. ĐỊNH NGHĨA MENU: SẢN PHẨM
        $productMenu = [
            'title'      => 'Sản phẩm',
            'route'      => 'product',
            'icon'       => 'fa-brands fa-product-hunt',
            'menu_order' => 3, // Sắp xếp thứ tự hiển thị
            'children'   => [
                ['title' => 'Tất cả sản phẩm',  'route' => 'product'],
                ['title' => 'Thêm mới',        'route' => 'product/create'],
                ['title' => 'Danh mục',        'route' => 'product/category'],
                ['title' => 'Các thuộc tính',   'route' => 'product/attributes'],
                ['title' => 'Mã giảm giá',     'route' => 'coupon'],
                ['title' => 'Cài đặt',     'route' => 'product/setting'],
            ]
        ];

        // Lấy số đơn hàng pending ngay tại đây để đóng gói vào menu
        $pendingOrdersCount = 0;
        if (bm_has_table('bm_orders')) {
            $pendingOrdersCount = DB::table('bm_orders')->where('status', 'pending')->count();
        }

        // 📦 3. ĐỊNH NGHĨA MENU: ĐƠN HÀNG (Cùng cấp với Sản phẩm)
        $orderMenu = [
            'title'      => 'Đơn hàng',
            'route'      => 'order',
            'icon'       => 'fa-solid fa-shopping-cart', // Bạn thay class icon tùy ý nhé
            'menu_order' => 4,
            'badge'      => $pendingOrdersCount > 0 ? $pendingOrdersCount : null, //
            'children'   => [
                ['title' => 'Tất cả đơn hàng', 'route' => 'order'],
                // ['title' => 'Tạo đơn hàng',   'route' => 'orders/create'],
                // ['title' => 'Thống kê',       'route' => 'orders/reports'],
            ]
        ];

        // 📦 4. ĐỊNH NGHĨA MENU: THANH TOÁN (Cùng cấp với Sản phẩm)
        $paymentMenu = [
            'title'      => 'Thanh toán',
            'route'      => 'payment-method',
            'icon'       => 'fa-solid fa-credit-card', // Bạn thay class icon tùy ý nhé
            'menu_order' => 5,
            // 'children'   => [
            //     ['title' => 'Phương thức',    'route' => 'payments/methods'],
            //     ['title' => 'Giao dịch',      'route' => 'payments/transactions'],
            // ]
        ];

        // 🛠️ Helper quy đổi Array sang Object cho đồng bộ với DB core
        $toObject = function ($menu) {
            if (isset($menu['children'])) {
                $menu['children'] = array_map(function ($child) {
                    return (object) $child;
                }, $menu['children']);
            }
            return (object) $menu;
        };

        // Quy đổi cả 3 menu mới sang Object
        $productObj = $toObject($productMenu);
        $orderObj   = $toObject($orderMenu);
        $paymentObj = $toObject($paymentMenu);
        
        // 5. Gộp tất cả menu cũ, menu mới và menu cài đặt vào lại làm một
        $menus = array_merge($menus, [
            'woo_product' => $productObj, 
            'woo_order'   => $orderObj, 
            'woo_payment' => $paymentObj, 
            'options'     => $optionMenu
        ]);

        // Đưa về dạng array index thông thường để chuẩn bị sắp xếp
        $menus = array_values($menus);

        // 6. Sắp xếp toàn bộ menu theo chỉ số `menu_order`
        usort($menus, function ($a, $b) {
            return ($a->menu_order ?? 999) <=> ($b->menu_order ?? 999);
        });

        return $menus;
    }
}