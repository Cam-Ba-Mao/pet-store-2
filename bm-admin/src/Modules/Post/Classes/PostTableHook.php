<?php
namespace BmAdmin\Modules\Post\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Services\PostPolicy;
use BmAdmin\Modules\Post\Models\PostModel;
use Illuminate\Support\Facades\View;

class PostTableHook {
    public static function init() {
        add_filter('manage_'.SCREEN_ID.'_posts_columns', [self::class, 'manage_columns']);
        add_filter('manage_'.SCREEN_ID.'_sortable_columns', [self::class, 'manage_sortable_columns']);
        add_filter('bulk_actions_'.SCREEN_ID, [self::class, 'bulk_actions']);
        add_action('restrict_manage_'.TAXONOMY, [self::class, 'restrict_manage_post']);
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
        $counts = PostPolicy::scope(PostModel::query(), TAXONOMY)->toBase()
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

    public static function manage_columns($columns) {
        $columns = array_merge(
            array_slice($columns, 0, 2),
            [
                'picture' => __('admin::global.Hình ảnh'),
                'categories' => __('post::category.Chuyên mục'),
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

    public static function restrict_manage_post($which) {
        if ($which === 'top') {
            $categories = admin_context('categories'); 
            
            echo '<div class="actions bulkfilters">';
                // Category Select
                echo '<select class="bm-form-control" name="cat_id" id="cat_id">';
                echo '<option value="" ' . (empty(request('cat_id')) ? 'selected="selected"' : '') . '>' . __('post::post.Tất cả chuyên mục') . '</option>';
                if (!empty($categories)) {
                    foreach ($categories as $category) {
                        $selected = request('cat_id') == $category->id ? 'selected' : '';
                        echo "<option value='{$category->id}' {$selected}>" . e($category->title) . "</option>";
                    }
                }
                echo '</select>';

                // Date Filter Select
                echo '<select class="bm-form-control" name="filter_date" id="filter_date">';
                echo '<option value="">' . __('admin::global.Tất cả các ngày') . '</option>';
                echo '<option value="today" ' . (request('filter_date') == 'today' ? 'selected' : '') . '>'. __('admin::global.Hôm nay') .'</option>';
                echo '<option value="yesterday" ' . (request('filter_date') == 'yesterday' ? 'selected' : '') . '>'. __('admin::global.Hôm qua') .'</option>';
                echo '<option value="this_week" ' . (request('filter_date') == 'this_week' ? 'selected' : '') . '>'. __('admin::global.Tuần này') .'</option>';
                echo '<option value="this_month" ' . (request('filter_date') == 'this_month' ? 'selected' : '') . '>'. __('admin::global.Tháng này') .'</option>';
                echo '<option value="7_days_ago" ' . (request('filter_date') == '7_days_ago' ? 'selected' : '') . '>'. __('admin::global.7 ngày gần đây') .'</option>';
                echo '<option value="30_days_ago" ' . (request('filter_date') == '30_days_ago' ? 'selected' : '') . '>'. __('admin::global.30 ngày gần đây') .'</option>';
                echo '<option value="90_days_last" ' . (request('filter_date') == '90_days_last' ? 'selected' : '') . '>'. __('admin::global.90 ngày gần đây') .'</option>';
                echo '</select>';

                // Submit Button
                echo '<input class="bm-btn" type="submit" name="filter" value="' . __('post::post.Lọc') . '">';

                // Nút Dọn dẹp thùng rác (Chỉ hiển thị khi đang ở tab Thùng rác và có dữ liệu)
                if (request('status') === 'trash' && PostPolicy::scope(PostModel::where('status', 'trash'), TAXONOMY)->exists()) {
                    $emptyTrashUrl = admin_url(TAXONOMY, 'empty_trash');
                    $confirmMsg = __('Bạn có chắc chắn muốn xóa tất cả bài viết trong Thùng rác?\nHành động này không thể hoàn tác!');
                    echo '<a href="' . $emptyTrashUrl . '" class="bm-btn" style="margin-left: 10px;" onclick="return confirm(\'' . $confirmMsg . '\');">' . __('Dọn dẹp thùng rác') . '</a>';
                }
            echo '</div>';
        }           
    }

    public static function manage_custom_column($column, $post_id, $post) {
        $lockService = new \BmAdmin\Core\Services\MetaLockService(PAGENOW);
        $lockInfo = $lockService->getLockInfo($post_id);

        switch ($column) {
            case 'checkbox':
                if(!$lockInfo['is_locked']) {
                    echo '<input class="checkbox" type="checkbox" name="ids[]" value="' . $post_id . '">';
                }
                break;
            case 'date':
                // Xác định bài viết đã xuất bản hay chưa dựa vào status
                $isPublished = isset($post->status) && $post->status === 'publish';
                
                // Lấy thời gian từ updated_at, nếu không có thì dùng created_at
                $isScheduled = $post->status === 'future';
                $rawTime = $isScheduled ? $post->created_at : ($post->updated_at ?? $post->created_at);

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
                $states = getContentStates($post, PAGENOW);
                $isLocked = $lockInfo['is_locked'] ?? false;
                $editUrl = admin_url(TAXONOMY, 'edit', $post->id);
                
                // Kiểm tra nếu là thùng rác thì không cho link
                $isTrash = ($post->status === 'trash');

                if ($isTrash) {
                    // Render dạng text/span khi ở trong thùng rác
                    echo '<span class="title-link-edit ' . ($isLocked ? 'text-muted' : '') . '" style="color:#666;">';
                } else {
                    // Render dạng link như bình thường
                    echo '<a class="title-link-edit ' . ($isLocked ? 'text-muted' : '') . '" href="' . $editUrl . '">';
                }

                echo e($post->title);

                // Trạng thái bài viết (ví dụ: "Bản nháp", "Đang chờ duyệt"...)
                if (!empty($states)) {
                    echo ' <span class="post-state">' . e(implode(', ', $states)) . '</span>';
                }

                // Đóng thẻ tương ứng
                if ($isTrash) {
                    echo '</span>';
                } else {
                    echo '</a>';
                }

                // Nếu bài bị khóa (giữ nguyên logic cũ)
                if ($isLocked) {
                    $lockingUser = $lockInfo['locking_user']->display_name ?? 'người dùng khác';
                    echo '<div class="post-lock-info" style="color:#cc0000;font-size:12px;margin-top:3px;">';
                    echo '<i class="fa fa-lock"></i> Đang chỉnh sửa bởi ' . e($lockingUser);
                    echo '</div>';
                }
                break;

            case 'picture':
                echo '<img src="'.($post->thumbnail ? upload_url($post->thumbnail) : bm_admin_directory_uri('html/dist/images/no-image.png')).'" width="50" alt="">';
                break;

            case 'categories':
                if (!empty($post->categories) && count($post->categories) > 0) {
                    $categoryLinks = [];
                    foreach ($post->categories as $category) {
                        $categoryLinks[] = '<a href="' . admin_url(TAXONOMY, 'index', ['cat_id' => $category->id]) . '">' . e($category->title) . '</a>';
                    }
                    echo implode(', ', $categoryLinks);
                } else {
                    echo '-';
                }
                break;

            case 'author':
                if ($post->author) {
                    echo '<a href="'.admin_url(TAXONOMY, 'index', ['author' => $post->author->id]).'">
                            '.e($post->author->display_name).'
                        </a>';
                } else {
                    echo '-';
                }
            break;

            case 'action':
                // Khai báo lại biến isLocked cho case action
                $lockService = new \BmAdmin\Core\Services\MetaLockService(PAGENOW);
                $lockInfo = $lockService->getLockInfo($post_id);
                $isLocked = $lockInfo['is_locked'] ?? false;
                echo '<div class="row_action">';

                // Luôn hiện nút Chỉnh sửa để người dùng bấm vào chiếm quyền
                echo '<a class="btn-action action-edit" href="' . admin_url(TAXONOMY, 'edit', $post->id) . '" tooltip="'.__('admin::global.Chỉnh sửa').'">';
                echo '<img src="' . bm_admin_directory_uri('html/dist/images/button-action/icon-edit.svg') . '" alt="'.__('admin::global.Chỉnh sửa').'">';
                echo '</a>';

                // Các nút đổi trạng thái / xóa thì kiểm tra lock nếu cần
                if (!$isLocked) {
                    $currentQuery = request()->query();
                    if ($post->status === 'publish') {
                        echo '<a class="btn-action action-publish" href="' . admin_url(TAXONOMY, 'action/draft', array_merge($currentQuery, ['id' => $post->id])) . '" tooltip="'.__('admin::global.Bản nháp').'">';
                        echo '<img src="' . bm_admin_directory_uri('html/dist/images/button-action/icon-publish.svg') . '" alt="'.__('admin::global.Bản nháp').'">';
                        echo '</a>';
                    } elseif (in_array($post->status, ['draft', 'pending', 'future'], true) && PostPolicy::canPublish(TAXONOMY)) {
                        echo '<a class="btn-action action-hidden" href="' . admin_url(TAXONOMY, 'action/publish', array_merge($currentQuery, ['id' => $post->id])) . '" tooltip="'.__('admin::global.Xuất bản').'">';
                        echo '<img src="' . bm_admin_directory_uri('html/dist/images/button-action/icon-hidden.svg') . '" alt="'.__('admin::global.Xuất bản').'">';
                        echo '</a>';
                    } elseif ($post->status === 'trash') {
                        echo '<a class="btn-action action-delete" href="' . admin_url(TAXONOMY, 'delete', $post->id) . '" tooltip="'.__('admin::global.Xóa bỏ').'"
                                onclick="event.preventDefault(); 
                                    if(confirm(\'Bạn sắp Xóa Bài viết này vĩnh viễn?\\nHành động này không thể hoàn tác\')) {
                                        document.getElementById(\'delete-form-' . $post->id . '\').submit();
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

    public static function post_index_row_actions($actions, $post_id, $post)
    {
        $lockService = new \BmAdmin\Core\Services\MetaLockService(PAGENOW);
        $lockInfo = $lockService->getLockInfo($post_id);
        $isLocked = $lockInfo['is_locked'] ?? false;

        $currentQuery = request()->query();

        $restoreUrl = admin_url(TAXONOMY, 'action', array_merge($currentQuery, ['do' => 'restore', 'id' => $post->id]));
        $deleteUrl = admin_url(TAXONOMY, 'delete', $post->id); // Có thể gộp chung query nếu muốn
        $editUrl = admin_url(TAXONOMY, 'edit', $post->id);
        $editJSUrl = admin_url(TAXONOMY, 'action', array_merge($currentQuery, ['do' => 'editjs', 'id' => $post->id]));
        $draftUrl = admin_url(TAXONOMY, 'action', array_merge($currentQuery, ['do' => 'draft', 'id' => $post->id]));
        $publishUrl = admin_url(TAXONOMY, 'action', array_merge($currentQuery, ['do' => 'publish', 'id' => $post->id]));
        $trashUrl = admin_url(TAXONOMY, 'action', array_merge($currentQuery, ['do' => 'trash', 'id' => $post->id]));

        // Nếu trong thùng rác
        if ($post->status === 'trash') {
            $actions['restore'] = '<li><a class="row-action row-action-restore" href="' . $restoreUrl . '">'. __('admin::global.Khôi phục') .'</a></li>';
            $actions['delete'] = '<li><a class="row-action row-action-delete" href="' . $deleteUrl . '" onclick="event.preventDefault();if(confirm(\'Bạn sắp Xóa Bài viết này vĩnh viễn?\\nHành động này không thể hoàn tác\')) document.getElementById(\'delete-form-' . $post->id . '\').submit();">Xóa vĩnh viễn</a></li>';
        } else {
            // LUÔN HIỆN NÚT CHỈNH SỬA ĐỂ NGƯỜI DÙNG CÓ THỂ BẤM VÀO CHIẾM QUYỀN
            if (!PostPolicy::canEdit(TAXONOMY, $post)) {
                $isLocked = true;
            } else {
                $actions['edit'] = '<li><a class="row-action row-action-edit" href="' . $editUrl . '">'. __('admin::global.Chỉnh sửa') .'</a></li>';
            }
            
            // Sửa nhanh và đổi trạng thái khác thì vẫn có thể cân nhắc ẩn nếu bị khóa
            if (!$isLocked) {
                $actions['quick_edit'] = '<li><a class="row-action row-action-editjs" href="' . $editJSUrl . '">'. __('admin::global.Sửa nhanh') .'</a></li>';

                if ($post->status === 'publish') {
                    $actions['draft'] = '<li><a class="row-action do-action row-action-hidden" href="' . $draftUrl . '">'. __('admin::global.Bản nháp') .'</a></li>';
                } elseif (PostPolicy::canPublish(TAXONOMY)) {
                    $actions['publish'] = '<li><a class="row-action do-action row-action-display" href="' . $publishUrl . '">'. __('admin::global.Xuất bản') .'</a></li>';
                }

                $actions['trash'] = '<li><a class="row-action row-action-delete" href="' . $trashUrl . '">'. __('admin::global.Thùng rác') .'</a></li>';
            }

            // Link Xem/Xem thử
            $postSlug = get_permalink($post, TAXONOMY);
            $postSlug = apply_filters(TAXONOMY . '_preview_url', $postSlug, $post);

            if (!str_starts_with($postSlug, 'http')) {
                $postSlug = url($postSlug);
            }

            if ($post->status !== 'publish') {
                $postSlug = rtrim($postSlug, '/') . '/?preview=true';
            }

            $actions['view'] = '<li><a class="preview-link" href="' . $postSlug . '" target="_blank">' . ($post->status == 'publish' ? __('admin::global.Xem') : __('admin::global.Xem thử')) . '</a></li>';
        }

        return $actions;
    }
}