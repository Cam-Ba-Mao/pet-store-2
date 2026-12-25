<?php
namespace BmAdmin\Modules\Themes\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class ThemesController extends BaseController
{
    public function index()
    {
        $themePath = theme_path();
        $directories = array_filter(glob($themePath . '/*'), 'is_dir');
        $activeTheme = get_option('active_theme');
        $themes = [];

        foreach ($directories as $dir) {
            $themeName = basename($dir);
            $styleFile = $dir . '/style.css';
            $screenshot = basename((glob($dir . '/screenshot.{jpg,png,webp}', GLOB_BRACE) ?: [''])[0]);

            // Default meta
            $meta = [
                'name'        => ucfirst(str_replace('-', ' ', $themeName)),
                'author'      => '',
                'author_uri'  => '',
                'version'     => '',
                'description' => [],
            ];

            if (file_exists($styleFile)) {
                $content = file_get_contents($styleFile);
                preg_match('/Theme Name:\s*(.+)/', $content, $name);
                preg_match('/Author:\s*(.+)/', $content, $author);
                preg_match('/Author URI:\s*(.+)/', $content, $authorURI);
                preg_match('/Version:\s*(.+)/', $content, $version);
                preg_match('/Description:\s*(.*?)\n(?:[A-Z][\w ]+:|$)/s', $content, $descMatch);
                $description = array_values(array_filter(array_map('trim', explode("\n", $descMatch[1] ?? ""))));
                $meta = [
                    'name'        => $name[1] ?? $meta['name'],
                    'author'      => $author[1] ?? '',
                    'author_uri'  => $authorURI[1] ?? '',
                    'version'     => $version[1] ?? '',
                    'description' => $description,
                ];
            }

            // Ảnh hiển thị
            if ($screenshot) {
                $meta['screenshot'] = rtrim(url('/'), '/') . "/bm-content/themes/{$themeName}/{$screenshot}";
            } else {
                $meta['screenshot'] = (string) admin_url("images/no-image-avaliable.jpg");
            }

            $meta['slug'] = $themeName;
            $meta['is_active'] = ($themeName === $activeTheme);
            $themes[] = $meta;
        }

        // ⭐ ĐƯA THEME ĐANG KÍCH HOẠT LÊN ĐẦU
        usort($themes, function ($a, $b) {
            return $a['is_active'] ? -1 : 1;
        });

        return view('themes::index', [
            'themes' => $themes,
            'themeCount' => count($themes),
            'activeTheme' => $activeTheme,
        ]);
    }

    public function active(Request $request)
    {
        $request->validate([
            'theme' => 'required|string'
        ]);
        update_option('active_theme', $request->theme);
        return redirect(admin_url('themes'))->with('success', __('themes::themes.Giao diện mới đã được kích hoạt'));
    }

    /**
     * Tùy chỉnh của giao diện đang dùng, các mục khai báo trong theme-options.php của giao diện.
     */
    public function setting(Request $request)
    {
        abort_unless(session('user_role') === 'administrator' || user_can('themes'), 403, 'Bạn không có quyền thực hiện thao tác này.');

        $sections = theme_option_fields();
        abort_unless($sections, 404);

        if ($request->isMethod('post')) {
            $fields = array_merge(...array_values($sections));
            $rules = [];
            foreach ($fields as $key => $field) {
                $rules[$key] = match ($field['type'] ?? 'text') {
                    'url'    => 'nullable|url:http,https|max:2000',
                    'color'  => ['nullable', 'regex:/^#[0-9a-f]{6}$/i'],
                    'number' => 'nullable|integer|min:1',
                    default  => 'nullable|string|max:2000',
                };
            }
            $values = $request->validate($rules, [], array_map(fn ($field) => $field['label'], $fields));

            // Mục số, màu để trống thì trở về giá trị mặc định
            $saved = get_option('theme_options_' . get_option('active_theme', 'demo'));
            $saved = is_array($saved) ? $saved : [];
            foreach ($values as $key => $value) {
                if ($value === null && in_array($fields[$key]['type'] ?? 'text', ['color', 'number'], true)) {
                    unset($saved[$key]);
                } else {
                    $saved[$key] = trim((string) $value);
                }
            }
            update_option('theme_options_' . get_option('active_theme', 'demo'), $saved);

            return redirect(admin_url('themes', 'setting'))->with('success', __('themes::themes.Đã lưu tùy chỉnh'));
        }

        return view('themes::setting', compact('sections'));
    }
}