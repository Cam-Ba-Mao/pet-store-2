<?php
namespace BmContent\Plugins\BmRelease\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use BmContent\Plugins\BmRelease\Services\{PackageBuilder, ReleaseStore, ServerBundle};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use RuntimeException;

class ReleaseController extends BaseController
{
    public function index()
    {
        $items = [];
        foreach (PackageBuilder::sources() as $key => $source) {
            $releases = ReleaseStore::of($source['type'], $source['slug']);
            $items[$key] = $source + [
                'published' => ReleaseStore::of($source['type'], $source['slug'], 'published')[0] ?? null,
                'changed' => $releases && PackageBuilder::newest(PackageBuilder::files($source['dir'])) > max(array_column($releases, 'source_mtime')),
                'released' => (bool) $releases,
                'next' => static::nextVersion($source, (bool) $releases),
                'setting' => $source['info']['setting'] ?? ReleaseStore::legacy($source['type'], $source['slug'])['setting'] ?? '',
            ];
        }

        return view('bm-release::index', [
            'items' => $items,
            'releases' => ReleaseStore::all(),
            'pending' => ServerBundle::latest() ? ServerBundle::hash() !== ReleaseStore::exportedHash() : (bool) ReleaseStore::exportedHash(),
            'canExport' => (bool) ServerBundle::latest(),
            'server' => ServerBundle::url(),
            'isServer' => ServerBundle::isThisSite(),
        ]);
    }

    public function build(Request $request)
    {
        $request->validate([
            'source' => 'required|string',
            'version' => ['required', 'regex:/^(0|[1-9]\d*)\.(0|[1-9]\d*)\.(0|[1-9]\d*)$/D'],
            'changelog' => 'required|string|max:10000',
            'release_date' => 'required|date_format:Y-m-d',
            'requires_php' => ['nullable', 'regex:/^\d+\.\d+(\.\d+)?$/D'],
            'setting' => 'nullable|string|max:20000',
            'requires_core' => ['nullable', 'regex:/^\d+\.\d+\.\d+$/D'],
        ], [
            'version.*' => 'Phiên bản phải có dạng 1.2.3.',
            'changelog.*' => 'Hãy ghi ít nhất một thay đổi.',
            'release_date.*' => 'Ngày phát hành không hợp lệ.',
            'requires_php.*' => 'Phiên bản PHP tối thiểu phải có dạng 8.2 hoặc 8.2.0.',
            'setting.*' => 'Hướng dẫn quá dài.',
            'requires_core.*' => 'Phiên bản core tối thiểu phải có dạng 1.2.3.',
        ]);

        $source = PackageBuilder::sources()[$request->input('source')] ?? null;
        abort_unless($source, 404);
        @set_time_limit(300);

        return $this->attempt(function () use ($request, $source) {
            $release = PackageBuilder::build($source, [
                'version' => $request->input('version'),
                'changelog' => array_values(array_filter(array_map(
                    fn ($line) => trim(preg_replace('/^\s*[-*•]\s+/u', '', $line)),
                    preg_split('/\R/', $request->input('changelog'))
                ), 'strlen')),
                'release_date' => date('d/m/Y', strtotime($request->input('release_date'))),
                'requires_php' => $request->input('requires_php'),
                'requires_core' => $request->input('requires_core'),
                'setting' => trim((string) $request->input('setting')),
                'with_sources' => $request->boolean('with_sources'),
            ]);
            log_admin_action("release build {$release['slug']} {$release['version']}");

            return "Đã đóng gói {$release['name']} {$release['version']} thành bản nháp. Tải về thử, rồi bấm Phát hành.";
        });
    }

    public function publish(string $id)
    {
        return $this->setStatus($id, 'draft', 'published', ServerBundle::isThisSite()
            ? 'Đã phát hành %s. Website khác sẽ thấy bản này ở lần kiểm tra tới.'
            : 'Đã phát hành %s trên website này. Website khác chỉ thấy khi bản này có trên máy chủ cập nhật.');
    }

