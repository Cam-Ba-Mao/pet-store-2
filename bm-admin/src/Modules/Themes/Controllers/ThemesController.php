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
            $screenshot = $dir . '/screenshot.jpg';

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
                $description = array_filter(array_map('trim', explode("\n", $descMatch[1] ?? "")));
                $meta = [
                    'name'        => $name[1] ?? $meta['name'],
                    'author'      => $author[1] ?? '',
                    'author_uri'  => $authorURI[1] ?? '',
                    'version'     => $version[1] ?? '',
                    'description' => $description,
                ];
            }

            // Ảnh hiển thị
            if (file_exists($screenshot)) {
                $meta['screenshot'] = rtrim(url('/'), '/') . "/bm-content/themes/{$themeName}/screenshot.jpg";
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
}