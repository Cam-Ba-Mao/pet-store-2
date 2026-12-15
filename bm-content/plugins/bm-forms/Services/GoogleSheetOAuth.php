<?php

namespace BmContent\Plugins\BMForms\Services;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

class GoogleSheetOAuth
{
    public $client;

    private static $googleClientID = get_option('bm_forms_google_client_id');
    private static $googleClientSecret = get_option('bm_forms_google_client_secret');
    private static $tableConnect = 'bm_googlesheet_connections';
    private static $instance;

    public static function setInstance(\Google_Client $instance = null) {
        self::$instance = $instance;
    }

    public static function getInstance() {
        if (is_null(self::$instance)) {
            self::auth();
        }

        return self::$instance;
    }

    public static function getTokenByCode($code) {
        $client = new \Google_Client();
        $client->setClientId(self::$googleClientID);
        $client->setClientSecret(self::$googleClientSecret);
        $client->setRedirectUri('');
        $client->setScopes(\Google_Service_Sheets::DRIVE);
        $client->setAccessType('offline');
        $client->setPrompt('select_account consent');

        $accessToken = $client->fetchAccessTokenWithAuthCode($code);
        if (array_key_exists('error', $accessToken)) {
            $message = isset($accessToken['error_description']) && !empty($accessToken['error_description']) ? $accessToken['error_description'] : 'An unknown error :( !!!!';
            return [
                'status' => 'error',
                'msg' => $message
            ];
        } else {
            $client->setAccessToken($accessToken);
            $accessToken = $client->getAccessToken();
            $dataID = self::updateToken($accessToken);

            return [
                'status' => 'success',
                'msg' => 'Get token successfully'
            ];
        }
    }

    public static function updateToken($accessToken) {
        update_option('bmform_gs_token', $accessToken);
    }

    public static function deleteToken() {
        delete_option('bmform_gs_token');
    }

    public static function auth() {
        $tokenData = get_option('bmform_gs_token', false);

        if ($tokenData) {

            if (!isset($tokenData['refresh_token']) || empty($tokenData['refresh_token'])) {
                echo ("Auth, Invalid OAuth2 access token");
                exit();
            }

            try {
                $client = new \Google_Client();
                $client->setClientId(self::$googleClientID);
                $client->setClientSecret(self::$googleClientSecret);
                $client->setScopes(\Google_Service_Sheets::DRIVE);
                $client->setAccessType('offline');
                $client->setPrompt('select_account consent');
                $client->setAccessToken($tokenData);
                $isExpired = $client->isAccessTokenExpired();

                if ($isExpired) {
                    $refreshToken = $client->getRefreshToken();
                    $client->fetchAccessTokenWithRefreshToken($client->getRefreshToken());
                    $accessToken = $client->getAccessToken();

                    self::updateToken($accessToken);
                }

                self::setInstance($client);
            } catch (Exception $e) {
                echo $e->getMessage();
                exit();
            }
        }
    }

    public static function getUserInfo() {
        try {
            $client = self::getInstance();

            if (!$client) {
                return false;
            }

            $service = new \Google_Service_Oauth2($client);
            $user = $service->userinfo->get();
        } catch (Exception $e) {
            return false;
        }

        return $user;
    }

    public static function getGoogleAccountEmail() {
        $googleAccount = self::getUserInfo();

        if ($googleAccount) {
            return $googleAccount->email;
        } else {
            return '';
        }
    }

    public static function getConnectInfo($id) {
        return Db::table(self::$tableConnect)->select()->where([
            ['id', '=', $id]
        ])->first();
    }

    public static function addRow($id, ...$data) {
        try {
            $dataConnect = self::getConnectInfo($id);

            if (!is_null($dataConnect) && is_array($data) && count($data) > 0) {
                $spreadSheetId = $dataConnect->sheet_id;
                $googleSheetTabName = $dataConnect->sheet_tab_name;
                $sheetTabID = $dataConnect->sheet_tab_id;
                $status = $dataConnect->status;

                if ((bool)$status === false) return;

                $client = self::getInstance();

                $service = new \Google_Service_Sheets($client);

                $range = $googleSheetTabName . '!A:Z';

                $params = [
                    'valueInputOption' => 'RAW'
                ];

                $dataInsert = [];
                foreach ($data as $value) {
                    if (is_array($value)) {
                        $dataInsert = array_merge($dataInsert, $value);
                    } else {
                        array_push($dataInsert, $value);
                    }
                }

                $dt = Carbon::now('Asia/Ho_Chi_Minh');
                $dataInsert[] = $dt->format('Y-m-d');
                $dataInsert[] = $dt->format('H:i:s');

                $body = new \Google_Service_Sheets_ValueRange([
                    'values' => [$dataInsert]
                ]);

                $result = $service->spreadsheets_values->append($spreadSheetId, $range, $body, $params);
                return $result->getUpdates()->getUpdatedCells();
            }
        } catch (Exception $e) {
            // Add Logger
            echo 'Error';
            $message = 'Error add row: ' . $e->getMessage();
        }

        return false;
    }

}
