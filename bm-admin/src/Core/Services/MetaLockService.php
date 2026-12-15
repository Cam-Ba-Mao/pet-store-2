<?php
namespace BmAdmin\Core\Services;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Modules\User\Models\BmUser;
use Illuminate\Support\Facades\Session;

class MetaLockService
{
    protected $lockDuration = 150; // 2.5 phút
    protected $module;

    public function __construct($module)
    {
        $this->module = $module;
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
        $lock = $this->getMeta($objectId, '_edit_lock');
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
                $lockingUser = BmUser::find($userId);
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
        $this->updateMeta($objectId, '_edit_lock', time() . ':' . Session::get('user_id'));
    }

    // Gán trực tiếp Lock cho người dùng hiện tại
    public function takeOverLock($objectId)
    {
        $this->updateLock($objectId);
    }
}