<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

if (!function_exists('log_admin_action')) {
    /**
     * Ghi log hành động của Admin vào Database.
     *
     * @param string $action Hành động (store, update, delete, v.v.)
     * @param mixed $id ID của đối tượng bị tác động
     * @param string|null $module Tên module (mặc định lấy từ TAXONOMY hoặc 'unknown')
     * @return bool
     */
    function log_admin_action(string $action, $id = null, ?string $module = null): bool
    {
        $module = $module ?? (defined('TAXONOMY') ? TAXONOMY : 'unknown');

        try {
            DB::table('bm_admin_logs')->insert([
                'username'   => session('user_name') ?? 'guest',
                'page'       => $module,
                'action'     => $action,
                'name_id'    => $id,
                'ip_address' => request()->ip(),
                'created_at' => Carbon::now(),
            ]);

            return true;
        } catch (\Exception $e) {
            Log::error('Admin log failed: ' . $e->getMessage());
            return false;
        }
    }
}