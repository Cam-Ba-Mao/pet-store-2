<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmContent\Plugins\BmOptimize\Controllers\OptimizeController;
use Illuminate\Support\Facades\Route;
use BmContent\Plugins\BmOptimize\Classes\Client;

Route::match(['GET', 'POST'], 'bm-optimize', [OptimizeController::class, 'index']);
Route::post('bm-optimize/minify', [OptimizeController::class, 'minify']);
Route::match(['GET', 'POST'], 'bm-optimize/cache', [OptimizeController::class, 'cache']);
Route::post('bm-optimize/clear-cache', [OptimizeController::class, 'clearCache']);

Route::match(['GET', 'POST'], 'bm-optimize/images', [OptimizeController::class, 'images']);

if (get_option('bm_optimaze_resize_images')) {
    Route::get('bm-optimize/fix-image-dimensions', function () {
        $limit  = (int) request('limit', 10);   // Số bài viết mỗi lượt (mặc định 10 bài)
        $offset = (int) request('offset', 0);  // Offset hiện tại

        // Gọi hàm xử lý
        $result = Client::updatePostsImageDimensions($limit, $offset);

        $nextOffset = $offset + $limit;
        $totalPosts = $result['total_posts'];

        // Nếu vẫn còn bài viết chưa xử lý -> Tải lại trang với offset tiếp theo
        if ($nextOffset < $totalPosts) {
            // Sử dụng hàm admin_url truyền taxonomy/module và tham số query
            $nextUrl = admin_url('bm-optimize', 'fix-image-dimensions', [
                'limit'  => $limit,
                'offset' => $nextOffset,
            ]);

            echo "<div style='font-family: sans-serif; padding: 20px; line-height: 1.6;'>";
            echo "<h3>Đang xử lý kích thước ảnh bài viết...</h3>";
            echo "<p>Đã xử lý: <strong>{$nextOffset} / {$totalPosts}</strong> bài viết.</p>";
            echo "<p>Bài viết có cập nhật đợt này: <strong>{$result['updated_count']}</strong>.</p>";
            echo "<p>Hệ thống sẽ tự động chuyển sang batch kế tiếp trong giây lát...</p>";
            echo "</div>";

            // Tự động chuyển hướng sau 1 giây
            echo "<script>setTimeout(function(){ window.location.href = '{$nextUrl}'; }, 1000);</script>";
            exit;
        }

        // Khi đã xử lý xong toàn bộ
        echo "<div style='font-family: sans-serif; padding: 20px; color: green;'>";
        echo "<h2>🎉 Đã hoàn tất xử lý tất cả {$totalPosts} bài viết!</h2>";
        echo "</div>";
    });
}