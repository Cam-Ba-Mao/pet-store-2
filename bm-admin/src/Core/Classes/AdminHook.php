<?php 
namespace BmAdmin\Core\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use BmAdmin\Core\Services\BmAuth;

class AdminHook {
    
    /**
     * Khởi tạo toàn bộ các Hook, Filter và Action cho Admin.
     */
    public static function init() {            
        // Menu & Tiêu đề
        add_filter('admin_menu', [self::class, 'register_admin_menu'], 99);   
        add_filter('bm_admin_title_tag', [self::class, 'handle_title_tag']);   
        
        // Admin Bar & Thông báo
        add_action('bm_admin_bar', [self::class, 'handle_admin_bar']);   
        add_action('bm_ajax_admin_notice', [self::class, 'handle_ajax_admin_notice']);  

        // Cấu hình khác
        add_filter('menu_locations', [self::class, 'register_menu_locations']);
        add_filter('admin_folder_upload', [self::class, 'handle_admin_folder_upload'], 10, 2);

        // Khóa bài viết (Locking) & AJAX Actions
        add_action('bm_ajax_keep-locking', [self::class, 'handle_keep_locking']);
        add_action('bm_ajax_check-lock', [self::class, 'handle_check_lock']);
        add_action('bm_ajax_unlock', [self::class, 'handle_unlock']);
        \BmAdmin\Core\Services\Revisions::init();
    }

    public static function handle_keep_locking($request) {
        $module = $request->input('module');
        $moduleId = $request->input('module_id');
        $userId = session('user_id');

        if (!BmAuth::check()) {
            return response()->json(['success' => false, 'message' => 'Not logged in'], 401);
        }

        $metaFunctions = [
            'post'    => ['get' => 'get_post_meta',    'update' => 'update_post_meta'],
            'page'    => ['get' => 'get_page_meta',    'update' => 'update_page_meta'],
            'product' => ['get' => 'get_product_meta', 'update' => 'update_product_meta'],
        ];

        if (!isset($metaFunctions[$module])) {
            return response()->json(['success' => false, 'message' => 'Invalid module'], 400);
        }

        // Chỉ người sửa được nội dung này mới được giữ khóa
        $user = BmAuth::user();
        $model = \BmAdmin\Core\Services\Revisions::MODELS[$module] ?? null;
        $allowed = user_can($module, 'edit', $user->role->role_key ?? $user->role_key);
        if ($allowed && $model) {
            $item = $model::find($moduleId);
            $allowed = $item && \BmAdmin\Core\Services\PostPolicy::canEdit($module, $item);
        }
        if (!$allowed) {
            return response()->json(['success' => false, 'message' => 'Bạn không có quyền sửa nội dung này.'], 403);
        }

        $updateMeta = $metaFunctions[$module]['update'];

        // Bỏ qua bước check chặn $lockUserId ở đây để cho phép ghi đè (chiếm quyền) trực tiếp,
        // hoặc hệ thống tự động làm mới (keep alive) thời gian lock cho chính user đang thao tác.
        $updateMeta($moduleId, '_edit_lock', time() . ':' . $userId);

        return response()->json(['success' => true]);
    }

    public static function handle_check_lock($request) {
        $module = $request->input('module');
        $moduleId = $request->input('module_id');
        $userId = session('user_id');
        $lockDuration = 150;

        $metaFunctions = [
            'post'    => 'get_post_meta',
            'page'    => 'get_page_meta',
            'product' => 'get_product_meta',
        ];

        if (isset($metaFunctions[$module])) {
            $getMeta = $metaFunctions[$module];
            $lock = $getMeta($moduleId, '_edit_lock', true);
            
            if ($lock) {
                [$timestamp, $lockUserId] = explode(':', $lock);

                // Nếu người giữ lock khác với người hiện tại VÀ lock chưa hết hạn
                if ($lockUserId != $userId && (time() - (int)$timestamp < $lockDuration)) {
                    $lockingUser = \BmAdmin\Modules\User\Models\BmUser::find($lockUserId);
                    return response()->json([
                        'locked'            => true,
                        'locked_by'         => $lockingUser->display_name ?? 'Người khác',
                        'locked_by_user_id' => (int) $lockUserId,
                        'locked_at'         => (int) $timestamp,
                    ]);
                }
            }
        }

        return response()->json(['locked' => false]);
    }

