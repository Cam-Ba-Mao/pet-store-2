<?php 
namespace BmAdmin\Client\Middleware;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class FrontendOutputMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        // Lấy response từ controller
        $response = $next($request);

        // Chỉ xử lý HTML
        if (!method_exists($response, 'getContent')) {
            return $response;
        }

        // Lấy Content-Type trước
        $contentType = $response->headers->get('Content-Type');

        // Nếu là HTML thì xử lý
        if ($contentType && str_contains(strtolower($contentType), 'text/html')) {
            // Nếu response là View chưa render thì ép render
            if ($response instanceof Response && $response->original instanceof View) {
                $response->setContent($response->original->render());
            }

            $html = $response->getContent();

            /**
             * 🔥 FILTER CHÍNH – plugin sẽ can thiệp tại đây
             */
            $html = \apply_filters('frontend_html_output', $html, $request, $response);

            $response->setContent($html);
        }

        return $response;
    }
}
