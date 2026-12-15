<?php
namespace BmAdmin\Client\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use BmAdmin\Modules\Post\Models\PostModel;
use BmAdmin\Modules\Page\Models\PageModel;

class PostPasswordController extends Controller
{
    public function verify(Request $request)
    {
        $request->validate([
            'id'       => 'required|integer',
            'type'     => 'required|string|in:post,page',
            'password' => 'required|string',
        ]);

        $id = $request->input('id');
        $type = $request->input('type');
        $password = $request->input('password');

        // Lấy thông tin model tương ứng
        $model = ($type === 'page') ? PageModel::find($id) : PostModel::find($id);

        if (!$model || empty($model->post_password)) {
            return back()->withErrors(['post_password' => __('client::global.Bài viết không yêu cầu mật khẩu.')]);
        }

        // Kiểm tra khớp mật khẩu
        if ($model->post_password === $password) {
            $key = $type . '_' . $id;
            
            // 🔑 Lưu dạng mảng kết hợp: ['post_15' => 'matkhau123']
            $unlocked = session()->get('unlocked_posts', []);
            $unlocked[$key] = $password; 
            
            session()->put('unlocked_posts', $unlocked);

            return back()->with('success', __('client::global.Mật khẩu chính xác!'));
        }

        return back()->withErrors(['post_password' => __('client::global.Mật khẩu không chính xác, vui lòng thử lại.')]);
    }
}