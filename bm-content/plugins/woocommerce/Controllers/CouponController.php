<?php
namespace BmContent\Plugins\Woocommerce\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use Carbon\Carbon;
use Illuminate\Http\Request;
use BmContent\Plugins\Woocommerce\Models\CouponModel;

class CouponController extends BaseController
{
    public function index(Request $request)
    {
        $query = CouponModel::query();

        if ($request->filled('keyword')) {
            $keyword = trim($request->input('keyword'));
            $query->where('title', 'like', '%' . $keyword . '%');
        }

        if ($request->filled('orderby') && $request->filled('order')) {
            $query->orderBy($request->input('orderby'), $request->input('order'));
        } else {
            $query->orderBy('created_at', 'desc'); // Mặc định: mới nhất
        }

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
                            $notification = 'Đã xóa mã giảm giá thành công';
                            break;
                        default:
                            return back()->with('error', 'Hành động không hợp lệ');
                    }
                }
                return back()->with('success', $notification);
            } else {
                return back()->with('error', 'Vui lòng chọn ít nhất một mục để thực hiện thao tác');
            }
        }
        
        $data = $query->paginate(20);
        \BmContent\Plugins\Woocommerce\Classes\CouponTableHook::init();
        return view('woocommerce::coupon.index', compact('data'));
    }

    public function create()
    {
        return view('woocommerce::coupon.create');
    }

    public function store(Request $request)
    {
        $data = $request->input();
        $data['start_at'] = Carbon::createFromFormat('d/m/Y', $request->input('start_at'))->format('Y-m-d');
        $data['end_at']   = Carbon::createFromFormat('d/m/Y', $request->input('end_at'))->format('Y-m-d');
        CouponModel::create($data);
        return redirect(admin_url(TAXONOMY))->with('success', 'Thêm Mã giảm giá thành công!');
    }

    public function edit($id)
    {
        $coupon = CouponModel::findOrFail($id);
        return view('woocommerce::coupon.edit', compact('coupon'));
    }

    public function update(Request $request, string $id)
    {
        $coupon = CouponModel::findOrFail($id);
        $data = $request->input();
        $data['start_at'] = Carbon::createFromFormat('d/m/Y', $request->input('start_at'))->format('Y-m-d');
        $data['end_at']   = Carbon::createFromFormat('d/m/Y', $request->input('end_at'))->format('Y-m-d');
        $coupon->update($data);
        return redirect(admin_url(TAXONOMY))->with('success', 'Cập nhật Mã giảm giá thành công!');
    }

    protected function performDelete($id)
    {
        $coupon = CouponModel::findOrFail($id);
        $coupon->delete();
    }

    public function delete($id)
    {
        $this->performDelete($id);
        return back()->with('success', 'Đã xóa Mã giảm giá');
    }
}
