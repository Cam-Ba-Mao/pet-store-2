<?php
    use BmAdmin\Core\Services\BmAuth;
    use BmAdmin\Modules\User\Models\BmUser;
    use BmContent\Plugins\Woocommerce\Models\OrderModel;
    use BmContent\Plugins\Woocommerce\Services\OrderService;
    use BmContent\Plugins\Woocommerce\Services\VnpayService;
    use Illuminate\Support\Facades\Hash;
    use Illuminate\Support\Str;

    class PageAccount
    {
        function __construct()
        {
            add_action('page_style_page-templates/my-account', [$this, 'style']);
            add_action('page_script_page-templates/my-account', [$this, 'script']);
            add_action('bm_content_page_my_account', [$this, 'content']);
            add_action('bm_ajax_upload_avatar', [$this, 'uploadAvatar']);
        }

        function style()
        {
            bm_enqueue_style('pikaday', petstore_dist('css/pikaday.css'), true);
            bm_enqueue_style('my-account', petstore_dist('css/pages/account.min.css'), true);
        }

        function script()
        {
            bm_enqueue_script('pikaday-js', petstore_dist('js/pikaday.js'), true);
            bm_enqueue_script('my-account-js', petstore_dist('js/pages/account.min.js'), true);
        }

        function content()
        {
            $user = session('user_id') ? BmUser::find(session('user_id')) : null;

            if (!$user) {
                bm_flash('info', __('theme::my-account.login_required'));
                bm_redirect(petstore_login_url());
            }

            $isPost = request()->isMethod('post');
            $current = petstore_account_current();
            $tabs = petstore_account_tabs();

            if (!isset($tabs[$current])) {
                bm_redirect($tabs['profile'][0]);
            }

            switch ($current) {
                case 'orders':
                    $this->orders($user, $tabs['orders'][0]);
                    return;

                case 'address':
                    if ($isPost) {
                        update_user_meta($user->id, 'shipping_address', trim((string) request()->input('shipping-address')));
                        $this->done('success', __('theme::my-account.address_saved'), $tabs['address'][0]);
                    }
                    break;

                case 'password':
                    if ($isPost) {
                        $this->changePassword($user, $tabs['password'][0]);
                    }
                    break;

                default:
                    $this->profileAction($user, $tabs['profile'][0]);
                    if ($isPost) {
                        $this->saveProfile($user, $tabs['profile'][0]);
                    }
            }

            $this->render($user, $current);
        }

        private function render($user, $view, $data = [])
        {
            get_template_part('template-parts/my-account/content', ['user' => $user, 'view' => $view, 'view_data' => $data]);
        }

        private function done($type, $message, $url)
        {
            bm_flash($type, $message);
            bm_redirect($url);
        }

        /* Đơn hàng ------------------------------------------------------ */

        private function orders($user, $url)
        {
            $query = OrderModel::with(['items.product', 'paymentMethod'])->where('user_id', $user->id);
            $orderId = (int) request()->query('order_id');

            if (!$orderId) {
                $status = (string) request()->query('status');
                $counts = OrderModel::where('user_id', $user->id)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

                $this->render($user, 'orders', [
                    'url' => $url,
                    'status' => $status,
                    'counts' => $counts,
                    'orders' => $query->when($status, fn ($q) => $q->where('status', $status))
                        ->orderByDesc('id')->paginate(10)->appends(request()->query()),
                ]);
                return;
            }

            $order = $query->find($orderId);
            if (!$order) {
                $this->done('error', __('theme::my-account.order_not_found'), $url);
            }

            if (request()->query('action') === 'pay') {
                $method = $order->paymentMethod;
                if (!self::canPayOnline($order)) {
                    $this->done('error', __('theme::my-account.cannot_pay'), $url . '&order_id=' . $order->id);
                }
                bm_redirect(VnpayService::paymentUrl($order, $method, woocommerce_page_url('checkout-success')));
            }

            $this->render($user, 'order-detail', [
                'url' => $url,
                'order' => $order,
                'bank' => $order->status === 'pending' ? OrderService::bankInfo($order) : null,
                'canPay' => self::canPayOnline($order),
            ]);
        }

        /**
         * Đơn VNPay đang chờ thanh toán thì thanh toán lại được.
         * Đơn thanh toán lỗi đã trả hàng về kho nên khách cần đặt đơn mới.
         */
        static function canPayOnline($order)
        {
            $method = $order->paymentMethod;
            return $order->status === 'pending' && $method && $method->code === 'vnpay' && VnpayService::isConfigured($method);
        }

        /* Hồ sơ --------------------------------------------------------- */

        private function profileAction($user, $url)
        {
            switch (request()->query('action')) {
                case 'logout':
                    BmAuth::logout();
                    if (petstore_has_shop()) {
                        bm_cart()->resetSyncFlag();
                    }
                    bm_redirect(petstore_login_url());

                case 'confirm-email':
                    $token = (string) request()->query('token');
                    $saved = (string) $user->getMeta('email_token');
                    $email = $user->getMeta('pending_email');

                    if (!$saved || !$email || !hash_equals($saved, $token)) {
                        $this->done('error', __('theme::my-account.link_invalid'), $url);
                    }

                    $user->user_email = $email;
                    $user->save();
                    $user->deleteMeta('pending_email');
                    $user->deleteMeta('email_token');
                    $this->done('success', __('theme::my-account.email_changed'), $url);

                case 'cancel-email':
                    $user->deleteMeta('pending_email');
                    $user->deleteMeta('email_token');
                    $this->done('success', __('theme::my-account.email_cancelled'), $url);
            }
        }

        private function saveProfile($user, $url)
        {
            $email = trim((string) request()->input('email'));
            $name = trim((string) request()->input('full-name'));

            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->done('error', __('theme::my-account.profile_invalid'), $url);
            }
            if (BmUser::where('user_email', $email)->where('id', '!=', $user->id)->exists()) {
                $this->done('error', __('theme::my-account.email_exists'), $url);
            }

            $user->update(['phone' => request()->input('phone-number'), 'display_name' => $name]);
            update_user_meta($user->id, 'gender', request()->input('gender'));
            update_user_meta($user->id, 'birthday', request()->input('birthday'));

            if ($email === $user->user_email) {
                $this->done('success', __('theme::my-account.profile_saved'), $url);
            }

            // Email mới chỉ được dùng sau khi khách bấm xác nhận trong thư
            $token = sha1(Str::random(40));
            update_user_meta($user->id, 'pending_email', $email);
            update_user_meta($user->id, 'email_token', $token);

            $body = 'Xin chào ' . e($name) . ',<br>'
                . 'Bạn đã yêu cầu thay đổi địa chỉ email thành <strong>' . e($email) . '</strong>.<br>'
                . "Vui lòng xác nhận tại đây: <a href='{$url}?action=confirm-email&token={$token}'>Xác nhận email mới</a><br>"
                . "Nếu không phải bạn, hãy hủy tại đây: <a href='{$url}?action=cancel-email'>Hủy yêu cầu</a>.";

            $sent = send_email($email, '[' . get_option('blogname') . '] Xác nhận thay đổi email', $body) === true;
            $this->done($sent ? 'success' : 'error', __('theme::my-account.' . ($sent ? 'email_sent' : 'email_failed')), $url);
        }

        private function changePassword($user, $url)
        {
            $new = (string) request()->input('new-password');
            $old = (string) request()->input('old-password');
            $hashed = (string) $user->user_pass;

            if ($new === '' || $new !== (string) request()->input('re-enter-new-password')) {
                $this->done('error', __('theme::my-account.password_mismatch'), $url);
            }

            // Tài khoản cũ có thể chưa mã hóa bằng Bcrypt
            $valid = str_starts_with($hashed, '$2y$') ? Hash::check($old, $hashed) : $old === $hashed;
            if (!$valid) {
                $this->done('error', __('theme::my-account.password_wrong'), $url);
            }

            $user->user_pass = Hash::make($new);
            $user->save();
            $this->done('success', __('theme::my-account.password_changed'), $url);
        }

        function uploadAvatar($request)
        {
            if (!BmAuth::check()) {
                return response()->json(['success' => false, 'message' => __('theme::my-account.login_required')], 401);
            }

            $request->validate(['avatar' => 'required|image|max:2048']);

            $user = BmAuth::user();
            $file = $request->file('avatar');
            $folder = get_folder_upload('avatar'); // ví dụ: avatar/2025/10
            $name = 'avatar_' . $user->id . '_' . time() . '.' . $file->getClientOriginalExtension();

            $file->move(upload_path($folder), $name);
            $user->avatar = $folder . '/' . $name;
            $user->save();

            return response()->json([
                'success' => true,
                'message' => __('theme::my-account.avatar_saved'),
                'avatar_url' => upload_url($user->avatar),
            ]);
        }
    }

    new PageAccount;
