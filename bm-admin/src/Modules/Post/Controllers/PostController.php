<?php
namespace BmAdmin\Modules\Post\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use BmAdmin\Core\Controllers\Concerns\HasRevisions;
use BmAdmin\Core\Services\HtmlFilter;
use BmAdmin\Core\Services\PostPolicy;
use BmAdmin\Core\Services\Revisions;
use BmAdmin\Core\Services\SavePost;
use BmAdmin\Core\Services\Scheduler;
use BmAdmin\Modules\Post\Models\PostModel;
use BmAdmin\Modules\Post\Models\PostMetaModel;
use BmAdmin\Modules\Post\Models\PostCategoryModel;
use BmAdmin\Modules\Post\Models\TagModel;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class PostController extends BaseController
{
    use HasRevisions;

    public function index(Request $request)
    {
        if ($redirect = $this->redirectPostToGet($request, ['ids', 'keyword', 'cat_id', 'filter_date', 'status', 'action', 'page'])) {
            return $redirect;
        }

        $postQuery = PostModel::with(['categories', 'author', 'meta']);
        // 🟢 THÊM HOOK FILTER TẠI ĐÂY (Tên hook động theo TAXONOMY hoặc tên cố định)
        $postQuery = apply_filters('admin_' . TAXONOMY . '_query', $postQuery, $request);
        PostPolicy::scope($postQuery, TAXONOMY);
        $categories = PostCategoryModel::all();

        // Mặc định ẩn bài viết có trạng thái 'trash' nếu không có filter
        if ($request->filled('status')) {
            $postQuery->where('status', $request->status);
        } else {
            $postQuery->where('status', '!=', 'trash');
        }
            
        // Tìm kiếm theo từ khóa và Slug
        if ($request->filled('keyword')) {
            $keyword = trim($request->input('keyword'));

            // Nếu là URL → lấy slug cuối
            if (filter_var($keyword, FILTER_VALIDATE_URL)) {
                $path = parse_url($keyword, PHP_URL_PATH);
                $keyword = trim(basename($path), '/');
            }

            $postQuery->where(function ($q) use ($keyword) {
                $q->where('title', 'like', "%{$keyword}%")
                ->orWhere('slug', 'like', "%{$keyword}%");
            });
        }

        // Lọc theo tác giả
        if ($request->filled('author')) {
            $authorID = trim($request->input('author'));
            $postQuery->where('user_id', $authorID);
        }

        // Lọc theo chuyên mục
        if ($request->filled('cat_id') && $request->cat_id != 0) {
            $postQuery->whereHas('categories', function ($q) use ($request) {
                $q->where('id', $request->cat_id);
            });
        }

        // Lọc theo thẻ
        if ($request->filled('tag_id') && $request->tag_id != 0) {
            $postQuery->whereHas('tags', function ($q) use ($request) {
                $q->where('id', $request->tag_id);
            });
        }

        $allowedOrderColumns = [
            'title' => 'bm_posts.title',
            'status' => 'bm_posts.status',
            'date'       => 'bm_posts.created_at',
            'created_at' => 'bm_posts.created_at',
            'author' => 'bm_posts.user_id',
        ];

        if ($request->filled('orderby') && isset($allowedOrderColumns[$request->orderby])) {
            $postQuery->orderBy($allowedOrderColumns[$request->orderby], $request->order ?? 'asc');
        } 
        elseif ($request->orderby === 'categories') {
            $sub = DB::table('bm_post_category')
                ->join('bm_post_categories', 'bm_post_categories.id', '=', 'bm_post_category.category_id')
                ->select('bm_post_category.post_id', DB::raw('MIN(bm_post_categories.title) as category_name'))
                ->groupBy('bm_post_category.post_id');

            $postQuery
                ->leftJoinSub($sub, 'cat_sub', function ($join) {
                    $join->on('bm_posts.id', '=', 'cat_sub.post_id');
                })
                ->orderBy('cat_sub.category_name', $request->order ?? 'asc')
                ->select('bm_posts.*');
        }

        else {
            $postQuery->orderBy('bm_posts.created_at', 'desc');
        }

        // Lọc theo ngày
        if ($request->filled('filter_date')) {
            $now = Carbon::now();
            // dd([
            //     'now' => Carbon::now()->toDateTimeString(),
            //     'startOfWeek' => Carbon::now()->startOfWeek()->toDateTimeString(),
            //     'endOfWeek' => Carbon::now()->endOfWeek()->toDateTimeString(),
            // ]);
            switch ($request->filter_date) {
                case 'today':
                    $postQuery->whereDate('created_at', $now->toDateString());
                    break;
                case 'yesterday':
                    $postQuery->whereDate('created_at', $now->subDay()->toDateString());
                    break;
                case 'this_week':
                    $postQuery->whereBetween('created_at', [$now->startOfWeek(), $now->endOfWeek()]);
                    break;
                case 'this_month':
                    $postQuery->whereMonth('created_at', $now->month)
                        ->whereYear('created_at', $now->year);
                    break;
                case '7_days_ago':
                    $postQuery->where('created_at', '>=', $now->subDays(7));
                    break;
                case '30_days_ago':
                    $postQuery->where('created_at', '>=', $now->subDays(30));
                    break;
                case '90_days_last':
                    $postQuery->where('created_at', '>=', $now->subDays(90));
                    break;
            }
        }

        if ($redirect = $this->bulkAction($request)) {
            return $redirect;
        }

        // Phân trang
        $data = $postQuery->paginate(20)->appends($request->query());

        admin_context([
            'data' => $data,
            'categories' => $categories,
        ]);

        \BmAdmin\Modules\Post\Classes\PostTableHook::init();

        return view('post::index', compact('data'));
    }

    public function create()
    {
        $users = PostPolicy::authors(TAXONOMY);
        $folderUpload = get_folder_upload(PAGENOW);
        $allPosts = PostModel::orderBy('title')->get(['id', 'title']);
        return view('post::create', compact('folderUpload', 'users', 'allPosts'));
    }

    public function store(Request $request)
    {
        HtmlFilter::request($request, TAXONOMY);

        // 1. Validate dữ liệu
        $rules = apply_filters(TAXONOMY . '_validation_rules', [
            'title'     => 'required|string|max:255',
            'slug'      => 'nullable|string|max:255',
            'content'   => 'nullable|string',
            'excerpt'   => 'nullable|string',
            'thumbnail' => 'nullable|string|max:255',
            'status'    => 'required|in:draft,pending,publish,future',
            'user_id'   => 'required|integer|exists:bm_users,id',
            'created_at' => 'nullable|date_format:d/m/Y H:i',
            'post_password' => 'nullable|string|max:255',
        ]);

        // Validation
        $validated = $request->validate($rules);
        $validated['status'] = PostPolicy::status(TAXONOMY, $validated['status']);
        $validated['user_id'] = PostPolicy::authorId(TAXONOMY, $validated['user_id'] ?? null);

        // Chuyển đổi định dạng d/m/Y H:i -> Y-m-d H:i:s chuẩn MySQL
        if (!empty($validated['created_at'])) {
            $validated['created_at'] = Carbon::createFromFormat('d/m/Y H:i', $validated['created_at'])->format('Y-m-d H:i:s');
        } else {
            // Nếu để trống ô Ngày tạo -> Tự động lấy thời gian hiện tại
            $validated['created_at'] = Carbon::now()->toDateTimeString();
        }
        $validated = Scheduler::resolve($validated);

        // 2. Xử lý slug unique
        $slug = $request->slug ?: $request->title;
        $slug = generateUniqueSlug($slug, PostModel::class);

        // 4. Tạo post
        $post = PostModel::create([
            'title'      => $validated['title'],
            'slug'       => $slug,
            'content'    => $validated['content'] ?? null,
            'excerpt'    => $validated['excerpt'] ?? null,
            'thumbnail'  => $validated['thumbnail'] ?? null,
            'status'     => $validated['status'],
            'user_id'    => $validated['user_id'],
            'created_at' => $validated['created_at'] ?? now(),
            'post_password' => $validated['post_password'] ?? null,
        ]);

        // 🔥 Hook save_post (Plugin SEO sẽ hứng ở đây để tự tính fallback và lưu bảng phẳng)
        do_action('save_post', $post->id, $post, true);

        // 🔥 5. Xử lý ngôn ngữ bằng hook
        do_action('store_' . TAXONOMY . '_language', $post, $validated);

        // 7. Xử lý chuyên mục
        $categoryIds = $request->input('categories', []);
        $post->categories()->sync($categoryIds);

        // 8. Redirect chuyển hướng sang trang chỉnh sửa bài viết vừa tạo
        return redirect(admin_url(TAXONOMY, 'edit', $post->id))
            ->with('success', Scheduler::message($post, __('post::post.Đã thêm Bài viết thành công!')));
    }

    public function edit($id)
    {
        $post = PostModel::with(['categories', 'tags'])->findOrFail($id);
        PostPolicy::authorizeEdit(TAXONOMY, $post);
        $folderUpload = get_folder_upload(PAGENOW);
        $lockService = new \BmAdmin\Core\Services\MetaLockService(PAGENOW);
        $lockInfo = $lockService->getLockInfo($id);

        // CHỈ cập nhật/tạo lock mới nếu bài viết KHÔNG đang bị khóa bởi người khác
        if (!$lockInfo['is_locked'] && $lockService->shouldLock($lockInfo['locked_time'], $lockInfo['locked_by_id'])) {
            $lockService->updateLock($id);
        }
       
        $categories = apply_filters('edit_post_categories', PostCategoryModel::all(), $id);

        $data = [
            'post' => $post,
            'categories' => $categories,
            'users' => PostPolicy::authors(TAXONOMY, $post->user_id),
            'folderUpload' => $folderUpload,
            'isLocked' => $lockInfo['is_locked'],
            'lockingUser' => $lockInfo['locking_user'],
            'allPosts' => PostModel::get(['id', 'title']),
        ];

        return view('post::edit', $data);
    }

    public function update(Request $request, $id)
    {
        $post = PostModel::findOrFail($id);
        PostPolicy::authorizeEdit(TAXONOMY, $post);
        HtmlFilter::request($request, TAXONOMY);

        $rules = apply_filters(TAXONOMY . '_validation_rules', [
            'title'     => 'required|string|max:255',
            'slug'      => 'nullable|string|max:255',
            'content'   => 'nullable|string',
            'excerpt'   => 'nullable|string',
            'thumbnail' => 'nullable|string|max:255',
            'status'    => 'required|in:draft,pending,publish,future',
            'user_id'   => 'required|integer|exists:bm_users,id',
            'created_at' => 'nullable|date_format:d/m/Y H:i',
            'post_password' => 'nullable|string|max:255',
        ]);

        $validated = $request->validate($rules);
        $validated['status'] = PostPolicy::status(TAXONOMY, $validated['status']);
        $validated['user_id'] = PostPolicy::authorId(TAXONOMY, $validated['user_id'] ?? null, $post->user_id);

        // Chuyển đổi định dạng d/m/Y H:i:s -> Y-m-d H:i:s chuẩn MySQL
        if (!empty($validated['created_at'])) {
            $validated['created_at'] = Carbon::createFromFormat('d/m/Y H:i', $validated['created_at'])->format('Y-m-d H:i:s');
        } else {
            // Nếu để trống khi update -> Bỏ qua không overwrite hoặc lấy lại ngày tạo cũ
            unset($validated['created_at']);
        }
        $validated = Scheduler::resolve($validated, $post);
        
        // ==============================
        // 🔁 Xử lý liên kết bản dịch
        // ==============================
        do_action('update_' . TAXONOMY . '_language', $post, $validated);
        
        // Categories
        $categories = $request->input('categories', []);
        $primaryCatId = $request->input('cat_id');

        // Tiếp tục như trước: build $syncData từ $categories
        $syncData = [];
        foreach ($categories as $catId) {
            $syncData[$catId] = [
                'is_primary' => ($catId == $primaryCatId) ? 1 : 0
            ];
        }
        // Đồng bộ danh sách categories
        $post->categories()->sync($syncData);

        // Tags
        $post->tags()->sync($request->input('tag_ids', []));

        // Clear cache primary category
        \Illuminate\Support\Facades\Cache::forget("post_{$post->id}_primary_category");

        // Xử lý slug
        $slugInput = $request->slug ?: $request->title;
        $validated['slug'] = generateUniqueSlug($slugInput, PostModel::class, $post->id);

        // Update
        Revisions::update(TAXONOMY, $post, $validated);

        // 🔥 Hook save_post (update)
        do_action('save_post', $post->id, $post, false);

        return redirect(admin_url(TAXONOMY, 'edit', $post->id))
            ->with('success', __('post::post.Cập nhật bài viết thành công.'));
    }

    public function empty_trash(Request $request)
    {
        $trashPosts = PostPolicy::scope(PostModel::where('status', 'trash'), TAXONOMY)->get();

        foreach ($trashPosts as $post) {
            // Xóa liên kết category
            $post->categories()->detach();
            // Xóa liên kết tag
            $post->tags()->sync([]);
            Revisions::forget(TAXONOMY, $post->id);
            // Xóa toàn bộ bình luận
            \BmAdmin\Modules\Comment\Models\CommentModel::where('post_id', $post->id)->delete();
            // Xóa bản dịch
            do_action('delete_' . TAXONOMY . '_language', $post->id, TAXONOMY);
            // Xóa bản ghi chính
            $post->delete();
        }

        return redirect(admin_url(TAXONOMY, 'index'))->with('success', __('post::post.Đã dọn dẹp sạch thùng rác!'));
    }

    public function delete(Request $request, $id)
    {
        $post = PostModel::findOrFail($id);
        PostPolicy::authorizeEdit(TAXONOMY, $post);
        $postId = $post->id;
        $wasTrash = ($post->status === 'trash');

        // Xóa liên kết category
        $post->categories()->detach();

        // Xóa toàn bộ bình luận của bài viết này trước khi xóa bài viết
        \BmAdmin\Modules\Comment\Models\CommentModel::where('post_id', $post->id)->delete();

        // Xóa bản ghi chính
        $post->delete();
        Revisions::forget(TAXONOMY, $postId);

        // Xóa bản dịch
        do_action('delete_' . TAXONOMY . '_language', $postId, TAXONOMY);

        // Lấy tất cả query hiện tại ngoại trừ có thể cân nhắc xử lý trang nếu cần
        $queryParams = $request->query();

        // Nếu đang xóa khi ở tab Thùng rác (status=trash)
        if ($wasTrash || $request->input('from_trash') == '1' || $request->query('status') === 'trash') {
            $remainingTrashCount = PostPolicy::scope(PostModel::where('status', 'trash'), TAXONOMY)->count();
            if ($remainingTrashCount > 0) {
                return redirect(admin_url(TAXONOMY, 'index', array_merge($queryParams, ['status' => 'trash'])))
                    ->with('success', __('post::post.Đã xóa bài viết thành công!'));
            }
        }

        $queryParams = \Illuminate\Support\Arr::except($request->query(), ['_token', '_method', 'id', 'do', 'action']);

        return redirect(admin_url(TAXONOMY, 'index', $queryParams))
            ->with('success', __('post::post.Đã xóa bài viết thành công!'));
    }

    public function action(Request $request, $action = null, $id = null)
    {
        $post = PostModel::find($id);
        if(empty($post)) {
            return redirect(admin_url(TAXONOMY, 'index'))->with('error', __('post::post.Bài viết không tồn tại'));
        }

        PostPolicy::authorizeEdit(TAXONOMY, $post);

        switch($action) {
            case 'publish':
            case 'trash': 
            case 'draft': 
                $post->update(Scheduler::resolve([
                    'status' => PostPolicy::status(TAXONOMY, $action)
                ], $post));
                SavePost::fire(TAXONOMY, $post);
            break;
            case 'restore': 
                $post->update([
                    'status' => 'draft' // hoặc 'publish'
                ]);
                SavePost::fire(TAXONOMY, $post);
            break;
            case 'editjs':
                if ($request->ajax()) {
                    if (! $request->submitted) {
                        $users = PostPolicy::authors(TAXONOMY, $post->user_id);
                        $categories = PostCategoryModel::all();
                        $rowHtml = view('post::_editjs', compact('post', 'users', 'categories'))->render();
                        return response()->json([
                            'template' => $rowHtml,
                            'action' => (string) admin_url(TAXONOMY, 'action', ['do' => 'editjs', 'id' => $id]),
                            'userid' => session('user_id'),
                        ]);
                    } else {
                        HtmlFilter::request($request, TAXONOMY);
                        $request->validate(['new_title' => 'required|string|max:255', 'new_author' => 'nullable|integer|exists:bm_users,id']);
                        // Lấy danh sách category được check
                        $categories = $request->input('categories', []);
                        $primaryCatId = $request->input('cat_id');

                        // Sync categories trước
                        $syncData = [];
                        foreach ($categories as $catId) {
                            $syncData[$catId] = [
                                'is_primary' => ($catId == $primaryCatId) ? 1 : 0
                            ];
                        }
                        $post->categories()->sync($syncData);
                        // Sync Tag trước
                        $tags = collect(explode(',', $request->input('new_tags')))
                            ->map(fn($t) => trim($t))
                            ->filter()
                            ->unique();

                        $tagIds = [];
                        foreach ($tags as $tagName) {
                            $tag = TagModel::firstOrCreate(
                                ['slug' => Str::slug($tagName)], // điều kiện tìm
                                ['title' => $tagName]            // giá trị khi tạo mới
                            );
                            $tagIds[] = $tag->id;
                        }

                        $post->tags()->sync($tagIds);

                        // Nếu muốn xóa cache để get_primary_category() lấy dữ liệu mới ngay
                        \Illuminate\Support\Facades\Cache::forget("post_{$post->id}_primary_category");

                        // Tự động tạo slug từ title
                        $slugInput = $request->input('new_slug') ?: $request->input('new_title');
                        // Kiểm tra slug đã tồn tại chưa
                        $slug = generateUniqueSlug($slugInput, PostModel::class, $post->id);

                        // Update các field khác
                        $old = clone $post;
                        Revisions::update(TAXONOMY, $post, Scheduler::resolve([
                            'title'       => $request->input('new_title'),
                            'slug' => $slug,
                            'status' => PostPolicy::status(TAXONOMY, $request->input('new_post_status')),
                            'user_id' => PostPolicy::authorId(TAXONOMY, $request->input('new_author'), $post->user_id),
                        ], $post));

                        SavePost::fire(TAXONOMY, $post, $old);

                        return response()->json([
                            'success' => true,
                            'message' => __('post::post.Cập nhật bài viết thành công.')
                        ]);
                    }
                }
            break;
        }

        // Lọc bỏ các param thực thi hành động không cần thiết trên URL khi redirect
        $queryParams = \Illuminate\Support\Arr::except($request->query(), ['do', 'id', 'action', 'publish', 'draft', 'trash']);

        // 🟢 KIỂM TRA THÔNG MINH CHO THAO TÁC ĐƠN:
        // Nếu người dùng vừa đổi trạng thái một bài viết mà đang lọc theo status (ví dụ đang ở tab draft)
        if (in_array($action, ['publish', 'draft', 'trash', 'restore']) && $request->filled('status')) {
            $currentStatus = $request->query('status');
            
            // Đếm xem trong tab trạng thái hiện tại còn lại bao nhiêu bài viết
            $remainingCount = PostPolicy::scope(PostModel::where('status', $currentStatus), TAXONOMY)->count();
            
            // Nếu đã hết sạch bài viết trong tab đó, tự động xóa bộ lọc status để về trang mặc định (Tất cả)
            if ($remainingCount === 0) {
                unset($queryParams['status']);
            }
        }

        return redirect(admin_url(TAXONOMY, 'index', $queryParams))
            ->with('success', __('post::post.Cập nhật bài viết thành công.'));
    }
    
    protected function bulkAction($request = null)
    {
        if ($request->filled('action')) {
            // Dừng chương trình và hiển thị toàn bộ dữ liệu POST và Query String trên URL
            // dd([
            //     'post_data' => $request->all(),      // Dữ liệu gửi lên từ form (action, ids, token...)
            //     'query_string' => $request->query(), // Các tham số trên URL (page=2, status=draft...)
            //     'full_url' => $request->fullUrl()    // Toàn bộ URL hiện tại
            // ]);

            $action = $request->input('action');
            $notification = '';

            if (is_array($request->ids)) {

                foreach ($request->ids as $id) {

                    $post = PostModel::find($id);
                    if (!$post || !PostPolicy::canEdit(TAXONOMY, $post)) continue; // Bỏ qua bài của người khác

                    switch ($action) {

                        case 'publish':
                            $post->fill(Scheduler::resolve(['status' => PostPolicy::status(TAXONOMY, 'publish')], $post));
                            $notification = __('post::post.Đã xuất bản bài viết thành công');
                            break;

                        case 'restore':
                        case 'draft':
                            $post->status = 'draft';
                            $notification = __('post::post.Đã chuyển nháp bài viết thành công');
                            break;

                        case 'trash':
                            $post->status = 'trash';
                            $notification = __('post::post.Đã chuyển bài viết vô thùng rác thành công');
                            break;

                        case 'delete':
                            // Xóa toàn bộ bình luận của bài viết này trước khi xóa bài viết
                            \BmAdmin\Modules\Comment\Models\CommentModel::where('post_id', $post->id)->delete();
                            $post->delete();
                            Revisions::forget(TAXONOMY, $post->id);
                            $notification = __('post::post.Đã xóa bài viết thành công');
                            continue 2;

                        default:
                            return redirect(admin_url(TAXONOMY))->with('error', __('admin::global.Hành động không hợp lệ'));
                    }

                    $post->save();

                    SavePost::fire(TAXONOMY, $post);
                }

                // Nếu thực hiện hành động xóa vĩnh viễn/khôi phục trong Thùng rác, kiểm tra còn lại để duy trì tab
                if ($request->query('status') === 'trash' || $request->input('status') === 'trash') {
                    $remainingTrash = PostPolicy::scope(PostModel::where('status', 'trash'), TAXONOMY)->count();
                    if ($remainingTrash > 0) {
                        return redirect(admin_url(TAXONOMY, 'index', ['status' => 'trash'] + $request->query()))
                            ->with('success', $notification);
                    }
                }

                $queryParams = \Illuminate\Support\Arr::except($request->query(), ['action', 'ids', 'do']);

                // 🟢 KIỂM TRA THÔNG MINH CHO THAO TÁC HÀNG LOẠT:
                if (in_array($action, ['publish', 'draft', 'trash', 'restore']) && $request->filled('status')) {
                    $currentStatus = $request->query('status');
                    $remainingCount = PostPolicy::scope(PostModel::where('status', $currentStatus), TAXONOMY)->count();
                    
                    // Nếu đã xử lý hết sạch bài trong tab hiện tại thì mới văng về trang tổng quan
                    if ($remainingCount === 0) {
                        unset($queryParams['status']);
                    }
                }

                return redirect(admin_url(TAXONOMY, 'index', $queryParams))
                    ->with('success', $notification);

            } else {
                return redirect(admin_url(TAXONOMY, 'index', $request->query()))
                    ->with('error', __('admin::global.Vui lòng chọn ít nhất một mục để thực hiện thao tác'));
            }
        }
    }
}