<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}
    
// Đoạn mẫu lấy giống helper
// $comments = CommentModel::where('post_id', $post->id)
//         ->whereNull('parent_id')
//         ->where('status', 'approved') // chỉ lấy comment đã duyệt
//         ->with(['replies' => function ($query) {
//             $query->where('status', 'approved'); // lọc luôn replies chỉ lấy cái đã duyệt
//         }])
//         ->latest()
//         ->get();
use BmAdmin\Modules\Comment\Models\CommentModel;
if (!function_exists('get_comments')) {
    /**
     * Hàm lấy comment (tương tự WordPress get_comments)
     *
     * @param array $args
     * @return \Illuminate\Database\Eloquent\Collection
     */
    function get_comments($args = [])
    {
        $defaults = [
            'post_id'    => null,
            'post_type'  => null,
            'status'   => 'approved', // 'pending', 'approved', 'spam'
            'parent_id'  => null, // null => chỉ comment cha
            'order'      => 'desc',
            'order_by'   => 'created_at',
            'with_replies' => true,
            'limit'      => null,
        ];

        $args = array_merge($defaults, $args);

        $query = CommentModel::query();

        if (!is_null($args['post_id'])) {
            $query->where('post_id', $args['post_id']);
        }

        if (!is_null($args['post_type'])) {
            $query->where('post_type', $args['post_type']);
        }

        if (!is_null($args['status'])) {
            $query->where('status', $args['status']);
        }

        if (is_null($args['parent_id'])) {
            $query->whereNull('parent_id'); // Chỉ lấy comment cha
        } else {
            $query->where('parent_id', $args['parent_id']);
        }

        if ($args['with_replies']) {
            $query->with(['replies' => function ($q) use ($args) {
                if (!is_null($args['status'])) {
                    $q->where('status', $args['status']);
                }
            }]);
        }

        $query->orderBy($args['order_by'], $args['order']);

        if (!is_null($args['limit'])) {
            $query->limit($args['limit']);
        }

        return $query->get();
    }
}

if (!function_exists('bm_insert_comment')) {
    /**
     * Thêm mới comment theo cấu trúc bảng bm_comments
     *
     * @param array $data
     * @return int|false
     */
    function bm_insert_comment($data = [])
    {
        // Giá trị mặc định
        $data['status']   = $data['status'] ?? 'pending';
        $data['created_at'] = $data['created_at'] ?? now();
        $data['updated_at'] = now();

        try {
            $comment = CommentModel::create($data);
            return $comment->id;
        } catch (\Exception $e) {
            \Log::error('Insert comment failed: '.$e->getMessage());
            return false;
        }
    }
}

if (!function_exists('bm_update_comment')) {
    /**
     * Cập nhật comment
     *
     * @param int   $comment_id
     * @param array $data
     * @return bool
     */
    function bm_update_comment($comment_id, $data = [])
    {
        $data['updated_at'] = now();

        try {
            $updated = CommentModel::where('id', $comment_id)->update($data);
            return $updated > 0;
        } catch (\Exception $e) {
            \Log::error('Update comment failed: '.$e->getMessage());
            return false;
        }
    }
}

if (!function_exists('bm_delete_comment')) {
    /**
     * Xóa comment
     *
     * @param int  $comment_id
     * @param bool $force_delete
     * @return bool
     */
    function bm_delete_comment($comment_id, $force_delete = false)
    {
        try {
            $comment = CommentModel::find($comment_id);
            if (!$comment) {
                return false;
            }

            if ($force_delete) {
                // Xóa vĩnh viễn
                return $comment->delete();
            } else {
                // Đánh dấu là spam (giống move to trash)
                $comment->status = 'spam';
                $comment->updated_at = now();
                return $comment->save();
            }
        } catch (\Exception $e) {
            \Log::error('Delete comment failed: '.$e->getMessage());
            return false;
        }
    }
}

if (!function_exists('get_initials')) {
    function get_initials($name) {
        // Tách tên theo khoảng trắng
        $words = preg_split('/\s+/', trim($name));
        
        // Lấy tối đa 2 từ đầu tiên
        $initials = '';
        foreach (array_slice($words, 0, 2) as $w) {
            $initials .= mb_substr($w, 0, 1, 'UTF-8');
        }

        return mb_strtoupper($initials, 'UTF-8');
    }
}

if (!function_exists('format_datetime_locale')) {
    function format_datetime_locale($datetime, $locale = null) {
        if (!$datetime) return null;

        $date = \Carbon\Carbon::parse($datetime);
        $locale = $locale ?? (function_exists('admin_locale') ? admin_locale() : app()->getLocale());

        if ($locale === "vi") {
            $hourFormat = $date->format('a') === 'am' ? 'sáng' : 'chiều';

            return [
                'date' => $date->format('d/m/Y'),
                'time' => 'lúc ' . $date->format('g:i') . ' ' . $hourFormat
            ];
        } else {
            return [
                'date' => $date->format('d/m/Y'),
                'time' => 'at ' . $date->format('g:i a')
            ];
        }
    }
}

if (!function_exists('format_date')) {
    function format_date($date, $format = 'd/m/Y') {
        return \Carbon\Carbon::parse($date)->format($format);
    }
}

