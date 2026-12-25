<?php
namespace BmContent\Plugins\InternalLinks\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\DB;
use BmContent\Plugins\InternalLinks\Models\InternalLink;
use BmContent\Plugins\InternalLinks\Models\InternalLinkSetting;

class Client
{
    // null: chưa tính, false: trang này không gắn link
    protected static $linker = null;

    public static function init()
    {
        // Chạy sau mục lục (5) và đổi ảnh webp (10)
        add_filter('the_content', [__CLASS__, 'add_links'], 20);
        add_action('bm_ajax_internal_links_click', [__CLASS__, 'track_click']);
    }

    public static function add_links($content)
    {
        if (!is_string($content) || trim($content) === '') {
            return $content;
        }

        if (self::$linker === null) {
            self::$linker = self::make_linker() ?? false;
        }

        if (!self::$linker) {
            return $content;
        }

        $result = self::$linker->apply($content);

        if ($result !== $content && !has_action('bm_footer', [__CLASS__, 'print_script'])) {
            add_action('bm_footer', [__CLASS__, 'print_script']);
        }

        return $result;
    }

    protected static function make_linker(): ?Linker
    {
        $setting = InternalLinkSetting::first();

        if (!self::is_allowed_page($setting)) {
            return null;
        }

        $links = InternalLink::where('status', 1)
            ->orderByDesc('priority')
            ->orderBy('menu_order')
            ->orderBy('id')
            ->get();

        return $links->isEmpty() ? null : new Linker($links, $setting, request()->url());
    }

    /** Danh sách trắng, danh sách đen và loại bài đăng trong Thiết lập. */
    protected static function is_allowed_page($setting): bool
    {
        if (!$setting) {
            return true;
        }

        $current = Linker::normalizeUrl(request()->url());
        $urls    = fn ($text) => array_map([Linker::class, 'normalizeUrl'], Linker::lines($text));

        $whitelist = $urls($setting->whitelist);
        if ($whitelist && !in_array($current, $whitelist, true)) {
            return false;
        }

        if (in_array($current, $urls($setting->blacklist), true)) {
            return false;
        }

        $types = array_map('strtolower', Linker::lines($setting->posttypes, ','));
        if (!$types) {
            return true;
        }

        $type = is_single() ? 'post' : (is_page() ? 'page' : null);

        return in_array($type, $types, true);
    }

    /** Báo lượt nhấp về bm-ajax, không làm chậm việc chuyển trang. */
    public static function print_script()
    {
        $url = json_encode(url('bm-ajax'), JSON_HEX_TAG);

        echo "<script>
            document.addEventListener('click', function (e) {
                var link = e.target.closest && e.target.closest('a[data-il]');
                if (!link || !navigator.sendBeacon) return;
                var data = new FormData();
                data.append('action', 'internal_links_click');
                data.append('id', link.getAttribute('data-il'));
                navigator.sendBeacon({$url}, data);
            });
        </script>\n";
    }

    public static function track_click($request)
    {
        $skip = session('user_id') && InternalLinkSetting::value('disable_admin_tracking');

        if ($request->isMethod('post') && !$skip) {
            DB::table('bm_internal_link')->where('id', (int) $request->input('id'))->increment('clicked');
        }

        return response()->json(['success' => true]);
    }

    /** Xóa cache trang (BM Optimize) để thay đổi hiện ra ngay. */
    public static function clear_page_cache()
    {
        if (function_exists('bm_clear_page_cache')) {
            bm_clear_page_cache();
        }
    }
}
