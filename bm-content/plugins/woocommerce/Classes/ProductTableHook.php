<?php
namespace BmContent\Plugins\Woocommerce\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmContent\Plugins\Woocommerce\Models\ProductModel;

class ProductTableHook {
    
    public static function init() {
        add_filter('manage_'.SCREEN_ID.'_posts_columns', [self::class, 'manage_columns']);
        add_filter('manage_'.SCREEN_ID.'_sortable_columns', [self::class, 'manage_sortable_columns']);
        add_filter('bulk_actions_'.SCREEN_ID, [self::class, 'bulk_actions']);
        add_action('restrict_manage_'.TAXONOMY, [self::class, 'restrict_manage_post']);
        add_action('manage_'.SCREEN_ID.'_posts_custom_column', [self::class, 'manage_custom_column'] , 10, 3);
        add_filter('manage_'.SCREEN_ID.'_posts_row_actions_column', [self::class, 'manage_row_actions_column']);
        add_filter(SCREEN_ID.'_row_actions', [self::class, 'post_index_row_actions'], 10, 3);
        add_filter('views_edit-'.SCREEN_ID, [self::class, '__views_edit_filter']);
        // add_action('bm_admin_bar', [self::class, 'product_admin_bar']);
    }

    public static function product_admin_bar() {
        if(PAGENOW == 'product' && TYPENOW == 'edit') {
            $id = request()->segment(4);
            $product = ProductModel::with(['categories'])->findOrFail($id);
            if (!$product) {
                return;
            }
            $productSingleBase = get_option('product_slug');
            $baseSlug = $productSingleBase ? $productSingleBase.'/'.$product->slug : $product->slug;
            $productSlug =  apply_filters(TAXONOMY . '_preview_url', $baseSlug, $product);
            
            $productSlug = url($productSlug);
            if ($product->status !== 'publish') {
                $productSlug .= '?preview=true';
            }
            echo '<li>
                    <a href="'.$productSlug.'" target="_blank">
                        <span class="title">Xem Sản Phẩm</span>
                    </a>
                </li>';
        }
    }

    public static function __views_edit_filter($views) {
        $key = 'status';
        $status = [
            'publish' => __('Đã xuất bản'),
            'draft' => __('Bản nháp'),
            'trash' => __('Thùng rác')
        ];
        $currentStatus = request($key, 'all');
        $postCount = ProductModel::count();
        if($postCount) {
            $linkFilter = admin_url(TAXONOMY, 'index');
            $classCurrent = ($currentStatus === 'all') ? 'current' : '';
            $views['all'] = sprintf('<a href="%s" class="%s">%s <span class="count">(%s)</span></a>', $linkFilter, $classCurrent, __('Tất cả'), $postCount);
            foreach ($status as $status => $label) {
                $count = ProductModel::where($key, $status)->count();
                if($count) {
                    $linkFilter = admin_url(TAXONOMY, 'index', [$key => $status]);
                    $classCurrent = ($currentStatus === $status) ? 'current' : '';
                    $views[$status] = sprintf('<a href="%s" class="%s">%s <span class="count">(%s)</span></a>', $linkFilter, $classCurrent, $label, $count);
                }
            }
        }
        
        return apply_filters('views_edit-'.TYPENOW, $views);
    }

    public static function manage_columns($columns) {
        $columns = array_merge(
            array_slice($columns, 0, 2),
            [
                'sku' => 'SKU',
                'title' => 'Tiêu đề',
                'picture' => 'Hình ảnh',
                'price' => 'Giá',
                'stock_status' => 'Tình trạng kho',
                'categories' => 'Chuyên mục',
            ],
            array_slice($columns, 2)
        );
        return $columns;
    }

    public static function manage_sortable_columns($columns) {
        $columns['price'] = 'price';
        $columns['stock_status'] = 'stock_status';
        $columns['categories'] = 'categories';
        return $columns;
    }

    public static function bulk_actions($actions) {
        switch (request()->query('status')) {
            case 'draft':
                $actions['publish'] = 'Xuất bản';
                $actions['trash'] = 'Thùng rác';
                break;
            case 'publish':
                $actions['draft'] = 'Bản nháp';
                $actions['trash'] = 'Thùng rác';
                break;
            case 'trash':
                $actions['restore'] = 'Khôi phục';
                $actions['delete'] = 'Xóa vĩnh viễn';
                break;
            default:
                $actions['publish'] = 'Xuất bản';
                $actions['draft'] = 'Bản nháp';
                $actions['trash'] = 'Thùng rác';
                break;
        }
        return $actions;
    }

