<?php
namespace BmAdmin\Modules\Plugins\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use BmAdmin\Core\Controllers\Concerns\InstallsPackages;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Pagination\LengthAwarePaginator;

class PluginsController extends BaseController
{
    use InstallsPackages;

    protected string $packageKind = 'plugin';
    protected $serverUrl = 'https://bamaodev.com/bm-cms/plugins';
    
    protected function getAllPlugins()
    {
        // Đọc file trạng thái (mặc định là mảng rỗng)
        $statuses = get_active_plugins();

        $pluginDirs = glob(plugin_path() . '/*', GLOB_ONLYDIR);
        
        // 1. Thu thập danh sách local plugin để check update
        $localData = [];

        foreach ($pluginDirs as $index => $path) {
            $name     = basename($path);
            $jsonFile = $path . '/plugin.json';
            $info     = File::exists($jsonFile) ? json_decode(File::get($jsonFile), true) : [];
            $slug     = $info['slug'] ?? strtolower($name);
            $version  = $info['version'] ?? '1.0.0';

            $localData[$slug] = [
                'index'       => $index + 1,
                'name'        => $name,
                'title'       => $info['name'] ?? $name,
                'status'      => $statuses[$name] ?? false,
                'description' => $info['description'] ?? '',
                'version'     => $version,
                'author'      => $info['author'] ?? 'Unknown',
                // Ưu tiên author_url, nếu không có thì lấy author_uri
                'author_uri'  => $info['author_uri'] ?? '',
                'path'        => $path,
            ];
        }

        // 2. Bản cập nhật đang có (nhớ 12 giờ)
        $updates = bm_plugin_updates();

        // 3. Map dữ liệu hoàn chỉnh (Đã bổ sung author_url)
        return collect($localData)->map(function ($item, $slug) use ($updates) {
            $hasUpdate = isset($updates[$slug]);
            return (object) [
                'id'           => $item['index'],
                'name'         => $item['name'],
                'title'        => $item['title'],
                'status'       => $item['status'],
                'description'  => $item['description'] ?? '',
                'version'      => $item['version'],
                'author'       => $item['author'],
                'author_uri'   => $item['author_uri'], // <-- Bổ sung dòng này
                'has_update'   => $hasUpdate,
                'new_version'  => $hasUpdate ? $updates[$slug]['new_version'] : null,
                'package_url'  => $hasUpdate ? $updates[$slug]['package_url'] : null,
                'details_link' => route('plugin.details.local', ['plugin' => $slug]),
                'path'         => $item['path'],
            ];
        });
    }

