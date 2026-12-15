<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
} 

if (!function_exists('send_email')) {
    /**
     * Gửi email đơn giản
     *
     * @param string|array $to       Địa chỉ nhận (chuỗi hoặc mảng)
     * @param string       $subject  Tiêu đề email
     * @param string       $body     Nội dung email (HTML hoặc plain text)
     * @param array        $options  Các tùy chọn thêm: ['attachments' => [...]]
     * @return bool|string Trả về true nếu thành công, hoặc thông báo lỗi nếu thất bại
     */
    function send_email($to, string $subject, string $body, array $options = [])
    {
        try {
            \Illuminate\Support\Facades\Mail::send([], [], function ($message) use ($to, $subject, $body, $options) {
                $message->to($to)
                        ->subject($subject)
                        ->html($body);

                // Đính kèm file (nếu có)
                if (!empty($options['attachments']) && is_array($options['attachments'])) {
                    foreach ($options['attachments'] as $filePath) {
                        $message->attach($filePath);
                    }
                }

                // Cc/Bcc (nếu có)
                if (!empty($options['cc'])) {
                    $message->cc($options['cc']);
                }

                if (!empty($options['bcc'])) {
                    $message->bcc($options['bcc']);
                }

                // Reply-to (nếu có)
                if (!empty($options['reply_to'])) {
                    $message->replyTo($options['reply_to']);
                }
            });

            return true;
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }
}

// $result = send_email(
//     'cambamao98@gmail.com',
//     'Tiêu đề test',
//     '<h1>Xin chào</h1><p>Đây là nội dung gửi thử email</p>',
//     [
//         'attachments' => [public_path('uploads/test.pdf')],
//         'cc' => ['abc@gmail.com'],
//         'bcc' => ['hidden@example.com'],
//         'reply_to' => 'support@example.com',
//     ]
// );

// if ($result === true) {
//     echo 'Gửi email thành công';
// } else {
//     echo 'Lỗi: ' . $result;
// }

if (!function_exists('sendEmailUsingTemplate')) {
    function sendEmailUsingTemplate($templateName, $recipients, $data = []) {
        try {
            // Thay vì để nó tự sập toàn bộ hàm, ta catch riêng lỗi tìm template ở đây
            $template = \BmAdmin\Modules\EmailTemplate\Models\EmailTemplateModel::where('name', $templateName)->firstOrFail();
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            // Ghi log để lập trình viên biết là đã gọi sai tên template
            \Log::error("Email template không tồn tại: {$templateName}");
            return false; // Thoát hàm an toàn và trả về false
        }

        // Nếu là model BmUser thì lấy email ra
        if ($recipients instanceof \BmAdmin\Modules\User\Models\BmUser) {
            $recipients = [$recipients->user_email];
        } elseif (is_string($recipients)) {
            $recipients = [$recipients];
        } elseif (!is_array($recipients)) {
            // Trường hợp không đúng định dạng
            throw new \InvalidArgumentException('Recipients must be an array, string, or BmUser instance.');
        }
        
        // Thêm biến mặc định
        $data = array_merge([
            'website_url' => home_url(),
            'background' => '#e89305',
            'logo_url' => upload_url(get_option('logo')),
            'logo_width' => 214,
            'link_web' => $_SERVER['HTTP_HOST'],
            'web_name' => get_option('blogname'),
            'email_admin' => get_option('admin_email'),
        ], $data);

        $templateSubject = $data['subject'] ?? $template->subject;
        $templateBody    = $data['body']    ?? $template->body;

        $subject = replaceTemplateVars($templateSubject, $data);
        $bodyContent = replaceTemplateVars($templateBody, $data);
        $layout = $template->layout ?? 'default';

        // Render layout blade
        $renderedBody = view("admin::layouts.emails.$layout", [
            'subject' => $subject,
            'body' => $bodyContent,
            'email_header_background' => $data['background'],
            'email_logo_link' => $data['website_url'],
            'email_logo' => $data['logo_url'],
            'email_logo_title' => $data['web_name'],
            'email_logo_width' => $data['logo_width'],
            'link_web' => $data['link_web'],
            'web_name' => $data['web_name'],
            'email_admin' => $data['email_admin'],
        ])->render();

        foreach ($recipients as $email) {
            try {
                \Illuminate\Support\Facades\Mail::html($renderedBody, function ($message) use ($email, $subject) {
                    $message->to($email)->subject($subject);
                });
            } catch (\Exception $e) {
                \Log::error("Send email to {$email} failed: " . $e->getMessage());
            }
        }
    }   
}

if (!function_exists('replaceTemplateVars')) {
    function replaceTemplateVars($text, $data) {
        foreach ($data as $key => $value) {
            $text = str_replace('[' . $key . ']', $value, $text);
        }
        return $text;
    }
}