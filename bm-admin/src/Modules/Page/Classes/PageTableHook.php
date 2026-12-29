<?php
namespace BmAdmin\Modules\Page\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Services\PostPolicy;
use BmAdmin\Modules\Page\Models\PageModel;

class PageTableHook {
    public static function init() {
        add_filter('manage_'.SCREEN_ID.'_posts_columns', [self::class, 'manage_columns']);
        add_filter('manage_'.SCREEN_ID.'_sortable_columns', [self::class, 'manage_sortable_columns']);
        add_filter('bulk_actions_'.SCREEN_ID, [self::class, 'bulk_actions']);
        add_action('restrict_manage_'.SCREEN_ID, [self::class, 'restrict_manage_page']);
        add_action('manage_'.SCREEN_ID.'_posts_custom_column', [self::class, 'manage_custom_column'] , 10, 3);
        add_filter('manage_'.SCREEN_ID.'_posts_row_actions_column', [self::class, 'manage_row_actions_column']);
        add_filter(SCREEN_ID.'_row_actions', [self::class, 'post_index_row_actions'], 10, 3);
        add_filter('views_edit-'.SCREEN_ID, [self::class, '__views_edit_filter']);
    }

    public static function __views_edit_filter($views) {
        $key = 'status';
        $status = [
            'publish' => __('admin::global.Đã xuất bản'),
            'future' => __('admin::global.Đã hẹn giờ'),
            'pending' => __('admin::global.Chờ duyệt'),
            'draft' => __('admin::global.Bản nháp'),
            'trash' => __('admin::global.Thùng rác')
        ];
        $currentStatus = request($key, 'all');
        // Đếm mọi trạng thái bằng một truy vấn, chỉ tính bài người này được quản lý
        $counts = PostPolicy::scope(PageModel::query(), TAXONOMY)->toBase()
            ->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $total = $counts->sum() - ($counts['trash'] ?? 0);
        if($counts->sum()) {
            $linkFilter = admin_url(TAXONOMY, 'index');
            $classCurrent = ($currentStatus === 'all') ? 'current' : '';
            $views['all'] = sprintf('<a href="%s" class="%s">%s <span class="count">(%s)</span></a>', $linkFilter, $classCurrent, __('admin::global.Tất cả'), $total);
            foreach ($status as $status => $label) {
                $count = $counts[$status] ?? 0;
                if($count) {
                    $linkFilter = admin_url(TAXONOMY, 'index', [$key => $status]);
                    $classCurrent = ($currentStatus === $status) ? 'current' : '';
                    $views[$status] = sprintf('<a href="%s" class="%s">%s <span class="count">(%s)</span></a>', $linkFilter, $classCurrent, $label, $count);
                }
            }
        }
        
        return apply_filters('views_edit-'.TYPENOW, $views);
    }

