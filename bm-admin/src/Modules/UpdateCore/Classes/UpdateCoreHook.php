<?php
namespace BmAdmin\Modules\UpdateCore\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Services\PackageInstaller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class UpdateCoreHook {
    
    public static function init() {  
        // Ajax cập nhật core khi bấm nút
        add_action('bm_ajax_update_core', [self::class, 'updateCore']);
    }

    public static function updateCore(Request $request)
    {
        if ($denied = bm_ajax_guard()) return $denied;

        // Địa chỉ gói lấy từ lần kiểm tra cập nhật gần nhất, không lấy từ trình duyệt
        $update = Admin::getUpdateInfo();
        if (empty($update['has_update']) || empty($update['package_url'])) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy gói cập nhật.'], 400);
        }

        $lock = Cache::lock('bm_update_core', 600);
        if (!$lock->get()) {
            return response()->json(['success' => false, 'message' => 'Đang có một lượt cập nhật khác chạy.'], 409);
        }

        try {
            PackageInstaller::replace(
                $update['package_url'],
                'bm-admin',
                base_path('bm-admin'),
                ['src/Core/AdminServiceProvider.php', 'version.json'],
                $update['sha256'] ?? null
            );

            Cache::forget('bm_core_update_data');

            return response()->json([
                'success' => true,
                'message' => 'Cập nhật Core hệ thống thành công!'
            ]);
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['success' => false, 'message' => 'Lỗi cập nhật: ' . $e->getMessage()], 500);
        } finally {
            $lock->release();
        }
    }
}
