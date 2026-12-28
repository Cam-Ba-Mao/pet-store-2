<?php
require_once __DIR__ . '/../bm-admin/src/Core/Helpers/hook_helper.php';
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Env;

// Apache trên Windows chạy nhiều lượt truy cập trong cùng một tiến trình, putenv() dùng chung cho tất cả
// (kể cả website khác trong XAMPP) nên có lúc mất hoặc lẫn giá trị .env. Tắt đi, mỗi lượt giữ .env riêng
Env::disablePutenv();

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // 🔥 ÉP CHẠY ĐẦU TIÊN: Đưa Redirect301 lên vị trí đầu cùng (trước Cookie, Session)
        // $middleware->prepend(\BmAdmin\Client\Middleware\RedirectWwwToNonWww::class);

        // Các global middleware khác vẫn giữ append phía sau
        $middleware->append([
            \BmAdmin\Core\Middleware\TrackVisitorMiddleware::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            '*/post-password-verify',
            'post-password-verify',
            'refresh-csrf',                    // Bỏ CSRF cho route làm mới token
            'bm-ajax',                          // Bỏ CSRF cho route AJAX chung
            'bm-login/auth/google-login',     // Bỏ CSRF cho callback Google
            'dang-nhap',     // Bỏ CSRF cho callback Google
            // 'http://example.com/foo/bar',     // Có thể bỏ CSRF cho URL đầy đủ
            // 'http://example.com/foo/*',       // Bỏ qua mọi route bắt đầu bằng foo/
        ]);
        // $middleware->use([
        //     \BmAdmin\Core\Middleware\TrackVisitorMiddleware::class,
        // ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Throwable $e, $request) {
            if ($e instanceof \Symfony\Component\HttpKernel\Exception\NotFoundHttpException) {
                $path = ltrim($request->path(), '/');

                // 1. Bỏ qua các file static (CSS, JS, Fonts) → trả 404 rỗng cho nhẹ server
                if (preg_match('#\.(css|js|woff2?|ttf|eot)$#i', $path)) {
                    return response()->noContent(404);
                }

                // 2. Khu vực ADMIN & LOGIN → Trả về null để Laravel TỰ RENDER UI 404 MẶC ĐỊNH
                if (str_starts_with($path, 'bm-admin') || str_starts_with($path, 'bm-login')) {
                    return null;
                }

                // 3. Phía Client ngoài web -> Ghi đè bằng giao diện 404 của Theme
                // Gom HTML lại để trả đúng mã 404 (in thẳng ra thì trình duyệt và Google nhận mã 200)
                ob_start();
                get_template_part('404');
                return response(ob_get_clean(), 404);
            }

            return null;
        });
    })->create();
