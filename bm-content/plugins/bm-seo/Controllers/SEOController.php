<?php
namespace BmContent\Plugins\BmSEO\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use Illuminate\Support\Facades\DB; // Import DB Facade
use Illuminate\Http\Request;
use BmContent\Plugins\BmSEO\Models\SEOModel;

class SEOController extends BaseController
{
    public function index(Request $request)
    {
        $seo = SEOModel::find(1);

        if ($request->isMethod('post')) {
            $data = $request->only([
                'separator',
                'before_title_tag', 'before_title_tag_text',
                'after_title_tag', 'after_title_tag_text',
                'before_metadesc_tag', 'before_metadesc_tag_text',
                'after_metadesc_tag', 'after_metadesc_tag_text',
                'urltypes', 'blacklist'
            ]);

            // Ép kiểu checkbox
            foreach (['before_title_tag', 'after_title_tag', 'before_metadesc_tag', 'after_metadesc_tag'] as $field) {
                $data[$field] = $request->has($field);
            }

            SEOModel::updateOrCreate(['id' => 1], $data);

            return redirect()->back()->with('success', 'Lưu cấu hình SEO thành công!');
        }
        
        return view('bm-seo::index', compact('seo'));
    }

    public function robots(Request $request) {
        // Lấy nội dung robots hiện tại để hiển thị ra view
        $robotsContent = get_option('bm_seo_robots_content', "User-agent: *\nDisallow: /admin");

        if ($request->isMethod('post')) {
            $request->validate([
                'bm_seo_robots_content' => 'nullable|string', // Thêm validate cho robots
            ]);

            update_option('bm_seo_robots_content', $request->bm_seo_robots_content);
            return redirect()->back()->with('success', 'Cập nhật thành công!');
        }

        return view('bm-seo::admin.robots', compact('robotsContent'));
    }
}