    public function index(Request $request)
    {
        $plugins = $this->getAllPlugins();

        // Phân trang thủ công cho Collection
        $perPage = 20;
        $page = $request->get('page', 1);
        $offset = ($page - 1) * $perPage;
        $currentPageItems = $plugins->slice($offset, $perPage)->values();

        // Tạo paginator
        $paginator = new LengthAwarePaginator(
            $currentPageItems,
            $plugins->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        if ($redirect = $this->bulkAction($request)) {
            return $redirect;
        }

        \BmAdmin\Modules\Plugins\Classes\PluginsTableHook::init();

        return view('plugins::index', ['data' => $paginator]);
    }

    public function action(Request $request, $action = null, $id = null)
    {
        // Lấy action từ route parameter HOẶC từ query string (?do=upgrade)
        $action = $action ?? $request->input('do');
        $slug   = $request->input('slug');

        if (!is_plugin_slug($slug) || !File::isDirectory(plugin_path($slug))) {
            return back()->with('error', 'Plugin không tồn tại.');
        }

        $info   = get_plugin_info($slug);
        $title  = $info['name'] ?? $slug;

        switch ($action) {
            case 'toggle':
                $current = is_plugin_active($slug);
                try {
                    set_plugin_status($slug, !$current);
                } catch (\RuntimeException $e) {
                    return back()->with('error', $e->getMessage());
                }
                return back()->with(
                    'success',
                    "Plugin $title đã " . (!$current ? 'kích hoạt' : 'ngừng kích hoạt') . "."
                );

            case 'delete':
                if (is_plugin_active($slug)) {
                    return back()->with(
                        'error',
                        "Không thể xóa plugin {$title} khi đang được kích hoạt."
                    );
                }

                $dir = plugin_path($slug);

                if (File::exists($dir)) {
                    File::deleteDirectory($dir);
                }

                $plugins = get_active_plugins();
                unset($plugins[$slug]);

                update_option('active_plugins', $plugins);

                return back()->with('success', "Plugin {$title} đã bị xóa");
        }

        return back()->with('error', 'Hành động không hợp lệ.');
    }

    protected function bulkAction(Request $request = null)
    {
        if (!$request || !$request->filled('action')) {
            return null;
        }

        $ids = $request->input('ids', []);
        $action = $request->input('action');

        if (!is_array($ids) || empty($ids)) {
            return back()->with('error', 'Vui lòng chọn ít nhất một plugin.');
        }

        $plugins = $this->getAllPlugins();
        $selectedPlugins = $plugins->whereIn('id', $ids);

        if ($selectedPlugins->isEmpty()) {
            return back()->with('error', 'Không tìm thấy plugin hợp lệ.');
        }

        $activePlugins = get_active_plugins();

        switch ($action) {

            case 'active':
                $done = 0;
                $errors = [];
                foreach ($selectedPlugins as $plugin) {
                    try {
                        set_plugin_status($plugin->name, true);
                        $done++;
                    } catch (\RuntimeException $e) {
                        $errors[] = $e->getMessage();
                    }
                }

                $response = back();
                if ($done) $response->with('success', "Đã kích hoạt {$done} plugin.");
                if ($errors) $response->with('error', implode(' ', $errors));

                return $response;

            case 'deactivate':
                foreach ($selectedPlugins as $plugin) {
                    // Gọi qua hàm set_plugin_status để nó vừa đổi trạng thái, 
                    // vừa tự động bắn hook deactivate_plugin_{$slug} cho từng plugin!
                    set_plugin_status($plugin->name, false);
                }

                return back()->with(
                    'success',
                    'Đã ngừng kích hoạt ' . $selectedPlugins->count() . ' plugin.'
                );

            case 'delete':
                $hasDeleted = false;
                foreach ($selectedPlugins as $plugin) {
                    // Nếu plugin đang bật thì bỏ qua không cho xóa
                    if (is_plugin_active($plugin->name)) {
                        continue;
                    }

                    $dir = plugin_path($plugin->name);

                    if (File::exists($dir)) {
                        File::deleteDirectory($dir);
                        unset($activePlugins[$plugin->name]);
                        $hasDeleted = true;
                    }
                }

                // Chỉ cập nhật DB nếu thực sự có plugin bị xóa
                if ($hasDeleted) {
                    update_option('active_plugins', $activePlugins, 'yes');
                }

                return back()->with(
                    'success',
                    'Đã xóa ' . $selectedPlugins->count() . ' plugin.'
                );

            default:
                return back()->with('error', 'Hành động không hợp lệ.');
        }
    }

    public function localDetails($plugin)
    {
        try {
            // Lấy thông tin chi tiết từ Server bamaodev.com
            $response = Http::timeout(5)->get("{$this->serverUrl}/info.php", [
                'slug' => $plugin
            ]);

            if ($response->failed()) {
                return response()->json(['messenger' => 'thất bại', 'html' => 'Không thể kết nối đến máy chủ.']);
            }

            $info = $response->json();
            $html = view('plugins::details_partial', ['plugin' => $info])->render();

            return response()->json(['messenger' => 'success', 'html' => $html]);
        } catch (\Exception $e) {
            return response()->json(['messenger' => 'error', 'html' => 'Lỗi kết nối Server cập nhật.']);
        }
    }
}