    public static function handle_unlock($request) {
        $module = $request->input('module');
        $moduleId = $request->input('module_id');
        $userId = session('user_id');

        if (!BmAuth::check()) {
            return response()->json(['success' => false, 'message' => 'Not logged in'], 401);
        }

        // Chỉ cho phép gỡ lock nếu chính user đó đang nắm giữ lock
        $metaFunctions = [
            'post'    => ['get' => 'get_post_meta',    'delete' => 'delete_post_meta'],
            'page'    => ['get' => 'get_page_meta',    'delete' => 'delete_page_meta'],
            'product' => ['get' => 'get_product_meta', 'delete' => 'delete_product_meta'],
        ];

        if (isset($metaFunctions[$module])) {
            $getMeta = $metaFunctions[$module]['get'];
            $deleteMeta = $metaFunctions[$module]['delete'];

            $lock = $getMeta($moduleId, '_edit_lock', true);
            if ($lock) {
                [$timestamp, $lockUserId] = explode(':', $lock);
                if ($lockUserId == $userId) {
                    $deleteMeta($moduleId, '_edit_lock');
                }
            }
        }
        
        return response()->json(['success' => true]);
    }

    /**
     * Ánh xạ route sang module và action.
     */
    public static function routeToModuleAction($route) {
        $map = [
            'post/category'  => ['post_category', 'index'],
            'post/tag'       => ['post_tag', 'index'],
            'product/category'   => ['product_category', 'index'],
            'product/attributes' => ['product_attributes', 'index'],
            'email-template' => ['email_template', 'index'],
            'payment-method' => ['payment-method', 'index'],
        ];

        if (isset($map[$route])) {
            return $map[$route];
        }

        if (str_contains($route, '/')) {
            [$module, $action] = explode('/', $route, 2);
            return [$module, $action];
        }

        return [$route, 'index'];
    }

    public static function register_admin_menu($menus) {
        $excludedModules = ['/', 'otp'];

        $menus = array_values(array_filter($menus, function ($menu) use ($excludedModules) {
            if (!$menu || !isset($menu->route)) return false;
            if (session('user_role') === 'administrator') {
                return true;
            }

            $module = $menu->route;

            if (in_array($module, $excludedModules)) return true;

            if (!empty($menu->children)) {
                $menu->children = array_values(array_filter($menu->children, function ($child) use ($excludedModules) {
                    $route = $child->route;
                    if (in_array($route, $excludedModules)) return true;

                    [$module, $action] = self::routeToModuleAction($route);
                    return user_can($module, $action);
                }));
            }

            return user_can($module, 'index') || !empty($menu->children);
        }));

        if (session('user_role') !== 'administrator') {
            $menus[] = (object)[
                'title'      => 'Hồ sơ',
                'title_en'   => 'Profile',
                'route'      => 'profile',
                'icon'       => 'fa-solid fa-user',
                'children'   => [],
            ];
        }

        return $menus;
    }