    public static function restrict_manage_post($which) {
        if($which === 'top') {
            $categories = admin_context('categories'); 
            echo '<div class="actions bulkfilters">';
                echo '<select class="bm-form-control" name="cat_id" id="cat_id">';
                echo '<option value="" selected="selected">Tất cả chuyên mục</option>';
                if (!empty($categories)) {
                    foreach ($categories as $category) {
                        $selected = request('cat_id') == $category->id ? 'selected' : '';
                        echo "<option value='{$category->id}' {$selected}>{$category->title}</option>";
                    }
                }
                echo '</select>';

                echo '<select class="bm-form-control" name="filter_date" id="filter_date">';
                echo '<option value="">Tất cả các ngày</option>';
                echo '<option value="today" '.(request('filter_date') == 'today' ? 'selected' : '').'>Hôm nay</option>';
                echo '<option value="yesterday" '.(request('filter_date') == 'yesterday' ? 'selected' : '').'>Hôm qua</option>';
                echo '<option value="this_week" '.(request('filter_date') == 'this_week' ? 'selected' : '').'>Tuần này</option>';
                echo '<option value="this_month" '.(request('filter_date') == 'this_month' ? 'selected' : '').'>Tháng này</option>';
                echo '<option value="7_days_ago" '.(request('filter_date') == '7_days_ago' ? 'selected' : '').'>7 ngày trước</option>';
                echo '<option value="30_days_ago" '.(request('filter_date') == '30_days_ago' ? 'selected' : '').'>30 ngày gần đây</option>';
                echo '<option value="90_days_last" '.(request('filter_date') == '90_days_last' ? 'selected' : '').'>90 ngày gần đây</option>';
                echo '</select>';

                echo '<input class="bm-btn" type="submit" name="filter" value="Lọc">';
            echo '</div>';
        }
    }

