<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Services\BmAuth;

add_action('bm_ajax_comment_send', function($request) {
    if (!$request->isMethod('post')) {
        return response()->json(['success' => false, 'message' => 'Phương thức không hợp lệ.'], 405);
    }

    // Giới hạn 5 bình luận trong 5 phút cho mỗi IP
    $throttleKey = 'bm-comment:' . $request->ip();
    if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($throttleKey, 5)) {
        return response()->json(['success' => false, 'message' => 'Bạn gửi quá nhanh. Vui lòng thử lại sau ít phút.'], 429);
    }

    $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
        'post_id'   => 'required|integer|min:1',
        'post_type' => 'required|string|max:50|regex:/^[A-Za-z0-9_-]+$/',
        'name'      => 'nullable|string|max:100',
        'gender'    => 'nullable|in:male,female',
        'phone'     => 'nullable|string|max:20',
        'email'     => 'nullable|email|max:191',
        'content'   => 'required|string|max:5000',
        'hvote'     => 'nullable|integer|between:0,5',
        'parent_id' => 'nullable|integer|min:0',
    ]);
    if ($validator->fails()) {
        return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
    }

    \Illuminate\Support\Facades\RateLimiter::hit($throttleKey, 300);
    $data = $validator->validated();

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
            'message' => 'Không gửi được bình luận. Vui lòng thử lại sau.',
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