    public static function post_index_row_actions($actions, $page_id, $page)
    {
        $lockService = new \BmAdmin\Core\Services\MetaLockService(TAXONOMY);
        $lockInfo = $lockService->getLockInfo($page_id);
        $isLocked = $lockInfo['is_locked'] ?? false;

        $currentQuery = request()->query();
        $editUrl = admin_url(TAXONOMY, 'edit', $page->id);

        // Nếu trong thùng rác
        if ($page->status === 'trash') {
            $actions['restore'] = '<li><a class="row-action row-action-restore" href="' . admin_url(TAXONOMY, 'action', array_merge($currentQuery, ['do' => 'restore', 'id' => $page->id])) . '">Khôi phục</a></li>';
            $actions['delete'] = '<li><a class="row-action row-action-delete" href="' . admin_url(TAXONOMY, 'delete', $page->id) . '" onclick="event.preventDefault();if(confirm(\'Bạn sắp Xóa Trang này vĩnh viễn?\\nHành động này không thể hoàn tác\')) document.getElementById(\'delete-form-' . $page->id . '\').submit();">Xóa vĩnh viễn</a></li>';
        } else {
            // Luôn hiện nút Chỉnh sửa để user bấm vào chiếm quyền
            if (!PostPolicy::canEdit(TAXONOMY, $page)) {
                $isLocked = true;
            } else {
                $actions['edit'] = '<li><a class="row-action row-action-edit" href="' . $editUrl . '">Chỉnh sửa</a></li>';
            }

            // CHỈ HIỆN CÁC THAO TÁC ĐỔI TRẠNG THÁI / XÓA KHI KHÔNG BỊ KHÓA
            if (!$isLocked) {
                if ($page->status === 'publish') {
                    $actions['draft'] = '<li><a class="row-action do-action row-action-hidden" href="' . admin_url(TAXONOMY, 'action', array_merge($currentQuery, ['do' => 'draft', 'id' => $page->id])) . '">Bản nháp</a></li>';
                } elseif (PostPolicy::canPublish(TAXONOMY)) {
                    $actions['publish'] = '<li><a class="row-action do-action row-action-display" href="' . admin_url(TAXONOMY, 'action', array_merge($currentQuery, ['do' => 'publish', 'id' => $page->id])) . '">Xuất bản</a></li>';
                }

                $actions['trash'] = '<li><a class="row-action row-action-delete" href="' . admin_url(TAXONOMY, 'action', array_merge($currentQuery, ['do' => 'trash', 'id' => $page->id])) . '">Thùng rác</a></li>';
            }

            // Preview link luôn hiển thị
            $pageSlug = get_permalink($page, TAXONOMY);
            $pageSlug = apply_filters(TAXONOMY . '_preview_url', $pageSlug, $page);

            if ($page->status !== 'publish') {
                $pageSlug = rtrim($pageSlug, '/') . '/?preview=true';
            }

            $actions['view'] = '<li><a class="preview-link" href="' . $pageSlug . '" target="_blank">' . ($page->status == 'publish' ? 'Xem' : 'Xem thử') . '</a></li>';
        }

        return $actions;
    }

    public static function manage_columns($columns) {
        $columns = array_merge(
            array_slice($columns, 0, 2),
            [
                'picture' => __('admin::global.Hình ảnh'),
                // 'slug' => 'Đường dẫn',
                'author' => __('admin::global.Tác giả'),
            ],
            array_slice($columns, 2)
        );
        return $columns;
    }

    public static function manage_sortable_columns($columns) {
        $columns['author'] = 'author';
        $columns['categories'] = 'categories';
        return $columns;
    }

    public static function bulk_actions($actions) {
        switch (request()->query('status')) {
            case 'future':
            case 'pending':
            case 'draft':
                $actions['publish'] = __('admin::global.Xuất bản');
                $actions['trash'] = __('admin::global.Thùng rác');
                break;
            case 'publish':
                $actions['draft'] = __('admin::global.Bản nháp');
                $actions['trash'] = __('admin::global.Thùng rác');
                break;
            case 'trash':
                $actions['restore'] = __('admin::global.Khôi phục');
                $actions['delete'] = __('admin::global.Xóa vĩnh viễn');
                break;
            default:
                $actions['publish'] = __('admin::global.Xuất bản');
                $actions['draft'] = __('admin::global.Bản nháp');
                $actions['trash'] = __('admin::global.Thùng rác');
                break;
        }
        if (!PostPolicy::canPublish(TAXONOMY)) {
            unset($actions['publish']);
        }
        return $actions;
    }

