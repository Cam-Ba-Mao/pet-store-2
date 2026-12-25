<?php
namespace BmContent\Plugins\BmLang\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use BmContent\Plugins\BmLang\Classes\LangTableHook;
use BmContent\Plugins\BmLang\Classes\Translations;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LangController extends BaseController
{
    public function index()
    {
        LangTableHook::init();

        return view('bm-lang::index', [
            'languages' => DB::table('bm_languages')->orderByDesc('is_default')->paginate(20),
        ]);
    }

    public function store(Request $request)
    {
        // Ngôn ngữ đầu tiên bắt buộc là mặc định
        $isDefault = $request->has('is_default') || !DB::table('bm_languages')->exists();

        return $this->saveLanguage($request, $isDefault, null, 'Thêm Ngôn ngữ thành công!');
    }

    public function edit($id)
    {
        $lang = DB::table('bm_languages')->find($id);

        return $lang
            ? view('bm-lang::edit', compact('lang'))
            : redirect(admin_url(TAXONOMY))->with('error', 'Không tìm thấy ngôn ngữ!');
    }

    public function update(Request $request, $id)
    {
        return $this->saveLanguage($request, $request->has('is_default'), $id, 'Cập nhật Ngôn ngữ thành công!');
    }

    private function saveLanguage(Request $request, bool $isDefault, $id, string $message)
    {
        $data = [
            'code'       => strtolower((string) $request->input('code')),
            'locale'     => $request->input('locale'),
            'name'       => $request->input('name'),
            'icon'       => $request->input('icon'),
            'is_default' => (int) $isDefault,
            'status'     => (int) $request->has('status'),
            'updated_at' => now(),
        ];

        DB::transaction(function () use ($data, $isDefault, $id) {
            if ($isDefault) {
                DB::table('bm_languages')->update(['is_default' => 0]);
            }

            $id
                ? DB::table('bm_languages')->where('id', $id)->update($data)
                : DB::table('bm_languages')->insert($data + ['created_at' => now()]);
        });

        pll_clear_languages_cache();

        return redirect(admin_url(TAXONOMY))->with('success', $message);
    }

    public function delete($id)
    {
        DB::table('bm_languages')->where('id', $id)->delete();
        pll_clear_languages_cache();

        return redirect(admin_url(TAXONOMY))->with('success', 'Ngôn ngữ đã được xóa.');
    }

    public function setting(Request $request)
    {
        if ($request->isMethod('post')) {
            update_option('hide_default_lang', (int) $request->has('hide_default_lang'));

            return redirect()->back()->with('success', 'Cập nhật thành công!');
        }

        return view('bm-lang::setting');
    }

    /* ---------------------------------------------------------------------
     *  Nội dung chưa có ngôn ngữ
     * ------------------------------------------------------------------ */

    public function install(Request $request)
    {
        if ($request->isMethod('post')) {
            $request->validate(['lang_list' => 'required|exists:bm_languages,code']);
            $this->assignLanguage($request->input('lang_list'));

            bm_admin_notice('Đã gán ngôn ngữ thành công!', 'success');
            return redirect()->back();
        }

        $breakdown = array_map(fn ($type) => $this->withoutLang($type)?->count() ?? 0, array_combine(
            array_keys(Translations::TABLES),
            array_keys(Translations::TABLES)
        ));

        return view('bm-lang::install', [
            'total'     => array_sum($breakdown),
            'breakdown' => $breakdown,
            'languages' => pll_get_languages_data()['collection'],
        ]);
    }

    public function unassigned($type)
    {
        $items = $this->withoutLang($type)?->get()
            ?? abort(404, 'Bảng dữ liệu không tồn tại hoặc plugin chưa được cài đặt.');

        return view('bm-lang::unassigned', compact('items', 'type'));
    }

    /** Truy vấn nội dung chưa có dòng nào trong bm_translations, null nếu loại này không có bảng */
    private function withoutLang(string $type)
    {
        $table = Translations::TABLES[$type] ?? null;

        if (!$table || !bm_has_table($table)) {
            return null;
        }

        return DB::table($table)->whereNotIn('id', Translations::query($type)->select('object_id'));
    }

    /** Mỗi nội dung chưa có ngôn ngữ thành 1 nhóm dịch riêng */
    private function assignLanguage(string $lang): void
    {
        DB::transaction(function () use ($lang) {
            $group = Translations::nextGroup();

            foreach (array_keys(Translations::TABLES) as $type) {
                $ids = $this->withoutLang($type)?->orderBy('id')->pluck('id') ?? collect();

                foreach ($ids->chunk(500) as $chunk) {
                    DB::table('bm_translations')->insert($chunk->map(function ($id) use ($type, $lang, &$group) {
                        return [
                            'object_id'         => $id,
                            'object_type'       => $type,
                            'lang'              => $lang,
                            'translation_group' => $group++,
                            'is_default'        => 1,
                            'created_at'        => now(),
                            'updated_at'        => now(),
                        ];
                    })->values()->all());
                }
            }
        });
    }

    /* ---------------------------------------------------------------------
     *  Nhóm dịch có nhiều nội dung cùng 1 ngôn ngữ
     * ------------------------------------------------------------------ */

    private function duplicates()
    {
        return DB::table('bm_translations')
            ->select('object_type', 'translation_group', 'lang')
            ->selectRaw('COUNT(*) as total_duplicate, GROUP_CONCAT(object_id SEPARATOR ", ") as post_ids')
            ->groupBy('object_type', 'translation_group', 'lang')
            ->havingRaw('COUNT(*) > 1')
            ->get();
    }

    public function checkDuplicates()
    {
        return view('bm-lang::check-duplicates', ['conflicts' => $this->duplicates()]);
    }

    /** Giữ nội dung đầu tiên, tách các nội dung trùng còn lại ra nhóm riêng */
    public function fixDuplicates()
    {
        $conflicts = $this->duplicates();

        if ($conflicts->isEmpty()) {
            return redirect()->back()->with('success', 'Không phát hiện lỗi trùng lặp nào!');
        }

        DB::transaction(function () use ($conflicts) {
            $group = Translations::nextGroup();

            foreach ($conflicts as $conflict) {
                $ids = Translations::query($conflict->object_type)
                    ->where('translation_group', $conflict->translation_group)
                    ->where('lang', $conflict->lang)
                    ->orderBy('id')
                    ->pluck('id')
                    ->skip(1);

                foreach ($ids as $id) {
                    DB::table('bm_translations')->where('id', $id)
                        ->update(['translation_group' => $group++, 'is_default' => 0, 'updated_at' => now()]);
                }
            }
        });

        return redirect()->back()->with('success', 'Đã dọn dẹp và sửa toàn bộ bài viết bị dính lỗi trùng nhóm!');
    }
}
