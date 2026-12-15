<?php
namespace BmAdmin\Modules\Post\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use BmAdmin\Modules\Post\Models\TagModel;
use BmAdmin\Modules\Post\Models\PostCategoryModel;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class PostTagController extends BaseController
{
    public function index(Request $request)
    {
        $query = TagModel::withCount('posts');
        // 🟢 BẮN HOOK FILTER QUERY TẠI ĐÂY
        $query = apply_filters('admin_' . TAXONOMY . '_query', $query, $request);
        $tagCount = TagModel::count();

        // Tìm kiếm
        if ($request->has('search') && $request->filled('keyword')) {
            $keyword = trim($request->input('keyword'));
            $query->where('title', 'like', '%' . $keyword . '%');
        }

        if ($redirect = $this->bulkAction($request)) {
            return $redirect;
        }

        $data = $query->latest()->paginate(20)->appends($request->query());

        \BmAdmin\Modules\Post\Classes\PostTagTableHook::init();
        
        return view('post::tag.index', [
            'data' => $data,
            'tagCount' => $tagCount,
        ]);
    }

    public function store(Request $request)
    {
        $rules = apply_filters(TAXONOMY . '_validation_rules', [
            'title' => 'required',
            'slug'      => 'nullable|string|max:255',
            'description' => 'nullable|string',
        ]);

        // Validation
        $validated = $request->validate($rules);

        $slugInput = $validated['slug'] ?: $validated['title'];
        $slug = generateUniqueSlug($slugInput, TagModel::class);

        $tag = TagModel::create([
            'title' => $validated['title'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
        ]);

        // ==============================
        // 🔁 Xử lý liên kết bản dịch
        // ==============================
        do_action('store_' . TAXONOMY . '_language', $tag, $validated);

        do_action('save_tag', $tag->id, $tag);

        return redirect()->back()->with('success', 'Thêm Thẻ thành công.');
    }

    public function edit($id)
    {
        $tag = TagModel::findOrFail($id);
        $tags = TagModel::withCount('posts')->get();
        return view('post::tag.edit', compact('tag', 'tags'));
    }

    // HTTP PUT/PATCH Xử lý lưu dữ liệu cập nhật bản ghi
    public function update(Request $request, $id)
    {
        $rules = apply_filters(TAXONOMY . '_validation_rules', [
            'title' => 'required',
            'slug'      => 'nullable|string|max:255',
            'description' => 'nullable|string',
        ]);

        // Validation
        $validated = $request->validate($rules);

        $tag = TagModel::findOrFail($id);

        // ==============================
        // 🔁 Xử lý liên kết bản dịch
        // ==============================
        do_action('update_' . TAXONOMY . '_language', $tag, $validated);

        // ==============================
        // 🧩 Xử lý slug
        // ==============================
        $slugInput = $validated['slug'] ?: $validated['title'];
        $slug = generateUniqueSlug($slugInput, TagModel::class, $tag->id);

        $tag->update([
            'title' => $validated['title'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
        ]);

        do_action('save_tag', $tag->id, $tag);

        return redirect(admin_url(TAXONOMY))->with('success', 'Thẻ đã được cập nhật.');
    }
    
    public function delete($id)
    {
        $tag = TagModel::findOrFail($id);
        $tagId = $tag->id;
        $tag->delete();
        // Xóa bản dịch
        do_action('delete_' . TAXONOMY . '_language', $tagId, TAXONOMY);
        return back()->with('success', 'Xóa Thẻ thành công.');
    }

    public function action(Request $request, $action = null, $id = null)
    {
        $tag = TagModel::findOrFail($id);
        $colspan = $request->input('colspan');

        if($action == 'editjs' && $request->ajax()) {
            if (! $request->submitted) {
                $rowHtml = view('post::tag._editjs', compact('tag', 'colspan'))->render();
                return response()->json([
                    'template' => $rowHtml,
                    'action' => (string) admin_url(TAXONOMY, 'action', ['do' => 'editjs', 'id' => $id], TYPENOW),
                    'userid' => session('user_id'),
                ]);
            } else {

                // Tự động tạo slug từ title
                $slugInput = $request->input('new_slug') ?: $request->input('new_title');
                // Kiểm tra slug đã tồn tại chưa
                $slug = generateUniqueSlug($slugInput, TagModel::class, $tag->id);

                // Update các field khác
                $tag->update([
                    'title' => $request->input('new_title'),
                    'slug' => $slug,
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Cập nhật Thẻ thành công.'
                ]);
            }
        }
    }

    protected function bulkAction($request=null)
    {        
        // Hành động hàng loạt
        if ($request->filled('action')) {
            $action = $request->input('action');
            $notification = '';

            if (is_array($request->ids)) {
                foreach ($request->ids as $id) {
                    switch ($action) {
                        case 'delete':
                            TagModel::where('id', $id)->delete();
                            $notification = 'Xóa Thẻ thành công';
                            break;
                        default:
                            return redirect(admin_url(TAXONOMY))->with('error', 'Hành động không hợp lệ');
                    }
                }
                return redirect(admin_url(TAXONOMY))->with('success', $notification);
            } else {
                return redirect(admin_url(TAXONOMY))->with('error', 'Vui lòng chọn ít nhất một mục để thực hiện thao tác');
            }
        }
    }
}