    public static function restrict_manage_page($which) {
        if ($which == 'top') {
            $categories = admin_context('categories'); 
            echo '<div class="actions bulkfilters">';
                echo '<select class="bm-form-control" name="filter_date" id="filter_date">';
                echo '<option value="">' . __('admin::global.Tất cả các ngày') . '</option>';
                echo '<option value="today" ' . (request('filter_date') == 'today' ? 'selected' : '') . '>' . __('admin::global.Hôm nay') . '</option>';
                echo '<option value="yesterday" ' . (request('filter_date') == 'yesterday' ? 'selected' : '') . '>' . __('admin::global.Hôm qua') . '</option>';
                echo '<option value="this_week" ' . (request('filter_date') == 'this_week' ? 'selected' : '') . '>' . __('admin::global.Tuần này') . '</option>';
                echo '<option value="this_month" ' . (request('filter_date') == 'this_month' ? 'selected' : '') . '>' . __('admin::global.Tháng này') . '</option>';
                echo '<option value="7_days_ago" ' . (request('filter_date') == '7_days_ago' ? 'selected' : '') . '>' . __('admin::global.7 ngày gần đây') . '</option>';
                echo '<option value="30_days_ago" ' . (request('filter_date') == '30_days_ago' ? 'selected' : '') . '>' . __('admin::global.30 ngày gần đây') . '</option>';
                echo '<option value="90_days_last" ' . (request('filter_date') == '90_days_last' ? 'selected' : '') . '>' . __('admin::global.90 ngày gần đây') . '</option>';
                echo '</select>';
                echo '<input class="bm-btn" type="submit" name="filter" value="' . __('admin::global.Lọc') . '">';

                // Nút Dọn dẹp thùng rác (Chỉ hiển thị khi ở tab Thùng rác và có dữ liệu)
                if (request('status') === 'trash' && PostPolicy::scope(PageModel::where('status', 'trash'), TAXONOMY)->exists()) {
                    $emptyTrashUrl = admin_url(TAXONOMY, 'empty_trash');
                    $confirmMsg = __('Bạn có chắc chắn muốn xóa tất cả các trang trong Thùng rác?\nHành động này không thể hoàn tác!');
                    echo '<a href="' . $emptyTrashUrl . '" class="bm-btn" style="margin-left: 10px;" onclick="return confirm(\'' . $confirmMsg . '\');">' . __('Dọn dẹp thùng rác') . '</a>';
                }
            echo '</div>';
        }
    }

