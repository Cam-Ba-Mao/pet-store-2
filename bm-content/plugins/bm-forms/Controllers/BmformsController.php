<?php
namespace BmContent\Plugins\BMForms\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmContent\Plugins\BMForms\Models\FormModel;
use Illuminate\Http\Request;
use BmAdmin\Core\Controllers\BaseController;

class BmformsController extends BaseController
{    
    public function index(Request $request)
    {
        // Chuyển hướng các parameter POST sang GET nếu cần (giống SecurityController)
        if ($redirect = $this->redirectPostToGet($request, ['ids', 'action', 'keyword'])) {
            return $redirect;
        }

        // Xử lý thao tác hàng loạt (Bulk Actions)
        if ($redirect = $this->bulkAction($request)) {
            return $redirect;
        }

        $query = FormModel::query();

        // Lọc theo từ khóa tìm kiếm
        if ($request->filled('keyword')) {
            $keyword = trim($request->input('keyword'));
            $query->where('title', 'like', '%' . $keyword . '%');
        }

        if ($request->filled('orderby') && $request->filled('order')) {
            $query->orderBy($request->input('orderby'), $request->input('order'));
        } else {
            $query->orderBy('created_at', 'asc'); // Mặc định: lấy theo thứ tự order
        }

        $data = $query->paginate(20);

        \BmContent\Plugins\BMForms\Classes\FormTableHook::init();

        return view('bm-forms::admin.index', compact('data'));
    }

    public function create()
    {
        return view('bm-forms::admin.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'fields' => 'required|array',
        ]);

        // Xử lý lại fields: loại bỏ maxlength nếu rỗng
        $fields = $validated['fields'];
        foreach ($fields as &$field) {
            if (isset($field['maxlength']) && $field['maxlength'] !== '') {
                $field['maxlength'] = (int) $field['maxlength'];
            } else {
                unset($field['maxlength']);
            }

            // Xử lý attrs JSON
            if (!empty($field['attrs'])) {
                if (is_string($field['attrs'])) {
                    $decoded = json_decode($field['attrs'], true);
                    $field['attrs'] = json_last_error() === JSON_ERROR_NONE ? $decoded : [];
                }
            } else {
                unset($field['attrs']);
            }
        }
        $validated['fields'] = $fields;
        
        $form = FormModel::create([
            'title' => $validated['title'],
            'fields' => $validated['fields'],
            'recaptcha' => $request->has('recaptcha') ? 1 : 0,
        ]);

        // Cập nhật lại shortcode sau khi có ID
        $form->update([
            'shortcode' => '[bmform id="'.$form->id.'"]',
        ]);

        return redirect(admin_url(TAXONOMY))->with('success', 'Form đã được tạo.');
    }

    public function edit($id)
    {
        $form = FormModel::findOrFail($id);
        return view('bm-forms::admin.edit', compact('form'));
    }

    public function update(Request $request, $id)
    {
        $form = FormModel::findOrFail($id);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'fields' => 'required|array',
        ]);

        // Xử lý lại fields: loại bỏ maxlength nếu rỗng
        $fields = $validated['fields'];
        foreach ($fields as &$field) {
            // Nếu không nhập name → lấy theo label
            if (empty($field['name']) && !empty($field['label'])) {
                $field['name'] = make_field_name_from_label($field['label']);
            }

            if (isset($field['maxlength']) && $field['maxlength'] !== '') {
                $field['maxlength'] = (int) $field['maxlength'];
            } else {
                unset($field['maxlength']);
            }

            // Xử lý attrs JSON
            if (!empty($field['attrs'])) {
                if (is_string($field['attrs'])) {
                    $decoded = json_decode($field['attrs'], true);
                    $field['attrs'] = json_last_error() === JSON_ERROR_NONE ? $decoded : [];
                }
            } else {
                unset($field['attrs']);
            }
        }

        // GÁN LẠI VÀO validated
        $validated['fields'] = $fields;

        $form->update([
            'title' => $validated['title'],
            'fields' => $validated['fields'],
            'shortcode' => '[bmform id="'.$form->id.'"]',
            'recaptcha' => $request->has('recaptcha') ? 1 : 0,
            'notification_emails' => $request->input('notification_emails'),
            'google_sheet_enable' => $request->has('google_sheet_enable') ? 1 : 0,
            'google_sheet_id' => $request->input('google_sheet_id'),
            'google_sheet_tab_name' => $request->input('google_sheet_tab_name'),
        ]);

        return redirect(admin_url(TAXONOMY, 'edit', $form->id))->with('success', 'Form đã được cập nhật.');
    }

    protected function performDelete($id)
    {
        $form = FormModel::findOrFail($id);
        $form->delete();
    }
    
    public function delete($id)
    {
        $this->performDelete($id);
        return redirect(admin_url(TAXONOMY))->with('success', 'Form đã được xóa.');
    }

    protected function bulkAction(Request $request) {
        if ($request->filled('action')) {
            $action = $request->input('action');
            $notification = '';

            if (is_array($request->ids)) {
                foreach ($request->ids as $id) {
                    switch ($action) {
                        case 'delete':
                            $this->performDelete($id);
                            $notification = 'Đã xóa Form thành công';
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
    }
}