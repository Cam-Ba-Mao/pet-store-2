<?php
namespace BmContent\Plugins\Woocommerce\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use BmContent\Plugins\Woocommerce\Models\PaymentMethodModel;
use Illuminate\Http\Request;

class PaymentMethodController extends BaseController
{
    // Danh sách các phương thức thanh toán
    public function index(Request $request)
    {
        if ($redirect = $this->redirectPostToGet($request, ['ids', 'keyword', 'order', 'orderby', 'action'])) {
            return $redirect;
        }
        
        $query = PaymentMethodModel::query();

        if ($request->filled('action')) {
            $action = $request->input('action');
            $notification = '';

            if (is_array($request->ids)) {
                foreach ($request->ids as $id) {
                    switch ($action) {
                        case 'display':
                            PaymentMethodModel::where('id', $id)->update(['enabled' => 1]);
                            $notification = 'Đã bật Phương thức thanh toán thành công';
                            break;
                        case 'hidden':
                            PaymentMethodModel::where('id', $id)->update(['enabled' => 0]);
                            $notification = 'Đã tắt Phương thức thanh toán thành công';
                            break;
                        case 'delete':
                            if ($this->performDelete($id)) {
                                $notification = 'Đã xóa Phương thức thanh toán thành công';
                            } else {
                                $notification = 'Không thể xóa Phương thức thanh toán mặc định.';
                                return redirect(admin_url(TAXONOMY))->with('error', $notification);
                            }
                            break;
                        default:
                            return redirect(admin_url(TAXONOMY))->with('error', 'Hành động không hợp lệ');
                    }
                }
                return redirect(admin_url(TAXONOMY))->with('success', $notification);
            } else {
                return redirect(admin_url(TAXONOMY))->with('error', 'Vui lòng chọn ít nhất một mục để thực hiện thao tác');
            }
        }

        if ($request->filled('orderby') && $request->filled('order')) {
            $query->orderBy($request->input('orderby'), $request->input('order'));
        } else {
            $query->orderBy('sort_order'); // Mặc định: theo thứ tự
        }

        if ($request->filled('keyword')) {
            $keyword = trim($request->input('keyword'));
            $query->where('name', 'like', '%' . $keyword . '%');
        }

        $data = $query->paginate(20);

        \BmContent\Plugins\Woocommerce\Classes\PaymentMethodTableHook::init();

        return view('woocommerce::payment_method.index', compact('data'));
    }

    // Hiển thị form tạo mới
    public function create()
    {
        $folderUpload = get_folder_upload();
        return view('woocommerce::payment_method.create', compact('folderUpload'));
    }

    public function store(Request $request)
    {
        return $this->save(new PaymentMethodModel(), $request, 'Thêm Phương thức thanh toán thành công.');
    }

    private function save(PaymentMethodModel $method, Request $request, string $message)
    {
        $code     = trim((string) $request->code);
        $settings = trim((string) $request->input('settings'));

        if (PaymentMethodModel::where('code', $code)->where('id', '!=', $method->id ?? 0)->exists()) {
            return back()->withInput()->with('error', 'Code "' . $code . '" đã được dùng cho phương thức khác.');
        }
        if ($settings !== '' && json_decode($settings) === null && $settings !== 'null') {
            return back()->withInput()->with('error', 'Cài đặt không phải JSON hợp lệ nên chưa lưu.');
        }

        $method->fill([
            'sort_order'  => (int) $request->sort_order,
            'code'        => $code,
            'name'        => $request->name,
            'description' => $request->description,
            'enabled'     => $request->has('enabled') ? 1 : 0,
            'icon'        => $request->icon,
            'settings'    => $settings === '' ? null : json_decode($settings, true),
        ])->save();

        return redirect(admin_url(TAXONOMY))->with('success', $message);
    }

    public function edit($id)
    {
        $paymentMethod = PaymentMethodModel::findOrFail($id);
        $folderUpload = get_folder_upload();
        
        return view('woocommerce::payment_method.edit', compact('paymentMethod', 'folderUpload'));
    }

    public function update(Request $request, $id)
    {
        return $this->save(PaymentMethodModel::findOrFail($id), $request, 'Cập nhật phương thức thanh toán thành công.');
    }

    protected function performDelete($id)
    {
        $paymentMethod = PaymentMethodModel::find($id);
        if (!$paymentMethod || $paymentMethod->isProtected()) {
            return false;
        }
        $paymentMethod->delete();
        return true;
    }

    public function delete($id)
    {
        if ($this->performDelete($id)) {
            return redirect(admin_url(TAXONOMY))->with('success', 'Xóa Phương thức thanh toán thành công!');
        } else {
            return back()->with('error', 'Không thể xóa Phương thức thanh toán mặc định.');
        }
    }
}