    public function withdraw(string $id)
    {
        return $this->setStatus($id, 'published', 'draft', ServerBundle::isThisSite()
            ? 'Đã ngừng phát hành %s. Website khác không nhận bản này nữa.'
            : 'Đã ngừng phát hành %s trên website này. Máy chủ cập nhật vẫn giữ như cũ.');
    }

    public function delete(string $id)
    {
        return $this->attempt(function () use ($id) {
            $removed = null;
            ReleaseStore::change(function ($data) use ($id, &$removed) {
                $removed = $data['releases'][$id] ?? null;
                if (!$removed || $removed['status'] !== 'draft') throw new RuntimeException('Chỉ xóa được bản nháp.');
                unset($data['releases'][$id]);
                return $data;
            });
            File::delete(ReleaseStore::path('packages/' . $removed['package']));
            if (!empty($removed['image'])) File::delete(ReleaseStore::path('images/' . $removed['image']));
            log_admin_action("release delete {$removed['slug']} {$removed['version']}");

            return "Đã xóa bản nháp {$removed['name']} {$removed['version']}.";
        });
    }

    public function download(string $id)
    {
        $release = ReleaseStore::find($id);
        abort_unless($release && is_file(ReleaseStore::path('packages/' . $release['package'])), 404);

        return response()->download(ReleaseStore::path('packages/' . $release['package']), "{$release['slug']}-{$release['version']}.zip");
    }

    public function export()
    {
        @set_time_limit(300);
        try {
            $path = ServerBundle::export();
        } catch (RuntimeException $e) {
            return $this->back()->with('error', $e->getMessage());
        }
        log_admin_action('release export');

        return response()->download($path, 'bm-cms-' . date('Ymd-His') . '.zip')->deleteFileAfterSend();
    }

    public function check()
    {
        return $this->attempt(function () {
            try {
                $problems = ServerBundle::check();
            } catch (\Illuminate\Http\Client\ConnectionException $e) {
                throw new RuntimeException('Không kết nối được tới máy chủ cập nhật.');
            }
            if ($problems) throw new RuntimeException('Máy chủ chưa khớp. ' . implode('. ', $problems) . '.');

            return 'Máy chủ đang trả đúng các bản đã phát hành ở đây.';
        });
    }

    protected function setStatus(string $id, string $from, string $to, string $message)
    {
        return $this->attempt(function () use ($id, $from, $to, $message) {
            $release = null;
            ReleaseStore::change(function ($data) use ($id, $from, $to, &$release) {
                $release = $data['releases'][$id] ?? null;
                if (!$release || $release['status'] !== $from) throw new RuntimeException('Bản này đã đổi trạng thái. Hãy tải lại trang.');

                if ($to === 'published') {
                    foreach ($data['releases'] as $other) {
                        if ($other['type'] === $release['type'] && $other['slug'] === $release['slug'] && $other['status'] === 'published'
                            && version_compare($other['version'], $release['version'], '>')) {
                            throw new RuntimeException("Bản {$other['version']} mới hơn đang được phát hành, nên website sẽ không nhận bản {$release['version']}.");
                        }
                    }
                }

                $data['releases'][$id]['status'] = $to;
                return $data;
            });
            log_admin_action("release {$to} {$release['slug']} {$release['version']}");

            return sprintf($message, "{$release['name']} {$release['version']}");
        });
    }

    protected function attempt(callable $callback)
    {
        try {
            return $this->back()->with('success', $callback());
        } catch (RuntimeException $e) {
            return $this->back()->with('error', $e->getMessage())->withInput();
        }
    }

    protected function back()
    {
        return redirect(admin_url('bm-release'));
    }

    /** Chưa từng công bố thì giữ số hiện tại, còn lại phải lớn hơn bản website khác đang có */
    protected static function nextVersion(array $source, bool $released): string
    {
        $version = $source['version'];
        $legacy = ReleaseStore::legacy($source['type'], $source['slug'])['version'] ?? null;
        if (!$released && !$legacy) return $version;
        if ($legacy && version_compare($legacy, $version, '>')) $version = $legacy;

        $parts = array_pad(array_map('intval', explode('.', $version)), 3, 0);

        return "{$parts[0]}.{$parts[1]}." . ($parts[2] + 1);
    }
}
