<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

defined('BM_PREFIX') or define('BM_PREFIX', 'bm_');

// Lưu hook vào mảng toàn cục
$GLOBALS['bm_hooks'] = [];

// Gộp 2 mảng lại với nhau, ưu tiên giá trị từ $args.
if (!function_exists('bm_parse_args')) {
    function bm_parse_args($args, $defaults = [])
    {
        if ($args && !is_array($args)) {
            $args = (array) $args;
        }
        if ($defaults && !is_array($defaults)) {
            $defaults = (array) $defaults;
        }
        return array_merge($defaults, $args);
    }
}

// Lưu và lấy dữ liệu cấu hình tạm thời trong biến toàn cục $GLOBALS['bm_hooks']
function bm_config($key, $value = null) {
    if ($value === null) {
        return isset($GLOBALS['bm_hooks'][$key]) ? $GLOBALS['bm_hooks'][$key] : [];
    }
    $GLOBALS['bm_hooks'][$key] = $value;
}

// add_hook
if (!function_exists('add_hook')) {
    function add_hook($hook, $args = [])
    {
        $data = bm_config($hook);

        $args = bm_parse_args($args, [
            'priority' => 10,
            'callback' => null,
            'accepted_args' => 1,
        ]);

        $data[] = $args;
        bm_config($hook, $data);
    }
}

// add_action
if (!function_exists('add_action')) {
    function add_action($tag, $function_to_add, $priority = 10, $accepted_args = 1)
    {
        add_hook(BM_PREFIX . 'action_' . $tag, [
            'priority' => $priority,
            'callback' => $function_to_add,
            'accepted_args' => $accepted_args,
        ]);
    }
}

// do_action
if (!function_exists('do_action')) {
    function do_action($tag, ...$args)
    {
        $hook = BM_PREFIX . 'action_' . $tag;
        $arr = bm_config($hook);
        
        usort($arr, function ($a, $b) {
            return $a['priority'] - $b['priority'];
        });

        foreach ($arr as $tmp) {
            $callback = $tmp['callback'];
            if (is_callable($callback)) {
                $params = array_slice($args, 0, $tmp['accepted_args']);
                $result = call_user_func_array($callback, $params);

                // Nếu callback trả về response thì return luôn
                if ($result instanceof \Illuminate\Http\Response || $result instanceof \Illuminate\Http\JsonResponse) {
                    return $result;
                }
            }
        }
    }
}

// add_filter
if (!function_exists('add_filter')) {
    function add_filter($tag, $function_to_add, $priority = 10, $accepted_args = 1)
    {
        add_hook(BM_PREFIX . 'filter_' . $tag, [
            'priority' => $priority,
            'callback' => $function_to_add,
            'accepted_args' => $accepted_args,
        ]);
    }
}

// apply_filters
if (!function_exists('apply_filters')) {
    function apply_filters($tag, $value = null, ...$args)
    {
        $hook = BM_PREFIX . 'filter_' . $tag;
        $arr = bm_config($hook);

        usort($arr, function ($a, $b) {
            return $a['priority'] - $b['priority'];
        });

        foreach ($arr as $tmp) {
            $callback = $tmp['callback'];
            if (is_callable($callback)) {
                $params = array_merge([$value], array_slice($args, 0, $tmp['accepted_args']));
                $value = call_user_func_array($callback, $params);
            }
        }
        return $value;
    }
}

if (!function_exists('has_action')) {
    function has_action($tag, $callback = false)
    {
        $hook = BM_PREFIX . 'action_' . $tag;
        $actions = bm_config($hook);
        foreach ($actions as $item) {
            if ($callback === false || $item['callback'] === $callback) {
                return true;
            }
        }
        return false;
    }
}

if (!function_exists('has_filter')) {
    function has_filter($tag, $callback = false)
    {
        $hook = BM_PREFIX . 'filter_' . $tag;
        $filters = bm_config($hook);

        foreach ($filters as $item) {
            if ($callback === false || $item['callback'] === $callback) {
                return true;
            }
        }

        return false;
    }
}

if (!function_exists('add_shortcode')) {
    function add_shortcode($tag, $callback)
    {
        static $shortcodes = [];
        if ($callback === null) {
            unset($shortcodes[$tag]);
        } elseif (is_callable($callback)) {
            $shortcodes[$tag] = $callback;
        }

        return $shortcodes;
    }
}

if (!function_exists('do_shortcode')) {
    function do_shortcode($content)
    {
        $shortcodes = add_shortcode(null, null); // Lấy danh sách đã đăng ký
        if (empty($shortcodes)) return $content;

        // Match dạng: [tag attr1="val" attr2="val"]
        return preg_replace_callback('/\[(\w+)([^\]]*)\]/', function ($matches) use ($shortcodes) {
            $tag = $matches[1];
            $attrString = trim($matches[2]);

            // Nếu shortcode chưa đăng ký, trả về nguyên bản
            if (!isset($shortcodes[$tag])) {
                return $matches[0];
            }

            // Parse attributes: hỗ trợ cả ngoặc đơn, ngoặc kép và không ngoặc
            // Parse attributes thành mảng
            $attrs = [];
            if (!empty($attrString)) {
                preg_match_all('/(\w+)\s*=\s*["\']?([^"\'\s]+)["\']?/', $attrString, $attrMatches, PREG_SET_ORDER);
                foreach ($attrMatches as $m) {
                    $attrs[$m[1]] = $m[2];
                }
            }

            // Thực thi callback
            return call_user_func($shortcodes[$tag], $attrs);
        }, $content);
    }
}    

if (!function_exists('bm_the_content')) {
    function bm_the_content($content) {
        if (empty($content)) return '';
        
        // Bước 1: Cho các plugin khác can thiệp vào text thô (nếu có hệ thống filter)
        if (function_exists('apply_filters')) {
            $content = apply_filters('the_content', $content);
        }

        // Bước 2: Tìm và thay thế tất cả shortcode ĐÃ ĐĂNG KÝ
        $content = do_shortcode($content); 
        
        return $content;
    }
}