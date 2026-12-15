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
    'Nội dung này được bảo mật' => 'This content is protected',
    'Vui lòng nhập mật khẩu để xem tiếp.' => 'Please enter the password to continue viewing.',
    'Xác nhận' => 'Confirm',
    'Bài viết không yêu cầu mật khẩu.' => 'This post does not require a password.',
    'Mật khẩu chính xác!' => 'Password is correct!',
    'Mật khẩu không chính xác, vui lòng thử lại.' => 'Incorrect password, please try again.',
];