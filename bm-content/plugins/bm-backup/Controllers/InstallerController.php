<?php
namespace BmContent\Plugins\BmBackup\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmContent\Plugins\BmBackup\Services\SitePackage;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;

class InstallerController extends Controller
{
    public function index()
    {
        return view('bm-backup::installer', [
            'packages' => SitePackage::all(),
            'folders' => SitePackage::otherFolders(),
        ]);
    }

    public function create(Request $request)
    {
        $request->validate(['name' => 'required|string|max:100', 'folders' => 'array', 'folders.*' => 'string'], ['name.*' => 'Hãy nhập tên website, tối đa 100 ký tự.']);

        try {
            $state = SitePackage::create(trim($request->input('name')), $request->input('folders', []));
        } catch (\Throwable $e) {
            return $this->failed($e);
        }

        return response()->json(['id' => $state['id']]);
    }

    public function step(string $id)
    {
        abort_unless(SitePackage::find($id), 404);

        try {
            return response()->json(SitePackage::progress(SitePackage::step($id)));
        } catch (\Throwable $e) {
            return $this->failed($e);
        }
    }

    public function zip(string $id)
    {
        $state = $this->finished($id);
        abort_unless(is_file(SitePackage::zipPath($state)), 404);

        return response()->download(SitePackage::zipPath($state), $state['zip'], ['Content-Type' => 'application/zip']);
    }

    public function installer(string $id)
    {
        $state = $this->finished($id);

        return response()->streamDownload(fn () => print(SitePackage::installer($state)), SitePackage::installerName($state), ['Content-Type' => 'application/octet-stream']);
    }

    public function delete(string $id)
    {
        $state = SitePackage::find($id);
        abort_unless($state, 404);
        SitePackage::delete($state);

        return redirect('bm-admin/bm-backup/installer')->with('success', 'Đã xóa bộ cài.');
    }

    protected function finished(string $id): array
    {
        $state = SitePackage::find($id);
        abort_unless($state && $state['phase'] === 'done', 404);

        return $state;
    }

    protected function failed(\Throwable $e)
    {
        Log::error('Bộ cài website: ' . $e->getMessage());

        return response()->json(['error' => $e instanceof \RuntimeException && !$e instanceof \PDOException ? $e->getMessage() : 'Có lỗi khi tạo bộ cài. Xem chi tiết trong storage/logs.'], 500);
    }
}
