<?php
namespace BmAdmin\Core\Services;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Modules\User\Models\BmUser;

/**
 * Quyền trên từng bài viết và trang, giống WordPress:
 * - không có quyền edit_others thì chỉ thấy và sửa bài của mình
 * - không có quyền publish thì bài gửi lên phải chờ duyệt, và không sửa được bài đã xuất bản
 */
class PostPolicy
{
    const MODULES = ['post', 'page'];

    protected static function can(string $module, string $action): bool
    {
        $user = BmAuth::user();
        $role = $user ? ($user->role->role_key ?? $user->role_key) : null;

        return $role && user_can($module, $action, $role);
    }

    public static function canPublish(string $module): bool
    {
        // Database chưa nâng cấp thì chưa có quyền này, nên giữ cách chạy cũ
        return DatabaseUpgrade::ready() ? static::can($module, 'publish') : static::can($module, 'edit');
    }

    public static function canEditOthers(string $module): bool
    {
        return DatabaseUpgrade::ready() ? static::can($module, 'edit_others') : static::can($module, 'edit');
    }

    public static function canEdit(string $module, $item): bool
    {
        if (!static::can($module, 'edit')) return false;
        if (static::canEditOthers($module)) return true;

        return (int) $item->user_id === (int) BmAuth::user()->id
            && (!in_array($item->status, ['publish', 'future'], true) || static::canPublish($module));
    }

    public static function authorizeEdit(string $module, $item): void
    {
        abort_unless(static::canEdit($module, $item), 403, 'Bạn không có quyền sửa nội dung này.');
    }

    /** Chỉ lấy bài mà người đang đăng nhập được quản lý */
    public static function scope($query, string $module)
    {
        if (!static::canEditOthers($module)) {
            $query->where($query->getModel()->getTable() . '.user_id', BmAuth::user()->id ?? 0);
        }

        return $query;
    }

    /** Trạng thái người dùng được chọn: mã => tên */
    public static function statuses(string $module): array
    {
        $statuses = [];
        if (static::canPublish($module)) $statuses['publish'] = __('admin::global.Xuất bản');
        if (static::canPublish($module) && DatabaseUpgrade::canSchedule()) $statuses['future'] = __('admin::global.Hẹn giờ đăng');
        if (DatabaseUpgrade::ready()) $statuses['pending'] = __('admin::global.Chờ duyệt');
        $statuses['draft'] = __('admin::global.Bản nháp');

        return $statuses;
    }

    /** Trạng thái sẽ được lưu. Người không có quyền xuất bản thì bài chuyển sang chờ duyệt */
    public static function status(string $module, ?string $status): string
    {
        if (in_array($status, ['publish', 'future'], true) && !static::canPublish($module)) {
            $status = 'pending';
        }
        if ($status === 'pending' && !DatabaseUpgrade::ready()) {
            $status = 'draft';
        }

        if ($status === 'future' && !DatabaseUpgrade::canSchedule()) {
            $status = 'draft';
        }

        return in_array($status, ['draft', 'pending', 'publish', 'future', 'trash'], true) ? $status : 'draft';
    }

    /** Tác giả sẽ được lưu. Chỉ người sửa được bài của người khác mới được đổi tác giả */
    public static function authorId(string $module, $requested, $current = null): ?int
    {
        if ($requested && static::canEditOthers($module)) return (int) $requested;

        return (int) ($current ?: BmAuth::user()->id) ?: null;
    }

    /** Danh sách chọn tác giả: người vào được trang quản trị, và tác giả hiện tại của bài */
    public static function authors(string $module, $currentId = null)
    {
        static $cache = [];
        $currentId = (int) ($currentId ?: (BmAuth::user()->id ?? 0));

        return $cache["{$module}|{$currentId}"] ??= BmUser::query()
            ->where(function ($q) use ($module, $currentId) {
                $q->where('id', $currentId);
                if (static::canEditOthers($module)) {
                    $q->orWhere('role_key', '!=', 'subscriber')->orWhereNull('role_key');
                }
            })
            ->orderBy('display_name')
            ->get(['id', 'display_name', 'user_login', 'role_key']);
    }
}
