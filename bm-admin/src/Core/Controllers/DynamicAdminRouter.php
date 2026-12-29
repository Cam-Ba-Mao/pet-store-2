<?php
namespace BmAdmin\Core\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Routing\Controller as LaravelController;

class DynamicAdminRouter extends LaravelController
{
    public function handle(Request $request)
    {
        $module = $request->segment(2) ?? 'dashboard';

        // =========================================
        // 1. Strict Kebab-Case Module Matching
        // =========================================
        // Đường dẫn đến thư mục chứa các Modules của Admin
        $modulesPath = base_path('bm-admin/src/Modules');

        if (!is_dir($modulesPath)) {
            abort(500, "Thư mục Modules không tồn tại.");
        }

        // Lấy danh sách các thư mục module thực tế trên đĩa (ví dụ: CronJobs, Dashboard...)
        $directories = array_map('basename', glob($modulesPath . '/*', GLOB_ONLYDIR));

        $matchedDirectory = null;
        foreach ($directories as $dir) {
            // So sánh kebab-case của tên thư mục (CronJobs -> cron-jobs) với slug từ URL
            if (Str::kebab($dir) === $module) {
                $matchedDirectory = $dir;
                break;
            }
        }

        // Nếu URL không khớp chính xác kebab-case của bất kỳ thư mục nào -> 404
        if (!$matchedDirectory) {
            abort(404, "Module [$module] không tồn tại hoặc sai đường dẫn.");
        }

        // Sử dụng tên class/folder thực tế (ví dụ: CronJobs)
        $moduleClass = $matchedDirectory;

        // Bỏ qua module nằm trong danh sách loại trừ
        $excludedControllers = ['login'];
        if (in_array(strtolower($moduleClass), $excludedControllers)) {
            abort(404, "Module [$module] không được phép truy cập.");
        }

        // =========================================
        // 2. Xác định Taxonomy / Action / ID
        // =========================================
        $action = 'index';
        $id     = null;
        $taxonomy = defined('TAXONOMY') ? TAXONOMY : $module;

        // Nếu có controller theo TAXONOMY (vd: PostCategoryController)
        if ($taxonomy !== $module && class_exists("BmAdmin\\Modules\\{$moduleClass}\\Controllers\\" . $this->toControllerName($taxonomy))) {
            $action = $request->segment(4) ?? 'index';
            $id     = $request->segment(5);
        } else {
            // Nếu không có controller theo TAXONOMY thì dùng controller chính
            $action = $request->segment(3) ?? 'index';
            $id     = $request->segment(4);
        }

        // =========================================
        // 3. Xác định Controller Class
        // =========================================
        $controllerBase  = $this->toControllerName($taxonomy);
        $controllerClass = "BmAdmin\\Modules\\{$moduleClass}\\Controllers\\{$controllerBase}";

        if (!class_exists($controllerClass)) {
            // Fallback về Controller mặc định của Module (ví dụ: CronJobsController)
            $fallbackClass = "BmAdmin\\Modules\\{$moduleClass}\\Controllers\\{$moduleClass}Controller";
            
            if (class_exists($fallbackClass)) {
                $controllerClass = $fallbackClass;
            } else {
                abort(404, "Controller không tồn tại cho module [$module]");
            }
        }

        // =========================================
        // 4. Xử lý Action và ID
        // =========================================
        if ($module === 'dashboard') {
            $action = 'index';
            $id     = null;
        } elseif (is_numeric($action)) {
            $id     = $action;
            $action = 'index';
        }

        // Kiểm tra method tồn tại trong controller
        if (!$this->isCallableAction($controllerClass, $action)) {
            return abort(404, "Action [$action] không tồn tại trong [$controllerClass]");
        }

        // =========================================
        // 5. Điều hướng Action đặc biệt
        // =========================================
        if ($action === 'action') {
            $doAction = $request->query('do') ?? $request->segment(4);
            $id       = $request->query('id') ?? $request->segment(5);
            $controller = app()->make($controllerClass);
            return app()->call([$controller, 'action'], [
                'action'  => $doAction,
                'id'      => $id,
                'request' => $request,
            ]);
        }

        // =========================================
        // 6. Thực thi Call Controller
        // =========================================
        $controller = app()->make($controllerClass);
        return app()->call([$controller, $action], array_filter([
            'id'      => $id,
            'request' => $request,
        ]));
    }

    /**
     * Chỉ nhận hàm public do chính controller khai báo, không nhận hàm nội bộ hay hàm kế thừa từ Laravel
     */
    protected function isCallableAction(string $controllerClass, string $action): bool
    {
        if (str_starts_with($action, '__') || !method_exists($controllerClass, $action)) {
            return false;
        }

        $method = new \ReflectionMethod($controllerClass, $action);

        return $method->isPublic()
            && !$method->isStatic()
            && !in_array($method->getDeclaringClass()->getName(), [BaseController::class, \Illuminate\Routing\Controller::class], true);
    }

    /**
     * Chuyển chuỗi snake_case thành PascalCase + hậu tố Controller
     * Ví dụ: post_tag -> PostTagController
     */
    protected function toControllerName($name)
    {
        $parts = explode('_', $name);
        $className = '';
        foreach ($parts as $part) {
            $className .= ucfirst($part);
        }
        return $className . 'Controller';
    }
}