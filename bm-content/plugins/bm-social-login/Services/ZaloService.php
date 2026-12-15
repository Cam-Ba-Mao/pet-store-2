<?php

namespace BmContent\Plugins\BmSocialLogin\Services;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class ZaloService
{
    protected $appId;
    protected $appSecret;

    public function __construct()
    {
        $this->appId = get_option('bm_sl_zalo_app_id');
        $this->appSecret = get_option('bm_sl_zalo_client_secret');

        if (!$this->appId || !$this->appSecret) {
            throw new \Exception('Zalo App ID hoặc Secret chưa được cấu hình.');
        }
    }

    /**
     * Sinh URL đăng nhập Zalo (OAuth2 PKCE)
     */
    public function getAuthUrl($redirectUri)
    {
        $codeVerifier = bin2hex(random_bytes(64));
        session(['zalo_code_verifier' => $codeVerifier]);

        $codeChallenge = str_replace(['+', '/', '='], ['-', '_', ''],
            base64_encode(hash('sha256', $codeVerifier, true))
        );

        $state = Str::random(16);
        session(['zalo_state' => $state]);

        $url = "https://oauth.zaloapp.com/v4/permission?" . http_build_query([
            'app_id'         => $this->appId,
            'redirect_uri'   => $redirectUri,
            'code_challenge' => $codeChallenge,
            'state'          => $state,
        ]);

        return $url;
    }

    /**
     * Lấy Access Token từ Zalo
     */
    public function getAccessToken($code)
    {
        $code_verifier = session('zalo_code_verifier');

        $response = Http::withHeaders([
            'Content-Type' => 'application/x-www-form-urlencoded',
            'secret_key' => $this->appSecret,
        ])->asForm()->post('https://oauth.zaloapp.com/v4/access_token', [
            'app_id' => $this->appId,
            'grant_type' => 'authorization_code',
            'code' => $code,
            'code_verifier' => $code_verifier,
        ]);

        if ($response->failed()) {
            throw new \Exception("Zalo getAccessToken error: " . $response->body());
        }

        return $response->json();
    }

    /**
     * Lấy thông tin người dùng từ Access Token
     */
    public function getUserInfo($accessToken)
    {
        $userInfo = Http::withHeaders([
            'access_token' => $accessToken,
        ])->get('https://graph.zalo.me/v2.0/me', [
            'fields' => 'id,name,picture',
        ]);

        if ($userInfo->failed()) {
            throw new \Exception("Zalo getUserInfo error: " . $userInfo->body());
        }

        return $userInfo->json();
    }
}
