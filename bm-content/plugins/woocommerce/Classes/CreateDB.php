<?php
namespace BmContent\Plugins\Woocommerce\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateDB
{   
    public static function init() {
        // Dữ liệu mẫu chỉ chèn một lần, lúc cài plugin
        $isNewInstall = !bm_has_table('bm_products');

        // 1. Bảng bm_products
        if (!bm_has_table('bm_products')) {
            $sql = <<<SQL
                CREATE TABLE `bm_products` (
                    `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                    `user_id` bigint(20) UNSIGNED DEFAULT NULL, 
                    `title` varchar(255) NOT NULL,
                    `slug` varchar(255) DEFAULT NULL,
                    `content` longtext DEFAULT NULL,
                    `excerpt` text DEFAULT NULL,
                    `thumbnail` varchar(255) DEFAULT NULL,
                    `status` enum('draft','publish','trash') DEFAULT 'draft',
                    `sku` varchar(100) DEFAULT NULL,
                    `price` int(11) DEFAULT NULL,
                    `sale_price` int(11) DEFAULT NULL,
                    `manage_stock` tinyint(1) DEFAULT 0,
                    `stock_quantity` int(11) DEFAULT 0,
                    `stock_status` enum('instock','outofstock','onbackorder') DEFAULT 'instock',
                    `type` enum('simple','variable') DEFAULT 'simple',
                    `created_at` timestamp NULL DEFAULT NULL,
                    `updated_at` timestamp NULL DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `slug` (`slug`),
                    UNIQUE KEY `sku` (`sku`),
                    KEY `fk_products_user` (`user_id`),
                    CONSTRAINT `fk_products_user` FOREIGN KEY (`user_id`) REFERENCES `bm_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                SQL;

            DB::statement($sql);
            bm_forget_table_cache('bm_products');
        }

        // 2. Bảng bm_product_categories
        if (!bm_has_table('bm_product_categories')) {
            $sql = <<<SQL
                CREATE TABLE `bm_product_categories` (
                  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                  `parent_id` bigint(20) UNSIGNED DEFAULT NULL,
                  `title` varchar(255) DEFAULT NULL,
                  `slug` varchar(255) DEFAULT NULL,
                  `description` text DEFAULT NULL,
                  `thumbnail` varchar(255) DEFAULT NULL,
                  `created_at` timestamp NULL DEFAULT current_timestamp(),
                  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
                  PRIMARY KEY (`id`),
                  UNIQUE KEY `slug` (`slug`),
                  KEY `fk_categories_parent` (`parent_id`),
                  CONSTRAINT `fk_categories_parent` FOREIGN KEY (`parent_id`) REFERENCES `bm_product_categories` (`id`) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
                SQL;

            DB::statement($sql);
            bm_forget_table_cache('bm_product_categories');
        }

        // 3. Bảng bm_product_category
        if (!bm_has_table('bm_product_category')) {
            $sql = <<<SQL
                CREATE TABLE `bm_product_category` (
                  `product_id` bigint(20) UNSIGNED NOT NULL,
                  `category_id` bigint(20) UNSIGNED NOT NULL,
                  `is_primary` tinyint(1) DEFAULT 0,
                  PRIMARY KEY (`product_id`,`category_id`),
                  KEY `category_id` (`category_id`),
                  CONSTRAINT `bm_product_category_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `bm_products` (`id`) ON DELETE CASCADE,
                  CONSTRAINT `bm_product_category_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `bm_product_categories` (`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
                SQL;

            DB::statement($sql);
            bm_forget_table_cache('bm_product_category');
        }

        // 4. Bảng bm_product_attributes
        if (!bm_has_table('bm_product_attributes')) {
            $sql = <<<SQL
                CREATE TABLE `bm_product_attributes` (
                  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                  `title` varchar(100) NOT NULL,
                  `label` varchar(255) NOT NULL,
                  `slug` varchar(100) DEFAULT NULL,
                  `created_at` timestamp NULL DEFAULT current_timestamp(),
                  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
                  PRIMARY KEY (`id`),
                  UNIQUE KEY `slug` (`slug`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
                SQL;

            DB::statement($sql);
            bm_forget_table_cache('bm_product_attributes');
        }

        // 5. Bảng bm_product_attribute_values
        if (!bm_has_table('bm_product_attribute_values')) {
            $sql = <<<SQL
                CREATE TABLE `bm_product_attribute_values` (
                  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                  `attribute_id` bigint(20) UNSIGNED NOT NULL,
                  `value` varchar(255) NOT NULL,
                  `sort_order` int(11) DEFAULT 0,
                  PRIMARY KEY (`id`),
                  KEY `attribute_id` (`attribute_id`),
                  CONSTRAINT `bm_product_attribute_values_ibfk_1` FOREIGN KEY (`attribute_id`) REFERENCES `bm_product_attributes` (`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
                SQL;

            DB::statement($sql);
            bm_forget_table_cache('bm_product_attribute_values');
        }

        // 6. Bảng bm_product_attribute_product
        if (!bm_has_table('bm_product_attribute_product')) {
            $sql = <<<SQL
                CREATE TABLE `bm_product_attribute_product` (
                  `product_id` bigint(20) UNSIGNED NOT NULL,
                  `attribute_id` bigint(20) UNSIGNED NOT NULL,
                  `attribute_value_id` bigint(20) UNSIGNED NOT NULL,
                  PRIMARY KEY (`product_id`,`attribute_value_id`),
                  KEY `attribute_value_id` (`attribute_value_id`),
                  KEY `fk_pap_attribute` (`attribute_id`),
                  CONSTRAINT `bm_product_attribute_product_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `bm_products` (`id`) ON DELETE CASCADE,
                  CONSTRAINT `bm_product_attribute_product_ibfk_2` FOREIGN KEY (`attribute_value_id`) REFERENCES `bm_product_attribute_values` (`id`) ON DELETE CASCADE,
                  CONSTRAINT `fk_pap_attribute` FOREIGN KEY (`attribute_id`) REFERENCES `bm_product_attributes` (`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
                SQL;

            DB::statement($sql);
            bm_forget_table_cache('bm_product_attribute_product');
        }

        // 7. Bảng bm_product_variations
        if (!bm_has_table('bm_product_variations')) {
            $sql = <<<SQL
                CREATE TABLE `bm_product_variations` (
                  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                  `parent_product_id` bigint(20) UNSIGNED NOT NULL,
                  `sku` varchar(255) DEFAULT NULL,
                  `price` int(11) DEFAULT NULL,
                  `sale_price` int(11) DEFAULT NULL,
                  `manage_stock` tinyint(1) DEFAULT 0,
                  `stock_quantity` int(11) DEFAULT 0,
                  `stock_status` enum('instock','outofstock','onbackorder') DEFAULT 'instock',
                  `thumbnail` varchar(255) DEFAULT NULL,
                  `created_at` timestamp NULL DEFAULT current_timestamp(),
                  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
                  PRIMARY KEY (`id`),
                  UNIQUE KEY `sku` (`sku`),
                  KEY `parent_product_id` (`parent_product_id`),
                  CONSTRAINT `bm_product_variations_ibfk_1` FOREIGN KEY (`parent_product_id`) REFERENCES `bm_products` (`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
                SQL;

            DB::statement($sql);
            bm_forget_table_cache('bm_product_variations');
        }

        // 8. Bảng bm_product_variation_values
        if (!bm_has_table('bm_product_variation_values')) {
            $sql = <<<SQL
                CREATE TABLE `bm_product_variation_values` (
                  `variation_id` bigint(20) UNSIGNED NOT NULL,
                  `attribute_id` bigint(20) UNSIGNED NOT NULL,
                  `attribute_value_id` bigint(20) UNSIGNED NOT NULL,
                  PRIMARY KEY (`variation_id`,`attribute_id`),
                  KEY `attribute_id` (`attribute_id`),
                  KEY `attribute_value_id` (`attribute_value_id`),
                  CONSTRAINT `bm_product_variation_values_ibfk_1` FOREIGN KEY (`variation_id`) REFERENCES `bm_product_variations` (`id`) ON DELETE CASCADE,
                  CONSTRAINT `bm_product_variation_values_ibfk_2` FOREIGN KEY (`attribute_id`) REFERENCES `bm_product_attributes` (`id`) ON DELETE CASCADE,
                  CONSTRAINT `bm_product_variation_values_ibfk_3` FOREIGN KEY (`attribute_value_id`) REFERENCES `bm_product_attribute_values` (`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
                SQL;

            DB::statement($sql);
            bm_forget_table_cache('bm_product_variation_values');
        }

        // 9. Bảng bm_product_images
        if (!bm_has_table('bm_product_images')) {
            $sql = <<<SQL
                CREATE TABLE `bm_product_images` (
                  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                  `product_id` bigint(20) UNSIGNED NOT NULL,
                  `image_url` varchar(500) NOT NULL,
                  `title` varchar(255) DEFAULT NULL,
                  `sort_order` int(11) DEFAULT 0,
                  PRIMARY KEY (`id`),
                  KEY `product_id` (`product_id`),
                  CONSTRAINT `bm_product_images_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `bm_products` (`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
                SQL;

            DB::statement($sql);
            bm_forget_table_cache('bm_product_images');
        }

        // 10. Bảng bm_product_meta
        if (!bm_has_table('bm_product_meta')) {
            $sql = <<<SQL
                CREATE TABLE `bm_product_meta` (
                  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                  `product_id` bigint(20) UNSIGNED NOT NULL,
                  `meta_key` varchar(255) DEFAULT NULL,
                  `meta_value` text DEFAULT NULL,
                  PRIMARY KEY (`id`),
                  KEY `product_id` (`product_id`),
                  CONSTRAINT `bm_product_meta_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `bm_products` (`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
                SQL;

            DB::statement($sql);
            bm_forget_table_cache('bm_product_meta');
        }

        // 11. Bảng bm_cart_items
        if (!bm_has_table('bm_cart_items')) {
            $sql = <<<SQL
                CREATE TABLE `bm_cart_items` (
                  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                  `user_id` int(11) NOT NULL,
                  `product_id` bigint(20) UNSIGNED NOT NULL,
                  `variation_id` bigint(20) UNSIGNED DEFAULT 0,
                  `quantity` int(11) DEFAULT 1,
                  `created_at` timestamp NULL DEFAULT current_timestamp(),
                  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
                  PRIMARY KEY (`id`),
                  KEY `user_id` (`user_id`),
                  KEY `product_id` (`product_id`),
                  KEY `variation_id` (`variation_id`),
                  CONSTRAINT `bm_cart_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `bm_products` (`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
                SQL;

            DB::statement($sql);
            bm_forget_table_cache('bm_cart_items');
        }

        // 12. Bảng bm_coupons
        if (!bm_has_table('bm_coupons')) {
            $sql = <<<SQL
                CREATE TABLE `bm_coupons` (
                  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                  `code` varchar(100) NOT NULL,
                  `title` varchar(255) DEFAULT NULL,
                  `discount_type` enum('fixed','percent') DEFAULT 'fixed',
                  `discount_amount` int(11) DEFAULT 0,
                  `min_order_amount` int(11) DEFAULT 0,
                  `max_usage` int(11) DEFAULT 1,
                  `start_at` date DEFAULT NULL,
                  `end_at` date DEFAULT NULL,
                  `created_at` datetime DEFAULT current_timestamp(),
                  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
                  PRIMARY KEY (`id`),
                  UNIQUE KEY `code` (`code`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                SQL;

            DB::statement($sql);
            bm_forget_table_cache('bm_coupons');
        }

        // 13. Bảng bm_payment_methods
        if (!bm_has_table('bm_payment_methods')) {
            $sql = <<<SQL
                CREATE TABLE `bm_payment_methods` (
                  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
                  `code` varchar(50) NOT NULL,
                  `name` varchar(255) NOT NULL,
                  `description` text DEFAULT NULL,
                  `enabled` tinyint(1) NOT NULL DEFAULT 1,
                  `icon` varchar(255) DEFAULT NULL,
                  `settings` text DEFAULT NULL,
                  `sort_order` int(11) DEFAULT 0,
                  `is_default` tinyint(1) NOT NULL DEFAULT 0,
                  `created_at` datetime DEFAULT current_timestamp(),
                  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
                  PRIMARY KEY (`id`),
                  UNIQUE KEY `code` (`code`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
                SQL;

            DB::statement($sql);
            bm_forget_table_cache('bm_payment_methods');
        }

        // 14. Bảng bm_orders
        if (!bm_has_table('bm_orders')) {
            $sql = <<<SQL
                CREATE TABLE `bm_orders` (
                  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                  `order_code` varchar(100) DEFAULT NULL,
                  `customer_name` varchar(255) DEFAULT NULL,
                  `customer_phone` varchar(50) DEFAULT NULL,
                  `customer_email` varchar(255) DEFAULT NULL,
                  `customer_address` text DEFAULT NULL,
                  `customer_note` text DEFAULT NULL,
                  `status` enum('pending','processing','completed','cancelled','failed') DEFAULT 'pending',
                  `subtotal` int(11) DEFAULT 0,
                  `shipping_fee` int(11) DEFAULT 0,
                  `tax` int(11) DEFAULT 0,
                  `total` int(11) DEFAULT 0,
                  `coupon_code` varchar(100) DEFAULT NULL,
                  `discount_amount` int(11) DEFAULT 0,
                  `payment_method_id` int(10) UNSIGNED DEFAULT NULL,
                  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
                  `stock_held` tinyint(1) NOT NULL DEFAULT 0,
                  `created_at` datetime DEFAULT current_timestamp(),
                  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
                  PRIMARY KEY (`id`),
                  UNIQUE KEY `order_code` (`order_code`),
                  KEY `payment_method_id` (`payment_method_id`),
                  CONSTRAINT `bm_orders_ibfk_1` FOREIGN KEY (`payment_method_id`) REFERENCES `bm_payment_methods` (`id`) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
                SQL;

            DB::statement($sql);
            bm_forget_table_cache('bm_orders');
        }

        // 15. Bảng bm_order_items
        if (!bm_has_table('bm_order_items')) {
            $sql = <<<SQL
                CREATE TABLE `bm_order_items` (
                  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                  `order_id` bigint(20) UNSIGNED NOT NULL,
                  `product_id` bigint(20) UNSIGNED NOT NULL,
                  `variation_id` bigint(20) UNSIGNED DEFAULT NULL,
                  `product_title` varchar(255) DEFAULT NULL,
                  `quantity` int(11) DEFAULT 1,
                  `price` int(11) DEFAULT 0,
                  `total` int(11) DEFAULT 0,
                  PRIMARY KEY (`id`),
                  KEY `order_id` (`order_id`),
                  CONSTRAINT `bm_order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `bm_orders` (`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
                SQL;

            DB::statement($sql);
            bm_forget_table_cache('bm_order_items');
        }

        self::upgrade();

        if ($isNewInstall) {
            self::seedData();
        }
    }

    /**
     * Cập nhật cho site cài plugin từ trước. Mỗi bước chỉ chạy một lần, lỗi thì lần sau thử lại.
     */
    private static function upgrade()
    {
        $version = (int) get_option('woocommerce_db_version', 0);

        if ($version >= 2) {
            return;
        }

        try {
            // 1: cột cho biết đơn đang giữ hàng trong kho (xem OrderService)
            if ($version < 1 && !Schema::hasColumn('bm_orders', 'stock_held')) {
                DB::statement('ALTER TABLE `bm_orders` ADD COLUMN `stock_held` tinyint(1) NOT NULL DEFAULT 0 AFTER `user_id`');
            }

            // 2: mẫu email báo đơn hàng
            self::seedEmailTemplates();
        } catch (\Throwable $e) {
            report($e);
            return;
        }

        update_option('woocommerce_db_version', 2);
    }

    private static function seedEmailTemplates()
    {
        $info = '<p>Mã đơn hàng: <strong>[order_code]</strong><br />Thời gian: [order_date]<br />Thanh toán: [payment_method]</p>';
        $customer = '<p><strong>Thông tin nhận hàng</strong><br />[customer_name] - [customer_phone]<br />[customer_address]<br />Ghi chú: [customer_note]</p>';

        // insertOrIgnore: mẫu trùng tên thì giữ nguyên bản đang có
        DB::table('bm_email_templates')->insertOrIgnore([
            [
                'title'      => 'Đơn hàng mới gửi đến khách hàng',
                'name'       => 'order-to-customer',
                'subject'    => '[web_name] - Đã nhận đơn hàng [order_code]',
                'body'       => '<p>Xin chào <strong>[customer_name]</strong>,</p><p>Cảm ơn bạn đã đặt hàng tại [web_name]. Chúng tôi đã nhận được đơn hàng và sẽ liên hệ với bạn sớm nhất.</p>'
                    . $info . '<div>[order_items]</div><div>[payment_info]</div>' . $customer
                    . '<p>Nếu cần hỗ trợ, bạn vui lòng liên hệ <a href="mailto:[email_admin]">[email_admin]</a>.</p><p>Trân trọng,<br />[web_name]</p>',
                'layout'     => 'default',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'title'      => 'Đơn hàng mới gửi đến BQT',
                'name'       => 'order-to-admin',
                'subject'    => '[web_name] - Đơn hàng mới [order_code] ([order_total])',
                'body'       => '<p>Website vừa có đơn hàng mới.</p>' . $info . '<div>[order_items]</div>' . $customer
                    . '<p>Email khách: [customer_email]</p><p><a href="[order_url]"><strong>Xem đơn hàng trong trang quản trị</strong></a></p>',
                'layout'     => 'default',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public static function seedData() {
        // 1. Data cho bm_products
        if (bm_has_table('bm_products') && DB::table('bm_products')->count() == 0) {
            DB::statement("INSERT INTO `bm_products` (`id`, `user_id`, `title`, `slug`, `content`, `excerpt`, `thumbnail`, `status`, `sku`, `price`, `sale_price`, `manage_stock`, `stock_quantity`, `stock_status`, `type`, `created_at`, `updated_at`) VALUES
            (1, 1, 'Áo cho mèo', 'ao-cho-meo', '<h2>1. Trường hợp được đổi/ trả hàng</h2>\\r\\n\\r\\n<p>Trường hợp hàng hóa đơn giao không đúng như đã đặt mua, hoặc bị hư hỏng trong quá trình vận chuyển quý khách có quyền từ chối nhận đơn hàng và yêu cầu đổi trả sản phẩm khác.</p>\\r\\n\\r\\n<p>Các thông tin cần được kiểm tra khi nhận hàng như sau:</p>\\r\\n\\r\\n<p>bmSchool hỗ trợ đổi/ trả sản phẩm cho phụ huynh với điều kiện sản phẩm trong tình trạng chưa sử dụng, được giữ nguyên hiện trạng với đúng số lượng và bao bì như tình trạng giao hàng ban đầu cùng với chứng từ chứng từ thanh toán và giao nhận sản phẩm. Thời gian giải quyết đổi/trả không quá 30 ngày kể từ ngày nhận hàng. Các sản phẩm được giải quyết đổi trả như sau:</p>\\r\\n\\r\\n<ul>\\r\\n\\t<li>Lỗi kỹ thuật của sản phẩm – do nhà cung cấp: Quý phụ huynh vui lòng đổi, trả trực tiếp tại trường.</li>\\r\\n\\t<li>Chất lượng hàng hóa kém do vận chuyển: Trong trường hợp này, khi phụ huynh nhận gói hàng bị móp méo, ướt, chúng tôi khuyến cáo khách hàng nên kiểm tra thực tế hàng hóa bên trong ngay thời điểm nhận hàng. Trong trường hợp có ảnh hưởng đến chất lượng sản phẩm, Quý phụ huynh vui lòng không nhận hàng, phản ảnh hiện trạng hàng hóa lên bill nhận hàng và liên lạc với Nhà trường về Hotline 0902999644 trong vòng 48h để được hỗ trợ giải quyết cụ thể.</li>\\r\\n\\t<li>Giao nhầm/ giao thiếu: Quý phụ huynh vui lòng phản ảnh thông tin lên bill nhận hàng và liên lạc với Nhà trường về Hotline 0902999644 trong vòng 48h, sẽ bổ sung sản phẩm còn thiếu và đổi lại sản phẩm đã giao nhầm.</li>\\r\\n\\t<li>Trả hàng do không còn nhu cầu: Quý phụ huynh vui lòng liên hệ trực tiếp tại trường. bmSchool chỉ xử lý các đơn hàng trả lại do không còn nhu cầu trong vòng 15 ngày kể từ ngày nhận hàng. Phụ huynh sẽ nhận lại tiền hoàn lại qua tài khoản sau khi đã trừ các chi phí phát sinh của đơn hàng bao gồm phí thanh toán online và phí vận chuyển.</li>\\r\\n</ul>\\r\\n\\r\\n<h2>2. Chính sách huỷ và hoàn tiền</h2>\\r\\n\\r\\n<p>Khách Hàng có thể hủy bỏ Đơn đặt hàng trước thời điểm bmSchool xác nhận đơn hàng thành công và Phụ huynh sẽ không phải chịu bất kỳ chi phí nào cho việc hủy bỏ này. Việc hủy bỏ đơn hàng chỉ được chấp nhận nếu được thực hiện và thông báo cho bmSchool trong vòng 12h kể từ thời gian đặt hàng.</p>\\r\\n\\r\\n<p>Nếu Phụ huynh hủy đơn hàng sau khi bmSchool xác nhận đơn hàng thành công và trước khi hàng được chuyển, bmSchool sẽ hoàn trả 100% tiền khi đã trừ các chi phí thanh toán online.</p>\\r\\n\\r\\n<p>Nếu Phụ huynh hủy đơn hàng sau khi hàng đã được chuyển, bmSchool sẽ giải quyết hoàn tiền cho Phụ huynh khi đã trừ các chi phí phát sinh của đơn hàng bao gồm phí thanh toán online và phí vận chuyển.</p>\\r\\n\\r\\n<p>Nếu Phụ huynh đã phải thanh toán cho sản phẩm không được giao hàng, bmSchool sẽ hoàn tiền tương ứng với giá trị sản phẩm mà ban đầu Phụ huynh đã thanh toán.</p>\\r\\n\\r\\n<p>Nếu Phụ huynh phải thanh toán nhiều hơn so với giá trị sản phẩm thể hiện trên trang web khi Phụ huynh đặt hàng, bmSchool sẽ hoàn lại cho Phụ huynh khoản tiền chênh lệch.</p>\\r\\n\\r\\n<p>Tất cả các khoản hoàn lại sẽ được thực hiện thông qua chuyển khoản trong vòng mười lăm (15) ngày kể từ ngày việc hoàn tiền được xác nhận bởi bmSchool. Thời điểm Phụ huynh nhận lại tiền cũng sẽ phụ thuộc vào thời gian xử lý khoản tiền hoàn lại của ngân hàng của bạn.</p>\\r\\n\\r\\n<h2>3. Thời gian đổi hàng</h2>\\r\\n\\r\\n<p>Thời gian đổi hàng là 07 ngày làm việc.<br />\\r\\n<strong>Liên hệ, giải đáp thắc mắc</strong> Bất kỳ khi nào Khách Hàng cần hỗ trợ, hãy gọi đến số hotline của bmSchool: <a href=\\\"tel:0902999644\\\"><strong>0902999644</strong></a> hoặc gửi email đến địa chỉ: <a href=\\\"mailto:info@bmschool.edu.vn\\\">info@bmschool.edu.vn</a></p>\\r\\n', 'Áo thun nam co giãn thoáng mát', 'product/tuinguchomeo.jpg', 'publish', 'SKU080720251', 0, 0, 0, 0, 'instock', 'variable', '2025-07-02 13:33:46', '2025-11-12 02:55:15'),
            (2, 1, 'Sữa tắm chó', 'sua-tam-cho', 'Sữa tắm chó', '', 'product/suatamcho.jpg', 'publish', 'SKU080720252', 120000, 110000, 0, 0, 'outofstock', 'simple', '2025-07-08 04:19:32', '2025-11-12 02:55:09'),
            (3, 1, 'Túi ngủ cho mèo', 'tui-ngu-cho-meo', '', '', 'product/tuinguchomeo.jpg', 'publish', 'SKU080720253', 220000, 200000, 0, 0, 'instock', 'simple', '2025-07-08 04:32:28', '2025-11-12 02:55:07'),
            (4, 1, 'Thức ăn cho chó loại 1', 'thuc-an-cho-cho-loai-1', '', '', 'product/dohop.jpg', 'publish', 'SKU080720254', 120000, 90000, 0, 0, 'instock', 'simple', '2025-07-08 04:36:29', '2025-11-12 02:55:06');");
        }

        // 2. Data cho bm_product_categories
        if (bm_has_table('bm_product_categories') && DB::table('bm_product_categories')->count() == 0) {
            DB::statement("INSERT INTO `bm_product_categories` (`id`, `parent_id`, `title`, `slug`, `description`, `thumbnail`, `created_at`, `updated_at`) VALUES
            (1, NULL, 'Áo thun', 'ao-thun', 'Tất cả các loại áo thun', 'logo-color.png', '2025-07-02 13:33:46', '2025-07-03 05:01:23'),
            (2, 1, 'Áo thun nam', 'ao-thun-nam', 'Áo thun dành cho nam', NULL, '2025-07-02 13:33:46', '2025-07-02 13:33:46'),
            (3, 1, 'Áo thun nữ', 'ao-thun-nu', 'Áo thun dành cho nữ', NULL, '2025-07-02 13:33:46', '2025-07-02 13:33:46'),
            (4, NULL, 'Quần jeans', 'quan-jeans', 'Các loại quần jeans', NULL, '2025-07-02 13:33:46', '2025-07-02 13:33:46'),
            (5, NULL, 'Phụ kiện', 'phu-kien', 'Các loại phụ kiện thời trang', NULL, '2025-07-02 13:33:46', '2025-07-02 13:33:46'),
            (6, 5, 'Mũ & Nón', 'mu-non', 'Các loại mũ nón thời trang', NULL, '2025-07-02 13:33:46', '2025-07-02 13:33:46'),
            (7, 5, 'Túi xách', 'tui-xach', 'Túi xách thời trang nam nữ', NULL, '2025-07-02 13:33:46', '2025-07-02 13:33:46'),
            (8, NULL, 'Sản phẩm dành cho chó', 'san-pham-danh-cho-cho', '', 'product_category/category-cho.webp', '2025-07-03 06:37:51', '2025-07-03 07:55:21'),
            (9, NULL, 'Sản phẩm dành cho mèo', 'san-pham-danh-cho-meo', '', 'product_category/category-meo.webp', '2025-07-03 07:56:01', '2025-07-03 07:56:01'),
            (10, NULL, 'Tủ thuốc cho chó mèo', 'tu-thuoc-cho-cho-meo', '', 'product_category/category-tu-thuoc-cho-meo.webp', '2025-07-08 08:27:21', '2025-07-08 08:27:21');");
        }

        // 3. Data cho bm_product_category
        if (bm_has_table('bm_product_category') && DB::table('bm_product_category')->count() == 0) {
            DB::statement("INSERT INTO `bm_product_category` (`product_id`, `category_id`, `is_primary`) VALUES
            (1, 9, 0),
            (2, 8, 0),
            (2, 10, 0),
            (3, 9, 0),
            (4, 8, 0);");
        }

        // 4. Data cho bm_product_attributes
        if (bm_has_table('bm_product_attributes') && DB::table('bm_product_attributes')->count() == 0) {
            DB::statement("INSERT INTO `bm_product_attributes` (`id`, `title`, `label`, `slug`, `created_at`, `updated_at`) VALUES
            (1, 'color', 'Màu sắc', 'color', '2025-07-02 13:33:46', '2025-07-02 13:33:46'),
            (2, 'size', 'Kích cỡ', 'size', '2025-07-02 13:33:46', '2025-07-02 13:33:46');");
        }

        // 5. Data cho bm_product_attribute_values
        if (bm_has_table('bm_product_attribute_values') && DB::table('bm_product_attribute_values')->count() == 0) {
            DB::statement("INSERT INTO `bm_product_attribute_values` (`id`, `attribute_id`, `value`, `sort_order`) VALUES
            (1, 1, 'Đỏ', 1),
            (3, 1, 'Vàng', 3),
            (4, 2, 'S', 1),
            (5, 2, 'M', 2);");
        }

        // 6. Data cho bm_product_attribute_product
        if (bm_has_table('bm_product_attribute_product') && DB::table('bm_product_attribute_product')->count() == 0) {
            DB::statement("INSERT INTO `bm_product_attribute_product` (`product_id`, `attribute_id`, `attribute_value_id`) VALUES
            (1, 1, 1),
            (1, 1, 3),
            (1, 2, 4),
            (1, 2, 5);");
        }

        // 7. Data cho bm_product_variations
        if (bm_has_table('bm_product_variations') && DB::table('bm_product_variations')->count() == 0) {
            DB::statement("INSERT INTO `bm_product_variations` (`id`, `parent_product_id`, `sku`, `price`, `sale_price`, `manage_stock`, `stock_quantity`, `stock_status`, `thumbnail`, `created_at`, `updated_at`) VALUES
            (51, 1, 'SKU080720251-DO-S', 120000, 110000, 0, 0, 'instock', 'product/suatamcho.jpg', '2025-07-14 08:15:13', '2025-07-14 08:58:14'),
            (52, 1, 'SKU080720251-DO-M', 140000, 130000, 0, 0, 'instock', 'product/tuinguchomeo.jpg', '2025-07-14 08:15:13', '2025-07-14 08:58:14');");
        }

        // 8. Data cho bm_product_variation_values
        if (bm_has_table('bm_product_variation_values') && DB::table('bm_product_variation_values')->count() == 0) {
            DB::statement("INSERT INTO `bm_product_variation_values` (`variation_id`, `attribute_id`, `attribute_value_id`) VALUES
            (51, 1, 1),
            (52, 1, 1),
            (51, 2, 4),
            (52, 2, 5);");
        }

        // 9. Data cho bm_product_images
        if (bm_has_table('bm_product_images') && DB::table('bm_product_images')->count() == 0) {
            DB::statement("INSERT INTO `bm_product_images` (`id`, `product_id`, `image_url`, `title`, `sort_order`) VALUES
            (193, 1, 'product/dohop.jpg', 'dohop', 0),
            (194, 1, 'product/dohop2.jpg', 'dohop2', 1),
            (195, 1, 'product/dohop3.jpg', 'dohop3', 2);");
        }

        // 10. Data cho bm_product_meta
        if (bm_has_table('bm_product_meta') && DB::table('bm_product_meta')->count() == 0) {
            DB::statement("INSERT INTO `bm_product_meta` (`id`, `product_id`, `meta_key`, `meta_value`) VALUES
            (36, 1, '_edit_lock', '1780624253:1');");
        }

        // 11. Data cho bm_coupons
        if (bm_has_table('bm_coupons') && DB::table('bm_coupons')->count() == 0) {
            DB::statement("INSERT INTO `bm_coupons` (`id`, `code`, `title`, `discount_type`, `discount_amount`, `min_order_amount`, `max_usage`, `start_at`, `end_at`, `created_at`, `updated_at`) VALUES
            (1, 'GIAM50K', 'Giảm 50.000đ cho đơn từ 200k', 'fixed', 50000, 200000, 5, '2025-07-17', '2025-08-31', '2025-07-17 08:59:49', '2025-09-22 09:05:04'),
            (2, 'GIAM10', 'Giảm 10% cho đơn từ 300k', 'percent', 10, 300000, 3, '2025-07-17', '2025-07-27', '2025-07-17 08:59:49', '2025-07-17 08:59:49'),
            (3, 'TEST20K', 'Giảm 20k cho đơn hàng thử nghiệm', 'fixed', 20000, 100000, 1, '2025-07-17', '2025-07-18', '2025-07-17 08:59:49', '2025-07-17 08:59:49');");
        }

        // 12. Data cho bm_payment_methods
        if (bm_has_table('bm_payment_methods') && DB::table('bm_payment_methods')->count() == 0) {
            DB::statement("INSERT INTO `bm_payment_methods` (`id`, `code`, `name`, `description`, `enabled`, `icon`, `settings`, `sort_order`, `is_default`, `created_at`, `updated_at`) VALUES
            (1, 'cod', 'Thanh toán khi nhận hàng', 'Bạn sẽ thanh toán khi nhận hàng', 1, 'payment-method/cash-on-delivery.png', '\"\"', 1, 1, '2025-07-30 08:05:28', '2025-07-31 09:47:39'),
            (2, 'bank_transfer', 'Chuyển khoản ngân hàng', 'Chuyển khoản đến tài khoản của cửa hàng', 1, 'payment-method/mobile-banking.png', '{\"account_name\":\"C\\\\u1ea7m B\\\\u00e1 M\\\\u00e3o\",\"account_number\":\"19036891784010\",\"bank_name\":\"Ng\\\\u00e2n h\\\\u00e0ng TMCP K\\\\u1ef9 th\\\\u01b0\\\\u01a1ng Vi\\\\u1ec7t Nam\"}', 2, 1, '2025-07-30 08:05:28', '2025-07-31 09:47:43'),
            (3, 'vnpay', 'Thanh toán qua VNPAY', 'Hỗ trợ thanh toán qua QR và thẻ nội địa', 1, 'payment-method/logo-VNPay.svg', '{\"vnp_TmnCode\":\"FM8LZBZH\",\"vnp_HashSecret\":\"XP4RCMEY48XD61Y8OQ2JT0L41DXGR6PP\",\"vnp_Url\":\"https:\\\\/\\\\/sandbox.vnpayment.vn\\\\/paymentv2\\\\/vpcpay.html\"}', 3, 0, '2025-07-30 08:05:28', '2025-10-21 03:29:25'),
            (4, 'momo', 'Thanh toán bằng ví Momo', 'Quét QR Momo hoặc thanh toán từ app Momo', 0, 'payment-method/momo.png', '\"\"', 4, 0, '2025-07-30 08:05:28', '2025-07-30 09:30:27'),
            (5, 'paypal', 'Thanh toán qua PayPal', 'Dành cho thanh toán quốc tế', 0, NULL, NULL, 5, 0, '2025-07-30 08:05:28', '2025-07-30 08:05:28');");
        }

        // 13. Data cho bm_orders
        if (bm_has_table('bm_orders') && DB::table('bm_orders')->count() == 0) {
            DB::statement("INSERT INTO `bm_orders` (`id`, `order_code`, `customer_name`, `customer_phone`, `customer_email`, `customer_address`, `customer_note`, `status`, `subtotal`, `shipping_fee`, `tax`, `total`, `coupon_code`, `discount_amount`, `payment_method_id`, `user_id`, `created_at`, `updated_at`) VALUES
            (1, 'RA3BVFTPAH', 'Cầm Bá Mão', '0961814411', 'cambamao98@gmail.com', 'Căn hộ số XX.XX, Tầng XX, Tòa nhà S1.02, Khu dân cư và công viên Phước Thiện, Số 512, đường Nguyễn Xiển, khu phố 48, Phường Long Bình, Thành phố Hồ Chí Minh', '', 'pending', 90000, 0, 0, 90000, NULL, 0, 3, 1, '2025-10-27 04:35:58', '2025-10-27 04:35:58'),
            (2, 'UKLF0MDVOO', 'Cầm Bá Mão', '0961814411', 'cambamao98@gmail.com', 'Căn hộ số XX.XX, Tầng XX, Tòa nhà S1.02, Khu dân cư và công viên Phước Thiện, Số 512, đường Nguyễn Xiển, khu phố 48, Phường Long Bình, Thành phố Hồ Chí Minh', NULL, 'pending', 90000, 0, 0, 90000, NULL, 0, 2, 1, '2026-06-06 10:05:59', '2026-06-06 10:05:59');");
        }

        // 14. Data cho bm_order_items
        if (bm_has_table('bm_order_items') && DB::table('bm_order_items')->count() == 0) {
            DB::statement("INSERT INTO `bm_order_items` (`id`, `order_id`, `product_id`, `variation_id`, `product_title`, `quantity`, `price`, `total`) VALUES
            (1, 1, 4, 0, 'Thức ăn cho chó loại 1', 1, 120000, 90000),
            (2, 2, 4, 0, 'Thức ăn cho chó loại 1', 1, 120000, 90000);");
        }

        // 15. Data cho bm_pages (tự động sinh id, tránh xung đột khi seed lại)
        if (bm_has_table('bm_pages')) {
            $defaultUserId = bm_has_table('bm_users') && DB::table('bm_users')->where('id', 1)->exists()
                ? 1
                : null;

            $now = now();
            $pages = [
                [
                    'user_id' => $defaultUserId,
                    'title' => 'Giỏ hàng',
                    'slug' => 'gio-hang',
                    'content' => '',
                    'excerpt' => null,
                    'thumbnail' => '',
                    'status' => 'publish',
                    'template' => 'page-templates/cart',
                    'parent_id' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'user_id' => $defaultUserId,
                    'title' => 'Xác nhận đơn hàng',
                    'slug' => 'xac-nhan-don-hang',
                    'content' => '',
                    'excerpt' => null,
                    'thumbnail' => '',
                    'status' => 'publish',
                    'template' => 'page-templates/checkout',
                    'parent_id' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'user_id' => $defaultUserId,
                    'title' => 'Đặt hàng thành công',
                    'slug' => 'dat-hang-thanh-cong',
                    'content' => '',
                    'excerpt' => null,
                    'thumbnail' => '',
                    'status' => 'publish',
                    'template' => 'page-templates/checkout-success',
                    'parent_id' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'user_id' => $defaultUserId,
                    'title' => 'Cửa hàng',
                    'slug' => 'cua-hang',
                    'content' => '',
                    'excerpt' => null,
                    'thumbnail' => '',
                    'status' => 'publish',
                    'template' => 'page-templates/shop',
                    'parent_id' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ];

            foreach ($pages as $page) {
                $exists = DB::table('bm_pages')
                    ->where('slug', $page['slug'])
                    ->exists();

                if (!$exists) {
                    DB::table('bm_pages')->insert($page);
                }
            }
        }
    }
}