<?php

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}
/**
*  @Name: lang Global
*  @Version : 1.0
*  @Date upgrade : 10/09/2016 by Bá Mão
**/
return [
    'Nội dung này được bảo mật' => 'このコンテンツは保護されています',
    'Vui lòng nhập mật khẩu để xem tiếp.' => '続きを表示するにはパスワードを入力してください。',
    'Xác nhận' => '確認',
    'Bài viết không yêu cầu mật khẩu.' => 'この投稿にはパスワードは必要ありません。',
    'Mật khẩu chính xác!' => 'パスワードが正しいです！',
    'Mật khẩu không chính xác, vui lòng thử lại.' => 'パスワードが正しくありません。やり直してください。',
];