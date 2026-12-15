<?php
namespace BmContent\Plugins\BmLang\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class LangController extends BaseController
{
    public function index()
    {
        $languages = DB::table('bm_languages')
            ->orderBy('is_default', 'desc') // Đưa ngôn ngữ mặc định lên đầu danh sách
            ->paginate(20);
        
        \BmContent\Plugins\BmLang\Classes\LangTableHook::init();

        return view('bm-lang::index', [
            'languages' => $languages
        ]);
    }

    public function store(Request $request)
    {
        $isDefault = request()->has('is_default') ? 1 : 0;
        
        // Kiểm tra xem trong DB đã có ngôn ngữ nào chưa
        $totalLangs = DB::table('bm_languages')->count();
        if ($totalLangs == 0) {
            $isDefault = 1; // Nếu là ngôn ngữ đầu tiên, bắt buộc làm mặc định
        }

        // Nếu ngôn ngữ này được đặt làm mặc định, reset các ngôn ngữ khác về 0
        if ($isDefault == 1) {
            DB::table('bm_languages')->update(['is_default' => 0]);
        }

        // 2. Insert vào bảng bm_languages
        DB::table('bm_languages')->insert([
            'code'       => strtolower(request()->input('code')),
            'locale'     => request()->input('locale'),
            'name'       => request()->input('name'),
            'icon'       => request()->input('icon'),
            'is_default' => $isDefault,
            'status'     => (int) $request->input('status', 1),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 🔹 Xóa cache để cập nhật danh sách ngôn ngữ mới
        pll_clear_languages_cache();

        return redirect(admin_url(TAXONOMY))->with('success', 'Thêm Ngôn ngữ thành công!');
    }

    public function edit($id)
    {
        // Tìm bản ghi trong database
        $lang = DB::table('bm_languages')->where('id', $id)->first();

        // Nếu không tìm thấy bản ghi
        if (!$lang) {
            return redirect(admin_url(TAXONOMY))->with('error', 'Không tìm thấy ngôn ngữ!');
        }

        return view('bm-lang::edit', compact('lang'));
    }

    public function update(Request $request, $id)
    {
        $isDefault = request()->has('is_default') ? 1 : 0;

        // Nếu ngôn ngữ này được đặt làm mặc định, reset các ngôn ngữ khác về 0
        if ($isDefault == 1) {
            DB::table('bm_languages')->update(['is_default' => 0]);
        }

        DB::table('bm_languages')
            ->where('id', $id)
            ->update([
                'code'       => $request->input('code'),
                'locale'     => $request->input('locale'),
                'name'       => $request->input('name'),
                'icon'       => $request->input('icon'),
                'is_default' => $isDefault,
                'status'     => (int) request()->has('status') ? 1 : 0,
                'updated_at' => now()
            ]);
        
        // 🔹 Xóa cache để cập nhật các thay đổi (đổi tên, trạng thái, hoặc ngôn ngữ mặc định)
        pll_clear_languages_cache();

        return redirect(admin_url(TAXONOMY))->with('success', 'Cập nhật Ngôn ngữ thành công!');
    }

    public function delete($id)
    {
        DB::table('bm_languages')->where('id', $id)->delete();

        // 🔹 Xóa cache để loại bỏ ngôn ngữ vừa xóa khỏi hệ thống segment định tuyến
        pll_clear_languages_cache();

        return redirect(admin_url(TAXONOMY))->with('success', 'Ngôn ngữ đã được xóa.');
    }

    public function setting(Request $request) 
    {        
        if ($request->isMethod('post')) {
            $settings = $request->input();
            $settings = array_diff_key($settings, array('_token' => true, 'submitted' => true));

            if(!$request->has('hide_default_lang')) {
                $settings['hide_default_lang'] = 0;
            }

            // Cập nhật các option
            foreach ($settings as $key => $value) {            
                update_option($key, $value);
            }

            // 🟢 BỔ SUNG: Clear cache ngôn ngữ & route cache ngay lập tức
            if (function_exists('pll_clear_languages_cache')) {
                pll_clear_languages_cache();
            }

            return redirect()->back()->with('success', 'Cập nhật thành công!');
        }

        return view('bm-lang::setting');
    }
    
    public function install()
    {
        if (request()->isMethod('post')) {
            $lang = request()->input('lang_list', 'vi');

            $this->assignLanguage($lang);

            bm_admin_notice('Đã gán ngôn ngữ thành công!', 'success');
            return redirect()->back();
        }

        $count = $this->countItemsWithoutLang();

        // 🔹 Lấy danh sách ngôn ngữ đang kích hoạt từ DB
        $languages = DB::table('bm_languages')
            ->where('status', 1)
            ->orderBy('is_default', 'desc') // Đưa ngôn ngữ mặc định lên đầu danh sách
            ->get();

        return view('bm-lang::install', [
            'total'     => $count['total'],
            'breakdown' => $count['breakdown'],
            'languages' => $languages
        ]);;
    }

    protected function assignLanguage($lang)
    {
        $map = pp_get_taxonomy_map();
        
        // Lấy ID lớn nhất hiện tại làm mốc bắt đầu cho group_id mới
        $maxGroupId = DB::table('bm_translations')->max('translation_group') ?? 0;

        foreach ($map as $type => $table) {
            
            // 🔹 KIỂM TRA 1: Nếu bảng không tồn tại, bỏ qua không chạy chunk() đỡ lỗi SQL
            if (!bm_has_table($table)) {
                continue;
            }

            // Lấy danh sách object chưa hề có bản dịch
            DB::table($table)->orderBy('id')->chunk(500, function($items) use ($type, $lang, &$maxGroupId) {
                
                // Chuẩn bị mảng để insert bulk (nhiều dòng 1 lúc) cho tối ưu hiệu năng thay vì loop từng cái insert lẻ
                $inserts = [];

                foreach ($items as $item) {
                    $exists = DB::table('bm_translations')
                        ->where('object_type', $type)
                        ->where('object_id', $item->id)
                        ->exists();

                    if ($exists) continue;

                    $maxGroupId++; 

                    $inserts[] = [
                        'object_id'         => $item->id,
                        'object_type'       => $type,
                        'lang'              => $lang,
                        'translation_group' => $maxGroupId,
                        'is_default'        => 1,
                        'created_at'        => now(),
                        'updated_at'        => now(),
                    ];
                }

                // Insert theo block 500 cái một để giảm tải DB query lẻ
                if (!empty($inserts)) {
                    DB::table('bm_translations')->insert($inserts);
                }
            });
        }
    }

    /**
     * Đếm tổng số item (trong các bảng chính) mà chưa có dòng tương ứng trong bm_translations
     */
    protected function countItemsWithoutLang()
    {
        $map = pp_get_taxonomy_map();
        $breakdown = [];
        $totalMissing = 0;

        foreach ($map as $type => $table) {
            // KIỂM TRA: Nếu bảng không tồn tại trong DB, bỏ qua và gán missing = 0
            if (!bm_has_table($table)) {
                $breakdown[$type] = 0;
                continue;
            }

            // Bảng tồn tại thì mới chạy query bên dưới
            $rows = DB::table($table)->count();

            // Đếm số object đã có bản dịch
            $linked = DB::table('bm_translations')
                ->where('object_type', $type)
                ->distinct()
                ->count('object_id');

            $missing = max(0, $rows - $linked);

            // Lưu theo từng loại
            $breakdown[$type] = $missing;

            // Cộng vào tổng
            $totalMissing += $missing;
        }

        return [
            'total'     => $totalMissing,
            'breakdown' => $breakdown,
        ];
    }

    public function unassigned($type)
    {
        $table = get_table_by_taxonomy($type);
        
        // 🔹 KIỂM TRA 3: Nếu không tìm thấy map hoặc bảng KHÔNG tồn tại thực tế trong DB
        if (!$table || !bm_has_table($table)) {
            abort(404, 'Bảng dữ liệu không tồn tại hoặc plugin chưa được cài đặt.');
        }

        // Lấy danh sách item chưa có ngôn ngữ (An toàn vì bảng chắc chắn tồn tại ở đây)
        $items = DB::table($table)
            ->leftJoin('bm_translations', function($q) use ($type, $table) {
                $q->on('bm_translations.object_id', '=', "$table.id")
                ->where('bm_translations.object_type', '=', $type);
            })
            ->whereNull('bm_translations.id')
            ->select("$table.*")
            ->get();

        return view('bm-lang::unassigned', compact('items', 'type'));
    }

    public function checkDuplicates()
    {
        // Quét tìm các nhóm bị dính 2 bài cùng 1 ngôn ngữ
        $conflicts = DB::table('bm_translations')
            ->select('object_type', 'translation_group', 'lang', DB::raw('COUNT(*) as total_duplicate'), DB::raw('GROUP_CONCAT(object_id SEPARATOR ", ") as post_ids'))
            ->groupBy('object_type', 'translation_group', 'lang')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        return view('bm-lang::check-duplicates', compact('conflicts'));
    }

    public function fixDuplicates(Request $request)
    {
        // 1. Quét tìm danh sách các nhóm và ngôn ngữ dính lỗi trùng
        $conflicts = DB::table('bm_translations')
            ->select('object_type', 'translation_group', 'lang')
            ->groupBy('object_type', 'translation_group', 'lang')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        if ($conflicts->isEmpty()) {
            return redirect()->back()->with('success', 'Không phát hiện lỗi trùng lặp nào!');
        }

        DB::transaction(function () use ($conflicts) {
            // Lấy ID nhóm lớn nhất hiện tại để tạo nhóm mới không bị đụng hàng
            $maxGroup = (int) DB::table('bm_translations')->max('translation_group');

            foreach ($conflicts as $conflict) {
                // Lấy danh sách các dòng dính lỗi trùng (sắp xếp theo id tăng dần)
                $rows = DB::table('bm_translations')
                    ->where('object_type', $conflict->object_type)
                    ->where('translation_group', $conflict->translation_group)
                    ->where('lang', $conflict->lang)
                    ->orderBy('id', 'asc')
                    ->get();

                // Giữ lại bản ghi đầu tiên (chỉ số 0), duyệt các bản ghi trùng lặp từ index 1 trở đi
                for ($i = 1; $i < count($rows); $i++) {
                    $maxGroup++; // Tăng ID nhóm mới lên 1

                    DB::table('bm_translations')
                        ->where('id', $rows[$i]->id)
                        ->update([
                            'translation_group' => $maxGroup, // Tách sang group ID mới tinh
                            'is_default'        => 0,
                            'updated_at'        => now(),
                        ]);
                }
            }
        });

        return redirect()->back()->with('success', 'Đã dọn dẹp và sửa toàn bộ bài viết bị dính lỗi trùng nhóm!');
    }
}