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
        return $this->save(new CouponModel(), $request, 'Thêm Mã giảm giá thành công!');
    }

    private function save(CouponModel $coupon, Request $request, string $message)
    {
        $data = $request->only(['title', 'code', 'discount_type']);
        $data['code']             = trim((string) $request->code);
        $data['discount_amount']  = format_price($request->discount_amount);
        $data['min_order_amount'] = format_price($request->min_order_amount);
        $data['max_usage']        = max(0, (int) $request->max_usage);

        if ($data['code'] === '') {
            return back()->withInput()->with('error', 'Vui lòng nhập mã giảm giá.');
        }
        if (CouponModel::where('code', $data['code'])->where('id', '!=', $coupon->id ?? 0)->exists()) {
            return back()->withInput()->with('error', 'Mã giảm giá "' . $data['code'] . '" đã tồn tại.');
        }

        // Để trống ngày nghĩa là không giới hạn
        foreach (['start_at', 'end_at'] as $field) {
            $value = trim((string) $request->input($field));
            if ($value !== '' && !Carbon::canBeCreatedFromFormat($value, 'd/m/Y')) {
                return back()->withInput()->with('error', 'Ngày phải có dạng ngày/tháng/năm, ví dụ 31/12/2026.');
            }
            $data[$field] = $value === '' ? null : Carbon::createFromFormat('d/m/Y', $value)->format('Y-m-d');
        }

        if ($data['start_at'] && $data['end_at'] && $data['start_at'] > $data['end_at']) {
            return back()->withInput()->with('error', 'Thời gian kết thúc phải sau thời gian bắt đầu.');
        }

        $coupon->fill($data)->save();
        return redirect(admin_url(TAXONOMY))->with('success', $message);
    }

    public function edit($id)
    {
        $coupon = CouponModel::findOrFail($id);
        return view('woocommerce::coupon.edit', compact('coupon'));
    }

    public function update(Request $request, string $id)
    {
        return $this->save(CouponModel::findOrFail($id), $request, 'Cập nhật Mã giảm giá thành công!');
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
