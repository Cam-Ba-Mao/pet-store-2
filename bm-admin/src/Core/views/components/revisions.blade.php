@php
    $revisions = \BmAdmin\Core\Services\Revisions::list(TAXONOMY, $item->id);
@endphp
@if (\BmAdmin\Core\Services\DatabaseUpgrade::ready())
@if ($revisions->isNotEmpty())
<div class="metabox" id="post-revisions">
    <div class="metabox__header">
        <h3>Bản sửa ({{ $revisions->count() }})</h3>
        <div class="metabox__actions">
            <div class="metabox__btn down"></div>
        </div>
    </div>
    <div class="metabox__inside">
        <ul style="margin: 0; padding-left: 18px; max-height: 260px; overflow-y: auto;">
            @foreach ($revisions as $revision)
                <li>
                    <a href="{{ admin_url(TAXONOMY, 'revision', $revision->id) }}">{{ \Carbon\Carbon::parse($revision->created_at)->format('H:i d/m/Y') }}</a>
                    {{ $revision->display_name }}
                </li>
            @endforeach
        </ul>
    </div>
</div>
@endif
<p id="bm-autosave-status" style="margin: 8px 0;" aria-live="polite"></p>
@push('bm_admin_scripts')
<script>
// Tự động lưu mỗi phút khi nội dung có thay đổi. Bản này lưu riêng, không ghi đè bài đã xuất bản.
(function () {
    const box = document.getElementById('content');
    const form = box && box.form;
    const status = document.getElementById('bm-autosave-status');
    if (!form) return;

    const read = () => {
        // TinyMCE giữ nội dung riêng, CKEditor gắn đối tượng của nó vào khung soạn thảo
        const tiny = window.tinymce && tinymce.get('content');
        const ckNode = box.parentElement.querySelector('.ck-editor__editable');
        const ck = ckNode && ckNode.ckeditorInstance;
        return {
            title: form.elements.title ? form.elements.title.value : '',
            content: tiny ? tiny.getContent() : (ck ? ck.getData() : box.value),
            excerpt: form.elements.excerpt ? form.elements.excerpt.value : ''
        };
    };

    let last = null;
    // Chờ trình soạn thảo nạp xong rồi mới lấy bản gốc để so sánh
    setTimeout(() => { last = JSON.stringify(read()); }, 5000);

    setInterval(() => {
        if (last === null) return;
        const data = read();
        const now = JSON.stringify(data);
        if (now === last) return;

        const body = new FormData();
        Object.entries(data).forEach(([key, value]) => body.append(key, value));
        body.append('action', 'autosave');
        body.append('type', @json(TAXONOMY));
        body.append('id', @json($item->id));
        body.append('_token', bm_vars.csrf_token);

        fetch(bm_vars.ajax_url, { method: 'POST', body, headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
            .then(res => res.json())
            .then(res => {
                if (!res.success) throw new Error(res.message || '');
                last = now;
                status.textContent = 'Đã tự động lưu lúc ' + res.time;
            })
            .catch(() => { status.textContent = 'Chưa tự động lưu được. Hãy bấm Cập nhật để lưu bài.'; });
    }, 60000);
})();
</script>
@endpush
@endif
