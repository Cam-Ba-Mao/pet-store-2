<?php
namespace BmAdmin\Modules\Comment\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use Illuminate\Http\Request;
use BmAdmin\Modules\Comment\Models\CommentModel;
use BmAdmin\Modules\Post\Models\PostModel;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Arr;
use Carbon\Carbon;

class CommentController extends BaseController
{
    public function index(Request $request)
    {
        if ($redirect = $this->redirectPostToGet($request, ['ids', 'keyword', 'cat_id', 'filter_date', 'status', 'action', 'type'])) {
            return $redirect;
        }

        $query = CommentModel::with(['replies', 'post', 'parent']);

        // Tìm kiếm theo từ khóa
        if ($request->filled('keyword')) {
            $keyword = trim($request->input('keyword'));

            $query->where(function ($q) use ($keyword) {
                $q->where('content', 'like', "%{$keyword}%")
                ->orWhere('author', 'like', "%{$keyword}%")
                ->orWhere('author_email', 'like', "%{$keyword}%")
                ->orWhere('author_phone', 'like', "%{$keyword}%");
            });
        }

        // Lọc theo type
        if ($request->filled('type')) {
            // map alias -> giá trị trong DB
            $mapType = [
                'all' => '',
                'comment' => 'post',
                'reviews' => 'product',
            ];

            // lấy giá trị map, nếu không có thì giữ nguyên request->type
            $type = $mapType[$request->type] ?? $request->type;

            if ($request->type !== 'all') {
                $query->where('post_type', $type);
            }
        }

        // Lọc theo status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('orderby') && $request->filled('order')) {
            $query->orderBy($request->input('orderby'), $request->input('order'));
        } else {
            $query->orderBy('created_at', 'desc'); // Mặc định: mới nhất
        }

        // Lọc theo ngày
        if ($request->filled('filter_date')) {
            $now = Carbon::now();
            switch ($request->filter_date) {
                case 'today':
                    $query->whereDate('created_at', $now->toDateString());
                    break;
                case 'yesterday':
                    $query->whereDate('created_at', $now->subDay()->toDateString());
                    break;
                case 'this_week':
                    $query->whereBetween('created_at', [$now->startOfWeek(), $now->endOfWeek()]);
                    break;
                case 'this_month':
                    $query->whereMonth('created_at', $now->month)
                        ->whereYear('created_at', $now->year);
                    break;
                case '7_days_ago':
                    $query->where('created_at', '>=', $now->subDays(7));
                    break;
                case '30_days_ago':
                    $query->where('created_at', '>=', $now->subDays(30));
                    break;
                case '90_days_last':
                    $query->where('created_at', '>=', $now->subDays(90));
                    break;
            }
        }
        
