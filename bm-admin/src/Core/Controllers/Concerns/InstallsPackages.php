<?php
namespace BmAdmin\Core\Controllers\Concerns;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Services\PackageInstaller;
use Illuminate\Http\Request;

/** Cài plugin hoặc giao diện từ file ZIP tải lên. Controller đặt $packageKind là 'plugin' hoặc 'theme' */
trait InstallsPackages
{
    public function upload(Request $request)
    {
        abort_unless($request->isMethod('post'), 405);
        // Cài mã mới là toàn quyền trên website, nên không giao cho vai trò khác qua bảng phân quyền
        abort_unless(session('user_role') === 'administrator', 403);

        $back = redirect(admin_url($this->packageKind . 's'));
        $file = $request->file('package');

        if (!$file || !$file->isValid()) {
            return $back->with('error', 'Chưa nhận được file. File có thể lớn hơn dung lượng máy chủ cho phép.');
        }

        try {
            $result = PackageInstaller::install($file->getRealPath(), $file->getClientOriginalName(), $this->packageKind, $request->boolean('overwrite'));
        } catch (\RuntimeException $e) {
            return $back->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);
            return $back->with('error', 'Không cài được gói này. Chi tiết lỗi nằm trong file log.');
        }

        log_admin_action('install ' . $result['slug']);

        return $back->with('success', $result['replaced']
            ? "Đã thay {$result['name']} {$result['old_version']} bằng bản {$result['version']}."
            : "Đã cài {$result['name']} {$result['version']}. Bấm Kích hoạt để dùng.");
    }
}
