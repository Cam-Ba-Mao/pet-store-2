<?php
namespace BmContent\Plugins\BmCustomFields\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmContent\Plugins\BmCustomFields\Classes\Admin;
use BmContent\Plugins\BmCustomFields\Classes\Fields;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

class OptionPageController extends Controller
{
    public function show($slug)
    {
        $group = Admin::activeGroup('option_page/' . $slug);
        if (!$group) {
            return redirect(admin_url(PAGENOW))->withErrors('Chưa có nhóm trường nào đang bật cho trang Option này.');
        }

        $fields = Fields::decode($group->fields);
        $values = Fields::decode(DB::table('bm_cf_data')->where('object_type', $group->field_type)->value('field_data'));

        return view('bm-custom-fields::admin.option_page_form', compact('group', 'fields', 'values', 'slug'));
    }

    public function save(Request $request, $slug)
    {
        $group = Admin::activeGroup('option_page/' . $slug);
        if (!$group) {
            return redirect()->back()->withErrors('Không tìm thấy nhóm cấu hình.');
        }

        Admin::store(['object_type' => $group->field_type], Fields::decode($group->fields), $request->input('fields'));

        return redirect()->back()->with('success', 'Đã lưu cấu hình Option Page thành công.');
    }
}