        // Hành động hàng loạt
        if ($request->filled('action')) {
            $action = $request->input('action');
            $notification = '';

            if (is_array($request->ids)) {
                foreach ($request->ids as $id) {
                    switch ($action) {
                        case 'delete':
                            CommentModel::whereIn('id', $request->ids)->delete();
                            $notification = 'Bình luận đã được xóa vĩnh viễn.';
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

        // Phân trang
        $data = $query->latest()->paginate(20)->appends($request->query());

        foreach ($data as $comment) {
            if ($comment->post_id) {
                // Tổng số comment của post
                $comment->comment_count = CommentModel::where('post_id', $comment->post_id)->count();
                // Số comment chưa duyệt (status = pending)
                $comment->comment_pending_count = CommentModel::where('post_id', $comment->post_id)
                    ->where('status', 'pending')
                    ->count();
            } else {
                $comment->comment_count = 0;
                $comment->comment_pending_count = 0;
            }
        }

        \BmAdmin\Modules\Comment\Classes\CommentTableHook::init();

        return view('comment::index', compact('data'));
    }

    public function edit($id)
    {
        $comment = CommentModel::findOrFail($id);

        $item = null;
        if ($comment->post_type === 'post') {
            $item = PostModel::with(['categories', 'tags'])->find($comment->post_id);
        } elseif ($comment->post_type === 'product') {
            // $item = ProductModel::with(['attributeValues', 'variations.variationValues'])->find($comment->post_id);
        }

        return view('comment::edit', compact('comment', 'item'));
    }

    public function update(Request $request, $id)
    {
        $comment = CommentModel::findOrFail($id);

        $data = [
            'author'        => $request->input('name'),
            'author_phone'  => $request->input('phone'),
            'author_email'  => $request->input('email'),
            'author_gender' => $request->input('gender'),
            'hvote'         => $request->input('mark'),
            'content'       => $request->input('content'),
            'status'      => $request->has('display') ? 'approved' : 'pending',
        ];

        // Xử lý lại ngày tạo nếu có nhập
        if ($request->filled('date_post')) {
            try {
                $data['created_at'] = \Carbon\Carbon::createFromFormat('d/m/Y', $request->input('date_post'));
            } catch (\Exception $e) {
                // nếu sai format thì bỏ qua, hoặc bạn có thể báo lỗi lại
            }
        }

        $comment->update($data);

        return redirect(admin_url('comment', 'index'))
            ->with('success', 'Cập nhật bình luận thành công!');
    }

    public function action(Request $request, $action = null, $id = null)
    {
        $comment = CommentModel::find($id);

        if (empty($comment)) {
            if ($request->ajax()) {
                return response()->json(['error' => 'Comment không tồn tại'], 404);
            }
            return redirect(admin_url(TAXONOMY, 'index'))->with('error', 'Comment không tồn tại');
        }

        if ($action === 'unapproved') {
            $comment->update(['status' => 'pending']);
        }

        if ($action === 'approved') {
            $comment->update(['status' => 'approved']);
        }

        if ($action === 'spam') {
            $comment->update(['status' => 'spam']);
        }

        if ($action === 'delete') {
            $comment->delete();
        }

        // Tính toán và gán bổ sung comment_count và comment_pending_count
        if ($comment->post_id) {
            // Tổng số comment của post
            $comment->comment_count = CommentModel::where('post_id', $comment->post_id)->count();
            // Số comment chưa duyệt (status = pending)
            $comment->comment_pending_count = CommentModel::where('post_id', $comment->post_id)
                ->where('status', 'pending')
                ->count();
        } else {
            $comment->comment_count = 0;
            $comment->comment_pending_count = 0;
        }

        // Hai số này chỉ để hiển thị, không phải cột trong bảng nên đừng để update() ghi xuống DB
        $comment->syncOriginalAttributes(['comment_count', 'comment_pending_count']);

        // Nếu là AJAX thì trả row HTML + filter
        if ($request->ajax()) {
            if ($action === 'replyto') {
                // Nếu chỉ bấm nút "Trả lời" thì load form
                if (! $request->submitted) {
                    $rowHtml = view('comment::_reply', compact('comment'))->render();
                    return response()->json([
                        'html' => $rowHtml,
                        'id' => $comment->id,
                        'userid' => session('user_id'),
                    ]);
                }

                // Nếu bấm Submit => tạo comment con
                $replyContent = trim($request->replycontent);

                if (empty($replyContent)) {
                    return response()->json([
                        'notice' => '<div class="notice notice-error">Nội dung trả lời không được để trống.</div>'
                    ]);
                }

                $comment->update(['status' => 'approved']);

                // Tạo comment con
                $reply = CommentModel::create([
                    'parent_id'     => $comment->id,
                    'post_id'       => $comment->post_id,
                    'post_type'     => $comment->post_type,
                    'user_id'       => session('user_id'),
                    'author'        => session('user_name') ?? 'Admin', 
                    'author_email'  => session('user_email') ?? null,
                    'author_IP'     => $request->ip(),
                    'content'       => $replyContent,
                    'status'      => 'approved', // cho auto duyệt luôn
                ]);

                // Render row-item của comment vừa tạo
                $rowHtml = view('comment::_row-item', ['comment' => $reply])->render();

                if($comment->wasChanged('status')) {
                    $parentRowHtml = view('comment::_row-item', ['comment' => $comment])->render();

                    return response()->json([
                        'html'      => $rowHtml,          // row con
                        'htmlid'    => $parentRowHtml,    // row cha mới
                        'id'        => $comment->id,      // id để client replace
                        'comment_id'=> $reply->id,
                        'success'   => true
                    ]);
                }

                return response()->json([
                    'html' => $rowHtml,
                    'comment_id' => $reply->id,
                    'success' => true
                ]);
            }

            if ($action === 'editjs') {
                // Nếu chỉ bấm nút "Trả lời" thì load form
                if (! $request->submitted) {
                    $rowHtml = view('comment::_editjs', compact('comment'))->render();
                    return response()->json([
                        'html' => $rowHtml,
                        'id' => $comment->id,
                        'userid' => session('user_id'),
                    ]);
                }

                // Nếu bấm Submit => tạo comment con
                $replyContent = trim($request->replycontent);

                if (empty($replyContent)) {
                    return response()->json([
                        'notice' => '<div class="notice notice-error">Nội dung trả lời không được để trống.</div>'
                    ]);
                }

                $comment->update([
                    'author'       => $request->input('name'),
                    'author_email' => $request->input('email'),
                    'author_phone' => $request->input('phone'),
                    'content'      => $replyContent,
                    'hvote'        => $request->input('mark'),
                ]);

                $rowHtml = view('comment::_row-item', ['comment' => $comment])->render();

                return response()->json([
                    'html' => $rowHtml,
                    'id'   => $comment->id,
                    'success' => true
                ]);
            }
            
            // Nếu là spam thì render row đặc biệt
            if ($action === 'spam') {
                $rowHtml = '
                    <tr id="row_'.$comment->id.'" class="row-item spam">
                        <td class="manage-column undo unspam" colspan="5">
                            Phản hồi của <b>'.($comment->user->name ?? 'Admin').'</b> bị đánh dấu là spam.
                            <a href="'.admin_url('comment', 'action', ['do' => 'approved', 'id' => $comment->id]).'" 
                            class="row-action row-action-unspam">Lùi lại</a>
                        </td>
                    </tr>';
            } else {
                // Render row mặc định
                $rowHtml = view('comment::_row-item', compact('comment'))->render();
            }
            $views = \BmAdmin\Modules\Comment\Classes\CommentTableHook::__views_edit_filter([]);
            $subsubsub = view('comment::_subsubsub', compact('views'))->render();

            return response()->json([
                'html' => $rowHtml,
                'subsubsub' => $subsubsub,
                'success' => true
            ]);
        }

        return redirect(admin_url(TAXONOMY, 'index'))->with('success', 'Cập nhật comment thành công.');
    }

}
