<?php
namespace BmAdmin\Modules\Profile\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use Illuminate\Http\Request;
use BmAdmin\Modules\User\Models\BmUser;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Carbon\Carbon;
use BmAdmin\Core\Services\BmAuth;

class ProfileController extends BaseController
{
    public function index() {
        $id = session('user_id');
        $user = BmUser::with('metas')->findOrFail($id);

        $userArray = $user->toArray();             // Chuyển user thành mảng
        $userArray['meta'] = $user->getAllMeta();  // Gắn toàn bộ meta dạng key => value
        
        return view('profile::profile', [
            'user' => $userArray
        ]);
    }

    public function update(Request $request) {
        $id = session('user_id');
        $user = BmUser::findOrFail($id);
        
        $request->validate([
            'user_email' => 'required|email|unique:bm_users,user_email,' . $id,
            'display_name' => 'required|min:2',
            'phone' => 'nullable|string|max:20',
        ]);

        if ($request->has('user_email')) {
            $newEmail = $request->input('user_email');
            $currentEmail = $user->user_email;

            if ($newEmail !== $currentEmail) {
                $token = sha1(Str::random(40));
                $user->setMeta('pending_email', $newEmail);
                $user->setMeta('email_token', $token);

                $confirmUrl = admin_url(TAXONOMY, 'confirmEmail', ['token' => $token]);

                $emailBody = "Xin chào $user->display_name, Bạn nhận được email này vì đã yêu cầu thay đổi địa chỉ email thành <strong>$newEmail</strong>.<br>
                            Nếu đây đúng là yêu cầu của bạn, vui lòng <a href='$confirmUrl'>nhấn vào đây để xác nhận</a>.";

                $result = send_email($newEmail, "[" . get_option('blogname') . "] Yêu cầu thay đổi địa chỉ email", $emailBody);

                if ($result === true) {
                    return back()->with('success', 'Email xác nhận đã được gửi tới địa chỉ mới. Vui lòng kiểm tra hộp thư.');
                } else {
                    return back()->with('error', 'Không thể gửi email xác nhận: ' . $result);
                }
            }
        }

        if ($request->has('admin_color')) {
            // Cập nhật lại lựa chọn mới vào database
            $selected_theme = $request->input('admin_color');
            update_user_meta($id, 'admin_color', $selected_theme);
        }

        // 2. Vòng lặp này tự động tương thích:
        // - Khi tắt plugin: $request->input('description') chỉ có 1 phần tử là ['description' => '...']
        // - Khi bật plugin: Nó tự động có thêm ['description' => '...', 'description_en' => '...']
        if ($request->has('description') && is_array($request->input('description'))) {
            foreach ($request->input('description') as $metaKey => $metaValue) {
                update_user_meta($id, $metaKey, $metaValue);
            }
        }

        // Lưu trạng thái hiển thị thanh công cụ ở frontend
        $adminBarFront = $request->has('admin_bar_front') ? '1' : '0';
        update_user_meta($id, 'admin_bar_front', $adminBarFront);

        $user->display_name = $request->display_name;
        $user->phone = $request->phone;
        $user->avatar = $request->avatar;
        $user->setMeta('locale', $request->input('locale', 'site-default')); // Lưu ngôn ngữ   

        // Cập nhật mật khẩu nếu được cung cấp
        if ($request->filled('user_pass')) {
            $user->user_pass = Hash::make($request->user_pass);
        }

        $user->save();
        return redirect(admin_url('profile', 'index'))->with('success', 'Thông tin người dùng đã được cập nhật thành công.');
    }

    public function confirmEmail(Request $request)
    {
        $token = $request->query('token');
        $user = BmAuth::user();

        $savedToken = $user->getMeta('email_token');
        $newEmail = $user->getMeta('pending_email');

        if (!$savedToken || !$newEmail || $savedToken !== $token) {
            return redirect()->back()->with('error', 'Liên kết không hợp lệ hoặc đã hết hạn.');
        }

        $user->user_email = $newEmail;
        $user->save();

        $user->deleteMeta('pending_email');
        $user->deleteMeta('email_token');

        return redirect()->back()->with('success', 'Địa chỉ email của bạn đã được cập nhật thành công!');
    }

    public function cancelPendingEmail()
    {
        $user = BmAuth::user();

        $user->deleteMeta('pending_email');
        $user->deleteMeta('email_token');

        return redirect()->back()->with('success', 'Đã hủy yêu cầu thay đổi email.');
    }

    // Đa phiên
    public function destroySessions(Request $request)
    {
        $user = BmAuth::user();

        $currentSessionId = session('session_id');
        $user->setMeta('session_ids', json_encode([$currentSessionId]));

        return back()->with('success', 'Đã đăng xuất khỏi các thiết bị khác.');
    }

    public function destroySingleSession(Request $request)
    {
        $sessionId = $request->input('session_id');
        $user = BmAuth::user();

        $sessions = json_decode($user->getMeta('session_ids', '[]'), true);
        $sessions = array_filter($sessions, fn($s) => $s['id'] !== $sessionId);
        $user->setMeta('session_ids', json_encode(array_values($sessions)));

        return response()->json(['status' => 'ok']);
    }

    public function destroyOtherSessions(Request $request)
    {
        $user = BmAuth::user();
        $currentSessionId = session('session_id');

        $sessions = json_decode($user->getMeta('session_ids', '[]'), true);
        $sessions = array_filter($sessions, fn($s) => $s['id'] === $currentSessionId);
        $user->setMeta('session_ids', json_encode(array_values($sessions)));

        return response()->json(['status' => 'ok']);
    }
}
