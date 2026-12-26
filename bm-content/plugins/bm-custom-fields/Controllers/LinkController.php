<?php
namespace BmContent\Plugins\BmCustomFields\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Modules\Menus\Classes\NavMenu;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Tìm nội dung có sẵn cho hộp thoại của trường Link, mới nhất đứng trước.
 * Loại nội dung và cách tạo đường dẫn lấy chung với phần Menu.
 */
class LinkController extends Controller
{
    const PER_PAGE = 20;

    public function index(Request $request)
    {
        $keyword = trim((string) $request->query('s'));
        $page = max(1, (int) $request->query('page', 1));
        $types = NavMenu::types();

        // Không gộp cột title: các bảng có thể khác bảng mã nên MySQL báo lỗi
        $query = null;
        foreach ($types as $type => $config) {
            $part = $config['model']::query()->toBase()
                ->select('id', 'created_at')->selectRaw('? as type', [$type])
                ->when($config['status'], fn ($query) => $query->where('status', 'publish'))
                ->when($keyword !== '', fn ($query) => $query->where('title', 'like', '%' . addcslashes($keyword, '%_\\') . '%'));
            $query = $query ? $query->unionAll($part) : $part;
        }

        // Lấy dư một mục để biết còn trang sau không
        $rows = $query->orderByDesc('created_at')->orderBy('type')->orderByDesc('id')
            ->offset(($page - 1) * self::PER_PAGE)->limit(self::PER_PAGE + 1)->get();

        $items = $rows->take(self::PER_PAGE);
        $langs = $this->languages($items, $types);
        $default = function_exists('pll_default_language') ? pll_default_language() : frontend_locale();
        $home = rtrim(url('/'), '/');

        return response()->json([
            'more'  => $rows->count() > self::PER_PAGE,
            'items' => $items->map(function ($row) use ($types, $langs, $default, $home) {
                $config = $types[$row->type];
                $lang = $langs[$config['translate'] . ':' . $row->id] ?? $default;
                $object = NavMenu::object($row->type, $row->id);
                $object->lang = $lang; // get_permalink lấy ngôn ngữ của nội dung từ đây

                return [
                    'title' => (string) $object->title,
                    // Lưu đường dẫn không kèm tên miền, để đổi tên miền không phải sửa lại
                    'url'   => preg_replace('~^' . preg_quote($home, '~') . '(?=/|$)~', '', $config['link']($object, $lang)) ?: '/',
                    'info'  => ($langs ? strtoupper($lang) . ' · ' : '')
                        . ($row->type === 'post' && $row->created_at ? Carbon::parse($row->created_at)->format('d/m/Y') : $config['label']),
                ];
            })->values(),
        ]);
    }

    /**
     * Ngôn ngữ của từng mục, dạng ['post:5' => 'vi']. Không bật plugin ngôn ngữ thì trả về mảng rỗng.
     */
    private function languages($items, array $types): array
    {
        if (!function_exists('pll_default_language') || $items->isEmpty()) {
            return [];
        }

        return DB::table('bm_translations')
            ->where(function ($query) use ($items, $types) {
                foreach ($items->groupBy('type') as $type => $rows) {
                    $query->orWhere(fn ($query) => $query
                        ->where('object_type', $types[$type]['translate'])
                        ->whereIn('object_id', $rows->pluck('id')));
                }
            })
            ->get(['object_type', 'object_id', 'lang'])
            ->mapWithKeys(fn ($row) => ["$row->object_type:$row->object_id" => $row->lang])
            ->all();
    }
}
