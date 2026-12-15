<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

if (!function_exists('base_path_custom')) {
    function base_path_custom($path = '')
    {
        return base_path(ltrim($path, '/'));
    }
}

if (!function_exists('versioned_asset')) {
    /**
     * Trả về URL có thêm version cache-busting dựa trên filemtime()
     *
     * @param string $path  Đường dẫn tương đối hoặc tuyệt đối tới file trong public/
     * @return string
     */
    function versioned_asset($path)
    {
        static $versionCache = []; // lưu trong RAM của request

        if (isset($versionCache[$path])) {
            return $versionCache[$path];
        }

        if (preg_match('#^https?://#', $path)) {
            // Nếu là URL tuyệt đối, lấy phần tương đối để tìm file
            $relativePath = str_replace(url('/'), '', $path);
            $filePath = base_path_custom($relativePath);
        } else {
            $filePath = base_path_custom($path);
            $path = url($path);
        }

        if (file_exists($filePath)) {
            $version = filemtime($filePath);
            $versioned = $path . (str_contains($path, '?') ? '&' : '?') . 'v=' . $version;
        } else {
            $versioned = $path;
        }

        $versionCache[$path] = $versioned;
        return $versioned;
    }
}

class BM_Assets {
    public static $styles = [];
    public static $scripts = [];
}

// 1️⃣ Đăng ký CSS với thêm tham số $priority (mặc định 10)
if (!function_exists('bm_enqueue_style')) {
    function bm_enqueue_style($handle, $src, $ver = false, $args = [], $priority = 10)
    {
        if ($ver === true) {
            $src = versioned_asset($src);
        }

        $isAsync = !empty($args['async']);
        unset($args['async']);

        $hasPreload = !empty($args['preload']);
        unset($args['preload']);

        $defaultArgs = [
            'el'   => 'link',
            'id'   => sprintf('%s-css', $handle),
            'href' => $src,
            'rel'  => 'stylesheet',
        ];

        if ($isAsync) {
            $defaultArgs['media'] = 'print';
            $defaultArgs['onload'] = "this.media='all'";
        }

        $args = bm_parse_args($args, $defaultArgs);

        BM_Assets::$styles[$handle] = [
            'src'        => $src,
            'args'       => $args,
            'hasPreload' => $hasPreload,
            'priority'   => $priority // 👈 Lưu độ ưu tiên
        ];
    }
}

// 2️⃣ Đăng ký JS với thêm tham số $priority (mặc định 10)
if (!function_exists('bm_enqueue_script')) {
    function bm_enqueue_script($handle, $src, $ver = false, $args = [], $priority = 10)
    {
        if ($ver === true) {
            $src = versioned_asset($src);
        }

        $args = bm_parse_args($args, [
            'el'    => 'script',
            'id'    => sprintf('%s-js', $handle),
            'src'   => $src,
            'defer' => true,
        ]);

        BM_Assets::$scripts[$handle] = [
            'src'      => $src,
            'args'     => $args,
            'priority' => $priority // 👈 Lưu độ ưu tiên
        ];
    }
}

// 3️⃣ Hàm in CSS đã được sắp xếp theo Priority
if (!function_exists('bm_print_styles')) {
    function bm_print_styles() {
        if (empty(BM_Assets::$styles)) return;

        // 🟢 Sắp xếp mảng theo 'priority' tăng dần (số nhỏ hơn in trước)
        uasort(BM_Assets::$styles, function($a, $b) {
            return $a['priority'] <=> $b['priority'];
        });

        foreach (BM_Assets::$styles as $handle => $data) {
            echo "<!-- bm_enqueue_style: {$handle} -->\n";
            if (!empty($data['hasPreload'])) {
                echo '<link rel="preload" href="' . $data['src'] . '" as="style">' . "\n";
            }
            echo str_wrap(null, $data['args']) . "\n";
        }

        BM_Assets::$styles = [];
    }
}

// 4️⃣ Hàm in JS đã được sắp xếp theo Priority
if (!function_exists('bm_print_scripts')) {
    function bm_print_scripts() {
        if (empty(BM_Assets::$scripts)) return;

        // 🟢 Sắp xếp mảng theo 'priority' tăng dần (số nhỏ hơn in trước)
        uasort(BM_Assets::$scripts, function($a, $b) {
            return $a['priority'] <=> $b['priority'];
        });

        foreach (BM_Assets::$scripts as $handle => $data) {
            echo "<!-- bm_enqueue_script: {$handle} -->\n";
            echo str_wrap(null, $data['args']) . "\n";
        }

        BM_Assets::$scripts = [];
    }
}

if (!function_exists('bm_localize_script')) {
    function bm_localize_script($handle, $object_name, $data, $priority = 9)
    {
        add_action('head_scripts', function() use ($handle, $object_name, $data) {
            echo "<!-- bm_localize_script: $handle -->\n";
            echo "<script id='bm-{$handle}-js-extra'>\n";
            echo "var $object_name = " . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . ";\n";
            echo "</script>\n";
        }, $priority);
    }
}

if (!function_exists('bm_meta_tag')) {
    /**
     * Helper tạo thẻ meta dựa trên mảng attributes
     * @param array $args Các thuộc tính của thẻ meta (name, content, property...)
     */
    function bm_meta_tag($args = [])
    {
        // Thẻ meta không có thẻ đóng và không có nội dung bên trong (self-closing style)
        // Ta sử dụng str_wrap với nội dung truyền vào là null
        return str_wrap(null, bm_parse_args($args, ['el' => 'meta'])) . "\n";
    }
}