<?php
namespace BmAdmin\Modules\EmailTemplate\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use Illuminate\Http\Request;
use BmAdmin\Modules\EmailTemplate\Models\EmailTemplateModel;

class EmailTemplateController extends BaseController
{
    public function index(Request $request)
    {
        $query = EmailTemplateModel::query();

        if ($request->filled('keyword')) {
            $keyword = trim($request->input('keyword'));
            $query->where('title', 'like', '%' . $keyword . '%');
        }

        if ($request->filled('orderby') && $request->filled('order')) {
            $query->orderBy($request->input('orderby'), $request->input('order'));
        } else {
            $query->orderBy('created_at', 'desc'); // Mặc định: mới nhất
        }
        
        $data = $query->paginate(20);

        // Khởi tạo các hook cho bảng
        \BmAdmin\Modules\EmailTemplate\Classes\EmailTemplateTableHook::init();

        return view('emailtemplate::index', compact('data'));
    }

    public function create()
    {
        return view('emailtemplate::create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'name' => 'required|string|max:255',
            'subject' => 'required|string|max:255',
            'body' => 'required|string',
        ]);

        EmailTemplateModel::create($data);
        return redirect(admin_url(TAXONOMY))->with('success', 'Thêm Email Template thành công!');
    }

    public function edit($id)
    {
        $template = EmailTemplateModel::findOrFail($id);
        return view('emailtemplate::edit', compact('template'));
    }

    public function update(Request $request, string $id)
    {
        $template = EmailTemplateModel::findOrFail($id);
        $data = $request->input();

        $template->update($data);
        return redirect(admin_url(TAXONOMY))->with('success', 'Cập nhật Email Template thành công!');
    }

    protected function performDelete($id)
    {
        $template = EmailTemplateModel::findOrFail($id);
        $template->delete();
    }

    // Xóa chuyển hướng
    public function delete($id)
    {
        $this->performDelete($id);
        return redirect(admin_url(TAXONOMY))->with('success', 'Đã xóa chuyển hướng');
    }

    public function preview(Request $request)
    {
        $data = $request->validate([
            'subject' => 'required|string',
            'body' => 'required|string',
        ]);

        $data = array_merge([
            'website_url' => home_url(),
            'background' => '#e89305',
            'logo_url' => upload_url(get_option('logo')),
            'logo_title' => get_option('blogname'),
            'logo_width' => 214,
            'link_web' => 'petstore.vn',
            'web_name' => get_option('blogname'),
        ], $data);

        // Nếu có layout thì load view kèm layout
        $html = view('admin::layouts.emails.default', [
            'subject' => $data['subject'],
            'body' => $data['body'],
            'email_header_background' => $data['background'],
            'email_logo_link' => $data['website_url'],
            'email_logo' => $data['logo_url'],
            'email_logo_title' => $data['logo_title'],
            'email_logo_width' => $data['logo_width'],
            'link_web' => $data['link_web'],
            'web_name' => $data['web_name'],
        ])->render();

        return response()->json([
            'html' => $html
        ]);
    }

    public function sendTest($id, Request $request)
    {
        $request->validate([
            'emails'  => 'required|array',               // nhận mảng
            'emails.*'=> 'email',                        // mỗi phần tử phải là email hợp lệ
            'subject' => 'required|string',
            'body'    => 'required|string',
        ]);

        $template = EmailTemplateModel::findOrFail($id);

        try {
            foreach ($request->emails as $email) {
                // Gọi helper gửi từng email
                sendEmailUsingTemplate($template->name, $email, [
                    'subject' => $request->subject,
                    'body'    => $request->body,
                ]);
            }

            return response()->json([
                'status'  => 'success',
                'message' => 'Đã gửi email test thành công cho ' . count($request->emails) . ' email!'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Lỗi gửi email: ' . $e->getMessage()
            ]);
        }
    }

    protected function bulkAction($request=null)
    {
        // Hành động hàng loạt
        if ($request->filled('action')) {
            $action = $request->input('action');
            $notification = '';

            if (is_array($request->ids)) {
                foreach ($request->ids as $id) {
                    switch ($action) {
                        case 'delete':
                            $this->performDelete($id);
                            $notification = 'Đã xóa email thành công';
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
