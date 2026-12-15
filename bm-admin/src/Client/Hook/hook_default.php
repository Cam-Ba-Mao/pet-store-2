<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Services\BmAuth;

add_action('bm_ajax_comment_send', function($request) {
    $data = $request->all();

    $commentData = [
        'post_id'       => $data['post_id'],
        'post_type'     => $data['post_type'],
        'user_id'     => session('user_id') ?? null,
        'author'        => $data['name'] ?? null,
        'author_gender' => $data['gender'] ?? null,
        'author_phone'  => $data['phone'] ?? null,
        'author_email'  => $data['email'] ?? null,
        'author_IP'     => $request->ip(),
        'agent'         => $request->userAgent(),
        'content'       => $data['content'] ?? null,
        'hvote'         => $data['hvote'] ?? 0,
        'status'      => BmAuth::check() ? 'approved' : 'pending',
        'parent_id'     => $data['parent_id'] ?? null,
        'created_at'    => now(),
        'updated_at'    => now(),
    ];

    try {
        $comment = \BmAdmin\Modules\Comment\Models\CommentModel::create($commentData);
        return response()->json([
            'success' => true,
            'message' => 'Gửi yêu cầu đánh giá thành công.',
        ]);
    } catch (\Exception $e) {
        \Log::error('Insert comment failed: '.$e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Lỗi không thêm được Comment: '.$e->getMessage(),
        ]);
    }
});

add_action('bm_ajax_comment_reply', function($request) {
    $data = $request->all();

    $id = intval($data['id']);
    $post_id = intval($data['post_id']);
    $post_slug = $data['post_slug'];
    $post_type = $data['post_type'];

    // render lại form (có input hidden parent_id)
    ob_start();
    get_template_part('template-parts/comment/comment-form-sub', [
        'parent_id' => $id,
        'post_id' => $post_id,
        'post_slug' => $post_slug,
        'post_type' => $post_type
    ]);
    $html = ob_get_clean();

    return response()->json([
        'success' => true,
        'results' => [
            'html' => $html
        ]
    ]);
});

add_action('bm_ajax_sound', function($request) {
    $name = $request->input('name');
    $map = [
        'start'   => get_template_directory(). '/private_sounds/start.mp3',
        'stop'    => get_template_directory(). '/private_sounds/stop.mp3',
        'success' => get_template_directory(). '/private_sounds/success.mp3',
    ];

    if (!isset($map[$name])) {
        abort(404);
    }

    $path = $map[$name];
    if (!file_exists($path)) {
        abort(404);
    }

    // Đọc file và encode Base64
    $data = base64_encode(file_get_contents($path));

    return response()->json([
        'audio' => 'data:audio/mpeg;base64,' . $data
    ]);
}); 