    public static function handle_admin_bar() {
        if (defined('TYPENOW') && TYPENOW === 'edit' && defined('TAXONOMY') && defined('PAGENOW')) {
            $allowed_modules = ['post', 'page', 'product'];
            
            if (!in_array(TAXONOMY, $allowed_modules)) return;

            $id = defined('PAGE_ID') ? PAGE_ID : request()->segment(4);
            if (!$id || !is_numeric($id)) return;

            $modulePascal = Str::studly(PAGENOW);
            $modelClass = "BmAdmin\\Modules\\{$modulePascal}\\Models\\{$modulePascal}Model";
            
            if (!class_exists($modelClass)) return;
            
            $query = $modelClass::query();
            if (method_exists($modelClass, 'categories')) {
                $query->with('categories');
            }
            if (PAGENOW === 'post' && method_exists($modelClass, 'tags')) {
                $query->with('tags');
            }

            $object = $query->find($id);
            if (!$object) return;

            if (function_exists('get_translation')) {
                $tr = get_translation($object->id, PAGENOW);
                if ($tr && !empty($tr->lang)) {
                    $object->lang = $tr->lang; 
                }
            }

            if (function_exists('get_permalink')) {
                $pageSlug = get_permalink($object, PAGENOW);
            } else {
                $pageSlug = url($object->slug ?? '');
            }

            if (function_exists('apply_filters')) {
                $pageSlug = (string) apply_filters(TAXONOMY . '_permalink', $pageSlug, $object);
            }
            
            $structure = function_exists('get_option') ? get_option('permalink_structure', '/%postname%/') : '/%postname%/';
            $shouldHaveTrailingSlash = str_ends_with(rtrim($structure, ' '), '/');

            if ($object->status !== 'publish') {
                if (!str_contains($pageSlug, '?preview=')) {
                    $pageSlug = rtrim($pageSlug, '/') . '?preview=true';
                }
            } else {
                if (!str_contains($pageSlug, '?') && !str_contains($pageSlug, '#')) {
                    if ($shouldHaveTrailingSlash) {
                        $pageSlug = rtrim($pageSlug, '/') . '/';
                    } else {
                        $pageSlug = rtrim($pageSlug, '/');
                    }
                }
            }

            $titleText = match(TAXONOMY) {
                'page'    => 'Trang',
                'product' => 'Sản Phẩm',
                default   => 'Bài Viết',
            };

            echo '<li>
                    <a href="' . $pageSlug . '" target="_blank">
                        <span class="title">Xem ' . $titleText . '</span>
                    </a>
                </li>';
        }
    }

    public static function handle_title_tag($title_tag) {
        return $title_tag . ' ‹ ' . get_option('blogname') . ' — ' . 'BmDev';
    }

    public static function handle_ajax_admin_notice($request) { 
        session_write_close();
        
        $userId = session('user_id');
        if (!$userId) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $hooks = [];

        $pendingCommentCount = cache()->remember('pending_comments_count', 2, function() {
            return DB::table('bm_comments')->where('status', 'pending')->count();
        });

        $hooks[] = [
            'hook'   => 'comment',
            'notice' => ($pendingCommentCount > 0) ? '<small class="bm-badge">'.$pendingCommentCount.'</small>' : '',
            'count'  => $pendingCommentCount
        ];

        if (function_exists('apply_filters')) {
            $hooks = apply_filters('bm_admin_notice_stream_hooks', $hooks, $userId);
        }

        $count = 0;
        if (is_array($hooks)) {
            foreach ($hooks as $hookItem) {
                $count += isset($hookItem['count']) ? (int)$hookItem['count'] : 0;
            }
        }

        $html = ($count > 0) 
            ? "{$count} thông báo mới ‹ " . get_option('blogname') . ' — ' . 'BM CMS'
            : '';

        return response()->json([
            'hooks'  => $hooks,
            'notice' => $html,
            'num'    => $count,
        ]);
    }

    public static function register_menu_locations() {
        return [
            'header'        => 'Menu Header',
            'menu-footer-1' => 'Menu Footer 1',
            'menu-footer-2' => 'Menu Footer 2',
            'menu-footer-3' => 'Menu Footer 3',
        ];
    }

    public static function handle_admin_folder_upload($folderUpload, $module) {
        if (in_array($module, ['product', 'menu', 'theme', 'options', 'polylang'])) {
            $folderUpload = 'none';
        } 
        return $folderUpload;
    }
}