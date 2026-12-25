<?php
namespace BmAdmin\Modules\Comment\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Modules\Comment\Models\CommentModel;

class CommentTableHook {
    public static function init() {
        add_filter('manage_'.SCREEN_ID.'_posts_columns', [self::class, 'manage_columns']);
        add_filter('manage_'.SCREEN_ID.'_sortable_columns', [self::class, 'manage_sortable_columns']);
        add_filter('bulk_actions_'.SCREEN_ID, [self::class, 'bulk_actions']);
        add_action('restrict_manage_'.TAXONOMY, [self::class, 'restrict_manage_comment']);
        add_action('manage_'.SCREEN_ID.'_posts_custom_column', [self::class, 'manage_custom_column'] , 10, 3);
        add_filter('manage_'.SCREEN_ID.'_posts_row_actions_column', [self::class, 'manage_row_actions_column']);
        add_filter(SCREEN_ID.'_row_actions', [self::class, 'post_index_row_actions'], 10, 3);
        add_filter('views_edit-'.SCREEN_ID, [self::class, '__views_edit_filter']);
        add_filter('manage_'.SCREEN_ID.'_row_classes', [self::class, 'manage_row_classes'] , 10, 2);
    }

    public static function manage_row_classes($classes, $comment) {
        if ($comment->status == 'pending') {
            $classes[] = 'unapproved';
        }
        return $classes;
    }

    public static function __views_edit_filter($views) {
        $key = 'status';
        $status = [
            'pending'  => __('comment::comment.Đang chờ'),
            'approved' => __('comment::comment.Được phê duyệt'),
            'spam'     => __('Spam')
        ];
        $currentStatus = request($key, 'all');
        $commentCount = CommentModel::count();
        if($commentCount) {
            $linkFilter = admin_url(TAXONOMY, 'index');
            $classCurrent = ($currentStatus === 'all') ? 'current' : '';
            $views['all'] = sprintf('<a href="%s" class="%s">%s <span class="count">(%s)</span></a>', $linkFilter, $classCurrent, __('admin::global.Tất cả'), $commentCount);
            foreach ($status as $status => $label) {
                // dd($key, $status);
                $count = CommentModel::where($key, $status)->count();
                if($count) {
                    $linkFilter = admin_url(TAXONOMY, 'index', [$key => $status]);
                    $classCurrent = ($currentStatus === $status) ? 'current' : '';
                    $views[$status] = sprintf('<a href="%s" class="%s">%s <span class="count">(%s)</span></a>', $linkFilter, $classCurrent, $label, $count);
                }
            }
        }
        return $views;
    }

    public static function manage_columns($columns) {
        $columns = array_merge(
            array_slice($columns, 0, 1),
            [
                'author' => __('admin::global.Tác giả'),
                'content' => __('comment::comment.Bình luận'),
                'post_id' => __('comment::comment.Trả lời cho'),
                'created_at' => __('comment::comment.Gửi vào lúc'),
            ],
        );
        return $columns;
    }

    public static function manage_sortable_columns($columns) {
        $columns['author'] = 'author';
        $columns['post_id'] = 'post_id';
        $columns['created_at'] = 'created_at';
        return $columns;
    }

    public static function bulk_actions($actions) {
        $actions['delete'] = __('admin::global.Xóa');
        return $actions;
    }

    public static function restrict_manage_comment($which) {
        if($which === 'top') {
            echo '<div class="actions bulkfilters">';
                echo '<select class="bm-form-control" name="type" id="type">';
                    echo '<option value="all" '.( request('type') == 'all' ? 'selected' : '' ).'>' . __('comment::comment.Toàn bộ kiểu bình luận') . '</option>';
                    echo '<option value="comment" '.( request('type') == 'comment' ? 'selected' : '' ).'>' . __('comment::comment.Bình luận') . '</option>';
                    echo '<option value="reviews" '.( request('type') == 'reviews' ? 'selected' : '' ).'>' . __('comment::comment.Đánh giá') . '</option>';
                
                echo '</select>';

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
            echo '</div>';
        }           
    }

