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
    'Nội dung này được bảo mật' => 'Dieser Inhalt ist geschützt',
    'Vui lòng nhập mật khẩu để xem tiếp.' => 'Bitte geben Sie das Passwort ein, um fortzufahren.',
    'Xác nhận' => 'Bestätigen',
    'Bài viết không yêu cầu mật khẩu.' => 'Dieser Beitrag benötigt kein Passwort.',
    'Mật khẩu chính xác!' => 'Passwort ist richtig!',
    'Mật khẩu không chính xác, vui lòng thử lại.' => 'Falsches Passwort, bitte versuchen Sie es erneut.',
];