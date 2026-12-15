<?php
namespace BmAdmin\Modules\Plugins\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Pagination\LengthAwarePaginator;

class PluginsController extends BaseController
{
    protected $serverUrl = 'https://bamaodev.com/bm-cms/plugins';
    
    protected function getAllPlugins()
    {
        // Đọc file trạng thái (mặc định là mảng rỗng)
        $statuses = get_active_plugins();

        $pluginDirs = glob(plugin_path() . '/*', GLOB_ONLYDIR);
        
        // 1. Thu thập danh sách local plugin để check update
        $installedPlugins = [];
        $localData = [];

        foreach ($pluginDirs as $index => $path) {
            $name     = basename($path);
            $jsonFile = $path . '/plugin.json';
            $info     = File::exists($jsonFile) ? json_decode(File::get($jsonFile), true) : [];
            $slug     = $info['slug'] ?? strtolower($name);
            $version  = $info['version'] ?? '1.0.0';

            $installedPlugins[$slug] = $version;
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

        // 2. Gọi Server bamaodev.com kiểm tra Update
        $updates = [];
        try {
            $response = Http::timeout(3)->post("{$this->serverUrl}/check-update.php", [
                'plugins' => $installedPlugins
            ]);
            if ($response->successful()) {
                $updates = $response->json('updates') ?? [];
            }
        } catch (\Exception $e) {
            // Trường hợp Server ngắt kết nối
        }

        // dd([
        //     'sent_to_server' => $installedPlugins, 
        //     'received_from_server' => $updates
        // ]);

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
        $info   = get_plugin_info($slug);
        $title  = $info['name'] ?? $slug;

        switch ($action) {
            case 'toggle':
                $current = is_plugin_active($slug);
                set_plugin_status($slug, !$current);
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

            // BỔ SUNG CASE UPGRADE VÀO ĐÂY:
            case 'upgrade':
                return $this->upgrade($request);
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
                foreach ($selectedPlugins as $plugin) {
                    // Thay vì gán mảng, hãy gọi qua hàm set_plugin_status
                    set_plugin_status($plugin->name, true);
                }

                return back()->with(
                    'success',
                    'Đã kích hoạt ' . $selectedPlugins->count() . ' plugin.'
                );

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

    // TÍNH NĂNG CẬP NHẬT PLUGIN TỰ ĐỘNG
    public function upgrade(Request $request)
    {
        $slug = $request->input('slug');
        $packageUrl = urldecode($request->input('package_url')); // Giải mã URL mã hóa (%253A -> :)

        if (!$slug || !$packageUrl) {
            return back()->with('error', 'Thao tác không hợp lệ.');
        }

        try {
            // 1. Tải file ZIP về thư mục tạm
            $tempZipPath = storage_path("app/temp_{$slug}.zip");
            $response = Http::timeout(60)->get($packageUrl);

            if ($response->failed()) {
                return back()->with('error', 'Không thể tải gói cập nhật từ server.');
            }

            File::put($tempZipPath, $response->body());

            // 2. Giải nén đè lên thư mục plugins
            $zip = new \ZipArchive();
            if ($zip->open($tempZipPath) === TRUE) {
                $zip->extractTo(plugin_path());
                $zip->close();

                // Xóa file ZIP tạm
                File::delete($tempZipPath);

                // DỌN DẸP FILE RÁC CỦA MACOS (Nếu có)
                $macOSDir = plugin_path('__MACOSX');
                if (File::exists($macOSDir)) {
                    File::deleteDirectory($macOSDir);
                }

                // Xóa các file ẩn `._*` trong thư mục plugin vừa cập nhật
                $targetPluginPath = plugin_path($slug);
                if (File::exists($targetPluginPath)) {
                    $junkFiles = File::glob($targetPluginPath . '/._*');
                    foreach ($junkFiles as $file) {
                        File::delete($file);
                    }
                }

                return back()->with('success', "Plugin {$slug} đã được cập nhật thành công!");
            }

            return back()->with('error', 'Không thể giải nén file cập nhật.');

        } catch (\Exception $e) {
            return back()->with('error', 'Lỗi khi cập nhật plugin: ' . $e->getMessage());
        }
    }
}
