<?php
namespace BmContent\Plugins\BmSEO\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use BmContent\Plugins\BmSEO\Models\RedirectModel;

class RedirectController extends BaseController
{
    // Hiển thị danh sách chuyển hướng
    public function index(Request $request)
    {
        if ($redirect = $this->redirectPostToGet($request, ['ids', 'action', 'keyword', 'action'])) {
            return $redirect;
        }
        
        $query = RedirectModel::query();

        if ($request->filled('orderby') && $request->filled('order')) {
            $query->orderBy($request->input('orderby'), $request->input('order'));
        } else {
            $query->orderBy('created_at', 'desc'); // Mặc định: mới nhất
        }

        // Tìm kiếm theo old_url hoặc new_url
        if ($request->filled('keyword')) {
            $keyword = trim($request->input('keyword'), '/');
            $query->where(function ($q) use ($keyword) {
                $q->where('old_url', 'like', '%' . $keyword . '%')
                ->orWhere('new_url', 'like', '%' . $keyword . '%');
            });
        }

        if ($redirect = $this->bulkAction($request)) {
            return $redirect;
        }

        $data = $query->paginate(20);
        \BmContent\Plugins\BmSEO\Classes\RedirectTableHook::init();
        return view('bm-seo::redirect.index', compact('data'));
    }

    protected function sanitizeRedirectInput(array $data)
    {
        $fields = ['old_url', 'new_url'];

        foreach ($fields as $field) {
            if (!empty($data[$field])) {
                // Nếu là URL đầy đủ (có http:// hoặc https://), lấy phần path
                if (Str::startsWith($data[$field], ['http://', 'https://'])) {
                    $parsed = parse_url($data[$field]);
                    $data[$field] = $parsed['path'] ?? '';
                }

                // Nếu là trang chủ (trống hoặc chỉ là '/'), thì lưu là '/'
                if ($data[$field] === '' || $data[$field] === '/') {
                    $data[$field] = '/';
                } else {
                    // Còn lại thì xóa dấu / ở đầu và cuối
                    $data[$field] = trim($data[$field], '/');
                }
            }
        }

        return $data;
    }

    // Hiển thị form tạo mới
    public function create()
    {
        return view('bm-seo::redirect.create');
    }

    // Lưu chuyển hướng mới
    public function store(Request $request)
    {
        // 1. Validate dữ liệu giống như PageController
        $rules = apply_filters('bm_seo_redirect_validation_rules', [
            'old_url'     => 'required|string|max:255',
            'new_url'     => 'required|string|max:255',
            'method'      => 'required|in:auto,refresh,location',
            'status_code' => 'required|in:301,302,303',
        ]);

        $messages = [
            'old_url.required' => 'Vui lòng nhập URL cũ.',
            'new_url.required' => 'Vui lòng nhập URL mới.',
            'method.required'  => 'Vui lòng chọn phương thức chuyển hướng.',
            'status_code.required' => 'Vui lòng chọn mã phản hồi.',
        ];

        $validated = $request->validate($rules, $messages);

        $validated['is_active'] = $request->has('is_active') ? 1 : 0;

        // Gọi hàm xử lý URL
        $validated = $this->sanitizeRedirectInput($validated);
        
        RedirectModel::create($validated);

        return redirect(admin_url(TAXONOMY, 'redirects'))->with('success', 'Tạo chuyển hướng thành công');
    }

    // Hiển thị form chỉnh sửa
    public function edit($id)
    {
        $redirect = RedirectModel::findOrFail($id);
        return view('bm-seo::redirect.edit', compact('redirect'));
    }

    // Cập nhật chuyển hướng
    public function update(Request $request, $id)
    {
        $redirect = RedirectModel::findOrFail($id);

        // 1. Validate dữ liệu giống như PageController
        $rules = apply_filters('bm_seo_redirect_validation_rules', [
            'old_url'     => 'required|string|max:255',
            'new_url'     => 'required|string|max:255',
            'method'      => 'required|in:auto,refresh,location',
            'status_code' => 'required|in:301,302,303',
        ]);

        $messages = [
            'old_url.required' => 'Vui lòng nhập URL cũ.',
            'new_url.required' => 'Vui lòng nhập URL mới.',
            'method.required'  => 'Vui lòng chọn phương thức chuyển hướng.',
            'status_code.required' => 'Vui lòng chọn mã phản hồi.',
        ];

        $validated = $request->validate($rules, $messages);

        $validated['is_active'] = $request->has('is_active') ? 1 : 0;

        // Gọi hàm xử lý URL
        $validated = $this->sanitizeRedirectInput($validated);

        $redirect->update($validated);

        return redirect(admin_url(TAXONOMY, 'redirects'))->with('success', 'Cập nhật thành công');
    }

    protected function performDelete($id)
    {
        $redirect = RedirectModel::findOrFail($id);
        $redirect->delete();
    }

    // Xóa chuyển hướng
    public function delete($id)
    {
        $this->performDelete($id);
        return redirect(admin_url(TAXONOMY, 'redirects'))->with('success', 'Đã xóa chuyển hướng');
    }

    protected function bulkAction($request = null)
    {
        if ($request->filled('action')) {
            $action = $request->input('action');
            $notification = '';

            if (is_array($request->ids)) {
                foreach ($request->ids as $id) {
                    switch ($action) {
                        case 'display':
                            RedirectModel::where('id', $id)->update(['is_active' => 1]);
                            $notification = 'Đã bật chuyển hướng thành công';
                            break;
                        case 'hidden':
                            RedirectModel::where('id', $id)->update(['is_active' => 0]);
                            $notification = 'Đã ẩn chuyển hướng thành công';
                            break;
                        case 'delete':
                            $this->performDelete($id);
                            $notification = 'Đã xóa chuyển hướng thành công';
                            break;
                        default:
                            return redirect(admin_url(TAXONOMY.'/redirects'))->with('error', 'Hành động không hợp lệ');
                    }
                }
                return redirect(admin_url(TAXONOMY.'/redirects'))->with('success', $notification);
            } else {
                return redirect(admin_url(TAXONOMY.'/redirects'))->with('error', 'Vui lòng chọn ít nhất một mục để thực hiện thao tác');
            }
        }
    }
}