    public static function manage_custom_column($column, $product_id, $product) {
        $lockService = new \BmAdmin\Core\Services\MetaLockService(PAGENOW);
        $lockInfo = $lockService->getLockInfo($product_id);
        $isLocked = $lockInfo['is_locked'] ?? false;

        switch ($column) {
            case 'checkbox':
                if(!$isLocked) {
                    echo '<input class="checkbox" type="checkbox" name="ids[]" value="' . $product_id . '">';
                }
                break;
            case 'sku':
                echo $product->sku ?? "";
                break;
            case 'title':
                $states = getContentStates($product, PAGENOW);
                $editUrl = admin_url(TAXONOMY, 'edit', $product->id);

                $isTrash = ($product->status === 'trash');

                if ($isTrash) {
                    echo '<span class="title-link-edit ' . ($isLocked ? 'text-muted' : '') . '" style="color:#666;">';
                } else {
                    echo '<a class="title-link-edit ' . ($isLocked ? 'text-muted' : '') . '" href="' . $editUrl . '">';
                }

                echo e($product->title);

                if (!empty($states)) {
                    echo ' <span class="post-state">' . e(implode(', ', $states)) . '</span>';
                }

                if ($isTrash) {
                    echo '</span>';
                } else {
                    echo '</a>';
                }

                if ($isLocked) {
                    $lockingUser = $lockInfo['locking_user']->display_name ?? 'người dùng khác';
                    echo '<div class="post-lock-info" style="color:#cc0000;font-size:12px;margin-top:3px;">';
                    echo '<i class="fa fa-lock"></i> Đang chỉnh sửa bởi ' . e($lockingUser);
                    echo '</div>';
                }
                break;
            
            case 'picture':
                echo '<img src="'.($product->thumbnail ? upload_url($product->thumbnail) : upload_url('no-thumbnail.png')).'" width="50" alt="">';
                break;

            case 'price':
                if($product->isVariable()) {
                    $minMax = $product->getMinMaxPrice();
                    if($minMax) {
                        echo number_format($minMax['min'], 0, ',', '.') . '₫ – ' . number_format($minMax['max'], 0, ',', '.') . '₫';
                    } else {
                        echo 'Liên hệ';
                    }
                } else {
                    echo number_format($product->price, 0, ',', '.') . '₫';
                }
                break;

            case 'stock_status':
                if ($product->stock_status == 'instock') {
                    echo 'Còn hàng';
                } elseif ($product->stock_status == 'outofstock') {
                    echo 'Hết hàng';
                } elseif ($product->stock_status == 'onbackorder') {
                    echo 'Đặt trước';
                }
                break;

            case 'categories':
                if (!empty($product->categories) && count($product->categories) > 0) {
                    $categoryLinks = [];
                    foreach ($product->categories as $category) {
                        $categoryLinks[] = '<a href="' . admin_url('edit-category', PAGENOW, ['cat_id' => $category->id]) . '">' . e($category->title) . '</a>';
                    }
                    echo implode(', ', $categoryLinks);
                } else {
                    echo '-';
                }
                break;

            case 'author':
                if ($product->author) {
                    echo '<a href="'.admin_url(TAXONOMY, 'index', ['author' => $product->author->id]).'">
                            '.$product->author->user_login.'
                        </a>';
                } else {
                    echo '-';
                }
            break;

            case 'date':
                echo $product->created_at->format('d/m/Y H:i');
                break;
                
            case 'action':
                echo '<div class="row_action">';

                // Luôn hiển thị nút "Chỉnh sửa" để có thể click vào thực hiện Take Over
                echo '<a class="btn-action action-edit" href="' . admin_url(TAXONOMY, 'edit', $product->id) . '" tooltip="Chỉnh sửa">';
                echo '<img src="' . bm_admin_directory_uri('html/dist/images/button-action/icon-edit.svg') . '" alt="Chỉnh sửa">';
                echo '</a>';

                // Chỉ hiển thị các nút đổi trạng thái / xóa khi không bị khóa
                if (!$isLocked) {
                    if ($product->status === 'publish') {
                        echo '<a class="btn-action action-publish" href="' . admin_url(TAXONOMY, 'action/draft', $product->id) . '" tooltip="Bản nháp">';
                        echo '<img src="' . bm_admin_directory_uri('html/dist/images/button-action/icon-publish.svg') . '" alt="Xuất bản">';
                        echo '</a>';
                    } elseif ($product->status === 'draft') {
                        echo '<a class="btn-action action-hidden" href="' . admin_url(TAXONOMY, 'action/publish', $product->id) . '" tooltip="Xuất bản">';
                        echo '<img src="' . bm_admin_directory_uri('html/dist/images/button-action/icon-hidden.svg') . '" alt="Bản nháp">';
                        echo '</a>';
                    } elseif ($product->status === 'trash') {
                        echo '<a class="btn-action action-delete" href="' . admin_url(TAXONOMY, 'delete', $product->id) . '" tooltip="Xóa bỏ"
                                onclick="event.preventDefault(); 
                                    if(confirm(\'Bạn sắp Xóa sản phẩm này vĩnh viễn?\\nHành động này không thể hoàn tác\')) {
                                        document.getElementById(\'delete-form-' . $product->id . '\').submit();
                                    }">';
                        echo '<img src="' . bm_admin_directory_uri('html/dist/images/button-action/icon-delete.svg') . '" alt="Xóa bỏ">';
                        echo '</a>';
                    }
                }

                echo '</div>';
                break;
        }
    }

    public static function manage_row_actions_column($column)
    {
        return $column;
    }

    public static function post_index_row_actions($actions, $product_id, $product)
    {
        $lockService = new \BmAdmin\Core\Services\MetaLockService(PAGENOW);
        $lockInfo = $lockService->getLockInfo($product_id);
        $isLocked = $lockInfo['is_locked'] ?? false;

        $restoreUrl = admin_url(TAXONOMY, 'action', ['do' => 'restore', 'id' => $product->id]);
        $deleteUrl = admin_url(TAXONOMY, 'delete', $product->id);
        $editUrl = admin_url(TAXONOMY, 'edit', $product->id);
        $editJSUrl = admin_url(TAXONOMY, 'action', ['do' => 'editjs', 'id' => $product->id]);
        $draftUrl = admin_url(TAXONOMY, 'action', ['do' => 'draft', 'id' => $product->id]);
        $publishUrl = admin_url(TAXONOMY, 'action', ['do' => 'publish', 'id' => $product->id]);
        $trashUrl = admin_url(TAXONOMY, 'action', ['do' => 'trash', 'id' => $product->id]);

        if ($product->status === 'trash') {
            $actions['restore'] = '<li><a class="row-action row-action-restore" href="' . $restoreUrl . '">Khôi phục</a></li>';
            $actions['delete'] = '<li><a class="row-action row-action-delete" href="' . $deleteUrl . '" onclick="event.preventDefault();if(confirm(\'Bạn sắp Xóa sản phẩm này vĩnh viễn?\\nHành động này không thể hoàn tác\')) document.getElementById(\'delete-form-' . $product->id . '\').submit();">Xóa vĩnh viễn</a></li>';
        } else {
            // Luôn hiển thị nút Chỉnh sửa để user bấm vào chiếm quyền
            $actions['edit'] = '<li><a class="row-action row-action-edit" href="' . $editUrl . '">Chỉnh sửa</a></li>';

            // Chỉ hiển thị các hành động thay đổi trạng thái / thùng rác khi không bị khóa
            if (!$isLocked) {
                // $actions['quick_edit'] = '<li><a class="row-action row-action-editjs" href="' . $editJSUrl . '">Sửa nhanh</a></li>';

                if ($product->status === 'publish') {
                    $actions['draft'] = '<li><a class="row-action do-action row-action-hidden" href="' . $draftUrl . '">Bản nháp</a></li>';
                } else {
                    $actions['publish'] = '<li><a class="row-action do-action row-action-display" href="' . $publishUrl . '">Xuất bản</a></li>';
                }

                $actions['trash'] = '<li><a class="row-action row-action-delete" href="' . $trashUrl . '">Thùng rác</a></li>';
            }

            $lang = $product->lang ?? app()->getLocale();
            $productSingleBase = get_option('product_slug');
            $baseSlug = $productSingleBase ? $productSingleBase . '/' . $product->slug : $product->slug;
            $productSlug = ($lang === 'en') ? url('en/' . $baseSlug) : url($baseSlug);

            if ($product->status !== 'publish') {
                $productSlug .= '?preview=true';
            }

            $actions['view'] = '<li><a class="preview-link" href="' . $productSlug . '" target="_blank">' . ($product->status == 'publish' ? 'Xem' : 'Xem thử') . '</a></li>';
        }

        return $actions;
    }
}