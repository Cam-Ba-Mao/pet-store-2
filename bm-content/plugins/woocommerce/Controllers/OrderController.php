<?php
namespace BmContent\Plugins\Woocommerce\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use BmContent\Plugins\Woocommerce\Models\OrderModel;
use BmContent\Plugins\Woocommerce\Models\PaymentMethodModel;
use BmContent\Plugins\Woocommerce\Services\OrderService;
use Illuminate\Http\Request;

class OrderController extends BaseController
{
    // Danh sách đơn hàng
    public function index(Request $request)
    {
        if ($redirect = $this->redirectPostToGet($request, ['ids', 'keyword', 'status', 'action'])) {
            return $redirect;
        }

        $query = OrderModel::withCount('items')
            ->with('paymentMethod');

        // Tìm kiếm
        if ($request->filled('keyword')) {
            $keyword = trim($request->input('keyword'));
            $query->where('order_code', 'like', '%' . $keyword . '%');
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('orderby') && $request->filled('order')) {
            $query->orderBy($request->input('orderby'), $request->input('order'));
        } else {
            $query->orderBy('created_at', 'desc'); // Mặc định: mới nhất
        }

        // Hành động hàng loạt
        if ($request->filled('action')) {
            $action = $request->input('action');
            $notification = '';
            if($action == 'search') {
                return redirect(admin_url(TAXONOMY, 'index', ['keyword' => $request->keyword]));
            }

            if (is_array($request->ids)) {
                foreach ($request->ids as $id) {
                    switch ($action) {
                        case 'delete':
                            $this->performDelete($id);
                            $notification = 'Đã xóa đơn hàng thành công';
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

        $data = $query->paginate(20);
        \BmContent\Plugins\Woocommerce\Classes\OrderTableHook::init();
        return view('woocommerce::order.index', compact('data'));
    }

    // Trang chỉnh sửa / xem chi tiết đơn hàng
    public function edit($id)
    {
        $order = OrderModel::with([
            'items.product',
            'items.variation.variationValues.attribute',
            'items.variation.variationValues.attributeValue',
            'paymentMethod',
        ])->findOrFail($id);

        $paymentMethod = PaymentMethodModel::where('enabled', 1)
            ->orWhere('id', $order->payment_method_id) // phương thức của đơn có thể đã bị tắt
            ->orderBy('sort_order')->get();

        return view('woocommerce::order.edit', compact('order', 'paymentMethod'));
    }

    // Lưu cập nhật đơn hàng (nếu có form update status)
    public function update(Request $request, $id)
    {
        $order = OrderModel::findOrFail($id);
        $status = $request->input('status');

        if (!in_array($status, ['pending', 'processing', 'completed', 'cancelled', 'failed'], true)) {
            return back()->with('error', 'Trạng thái đơn hàng không hợp lệ.');
        }

        OrderService::changeStatus($order, $status);
        $order->update(['payment_method_id' => $request->input('payment_method_id')]);

        return redirect()->back()->with('success', 'Cập nhật đơn hàng thành công!');
    }

    protected function performDelete($id)
    {
        OrderService::delete(OrderModel::findOrFail($id));
    }

    public function delete($id)
    {
        $this->performDelete($id);
        return redirect(admin_url(TAXONOMY))->with('success', 'Đã xóa Đơn hàng');
    }
}