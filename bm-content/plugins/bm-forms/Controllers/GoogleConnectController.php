<?php
namespace BmContent\Plugins\BMForms\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Routing\Controller;
use Google\Client;
use Illuminate\Http\Request;
use Google\Service\Oauth2;

class GoogleConnectController extends Controller
{
    /**
     * Khởi tạo Google Client với cấu hình lấy từ Options DB
     */
    protected function getGoogleClient()
    {
        $clientId     = get_option('bm_forms_google_client_id');
        $clientSecret = get_option('bm_forms_google_client_secret');

        $client = new Client();
        $client->setClientId($clientId);
        $client->setClientSecret($clientSecret);
        $client->setRedirectUri((string) admin_url(TAXONOMY, 'googlesheet', 'callback'));

        return $client;
    }

    public function connect()
    {
        $clientId     = get_option('bm_forms_google_client_id');
        $clientSecret = get_option('bm_forms_google_client_secret');

        // Kiểm tra xem đã điền Client ID và Client Secret chưa
        if (empty($clientId) || empty($clientSecret)) {
            return redirect(admin_url(TAXONOMY, 'settings'))
                ->with('error', 'Vui lòng cấu hình Google Client ID và Client Secret trước khi kết nối!');
        }

        $client = $this->getGoogleClient();
        $client->setAccessType('offline');
        $client->setPrompt('consent');

        // Scopes
        $client->setScopes([
            'https://www.googleapis.com/auth/spreadsheets',
            'https://www.googleapis.com/auth/gmail.send',
            'https://www.googleapis.com/auth/userinfo.email',
        ]);

        $authUrl = $client->createAuthUrl();

        return view('bm-forms::admin.google.connect', compact('authUrl'));
    }

    public function callback(Request $request)
    {
        if (!$request->has('code')) {
            return redirect(admin_url(TAXONOMY, 'googlesheet', 'connect'))->with('error', 'Không nhận được mã xác thực Google.');
        }

        try {
            $client = $this->getGoogleClient();
            $token = $client->fetchAccessTokenWithAuthCode($request->code);

            if (!empty($token['error'])) {
                return redirect(admin_url(TAXONOMY, 'googlesheet', 'connect'))->with('error', 'Google trả về lỗi: ' . $token['error']);
            }

            $client->setAccessToken($token);

            // Lấy email từ Google
            $oauth2 = new Oauth2($client);
            $userinfo = $oauth2->userinfo->get();
            $email = $userinfo->email ?? null;

            if (!$email) {
                return redirect(admin_url(TAXONOMY, 'googlesheet', 'connect'))->with('error', 'Không lấy được email từ Google.');
            }

            // Lưu email & token vào DB
            update_option('bm_forms_google_connected_email', $email);
            update_option('bm_forms_google_access_token', $token['access_token'] ?? null);
            update_option('bm_forms_google_refresh_token', $token['refresh_token'] ?? null);

            return redirect(admin_url(TAXONOMY, 'googlesheet', 'connect'))
                ->with('success', 'Kết nối Gmail thành công!');

        } catch (\Exception $e) {
            return redirect(admin_url(TAXONOMY, 'googlesheet', 'connect'))
                ->with('error', 'Có lỗi xảy ra: ' . $e->getMessage());
        }
    }

    public function disconnect()
    {
        $accessToken  = get_option('bm_forms_google_access_token');
        $refreshToken = get_option('bm_forms_google_refresh_token');

        if ($accessToken || $refreshToken) {
            $client = $this->getGoogleClient();

            if ($accessToken) {
                try {
                    $client->revokeToken($accessToken);
                } catch (\Exception $e) {}
            }

            if ($refreshToken) {
                try {
                    $client->revokeToken($refreshToken);
                } catch (\Exception $e) {}
            }
        }

        // Xóa thông tin kết nối trong DB
        delete_option('bm_forms_google_connected_email');
        delete_option('bm_forms_google_access_token');
        delete_option('bm_forms_google_refresh_token');

        return redirect(admin_url(TAXONOMY, 'googlesheet', 'connect'))
            ->with('success', 'Đã hủy kết nối tài khoản Gmail.');
    }
}