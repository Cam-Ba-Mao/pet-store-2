<?php
namespace BmAdmin\Core\Services;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Modules\User\Models\BmUser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

class MetaLockService
{
    protected $lockDuration = 150; // 2.5 phút
    protected $module;

    // Khóa và người giữ khóa đã đọc trong request này: [module][id] => giá trị, [user_id] => user
    protected static array $locks = [];
    protected static array $users = [];

    public function __construct($module)
    {
        $this->module = $module;
    }

    /**
     * Đọc khóa của cả danh sách bằng 1 truy vấn, gọi trước khi in bảng.
     */
    public static function preload(string $module, iterable $rows): void
    {
        if (!in_array($module, ['post', 'page', 'product'], true)) {
            return;
        }

        $ids = [];
        foreach ($rows as $row) {
            $ids[] = $row->id;
        }

        if (!$ids) {
            return;
        }

        $locks = DB::table("bm_{$module}_meta")
            ->whereIn("{$module}_id", $ids)
            ->where('meta_key', '_edit_lock')
            ->pluck('meta_value', "{$module}_id");

        foreach ($ids as $id) {
            static::$locks[$module][$id] = $locks[$id] ?? null;
        }
    }

    protected function getMeta($id, $key)
    {
        $func = "get_{$this->module}_meta";
        if (function_exists($func)) {
            return $func($id, $key, true);
        }
        return null;
    }

    protected function updateMeta($id, $key, $value)
    {
        $func = "update_{$this->module}_meta";
        if (function_exists($func)) {
            return $func($id, $key, $value);
        }
        return false;
    }

    public function getLockInfo($objectId)
    {
        if (!array_key_exists($objectId, static::$locks[$this->module] ?? [])) {
            static::$locks[$this->module][$objectId] = $this->getMeta($objectId, '_edit_lock');
        }

        $lock = static::$locks[$this->module][$objectId];
        $isLocked = false;
        $lockingUser = null;
        $timestamp = null;
        $userId = null;

        if ($lock) {
            [$timestamp, $userId] = explode(':', $lock);
            $timestamp = (int) $timestamp;

            // Nếu thời gian lock chưa hết VÀ người đang giữ lock KHÔNG PHẢI người dùng hiện tại
            if (time() - $timestamp < $this->lockDuration && $userId != Session::get('user_id')) {
                $isLocked = true;
                $lockingUser = static::$users[$userId] ??= BmUser::find($userId);
            }
        }

        return [
            'is_locked'     => $isLocked,
            'locking_user'  => $lockingUser,
            'locked_time'   => $timestamp,
            'locked_by_id'  => $userId,
        ];
    }

    public function shouldLock($timestamp, $userId)
    {
        return !$timestamp || (time() - (int)$timestamp > $this->lockDuration) || $userId == Session::get('user_id');
    }

    public function updateLock($objectId)
    {
        $lock = time() . ':' . Session::get('user_id');
        $this->updateMeta($objectId, '_edit_lock', $lock);
        static::$locks[$this->module][$objectId] = $lock;
    }

    // Gán trực tiếp Lock cho người dùng hiện tại
    public function takeOverLock($objectId)
    {
        $this->updateLock($objectId);
    }
}