<?php
namespace BmAdmin\Core;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Cache;
use BmAdmin\Modules\Options\Models\SmtpModel;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class AdminServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->loadSystemHelper();
    }

    public function boot()
    {
        // Load Core helpers trước
        $this->loadCoreHelpers();

        // Load Services
        $this->loadServices();

        // Tải ngôn ngữ Admin Core (phân theo locale vi, en)
        $this->loadTranslationsFrom(base_path('bm-admin/src/Core/lang'), 'admin');

        // Load view admin
        $this->loadViewsFrom(base_path('bm-admin/src/Core/views'), 'admin');       

        // Đưa phần Admin modules và Plugin vào bên trong booted để tránh lỗi kết nối DB sớm khi request dồn dập
        $this->app->booted(function () {
            try {
                // Cấu hình SMTP an toàn với try-catch
                if (Schema::hasTable('bm_smtp')) {
                    $smtp = Cache::remember('bm_smtp_config', 86400, function () {
                        return SmtpModel::first();
                    });

                    if ($smtp) {
                        Config::set('mail.mailers.smtp', [
                            'transport'  => $smtp->protocol,
                            'host'       => $smtp->smtp_host,
                            'port'       => $smtp->smtp_port,
                            'encryption' => $smtp->encryption,
                            'username'   => $smtp->smtp_user,
                            'password'   => $smtp->smtp_pass,
                        ]);

                        Config::set('mail.default', 'smtp');
                        Config::set('mail.from.address', $smtp->smtp_user);
                        Config::set('mail.from.name', $smtp->smtp_name);
                    }
                }
            } catch (\Exception $e) {
                // Bỏ qua lỗi kết nối chớp nhoáng khi request quá nhanh để không bị crash trang
            }

            $adminRoutes = base_path('bm-admin/src/Core/routes/routes_admin.php');
            if (file_exists($adminRoutes)) {
                $this->loadRoutesFrom($adminRoutes);
            }

            if(request()->is('bm-admin') || request()->is('bm-admin/*') || request()->is('bm-login') || request()->is('bm-login/*') || request()->is('bm-ajax')) {
                config(['is_admin' => true]);
                $this->definePageConstants();
            }

            \BmAdmin\Core\Classes\AdminHook::init();

            if (defined('TAXONOMY') && in_array(TAXONOMY, ['post', 'page'], true)) {
                \BmAdmin\Core\Classes\PostHook::init();
            }
        });

        // Console commands
        if ($this->app->runningInConsole()) {
            foreach (glob(base_path('bm-admin/src/Core/Console/Commands/*.php')) as $file) {
                $class = 'BmAdmin\\Core\\Console\\Commands\\' . basename($file, '.php');
                if (class_exists($class)) {
                    $this->commands([$class]);
                }
            }
        }

        try {
            $this->loadModuleProviders(base_path('bm-admin/src/Modules'), 'Modules');
            $this->loadPluginProviders();
        } catch (\Exception $e) {
            // Đảm bảo không bị văng lỗi chết request khi gọi dồn dập
        }

        $providerClient = "BmAdmin\\Client\\ClientServiceProvider";

        if (class_exists($providerClient)) {
            $this->app->register($providerClient);
        }
    }

    // ===== Helper & Service Loader =====
    protected function loadSystemHelper()
    {
        $systemHelper = base_path('bm-admin/src/Core/Helpers/system_helper.php');
        if (file_exists($systemHelper)) {
            require_once $systemHelper;
        }
    }

    protected function loadPluginProviders()
    {
        $pluginPath = plugin_path();
        if (!is_dir($pluginPath)) return;

        $statuses = get_active_plugins();

        foreach (scandir($pluginPath) as $dir) {
            if ($dir[0] === '.') continue;

            $pluginDir = $pluginPath . '/' . $dir;
            if (!is_dir($pluginDir)) continue;

            // slug: bm-optimize
            $slug = $dir;

            // namespace: BmOptimize
            $pluginName = Str::studly($slug);

            if (!($statuses[$slug] ?? false)) continue;

            $providerFile = "$pluginDir/PluginServiceProvider.php";
            if (!file_exists($providerFile)) continue;

            require_once $providerFile;

            $class = "BmContent\\Plugins\\{$pluginName}\\PluginServiceProvider";

            if (class_exists($class)) {
                $this->app->register($class);
            }
        }
    }
    
    protected function loadModuleProviders($path, $namespace)
    {
        if (!is_dir($path)) {
            return;
        }

        foreach (scandir($path) as $dir) {
            if ($dir === '.' || $dir === '..') {
                continue;
            }

            $provider = "BmAdmin\\" . $namespace . "\\" . $dir . "\\" . $dir . "ServiceProvider";

            if (class_exists($provider)) {
                $this->app->register($provider);
            }
        }
    }

    protected function loadServices()
    {
        $servicesPath = base_path('bm-admin/src/Core/Services');
        foreach (glob($servicesPath.'/*.php') as $file) {
            $className = 'BmAdmin\\Core\\Services\\'.basename($file, '.php');
            if (class_exists($className)) {
                $this->app->singleton($className, fn($app) => new $className());
            }
        }
    }

    protected function loadCoreHelpers()
    {
        $systemHelper = base_path('bm-admin/src/Core/Helpers/system_helper.php');

        // 1. Lấy tất cả file .php trong thư mục Core/Helpers
        $helpers = glob(base_path('bm-admin/src/Core/Helpers/*.php'));

        if ($helpers) {
            // 2. Sắp xếp danh sách file theo thứ tự alphabet
            sort($helpers, SORT_STRING);

            // 3. Loop và require tất cả file (loại trừ system_helper.php vì đã được load ở register)
            foreach ($helpers as $helper) {
                if ($helper !== $systemHelper) {
                    require_once $helper;
                }
            }
        }
    }

    /**
     * Trang con do plugin cung cấp, vd: product/category => plugins/woocommerce/Controllers/ProductCategoryController.php
     * Tìm theo file vì lúc này plugin chưa được nạp.
     */
    protected function isPluginSubModule(string $module, string $subModule): bool
    {
        if (!preg_match('/^[\w-]+$/', $module . $subModule)) {
            return false;
        }

        $controller = \Illuminate\Support\Str::studly($module) . \Illuminate\Support\Str::studly($subModule) . 'Controller.php';

        return (bool) glob(base_path('bm-content/plugins/*/Controllers/' . $controller));
    }

    protected function definePageConstants()
    {
        if (request()->is('bm-login') || request()->is('bm-login/*')) {
            defined('PAGENOW')   or define('PAGENOW', 'login');
            defined('TYPENOW')   or define('TYPENOW', 'index');
            defined('TAXONOMY')  or define('TAXONOMY', 'login');
            defined('LINK_URL')  or define('LINK_URL', request()->fullUrl());
            defined('SCREEN_ID') or define('SCREEN_ID', 'login');
            defined('PAGE_ID')   or define('PAGE_ID', null);
            return;
        }

        $parentModule = null;
        $subModule    = null;
        $action       = 'index';
        $id           = null;

        // XỬ LÝ KHÁC BIỆT CHO BM-AJAX
        if (request()->is('bm-ajax')) {
            // Ưu tiên lấy context từ AJAX data truyền lên (nếu có), fallback về 'ajax'
            $parentModule = request()->input('pagenow') 
                ?? request()->input('taxonomy') 
                ?? request()->input('screen_id') 
                ?? 'bm-ajax';
                
            $action = request()->input('action', 'index');
        } else {
            // XỬ LÝ CHO TRANG ADMIN BÌNH THƯỜNG
            $segment2 = request()->segment(2); // parentModule
            $segment3 = request()->segment(3); // subModule / action / id
            $segment4 = request()->segment(4); // action / id
            $segment5 = request()->segment(5); // id

            if (!$segment2 && request()->is('bm-admin')) {
                $segment2 = 'dashboard';
            }

            $parentModule = $segment2 ?? 'dashboard';

            if ($segment3) {
                if (is_numeric($segment3)) {
                    // Case: /bm-admin/post/18
                    $id = $segment3;
                } else {
                    // Kiểm tra xem $segment3 có phải là Submodule có Controller riêng hay không
                    // Ví dụ: BmAdmin\Modules\Post\Controllers\PostCategoryController
                    $possibleSubController = "BmAdmin\\Modules\\" . \Illuminate\Support\Str::studly($parentModule) 
                        . "\\Controllers\\" . \Illuminate\Support\Str::studly($parentModule) . \Illuminate\Support\Str::studly($segment3) . 'Controller';

                    if (class_exists($possibleSubController) || $this->isPluginSubModule($parentModule, $segment3)) {
                        // $segment3 chính là SubModule (ví dụ: category, tag)
                        $subModule = $segment3;

                        if ($segment4) {
                            if (is_numeric($segment4)) {
                                // Case: /bm-admin/post/category/18
                                $id = $segment4;
                            } elseif ($segment5 && is_numeric($segment5)) {
                                // Case: /bm-admin/post/category/edit/18
                                $action = $segment4;
                                $id     = $segment5;
                            } else {
                                // Case: /bm-admin/post/category/create
                                $action = $segment4;
                            }
                        }
                    } else {
                        // $segment3 KHÔNG phải SubModule -> Nó là Action hoặc ID
                        if ($segment4 && is_numeric($segment4)) {
                            // Case: /bm-admin/post/edit/18
                            $action = $segment3;
                            $id     = $segment4;
                        } else {
                            // Case: /bm-admin/post/create
                            $action = $segment3;
                        }
                    }
                }
            }
        }

        // 1. Xác định TAXONOMY chuẩn
        $taxonomy = $parentModule;
        if ($subModule) {
            $taxonomy = $parentModule . '_' . $subModule;
        }

        // 2. Xác định SCREEN_ID
        $screenId = $taxonomy;
        if ($action && $action !== 'index') {
            $screenId .= '_' . $action;
        }

        // 3. Xử lý LINK_URL
        $linkUrl = request()->fullUrl();

        // Định nghĩa Constants
        defined('PAGENOW')   or define('PAGENOW', $parentModule);
        defined('TYPENOW')   or define('TYPENOW', $action);
        defined('TAXONOMY')  or define('TAXONOMY', $taxonomy);
        defined('LINK_URL')  or define('LINK_URL', $linkUrl);
        defined('SCREEN_ID') or define('SCREEN_ID', $screenId);
        defined('PAGE_ID')   or define('PAGE_ID', $id);

        // dump([
        //     'PAGENOW'   => PAGENOW,
        //     'TYPENOW'   => TYPENOW,
        //     'TAXONOMY'  => TAXONOMY,
        //     'LINK_URL'  => LINK_URL,
        //     'SCREEN_ID' => SCREEN_ID,
        //     'PAGE_ID'   => PAGE_ID,
        // ]);
    }
}