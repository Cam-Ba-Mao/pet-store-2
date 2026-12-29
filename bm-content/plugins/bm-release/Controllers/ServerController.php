<?php
namespace BmContent\Plugins\BmRelease\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmContent\Plugins\BmRelease\Services\{ReleaseStore, ServerBundle};
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/** Máy chủ cập nhật, ai cũng gọi được. Chỉ đọc, và chỉ đưa ra bản đã phát hành */
class ServerController extends Controller
{
    public function __construct()
    {
        require_once dirname(__DIR__) . '/server/common.php';
    }

    public function core(Request $request)
    {
        return $this->reply(bm_cms_core(ServerBundle::catalog(), $request->all()));
    }

    public function updates(Request $request)
    {
        return $this->reply(bm_cms_updates(ServerBundle::catalog(), $request->all()));
    }

    public function info(Request $request)
    {
        $slug = $request->query('slug');
        $info = bm_cms_info(ServerBundle::catalog(), $slug) ?? (is_string($slug) ? ServerBundle::legacyInfo($slug) : null);

        return $this->reply($info ?? ['message' => 'Không có plugin này.'], $info ? 200 : 404);
    }

    public function package(string $file)
    {
        foreach (ReleaseStore::all() as $release) {
            if ($release['package'] === $file && $release['status'] === 'published' && is_file(ReleaseStore::path("packages/{$file}"))) {
                return response()->file(ReleaseStore::path("packages/{$file}"), ['Content-Type' => 'application/zip']);
            }
        }
        abort(404);
    }

    public function image(string $file)
    {
        foreach (ReleaseStore::all() as $release) {
            if (($release['image'] ?? null) === $file && $release['status'] === 'published' && is_file(ReleaseStore::path("images/{$file}"))) {
                return $this->png(ReleaseStore::path("images/{$file}"));
            }
        }

        $banner = ServerBundle::legacyBanner(basename($file, '.png'));
        abort_unless($banner, 404);

        return $this->png($banner);
    }

    protected function png(string $path)
    {
        return response()->file($path, ['Content-Type' => 'image/png', 'Cache-Control' => 'public, max-age=604800']);
    }

    protected function reply(array $data, int $status = 200)
    {
        return response()->json($data, $status, ['Cache-Control' => 'no-store'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
