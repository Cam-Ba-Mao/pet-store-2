<?php
namespace BmContent\Plugins\BMForms\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmContent\Plugins\BMForms\Models\FormModel;
use BmContent\Plugins\BMForms\Models\FormEntryModel;
use Illuminate\Http\Request;
use BmAdmin\Core\Controllers\BaseController;

class FormEntryController extends BaseController
{
    // ============ Entry Actions ============= //
    public function entriesByForm($id, Request $request)
    {
        // 1. Chuyển hướng POST sang GET
        // Truyền URL base kèm $id vào tham số thứ 4
        $currentUrl = admin_url('bm-forms', 'entries', $id); // Hoặc url("bm-admin/bm-forms/entries/{$id}")
        if ($redirect = $this->redirectPostToGet($request, ['keyword', 'action', 'ids'], [], $currentUrl)) {
            return $redirect;
        }

        // 2. Xử lý Bulk Actions
        if ($redirect = $this->bulkAction($request)) {
            return $redirect;
        }

        $form = FormModel::findOrFail($id);

        $query = FormEntryModel::where('form_id', $id);

        // 3. Thêm logic Tìm kiếm theo từ khóa
        if ($request->filled('keyword')) {
            $keyword = trim($request->input('keyword'));
            $query->where(function($q) use ($keyword) {
                // Tìm trong dữ liệu JSON cột 'data' hoặc các cột ip_address, user_agent
                $q->where('data', 'like', '%' . $keyword . '%')
                ->orWhere('ip_address', 'like', '%' . $keyword . '%');
            });
        }

        $entries = $query->latest()->paginate(20);

        \BmContent\Plugins\BMForms\Classes\EntriesTableHook::init();

        return view('bm-forms::admin.entries.entries-list', compact('form', 'entries'));
    }

    public function editEntry($id)
    {
        $entry = FormEntryModel::with('form')->findOrFail($id);
        return view('bm-forms::admin.entries.entry-edit', compact('entry'));
    }

    public function updateEntry(Request $request, $id)
    {
        $entry = FormEntryModel::findOrFail($id);

        $validated = $request->validate([
            'data' => 'required|array',
        ]);

        $data = $entry->data;

        foreach ($validated['data'] as $key => $field) {
            if (isset($data[$key])) {
                $data[$key]['value'] = $field['value'];
            }
        }

        $entry->update([
            'data' => $data,
        ]);

        return back()->with('success', 'Entry đã được cập nhật.');
    }

    public function deleteEntry($id)
    {
        $entry = FormEntryModel::findOrFail($id);

        $this->deleteEntryFiles($entry);

        $entry->delete();

        return back()->with('success', 'Entry đã được xóa (kèm file).');
    }

    protected function deleteEntryFiles(FormEntryModel $entry)
    {
        $basePath = public_path('uploads/bmforms');

        foreach ($entry->data as $field) {
            if (!isset($field['type'], $field['value'])) {
                continue;
            }

            $files = [];

            // Upload file
            if (in_array($field['type'], ['file', 'upload-file', 'file-upload'])) {
                $files = is_array($field['value'])
                    ? $field['value']
                    : [$field['value']];
            }

            // Signature (ảnh chữ ký)
            if ($field['type'] === 'signature' && $field['value']) {
                $files = [$field['value']];
            }

            foreach ($files as $fileUrl) {
                $filePath = public_path(parse_url($fileUrl, PHP_URL_PATH));

                if (
                    $filePath &&
                    file_exists($filePath) &&
                    str_starts_with(
                        realpath($filePath),
                        realpath($basePath)
                    )
                ) {
                    @unlink($filePath);
                }
            }
        }
    }

    protected function bulkAction(Request $request) {
        if ($request->filled('action')) {
            $action = $request->input('action');
            $notification = '';

            if (is_array($request->ids)) {
                foreach ($request->ids as $entryId) {
                    switch ($action) {
                        case 'delete':
                            $entry = FormEntryModel::findOrFail($entryId);

                            $this->deleteEntryFiles($entry);

                            $entry->delete();
                            $notification = 'Đã xóa Entry và file đính kèm';
                            break;

                        default:
                            return redirect(admin_url(SCREEN_ID, 'index', $id))->with('error', 'Hành động không hợp lệ');
                    }
                }
                return redirect(admin_url(SCREEN_ID, 'index', $id))->with('success', $notification);
            } else {
                return redirect(admin_url(SCREEN_ID, 'index', $id))->with('error', 'Vui lòng chọn ít nhất một mục để thực hiện thao tác');
            }
        }
    }
}