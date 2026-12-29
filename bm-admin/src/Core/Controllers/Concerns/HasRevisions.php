<?php
namespace BmAdmin\Core\Controllers\Concerns;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Services\PostPolicy;
use BmAdmin\Core\Services\HtmlFilter;
use BmAdmin\Core\Services\Revisions;
use BmAdmin\Core\Services\SavePost;
use Illuminate\Http\Request;

/** Trang xem và khôi phục bản sửa, dùng chung cho bài viết và trang */
trait HasRevisions
{
    /** Bản sửa và nội dung hiện tại. Bản tự động lưu chỉ chủ của nó mới mở được */
    protected function revisionWithItem($id): array
    {
        $revision = Revisions::find(TAXONOMY, $id);
        abort_if(!$revision || ($revision->kind === 'autosave' && (int) $revision->user_id !== (int) session('user_id')), 404);

        $item = Revisions::MODELS[TAXONOMY]::findOrFail($revision->object_id);
        PostPolicy::authorizeEdit(TAXONOMY, $item);

        return [$revision, $item];
    }

    public function revision($id = null)
    {
        [$revision, $item] = $this->revisionWithItem($id);

        return view('admin::components.revision', [
            'revision' => $revision,
            'item' => $item,
            'same' => Revisions::same($revision, $item),
            'diffs' => [
                'Tiêu đề' => Revisions::diff($item->title, $revision->title),
                'Nội dung' => Revisions::diff($item->content, $revision->content),
                'Tóm tắt' => Revisions::diff($item->excerpt, $revision->excerpt),
            ],
        ]);
    }

    public function restoreRevision(Request $request, $id = null)
    {
        abort_unless($request->isMethod('post'), 405);
        [$revision, $item] = $this->revisionWithItem($id);

        // Bản sửa có thể do người có quyền HTML tự do viết, nên lọc lại theo người khôi phục
        $trusted = HtmlFilter::trusted(TAXONOMY);
        $old = clone $item;
        Revisions::update(TAXONOMY, $item, [
            'title' => $revision->title ?: $item->title,
            'content' => $trusted ? $revision->content : HtmlFilter::clean($revision->content),
            'excerpt' => $trusted ? $revision->excerpt : HtmlFilter::clean($revision->excerpt),
        ]);
        SavePost::fire(TAXONOMY, $item, $old);

        return redirect(admin_url(TAXONOMY, 'edit', $item->id))->with('success', 'Đã khôi phục bản sửa.');
    }
}
