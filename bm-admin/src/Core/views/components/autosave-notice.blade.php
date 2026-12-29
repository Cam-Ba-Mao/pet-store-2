@if ($autosave = \BmAdmin\Core\Services\Revisions::pendingAutosave(TAXONOMY, $item))
<div class="bm-admin-notice">
    <div class="bm-admin-notice__content">
        Có bản tự động lưu lúc {{ \Carbon\Carbon::parse($autosave->created_at)->format('H:i d/m/Y') }} mới hơn nội dung dưới đây.
        <a href="{{ admin_url(TAXONOMY, 'revision', $autosave->id) }}">Xem và khôi phục</a>
    </div>
</div>
@endif
