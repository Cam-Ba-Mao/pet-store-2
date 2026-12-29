<?php
namespace BmAdmin\Modules\User\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use BmAdmin\Core\Services\BmAuth;
use BmAdmin\Modules\LostPassword\Controllers\LostPasswordController;
use Illuminate\Http\Request;
use BmAdmin\Modules\User\Models\BmUser;
use BmAdmin\Modules\User\Models\BmRole;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Carbon\Carbon;

class UserController extends BaseController
{
    public function index(Request $request) {
        if ($redirect = $this->redirectPostToGet($request, ['ids', 'keyword', 'new_role', 'action'])) {
            return $redirect;
        }

        $users = BmUser::query();

        if ($request->filled('keyword')) {
            $keyword = trim($request->input('keyword'));
            $users->where(function ($q) use ($keyword) {
                $q->where('display_name', 'like', "%{$keyword}%")
                ->orWhere('user_login', 'like', "%{$keyword}%")
                ->orWhere('user_email', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('role')) {
            $users->where('role_key', $request->role);
        }

        if ($request->filled('orderby') && $request->filled('order')) {
            $users->orderBy($request->input('orderby'), $request->input('order'));
        }

        if ($request->filled('new_role') && $request->new_role != 0 && is_array($request->ids)) {
            $notification = '';
            abort_unless($this->isAdministrator(), 403, 'Chỉ quản trị viên được đổi vai trò.');

            if (!BmRole::where('role_key', $request->new_role)->exists()) {
                return redirect(admin_url(TAXONOMY))->with('error', 'Vai trò không hợp lệ.');
            }

            if (is_array($request->ids)) {
                // Bỏ qua chính mình, để website luôn còn quản trị viên
                BmUser::whereIn('id', $request->ids)->where('id', '!=', session('user_id'))->update(['role_key' => $request->new_role]);
                $notification = 'Đã cập nhập quyền người dùng thành công';
                BmAuth::expireCookieRFM();
                return redirect(admin_url(TAXONOMY))->with('success', $notification);
            } else {
                return redirect(admin_url(TAXONOMY))->with('error', 'Vui lòng chọn ít nhất một mục để thực hiện thao tác');
            }
        }

        if ($redirect = $this->bulkAction($request)) {
            return $redirect;
        }
        
        $data = $users->with('role')->paginate(20)->appends($request->query());
        $emailAdmin = get_option('admin_email');

        \BmAdmin\Modules\User\Classes\UserTableHook::init(); // Khởi tạo các hook cho bảng người dùng

        return view('user::index', compact('data', 'emailAdmin'));
    }

    public function create() {
        $roles = BmRole::all();
        $user = new BmUser(); // khởi tạo object rỗng;
        $folderUpload = get_folder_upload(TAXONOMY);

        // Lấy vai trò mặc định từ cấu hình hệ thống (mặc định là 'subscriber' nếu chưa có)
        $defaultRole = get_option('default_role', 'subscriber');

        return view('user::create', compact('user', 'roles', 'folderUpload', 'defaultRole'));
    }

    public function store(Request $request) {
        try {
            $request->validate([
                'user_login' => 'required|min:3|unique:bm_users',
                'user_email' => 'required|email|unique:bm_users',
                'display_name' => 'required|min:2',
                'phone' => 'nullable|string|max:20',
                'role_key' => 'nullable|exists:bm_roles,role_key',
                'user_pass' => 'nullable|string|min:8',
                // Kiểm tra role_key tồn tại trong bảng bm_roles.
            ], [
                'user_login.required' => 'Vui lòng nhập tên người dùng.',
                'user_login.min' => 'Tên người dùng phải có ít nhất :min ký tự.',
                'user_login.unique' => 'Tên người dùng đã tồn tại.',

                'user_email.required' => 'Vui lòng nhập email.',
                'user_email.email' => 'Email không đúng định dạng.',
                'user_email.unique' => 'Email này đã được sử dụng.',

                'display_name.required' => 'Vui lòng nhập tên hiển thị.',
                'display_name.min' => 'Tên hiển thị phải có ít nhất :min ký tự.',

                'phone.max' => 'Số điện thoại không được vượt quá :max ký tự.',

                'role_key.exists' => 'Vai trò không hợp lệ.',
                'user_pass.min' => 'Mật khẩu phải có ít nhất :min ký tự.',
            ]);

            // Chỉ quản trị viên được chọn vai trò, người khác tạo ra thành viên với vai trò mặc định
            $roleKey = $this->isAdministrator() ? $request->input('role_key') : null;
            $roleKey = $roleKey ?: 'subscriber';

            $user = new BmUser();
            $user->user_login = $request->user_login;
            $user->user_email = $request->user_email;
            $user->display_name = $request->display_name;
            $user->phone = $request->phone;
            $user->role_key = $roleKey;
            $user->user_status = 'active';
            $user->user_registered = Carbon::now();
            $user->avatar = $request->avatar;
            
            // Tạo mật khẩu ngẫu nhiên nếu không được cung cấp
            $password = $request->user_pass ?? Str::random(24);
            $user->user_pass = Hash::make($password);

            if (!$user->save()) {
                \Log::error('Không thể lưu user.');
                return redirect()->back()->with('error', 'Không thể lưu người dùng. Vui lòng thử lại.');
            }

            $user->setMeta('locale', $request->input('locale', 'site-default')); // Lưu ngôn ngữ

            // Gửi email thông báo nếu được yêu cầu
            // Giống WordPress: gửi liên kết để người dùng tự đặt mật khẩu, không gửi mật khẩu qua email
            if ($request->has('send_user_notification')) {
                $blogName = e(get_option('blogname'));
                $setUrl = LostPasswordController::createResetUrl($user, 60 * 24);
                $result = send_email($user->user_email, '[' . get_option('blogname') . '] Tài khoản của bạn',
                    "Tài khoản của bạn tại {$blogName} đã được tạo.<br>
                    Tên người dùng: " . e($user->user_login) . "<br>
                    Để đặt mật khẩu, truy cập vào <a href='{$setUrl}'>liên kết này</a>. Liên kết có hiệu lực trong 24 giờ.");

                if ($result !== true) {
                    \Log::error('Không gửi được email cho người dùng mới: ' . $result);
                    return redirect(admin_url('user', 'index'))->with('error', 'Đã tạo người dùng nhưng không gửi được email. Hãy kiểm tra cấu hình SMTP.');
                }
            }

            return redirect(admin_url('user', 'index'))->with('success', 'Người dùng đã được tạo thành công.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e; // Để Laravel hiện lỗi cạnh từng ô nhập
        } catch (\Exception $e) {
            \Log::error('Lỗi khi tạo user: ' . $e->getMessage());
            return redirect()->back()->withInput()->with('error', 'Có lỗi xảy ra: ' . $e->getMessage());
        }
    }

    public function edit($id) {
        $user = BmUser::with('metas')->findOrFail($id);
        $this->guardAdministrator($user);
        $user->meta = (object) $user->getAllMeta();
        $roles = BmRole::all();
        $folderUpload = get_folder_upload(TAXONOMY);
        return view('user::edit', compact('user', 'roles', 'folderUpload'));        
    }

    public function update(Request $request, $id) {
        $user = BmUser::findOrFail($id);
        $this->guardAdministrator($user);
        
        $request->validate([
            'user_email' => 'required|email|unique:bm_users,user_email,' . $id,
            'display_name' => 'required|min:2',
            'phone' => 'nullable|string|max:20',
            'role_key' => 'nullable|exists:bm_roles,role_key',
            'user_pass' => 'nullable|string|min:8',
        ]);

        // Chỉ quản trị viên được đổi vai trò. Không ai tự hạ vai trò của mình, để website luôn còn quản trị viên
        $canChangeRole = $this->isAdministrator() && !$this->isSelf($user) && $request->filled('role_key');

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

        save_admin_color_scheme($id, $request->input('admin_color'));

        $user->user_email = $request->user_email;
        $user->display_name = $request->display_name;
        $user->phone = $request->phone;
        $user->avatar = $request->avatar;
        if ($canChangeRole) {
            $user->role_key = $request->role_key;
        }
        $user->setMeta('locale', $request->input('locale', 'site-default')); // Lưu ngôn ngữ

        // Cập nhật mật khẩu nếu được cung cấp
        if ($request->filled('user_pass')) {
            $user->user_pass = Hash::make($request->user_pass);
        }

        if ($user->isDirty('role_key')) BmAuth::expireCookieRFM();
        $user->save();

        if ($request->filled('user_pass')) {
            BmAuth::revokeSessions($user);
        }

        return redirect(admin_url('user', 'index'))->with('success', 'Thông tin người dùng đã được cập nhật thành công.');
    }

    public function delete($id) {
        $user = BmUser::findOrFail($id);
        $this->guardAdministrator($user);

        if ($this->isSelf($user)) {
            return redirect(admin_url('user', 'index'))->with('error', 'Bạn không thể xóa tài khoản của chính mình.');
        }
        
        // Xóa avatar nếu có
        if ($user->avatar && Storage::exists('public/uploads/avatars/' . $user->avatar)) {
            Storage::delete('public/uploads/avatars/' . $user->avatar);
        }
        
        $user->delete();
        BmAuth::expireCookieRFM();
        return redirect(admin_url('user', 'index'))->with('success', 'Người dùng đã được xóa thành công.');
    }

    public function suspend($id) {
        $user = BmUser::findOrFail($id);
        $this->guardAdministrator($user);

        if ($this->isSelf($user)) {
            return redirect(admin_url('user', 'index'))->with('error', 'Bạn không thể đình chỉ tài khoản của chính mình.');
        }

        $user->user_status = $user->user_status === 'active' ? 'suspended' : 'active';
        $user->save();
        BmAuth::expireCookieRFM();
        
        $status = $user->user_status === 'active' ? 'kích hoạt' : 'đình chỉ';
        return redirect(admin_url('user', 'index'))->with('success', "Người dùng đã được {$status} thành công.");
    }

    protected function isAdministrator(): bool
    {
        return session('user_role') === 'administrator';
    }

    protected function isSelf(BmUser $user): bool
    {
        return (int) $user->id === (int) session('user_id');
    }

    /** Chỉ quản trị viên được sửa, khóa hoặc xóa tài khoản quản trị viên khác */
    protected function guardAdministrator(BmUser $user): void
    {
        abort_if($user->role_key === 'administrator' && !$this->isAdministrator(), 403, 'Bạn không có quyền thay đổi tài khoản quản trị viên.');
    }

    protected function bulkAction($request=null)
    {
        // Hành động hàng loạt
        if ($request->filled('action')) {
            $action = $request->input('action');
            $notification = '';
            if (is_array($request->ids)) {
                foreach ($request->ids as $id) {
                    $target = BmUser::find($id);
                    if (!$target || $this->isSelf($target)) continue; // Bỏ qua tài khoản của chính mình
                    $this->guardAdministrator($target);

                    switch ($action) {
                        case 'actived':
                            BmUser::where('id', $id)->update(['user_status' => 'active']);
                            $notification = 'Người dùng đã được kích hoạt thành công.';
                            break;
                        case 'suspend':
                            BmUser::where('id', $id)->update(['user_status' => 'suspended']);
                            $notification = 'Đã định chỉ người dùng thành công';
                            break;
                        case 'delete':
                            $user = BmUser::where('id', $id);
                            $user->delete();
                            $notification = 'Đã xóa người dùng thành công';
                            break;
                        default:
                            return redirect(admin_url(TAXONOMY))->with('error', 'Hành động không hợp lệ');
                    }
                }
                BmAuth::expireCookieRFM();
                return redirect(admin_url(TAXONOMY))->with($notification ? 'success' : 'error', $notification ?: 'Không có người dùng nào được thay đổi. Bạn không thể thao tác trên tài khoản của chính mình.');
            } else {
                return redirect(admin_url(TAXONOMY))->with('error', 'Vui lòng chọn ít nhất một mục để thực hiện thao tác');
            }
        }
    }
}