<?php

namespace BmContent\Plugins\BMForms\Services;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Google\Client;
use Google\Service\Sheets;

class GoogleSheetService
{
    protected $client;
    protected $service;

    public function __construct()
    {
        $this->client = new Client();
        $this->client->setClientId(get_option('bm_forms_google_client_id'));
        $this->client->setClientSecret(get_option('bm_forms_google_client_secret')); // Sửa lỗi thừa dấu ';'
        $this->client->setAccessType('offline');

        // Đồng bộ key prefix bm_forms_
        $refreshToken = get_option('bm_forms_google_refresh_token');

        if (!$refreshToken) {
            throw new \Exception('Missing Google refresh token.');
        }

        // Lấy access token từ refresh token
        $token = $this->client->fetchAccessTokenWithRefreshToken($refreshToken);

        // Nếu lỗi
        if (isset($token['error'])) {
            throw new \Exception('FetchAccessToken error: ' . $token['error']);
        }

        // Set access token để dùng API Sheets
        $this->client->setAccessToken($token);

        // Lưu lại access token mới nếu muốn
        if (!empty($token['access_token'])) {
            update_option('bm_forms_google_access_token', $token['access_token']);
        }

        // Service
        $this->service = new Sheets($this->client);
    }

    /**
     * Append value vào tab
     */
    public function append($sheetId, $tabName, $values = [])
    {
        $body = new \Google\Service\Sheets\ValueRange([
            'values' => [$values]
        ]);

        return $this->service->spreadsheets_values->append(
            $sheetId,
            $tabName,
            $body,
            ['valueInputOption' => 'RAW']
        );
    }

    /**
     * Append kèm header nếu tab đang trống
     */
    public function appendWithHeader($sheetId, $tabName, $headers = [], $values = [])
    {
        if ($this->isTabEmpty($sheetId, $tabName)) {
            // Thêm header vào dòng 1
            $this->append($sheetId, $tabName, $headers);
        }

        // Thêm dữ liệu vào các dòng sau
        return $this->append($sheetId, $tabName, $values);
    }

    /**
     * Lấy tất cả dữ liệu trong tab
     */
    public function getValues($sheetId, $tabName)
    {
        $range = $tabName . '!A:Z'; // lấy nhiều cột
        $response = $this->service->spreadsheets_values->get($sheetId, $range);
        return $response->getValues() ?? [];
    }

    /**
     * Kiểm tra tab có trống không
     */
    public function isTabEmpty($sheetId, $tabName)
    {
        $values = $this->getValues($sheetId, $tabName);
        return empty($values); // Trống → true
    }

    /**
     * Clear toàn bộ tab
     */
    public function clear($sheetId, $tabName)
    {
        $range = $tabName . '!A:Z';
        $this->service->spreadsheets_values->clear($sheetId, $range, new \Google\Service\Sheets\ClearValuesRequest());
        return true;
    }

    public function getService()
    {
        return $this->service;
    }
}