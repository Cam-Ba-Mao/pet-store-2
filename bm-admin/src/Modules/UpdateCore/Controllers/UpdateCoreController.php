<?php
namespace BmAdmin\Modules\UpdateCore\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use BmAdmin\Core\Services\DatabaseUpgrade;
use BmAdmin\Core\Services\PackageInstaller;
use BmAdmin\Core\Services\RecoveryMode;
use BmAdmin\Modules\UpdateCore\Classes\Admin;
use Illuminate\Http\Request;

class UpdateCoreController extends BaseController
{
    public function index()
    {
        $currentVersion = get_core_version();

        // Lấy dữ liệu cập nhật đã được Cron Job lưu trong Cache
        $updateData = Admin::getUpdateInfo();

        $backups = session('user_role') === 'administrator' ? PackageInstaller::backups() : [];

        return view('update-core::index', compact('currentVersion', 'updateData', 'backups'));
    }

    /** Nút "Kiểm tra ngay" */
    public function check(Request $request)
    {
        abort_unless($request->isMethod('post'), 405);
        abort_unless(session('user_role') === 'administrator', 403);

        return Admin::handleCronCheckUpdate()
            ? back()->with('success', 'Đã kiểm tra bản cập nhật.')
            : back()->with('error', 'Chưa kết nối được máy chủ cập nhật. Website vẫn chạy bình thường, bạn thử lại sau.');
    }

    /** Nút "Khôi phục" trong danh sách bản cũ */
    public function restore(Request $request)
    {
        abort_unless($request->isMethod('post'), 405);
        abort_unless(session('user_role') === 'administrator', 403);

        try {
            $backup = PackageInstaller::restore((string) $request->input('backup'));
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        if ($backup['kind'] === 'plugin') RecoveryMode::forget($backup['slug']);
        \Illuminate\Support\Facades\Artisan::call('view:clear');
        log_admin_action('restore ' . $backup['id']);

        return back()->with('success', "Đã đưa {$backup['name']} về bản {$backup['version']}.");
    }

    /** Nút "Thoát chế độ khôi phục" */
    public function exitRecovery(Request $request)
    {
        abort_unless($request->isMethod('post'), 405);
        abort_unless(session('user_role') === 'administrator', 403);

        RecoveryMode::exit();

        return redirect(admin_url('plugins'))->with('success', 'Đã thoát chế độ khôi phục.');
    }

    /** Nút "Nâng cấp database" hiện cho quản trị viên khi mã mới hơn database */
    public function upgradeDatabase(Request $request)
    {
        abort_unless($request->isMethod('post'), 405);
        abort_unless(session('user_role') === 'administrator', 403);

        try {
            DatabaseUpgrade::run();
        } catch (\Throwable $e) {
            report($e);
            return back()->with('error', 'Chưa nâng cấp được database. Website vẫn chạy như cũ, chi tiết lỗi nằm trong file log.');
        }

        return back()->with('success', 'Đã nâng cấp database.');
    }
}