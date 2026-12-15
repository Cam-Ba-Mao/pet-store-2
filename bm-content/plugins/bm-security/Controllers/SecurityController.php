<?php
namespace BmContent\Plugins\BmSecurity\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use Illuminate\Http\Request;
use BmContent\Plugins\BmSecurity\Models\SecurityLogModel;
use BmContent\Plugins\BmSecurity\Models\BlockedIpModel;

class SecurityController extends BaseController
{
    public function index(Request $request)
    {
        if ($redirect = $this->redirectPostToGet($request, ['ids', 'action', 'keyword'])) {
            return $redirect;
        }

        $query = SecurityLogModel::query();

        if ($request->filled('keyword')) {
            $keyword = trim($request->input('keyword'));
            $query->where(function ($q) use ($keyword) {
                $q->where('ip_address', 'like', '%' . $keyword . '%')
                  ->orWhere('event_type', 'like', '%' . $keyword . '%')
                  ->orWhere('url', 'like', '%' . $keyword . '%');
            });
        }

        if ($redirect = $this->bulkAction($request)) {
            return $redirect;
        }

        $data = $query->orderBy('id', 'desc')->paginate(20);

        return view('bm-security::index', compact('data'));
    }
    
    public function blockedIps(Request $request)
    {
        // Lấy tất cả IP bị cấm (kèm trạng thái)
        $blockedIps = BlockedIpModel::orderBy('id', 'desc')
            ->paginate(20);

        return view('bm-security::blocked-ips', compact('blockedIps'));
    }

    public function deleteLog($id)
    {
        SecurityLogModel::destroy($id);
        return redirect(admin_url(TAXONOMY, 'index'))->with('success', 'Xóa nhật ký thành công!');
    }

    public function clearLogs()
    {
        SecurityLogModel::truncate();
        return redirect(admin_url(TAXONOMY, 'index'))->with('success', 'Đã dọn dẹp toàn bộ nhật ký bảo mật!');
    }

    public function unblockIp($id)
    {
        BlockedIpModel::destroy($id);
        return redirect()->back()->with('success', 'Đã mở khóa IP thành công!');
    }

    public function blockManual(Request $request)
    {
        $request->validate([
            'ip_address' => 'required|ip',
            'hours'      => 'required|integer|min:1',
        ]);

        BlockedIpModel::updateOrCreate(
            ['ip_address' => $request->input('ip_address')],
            [
                'reason'        => 'Khóa thủ công bởi Admin',
                'blocked_until' => now()->addHours((int) $request->input('hours')),
            ]
        );

        return redirect()->back()->with('success', 'Đã thêm IP vào danh sách chặn!');
    }

    protected function bulkAction($request = null)
    {
        if ($request->filled('action')) {
            $action = $request->input('action');

            if ($action === 'clear_all') {
                SecurityLogModel::truncate();
                return redirect(admin_url(TAXONOMY, 'index'))->with('success', 'Đã dọn dẹp sạch nhật ký!');
            }

            if (is_array($request->ids) && $action === 'delete') {
                SecurityLogModel::whereIn('id', $request->ids)->delete();
                return redirect(admin_url(TAXONOMY, 'index'))->with('success', 'Đã xóa các dòng được chọn');
            }
        }
    }

    // Hiển thị trang cấu hình
    public function settings()
    {
        return view('bm-security::settings');
    }

    // Lưu cấu hình
    public function saveSettings(Request $request)
    {
        update_option('bm_security_max_retries', (int) $request->input('bm_security_max_retries', 5));
        update_option('bm_security_lockout_time', (int) $request->input('bm_security_lockout_time', 60));
        update_option('bm_security_sensitive_patterns', trim($request->input('bm_security_sensitive_patterns')));
        update_option('bm_security_scan_block_hours', (int) $request->input('bm_security_scan_block_hours', 24));

        return redirect()->back()->with('success', 'Đã cập nhật cấu hình bảo mật thành công!');
    }
}