    public static function manage_custom_column($column, $comment_id, $comment)
    {
        switch ($column) {
            // --- Cột checkbox ---
            case 'checkbox':
                echo '<input class="checkbox" type="checkbox" name="ids[]" value="' . $comment_id . '">';
                break;

            // --- Cột tác giả ---
            case 'author':
                echo '<div class="avatar-author">';
                
                echo '<div class="avatar" style="width:40px; height:40px">';
                if ($comment->user_id) {
                    $avatar = get_option('avatar_qtv') 
                        ? upload_url(get_option('avatar_qtv')) 
                        : upload_url('no-thumbnail.png');
                    echo '<img src="' . $avatar . '" width="' . get_option('avatar_width', 50) . '" height="' . get_option('avatar_height', 50) . '" alt="">';
                } else {
                    echo '<span>' . get_initials($comment->author) . '</span>';
                }
                echo '</div>'; // .avatar

                echo '<ul class="info-title">';
                
                // Tên tác giả + trạng thái
                echo '<li><div class="title-link-edit">';
                echo e($comment->author);
                if ($comment->user_id) {
                    echo ' <span class="post-state">Quản trị viên</span>';
                } elseif ($comment->hvote) {
                    for ($i = 1; $i <= 5; $i++) {
                        echo '<i class="fa fa-star' . ($i > $comment->hvote ? '-o' : '') . '"></i>';
                    }
                }
                echo '</div></li>';

                // Email
                if ($comment->author_email) {
                    echo '<li><a href="mailto:' . e($comment->author_email) . '">' . e($comment->author_email) . '</a></li>';
                }

                // IP
                if ($comment->author_IP) {
                    echo '<li><a href="' . admin_url(TAXONOMY, TYPENOW) . '?ip=' . e($comment->author_IP) . '" class="noteField">' . e($comment->author_IP) . '</a></li>';
                }

                echo '</ul>';
                echo '</div>';
                break;

            // --- Cột nội dung ---
            case 'content':
                if (!empty($comment->parent)) {
                    echo '<p>Trả lời tới <a href="#" target="_blank">' . e($comment->parent->author) . '</a>.</p>';
                }

                echo e(html_entity_decode(strip_tags($comment->content)));
                break;

            // --- Cột bài viết liên quan ---
            case 'post_id':
                if ($comment->post) {
                    echo '<div>';
                    echo '<a href="' . admin_url('post', 'edit', $comment->post->id) . '" class="title-link-edit">' . e($comment->post->title) . '</a>';
                    echo '<a href="' . get_post_link($comment->post->id) . '" target="_blank" class="comments-view-item-link">Xem bài viết</a>';

                    if ($comment->comment_count) {
                        echo '<a href="#" class="comment-count-approved">' . e($comment->comment_count) . '</a>';
                    }

                    if ($comment->comment_pending_count) {
                        echo '<a href="#" class="comment-count-moderated">' . e($comment->comment_pending_count) . '</a>';
                    }
                    echo '</div>';
                } else {
                    echo '<span style="color: #dc3232; font-style: italic;">Bài viết đã bị xóa</span>';
                }
                break;

            // --- Cột ngày tạo ---
            case 'created_at':
                $datetime = format_datetime_locale($comment->created_at);
                
                if ($comment->post) {
                    echo '<a href="' . get_post_link($comment->post->id) . '#comment-' . $comment->id . '" target="_blank">';
                    echo e($datetime['date']) . '<br>' . e($datetime['time']);
                    echo '</a>';
                } else {
                    // Nếu bài viết không tồn tại thì chỉ hiển thị ngày giờ dạng text, không gắn link
                    echo e($datetime['date']) . '<br>' . e($datetime['time']);
                }
                break;
        }
    }

    public static function manage_row_actions_column($column)
    {
        $column = 'content';
        return $column;
    }

    public static function post_index_row_actions($actions, $comment_id, $comment)
    {
        $approvedUrl = admin_url(TAXONOMY, 'action', ['do' => 'approved', 'id' => $comment->id]);
        $unapprovedUrl = admin_url(TAXONOMY, 'action', ['do' => 'unapproved', 'id' => $comment->id]);
        $replytoUrl = admin_url(TAXONOMY, 'action', ['do' => 'replyto', 'id' => $comment->id]);
        $editjsUrl = admin_url(TAXONOMY, 'action', ['do' => 'editjs', 'id' => $comment->id]);
        $spamUrl = admin_url(TAXONOMY, 'action', ['do' => 'spam', 'id' => $comment->id]);
        $deleteUrl = admin_url(TAXONOMY, 'action', ['do' => 'delete', 'id' => $comment->id]);
        $editUrl = admin_url(TAXONOMY, 'edit', $comment->id);

        switch ($comment->status) {
            case 'pending':
                $actions['approve'] = '<li><a href="' . $approvedUrl . '" class="row-action row-action-approved" style="color:#007017">Chấp nhận</a></li>';
                $actions['replyto'] = '<li><a href="' . $replytoUrl . '" class="row-action row-action-replyto">Trả lời</a></li>';
                $actions['editjs'] = '<li><a href="' . $editjsUrl . '" class="row-action row-action-editjs">Sửa nhanh</a></li>';
                $actions['edit'] = '<li><a href="' . $editUrl . '" class="row-action row-action-edit">Chỉnh sửa</a></li>';
                $actions['spam'] = '<li><a class="row-action row-action-spam" href="' . $spamUrl . '" style="color: #dc3232">Spam</a></li>';
                break;
            case 'approved':
                $actions['unapproved'] = '<li><a class="row-action row-action-unapproved" href="' . $unapprovedUrl . '" style="color: #996800">Không duyệt</a></li>';
                $actions['replyto'] = '<li><a href="' . $replytoUrl . '" class="row-action row-action-replyto">Trả lời</a></li>';
                $actions['editjs'] = '<li><a href="' . $editjsUrl . '" class="row-action row-action-editjs">Sửa nhanh</a></li>';
                $actions['edit'] = '<li><a href="' . $editUrl . '" class="row-action row-action-edit">Chỉnh sửa</a></li>';
                $actions['spam'] = '<li><a class="row-action row-action-spam" href="' . $spamUrl . '" style="color: #dc3232">Spam</a></li>';
                break;
            case 'spam':
                $actions['approve'] = '<li><a href="' . $approvedUrl . '" class="row-action row-action-approved" style="color:#007017">Không phải bình luận rác</a></li>';
                $actions['delete'] = '<li><a class="row-action row-action-delete" href="#" onclick="event.preventDefault(); 
                                    if (do_delete(' . $comment->id . ')) {
                                        document.getElementById(\'delete-form-' . $comment->id . '\').submit();
                                    }">Xóa</a></li>';
                break;
        }

        return $actions;
    }
}