    public static function manage_custom_column($column, $page_id, $page) {
        $lockService = new \BmAdmin\Core\Services\MetaLockService(TAXONOMY);
        $lockInfo = $lockService->getLockInfo($page_id);

        switch ($column) {
            case 'checkbox':
                if(!$lockInfo['is_locked']) {
                    echo '<input class="checkbox" type="checkbox" name="ids[]" value="' . $page_id . '">';
                }
                break;
            case 'date':
                // Xác định Trang đã xuất bản hay chưa dựa vào status
                $isPublished = isset($page->status) && $page->status === 'publish';
                
                // Lấy thời gian từ updated_at, nếu không có thì dùng created_at
                $isScheduled = $page->status === 'future';
                $rawTime = $isScheduled ? $page->created_at : ($page->updated_at ?? $page->created_at);

                if ($rawTime) {
                    $carbonTime = \Carbon\Carbon::parse($rawTime);
                    
                    // Định dạng ngày tháng kèm giờ phút (g:i) và chuyển AM/PM sang key ngôn ngữ
                    $timeFormatted = $carbonTime->format('d/m/Y') . ' ' . __('admin::global.lúc') . ' ' . $carbonTime->format('g:i');
                    $timeFormatted .= ($carbonTime->format('A') === 'AM') ? ' ' . __('admin::global.sáng') : ' ' . __('admin::global.chiều');

                    if ($isScheduled) {
                        echo __('admin::global.Đã hẹn giờ') . ':<br>' . $timeFormatted;
                    } elseif (!$isPublished) {
                        echo __('admin::global.Lần sửa gần nhất') . ':<br>' . $timeFormatted;
                    } else {
                        echo __('admin::global.Đã xuất bản') . ':<br>' . $timeFormatted;
                    }
                } else {
                    echo '-';
                }
                break;
            case 'title':
                $states = getContentStates($page, TAXONOMY);
                $isLocked = $lockInfo['is_locked'] ?? false;
                $editUrl = admin_url(TAXONOMY, 'edit', $page->id);

                // Kiểm tra nếu là thùng rác thì không cho link
                $isTrash = ($page->status === 'trash');

                if ($isTrash) {
                    // Render dạng text/span khi ở trong thùng rác
                    echo '<span class="title-link-edit ' . ($isLocked ? 'text-muted' : '') . '" style="color:#666;">';
                } else {
                    // Render dạng link như bình thường
                    echo '<a class="title-link-edit ' . ($isLocked ? 'text-muted' : '') . '" href="' . $editUrl . '">';
                }

                echo str_repeat('— ', (int) $page->level);
                echo e($page->title);

                // Trạng thái Trang (ví dụ: "Bản nháp", "Đang chờ duyệt"...)
                if (!empty($states)) {
                    echo ' <span class="post-state">' . e(implode(', ', $states)) . '</span>';
                }

                // Đóng thẻ tương ứng
                if ($isTrash) {
                    echo '</span>';
                } else {
                    echo '</a>';
                }

                // Nếu bài bị khóa
                if ($isLocked) {
                    $lockingUser = $lockInfo['locking_user']->display_name ?? 'người dùng khác';
                    echo '<div class="post-lock-info" style="color:#cc0000;font-size:12px;margin-top:3px;">';
                    echo '<i class="fa fa-lock"></i> Đang chỉnh sửa bởi ' . e($lockingUser);
                    echo '</div>';
                }
                break;

            case 'picture':
                echo '<img src="'.($page->thumbnail ? upload_url($page->thumbnail) : bm_admin_directory_uri('html/dist/images/no-image.png')).'" width="50" alt="">';
                break;

            // case 'slug':
            //     echo $page->slug ?? '-';
            //     break;
            
            case 'author':
                if ($page->author) {
                    echo '<a href="'.admin_url(TAXONOMY, 'index', ['author' => $page->author->id]).'">
                            '.e($page->author->display_name).'
                        </a>';
                } else {
                    echo '-';
                }
            break;

            case 'action':
                // Khai báo lại biến lấy lock riêng cho case action
                $lockService = new \BmAdmin\Core\Services\MetaLockService(TAXONOMY);
                $lockInfo = $lockService->getLockInfo($page_id);
                $isLocked = $lockInfo['is_locked'] ?? false;
                $currentQuery = request()->query();

                echo '<div class="row_action">';

                // Luôn hiển thị nút "Chỉnh sửa" để có thể click vào thực hiện Take Over
                echo '<a class="btn-action action-edit" href="' . admin_url(TAXONOMY, 'edit', $page->id) . '" tooltip="Chỉnh sửa">';
                echo '<img src="' . bm_admin_directory_uri('html/dist/images/button-action/icon-edit.svg') . '" alt="Chỉnh sửa">';
                echo '</a>';

                // CHỈ HIỆN ICON ĐỔI TRẠNG THÁI / XÓA KHI KHÔNG BỊ KHÓA
                if (!$isLocked) {
                    if ($page->status === 'publish') {
                        // Trang đang xuất bản → hiện nút "Bản nháp"
                        echo '<a class="btn-action action-publish" href="' . admin_url(TAXONOMY, 'action/draft', array_merge($currentQuery, ['id' => $page->id])) . '" tooltip="'.__('admin::global.Bản nháp').'">';
                        echo '<img src="' . bm_admin_directory_uri('html/dist/images/button-action/icon-publish.svg') . '" alt="'.__('admin::global.Bản nháp').'">';
                        echo '</a>';
                    } elseif (in_array($page->status, ['draft', 'pending', 'future'], true) && PostPolicy::canPublish(TAXONOMY)) {
                        // Trang đang nháp → hiện nút "Xuất bản"
                        echo '<a class="btn-action action-hidden" href="' . admin_url(TAXONOMY, 'action/publish', array_merge($currentQuery, ['id' => $page->id])) . '" tooltip="'.__('admin::global.Xuất bản').'">';
                        echo '<img src="' . bm_admin_directory_uri('html/dist/images/button-action/icon-hidden.svg') . '" alt="'.__('admin::global.Xuất bản').'">';
                        echo '</a>';
                    } elseif ($page->status === 'trash') {
                        // Trang trong thùng rác → hiện nút "Xóa vĩnh viễn"
                        echo '<a class="btn-action action-delete" href="' . admin_url(TAXONOMY, 'delete', $page->id) . '" tooltip="'.__('admin::global.Xóa bỏ').'"
                                onclick="event.preventDefault(); 
                                    if(confirm(\'Bạn sắp Xóa Trang này vĩnh viễn?\\nHành động này không thể hoàn tác\')) {
                                        document.getElementById(\'delete-form-' . $page->id . '\').submit();
                                    }">';
                        echo '<img src="' . bm_admin_directory_uri('html/dist/images/button-action/icon-delete.svg') . '" alt="'.__('admin::global.Xóa bỏ').'">';
                        echo '</a>';
                    }
                }

                echo '</div>';
                break;
        }
    }

    public static function manage_row_actions_column($column)
    {
        // $column = 'author';
        return $column;
    }
}