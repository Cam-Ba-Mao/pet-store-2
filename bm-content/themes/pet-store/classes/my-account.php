<?php
    use BmAdmin\Modules\User\Models\BmUser;
    use BmContent\Plugins\Woocommerce\Models\OrderModel;
    use BmAdmin\Core\Services\ZaloService;
    use BmAdmin\Core\Services\BmAuth;
    class PageAccount
    {
        protected $zalo;

        function __construct()
        {
            $this->index();
            $enabled = (int) get_option('zalo_login_enabled') === 1;

            if ($enabled) {
                $this->zalo = new ZaloService();
            }
        }
        
        function index()
        {
            add_action('page_style_page-templates/my-account', [$this, "pageAccountStyle"]);
            add_action('page_script_page-templates/my-account', [$this, "pageAccountScript"]);
            add_action('bm_content_page_my_account', [$this, "contentPageAccount"]);
            // add_action('bm_ajax_submit-form', [$this, "ajaxSubmitForm"]);
            // add_action('bm_ajax_submit-form', [$this, "ajaxConfirmEmail"]);
            // add_action('bm_ajax_submit-form', [$this, "ajaxSubmitForm"]);
            add_action('bm_ajax_upload_avatar', [$this, "ajaxUploadAvatar"]);
        }

        function ajaxUploadAvatar($request) 
        { 
            if (!BmAuth::check()) {
                return response()->json(['success' => false, 'message' => 'Chưa đăng nhập'], 401);
            }

            $request->validate([
                'avatar' => 'required|image|max:2048',
            ]);

            $user = BmAuth::user();
            $file = $request->file('avatar');

            // 🧩 Dùng helper để lấy thư mục upload
            $folderUpload = get_folder_upload('avatar'); // ví dụ: avatar/2025/10

            // Tạo tên file
            $filename = 'avatar_' . $user->id . '_' . time() . '.' . $file->getClientOriginalExtension();

            // Lưu file thật vào thư mục public/uploads
            $path = upload_path($folderUpload);
            $file->move($path, $filename);

            // Lưu đường dẫn tương đối vào DB
            $user->avatar = $folderUpload . '/' . $filename;
            $user->save();

            return response()->json([
                'success' => true,
                'message' => 'Đã cập nhật avatar thành công',
                'avatar_url' => upload_url($user->avatar), // Trả link ảnh mới về client
            ]);
        }


        function pageAccountStyle() {
            bm_enqueue_style('pikaday', get_template_directory_uri() . '/html/dist/css/pikaday.css', true);
            bm_enqueue_style('my-account', get_template_directory_uri() . '/html/dist/css/pages/account.min.css', true);
        }

        function pageAccountScript($id) {
            bm_enqueue_script('pikaday-js', get_template_directory_uri() . '/html/dist/js/pikaday.js', true);
            bm_enqueue_script('my-account-js', get_template_directory_uri() . '/html/dist/js/pages/account.min.js', true);
        }

        function contentPageAccount($id)
        {
            $data = \BmAdmin\Modules\Page\Models\PageModel::findOrFail($id)->toArray();
            if (empty($data)) {
                $data = [];
            }

            $userId = session('user_id');
            $pageID = get_page_id_by_template('page-templates/login');
            $link = $pageID ? get_page_link($pageID) : '';

            if (!$userId) {
                bm_flash('info', 'Bạn chưa đăng nhập!');
                bm_redirect($link);
            }

            $user = \BmAdmin\Modules\User\Models\BmUser::find($userId);
            $data['user'] = $user ? $user->toArray() : [];
            $pageAccountID = get_page_id_by_template('page-templates/my-account');
            $linkAccount = $pageAccountID ? get_page_link($pageAccountID) : '';
            
            if (!request()->filled('page')) {
                // Nếu có action query (xác nhận/hủy email)
                $action = request()->query('action');
                
                if ($action === 'confirm-email') {
                    $this->confirmEmail(request());
                } elseif ($action === 'cancel-email') {
                    $this->cancelPendingEmail();
                } elseif ($action === 'logout') {
                    $this->logout();
                }

                if (request()->isMethod('post')) {
                    $pageAccountID = get_page_id_by_template('page-templates/my-account');
                    $linkAccount = $pageAccountID ? get_page_link($pageAccountID) : '/tai-khoan';

                    request()->validate([
                        'email'      => 'required|email',
                        'full-name'  => 'required|string|max:255',
                    ]);

                    $user = BmUser::findOrFail($userId);

                    $newEmail = request()->input('email');
                    $currentEmail = $user->user_email;

                    // Nếu email thay đổi -> gửi mail xác nhận
                    if ($newEmail !== $currentEmail) {
                        $token = sha1(\Illuminate\Support\Str::random(40));

                        update_user_meta($userId, 'pending_email', $newEmail);
                        update_user_meta($userId, 'email_token', $token);

                        $confirmUrl = $linkAccount . "/?action=confirm-email&token={$token}";
                        $cancelUrl  = $linkAccount . "/?action=cancel-email";

                        $emailBody = "
                            Xin chào {$user->display_name},<br>
                            Bạn đã yêu cầu thay đổi địa chỉ email thành <strong>{$newEmail}</strong>.<br>
                            Vui lòng xác nhận tại đây: <a href='{$confirmUrl}'>Xác nhận email mới</a><br>
                            Nếu không phải bạn, hãy hủy tại đây: <a href='{$cancelUrl}'>Hủy yêu cầu</a>.
                        ";

                        $result = send_email($newEmail, "[" . get_option('blogname') . "] Xác nhận thay đổi email", $emailBody);

                        if ($result === true) {
                            bm_flash('success', 'Email xác nhận đã được gửi tới địa chỉ mới. Vui lòng kiểm tra hộp thư.');
                            bm_redirect($linkAccount);
                        } else {
                            bm_flash('success', 'Không thể gửi email xác nhận:' . $result);
                            bm_redirect($linkAccount);
                        }
                    }

                    // Nếu không đổi email -> update trực tiếp
                    $user->update([
                        'user_email'   => $newEmail,
                        'phone'        => request()->input('phone-number'),
                        'display_name' => request()->input('full-name'),
                    ]);

                    update_user_meta($userId, 'gender', request()->input('gender'));
                    update_user_meta($userId, 'birthday', request()->input('birthday'));

                    bm_flash('success', 'Đã cập nhật thông tin thành công');
                    bm_redirect($linkAccount);
                }
                // === Lấy thống kê đơn hàng ===
                $data['total_orders'] = OrderModel::where('user_id', $userId)->count();

                $data['total_paid'] = OrderModel::where('user_id', $userId)
                    ->where('status', 'completed')
                    ->sum('total'); // hoặc 'total' tùy tên cột bạn dùng
                get_template_part('template-parts/my-account/content', ['data' => $data]);
            } else {
                $page = request()->query('page');
                $paymentMethod = request()->query('payment_method');
                $orderID = request()->query('order_id');
                switch ($page) {
                    case 'my-order':
                    case 'don-hang-cua-toi':
                        $orders = \BmContent\Plugins\Woocommerce\Models\OrderModel::with(['items.product', 'paymentMethod'])
                                    ->where('user_id', $userId)
                                    ->orderBy('id', 'desc')
                                    ->get();
                        // Chia đơn theo trạng thái enum
                        $data['orders_all'] = $orders;
                        $data['orders_pending'] = $orders->where('status', 'pending');
                        $data['orders_processing'] = $orders->where('status', 'processing');
                        $data['orders_completed'] = $orders->where('status', 'completed');
                        $data['orders_cancelled'] = $orders->where('status', 'cancelled');

                        // $data['orders'] = $orders;
                        if ($paymentMethod) {
                            if (!$orderId) {
                                bm_flash('error', 'Không tìm thấy đơn hàng cần thanh toán lại.');
                                bm_redirect('/tai-khoan?page=don-hang-cua-toi');
                            }
                            $order = OrderModel::find($orderId);
                            if (!$order || $order->user_id != session('user_id')) {
                                bm_flash('error', 'Đơn hàng không hợp lệ.');
                                bm_redirect('/tai-khoan?page=don-hang-cua-toi');
                            }
                            // Chỉ cho phép thanh toán lại nếu đơn vẫn chưa hoàn tất
                            if (!in_array($order->status, ['pending', 'failed'])) {
                                bm_flash('error', 'Đơn hàng này không thể thanh toán lại.');
                                bm_redirect('/tai-khoan?page=don-hang-cua-toi');
                            }

                            if ($order->payment_method === 'vnpay') {
                                // chuyển hướng tới cổng VNPay
                                bm_redirect('/thanh-toan-vnpay?order_id=' . $order->id);
                            } elseif ($order->payment_method === 'bank_transfer') {
                                bm_redirect('/thanh-toan-chuyen-khoan?order_id=' . $order->id);
                            } else {
                                bm_flash('error', 'Phương thức này không hỗ trợ thanh toán lại.');
                                bm_redirect('/tai-khoan?page=don-hang-cua-toi');
                            }
                        }
                        get_template_part('template-parts/my-account/my-orders/content', ['data' => $data]);
                        break;
                    case 'address':
                    case 'dia-chi-giao-hang':
                        if (request()->isMethod('post')) {
                            $shippingAddress = request()->input('shipping-address');
                            update_user_meta($userId, 'shipping_address', $shippingAddress);
                            bm_flash('success', 'Cập nhật địa chỉ giao hàng thành công!');
                            $linkShippingAddress = $linkAccount . '?page=dia-chi-giao-hang';
                            bm_redirect($linkShippingAddress);
                        }
                        get_template_part('template-parts/my-account/address/content', ['data' => $data]);
                        break;
                    case 'change-password':
                    case 'doi-mat-khau':
                        if (request()->isMethod('post')) {
                            $newPassword = request()->input('new-password');
                            $reNewPassword = request()->input('re-enter-new-password');
                            $oldPassword = request()->input('old-password');
                            $linkChangePass = $linkAccount . '?page=doi-mat-khau';

                            // 1. Kiểm tra mật khẩu mới khớp
                            if ($newPassword !== $reNewPassword) {
                                bm_flash('error', 'Mật khẩu mới không khớp!');
                                bm_redirect($linkChangePass);
                            }

                            $hashed = $user->user_pass;

                            if ($hashed && substr($hashed, 0, 4) === '$2y$') {
                                // Bcrypt
                                $checkOld = \Illuminate\Support\Facades\Hash::check($oldPassword, $hashed);
                            } else {
                                // Plaintext (hoặc MD5 cũ)
                                $checkOld = ($oldPassword === $hashed);
                            }

                            if ($checkOld) {
                                // update sang Bcrypt
                                $user->user_pass = \Illuminate\Support\Facades\Hash::make($newPassword);
                                $user->save();

                                bm_flash('success', 'Đổi mật khẩu thành công!');
                                bm_redirect($linkChangePass);
                            } else {
                                bm_flash('error', 'Mật khẩu cũ không đúng!');
                                bm_redirect($linkChangePass);
                            }

                        }
                        get_template_part('template-parts/my-account/change-password/content', ['data' => $data]);
                        break;
                    default:
                        bm_redirect($linkAccount);
                        break;
                }
            }
        }

        function ajaxSubmitForm($request) {           
            $user_id = session('user_id');
            if (!$user_id) {
                return response()->json(['success' => false, 'message' => 'Chưa đăng nhập'], 401);
            }

            $request->validate([
                'email'      => 'required|email',
                'full-name'  => 'required|string|max:255',
            ]);

            $user = BmUser::findOrFail($user_id);

            $newEmail = $request->input('email');
            $currentEmail = $user->user_email;

            // Nếu email thay đổi -> gửi mail xác nhận
            if ($newEmail !== $currentEmail) {
                $token = sha1(\Illuminate\Support\Str::random(40));

                update_user_meta($user_id, 'pending_email', $newEmail);
                update_user_meta($user_id, 'email_token', $token);

                $pageID = get_page_id_by_template('page-templates/my-account');
                $link = $pageID ? get_page_link($pageID) : '/tai-khoan';

                $confirmUrl = $link . "/?action=confirm-email&token={$token}";
                $cancelUrl  = $link . "/?action=cancel-email";

                $emailBody = "
                    Xin chào {$user->display_name},<br>
                    Bạn đã yêu cầu thay đổi địa chỉ email thành <strong>{$newEmail}</strong>.<br>
                    Vui lòng xác nhận tại đây: <a href='{$confirmUrl}'>Xác nhận email mới</a><br>
                    Nếu không phải bạn, hãy hủy tại đây: <a href='{$cancelUrl}'>Hủy yêu cầu</a>.
                ";

                $result = send_email($newEmail, "[" . get_option('blogname') . "] Xác nhận thay đổi email", $emailBody);

                if ($result === true) {
                    return response()->json([
                        'success' => true,
                        'message' => 'Email xác nhận đã được gửi tới địa chỉ mới. Vui lòng kiểm tra hộp thư.'
                    ]);
                } else {
                    return response()->json([
                        'success' => false,
                        'message' => 'Không thể gửi email xác nhận: ' . $result
                    ]);
                }
            }

            // Nếu không đổi email -> update trực tiếp
            $user->update([
                'user_email'   => $newEmail,
                'phone'        => $request->input('phone-number'),
                'display_name' => $request->input('full-name'),
            ]);

            update_user_meta($user_id, 'gender', $request->input('gender'));
            update_user_meta($user_id, 'birthday', $request->input('birthday'));

            return response()->json([
                'success' => true,
                'message' => 'Đã cập nhật thông tin thành công',
            ]);
        }


        public function confirmEmail($request)
        {
            $token = $request->query('token');
            $id = session('user_id');
            $user = BmUser::findOrFail($id);

            $savedToken = $user->getMeta('email_token');
            $newEmail = $user->getMeta('pending_email');

            if (!$savedToken || !$newEmail || $savedToken !== $token) {
                return redirect()->back()->with('error', 'Liên kết không hợp lệ hoặc đã hết hạn.');
            }

            $user->user_email = $newEmail;
            $user->save();

            $user->deleteMeta('pending_email');
            $user->deleteMeta('email_token');

            $pageID = get_page_id_by_template('page-templates/my-account');
            $link = $pageID ? get_page_link($pageID) : '/tai-khoan';

            bm_flash('success', 'Địa chỉ email của bạn đã được cập nhật thành công!');
            bm_redirect($link);
        }


        public function cancelPendingEmail()
        {
            $id = session('user_id');
            $user = BmUser::findOrFail($id);

            $user->deleteMeta('pending_email');
            $user->deleteMeta('email_token');

            $pageID = get_page_id_by_template('page-templates/my-account');
            $link = $pageID ? get_page_link($pageID) : '/tai-khoan';
            $link = strtok($link, '?'); // đảm bảo bỏ query string
            bm_flash('success', 'Đã hủy yêu cầu thay đổi email.');
            bm_redirect($link);
        }

        function logout()
        {
            BmAuth::logout();
            bm_cart()->resetSyncFlag();
            

            // Chuyển hướng về trang đăng nhập
            $pageLoginID = get_page_id_by_template('page-templates/login');
            $linkLogin = $pageLoginID ? get_page_link($pageLoginID) : '/';
            bm_redirect($linkLogin);
        }
    }

    new PageAccount;